<?php

namespace App\Services;

use App\Exceptions\InvalidPqrsTransition;
use App\Mail\AssignmentPqrsTicket;
use App\Mail\GenerateTicketQuote;
use App\Mail\PqrsTicketCreated;
use App\Mail\QuoteReadyForApproval;
use App\Models\Apartment;
use App\Models\Contractor;
use App\Models\Inventario;
use App\Models\InventoryIncident;
use App\Models\PqrsTicket;
use App\Models\PqrstLog;
use App\Models\Tenant;
use App\Models\TicketAssignment;
use App\Models\TicketAttachment;
use App\Models\TicketClosure;
use App\Models\TicketQuote;
use App\Models\TicketRating;
use App\Models\TicketSchedule;
use App\Models\User;
use App\Models\VisitScheuldeReport;
use App\Services\Inventarios\InventoryPropertyResolver;
use App\Services\Pqrs\PqrsWorkflow;
use Illuminate\Contracts\Mail\Mailable;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Throwable;

/**
 * Casos de uso del módulo PQRS. Cada operación prepara sus datos y delega el
 * cambio de estado en PqrsWorkflow (que valida el orden y registra la bitácora).
 *
 * Las notificaciones por correo se envían después de confirmar el paso y su
 * falla no lo revierte: se reporta en el log y el operador sigue teniendo el
 * botón de WhatsApp para avisar.
 */
class PqrsService
{
    public function __construct(private PqrsWorkflow $workflow)
    {
    }

    // =========================================================================
    // Creación
    // =========================================================================

    /**
     * Radicación pública del arrendatario. Nunca escribe en `tenants`.
     *
     * El formulario público no pide el inmueble: si la cédula es de un arrendatario
     * con un único apartamento activo, se vincula solo; si no, el operador lo
     * asigna al validar. Se aceptan también condominio/bloque/apto (opcionales).
     *
     * @param  array{reporter_name:string, reporter_document:string, reporter_email:?string,
     *               reporter_phone:string, category:string, issue_type:string, description?:string,
     *               condominio_id?:int, reported_block?:string, reported_unit?:string,
     *               reporter_type?:?string, fotos?:array<int, UploadedFile>}  $data
     *
     * `reporter_type`: si la cédula es de un arrendatario registrado siempre es
     * "tenant"; si no, es lo que la persona haya respondido (opcional).
     */
    public function createFromTenant(array $data): PqrsTicket
    {
        $fotos = $data['fotos'] ?? [];

        $ticket = DB::transaction(function () use ($data, $fotos) {
            [$apartment, $tenant] = $this->identifyReporter($data);

            $ticket = PqrsTicket::create([
                'source' => PqrsTicket::SOURCE_TENANT,
                'channel' => PqrsTicket::CHANNEL_PUBLIC_FORM,
                'reporter_type' => $this->publicReporterType($tenant, $data['reporter_type'] ?? null),
                'category' => $data['category'],
                'issue_type' => $data['issue_type'],
                'description' => $data['description'] ?? null,
                'priority' => config('pqrs.default_priority', 'medium'),
                'reporter_name' => $data['reporter_name'],
                'reporter_document' => trim($data['reporter_document']),
                'reporter_email' => $data['reporter_email'],
                'reporter_phone' => $data['reporter_phone'],
                'condominio_id' => $apartment?->condominio_id ?? ($data['condominio_id'] ?? null),
                'reported_block' => $apartment?->bloque ?? ($data['reported_block'] ?? null),
                'reported_unit' => $apartment?->numero_apartamento ?? ($data['reported_unit'] ?? null),
                'apartment_id' => $apartment?->id,
                'owner_id' => $apartment?->owner_id,
                'tenant_id' => $tenant?->id,
            ]);

            $this->applyInternalManagementRule($ticket);

            $this->logCreation($ticket, null, match (true) {
                $tenant && $apartment => 'Radicado por el arrendatario registrado (apartamento identificado).',
                (bool) $tenant => 'Radicado por el arrendatario registrado (pendiente asignar apartamento).',
                default => 'Radicado por una persona no registrada (pendiente verificar identidad y apartamento).',
            });

            $this->storeAttachments($ticket, array_slice($fotos, 0, TicketAttachment::MAX_REPORT_PHOTOS), $data['reporter_name'] . ' (arrendatario)', TicketAttachment::STAGE_REPORT);

            return $ticket;
        });

        $this->notify($ticket->contact_email, new PqrsTicketCreated($ticket));

        return $ticket;
    }

