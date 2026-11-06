<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Support\CatalogoPermisos;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

/**
 * Roles y su asignación de permisos. Los permisos en sí vienen del catálogo
 * (App\Support\CatalogoPermisos) y no se crean desde aquí.
 *
 * Reglas:
 * - Los roles del sistema (Administrador, Agente, Asistente, Contratista) no se
 *   renombran ni se eliminan: el código los usa por nombre.
 * - El Administrador siempre tiene todos sus permisos y no se edita (evita quedarse sin
 *   nadie que pueda administrar roles).
 * - Un rol con usuarios no se elimina (quedarían sin acceso).
 */
class RoleController extends Controller
{
    public function index()
    {
        $roles = Role::with('permissions')->withCount('users')->orderBy('name')->get();
        $grupos = CatalogoPermisos::agrupar(Permission::orderBy('name')->get());

        return view('admin.users.roles.index', [
            'roles' => $roles,
            'grupos' => $grupos,
            'totalPermisos' => collect($grupos)->sum(fn ($g) => count($g['permisos'])),
        ]);
    }

    public function create()
    {
        return view('admin.users.roles.form', [
            'role' => new Role(),
            'grupos' => CatalogoPermisos::agrupar(Permission::orderBy('name')->get()),
            'asignados' => [],
        ]);
    }

    public function store(Request $request)
    {
        $data = $this->validar($request);

        $role = Role::create(['name' => $data['name'], 'guard_name' => 'web']);
        $role->syncPermissions($data['permisos'] ?? []);
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        return redirect()->route('roles.index')->with('success', "El rol «{$role->name}» fue creado.");
    }

    public function show(Role $role)
    {
        $role->load(['permissions', 'users' => fn ($q) => $q->orderBy('name')]);

        return view('admin.users.roles.show', [
            'role' => $role,
            'grupos' => CatalogoPermisos::agrupar($role->permissions),
            'esSistema' => $this->esSistema($role),
        ]);
    }

    public function edit(Role $role)
    {
        if ($role->name === CatalogoPermisos::ADMIN) {
            return redirect()->route('roles.show', $role)
                ->with('warning', 'El rol Administrador siempre tiene todos los permisos y no se puede modificar.');
        }

        return view('admin.users.roles.form', [
            'role' => $role,
            'grupos' => CatalogoPermisos::agrupar(Permission::orderBy('name')->get()),
            'asignados' => $role->permissions->pluck('name')->all(),
        ]);
    }

    public function update(Request $request, Role $role)
    {
        if ($role->name === CatalogoPermisos::ADMIN) {
            return redirect()->route('roles.index')
                ->with('warning', 'El rol Administrador siempre tiene todos los permisos y no se puede modificar.');
        }

        $data = $this->validar($request, $role);

        if (! $this->esSistema($role)) {
            $role->update(['name' => $data['name']]);
        }
        $role->syncPermissions($data['permisos'] ?? []);
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        return redirect()->route('roles.index')->with('success', "El rol «{$role->name}» fue actualizado.");
    }

    public function destroy(Role $role)
    {
        if ($this->esSistema($role)) {
            return redirect()->route('roles.index')
                ->with('danger', "«{$role->name}» es un rol del sistema y no se puede eliminar.");
        }

        $usuarios = $role->users()->count();
        if ($usuarios > 0) {
            return redirect()->route('roles.index')
                ->with('danger', "No se puede eliminar «{$role->name}»: lo tienen {$usuarios} usuario(s). Cámbieles el rol primero.");
        }

        $nombre = $role->name;
        $role->delete();
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        return redirect()->route('roles.index')->with('success', "El rol «{$nombre}» fue eliminado.");
    }

    /**
     * @return array{name: string, permisos?: array<int, string>}
     */
    private function validar(Request $request, ?Role $role = null): array
    {
        // Un rol del sistema conserva su nombre aunque el formulario envíe otro.
        if ($role && $this->esSistema($role)) {
            $request->merge(['name' => $role->name]);
        }

        return $request->validate([
            'name' => [
                'required', 'string', 'max:60',
                Rule::unique('roles', 'name')->where('guard_name', 'web')->ignore($role?->id),
            ],
            'permisos' => ['nullable', 'array'],
            'permisos.*' => ['string', Rule::exists('permissions', 'name')->where('guard_name', 'web')],
        ], [
            'name.required' => 'El nombre del rol es obligatorio.',
            'name.max' => 'El nombre no puede superar los 60 caracteres.',
            'name.unique' => 'Ya existe un rol con ese nombre.',
            'permisos.*.exists' => 'Uno de los permisos seleccionados no existe.',
        ]);
    }

    private function esSistema(Role $role): bool
    {
        return in_array($role->name, CatalogoPermisos::ROLES_SISTEMA, true);
    }
}
