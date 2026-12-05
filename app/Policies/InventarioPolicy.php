<?php

namespace App\Policies;

use App\Models\Inventario;
use App\Models\User;
use Illuminate\Auth\Access\HandlesAuthorization;

/**
 * Regla de negocio (definida por la inmobiliaria): un agente solo diligencia,
 * edita y firma sus propios inventarios; quien tenga `inventories.edit-any`
 * (el administrador) puede hacerlo sobre todos. Ver todos sigue permitido con
 * `inventories.list`.
 */
class InventarioPolicy
{
    use HandlesAuthorization;

    public function update(User $user, Inventario $inventario): bool
    {
        if (! $user->can('inventories.create')) {
            return false;
        }

        return $user->can('inventories.edit-any')
            || (int) $inventario->user_id === (int) $user->id;
    }

    /**
     * Un inventario con incidencias convertidas en PQRS no se elimina: se
     * rompería la trazabilidad del ticket con su origen (spec sprint 7).
     */
    public function delete(User $user, Inventario $inventario): bool
    {
        return $user->can('inventories.delete')
            && ! $inventario->incidents()->where('status', \App\Models\InventoryIncident::STATUS_CONVERTED)->exists();
    }
}
