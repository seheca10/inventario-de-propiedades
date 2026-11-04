<?php

namespace App\Providers;

use Illuminate\Foundation\Support\Providers\AuthServiceProvider as ServiceProvider;
use Illuminate\Support\Facades\Gate;

class AuthServiceProvider extends ServiceProvider
{
    /**
     * The policy mappings for the application.
     *
     * @var array<class-string, class-string>
     */
    protected $policies = [
        App\Models\User::class => App\Policies\UserPolicy::class,
        App\Models\Inventario::class => App\Policies\InventarioPolicy::class,
        App\Models\PqrsTicket::class => App\Policies\PqrsTicketPolicy::class,
        App\Models\Propiedad::class => App\Policies\PropiedadPolicy::class,
        App\Models\Owner::class => App\Policies\OwnerPolicy::class,
        App\Models\Tenant::class => App\Policies\TenantPolicy::class,
    ];

    /**
     * Register any authentication / authorization services.
     *
     * @return void
     */
    public function boot()
    {
        $this->registerPolicies();

        //
    }
}
