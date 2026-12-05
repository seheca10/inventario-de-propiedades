<?php

namespace App\Exceptions;

use App\Support\Registro;
use Illuminate\Foundation\Exceptions\Handler as ExceptionHandler;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;
use Throwable;

class Handler extends ExceptionHandler
{
    /**
     * A list of the exception types that are not reported.
     *
     * @var array<int, class-string<Throwable>>
     */
    protected $dontReport = [
        InvalidPqrsTransition::class,
    ];

    /**
     * A list of the inputs that are never flashed for validation exceptions.
     *
     * @var array<int, string>
     */
    protected $dontFlash = [
        'current_password',
        'password',
        'password_confirmation',
    ];

    /**
     * Register the exception handling callbacks for the application.
     *
     * @return void
     */
    public function register()
    {
        // Las excepciones reportadas llegan al registro del sistema por el canal de
        // log "base_de_datos" (config/logging.php). Los 403 no se reportan como
        // error, pero se dejan como acceso denegado: muestran quién intenta entrar
        // a pantallas que no le corresponden.
        $this->renderable(function (AccessDeniedHttpException $e, $request) {
            Registro::acceso('acceso.denegado', 'Acceso denegado a ' . $request->method() . ' /' . ltrim($request->path(), '/'), null, 'warning');

            return null; // respuesta 403 normal
        });

        // Paso PQRS fuera de orden (doble clic, pestaña desactualizada, enlace viejo):
        // no es un error del sistema, se informa al usuario y se vuelve atrás.
        $this->renderable(function (InvalidPqrsTransition $e, $request) {
            if ($request->expectsJson()) {
                return response()->json(['message' => $e->getMessage()], 409);
            }

            return redirect()->back()->withInput()->with('error', $e->getMessage());
        });
    }
}