    /**
     * Radicación desde el dashboard. El operador ya identificó el apartamento (y
     * el arrendatario, si lo hay), así que el ticket nace validado.
     *
     * Sin arrendatario (inmueble desocupado) quien reporta no puede ser el
     * arrendatario, y el ticket nace en gestión interna.
     *
     * @param  array{tenant_id:?int, apartment_id:int, category:string, issue_type:string,
     *               priority:string, description?:string, contract_number?:string,
     *               reporter_type:string, reporter_relationship?:?string, channel?:string}  $data
     */
    public function createFromStaff(array $data, User $user): PqrsTicket
    {
        $ticket = DB::transaction(function () use ($data, $user) {
            $apartment = Apartment::findOrFail($data['apartment_id']);
            $tenant = ! empty($data['tenant_id']) ? Tenant::findOrFail($data['tenant_id']) : null;

            if ($tenant) {
                $this->ensureTenantLivesIn($tenant, $apartment);
            } elseif ($data['reporter_type'] === PqrsTicket::REPORTER_TENANT) {
                throw new InvalidPqrsTransition('Sin arrendatario, quien reporta debe ser el propietario, la inmobiliaria o un tercero.');
            }

            $ticket = PqrsTicket::create([
                'source' => PqrsTicket::SOURCE_STAFF,
                'channel' => $data['channel'] ?? PqrsTicket::CHANNEL_INTRANET,
                'reporter_type' => $data['reporter_type'],
                'reporter_relationship' => $data['reporter_type'] === PqrsTicket::REPORTER_THIRD_PARTY
                    ? ($data['reporter_relationship'] ?? null)
                    : null,
                'created_by' => $user->id,
                'category' => $data['category'],
                'issue_type' => $data['issue_type'],
                'description' => $data['description'] ?? null,
                'priority' => $data['priority'],
                'contract_number' => $data['contract_number'] ?? null,
                'tenant_id' => $tenant?->id,
                'apartment_id' => $apartment->id,
                'owner_id' => $apartment->owner_id,
                'condominio_id' => $apartment->condominio_id,
                'reported_block' => $apartment->bloque,
                'reported_unit' => $apartment->numero_apartamento,
                'reporter_name' => $tenant?->name,
                'reporter_document' => $tenant?->document_number,
                'reporter_email' => $tenant?->email,
                'reporter_phone' => $tenant?->phone,
            ]);

            $this->applyInternalManagementRule($ticket);

            $this->logCreation($ticket, $user, $tenant
                ? 'Radicado por el operador desde el dashboard.'
                : 'Radicado por el operador desde el dashboard, sin arrendatario (inmueble desocupado).');

            return $this->workflow->apply($ticket, 'validate', $user, ['origin' => 'staff_creation']);
        });

        $this->notify($ticket->contact_email, new PqrsTicketCreated($ticket));

        return $ticket;
    }

