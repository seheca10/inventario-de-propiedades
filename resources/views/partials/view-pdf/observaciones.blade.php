{{--
    Observaciones del inventario: generales (observacion_adicionals) y por área
    (observacion_adicional_habitacions, agrupadas por area_nombre).
    Variables: $inventario, $paraPdf (bool).
--}}
@php
    $generales = $inventario->observaciones;
    $porArea = optional($inventario->propiedad)->observacionesHabitaciones
        ? $inventario->propiedad->observacionesHabitaciones->groupBy(fn ($obs) => $obs->area_nombre ?: 'Propiedad')
        : collect();
@endphp

@if ($generales->isNotEmpty() || $porArea->isNotEmpty())
<table class="table table-bordered tabla-ambiente">
    <thead>
        <tr><th colspan="12" class="text-center titulo-seccion">OBSERVACIONES</th></tr>
    </thead>
    <tbody>
        @if ($generales->isNotEmpty())
            <tr><th colspan="12" class="text-center subtitulo">GENERALES</th></tr>
            @foreach ($generales as $observacion)
                @include('partials.view-pdf.observacion-fila', ['observacion' => $observacion])
            @endforeach
        @endif

        @foreach ($porArea as $area => $observaciones)
            <tr><th colspan="12" class="text-center subtitulo">{{ mb_strtoupper($area) }}</th></tr>
            @foreach ($observaciones as $observacion)
                @include('partials.view-pdf.observacion-fila', ['observacion' => $observacion])
            @endforeach
        @endforeach
    </tbody>
</table>
@endif
