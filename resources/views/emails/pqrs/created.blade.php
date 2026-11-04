@component('mail::message')
# Hola, {{ $ticket->contact_name ?? 'Usuario' }}

Hemos recibido tu solicitud de **PQRS** con el radicado **{{ $ticket->ticket_number }}**.

Nuestro equipo está revisando tu caso. En un plazo no mayor a **48 horas hábiles** nos pondremos en contacto contigo.

Desde el siguiente enlace puedes consultar el estado de tu solicitud y, cuando corresponda, elegir la fecha de la visita técnica. **Guárdalo**: es personal.

@component('mail::button', ['url' => $ticket->public_url])
Ver estado de mi solicitud
@endcomponent

Este mensaje fue generado automáticamente, por favor no respondas a este correo.

Gracias,<br>
{{ config('pqrs.agency_name') }}
@endcomponent
