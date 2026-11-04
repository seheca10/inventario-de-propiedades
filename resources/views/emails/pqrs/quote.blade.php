@component('mail::message')
# Hola, {{ $ticket->contact_name ?? 'Usuario' }}

El contratista registró la cotización para tu solicitud **{{ $ticket->ticket_number }}** ({{ $ticket->category }} | {{ $ticket->issue_type }}).

La cotización fue enviada al **propietario del inmueble** para su aprobación. Te avisaremos cuando la apruebe para agendar el trabajo.

@component('mail::button', ['url' => $ticket->public_url])
Ver estado de mi solicitud
@endcomponent

Este mensaje fue generado automáticamente, por favor no respondas a este correo.

Atentamente,<br>
{{ config('pqrs.agency_name') }}
@endcomponent
