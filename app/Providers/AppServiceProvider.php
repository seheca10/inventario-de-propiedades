<?php

namespace App\Providers;

use App\Models\PqrsTicket;
use App\Observers\PqrsTicketObserver;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     *
     * @return void
     */
    public function register()
    {
        //
    }

    /**
     * Bootstrap any application services.
     *
     * @return void
     */
    public function boot()
    {
        PqrsTicket::observe(PqrsTicketObserver::class);
    }
}
