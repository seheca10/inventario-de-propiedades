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
            'inventoryIncident.inventario.user',
            'inventoryIncident.creator',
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
     * Activa o desactiva la gestión interna del ticket.
     */
    public function updateInternalManagement(Request $request, PqrsTicket $ticket)
    {
        $data = $request->validate(['managed_internally' => 'required|boolean']);

        $ticket = $this->pqrs->setManagedInternally($ticket, (bool) $data['managed_internally'], $request->user());

        return redirect()->route('pqrs.show-admin', $ticket)
            ->with('success', $ticket->managed_internally
                ? 'Gestión interna activada: puedes hacer los pasos del arrendatario o del propietario en su nombre.'
                : 'Gestión interna desactivada.');
    }

    /**
     * El operador elige la fecha propuesta en nombre del arrendatario.
     */
    public function chooseDateOnBehalf(Request $request, PqrsTicket $ticket)
    {
        $data = $request->validate([
            'schedule_id' => 'required|integer',
        ] + $this->onBehalfRules(), [
            'schedule_id.required' => 'Selecciona una de las fechas propuestas.',
        ] + $this->onBehalfMessages());

        $this->pqrs->chooseDate($ticket, (int) $data['schedule_id'], $request->user(), $this->onBehalfReason($data));

        return redirect()->route('pqrs.show-admin', $ticket)
            ->with('success', 'Fecha confirmada en nombre del arrendatario.');
    }

    /**
     * El operador aprueba o rechaza la cotización en nombre de quien paga, con soporte.
     */
    public function decideQuoteOnBehalf(Request $request, PqrsTicket $ticket)
    {
        $data = $request->validate([
            'decision' => 'required|in:approve,reject',
            'rejection_reason' => 'nullable|required_if:decision,reject|string|max:1000',
            'support' => 'required|file|mimes:jpg,jpeg,png,webp,pdf|max:8192',
        ] + $this->onBehalfRules(), [
            'decision.required' => 'Indica si se aprueba o se rechaza.',
            'rejection_reason.required_if' => 'Indica por qué se rechaza la cotización.',
            'support.required' => 'Adjunta el soporte de la decisión (pantallazo, correo o documento).',
            'support.mimes' => 'El soporte debe ser una imagen (JPG, PNG, WEBP) o un PDF.',
            'support.max' => 'El soporte puede pesar máximo 8 MB.',
        ] + $this->onBehalfMessages());

        $quote = $ticket->quotes()->where('status', 'pending')->latest('id')->first();

        if ($quote === null) {
            return back()->with('error', 'No hay una cotización pendiente de aprobación.');
        }

        $reason = $this->onBehalfReason($data);

        if ($data['decision'] === 'approve') {
            $this->pqrs->approveQuote($quote, $request->user(), $reason, $request->file('support'));
        } else {
            $this->pqrs->rejectQuote($quote, $data['rejection_reason'], $request->user(), $reason, $request->file('support'));
        }

        return redirect()->route('pqrs.show-admin', $ticket)
            ->with('success', sprintf(
                'Cotización %s en nombre del %s.',
                $data['decision'] === 'approve' ? 'aprobada' : 'rechazada',
                mb_strtolower($ticket->cost_bearer_label)
            ));
    }

    /** Motivo para actuar en nombre de otro: uno de la lista, o "Otro" con detalle. */
    private function onBehalfRules(): array
    {
        return [
            'on_behalf_reason' => ['required', Rule::in([...PqrsTicket::ON_BEHALF_REASONS, 'Otro'])],
            'on_behalf_detail' => 'nullable|required_if:on_behalf_reason,Otro|string|max:200',
        ];
    }

    private function onBehalfMessages(): array
    {
        return [
            'on_behalf_reason.required' => 'Indica por qué la inmobiliaria actúa en nombre de la otra parte.',
            'on_behalf_reason.in' => 'Indica por qué la inmobiliaria actúa en nombre de la otra parte.',
            'on_behalf_detail.required_if' => 'Describe el motivo.',
        ];
    }

    private function onBehalfReason(array $data): string
    {
        $detail = trim((string) ($data['on_behalf_detail'] ?? ''));

        if ($data['on_behalf_reason'] === 'Otro') {
            return $detail;
        }

        return $detail === '' ? $data['on_behalf_reason'] : "{$data['on_behalf_reason']} ({$detail})";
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