    /**
     * Radicación desde una incidencia de inventario (spec sprint 7). Único punto
     * de conversión: lo usan el guardado del inventario y la bandeja de pendientes.
     *
     * Reporta la inmobiliaria por el canal "inventario", así que el ticket nace
     * en gestión interna. Si el inventario está vinculado a su inmueble, nace
     * validado; si no, nace creado con la dirección del inventario y el operador
     * lo vincula al validarlo. Las fotos de la incidencia pasan como fotos del daño.
     */
    public function createFromInventoryIncident(InventoryIncident $incident, User $user): PqrsTicket
    {
        $ticket = DB::transaction(function () use ($incident, $user) {
            $incident = InventoryIncident::whereKey($incident->id)->lockForUpdate()->firstOrFail();

            if ($incident->status !== InventoryIncident::STATUS_PENDING || $incident->pqrs_ticket_id) {
                throw new InvalidPqrsTransition('Esta incidencia ya fue convertida o descartada.');
            }

            if (blank($incident->description) || blank($incident->category) || blank($incident->issue_type)) {
                throw new InvalidPqrsTransition('Para crear el PQRS la incidencia necesita descripción, categoría y tipo de daño.');
            }

            $inventario = $incident->inventario;
            app(InventoryPropertyResolver::class)->linkOnSave($inventario);
            $inventario->refresh();

            $apartment = $inventario->apartment;
            // El arrendatario solo se asocia si vive en ese inmueble: aquí no se tocan datos maestros.
            $tenant = $apartment && $inventario->tenant_id
                ? $apartment->tenants()->where('tenants.id', $inventario->tenant_id)->wherePivot('active', true)->first()
                : null;
            $condominio = trim((string) $inventario->condominio);

            $ticket = PqrsTicket::create([
                'source' => PqrsTicket::SOURCE_STAFF,
                'channel' => PqrsTicket::CHANNEL_INVENTORY,
                'reporter_type' => PqrsTicket::REPORTER_AGENCY,
                'created_by' => $user->id,
                'category' => $incident->category,
                'issue_type' => $incident->issue_type,
                'priority' => $incident->priority ?: config('pqrs.default_priority', 'medium'),
                'cost_bearer' => $incident->cost_bearer,
                'description' => trim($incident->description) . "\n\n" . $this->inventoryOriginNote($incident, $inventario),
                'contract_number' => $inventario->numero_contrato ?: null,
                'apartment_id' => $apartment?->id,
                'owner_id' => $apartment?->owner_id,
                'condominio_id' => $apartment?->condominio_id ?? (ctype_digit($condominio) ? (int) $condominio : null),
                'tenant_id' => $tenant?->id,
                'reported_block' => $apartment ? $apartment->bloque : ($inventario->torre ?: null),
                'reported_unit' => $apartment ? $apartment->numero_apartamento : ($inventario->numero_apartamento ?: null),
                'reporter_name' => $tenant?->name ?? ($inventario->arrendatario ?: null),
                'reporter_document' => $tenant?->document_number ?? ($inventario->numero_identificacion_arrendatario ?: null),
                'reporter_email' => $tenant?->email ?? ($inventario->corre_electronico_arrendatario ?: null),
                'reporter_phone' => $tenant?->phone,
            ]);

            // Reporta la inmobiliaria: nace en gestión interna (también en una recepción).
            $this->applyInternalManagementRule($ticket);
            if ($inventario->inventory_type === Inventario::TYPE_MOVE_OUT && ! $ticket->managed_internally) {
                $ticket->update(['managed_internally' => true]);
            }

            $this->logCreation($ticket, $user, sprintf(
                'Radicado desde el inventario de %s #%d (%s) por %s.',
                mb_strtolower($inventario->inventory_type_label),
                $inventario->id,
                $incident->location_label,
                $user->name
            ));

            $this->copyIncidentPhotos($incident, $ticket, $user);

            $incident->forceFill([
                'status' => InventoryIncident::STATUS_CONVERTED,
                'pqrs_ticket_id' => $ticket->id,
                'decided_by' => $user->id,
                'decided_at' => now(),
            ])->save();

            return $apartment
                ? $this->workflow->apply($ticket, 'validate', $user, ['origin' => 'inventory_incident'])
                : $ticket;
        });

        // Solo se avisa a un arrendatario registrado en el inmueble.
        if ($ticket->tenant_id) {
            $this->notify($ticket->contact_email, new PqrsTicketCreated($ticket));
        }

        return $ticket;
    }

    // =========================================================================
    // Operador
    // =========================================================================

    /**
     * El operador verifica el ticket: confirma arrendatario, apartamento y
     * propietario, y define prioridad. Los datos maestros no se modifican aquí.
     *
     * @param  array{tenant_id:int, apartment_id:int, owner_id:int, priority:string,
     *               description?:string|null, contract_number?:string|null}  $data
     */
    public function validate(PqrsTicket $ticket, array $data, User $user): PqrsTicket
    {
        return $this->workflow->apply($ticket, 'validate', $user, $data, function (PqrsTicket $ticket) use ($data) {
            $apartment = Apartment::findOrFail($data['apartment_id']);
            $tenant = Tenant::findOrFail($data['tenant_id']);

            $this->ensureTenantLivesIn($tenant, $apartment);

            $ticket->fill([
                'tenant_id' => $tenant->id,
                'apartment_id' => $apartment->id,
                'owner_id' => $data['owner_id'],
                'condominio_id' => $apartment->condominio_id,
                'priority' => $data['priority'],
                'description' => $data['description'] ?? $ticket->description,
                'contract_number' => $data['contract_number'] ?? $ticket->contract_number,
            ]);
        });
    }

    public function assign(PqrsTicket $ticket, Contractor $contractor, User $user): PqrsTicket
    {
        $ticket = $this->workflow->apply($ticket, 'assign', $user, ['contractor_id' => $contractor->id], function (PqrsTicket $ticket) use ($contractor) {
            // Una reasignación deja constancia de que la asignación anterior quedó sin efecto.
            $ticket->currentAssignment?->update(['status' => 'reassigned']);

            TicketAssignment::create([
                'ticket_id' => $ticket->id,
                'contractor_id' => $contractor->id,
                'assigned_at' => now(),
                'status' => 'assigned',
                'notes' => 'Ticket asignado al contratista.',
            ]);
        });

        $this->notify($ticket->contact_email, new AssignmentPqrsTicket($ticket, $contractor));

        return $ticket;
    }

