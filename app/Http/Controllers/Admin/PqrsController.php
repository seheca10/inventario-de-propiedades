<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Contractor;
use App\Models\Owner;
use App\Models\PqrsTicket;
use App\Models\TicketAttachment;
use App\Services\PqrsService;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * Acciones del operador sobre tickets PQRS. Cada acción valida su formulario y
 * delega en PqrsService; el orden de los pasos lo garantiza PqrsWorkflow (un
 * paso fuera de orden vuelve atrás con mensaje, ver Exceptions\Handler).
 */
class PqrsController extends Controller
{
    public function __construct(private PqrsService $pqrs)
    {
    }

    public function index()
    {
        return view('admin.pqrs.index');
    }

    /**
     * Formulario público de radicación (Livewire Pqrs\CreateForm).
     */
    public function create()
    {
        return view('admin.pqrs.create');
    }

    public function showTicket(PqrsTicket $pqrs)
    {
        $pqrs->load([
            'attachments',
            'assignments.contractor',
            'currentAssignment.contractor',
            'owner',
            'tenant',
            'apartment.condominio',
            'condominio',
            'quotes',
            'schedules',
            'logs.user',
            'rating',
            'closure',
        ]);

        return view('admin.pqrs.show-admin', [
            'ticket' => $pqrs,
            'contractors' => Contractor::where('active', true)->orderBy('name')->get(),
            'owners' => Owner::orderBy('name')->get(),
        ]);
    }

    public function assignTicket(Request $request, PqrsTicket $ticket)
    {
        $data = $request->validate([
            'contractor_id' => 'required|exists:contractors,id',
        ]);

        $this->pqrs->assign($ticket, Contractor::findOrFail($data['contractor_id']), $request->user());

        return redirect()->route('pqrs.show-admin', $ticket)
            ->with('success', 'Ticket asignado. Notifica al contratista por WhatsApp para que lo acepte.');
    }

    /**
     * Propone 3 fechas de visita (diagnóstico) o de trabajo.
     */
    public function scheduleVisit(Request $request, PqrsTicket $ticket)
    {
        $data = $request->validate([
            'type' => 'required|in:diagnostic,work',
            'option_1' => 'required|date|after:now',
            'option_2' => 'required|date|after:now|different:option_1',
            'option_3' => 'required|date|after:now|different:option_1|different:option_2',
        ], [
            'after' => 'Las fechas propuestas deben ser futuras.',
            'different' => 'Las tres fechas propuestas deben ser distintas.',
        ]);

        $this->pqrs->proposeDates($ticket, $data['type'], [$data['option_1'], $data['option_2'], $data['option_3']], $request->user());

        return redirect()->route('pqrs.show-admin', $ticket)
            ->with('success', 'Fechas propuestas. Envía el enlace al arrendatario por WhatsApp para que elija.');
    }

    public function requestRequote(Request $request, PqrsTicket $ticket)
    {
        $this->pqrs->requestRequote($ticket, $request->user());

        return redirect()->route('pqrs.show-admin', $ticket)
            ->with('success', 'Se habilitó una nueva cotización para el contratista.');
    }

    public function closeTicket(Request $request, PqrsTicket $ticket)
    {
        $data = $request->validate([
            'rating' => 'required|integer|min:1|max:5',
            'final_cost' => 'required|numeric|min:0',
            'comment' => 'nullable|string|max:1000',
            'summary' => 'nullable|string|max:1000',
        ]);

        $this->pqrs->close($ticket, $data, $request->user());

        return redirect()->route('pqrs.show-admin', $ticket)
            ->with('success', "Ticket {$ticket->ticket_number} cerrado correctamente.");
    }

    /**
     * El operador carga fotos del daño que recibió por otro medio (p. ej. WhatsApp).
     */
    public function addPhotos(Request $request, PqrsTicket $ticket)
    {
        $request->validate(TicketAttachment::reglasFotosDelDano(), TicketAttachment::mensajesFotosDelDano());

        $total = $this->pqrs->addDamagePhotos($ticket, $request->file('fotos', []), $request->user());

        return redirect()->to(route('pqrs.show-admin', $ticket) . '#fotos')
            ->with('success', "Se agregaron {$total} foto(s). El técnico ya puede verlas.");
    }

    public function cancelTicket(Request $request, PqrsTicket $ticket)
    {
        $data = $request->validate([
            'reason' => 'required|string|max:1000',
        ], [
            'reason.required' => 'Indica el motivo de la cancelación.',
        ]);

        $this->pqrs->cancel($ticket, $data['reason'], $request->user());

        return redirect()->route('pqrs.show-admin', $ticket)
            ->with('success', "Ticket {$ticket->ticket_number} cancelado.");
    }

    /**
     * Cambia quién asume el costo (y por tanto quién aprueba la cotización).
     */
    public function updateCostBearer(Request $request, PqrsTicket $ticket)
    {
        $data = $request->validate([
            'cost_bearer' => ['required', Rule::in(array_keys(PqrsTicket::COST_BEARERS))],
        ], [
            'cost_bearer.required' => 'Indica quién asume el costo.',
            'cost_bearer.in' => 'Indica quién asume el costo.',
        ]);

        $ticket = $this->pqrs->changeCostBearer($ticket, $data['cost_bearer'], $request->user());

        return redirect()->route('pqrs.show-admin', $ticket)
            ->with('success', "El costo del ticket {$ticket->ticket_number} queda a cargo del " . mb_strtolower($ticket->cost_bearer_label) . '.');
    }
}
