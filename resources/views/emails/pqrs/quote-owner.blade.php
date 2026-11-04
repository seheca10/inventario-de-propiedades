@component('mail::message')
# Hola, {{ $ticket->owner?->name ?? 'Propietario' }}

Hay una cotización pendiente de su aprobación para el inmueble a su nombre.

### Solicitud
* **Radicado:** {{ $ticket->ticket_number }}
* **Motivo:** {{ $ticket->category }} | {{ $ticket->issue_type }}

### Cotización
* **Mano de obra:** $ {{ number_format($quote->labor_cost, 0, ',', '.') }} COP
* **Materiales:** $ {{ number_format($quote->material_cost, 0, ',', '.') }} COP
* **Costos administrativos:** $ {{ number_format($quote->administrative_cost, 0, ',', '.') }} COP
* **Total:** **$ {{ number_format($quote->total_amount, 0, ',', '.') }} COP**

{{ $quote->description }}

@component('mail::button', ['url' => $quote->owner_review_url])
Revisar y aprobar o rechazar
@endcomponent

El enlace es personal; no es necesario iniciar sesión.

Atentamente,<br>
{{ config('pqrs.agency_name') }}
@endcomponent
