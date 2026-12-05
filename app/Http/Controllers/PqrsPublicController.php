<?php

namespace App\Http\Controllers;

use App\Models\PqrsTicket;
use App\Models\TicketAttachment;
use App\Models\TicketQuote;
use App\Services\CalendarService;
use App\Services\Pqrs\PqrsWorkflow;
use App\Services\PqrsService;
use Illuminate\Http\Request;

/**
 * Páginas públicas del PQRS (sin login).
 *
 * El acceso se da por tokens secretos de 64 caracteres, nunca por el id
 * consecutivo del ticket:
 *  - arrendatario: pqrs_tickets.public_token (seguimiento y elección de fecha)
 *  - propietario:  ticket_quotes.access_token (aprobar o rechazar la cotización)
 */
class PqrsPublicController extends Controller
{
    public function __construct(private PqrsService $pqrs)
    {
    }

    // =========================================================================
    // Arrendatario
    // =========================================================================

    public function show(string $token)
    {
        $ticket = $this->ticketByToken($token)->load([
            'currentAssignment.contractor',
            'schedules',
            'rating',
            'closure',
            'quotes',
            'damagePhotos',
        ]);

        return view('admin.pqrs.tenant.show-pqrs-status', compact('ticket'));
    }

    /**
     * El arrendatario agrega fotos del daño desde su enlace de seguimiento.
     */
    public function addPhotos(Request $request, string $token)
    {
        $ticket = $this->ticketByToken($token);
        $request->validate(TicketAttachment::reglasFotosDelDano(), TicketAttachment::mensajesFotosDelDano());

        $total = $this->pqrs->addDamagePhotos($ticket, $request->file('fotos', []));

        return redirect()->to(route('pqrs.public.show', $token) . '#fotos')
            ->with('success', $total === 1 ? '¡Gracias! Recibimos tu foto.' : "¡Gracias! Recibimos tus {$total} fotos.");
    }

    public function schedule(string $token)
    {
        $ticket = $this->ticketByToken($token);
        $phase = $this->schedulePhase($ticket);

        $schedules = $phase
            ? $ticket->schedules()->where('type', $phase)->whereNull('confirmed_at')->orderBy('scheduled_at')->get()
            : collect();

        $confirmed = $ticket->schedules()->whereNotNull('confirmed_at')->latest('confirmed_at')->first();

        return view('admin.pqrs.tenant.view-schedule', [
            'ticket' => $ticket,
            'schedules' => $schedules,
            'confirmedSchedule' => $confirmed,
            'calendarData' => $confirmed ? [$confirmed->id => CalendarService::generateAllCalendarLinks($confirmed)] : [],
            'canChoose' => $phase !== null,
        ]);
    }

    public function confirmSchedule(Request $request, string $token)
    {
        $ticket = $this->ticketByToken($token);

        $data = $request->validate([
            'selected_option' => 'required|integer',
        ], [
            'selected_option.required' => 'Selecciona una de las fechas propuestas.',
        ]);

        $this->pqrs->chooseDate($ticket, (int) $data['selected_option']);

        return redirect()->route('pqrs.public.schedule', $token)
            ->with('success', '¡Listo! Tu fecha quedó confirmada. El técnico ya fue informado.');
    }

    // =========================================================================
    // Propietario
    // =========================================================================

    public function quote(string $quoteToken)
    {
        $quote = $this->quoteByToken($quoteToken);

        return view('admin.pqrs.tenant.view-quote', [
            'ticket' => $quote->ticket,
            'quote' => $quote,
            'quoteToken' => $quoteToken,
        ]);
    }

    public function approveQuote(string $quoteToken)
    {
        $this->pqrs->approveQuote($this->quoteByToken($quoteToken));

        return redirect()->route('pqrs.public.quote', $quoteToken)
            ->with('success', 'Cotización aprobada. La inmobiliaria coordinará la fecha del trabajo.');
    }

    public function rejectQuote(Request $request, string $quoteToken)
    {
        $data = $request->validate([
            'rejection_reason' => 'nullable|string|max:1000',
        ]);

        $this->pqrs->rejectQuote($this->quoteByToken($quoteToken), $data['rejection_reason'] ?? null);

        return redirect()->route('pqrs.public.quote', $quoteToken)
            ->with('success', 'Cotización rechazada. La inmobiliaria se comunicará con usted.');
    }

    // =========================================================================

    private function ticketByToken(string $token): PqrsTicket
    {
        return PqrsTicket::where('public_token', $token)->firstOrFail();
    }

    private function quoteByToken(string $token): TicketQuote
    {
        return TicketQuote::with('ticket')->where('access_token', $token)->firstOrFail();
    }

    /**
     * Tipo de fecha que el arrendatario puede elegir ahora, o null si ninguna.
     */
    private function schedulePhase(PqrsTicket $ticket): ?string
    {
        return match ($ticket->status) {
            PqrsWorkflow::VISIT_SCHEDULED => 'diagnostic',
            PqrsWorkflow::WORK_SCHEDULED => 'work',
            default => null,
        };
    }
}
