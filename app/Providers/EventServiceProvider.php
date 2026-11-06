<?php

namespace App\Providers;

use App\Models\User;
use App\Support\Registro;
use Illuminate\Auth\Events\Failed;
use Illuminate\Auth\Events\Lockout;
use Illuminate\Auth\Events\Login;
use Illuminate\Auth\Events\Logout;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Auth\Events\Registered;
use Illuminate\Support\Str;
use Illuminate\Auth\Listeners\SendEmailVerificationNotification;
use Illuminate\Foundation\Support\Providers\EventServiceProvider as ServiceProvider;
use Illuminate\Support\Facades\Event;

class EventServiceProvider extends ServiceProvider
{
    /**
     * The event listener mappings for the application.
     *
     * @var array<class-string, array<int, class-string>>
     */
    protected $listen = [
        Registered::class => [
            SendEmailVerificationNotification::class,
        ],
    ];

    /**
     * Register any events for your application.
     *
     * @return void
     */
    public function boot()
    {
        // Accesos al registro del sistema.
        Event::listen(Login::class, fn (Login $e) => Registro::acceso('login', 'Inició sesión', $e->user instanceof User ? $e->user : null));
        Event::listen(Logout::class, fn (Logout $e) => Registro::acceso('logout', 'Cerró sesión', $e->user instanceof User ? $e->user : null));
        Event::listen(Failed::class, fn (Failed $e) => Registro::acceso(
            'login.fallido',
            'Intento de inicio de sesión fallido con ' . Str::limit((string) ($e->credentials['email'] ?? '¿sin correo?'), 120),
            null,
            'warning',
            ['usuario_existe' => $e->user !== null]
        ));
        Event::listen(Lockout::class, fn (Lockout $e) => Registro::acceso(
            'login.bloqueado',
            'Demasiados intentos de inicio de sesión con ' . Str::limit((string) $e->request->input('email'), 120) . ': bloqueado temporalmente',
            null,
            'warning'
        ));
        Event::listen(PasswordReset::class, fn (PasswordReset $e) => Registro::acceso('password.restablecida', 'Restableció su contraseña', $e->user instanceof User ? $e->user : null, 'notice'));
    }
}
