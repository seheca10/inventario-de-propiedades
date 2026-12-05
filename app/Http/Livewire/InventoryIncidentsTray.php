<?php

namespace App\Http\Livewire;

use App\Exceptions\InvalidPqrsTransition;
use App\Models\Inventario;
use App\Models\InventoryIncident;
use App\Models\PqrsTicket;
use App\Services\Inventarios\InventoryIncidentForm;
use App\Services\Inventarios\InventoryIncidentService;
use Illuminate\Validation\Rule;
use Livewire\Component;

/**
 * Incidencias de un inventario (spec sprint 7): todas con su estado y, para
 * las pendientes, la bandeja para completarlas y convertirlas en PQRS o
 * descartarlas con motivo. Convertir y descartar exigen inventories.incidents,
 * verificado en el servidor en cada acción.
 */
class InventoryIncidentsTray extends Component
{
    public Inventario $inventario;

    /** Datos editables de las pendientes, por id. */
    public array $form = [];

    public function mount(Inventario $inventario): void
    {
        $this->inventario = $inventario;
        $this->cargarFormulario();
    }

    public function convert(int $incidentId)
    {
        $this->authorizeDecision();
        $incident = $this->pendiente($incidentId);

        $datos = $this->validate([
            "form.{$incidentId}.description" => 'required|string|max:2000',
            "form.{$incidentId}.category" => ['required', Rule::in(array_keys(config('pqrs.categories', [])))],
            "form.{$incidentId}.issue_type" => 'required|string|max:150',
            "form.{$incidentId}.priority" => ['required', Rule::in(InventoryIncidentForm::PRIORITIES)],
            "form.{$incidentId}.cost_bearer" => ['required', Rule::in(array_keys(PqrsTicket::COST_BEARERS))],
        ], [
            'form.*.description.required' => 'Describe el daño.',
            'form.*.category.required' => 'Elige la categoría.',
            'form.*.issue_type.required' => 'Elige el tipo de daño.',
        ])['form'][$incidentId];

        $servicio = app(InventoryIncidentService::class);

        try {
            $servicio->updateDetails($incident, $datos);
            $ticket = $servicio->convert($incident, auth()->user());
        } catch (InvalidPqrsTransition $e) {
            $this->addError("form.{$incidentId}.description", $e->getMessage());

            return null;
        }

        session()->flash('success', "Se creó el PQRS {$ticket->ticket_number}.");

        return redirect()->route('inventarios.incidents', $this->inventario);
    }

    public function dismiss(int $incidentId)
    {
        $this->authorizeDecision();
        $incident = $this->pendiente($incidentId);

        $motivo = $this->validate(
            ["form.{$incidentId}.dismissal_reason" => 'required|string|max:255'],
            ['form.*.dismissal_reason.required' => 'Indica por qué se descarta.']
        )['form'][$incidentId]['dismissal_reason'];

        try {
            app(InventoryIncidentService::class)->dismiss($incident, $motivo, auth()->user());
        } catch (InvalidPqrsTransition $e) {
            $this->addError("form.{$incidentId}.dismissal_reason", $e->getMessage());

            return null;
        }

        session()->flash('success', 'Incidencia descartada.');

        return redirect()->route('inventarios.incidents', $this->inventario);
    }

    public function updatedForm($valor, $clave): void
    {
        // Al cambiar la categoría, el tipo de daño anterior deja de aplicar.
        [$id, $campo] = array_pad(explode('.', (string) $clave, 2), 2, null);
        if ($campo === 'category' && ! in_array($this->form[$id]['issue_type'] ?? '', config("pqrs.categories.{$valor}", []), true)) {
            $this->form[$id]['issue_type'] = '';
        }
    }

    public function render()
    {
        return view('livewire.inventory-incidents-tray', [
            'incidencias' => $this->inventario->incidents()->with(['ticket:id,ticket_number,status', 'creator:id,name', 'decider:id,name'])->get(),
            'puedeDecidir' => (bool) auth()->user()?->can('inventories.incidents'),
        ]);
    }

    private function cargarFormulario(): void
    {
        foreach ($this->inventario->incidents()->where('status', InventoryIncident::STATUS_PENDING)->get() as $incident) {
            $this->form[$incident->id] = [
                'description' => (string) $incident->description,
                'category' => (string) $incident->category,
                'issue_type' => (string) $incident->issue_type,
                'priority' => $incident->priority ?: config('pqrs.default_priority', 'medium'),
                'cost_bearer' => $incident->cost_bearer,
                'dismissal_reason' => '',
            ];
        }
    }

    private function pendiente(int $incidentId): InventoryIncident
    {
        return $this->inventario->incidents()->where('status', InventoryIncident::STATUS_PENDING)->findOrFail($incidentId);
    }

    private function authorizeDecision(): void
    {
        abort_unless(auth()->user()?->can('inventories.incidents'), 403);
    }
}
