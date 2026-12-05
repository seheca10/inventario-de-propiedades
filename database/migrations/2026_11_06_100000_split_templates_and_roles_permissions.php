<?php

use Illuminate\Database\Migrations\Migration;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

/**
 * Permisos granulares de plantillas y de edición de roles.
 *
 * - templates.manage se divide en templates.list/create/edit/delete. Quien tenía
 *   templates.manage conserva ver/crear/editar; eliminar solo lo recibe el
 *   Administrador (si el rol existe).
 * - roles.edit se separa de roles.create (antes create también cubría editar):
 *   quien tenía roles.create lo recibe.
 *
 * Funciona sobre una BD sin esos permisos (producción v1): crea los nuevos y,
 * si el rol Administrador existe, se los da.
 */
return new class extends Migration
{
    private const PLANTILLAS = ['templates.list', 'templates.create', 'templates.edit'];

    public function up(): void
    {
        // Instalación nueva: RoleSeeder crea roles y permisos con sus valores por
        // defecto (si los creara esta migración, el seeder los daría por configurados).
        if (! Role::query()->exists()) {
            return;
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $rolesConPlantillas = $this->rolesCon('templates.manage');
        foreach ([...self::PLANTILLAS, 'templates.delete'] as $nombre) {
            Permission::findOrCreate($nombre, 'web');
        }
        foreach ($rolesConPlantillas as $role) {
            $role->givePermissionTo(self::PLANTILLAS);
        }

        $rolesQueCreanRoles = $this->rolesCon('roles.create');
        Permission::findOrCreate('roles.edit', 'web');
        foreach ($rolesQueCreanRoles as $role) {
            $role->givePermissionTo('roles.edit');
        }

        if ($admin = Role::where('name', 'Administrador')->where('guard_name', 'web')->first()) {
            $admin->givePermissionTo([...self::PLANTILLAS, 'templates.delete', 'roles.edit']);
        }

        Permission::where('name', 'templates.manage')->where('guard_name', 'web')->delete();

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    public function down(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $manage = Permission::findOrCreate('templates.manage', 'web');
        foreach ($this->rolesCon('templates.list') as $role) {
            $role->givePermissionTo($manage);
        }

        Permission::where('guard_name', 'web')
            ->whereIn('name', [...self::PLANTILLAS, 'templates.delete', 'roles.edit'])
            ->delete();

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    /** @return \Illuminate\Support\Collection<int, Role> */
    private function rolesCon(string $permiso)
    {
        $permission = Permission::where('name', $permiso)->where('guard_name', 'web')->first();

        return $permission ? $permission->roles()->get() : collect();
    }
};
