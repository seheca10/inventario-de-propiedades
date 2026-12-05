<?php

namespace App\Models\Concerns;

use App\Support\Registro;

/**
 * Registra en el registro del sistema cada vez que el modelo se crea, edita,
 * elimina o restaura (con qué cambió; sin contraseñas, tokens ni firmas).
 */
trait RegistraActividad
{
    public static function bootRegistraActividad(): void
    {
        static::created(fn ($modelo) => Registro::cambio($modelo, 'creado'));
        static::updated(fn ($modelo) => Registro::cambio($modelo, 'actualizado'));
        static::deleted(fn ($modelo) => Registro::cambio($modelo, 'eliminado'));

        if (method_exists(static::class, 'restored')) {
            static::restored(fn ($modelo) => Registro::cambio($modelo, 'restaurado'));
        }
    }
}
