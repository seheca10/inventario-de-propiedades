<?php

namespace App\Http\Livewire\Traits;

use App\Models\Inventario;
use App\Models\Propiedad;
use Illuminate\Support\Facades\Gate;

/**
 * Verifica InventarioPolicy::update desde componentes Livewire.
 *
 * Debe llamarse en cada acción que escribe, no solo en mount(): en Livewire 2
 * las propiedades públicas (ej. inventarioId) viajan al navegador y pueden ser
 * alteradas en la siguiente petición.
 */
trait AuthorizesInventoryEdits
{
    /**
     * @param  Inventario|int|string  $inventario
     */
    protected function authorizeInventarioEdit($inventario): Inventario
    {
        $inventario = $inventario instanceof Inventario
            ? $inventario
            : Inventario::findOrFail($inventario);

        Gate::authorize('update', $inventario);

        return $inventario;
    }

    /**
     * @param  Propiedad|int|string  $propiedad
     */
    protected function authorizePropiedadEdit($propiedad): Propiedad
    {
        $propiedad = $propiedad instanceof Propiedad
            ? $propiedad
            : Propiedad::findOrFail($propiedad);

        $this->authorizeInventarioEdit($propiedad->inventario()->firstOrFail());

        return $propiedad;
    }
}
