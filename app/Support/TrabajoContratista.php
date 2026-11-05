<?php

namespace App\Support;

use App\Models\PqrsTicket;
use App\Models\TicketAssignment;
use App\Models\TicketQuote;
use App\Models\TicketSchedule;
use App\Services\Pqrs\PqrsWorkflow as W;
use Illuminate\Support\Carbon;

/**
 * Lo que el contratista necesita saber de un trabajo asignado: en qué grupo va
 * (por hacer / en espera / historial), qué sigue, dónde es y qué puede hacer.
 *
 * Trabaja sobre relaciones ya cargadas (ver ContractorController::admin) para no
 * consultar la BD por cada tarjeta.
 */
class TrabajoContratista
{
    public const POR_HACER = 'por_hacer';
    public const EN_ESPERA = 'en_espera';
    public const HISTORIAL = 'historial';

    public readonly PqrsTicket $ticket;
    public readonly string $grupo;
    /** Acción principal del contratista ahora (accept, report_diagnosis, submit_quote, start_work, finish_work) o null. */
    public readonly ?string $accion;
    /** Visita relevante para el estado actual (confirmada o pendiente de confirmar). */
    public readonly ?TicketSchedule $visita;
    /** Si la acción depende de la fecha de la visita y aún no llega. */
    public readonly ?Carbon $disponibleDesde;
    public readonly string $siguientePaso;
    public readonly ?TicketQuote $cotizacionRechazada;

    public function __construct(public readonly TicketAssignment $asignacion)
    {
        $this->ticket = $ticket = $asignacion->ticket;
        $workflow = app(W::class);

        $this->visita = $this->visitaActual();
        $this->cotizacionRechazada = $ticket->quotes->where('status', 'rejected')->sortByDesc('id')->first();

        $accion = collect(['accept', 'report_diagnosis', 'submit_quote', 'start_work', 'finish_work'])
            ->first(fn ($paso) => $workflow->can($ticket, $paso));

        // Diagnóstico e inicio de obra se habilitan desde el día de la visita
        // (y siguen habilitados después, por si la visita se corrió un día).
        $fechaVisita = $this->visita?->scheduled_at;
        $this->disponibleDesde = in_array($accion, ['report_diagnosis', 'start_work'], true)
            && $fechaVisita && $fechaVisita->copy()->startOfDay()->isFuture()
                ? $fechaVisita : null;

        $this->accion = $accion;
        $this->grupo = match (true) {
            in_array($ticket->status, [W::FINISHED, W::CLOSED, W::CANCELLED], true) => self::HISTORIAL,
            $accion !== null && $this->disponibleDesde === null => self::POR_HACER,
            default => self::EN_ESPERA,
        };
        $this->siguientePaso = $this->describirSiguientePaso();
    }

    public function esHoy(): bool
    {
        return (bool) $this->visita?->scheduled_at?->isToday();
    }

    /** "Brisas del Norte · Bloque A · Apto 302" o lo que reportó el arrendatario. */
    public function ubicacion(): ?string
    {
        $apto = $this->ticket->apartment;
        $partes = $apto
            ? [$apto->condominio?->nombre, $apto->bloque ? 'Bloque ' . $apto->bloque : null, $apto->numero_apartamento ? 'Apto ' . $apto->numero_apartamento : null]
            : [$this->ticket->condominio?->nombre, $this->ticket->reported_block ? 'Bloque ' . $this->ticket->reported_block : null, $this->ticket->reported_unit ? 'Apto ' . $this->ticket->reported_unit : null];

        return implode(' · ', array_filter($partes)) ?: null;
    }

    public function enlaceMapa(): ?string
    {
        $condominio = $this->ticket->apartment?->condominio?->nombre ?? $this->ticket->condominio?->nombre;

        return $condominio
            ? 'https://www.google.com/maps/search/?api=1&query=' . rawurlencode($condominio . ', Cartagena, Colombia')
            : null;
    }

    public function enlaceWhatsApp(): ?string
    {
        $digitos = preg_replace('/\D/', '', (string) $this->ticket->contact_phone);
        if (strlen($digitos) < 7) {
            return null;
        }

        $numero = str_starts_with($digitos, '57') ? $digitos : '57' . $digitos;
        $mensaje = sprintf('Hola, soy el técnico de %s para la solicitud %s.', config('pqrs.agency_name', 'Cartagena Norte Inmobiliaria'), $this->ticket->ticket_number);

        return 'https://wa.me/' . $numero . '?text=' . rawurlencode($mensaje);
    }

