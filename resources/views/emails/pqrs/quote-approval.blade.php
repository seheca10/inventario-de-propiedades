@component('mail::message')
# Hola, {{ $ticket->payer_name ?? $ticket->cost_bearer_label }}

@if ($ticket->tenant_pays)
Hay una cotización pendiente de su aprobación. El costo de esta reparación está **a cargo del arrendatario**.
@else
Hay una cotización pendiente de su aprobación para el inmueble a su nombre.
@endif

### Solicitud
* **Radicado:** {{ $ticket->ticket_number }}
* **Motivo:** {{ $ticket->category }} | {{ $ticket->issue_type }}

### Cotización
* **Mano de obra:** $ {{ number_format($quote->labor_cost, 0, ',', '.') }} COP
* **Materiales:** $ {{ number_format($quote->material_cost, 0, ',', '.') }} COP
* **Costos administrativos:** $ {{ number_format($quote->administrative_cost, 0, ',', '.') }} COP
* **Total:** **$ {{ number_format($quote->total_amount, 0, ',', '.') }} COP**

{{ $quote->description }}

@component('mail::button', ['url' => $quote->review_url])
Revisar y aprobar o rechazar
@endcomponent

El enlace es personal; no es necesario iniciar sesión.

Atentamente,<br>
{{ config('pqrs.agency_name') }}
@endcomponent
