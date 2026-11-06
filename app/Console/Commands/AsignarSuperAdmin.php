<?php

namespace App\Console\Commands;

use App\Models\User;
use App\Support\CatalogoPermisos;
use App\Support\Registro;
use Illuminate\Console\Command;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

/**
 * Da el rol Super Administrador a un usuario existente. Es la única forma de
 * crear el primero (desde la pantalla solo lo asigna otro Super Administrador).
 *
 *   php artisan usuarios:super-admin correo@dominio.com
 */
class AsignarSuperAdmin extends Command
{
    protected $signature = 'usuarios:super-admin {email : Correo del usuario}';

    protected $description = 'Asigna el rol Super Administrador a un usuario existente (reemplaza su rol actual)';

    public function handle(): int
    {
        $user = User::where('email', $this->argument('email'))->first();

        if (! $user) {
            $this->error('No existe un usuario con ese correo.');

            return self::FAILURE;
        }

        $role = Role::findOrCreate(CatalogoPermisos::SUPER_ADMIN, 'web');
        $role->givePermissionTo(array_filter(
            CatalogoPermisos::permisosSuperAdministrador(),
            fn ($p) => \Spatie\Permission\Models\Permission::where('name', $p)->where('guard_name', 'web')->exists()
        ));

        $antes = $user->getRoleNames()->all();
        $user->syncRoles([$role]);
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        Registro::actividad('usuario.rol_cambiado', "Asignó Super Administrador a {$user->name} (consola)", $user, ['antes' => $antes, 'despues' => $role->name], 'notice');

        $this->info("{$user->name} ({$user->email}) ahora es Super Administrador." . ($antes ? ' Rol anterior: ' . implode(', ', $antes) . '.' : ''));

        return self::SUCCESS;
    }
}
