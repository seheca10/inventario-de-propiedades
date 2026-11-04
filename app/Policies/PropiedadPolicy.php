<?php

namespace App\Policies;

use App\Models\Propiedad;
use Illuminate\Auth\Access\HandlesAuthorization;

class PropiedadPolicy
{
    use HandlesAuthorization;

    /**
     * Determinar si el usuario puede ver la propiedad.
     */
    public function view(User $user, Propiedad $propiedad): bool
    {
        return $user->hasAnyRole(['administrador', 'agente inmobiliario', 'asistente administrativa']) ||
               $propiedad->inventario->user_id === $user->id;
    }

    /**
     * Determinar si el usuario puede crear propiedad.
     */
    public function create(User $user): bool
    {
        return $user->hasAnyRole(['administrador', 'agente inmobiliario']);
    }

    /**
     * Determinar si el usuario puede actualizar la propiedad.
     */
    public function update(User $user, Propiedad $propiedad): bool
    {
        return $user->hasRole('administrador') || 
               ($user->hasRole('agente inmobiliario') && $propiedad->inventario->user_id === $user->id);
    }

    /**
     * Determinar si el usuario puede eliminar la propiedad.
     */
    public function delete(User $user, Propiedad $propiedad): bool
    {
        return $user->hasRole('administrador');
    }
}