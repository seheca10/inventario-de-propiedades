<?php

namespace App\Policies;

use App\Models\PqrsTicket;
use App\Models\User;
use Illuminate\Auth\Access\HandlesAuthorization;

/**
 * Autorización a nivel de registro para tickets PQRS.
 *
 * Los permisos por rol (qué pantallas ve cada quien) se resuelven en las rutas
 * con `can:<permiso>`. Esta policy cubre lo que un permiso no puede expresar:
 * que un contratista solo opere los tickets que tiene asignados.
 */
class PqrsTicketPolicy
{
    use HandlesAuthorization;

    /**
     * El contratista puede trabajar el ticket (aceptar, cotizar, reportar visita,
     * iniciar y finalizar) solo si es el contratista vigente: el de la asignación
     * más reciente. Si el ticket se reasigna, el anterior pierde el acceso.
     */
    public function work(User $user, PqrsTicket $ticket): bool
    {
        $contractor = $user->contractor;

        if ($contractor === null || ! $user->can('contractor.admin')) {
            return false;
        }

        return $ticket->currentAssignment !== null
            && (int) $ticket->currentAssignment->contractor_id === (int) $contractor->id;
    }
}
