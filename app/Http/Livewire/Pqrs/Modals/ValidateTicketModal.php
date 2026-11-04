<?php

namespace App\Http\Livewire\Pqrs\Modals;

use App\Models\Apartment;
use Livewire\Component;
use App\Models\PqrsTicket;
use App\Models\PqrstLog;
use App\Models\Owner;
use Illuminate\Support\Facades\DB;

class ValidateTicketModal extends Component
{
    // Mantenemos solo el ticketId o la instancia cargada dinámicamente
    public $ticketId;
    public $owners = [];

    // Campos del Ticket para el formulario
    public $priority;
    public $owner_id;
    public $description;
    public $ticket_number; // Propiedad auxiliar para el título del modal

    // Control del formulario dinámico de propietario
    public $showCreateOwnerForm = false;

    // Campos para la creación rápida de Propietario
    public $new_owner_name;
    public $new_owner_email;
    public $new_owner_phone;

    public $ticket;

    protected $listeners = ['openValidateModal' => 'loadTicketData'];

    public function mount($ticketId = null)
    {
        $this->loadOwners();

        if ($ticketId) {
            $this->loadTicketData($ticketId);
        }

        $this->ticket = PqrsTicket::findOrFail($ticketId)->load('apartment');
    }

    public function getPqrsTicketProperty()
    {
        return PqrsTicket::find($this->ticketId);
    }

    public function loadTicketData($ticketId)
    {
        $this->ticketId = $ticketId;
        $ticket = PqrsTicket::find($ticketId);

        if ($ticket) {
            $this->ticket_number   = $ticket->ticket_number;
            
            // Convertimos a string minúscula para asegurar la coincidencia exacta con el <option>
            $this->priority        = strtolower((string) ($ticket->priority ?? 'medium'));
            
            $this->owner_id        = $ticket->owner_id;
            $this->description     = $ticket->description;
        }

        $this->loadOwners();
        $this->showCreateOwnerForm = false;
        $this->resetNewOwnerFields();
    }

    public function loadOwners()
    {
        $this->owners = Owner::orderBy('name')->get();
    }

    public function toggleCreateOwner()
    {
        $this->showCreateOwnerForm = !$this->showCreateOwnerForm;
        $this->resetNewOwnerFields();
    }

    public function saveNewOwner()
    {
        $this->validate([
            'new_owner_name'  => 'required|string|max:255',
            'new_owner_email' => 'required|email|unique:owners,email',
            'new_owner_phone' => 'required|string|max:20',
        ]);

        $owner = Owner::create([
            'name'  => $this->new_owner_name,
            'email' => $this->new_owner_email,
            'phone' => $this->new_owner_phone,
        ]);

        $this->loadOwners();
        $this->owner_id = $owner->id;

        $this->showCreateOwnerForm = false;
        $this->resetNewOwnerFields();

        session()->flash('owner_message', 'Propietario registrado y seleccionado exitosamente.');
    }

    private function resetNewOwnerFields()
    {
        $this->reset(['new_owner_name', 'new_owner_email', 'new_owner_phone']);
        $this->resetErrorBag(['new_owner_name', 'new_owner_email', 'new_owner_phone']);
    }

    public function saveTicket()
    {
        $validatedData = $this->validate([
            'priority'        => 'required|in:low,medium,high,critical',
            'owner_id'        => 'required|exists:owners,id',
            'description'     => 'nullable|string|max:1000',
        ]);
        
        $ticket = PqrsTicket::findOrFail($this->ticketId);

        $oldValues = $ticket->only(['contract_number', 'owner_id', 'priority', 'description', 'status']);

        $ticket->update([
            'owner_id'        => $validatedData['owner_id'],
            'priority'        => $validatedData['priority'],
            'description'     => $validatedData['description'],
            'status'          => 'validated',
        ]);

        // Actualizar el propietario del apartamento
        DB::transaction(function () use ($ticket, $validatedData) {
            // 1. Actualizar el apartamento
            $apartment = Apartment::findOrFail($ticket->apartment_id);
            
            $apartment->update([
                'owner_id' => $validatedData['owner_id']
            ]);
        });
        
        // Registrar los logs del sistema
        PqrstLog::create([
            'ticket_id'   => $ticket->id,
            'user_id'     => auth()->id(),
            'event_type'  => 'ticket_validated',
            'description' => 'El operador completó y validó la información del ticket.',
            'old_values'  => $oldValues,
            'new_values'  => $validatedData,
            'metadata'    => [],
            'source'      => 'admin',
            'ip_address'  => request()->ip(),
            'user_agent'  => request()->userAgent(),
        ]);

        // 1. Notificación interna mediante Flash Session
        session()->flash('ticket_success', 'El ticket #' . $ticket->ticket_number . ' fue validado y actualizado correctamente.');

        // 2. Disparo de eventos de Livewire
        $this->emit('closeValidateModal');
        $this->emit('ticketValidated');

        // 3. Notificación flotante JS (opcional para SweetAlert/Toastr)
        $this->dispatchBrowserEvent('notify', [
            'type'    => 'success',
            'message' => 'Ticket actualizado con éxito'
        ]);

        return redirect()->route('pqrs.show-admin', ['pqrs' => $ticket->id])->with('success', 'Ticket validado correctamente. Ya puedes asignar un contratista.');
    }

    public function render()
    {
        return view('livewire.pqrs.modals.validate-ticket-modal');
    }
}