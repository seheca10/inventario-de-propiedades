<?php

namespace App\Policies;

use App\Models\Owner;
use Illuminate\Auth\Access\HandlesAuthorization;

class OwnerPolicy
{
    use HandlesAuthorization;

    /**
     * Determinar si el usuario puede ver el propietario.
     */
    public function view(User $user, Owner $owner): bool
    {
        return $user->hasAnyRole(['administrador', 'agente inmobiliario', 'asistente administrativa']);
    }

    /**
     * Determinar si el usuario puede crear propietario.
     */
    public function create(User $user): bool
    {
        return $user->hasAnyRole(['administrador', 'agente inmobiliario']);
    }

    /**
     * Determinar si el usuario puede actualizar el propietario.
     */
    public function update(User $user, Owner $owner): bool
    {
        return $user->hasRole('administrador') || $owner->user_id === $user->id;
    }

    /**
     * Determinar si el usuario puede eliminar el propietario.
     */
    public function delete(User $user, Owner $owner): bool
    {
        return $user->hasRole('administrador');
    }
}