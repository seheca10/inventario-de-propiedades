<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

/**
 * Roles y permisos base del sistema.
 *
 * Es idempotente (findOrCreate + syncRoles): se puede correr sobre una BD que ya
 * tiene roles —como la de producción— sin duplicar ni fallar por llaves únicas.
 */
class RoleSeeder extends Seeder
{
    public const ADMIN = 'Administrador';
    public const AGENT = 'Agente Inmobiliario';
    public const ASSISTANT = 'Asistente administrativa';
    public const CONTRACTOR = 'Contratista';

    /**
     * Permiso => roles que lo tienen.
     */
    private const PERMISSIONS = [
        'panel.admin' => [self::ADMIN],

        // Inventarios (crear también cubre editar, observaciones, habitaciones y firma)
        'inventories.list' => [self::ADMIN, self::AGENT, self::ASSISTANT],
        'inventories.create' => [self::ADMIN, self::AGENT],
        'inventories.show' => [self::ADMIN, self::AGENT, self::ASSISTANT],
        'inventories.delete' => [self::ADMIN],
        // Sin este permiso, un agente solo edita sus propios inventarios (InventarioPolicy).
        'inventories.edit-any' => [self::ADMIN],
        'templates.manage' => [self::ADMIN, self::AGENT],

        // Propietarios, arrendatarios y condominios
        'owners.manage' => [self::ADMIN, self::AGENT, self::ASSISTANT],

        // Gestión de contratistas (no confundir con contractor.admin, el panel del propio contratista)
        'contractors.manage' => [self::ADMIN, self::AGENT, self::ASSISTANT],

        // Usuarios
        'users.list' => [self::ADMIN, self::ASSISTANT],
        'users.create' => [self::ADMIN, self::ASSISTANT],
        'users.delete' => [self::ADMIN],

        // Roles
        'roles.table' => [self::ADMIN],
        'roles.create' => [self::ADMIN],
        'roles.show' => [self::ADMIN],
        'roles.delete' => [self::ADMIN],

        // Tickets PQRS (vista de operador). El contratista solo ve sus tickets
        // asignados desde su panel (contractor.admin + PqrsTicketPolicy::work).
        'tickets.list' => [self::ADMIN, self::AGENT, self::ASSISTANT],
        'tickets.create' => [self::ADMIN, self::AGENT, self::ASSISTANT],
        'tickets.show' => [self::ADMIN, self::AGENT, self::ASSISTANT],
        'tickets.manage' => [self::ADMIN, self::AGENT, self::ASSISTANT],
        'tickets.delete' => [self::ADMIN],
        'contractor.admin' => [self::CONTRACTOR],
    ];

    public function run(): void
    {
        // Spatie cachea permisos; sin esto los cambios no se ven hasta expirar la caché.
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        foreach ([self::ADMIN, self::AGENT, self::ASSISTANT, self::CONTRACTOR] as $roleName) {
            Role::findOrCreate($roleName, 'web');
        }

        foreach (self::PERMISSIONS as $permissionName => $roleNames) {
            Permission::findOrCreate($permissionName, 'web')->syncRoles($roleNames);
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
}