    /**
     * Propone 3 fechas para la visita de diagnóstico ('diagnostic') o el trabajo ('work').
     * Reemplaza las opciones anteriores que el arrendatario no alcanzó a elegir.
     *
     * @param  array<int, string>  $dates
     */
    public function proposeDates(PqrsTicket $ticket, string $type, array $dates, User $user): PqrsTicket
    {
        $transition = $type === 'work' ? 'propose_work' : 'propose_visit';

        return $this->workflow->apply($ticket, $transition, $user, ['type' => $type, 'options' => $dates], function (PqrsTicket $ticket) use ($type, $dates) {
            $ticket->schedules()->where('type', $type)->whereNull('confirmed_at')->delete();

            foreach ($dates as $date) {
                TicketSchedule::create([
                    'ticket_id' => $ticket->id,
                    'type' => $type,
                    'scheduled_at' => $date,
                ]);
            }
        });
    }

    public function requestRequote(PqrsTicket $ticket, User $user): PqrsTicket
    {
        return $this->workflow->apply($ticket, 'request_requote', $user);
    }

    /**
     * @param  array{rating:int, final_cost:float, comment?:string|null, summary?:string|null}  $data
     */
    public function close(PqrsTicket $ticket, array $data, User $user): PqrsTicket
    {
        return $this->workflow->apply($ticket, 'close', $user, $data, function (PqrsTicket $ticket) use ($data) {
            TicketRating::create([
                'ticket_id' => $ticket->id,
                'rating' => $data['rating'],
                'comment' => $data['comment'] ?? null,
            ]);

            TicketClosure::create([
                'ticket_id' => $ticket->id,
                'final_cost' => $data['final_cost'],
                'summary' => $data['summary'] ?? null,
            ]);
        });
    }

    public function cancel(PqrsTicket $ticket, string $reason, User $user): PqrsTicket
    {
        return $this->workflow->apply($ticket, 'cancel', $user, ['reason' => $reason], function (PqrsTicket $ticket) use ($reason) {
            $ticket->cancellation_reason = $reason;
        });
    }

    // =========================================================================
    // Contratista
    // =========================================================================

    public function accept(PqrsTicket $ticket, User $user): PqrsTicket
    {
        return $this->workflow->apply($ticket, 'accept', $user, [], function (PqrsTicket $ticket) {
            $ticket->currentAssignment->update(['status' => 'accepted', 'notes' => 'Contratista aceptó el ticket.']);
        });
    }

    /**
     * Reporte de la visita confirmada: si es de diagnóstico registra el
     * diagnóstico; si es de trabajo, finaliza el trabajo.
     *
     * @param  array<int, UploadedFile>  $media
     */
    public function reportVisit(PqrsTicket $ticket, string $report, ?string $signatureBase64, array $media, User $user): PqrsTicket
    {
        $type = $ticket->status === PqrsWorkflow::IN_PROGRESS ? 'work' : 'diagnostic';
        $transition = $type === 'work' ? 'finish_work' : 'report_diagnosis';

        return $this->workflow->apply($ticket, $transition, $user, ['visit_type' => $type], function (PqrsTicket $ticket) use ($type, $report, $signatureBase64, $media, $user) {
            $schedule = $ticket->schedules()->where('type', $type)->whereNotNull('confirmed_at')->latest('confirmed_at')->first();

            if ($schedule === null) {
                throw new InvalidPqrsTransition('No hay una visita confirmada para reportar.');
            }

            VisitScheuldeReport::create([
                'schedule_id' => $schedule->id,
                'report' => $report,
                'reported_by' => $user->name,
                'signed_by' => $this->storeSignature($signatureBase64, $schedule->id),
            ]);

            $this->storeAttachments($ticket, $media, $user->name, $type === 'work' ? TicketAttachment::STAGE_WORK : TicketAttachment::STAGE_DIAGNOSTIC);
        });
    }

