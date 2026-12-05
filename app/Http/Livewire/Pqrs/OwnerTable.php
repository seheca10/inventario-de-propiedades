<?php

namespace App\Http\Livewire\Pqrs;

use App\Imports\OwnersImport;
use App\Models\Condominio;
use Livewire\Component;
use Livewire\WithPagination;
use App\Models\Owner;
use App\Models\Tenant;
use App\Models\Apartment;
use App\Models\Inventario;
use App\Services\Inventarios\InventoryPropertyResolver;
use App\Support\UnitAddress;
use Illuminate\Validation\Rule;
use Livewire\WithFileUploads;
use Maatwebsite\Excel\Facades\Excel;

class OwnerTable extends Component
{
    use WithPagination, WithFileUploads;

    // Lista
    public string $search = '';

    // Formulario
    public ?int $editingId = null;
    public string $name    = '';
    public string $phone   = '';
    public string $email   = '';

    public $importFile = '';

    // Campos para el formulario de añadir propiedad
    public ?int $selectedCondominioId = null;
    public ?int $ownerId = null;
    public string $groupingType = 'tower';
    public string $bloque = '';
    public string $unitType = 'apartment';
    public string $apartmentNumber = '';

    /** Inventarios sin vincular que coinciden con el apartamento recién creado. */
    public ?int $suggestionsApartmentId = null;
    public array $suggestedInventories = [];
    public $condominios = [];

    public string $tenantName = '';
    public string $tenantDocumentType = '';
    public string $tenantDocumentNumber = '';
    public string $tenantEmail = '';
    public string $tenantPhone = '';

    // UI
    public bool $showForm    = false;
    public bool $showConfirm = false;
    public ?int $deleteId    = null;
    public bool $importing = false;
    public bool $showAddPropertyForm = false;

    protected function rules(): array
    {
        return [
            'name'    => 'required|string|max:150',
            'phone'   => 'required|string|max:20',
            'email'   => 'required|email|max:150|unique:owners,email,' . ($this->editingId ?? 'NULL'),
        ];
    }

    protected array $messages = [
        'name.required'  => 'El nombre es obligatorio.',
        'phone.required' => 'El teléfono es obligatorio.',
        'email.required' => 'El email es obligatorio.',
        'email.email'    => 'El email no tiene un formato válido.',
        'email.unique'   => 'Ya existe un propietario con este email.',
    ];

    public function updatingSearch() { $this->resetPage(); }

    // Abrir formulario vacío para crear
    public function create(): void
    {
        $this->resetForm();
        $this->showForm = true;
    }

    // Cargar datos para editar
    public function edit(int $id): void
    {
        $owner = Owner::findOrFail($id);
        $this->editingId = $id;
        $this->name      = $owner->name;
        $this->phone     = $owner->phone;
        $this->email     = $owner->email;
        $this->showForm  = true;
    }

    // Guardar (crear o actualizar)
    public function save(): void
    {
        $data = $this->validate();

        if ($this->editingId) {
            Owner::findOrFail($this->editingId)->update($data);
            session()->flash('success', 'Propietario actualizado correctamente.');
        } else {
            Owner::create($data);
            session()->flash('success', 'Propietario creado correctamente.');
        }

        $this->resetForm();
        $this->showForm = false;
    }

    // Confirmar eliminación
    public function confirmDelete(int $id): void
    {
        $this->deleteId     = $id;
        $this->showConfirm  = true;
    }

    public function cancelDelete(): void
    {
        $this->deleteId    = null;
        $this->showConfirm = false;
    }

    public function destroy(): void
    {
        if ($this->deleteId) {
            Owner::findOrFail($this->deleteId)->delete();
            session()->flash('success', 'Propietario eliminado.');
        }
        $this->cancelDelete();
    }

    public function cancel(): void
    {
        $this->resetForm();
        $this->showForm = false;
    }

    private function resetForm(): void
    {
        $this->editingId = null;
        $this->name      = '';
        $this->phone     = '';
        $this->email     = '';
        $this->resetValidation();
    }

    public function showImportForm(): void
    {
        $this->importing = true;
    }

    public function cancelImport(): void
    {
        $this->importing = false;
        $this->importFile = null;
    }

    public function importOwners()
    {
        $this->validate([
            'importFile' => 'required|file|mimes:xlsx,csv',
        ])['importFile'];

        $file = $this->importFile->store('temp');
        
        Excel::import(new OwnersImport, $file);
        
        session()->flash('success', 'Propietarios importados correctamente.');
    }

    // Mostrar formulario para agregar propiedad
    public function showAddPropertyForm(int $id): void
    {
        $owner = Owner::findOrFail($id);
        $this->showAddPropertyForm = true;
        $this->ownerId = $owner->id;
        $this->condominios = Condominio::orderBy('nombre')->get();
    }

