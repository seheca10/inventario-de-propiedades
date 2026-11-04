<?php

namespace App\Policies;

use App\Models\PqrsTicket;
use Illuminate\Auth\Access\HandlesAuthorization;

class PqrsTicketPolicy
{
    use HandlesAuthorization;

    /**
     * Determinar si el usuario puede ver el ticket.
     */
    public function view(User $user, PqrsTicket $ticket): bool
    {
        return $user->hasAnyRole(['administrador', 'agente inmobiliario', 'asistente administrativa']) ||
               $ticket->tenant_id && $ticket->tenant->user_id === $user->id ||
               $ticket->owner_id && $ticket->owner->user_id === $user->id;
    }

    /**
     * Determinar si el usuario puede asignar el ticket.
     */
    public function assign(User $user, PqrsTicket $ticket): bool
    {
        return $user->hasRole('administrador');
    }

    /**
     * Determinar si el usuario puede generar cotización.
     */
    public function quote(User $user, PqrsTicket $ticket): bool
    {
        return $user->hasAnyRole(['administrador', 'agente inmobiliario']);
    }

    /**
     * Determinar si el usuario puede aprobar cotización.
     */
    public function approveQuote(User $user, PqrsTicket $ticket): bool
    {
        return $user->hasRole('administrador');
    }

    /**
     * Determinar si el usuario puede rechazar cotización.
     */
    public function rejectQuote(User $user, PqrsTicket $ticket): bool
    {
        return $user->hasRole('administrador');
    }

    /**
     * Determinar si el usuario puede cerrar el ticket.
     */
    public function close(User $user, PqrsTicket $ticket): bool
    {
        return $user->hasRole('administrador');
    }
}