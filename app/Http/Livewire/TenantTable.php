<?php

namespace App\Http\Livewire;

use App\Imports\TenantImport;
use Livewire\Component;
use App\Models\Tenant;

use Livewire\WithFileUploads;
use Livewire\WithPagination;
use Maatwebsite\Excel\Excel;

class TenantTable extends Component
{
    use WithPagination, WithFileUploads;

    protected $paginationTheme = 'bootstrap';

    // Lista
    public string $search = '';

    // Formulario
    public ?int $editingId = null;
    public string $name    = '';
    public string $documentType    = '';
    public string $documentNumber = '';
    public string $email   = '';
    public string $phone   = '';

    public $importFile = '';

    // Campos para el formulario de añadir propiedad
    public string $apartmentNumber = '';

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
            'documentType'    => 'required|string|max:50',
            'documentNumber'    => 'required|string|max:50',
            'phone'   => 'required|string|max:20',
            'email'   => 'required|email|max:150|unique:owners,email,' . ($this->editingId ?? 'NULL'),
        ];
    }

    protected array $messages = [
        'name.required'  => 'El nombre es obligatorio.',
        'documentType.required' => 'El tipo de documento es obligatorio.',
        'documentNumber.required' => 'El número de documento es obligatorio.',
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
        $tenant = Tenant::findOrFail($id);
        $this->editingId = $id;
        $this->name      = $tenant->name;
        $this->documentType = $tenant->document_type;
        $this->documentNumber = $tenant->document_number;
        $this->phone     = $tenant->phone;
        $this->email     = $tenant->email;
        $this->showForm  = true;
    }

    // Guardar (crear o actualizar)
    public function save(): void
    {
        $data = $this->validate();

        if ($this->editingId) {
            Tenant::findOrFail($this->editingId)->update($data);
            session()->flash('success', 'Arrendatario actualizado correctamente.');
        } else {
            Tenant::create([
                'name' => $data['name'],
                'document_type' => $data['documentType'],
                'document_number' => $data['documentNumber'],
                'phone' => $data['phone'],
                'email' => $data['email'],
            ]);
            session()->flash('success', 'Arrendatario creado correctamente.');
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
            Tenant::findOrFail($this->deleteId)->delete();
            session()->flash('success', 'Arrendatario eliminado.');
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
        $this->documentType = '';
        $this->documentNumber = '';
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

    public function importTenants()
    {
        $this->validate([
            'importFile' => 'required|file|mimes:xlsx,csv',
        ])['importFile'];

        $file = $this->importFile->store('temp');
        
        Excel::import(new TenantImport, $file);
        
        session()->flash('success', 'Arrendatarios importados correctamente.');
    }

    public function render()
    {
        return view('livewire.tenant-table', [
            'tenants' => Tenant::query()
                ->when($this->search, fn($q) =>
                    $q->where('name',  'like', "%{$this->search}%")
                      ->orWhere('document_number', 'like', "%{$this->search}%")
                      ->orWhere('email', 'like', "%{$this->search}%")
                      ->orWhere('phone', 'like', "%{$this->search}%")
                )
                ->withCount(['apartments'])
                ->orderBy('name')->orderBy('id')
                ->paginate(10),
        ]);
    }
}