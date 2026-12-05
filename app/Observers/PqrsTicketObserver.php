<?php

namespace App\Observers;

use App\Models\PqrsTicket;
use Illuminate\Support\Str;

/**
 * Identificadores del ticket. Registrado en AppServiceProvider::boot().
 */
class PqrsTicketObserver
{
    /**
     * Token secreto para las páginas públicas del arrendatario. Se genera una
     * sola vez y nunca se expone el id consecutivo en esas URLs.
     */
    public function creating(PqrsTicket $ticket): void
    {
        $ticket->public_token = $ticket->public_token ?: Str::random(64);
    }

    /**
     * Radicado legible y auditable: PQRS-{año}-{id con 6 dígitos}.
     * Se asigna después del insert porque depende del id.
     */
    public function created(PqrsTicket $ticket): void
    {
        if ($ticket->ticket_number) {
            return;
        }

        $ticket->ticket_number = sprintf('PQRS-%s-%06d', $ticket->created_at->format('Y'), $ticket->id);
        $ticket->saveQuietly();
    }
}
