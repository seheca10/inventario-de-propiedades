<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Contractor;
use App\Models\PqrsTicket;
use App\Models\SystemSetting;
use App\Exceptions\InvalidPqrsTransition;
use App\Services\PqrsService;
use App\Support\TrabajoContratista;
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
        $contractor = Contractor::where('user_id', $request->user()->id)->firstOrFail();

        // Todo lo que pintan las tarjetas, de una vez (antes eran varias consultas por tarjeta).
        $trabajos = $contractor->ticketAssignments()
            // Las asignaciones que pasaron a otro contratista ya no son suyas.
            ->where(fn ($q) => $q->whereNull('status')->orWhere('status', '!=', 'reassigned'))
            ->with([
                'ticket.tenant', 'ticket.condominio', 'ticket.apartment.condominio',
                'ticket.quotes', 'ticket.schedules.reports', 'ticket.assignments', 'ticket.damagePhotos',
            ])
            ->orderByDesc('assigned_at')
            ->orderByDesc('id')
            ->get()
            ->filter(fn ($asignacion) => $asignacion->ticket)
            ->map(fn ($asignacion) => new TrabajoContratista($asignacion));

        $porGrupo = fn (string $grupo) => $trabajos->where('grupo', $grupo)->values();

        return view('admin.contractors.home-contractor', [
            'contractor' => $contractor,
            'grupos' => [
                // Lo más próximo primero.
                TrabajoContratista::POR_HACER => $porGrupo(TrabajoContratista::POR_HACER)
                    ->sortBy(fn ($t) => $t->visita?->scheduled_at?->timestamp ?? PHP_INT_MAX)->values(),
                TrabajoContratista::EN_ESPERA => $porGrupo(TrabajoContratista::EN_ESPERA),
                TrabajoContratista::HISTORIAL => $porGrupo(TrabajoContratista::HISTORIAL),
            ],
            'visitasHoy' => $trabajos->filter(fn ($t) => $t->esHoy() && $t->visita?->confirmed_at && $t->grupo !== TrabajoContratista::HISTORIAL)->count(),
            'tarifaAdministrativa' => self::tarifaAdministrativa(),
        ]);
    }

    /** Tarifa administrativa de la inmobiliaria: la misma que se muestra y la que se cobra. */
    public static function tarifaAdministrativa(): float
    {
        return (float) SystemSetting::get('quote_administrative_fee', 0);
    }

    /**
     * El diagnóstico y el inicio de obra se habilitan desde el día de la visita confirmada.
     */
    private function asegurarQueLlegoLaVisita(PqrsTicket $ticket, string $tipo): void
    {
        $visita = $ticket->schedules()->where('type', $tipo)->whereNotNull('confirmed_at')->latest('confirmed_at')->first();

        if ($visita && $visita->scheduled_at->copy()->startOfDay()->isFuture()) {
            throw new InvalidPqrsTransition('Esta acción se habilita el día de la visita (' . $visita->scheduled_at->format('d/m/Y') . ').');
        }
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
            'administrative_cost' => self::tarifaAdministrativa(),
            'description' => $data['description'],
            'pdf' => $request->file('pdf_path'),
        ], $request->user());

        return redirect()->route('contractors.admin')
            ->with('success', 'Cotización enviada al ' . mb_strtolower($ticket->cost_bearer_label) . ' para su aprobación.');
    }

    public function startWork(Request $request, PqrsTicket $ticket)
    {
        $this->authorize('work', $ticket);
        $this->asegurarQueLlegoLaVisita($ticket, 'work');

        $this->pqrs->startWork($ticket, $request->user());

        return redirect()->route('contractors.admin')->with('success', 'Trabajo iniciado. Al terminar, registra el reporte con evidencias.');
    }

    /**
     * Formulario para reportar la visita confirmada (diagnóstico o trabajo).
     */
    public function reportVisitForm(PqrsTicket $ticket)
    {
        $this->authorize('work', $ticket);

        $esTrabajo = $ticket->status === 'in_progress';
        if (! $esTrabajo && $ticket->status !== 'visit_scheduled_confirmed') {
            return redirect()->route('contractors.admin')->with('error', 'Esta solicitud no tiene una visita pendiente por reportar.');
        }
        $this->asegurarQueLlegoLaVisita($ticket, $esTrabajo ? 'work' : 'diagnostic');

        $ticket->load(['tenant', 'condominio', 'apartment.condominio', 'quotes', 'schedules.reports', 'assignments', 'damagePhotos']);
        $asignacion = $ticket->assignments->sortByDesc('id')->first() ?? new \App\Models\TicketAssignment();
        $asignacion->setRelation('ticket', $ticket);

        return view('admin.contractors.register-schedule', [
            'trabajo' => new TrabajoContratista($asignacion),
            'esTrabajo' => $esTrabajo,
        ]);
    }

    public function reportVisit(Request $request, PqrsTicket $ticket)
    {
        $this->authorize('work', $ticket);
        $this->asegurarQueLlegoLaVisita($ticket, $ticket->status === 'in_progress' ? 'work' : 'diagnostic');

        $data = $request->validate([
            'report' => 'required|string|max:5000',
            // Firma dibujada en el lienzo (PNG en base64).
            'firma_arrendador' => ['nullable', 'string', 'max:3000000', 'regex:#^data:image/png;base64,[A-Za-z0-9+/=]+$#'],
            'media' => 'nullable|array|max:15',
            'media.*' => 'file|mimes:jpg,jpeg,png,webp,heic,mp4,mov,avi|max:20480',
        ], [
            'report.required' => 'Describe lo que encontraste o lo que hiciste.',
            'firma_arrendador.regex' => 'La firma no es válida. Bórrala y vuelve a firmar.',
            'media.max' => 'Puedes adjuntar hasta 15 archivos.',
            'media.*.max' => 'Cada archivo puede pesar máximo 20 MB.',
            'media.*.mimes' => 'Solo se aceptan fotos (JPG, PNG, WEBP, HEIC) o videos (MP4, MOV, AVI).',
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
