<?php

namespace App\Mail;

use App\Models\PqrsTicket;
use App\Models\TicketQuote;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

/**
 * Cotización lista para aprobar. Va a quien asume el costo del ticket
 * (propietario o arrendatario), con el enlace secreto de la cotización.
 */
class QuoteReadyForApproval extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public readonly PqrsTicket $ticket,
        public readonly TicketQuote $quote,
    ) {}

    public function build()
    {
        return $this->markdown('emails.pqrs.quote-approval')
            ->subject('Cotización lista para revisión - ' . $this->ticket->ticket_number)
            ->with([
                'ticket' => $this->ticket,
                'quote' => $this->quote,
            ]);
    }
}
