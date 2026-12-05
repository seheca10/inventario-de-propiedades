<?php

namespace App\Services\Pqrs;

use App\Exceptions\InvalidPqrsTransition;
use App\Models\PqrsTicket;
use App\Models\PqrstLog;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * Flujo regulado de un ticket PQRS.
 *
 * Es la única puerta para cambiar el estado de un ticket: define qué pasos
 * existen, desde qué estados se permiten, quién los realiza y deja cada paso
 * registrado en la bitácora (pqrst_logs). La autorización (quién PUEDE pedir el
 * paso) se resuelve antes, en rutas/policies/tokens; aquí solo se garantiza que
 * el paso sea coherente con el estado del ticket.
 *
 *   created → validated → assigned_pending_accept → assigned
 *     → visit_scheduled → visit_scheduled_confirmed → diagnosed → quoted
 *     → approved | rejected
 *         rejected → (operador) diagnosed [recotizar] | assigned_pending_accept [reasignar] | cancelled
 *     → work_scheduled → work_scheduled_confirmed → in_progress → finished → closed
 *   Cualquier estado abierto → cancelled (solo operador).
 */
class PqrsWorkflow
{
    public const CREATED = 'created';
    public const VALIDATED = 'validated';
    public const ASSIGNED_PENDING_ACCEPT = 'assigned_pending_accept';
    public const ASSIGNED = 'assigned';
    public const VISIT_SCHEDULED = 'visit_scheduled';
    public const VISIT_CONFIRMED = 'visit_scheduled_confirmed';
    public const DIAGNOSED = 'diagnosed';
    public const QUOTED = 'quoted';
    public const APPROVED = 'approved';
    public const REJECTED = 'rejected';
    public const WORK_SCHEDULED = 'work_scheduled';
    public const WORK_CONFIRMED = 'work_scheduled_confirmed';
    public const IN_PROGRESS = 'in_progress';
    public const FINISHED = 'finished';
    public const CLOSED = 'closed';
    public const CANCELLED = 'cancelled';

    public const FINAL_STATUSES = [self::CLOSED, self::CANCELLED];

    // Quién realiza cada paso (queda en la bitácora como `source`).
    public const ACTOR_OPERATOR = 'operator';
    public const ACTOR_CONTRACTOR = 'contractor';
    public const ACTOR_TENANT = 'tenant';
    public const ACTOR_OWNER = 'owner';
    /**
     * Quien asume el costo (`pqrs_tickets.cost_bearer`): el propietario o el
     * arrendatario. Se resuelve al aplicar el paso, así que en la bitácora queda
     * el actor real (owner | tenant), nunca "payer".
     */
    public const ACTOR_PAYER = 'payer';

