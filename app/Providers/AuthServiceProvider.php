<?php

namespace App\Providers;

use App\Models\Inventario;
use App\Models\PqrsTicket;
use App\Policies\InventarioPolicy;
use App\Policies\PqrsTicketPolicy;
use Illuminate\Foundation\Support\Providers\AuthServiceProvider as ServiceProvider;

class AuthServiceProvider extends ServiceProvider
{
    /**
     * The policy mappings for the application.
     *
     * Los permisos por pantalla viven en Spatie (RoleSeeder) y se aplican en las
     * rutas; aquí solo se registran las reglas por registro.
     *
     * @var array<class-string, class-string>
     */
    protected $policies = [
        Inventario::class => InventarioPolicy::class,
        PqrsTicket::class => PqrsTicketPolicy::class,
    ];

    /**
     * Register any authentication / authorization services.
     *
     * @return void
     */
    public function boot()
    {
        $this->registerPolicies();
    }
}