    /**
     * Fotos del daño agregadas después de radicar: por el arrendatario desde su
     * enlace de seguimiento, o por el operador (p. ej. las que llegaron por WhatsApp).
     * Sirven para que el técnico sepa qué va a encontrar antes de la visita.
     *
     * @param  array<int, UploadedFile>  $fotos
     */
    public function addDamagePhotos(PqrsTicket $ticket, array $fotos, ?User $user = null): int
    {
        if (in_array($ticket->status, [PqrsWorkflow::FINISHED, PqrsWorkflow::CLOSED, PqrsWorkflow::CANCELLED], true)) {
            throw new InvalidPqrsTransition('Esta solicitud ya terminó; no se pueden agregar fotos.');
        }

        return DB::transaction(function () use ($ticket, $fotos, $user) {
            // Bloquea el ticket para que dos envíos simultáneos no pasen el límite.
            PqrsTicket::whereKey($ticket->id)->lockForUpdate()->first();

            $actuales = $ticket->attachments()->where('stage', TicketAttachment::STAGE_REPORT)->count();
            $disponibles = TicketAttachment::MAX_REPORT_PHOTOS - $actuales;

            if ($disponibles <= 0 || count($fotos) > $disponibles) {
                throw new InvalidPqrsTransition($disponibles <= 0
                    ? 'Esta solicitud ya tiene el máximo de ' . TicketAttachment::MAX_REPORT_PHOTOS . ' fotos.'
                    : "Solo puedes agregar {$disponibles} foto(s) más.");
            }

            $autor = $user ? $user->name . ' (operador)' : $ticket->contact_name . ' (arrendatario)';
            $this->storeAttachments($ticket, $fotos, $autor, TicketAttachment::STAGE_REPORT);

            PqrstLog::create([
                'ticket_id' => $ticket->id,
                'user_id' => $user?->id,
                'event_type' => 'photos_added',
                'description' => sprintf('%s agregó %d foto(s) del daño.', $user ? 'El operador' : 'El arrendatario', count($fotos)),
                'old_values' => [],
                'new_values' => ['photos' => count($fotos)],
                'metadata' => [],
                'source' => $user ? PqrsWorkflow::ACTOR_OPERATOR : PqrsWorkflow::ACTOR_TENANT,
                'ip_address' => request()?->ip(),
                'user_agent' => request()?->userAgent(),
            ]);

            return count($fotos);
        });
    }

    /**
     * @param  array{labor_cost:float, material_cost:float, administrative_cost:float,
     *               description:string, pdf?:UploadedFile|null}  $data
     */
    public function submitQuote(PqrsTicket $ticket, Contractor $contractor, array $data, User $user): TicketQuote
    {
        $quote = null;

        // El total se calcula en el servidor; no se confía en el que envía el formulario.
        $total = round($data['labor_cost'] + $data['material_cost'] + $data['administrative_cost'], 2);

        $ticket = $this->workflow->apply($ticket, 'submit_quote', $user, ['total_amount' => $total], function (PqrsTicket $ticket) use ($contractor, $data, $total, &$quote) {
            // Una cotización nueva reemplaza cualquier pendiente anterior (caso recotización).
            $ticket->quotes()->where('status', 'pending')->update(['status' => 'superseded']);

            $quote = TicketQuote::create([
                'ticket_id' => $ticket->id,
                'contractor_id' => $contractor->id,
                'labor_cost' => $data['labor_cost'],
                'material_cost' => $data['material_cost'],
                'administrative_cost' => $data['administrative_cost'],
                'total_amount' => $total,
                'description' => $data['description'],
                'pdf_path' => isset($data['pdf']) ? $data['pdf']->store('quotes', 'public') : null,
            ]);

            $ticket->currentAssignment?->update(['status' => 'quoted']);
        });

        $ticket->loadMissing(['owner', 'tenant']);
        $this->notify($ticket->payer_email, new QuoteReadyForApproval($ticket, $quote));

        // Si paga el propietario, el arrendatario solo recibe el aviso; si paga el
        // arrendatario, ya recibió la cotización para aprobarla.
        if (! $ticket->tenant_pays) {
            $this->notify($ticket->contact_email, new GenerateTicketQuote($ticket, $quote));
        }

        return $quote;
    }