    /**
     * paso => [desde, hacia, actor, descripción para la bitácora].
     * `from` = null significa "cualquier estado abierto".
     */
    public const TRANSITIONS = [
        'validate' => [
            'from' => [self::CREATED],
            'to' => self::VALIDATED,
            'actor' => self::ACTOR_OPERATOR,
            'label' => 'El operador validó la información del ticket.',
        ],
        'assign' => [
            // Asignación inicial, o reasignación mientras no acepta / tras un rechazo.
            'from' => [self::VALIDATED, self::ASSIGNED_PENDING_ACCEPT, self::REJECTED],
            'to' => self::ASSIGNED_PENDING_ACCEPT,
            'actor' => self::ACTOR_OPERATOR,
            'label' => 'El operador asignó el ticket a un contratista.',
        ],
        'accept' => [
            'from' => [self::ASSIGNED_PENDING_ACCEPT],
            'to' => self::ASSIGNED,
            'actor' => self::ACTOR_CONTRACTOR,
            'label' => 'El contratista aceptó el ticket.',
        ],
        'propose_visit' => [
            // Se permite volver a proponer mientras el arrendatario no elige.
            'from' => [self::ASSIGNED, self::VISIT_SCHEDULED],
            'to' => self::VISIT_SCHEDULED,
            'actor' => self::ACTOR_OPERATOR,
            'label' => 'El operador propuso fechas para la visita de diagnóstico.',
        ],
        'choose_visit' => [
            'from' => [self::VISIT_SCHEDULED],
            'to' => self::VISIT_CONFIRMED,
            'actor' => self::ACTOR_TENANT,
            'label' => 'El arrendatario eligió la fecha de la visita de diagnóstico.',
        ],
        'report_diagnosis' => [
            'from' => [self::VISIT_CONFIRMED],
            'to' => self::DIAGNOSED,
            'actor' => self::ACTOR_CONTRACTOR,
            'label' => 'El contratista registró el diagnóstico.',
        ],
        'submit_quote' => [
            'from' => [self::DIAGNOSED],
            'to' => self::QUOTED,
            'actor' => self::ACTOR_CONTRACTOR,
            'label' => 'El contratista cargó la cotización.',
        ],
        'approve_quote' => [
            'from' => [self::QUOTED],
            'to' => self::APPROVED,
            'actor' => self::ACTOR_PAYER,
            'label' => 'El {payer} aprobó la cotización.',
        ],
        'reject_quote' => [
            'from' => [self::QUOTED],
            'to' => self::REJECTED,
            'actor' => self::ACTOR_PAYER,
            'label' => 'El {payer} rechazó la cotización.',
        ],
        'request_requote' => [
            'from' => [self::REJECTED],
            'to' => self::DIAGNOSED,
            'actor' => self::ACTOR_OPERATOR,
            'label' => 'El operador solicitó una nueva cotización al contratista.',
        ],
        'propose_work' => [
            'from' => [self::APPROVED, self::WORK_SCHEDULED],
            'to' => self::WORK_SCHEDULED,
            'actor' => self::ACTOR_OPERATOR,
            'label' => 'El operador propuso fechas para ejecutar el trabajo.',
        ],
        'choose_work' => [
            'from' => [self::WORK_SCHEDULED],
            'to' => self::WORK_CONFIRMED,
            'actor' => self::ACTOR_TENANT,
            'label' => 'El arrendatario eligió la fecha del trabajo.',
        ],
        'start_work' => [
            'from' => [self::WORK_CONFIRMED],
            'to' => self::IN_PROGRESS,
            'actor' => self::ACTOR_CONTRACTOR,
            'label' => 'El contratista inició el trabajo.',
        ],
        'finish_work' => [
            'from' => [self::IN_PROGRESS],
            'to' => self::FINISHED,
            'actor' => self::ACTOR_CONTRACTOR,
            'label' => 'El contratista reportó el trabajo como finalizado.',
        ],
        'close' => [
            'from' => [self::FINISHED],
            'to' => self::CLOSED,
            'actor' => self::ACTOR_OPERATOR,
            'label' => 'El operador cerró el ticket.',
        ],
        'cancel' => [
            'from' => null,
            'to' => self::CANCELLED,
            'actor' => self::ACTOR_OPERATOR,
            'label' => 'El operador canceló el ticket.',
        ],
    ];

    /**
     * Columna de fecha que se marca al llegar a cada estado.
     */
    private const TIMESTAMP_ON_STATUS = [
        self::ASSIGNED_PENDING_ACCEPT => 'assigned_at',
        self::FINISHED => 'completed_at',
        self::CLOSED => 'closed_at',
        self::CANCELLED => 'cancelled_at',
    ];

    public function can(PqrsTicket $ticket, string $transition): bool
    {
        $definition = self::TRANSITIONS[$transition] ?? null;

        if ($definition === null) {
            return false;
        }

        if ($definition['from'] === null) {
            return ! in_array($ticket->status, self::FINAL_STATUSES, true);
        }

        return in_array($ticket->status, $definition['from'], true);
    }

    /**
     * Pasos disponibles en el estado actual, opcionalmente filtrados por actor.
     * Sirve para que las vistas muestren solo los botones que aplican.
     *
     * @return array<int, string>
     */
    public function availableTransitions(PqrsTicket $ticket, ?string $actor = null): array
    {
        return array_values(array_filter(
            array_keys(self::TRANSITIONS),
            fn (string $transition) => $this->can($ticket, $transition)
                && ($actor === null || $this->actorFor($ticket, $transition) === $actor)
        ));
    }