    // Guardar propiedad
    public function saveProperty(): void
    {
        if ($this->groupingType === '') {
            $this->bloque = '';
        }

        // El arrendatario es opcional (inmueble desocupado); si se escribe la cédula, se piden sus datos.
        $conArrendatario = trim($this->tenantDocumentNumber) !== '';

        $validatedData = $this->validate([
            'selectedCondominioId' => 'required|exists:condominios,id',
            'groupingType' => ['nullable', Rule::in(array_keys(UnitAddress::GROUPING_TYPES))],
            'bloque' => 'required_with:groupingType|nullable|string|max:50',
            'unitType' => ['required', Rule::in(array_keys(UnitAddress::UNIT_TYPES))],
            'apartmentNumber' => 'required|string|max:50',
            'tenantName' => $conArrendatario ? 'required|string|max:255' : 'nullable',
            'tenantDocumentType' => $conArrendatario ? 'required|string|max:30' : 'nullable',
            'tenantEmail' => 'nullable|email|max:255',
            'tenantPhone' => 'nullable|string|max:30',
        ], [
            'selectedCondominioId.required' => 'Selecciona el condominio.',
            'bloque.required_with' => 'Indica el número de la agrupación.',
            'apartmentNumber.required' => 'Indica el número de la unidad.',
            'tenantName.required' => 'Indica el nombre del arrendatario.',
            'tenantDocumentType.required' => 'Indica el tipo de documento.',
        ]);

        $owner = Owner::findOrFail($this->ownerId);

        $apartment = $owner->apartments()->create([
            'condominio_id' => $validatedData['selectedCondominioId'],
            'grouping_type' => $this->groupingType ?: null,
            'bloque' => $this->groupingType ? trim($validatedData['bloque']) : null,
            'unit_type' => $validatedData['unitType'],
            'numero_apartamento' => trim($validatedData['apartmentNumber']),
        ]);

        if ($conArrendatario) {
            // La cédula es única: si el arrendatario ya existe, se reutiliza.
            $tenant = Tenant::firstOrCreate(
                ['document_number' => trim($this->tenantDocumentNumber)],
                [
                    'name' => $this->tenantName,
                    'document_type' => $this->tenantDocumentType,
                    'email' => $this->tenantEmail ?: null,
                    'phone' => $this->tenantPhone ?: null,
                ]
            );
            $apartment->tenants()->attach($tenant->id, ['active' => true, 'started_at' => now()->toDateString()]);
        }

        session()->flash('success', 'Propiedad agregada correctamente.');

        $this->suggestionsApartmentId = $apartment->id;
        $this->suggestedInventories = app(InventoryPropertyResolver::class)->suggestionsFor($apartment)
            ->map(fn (Inventario $inventario) => [
                'id' => $inventario->id,
                'label' => trim(sprintf('#%d · %s · %s · %s', $inventario->id, $inventario->inventory_type_label, $inventario->fecha ? substr((string) $inventario->fecha, 0, 10) : '', $inventario->arrendatario)),
                'conflict' => (bool) $inventario->conflict,
            ])
            ->values()
            ->all();

        $this->resetPropertyForm();
        $this->showAddPropertyForm = false;
    }

    /**
     * El operador confirma una sugerencia: el inventario queda vinculado al
     * apartamento recién creado. Solo se aceptan los inventarios sugeridos.
     */
    public function linkSuggestedInventory(int $inventarioId): void
    {
        abort_unless(auth()->user()?->can('owners.manage'), 403);
        abort_unless(in_array($inventarioId, array_column($this->suggestedInventories, 'id'), true), 404);

        $apartment = Apartment::findOrFail($this->suggestionsApartmentId);
        $inventario = Inventario::whereNull('apartment_id')->findOrFail($inventarioId);

        app(InventoryPropertyResolver::class)->link($inventario, $apartment, Inventario::LINK_CONFIRMED_ON_APARTMENT, auth()->user());

        $this->suggestedInventories = array_values(array_filter($this->suggestedInventories, fn ($s) => $s['id'] !== $inventarioId));
        session()->flash('success', "Inventario #{$inventarioId} vinculado al inmueble.");
    }

    public function dismissSuggestions(): void
    {
        $this->reset(['suggestionsApartmentId', 'suggestedInventories']);
    }

    // Cerrar formulario para agregar propiedad
    public function closeAddPropertyForm(): void
    {
        $this->showAddPropertyForm = false;
        $this->resetPropertyForm();
    }

    private function resetPropertyForm(): void
    {
        $this->reset([
            'selectedCondominioId', 'ownerId', 'groupingType', 'bloque', 'unitType', 'apartmentNumber',
            'tenantName', 'tenantDocumentType', 'tenantDocumentNumber', 'tenantEmail', 'tenantPhone',
        ]);
    }

    public function render()
    {
        return view('livewire.pqrs.owner-table', [
            'owners' => Owner::query()
                ->when($this->search, fn($q) =>
                    $q->where('name',  'like', "%{$this->search}%")
                      ->orWhere('email', 'like', "%{$this->search}%")
                      ->orWhere('phone', 'like', "%{$this->search}%")
                )
                ->withCount(['tickets', 'apartments'])
                ->orderBy('name')->orderBy('id')
                ->paginate(10),
        ]);
    }
}