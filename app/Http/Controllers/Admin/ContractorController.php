<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Contractor;
use App\Models\PqrsTicket;
use App\Models\SystemSetting;
use App\Services\PqrsService;
use Illuminate\Http\Request;

class ContractorController extends Controller
{
    public function __construct(private PqrsService $pqrs)
    {
    }

    // =========================================================================
    // Gestión de contratistas (operador, permiso contractors.manage)
    // =========================================================================

    public function index()
    {
        $contractors = Contractor::all();

        return view('admin.contractors.index', compact('contractors'));
    }

    public function store(Request $request)
    {
        $validatedData = $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|email|unique:contractors,email',
            'phone' => 'nullable|string|max:20',
        ]);

        Contractor::create($validatedData);

        return redirect()->route('contractors.index')->with('success', 'Contratista creado correctamente.');
    }

    public function update(Request $request, Contractor $contractor)
    {
        $validatedData = $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|email|unique:contractors,email,' . $contractor->id,
            'phone' => 'nullable|string|max:20',
        ]);

        $contractor->update($validatedData);

        return redirect()->route('contractors.index')->with('success', 'Contratista actualizado correctamente.');
    }

    public function destroy(Contractor $contractor)
    {
        $contractor->delete();

        return redirect()->route('contractors.index')->with('success', 'Contratista eliminado correctamente.');
    }

    /**
     * Información del contratista y sus trabajos, vista por el operador.
     */
    public function show(Contractor $contractor)
    {
        $contractor->load(['user', 'ticketAssignments', 'assignedTickets', 'reports']);

        return view('admin.contractors.show-info-contractor', compact('contractor'));
    }

    // =========================================================================
    // Panel del contratista (permiso contractor.admin). Cada acción sobre un
    // ticket exige ser su contratista vigente (PqrsTicketPolicy::work).
    // =========================================================================

    public function admin(Request $request)
    {
        $contractor = Contractor::with([
            // Las asignaciones que pasaron a otro contratista ya no son suyas.
            'ticketAssignments' => fn ($query) => $query
                ->where(fn ($q) => $q->whereNull('status')->orWhere('status', '!=', 'reassigned'))
                ->orderBy('created_at', 'desc'),
            'ticketAssignments.ticket.assignments',
            'ticketAssignments.ticket.quotes',
            'ticketAssignments.ticket.owner',
        ])
            ->where('user_id', $request->user()->id)
            ->firstOrFail();

        return view('admin.contractors.home-contractor', compact('contractor'));
    }

    public function acceptAssignment(Request $request, PqrsTicket $ticket)
    {
        $this->authorize('work', $ticket);

        $this->pqrs->accept($ticket, $request->user());

        return redirect()->route('contractors.admin')->with('success', 'Aceptaste el ticket. El operador agendará la visita de diagnóstico.');
    }

    public function generateQuote(Request $request, PqrsTicket $ticket)
    {
        $this->authorize('work', $ticket);

        $data = $request->validate([
            'labor_cost' => 'required|numeric|min:0',
            'material_cost' => 'required|numeric|min:0',
            'description' => 'required|string',
            'pdf_path' => 'nullable|file|mimes:pdf,jpg,jpeg,png|max:2048',
        ]);

        $this->pqrs->submitQuote($ticket, $request->user()->contractor, [
            'labor_cost' => (float) $data['labor_cost'],
            'material_cost' => (float) $data['material_cost'],
            // La tarifa administrativa la fija la inmobiliaria, no el formulario.
            'administrative_cost' => (float) SystemSetting::get('quote_administrative_fee', 0),
            'description' => $data['description'],
            'pdf' => $request->file('pdf_path'),
        ], $request->user());

        return redirect()->route('contractors.admin')->with('success', 'Cotización enviada al propietario para su aprobación.');
    }

    public function startWork(Request $request, PqrsTicket $ticket)
    {
        $this->authorize('work', $ticket);

        $this->pqrs->startWork($ticket, $request->user());

        return redirect()->route('contractors.admin')->with('success', 'Trabajo iniciado. Al terminar, registra el reporte con evidencias.');
    }

    /**
     * Formulario para reportar la visita confirmada (diagnóstico o trabajo).
     */
    public function reportVisitForm(PqrsTicket $ticket)
    {
        $this->authorize('work', $ticket);

        return view('admin.contractors.register-schedule', [
            'ticket' => $ticket,
            'contractor' => auth()->user()->contractor,
            'schedule' => $ticket->schedules()->whereNotNull('confirmed_at')->latest('confirmed_at')->first(),
        ]);
    }

    public function reportVisit(Request $request, PqrsTicket $ticket)
    {
        $this->authorize('work', $ticket);

        $data = $request->validate([
            'report' => 'required|string',
            'firma_arrendador' => 'nullable|string',
            'media' => 'nullable|array',
            'media.*' => 'file|mimes:jpg,jpeg,png,mp4,mov,avi|max:20480',
        ]);

        $ticket = $this->pqrs->reportVisit(
            $ticket,
            $data['report'],
            $data['firma_arrendador'] ?? null,
            $request->file('media', []),
            $request->user()
        );

        $message = $ticket->status === 'finished'
            ? 'Trabajo finalizado y reportado. El operador cerrará el ticket.'
            : 'Diagnóstico registrado. Ya puedes cargar la cotización.';

        return redirect()->route('contractors.admin')->with('success', $message);
    }
}
