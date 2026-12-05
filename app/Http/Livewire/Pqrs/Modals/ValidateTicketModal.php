<?php

namespace App\Http\Livewire\Pqrs\Modals;

use App\Exceptions\InvalidPqrsTransition;
use App\Models\Apartment;
use App\Models\Owner;
use App\Models\PqrsTicket;
use App\Models\Tenant;
use App\Services\PqrsService;
use Illuminate\Support\Facades\DB;
use Livewire\Component;

/**
 * Validación del ticket por el operador: compara lo que reportó quien radicó
 * con los datos registrados y vincula arrendatario, apartamento y propietario.
 *
 * No modifica datos maestros (antes cambiaba el propietario del apartamento al
 * validar un ticket). Si el arrendatario no existe, se registra con los datos
 * confirmados por el operador.
 */
class ValidateTicketModal extends Component
{
    public $ticketId;

    // Arrendatario: existente (tenantId) o nuevo con estos datos
    public $tenantId = null;
    public $tenant_name = '';
    public $tenant_email = '';
    public $tenant_phone = '';

    public $apartment_id = '';
    public $owner_id = '';
    public $priority = 'medium';
    public $contract_number = '';
    public $description = '';

    // Registro rápido de propietario
    public $showCreateOwnerForm = false;
    public $new_owner_name;
    public $new_owner_email;
    public $new_owner_phone;

    public function mount($ticketId): void
    {
        $this->ticketId = $ticketId;
        $ticket = $this->ticket;

        $this->priority = $ticket->priority ?: 'medium';
        $this->description = $ticket->description;
        $this->contract_number = $ticket->contract_number;
        $this->apartment_id = $ticket->apartment_id;
        $this->owner_id = $ticket->owner_id ?: $ticket->apartment?->owner_id;

        // Arrendatario ya vinculado, o uno registrado con la cédula reportada.
        $tenant = $ticket->tenant
            ?: Tenant::where('document_number', $ticket->reporter_document)->first();

        $this->tenantId = $tenant?->id;
        $this->tenant_name = $tenant?->name ?? $ticket->reporter_name;
        $this->tenant_email = $tenant?->email ?? $ticket->reporter_email;
        $this->tenant_phone = $tenant?->phone ?? $ticket->reporter_phone;
    }

    public function getTicketProperty(): PqrsTicket
    {
        return PqrsTicket::with(['tenant', 'apartment.condominio', 'condominio'])->findOrFail($this->ticketId);
    }

    public function updatedApartmentId($value): void
    {
        // Por defecto, el propietario registrado del apartamento elegido.
        $this->owner_id = Apartment::find($value)?->owner_id ?? $this->owner_id;
    }

    public function toggleCreateOwner(): void
    {
        $this->showCreateOwnerForm = ! $this->showCreateOwnerForm;
        $this->resetNewOwnerFields();
    }

    public function saveNewOwner(): void
    {
        $this->validate([
            'new_owner_name' => 'required|string|max:255',
            'new_owner_email' => 'required|email|unique:owners,email',
            'new_owner_phone' => 'required|string|max:20',
        ]);

        $owner = Owner::create([
            'name' => $this->new_owner_name,
            'email' => $this->new_owner_email,
            'phone' => $this->new_owner_phone,
        ]);

        $this->owner_id = $owner->id;
        $this->showCreateOwnerForm = false;
        $this->resetNewOwnerFields();
        session()->flash('owner_message', 'Propietario registrado y seleccionado.');
    }

    public function saveTicket(PqrsService $pqrs)
    {
        $rules = [
            'apartment_id' => 'required|exists:apartments,id',
            'owner_id' => 'required|exists:owners,id',
            'priority' => 'required|in:low,medium,high,critical',
            'contract_number' => 'nullable|string|max:100',
            'description' => 'nullable|string|max:2000',
        ];

        if (! $this->tenantId) {
            $rules += [
                'tenant_name' => 'required|string|max:255',
                'tenant_email' => 'required|email|max:255',
                'tenant_phone' => 'required|string|max:20',
            ];
        }

        $data = $this->validate($rules, [
            'apartment_id.required' => 'Selecciona el apartamento real del reporte.',
            'owner_id.required' => 'Selecciona el propietario.',
        ]);

        try {
            DB::transaction(function () use ($pqrs, $data) {
                $ticket = $this->ticket;

                $tenantId = $this->tenantId ?: Tenant::create([
                    'name' => $data['tenant_name'],
                    'email' => $data['tenant_email'],
                    'phone' => $data['tenant_phone'],
                    'document_number' => $ticket->reporter_document,
                    'document_type' => 'cedula',
                ])->id;

                $pqrs->validate($ticket, [
                    'tenant_id' => $tenantId,
                    'apartment_id' => $data['apartment_id'],
                    'owner_id' => $data['owner_id'],
                    'priority' => $data['priority'],
                    'contract_number' => $data['contract_number'] ?: null,
                    'description' => $data['description'],
                ], auth()->user());
            });
        } catch (InvalidPqrsTransition $exception) {
            $this->addError('apartment_id', $exception->getMessage());

            return;
        }

        return redirect()->route('pqrs.show-admin', $this->ticketId)
            ->with('success', 'Ticket validado. Ya puedes asignar un contratista.');
    }

    public function render()
    {
        $ticket = $this->ticket;
        $condominioId = $ticket->condominio_id ?: $ticket->apartment?->condominio_id;

        return view('livewire.pqrs.modals.validate-ticket-modal', [
            'ticket' => $ticket,
            'owners' => Owner::orderBy('name')->get(['id', 'name', 'email']),
            // Apartamentos del condominio reportado; si no se reportó, todos.
            'apartments' => Apartment::with('condominio')
                ->when($condominioId, fn ($query) => $query->where('condominio_id', $condominioId))
                ->orderBy('bloque')
                ->orderBy('numero_apartamento')
                ->get(),
            'linkedTenant' => $this->tenantId ? Tenant::find($this->tenantId) : null,
        ]);
    }

    private function resetNewOwnerFields(): void
    {
        $this->reset(['new_owner_name', 'new_owner_email', 'new_owner_phone']);
        $this->resetErrorBag(['new_owner_name', 'new_owner_email', 'new_owner_phone']);
    }
}
