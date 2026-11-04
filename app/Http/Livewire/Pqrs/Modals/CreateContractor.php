<?php

namespace App\Http\Livewire\Pqrs\Modals;

use Livewire\Component;
use App\Models\Contractor;
use App\Models\User;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Hash;

class CreateContractor extends Component
{
    public $showForm = false;

    // Campos del formulario
    public $name;
    public $email;
    public $phone;
    public $password = '';

    public function rules()
    {
        return [
            'name'  => 'required|string|max:255',
            'email' => 'required|email|unique:contractors,email',
            'phone' => 'required|string|max:20',
            'password' => 'required'
        ];
    }

    public function toggleForm()
    {
        $this->showForm = !$this->showForm;
        $this->resetInputFields();
    }

    public function generatePassword() {
        $passwordGenerated = Str::random(10);

        $this->password = $passwordGenerated;

        return $this->password;
    }

    public function saveContractor()
    {
        $validated = $this->validate();

        $user = User::create([
            'name'  => $validated['name'],
            'email' => $validated['email'],
            'password' => Hash::make($validated['password'])
        ]);

        // 1. Crear el contratista
        $contractor = Contractor::create([
            'user_id' => $user->id,
            'name'  => $validated['name'],
            'email' => $validated['email'],
            'phone' => $validated['phone'],
        ]);

        // Asignar rol de contratista
        $user->assignRole('Contratista');

        // 2. Ocultar el formulario y limpiar campos
        $this->showForm = false;
        $this->resetInputFields();

        // 3. Emitir evento al navegador pasando el ID y el Nombre del nuevo contratista
        // NOTA: Si usas Livewire v3 utiliza: $this->dispatch('contractorAdded', id: $contractor->id, name: $contractor->name);
        $this->dispatchBrowserEvent('contractorAdded', [
            'id'   => $contractor->id,
            'name' => $contractor->name,
        ]);
    }

    private function resetInputFields()
    {
        $this->reset(['name', 'email', 'phone']);
        $this->resetErrorBag();
    }

    public function render()
    {
        return view('livewire.pqrs.modals.create-contractor');
    }
}