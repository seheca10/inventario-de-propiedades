<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\User;
use App\Models\AgenteInmobiliario;
use Illuminate\Support\Facades\Hash;
use App\Support\Registro;
use Illuminate\Validation\Rule;
use Spatie\Permission\Models\Role;

class UserController extends Controller
{
    /**
     * Display a listing of the resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function index()
    {
        $users = User::with('roles')->orderBy('name')->get();
        // Sin el Super Administrador, salvo que quien mira lo sea.
        $roles = request()->user()->rolesAsignables();

        return view('admin.users.index', compact('users', 'roles'));
    }

    /**
     * Show the form for creating a new resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function create()
    {
        //
    }

    /**
     * Store a newly created resource in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\Response
     */
    public function store(Request $request)
    {
        //
    }

    /**
     * Display the specified resource.
     *
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function show($id)
    {
        //
    }

    /**
     * Show the form for editing the specified resource.
     *
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function edit($id)
    {
        
    }

    /**
     * Update the specified resource in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function update(Request $request, $id)
    {
        $user = User::findOrFail($id);

        // A un Super Administrador solo lo edita otro (si no, un Administrador
        // podría cambiarle la contraseña o el rol y quedarse con su acceso).
        abort_unless($request->user()->puedeGestionarA($user), 403);

        $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user->id)],
            'rol' => ['nullable', Rule::in($request->user()->rolesAsignables()->pluck('id')->map(fn ($id) => (string) $id)->all())],
        ], [
            'rol.in' => 'No puedes asignar ese rol.',
            'email.unique' => 'Ya existe un usuario con ese correo.',
        ]);

        // 1. Actualizar datos básicos
        $userData = [
            'name'  => $request->input('name'),
            'email' => $request->input('email'),
        ];

        // Actualizar contraseña solo si el campo no viene vacío
        if ($request->filled('password')) {
            $userData['password'] = Hash::make($request->input('password'));
        }

        $user->update($userData);

        // 2. Sincronizar el rol (syncRoles elimina los roles anteriores y asigna el nuevo)
        if ($request->filled('rol')) {
            $role = Role::findById((int) $request->input('rol'));
            $rolesAntes = $user->getRoleNames()->all();
            $user->syncRoles([$role]);

            if ($rolesAntes !== [$role->name]) {
                Registro::actividad('usuario.rol_cambiado', "Cambió el rol de {$user->name} a «{$role->name}»", $user, [
                    'antes' => $rolesAntes,
                    'despues' => $role->name,
                ], 'notice');
            }
        }

        // 3. Actualizar datos del agente inmobiliario si existe la relación
        if ($user->agenteInmobiliario) {
            $user->agenteInmobiliario->update([
                'nombre'         => $request->input('name'),
                'identificacion' => $request->input('identificacion'),
                'telefono'       => $request->input('telefono'),
            ]);
        }

        return redirect()->route('usuarios.index')->with('success', 'El usuario fue actualizado correctamente');
    }

    /**
     * Remove the specified resource from storage.
     *
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function destroy($id)
    {
        //
    }
}
