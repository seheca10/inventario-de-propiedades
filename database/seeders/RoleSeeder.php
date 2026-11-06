<?php

namespace Database\Seeders;

use App\Support\CatalogoPermisos;
use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

/**
 * Roles y permisos base del sistema (definidos en App\Support\CatalogoPermisos).
 *
 * Es idempotente y NO pisa lo configurado desde la pantalla de roles: crea los
 * roles y permisos que falten, y a un permiso nuevo le da sus roles por defecto;
 * los permisos que ya existían conservan sus asignaciones. El Super
 * Administrador siempre queda con todo el catálogo (menos SOLO_SU_ROL).
 *
 * Para volver a las asignaciones por defecto (p. ej. el primer despliegue de v2
 * sobre los roles de v1) use RestablecerPermisosSeeder.
 */
class RoleSeeder extends Seeder
{
    public const SUPER_ADMIN = CatalogoPermisos::SUPER_ADMIN;
    public const ADMIN = CatalogoPermisos::ADMIN;
    public const AGENT = CatalogoPermisos::AGENT;
    public const ASSISTANT = CatalogoPermisos::ASSISTANT;
    public const CONTRACTOR = CatalogoPermisos::CONTRACTOR;

    /** true: todas las asignaciones vuelven a las del catálogo (syncRoles). */
    protected bool $restablecer = false;

    public function run(): void
    {
        // Spatie cachea permisos; sin esto los cambios no se ven hasta expirar la caché.
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        foreach (CatalogoPermisos::ROLES_SISTEMA as $roleName) {
            Role::findOrCreate($roleName, 'web');
        }

        foreach (CatalogoPermisos::rolesPorDefecto() as $permissionName => $roleNames) {
            $permission = Permission::findOrCreate($permissionName, 'web');

            // Sin ningún rol = recién creado (aquí o por una migración en una BD
            // nueva): nadie lo ha configurado todavía. Uno ya configurado siempre
            // tiene al menos al Super Administrador, que no se puede editar.
            if ($this->restablecer || ! $permission->roles()->exists()) {
                $permission->syncRoles($roleNames);
            }
        }

        Role::findByName(self::SUPER_ADMIN, 'web')->givePermissionTo(CatalogoPermisos::permisosSuperAdministrador());

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
}
