<?php

namespace App\Http\Livewire\Pqrs;

use App\Models\Apartment;
use App\Models\Owner;
use App\Models\Tenant;
use App\Services\PqrsService;
use Livewire\Component;

class AdminCreateForm extends Component
{
    public $tenant_document_type = '';
    public $tenant_document_number = '';
    public $tenant_name = '';
    public $tenant_email = '';
    public $tenant_phone = '';
    public $existTenant = null;     // null = sin buscar, true/false = resultado
    public $cedulaValidada = false;

    public $category = '';
    public $issue_type = '';
    public $description = '';
    public $priority = 'medium';
    public $contract_number = '';
    public $owner_id = '';

    public $apartment = '';
    public $issue_property = '';

    // Nuevo campo para condominio
    public $condominiumID = '';

    public function updatedIssueProperty($value)
    {
        // Cuando se selecciona un apartamento, derivar el condominio_id automáticamente
        if ($value) {
            $apartment = \App\Models\Apartment::find($value);
            if ($apartment && $apartment->condominio) {
                $this->condominiumID = $apartment->condominio->id;
            } else {
                $this->condominiumID = null;
            }
        } else {
            $this->condominiumID = null;
        }
    }

    public function updatedOwnerId()
    {
        $this->issue_property = '';
        $this->condominiumID = null;
    }

    public function updatedCategory()
    {
        $this->issue_type = '';
    }

    public function updatedTenantDocumentNumber()
    {
        $this->reset(['cedulaValidada', 'existTenant', 'tenant_name', 'tenant_email', 'tenant_phone', 'owner_id', 'tenant_document_type']);
    }

    public function buscarInquilino()
    {
        $this->validate(['tenant_document_number' => 'required|string|max:255']);

        $this->tenant_document_type = $tenant->document_type ?? 'cedula';
        
        $tenant = Tenant::where('document_number', trim($this->tenant_document_number))->first();

        $this->existTenant = (bool) $tenant;
        $this->tenant_name  = $tenant->name  ?? '';
        $this->tenant_email = $tenant->email ?? '';
        $this->tenant_phone = $tenant->phone ?? '';

        // Pre-seleccionar el propietario del apartamento activo
        if ($tenant) {
            $this->owner_id = $tenant->apartments()
                ->wherePivot('active', true)->first()?->owner_id ?? '';
        }

        $this->cedulaValidada = true;
    }

    public function submit(PqrsService $service)
    {
        $rules = [
            'tenant_document_type' => 'required|string|max:255',
            'tenant_document_number' => 'required|string|max:255',
            'category'        => 'required|string|max:255',
            'issue_type'      => 'required|string|max:255',
            'description'     => 'nullable|string|max:1000',
            'priority'        => 'required|in:low,medium,high,critical',
            'owner_id'        => 'required|exists:owners,id',
            'issue_property' => 'required|exists:apartments,id',
        ];

        if (!$this->cedulaValidada) {
            $this->addError('tenant_document_number', 'Busca la cédula antes de continuar.');
            return;
        }

        if ($this->existTenant === false) {
            $rules += [
                'tenant_name'  => 'required|string|max:255',
                'tenant_email' => 'required|email|max:255',
                'tenant_phone' => 'required|string|max:20',
            ];
        }
        
        $data = $this->validate($rules);
        $data['owner_id'] = $data['owner_id'] ?: null;

        // Para inquilino existente, el service lo recupera por cédula
        $data = $this->validate($rules);

        // Convertir la selección del formulario en el ID que espera el servicio.
        $data['apartment_id'] = $data['issue_property'];

        $data['tenant_name'] = $this->tenant_name;
        $data['tenant_email'] = $this->tenant_email;
        $data['tenant_phone'] = $this->tenant_phone;

        // El servicio buscará al arrendatario existente por documento.
        $data['tenant_document_type'] = $this->tenant_document_type ?: 'cedula';

        // No es necesario enviar bloque ni número del apartamento.
        // Esos datos se consultan desde la base de datos.

        $ticket = $service->create($data, 'admin', auth()->id());

        // Asignar propitario al ticket y cambiar el estado a validado
        $ticket->update([
            'owner_id' => $data['owner_id'],
            'status' => 'validated'
        ]);

        // Solo ofrecemos WhatsApp si el ticket nació validado (el mensaje dice "recibido y validado")
        $whatsapp = $ticket->status === 'validated'
            ? $ticket->getWhatsAppLink('validated')
            : null;

        $this->resetForm();

        $this->emit('ticketCreated', $ticket->ticket_number, $whatsapp);
        $this->dispatchBrowserEvent('close-create-modal');
    }

    public function resetForm(): void
    {
        $this->reset();
        $this->priority = 'medium';
        $this->resetErrorBag();
    }

    public function render()
    {
        $categories = config('pqrs.categories');

        $apartments = collect();

        if (!empty($this->owner_id)) {
            $apartments = Apartment::where('owner_id', $this->owner_id)
                ->orderBy('id')
                ->get();
        }

        return view('livewire.pqrs.admin-create-form', [
            'categories'  => array_keys($categories),
            'issue_types' => $categories[$this->category] ?? [],
            'owners'      => Owner::orderBy('name')->get(['id', 'name']),
            'issue_properties' => $apartments,
        ]);
    }
}
