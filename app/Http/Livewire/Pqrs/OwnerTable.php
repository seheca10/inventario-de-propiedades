<?php

namespace App\Http\Livewire\Pqrs;

use App\Imports\OwnersImport;
use App\Models\Condominio;
use Livewire\Component;
use Livewire\WithPagination;
use App\Models\Owner;
use App\Models\Tenant;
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
    public string $bloque = '';
    public string $apartmentNumber = '';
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
        $validatedData = $this->validate([
            'selectedCondominioId' => 'required|exists:condominios,id',
            'bloque' => 'required|string|max:50',
            'apartmentNumber' => 'required|string|max:50',
        ]);

        $owner = Owner::findOrFail($this->ownerId);

        $owner->apartments()->create([
            'condominio_id' => $validatedData['selectedCondominioId'],
            'bloque' => $validatedData['bloque'],
            'numero_apartamento' => $validatedData['apartmentNumber'],
        ]);

        // Crear Inquilino
        $tenant = Tenant::create([
            'name' => $this->tenantName,
            'document_type' => $this->tenantDocumentType,
            'document_number' => $this->tenantDocumentNumber,
            'email' => $this->tenantEmail,
            'phone' => $this->tenantPhone,
        ]);

        // Asociar Inquilino al Apartamento en la tabla pivote
        $apartment = $owner->apartments()->latest()->first();
        $apartment->tenants()->attach($tenant->id);

        session()->flash('success', 'Propiedad agregada correctamente.');

        $this->reset(['selectedCondominioId', 'ownerId', 'bloque', 'apartmentNumber', 'tenantName', 'tenantDocumentType', 'tenantDocumentNumber', 'tenantEmail', 'tenantPhone']);
        $this->showAddPropertyForm = false;      
    }

    // Cerrar formulario para agregar propiedad
    public function closeAddPropertyForm(): void
    {
        $this->showAddPropertyForm = false;
        $this->reset(['selectedCondominioId', 'ownerId', 'bloque', 'apartmentNumber']);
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