    /**
     * Ejecuta un paso: valida el estado, corre los efectos del paso (crear
     * cotización, agenda, etc.), actualiza el ticket y registra la bitácora,
     * todo en una sola transacción. Si algo falla, nada queda a medias.
     *
     * @param  array<string, mixed>  $context  Datos del paso para la bitácora.
     * @param  callable|null  $effects  fn (PqrsTicket $ticket): void
     * @param  string|null  $onBehalfOf  Gestión interna: el operador ($user) ejecuta
     *         el paso del arrendatario ("tenant") o del propietario ("owner"). Solo
     *         vale para pasos de esa parte y exige $onBehalfReason. El estado se
     *         valida igual que si lo hiciera la parte.
     *
     * @throws InvalidPqrsTransition
     */
    public function apply(
        PqrsTicket $ticket,
        string $transition,
        ?User $user = null,
        array $context = [],
        ?callable $effects = null,
        ?string $onBehalfOf = null,
        ?string $onBehalfReason = null
    ): PqrsTicket {
        if (! isset(self::TRANSITIONS[$transition])) {
            throw new InvalidPqrsTransition("Paso PQRS desconocido: {$transition}.");
        }

        $onBehalfReason = $onBehalfReason !== null ? trim($onBehalfReason) : null;

        if ($onBehalfOf !== null && ($user === null || $onBehalfReason === null || $onBehalfReason === '')) {
            throw new InvalidPqrsTransition('Para actuar en nombre de otra persona indica el motivo.');
        }

        return DB::transaction(function () use ($ticket, $transition, $user, $context, $effects, $onBehalfOf, $onBehalfReason) {
            // Bloquea la fila: dos clics simultáneos no pueden aplicar el mismo paso dos veces.
            $ticket = PqrsTicket::whereKey($ticket->getKey())->lockForUpdate()->firstOrFail();

            if (! $this->can($ticket, $transition)) {
                throw new InvalidPqrsTransition(sprintf(
                    'No se puede "%s" un ticket en estado "%s".',
                    $transition,
                    $ticket->status_label
                ));
            }

            if ($onBehalfOf !== null && ! $this->canActOnBehalf($ticket, $transition, $onBehalfOf)) {
                throw new InvalidPqrsTransition('Este paso no se puede hacer en nombre de esa persona.');
            }

            $definition = self::TRANSITIONS[$transition];
            $fromStatus = $ticket->status;

            if ($effects !== null) {
                $effects($ticket);
            }

            $ticket->status = $definition['to'];

            if ($column = self::TIMESTAMP_ON_STATUS[$definition['to']] ?? null) {
                $ticket->{$column} = now();
            }

            $ticket->save();

            PqrstLog::create([
                'ticket_id' => $ticket->id,
                'user_id' => $user?->id,
                'event_type' => $transition,
                'description' => $this->labelFor($ticket, $transition)
                    . ($onBehalfOf !== null ? $this->onBehalfNote($user, $onBehalfOf, $onBehalfReason) : ''),
                'old_values' => ['status' => $fromStatus],
                'new_values' => ['status' => $definition['to']] + $context,
                'metadata' => [],
                'source' => $onBehalfOf !== null ? self::ACTOR_OPERATOR : $this->actorFor($ticket, $transition),
                'on_behalf_of' => $onBehalfOf,
                'on_behalf_reason' => $onBehalfOf !== null ? $onBehalfReason : null,
                'ip_address' => request()?->ip(),
                'user_agent' => request()?->userAgent(),
            ]);

            return $ticket;
        });
    }

    /**
     * Actor real de un paso. Los pasos de "quien paga" se resuelven con el
     * responsable del costo del ticket.
     */
    public function actorFor(PqrsTicket $ticket, string $transition): string
    {
        $actor = self::TRANSITIONS[$transition]['actor'];

        if ($actor !== self::ACTOR_PAYER) {
            return $actor;
        }

        return $ticket->cost_bearer === PqrsTicket::COST_BEARER_TENANT ? self::ACTOR_TENANT : self::ACTOR_OWNER;
    }

    /**
     * Si el operador puede hacer este paso en nombre de la parte indicada: el
     * paso debe ser del arrendatario o del propietario (según quién paga, en las
     * cotizaciones) y estar disponible en el estado actual.
     */
    public function canActOnBehalf(PqrsTicket $ticket, string $transition, string $party): bool
    {
        return in_array($party, [self::ACTOR_TENANT, self::ACTOR_OWNER], true)
            && isset(self::TRANSITIONS[$transition])
            && $this->actorFor($ticket, $transition) === $party
            && $this->can($ticket, $transition);
    }

    private function onBehalfNote(User $user, string $party, string $reason): string
    {
        $parte = $party === self::ACTOR_TENANT ? 'arrendatario' : 'propietario';

        return " Gestionado por la inmobiliaria: {$user->name}, en nombre del {$parte}. Motivo: {$reason}.";
    }

    /** Texto del paso para la bitácora, con el responsable del costo cuando aplica. */
    public function labelFor(PqrsTicket $ticket, string $transition): string
    {
        return str_replace(
            '{payer}',
            mb_strtolower($ticket->cost_bearer_label),
            self::TRANSITIONS[$transition]['label']
        );
    }
}
