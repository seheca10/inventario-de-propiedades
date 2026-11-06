<?php

namespace App\Http\Livewire;

use App\Models\AgenteInmobiliario;
use App\Models\User;
use App\Support\CatalogoPermisos;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Livewire\Component;
use Spatie\Permission\Models\Role;

class CreateUserForm extends Component
{
    public $name;
    public $email;
    public $password;
    public $identificacion;
    public $telefono;
    public $rol;

    protected function rules(): array
    {
        return [
            'name' => 'required',
            'email' => 'required|email|unique:users,email',
            'identificacion' => 'required',
            'telefono' => 'required',
            // Solo roles que quien crea puede asignar (el Super Administrador lo
            // asigna únicamente otro Super Administrador).
            'rol' => ['required', Rule::in($this->rolesAsignables()->pluck('id')->map(fn ($id) => (string) $id)->all())],
            'password' => 'required',
        ];
    }

    protected $messages = [
        'rol.in' => 'No puedes asignar ese rol.',
    ];

    public function resetFields()
    {
        $this->name = '';
        $this->email = '';
        $this->password = '';
        $this->identificacion = '';
        $this->telefono = '';
        $this->rol = '';
    }

    public function render()
    {
        return view('livewire.create-user-form', ['roles' => $this->rolesAsignables()]);
    }

    public function generatePassword()
    {
        return $this->password = Str::random(16);
    }

    public function submit()
    {
        $this->validate();

        $user = User::create([
            'name' => $this->name,
            'email' => $this->email,
            'password' => bcrypt($this->password),
        ]);

        $role = Role::findById((int) $this->rol);
        $user->assignRole($role);

        // Antes se comparaba con el id "2", que depende del orden de creación de los roles.
        if ($role->name === CatalogoPermisos::AGENT) {
            AgenteInmobiliario::create([
                'user_id' => $user->id,
                'nombre' => $user->name,
                'identificacion' => $this->identificacion,
                'telefono' => $this->telefono,
            ]);
        }

        $this->resetFields();
        session()->flash('message', 'Usuario Creado Correctamente.');
    }

    private function rolesAsignables()
    {
        $user = auth()->user();

        return $user instanceof User ? $user->rolesAsignables() : collect();
    }
}
