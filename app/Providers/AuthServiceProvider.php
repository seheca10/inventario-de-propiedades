<?php

namespace App\Providers;

use App\Models\Inventario;
use App\Models\PqrsTicket;
use App\Models\User;
use App\Policies\InventarioPolicy;
use App\Policies\PqrsTicketPolicy;
use App\Support\CatalogoPermisos;
use Illuminate\Foundation\Support\Providers\AuthServiceProvider as ServiceProvider;
use Illuminate\Support\Facades\Gate;

class AuthServiceProvider extends ServiceProvider
{
    /**
     * The policy mappings for the application.
     *
     * Los permisos por pantalla viven en Spatie (CatalogoPermisos / RoleSeeder) y
     * se aplican en las rutas; aquí solo se registran las reglas por registro.
     *
     * @var array<class-string, class-string>
     */
    protected $policies = [
        Inventario::class => InventarioPolicy::class,
        PqrsTicket::class => PqrsTicketPolicy::class,
    ];

    public function boot()
    {
        $this->registerPolicies();

        // Super Administrador: pasa cualquier permiso, política o habilidad,
        // salvo los que son de otro tipo de usuario (panel del contratista).
        Gate::before(function (User $user, string $ability) {
            if (in_array($ability, CatalogoPermisos::SOLO_SU_ROL, true)) {
                return null;
            }

            return $user->isSuperAdmin() ? true : null;
        });

        // Registro del sistema: no se asigna a ningún rol; solo pasa por Gate::before.
        Gate::define(CatalogoPermisos::VER_REGISTROS, fn (User $user) => false);
    }
}
