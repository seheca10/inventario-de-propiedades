<?php

namespace App\Policies;

use App\Models\Tenant;
use Illuminate\Auth\Access\HandlesAuthorization;

class TenantPolicy
{
    use HandlesAuthorization;

    /**
     * Determinar si el usuario puede ver el inquilino.
     */
    public function view(User $user, Tenant $tenant): bool
    {
        return $user->hasAnyRole(['administrador', 'agente inmobiliario', 'asistente administrativa']);
    }

    /**
     * Determinar si el usuario puede crear inquilino.
     */
    public function create(User $user): bool
    {
        return $user->hasAnyRole(['administrador', 'agente inmobiliario']);
    }

    /**
     * Determinar si el usuario puede actualizar el inquilino.
     */
    public function update(User $user, Tenant $tenant): bool
    {
        return $user->hasRole('administrador') || $tenant->user_id === $user->id;
    }

    /**
     * Determinar si el usuario puede eliminar el inquilino.
     */
    public function delete(User $user, Tenant $tenant): bool
    {
        return $user->hasRole('administrador');
    }
}