    /**
     * Cambia quién asume el costo (propietario ↔ arrendatario). Solo con el ticket
     * abierto y sin cotización aprobada. Si hay una cotización esperando
     * aprobación, se le cambia el enlace (el anterior deja de servir) y se envía
     * al nuevo responsable.
     *
     * No es un cambio de estado, así que no pasa por PqrsWorkflow, pero queda en
     * la bitácora del ticket.
     */
    public function changeCostBearer(PqrsTicket $ticket, string $costBearer, User $user): PqrsTicket
    {
        if (! array_key_exists($costBearer, PqrsTicket::COST_BEARERS)) {
            throw new InvalidPqrsTransition('Responsable del costo no válido.');
        }

        $pendingQuote = null;

        $ticket = DB::transaction(function () use ($ticket, $costBearer, $user, &$pendingQuote) {
            $ticket = PqrsTicket::whereKey($ticket->getKey())->lockForUpdate()->firstOrFail();

            if (! $ticket->cost_bearer_editable) {
                throw new InvalidPqrsTransition('No se puede cambiar quién asume el costo: el ticket está cerrado o ya tiene una cotización aprobada.');
            }

            $previous = $ticket->cost_bearer;

            if ($previous === $costBearer) {
                return $ticket;
            }

            $ticket->update(['cost_bearer' => $costBearer]);

            if ($ticket->status === PqrsWorkflow::QUOTED) {
                $pendingQuote = $ticket->quotes()->where('status', 'pending')->latest('id')->first();
                $pendingQuote?->update(['access_token' => Str::random(64)]);
            }

            PqrstLog::create([
                'ticket_id' => $ticket->id,
                'user_id' => $user->id,
                'event_type' => 'cost_bearer_changed',
                'description' => sprintf(
                    'El operador cambió quién asume el costo: de %s a %s.',
                    mb_strtolower(PqrsTicket::COST_BEARERS[$previous] ?? $previous),
                    mb_strtolower(PqrsTicket::COST_BEARERS[$costBearer])
                ) . ($pendingQuote ? ' La cotización pendiente se envió al nuevo responsable.' : ''),
                'old_values' => ['cost_bearer' => $previous],
                'new_values' => ['cost_bearer' => $costBearer],
                'metadata' => $pendingQuote ? ['quote_id' => $pendingQuote->id] : [],
                'source' => PqrsWorkflow::ACTOR_OPERATOR,
                'ip_address' => request()?->ip(),
                'user_agent' => request()?->userAgent(),
            ]);

            return $ticket;
        });

        if ($pendingQuote) {
            $ticket->loadMissing(['owner', 'tenant']);
            $this->notify($ticket->payer_email, new QuoteReadyForApproval($ticket, $pendingQuote->fresh()));
        }

        return $ticket;
    }

    public function startWork(PqrsTicket $ticket, User $user): PqrsTicket
    {
        return $this->workflow->apply($ticket, 'start_work', $user);
    }

    // =========================================================================
    // Arrendatario y propietario (páginas públicas con token)
    // =========================================================================

    /**
     * El arrendatario elige una de las fechas propuestas; con eso queda confirmada.
     * Con $operator, la elige la inmobiliaria en su nombre (gestión interna) y
     * $reason es obligatorio.
     */
    public function chooseDate(PqrsTicket $ticket, int $scheduleId, ?User $operator = null, ?string $reason = null): PqrsTicket
    {
        $type = $ticket->status === PqrsWorkflow::WORK_SCHEDULED ? 'work' : 'diagnostic';
        $transition = $type === 'work' ? 'choose_work' : 'choose_visit';

        $effects = function (PqrsTicket $ticket) use ($scheduleId, $type) {
            // La opción debe pertenecer a ESTE ticket y a la fase actual.
            $schedule = $ticket->schedules()
                ->whereKey($scheduleId)
                ->where('type', $type)
                ->whereNull('confirmed_at')
                ->first();

            if ($schedule === null) {
                throw new InvalidPqrsTransition('La fecha elegida ya no está disponible. Recarga la página.');
            }

            $schedule->update(['confirmed_at' => now()]);
        };

        return $this->workflow->apply(
            $ticket,
            $transition,
            $operator,
            ['schedule_id' => $scheduleId],
            $effects,
            $operator ? PqrsWorkflow::ACTOR_TENANT : null,
            $reason
        );
    }

    /**
     * Quien paga aprueba la cotización con su enlace. Con $operator, la aprueba la
     * inmobiliaria en su nombre: exige motivo y soporte (es el paso con dinero de
     * por medio), que queda como adjunto del ticket.
     */
    public function approveQuote(TicketQuote $quote, ?User $operator = null, ?string $reason = null, ?UploadedFile $support = null): PqrsTicket
    {
        $this->ensureQuoteIsCurrent($quote);
        $onBehalfOf = $operator ? $this->quotePayer($quote, $support) : null;

        return $this->workflow->apply(
            $quote->ticket,
            'approve_quote',
            $operator,
            ['quote_id' => $quote->id],
            function (PqrsTicket $ticket) use ($quote, $operator, $support) {
                $quote->update(['status' => 'approved', 'approved_at' => now(), 'approved_by' => $operator?->id]);
                $this->storeAuthorization($ticket, $operator, $support);
            },
            $onBehalfOf,
            $reason
        );
    }

    public function rejectQuote(TicketQuote $quote, ?string $rejectionReason, ?User $operator = null, ?string $reason = null, ?UploadedFile $support = null): PqrsTicket
    {
        $this->ensureQuoteIsCurrent($quote);
        $onBehalfOf = $operator ? $this->quotePayer($quote, $support) : null;

        return $this->workflow->apply(
            $quote->ticket,
            'reject_quote',
            $operator,
            ['quote_id' => $quote->id, 'reason' => $rejectionReason],
            function (PqrsTicket $ticket) use ($quote, $rejectionReason, $operator, $support) {
                $quote->update(['status' => 'rejected', 'rejection_reason' => $rejectionReason ?: 'Sin motivo especificado.']);
                $this->storeAuthorization($ticket, $operator, $support);
            },
            $onBehalfOf,
            $reason
        );
    }

