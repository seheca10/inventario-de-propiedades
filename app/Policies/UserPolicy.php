<?php

namespace App\Policies;

use App\Models\User;
use Illuminate\Auth\Access\HandlesAuthorization;

class UserPolicy
{
    use HandlesAuthorization;

    /**
     * Determinar si el usuario puede ver cualquier usuario.
     */
    public function viewAny(User $user): bool
    {
        return $user->hasRole('administrador');
    }

    /**
     * Determinar si el usuario puede ver el perfil.
     */
    public function view(User $user, User $model): bool
    {
        return $model->id === $user->id || $user->hasRole('administrador');
    }

    /**
     * Determinar si el usuario puede crear nuevos usuarios.
     */
    public function create(User $user): bool
    {
        return $user->hasRole('administrador') || $user->hasRole('agente inmobiliario');
    }

    /**
     * Determinar si el usuario puede actualizar el usuario.
     */
    public function update(User $user, User $model): bool
    {
        return $model->id === $user->id || $user->hasRole('administrador');
    }

    /**
     * Determinar si el usuario puede eliminar el usuario.
     */
    public function delete(User $user, User $model): bool
    {
        return $user->hasRole('administrador');
    }
}