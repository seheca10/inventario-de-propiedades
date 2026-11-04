<?php

namespace App\Policies;

use App\Models\Inventario;
use Illuminate\Auth\Access\HandlesAuthorization;

class InventarioPolicy
{
    use HandlesAuthorization;

    /**
     * Determinar si el usuario puede ver el inventario.
     */
    public function view(User $user, Inventario $inventario): bool
    {
        return $user->hasAnyRole(['administrador', 'agente inmobiliario', 'asistente administrativa']);
    }

    /**
     * Determinar si el usuario puede crear inventarios.
     */
    public function create(User $user): bool
    {
        return $user->hasAnyRole(['administrador', 'agente inmobiliario']);
    }

    /**
     * Determinar si el usuario puede actualizar el inventario.
     */
    public function update(User $user, Inventario $inventario): bool
    {
        return $user->hasAnyRole(['administrador']) || 
               ($user->hasRole('agente inmobiliario') && $inventario->user_id === $user->id);
    }

    /**
     * Determinar si el usuario puede eliminar el inventario.
     */
    public function delete(User $user, Inventario $inventario): bool
    {
        return $user->hasRole('administrador');
    }
}