    /**
     * Activa o desactiva la gestión interna. Queda en la bitácora.
     */
    public function setManagedInternally(PqrsTicket $ticket, bool $managed, User $user): PqrsTicket
    {
        return DB::transaction(function () use ($ticket, $managed, $user) {
            $ticket = PqrsTicket::whereKey($ticket->getKey())->lockForUpdate()->firstOrFail();

            if (! $ticket->is_open) {
                throw new InvalidPqrsTransition('El ticket ya está cerrado.');
            }

            if ($ticket->managed_internally === $managed) {
                return $ticket;
            }

            $ticket->update(['managed_internally' => $managed]);

            PqrstLog::create([
                'ticket_id' => $ticket->id,
                'user_id' => $user->id,
                'event_type' => 'managed_internally_changed',
                'description' => $managed
                    ? 'El operador activó la gestión interna: la inmobiliaria coordina los pasos de la parte ausente.'
                    : 'El operador desactivó la gestión interna.',
                'old_values' => ['managed_internally' => ! $managed],
                'new_values' => ['managed_internally' => $managed],
                'metadata' => [],
                'source' => PqrsWorkflow::ACTOR_OPERATOR,
                'ip_address' => request()?->ip(),
                'user_agent' => request()?->userAgent(),
            ]);

            return $ticket;
        });
    }

    // =========================================================================
    // Helpers
    // =========================================================================

    /**
     * Apartamento y arrendatario del radicado, solo cuando no hay ambigüedad.
     *
     * @return array{0: ?Apartment, 1: ?Tenant}
     */
    private function identifyReporter(array $data): array
    {
        if (! empty($data['condominio_id']) && ! empty($data['reported_block']) && ! empty($data['reported_unit'])) {
            $apartment = $this->findApartment((int) $data['condominio_id'], $data['reported_block'], $data['reported_unit']);

            return [$apartment, $apartment ? $this->findActiveTenant($apartment, $data['reporter_document']) : null];
        }

        $tenant = Tenant::where('document_number', trim($data['reporter_document']))->first();
        $apartments = $tenant ? $tenant->apartments()->wherePivot('active', true)->get() : collect();

        return [$apartments->count() === 1 ? $apartments->first() : null, $tenant];
    }

    /**
     * Quién reporta en el formulario público: un arrendatario registrado siempre es
     * "tenant"; si no, la respuesta opcional de la persona (o null si no respondió).
     */
    private function publicReporterType(?Tenant $tenant, ?string $answer): ?string
    {
        if ($tenant) {
            return PqrsTicket::REPORTER_TENANT;
        }

        return in_array($answer, PqrsTicket::PUBLIC_REPORTER_TYPES, true) ? $answer : null;
    }

    private function findApartment(int $condominioId, string $block, string $unit): ?Apartment
    {
        return Apartment::where('condominio_id', $condominioId)
            ->whereRaw('LOWER(TRIM(bloque)) = ?', [mb_strtolower(trim($block))])
            ->whereRaw('LOWER(TRIM(numero_apartamento)) = ?', [mb_strtolower(trim($unit))])
            ->first();
    }

    private function findActiveTenant(Apartment $apartment, string $document): ?Tenant
    {
        return $apartment->tenants()
            ->where('tenants.document_number', trim($document))
            ->wherePivot('active', true)
            ->first();
    }

    /**
     * Vincula al arrendatario con el apartamento si aún no lo está (acción del operador).
     */
    private function ensureTenantLivesIn(Tenant $tenant, Apartment $apartment): void
    {
        $alreadyLinked = $apartment->tenants()
            ->where('tenants.id', $tenant->id)
            ->wherePivot('active', true)
            ->exists();

        if (! $alreadyLinked) {
            $apartment->tenants()->attach($tenant->id, ['active' => true, 'started_at' => now()->toDateString()]);
        }
    }

    /** Al crear: gestión interna si la parte no es el arrendatario o no hay a quién contactar. */
    private function applyInternalManagementRule(PqrsTicket $ticket): void
    {
        if ($ticket->shouldBeManagedInternally()) {
            $ticket->update(['managed_internally' => true]);
        }
    }

    /** Parte en cuyo nombre se decide la cotización; exige el soporte. */
    private function quotePayer(TicketQuote $quote, ?UploadedFile $support): string
    {
        if ($support === null) {
            throw new InvalidPqrsTransition('Adjunta el soporte de la decisión (pantallazo, correo o documento).');
        }

        return $this->workflow->actorFor($quote->ticket, 'approve_quote');
    }