    public function telefono(): ?string
    {
        $digitos = preg_replace('/\D/', '', (string) $this->ticket->contact_phone);

        return strlen($digitos) >= 7 ? $digitos : null;
    }

    /** Evento de Google Calendar para la visita confirmada (ventana de 1 hora). */
    public function enlaceCalendario(): ?string
    {
        if (! $this->visita?->confirmed_at || ! $this->visita->scheduled_at) {
            return null;
        }

        $inicio = $this->visita->scheduled_at;
        $tipo = $this->visita->type === 'work' ? 'Trabajo' : 'Diagnóstico';

        return 'https://calendar.google.com/calendar/render?' . http_build_query([
            'action' => 'TEMPLATE',
            'text' => "{$tipo} {$this->ticket->ticket_number} · {$this->ticket->issue_type}",
            'dates' => $inicio->format('Ymd\THis') . '/' . $inicio->copy()->addHour()->format('Ymd\THis'),
            'ctz' => 'America/Bogota',
            'details' => trim("Solicitud {$this->ticket->ticket_number}: {$this->ticket->category} / {$this->ticket->issue_type}\nContacto: {$this->ticket->contact_name} {$this->ticket->contact_phone}"),
            'location' => (string) $this->ubicacion(),
        ], '', '&', PHP_QUERY_RFC3986);
    }

    /** Diagnóstico ya reportado (se muestra al finalizar la obra). */
    public function diagnostico(): ?string
    {
        return $this->ticket->schedules
            ->where('type', 'diagnostic')
            ->flatMap(fn (TicketSchedule $s) => $s->reports)
            ->sortByDesc('id')
            ->first()?->report;
    }

    private function visitaActual(): ?TicketSchedule
    {
        $tipo = in_array($this->ticket->status, [W::APPROVED, W::WORK_SCHEDULED, W::WORK_CONFIRMED, W::IN_PROGRESS, W::FINISHED, W::CLOSED], true)
            ? 'work' : 'diagnostic';
        $visitas = $this->ticket->schedules->where('type', $tipo);

        return $visitas->whereNotNull('confirmed_at')->sortByDesc('confirmed_at')->first()
            ?? $visitas->sortBy('scheduled_at')->first();
    }

    private function describirSiguientePaso(): string
    {
        $fecha = fn () => $this->visita?->scheduled_at
            ? ucfirst($this->visita->scheduled_at->translatedFormat('l j \d\e F')) . ' a las ' . $this->visita->scheduled_at->format('g:i A')
            : null;

        return match ($this->ticket->status) {
            W::ASSIGNED_PENDING_ACCEPT => 'Revisa el caso y acéptalo para que agendemos la visita.',
            W::ASSIGNED => 'Aceptado. El operador está proponiendo fechas de visita al arrendatario.',
            W::VISIT_SCHEDULED => 'Esperando que el arrendatario elija la fecha del diagnóstico.',
            W::VISIT_CONFIRMED => $this->disponibleDesde
                ? 'Visita de diagnóstico: ' . $fecha() . '.'
                : 'Haz la visita y registra el diagnóstico con fotos.',
            W::DIAGNOSED => $this->cotizacionRechazada
                ? 'El propietario rechazó la cotización anterior. Envía una nueva.'
                : 'Envía la cotización para que el propietario la apruebe.',
            W::QUOTED => 'Cotización enviada. Esperando aprobación del propietario.',
            W::REJECTED => 'El propietario rechazó la cotización. El operador te indicará cómo seguir.',
            W::APPROVED => 'Cotización aprobada. El operador está agendando el trabajo.',
            W::WORK_SCHEDULED => 'Esperando que el arrendatario elija la fecha del trabajo.',
            W::WORK_CONFIRMED => $this->disponibleDesde
                ? 'Trabajo programado: ' . $fecha() . '.'
                : 'Inicia el trabajo cuando llegues al inmueble.',
            W::IN_PROGRESS => 'Trabajo en ejecución. Al terminar, finalízalo con fotos y la firma del arrendatario.',
            W::FINISHED => 'Trabajo entregado. El operador cerrará la solicitud.',
            W::CLOSED => 'Solicitud cerrada.',
            W::CANCELLED => 'Solicitud cancelada.',
            default => 'En proceso con el operador.',
        };
    }
}
