<?php

use Illuminate\Database\Migrations\Migration;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

/**
 * Rol Super Administrador con todos los permisos existentes (menos el panel del
 * contratista). Su acceso real lo da Gate::before; tenerlos asignados mantiene
 * la regla de RoleSeeder "todo permiso configurado tiene algún rol".
 *
 * No asigna el rol a nadie: eso se hace con `php artisan usuarios:super-admin {email}`.
 */
return new class extends Migration
{
    public function up(): void
    {
        // Instalación nueva: RoleSeeder crea roles y permisos con sus valores por defecto.
        if (! Role::query()->exists()) {
            return;
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $role = Role::findOrCreate('Super Administrador', 'web');
        $role->givePermissionTo(
            Permission::where('guard_name', 'web')->where('name', '!=', 'contractor.admin')->pluck('name')->all()
        );

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    public function down(): void
    {
        Role::where('name', 'Super Administrador')->where('guard_name', 'web')->delete();
        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
};