    private function storeAuthorization(PqrsTicket $ticket, ?User $operator, ?UploadedFile $support): void
    {
        if ($operator && $support) {
            $this->storeAttachments($ticket, [$support], $operator->name . ' (inmobiliaria)', TicketAttachment::STAGE_AUTHORIZATION);
        }
    }

    private function ensureQuoteIsCurrent(TicketQuote $quote): void
    {
        if ($quote->status !== 'pending') {
            throw new InvalidPqrsTransition('Esta cotización ya fue procesada o fue reemplazada por una más reciente.');
        }
    }

    private function logCreation(PqrsTicket $ticket, ?User $user, string $description): void
    {
        PqrstLog::create([
            'ticket_id' => $ticket->id,
            'user_id' => $user?->id,
            'event_type' => 'created',
            'description' => $description,
            'old_values' => [],
            'new_values' => [
                'status' => PqrsWorkflow::CREATED,
                'source' => $ticket->source,
                'channel' => $ticket->channel,
                'reporter_type' => $ticket->reporter_type,
                'cost_bearer' => $ticket->cost_bearer,
                'managed_internally' => $ticket->managed_internally,
            ],
            'metadata' => [],
            'source' => $user ? PqrsWorkflow::ACTOR_OPERATOR : PqrsWorkflow::ACTOR_TENANT,
            'ip_address' => request()?->ip(),
            'user_agent' => request()?->userAgent(),
        ]);
    }

    private function storeSignature(?string $base64, int $scheduleId): ?string
    {
        if (! $base64) {
            return null;
        }

        $data = base64_decode(str_contains($base64, ',') ? explode(',', $base64, 2)[1] : $base64, true);

        if ($data === false || $data === '') {
            return null;
        }

        $path = "signatures/signature_{$scheduleId}_" . now()->timestamp . '.png';
        Storage::disk('public')->put($path, $data);

        return $path;
    }

    /**
     * @param  array<int, UploadedFile>  $files
     */
    private function storeAttachments(PqrsTicket $ticket, array $files, string $uploadedBy, string $stage): void
    {
        $carpeta = match ($stage) {
            TicketAttachment::STAGE_REPORT => 'damage',
            TicketAttachment::STAGE_AUTHORIZATION => 'authorization',
            default => 'evidence',
        };

        foreach ($files as $file) {
            TicketAttachment::create([
                'pqrs_ticket_id' => $ticket->id,
                'original_name' => mb_substr($file->getClientOriginalName(), 0, 190),
                'file_path' => $file->store("tickets/{$ticket->id}/{$carpeta}", 'public'),
                'file_type' => $file->getMimeType(),
                'stage' => $stage,
                'uploaded_by' => mb_substr($uploadedBy, 0, 190),
            ]);
        }
    }

    /** "Detectado en el inventario de entrega #12 del 2026-12-04 — Cocina › Puerta (estado: Malo)." */
    private function inventoryOriginNote(InventoryIncident $incident, Inventario $inventario): string
    {
        return sprintf(
            'Detectado en el inventario de %s #%d del %s — %s%s.',
            mb_strtolower($inventario->inventory_type_label),
            $inventario->id,
            $inventario->fecha ? substr((string) $inventario->fecha, 0, 10) : 's. f.',
            $incident->location_label,
            $incident->item_condition ? " (estado: {$incident->item_condition})" : ''
        );
    }

    /** Copia las fotos de la incidencia al ticket como fotos del daño (las ve el técnico). */
    private function copyIncidentPhotos(InventoryIncident $incident, PqrsTicket $ticket, User $user): void
    {
        $disco = Storage::disk('public');

        foreach (array_slice($incident->photos ?? [], 0, TicketAttachment::MAX_REPORT_PHOTOS) as $foto) {
            if (! is_string($foto) || ! $disco->exists($foto)) {
                continue;
            }

            $destino = "tickets/{$ticket->id}/damage/" . Str::random(8) . '-' . basename($foto);
            $disco->copy($foto, $destino);

            TicketAttachment::create([
                'pqrs_ticket_id' => $ticket->id,
                'original_name' => mb_substr(basename($foto), 0, 190),
                'file_path' => $destino,
                'file_type' => $disco->mimeType($destino) ?: null,
                'stage' => TicketAttachment::STAGE_REPORT,
                'uploaded_by' => mb_substr($user->name . ' (inventario)', 0, 190),
            ]);
        }
    }

    private function notify(?string $email, Mailable $mail): void
    {
        if (! $email) {
            return;
        }

        try {
            Mail::to($email)->send($mail);
        } catch (Throwable $exception) {
            report($exception);
        }
    }
}
