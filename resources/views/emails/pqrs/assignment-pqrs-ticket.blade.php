@component('mail::message')
# Hola, {{ $ticket->contact_name ?? 'Usuario' }}

Tu solicitud **{{ $ticket->ticket_number }}** fue asignada al contratista **{{ $contractor->name }}**.

Pronto te propondremos fechas para la visita de diagnóstico; podrás elegir la que mejor te convenga desde el enlace de seguimiento.

@component('mail::button', ['url' => $ticket->public_url])
Ver estado de mi solicitud
@endcomponent

Este mensaje fue generado automáticamente, por favor no respondas a este correo.

Gracias,<br>
{{ config('pqrs.agency_name') }}
@endcomponent
