{{-- Secciones sin tabla propia (balcón, patio, estudio...) guardadas en inventario_secciones_extra. --}}
@foreach ($inventario->seccionesExtra as $seccion)
<table class="table table-bordered tabla-ambiente">
    <thead>
        <tr><th colspan="12" class="text-center titulo-seccion">{{ mb_strtoupper($seccion->titulo) }}</th></tr>
    </thead>
    <tbody>
        @foreach (array_chunk($seccion->valores ?? [], 2, true) as $par)
            <tr>
                @foreach ($par as $campo => $valor)
                    <td colspan="5" class="campo">{{ \App\Services\SeccionFields::formatNombreCampo($campo) }}</td>
                    <td colspan="1">{!! \App\Support\DocumentoInventario::estado($valor ?: '—') !!}</td>
                @endforeach
                @if (count($par) === 1)
                    <td colspan="6"></td>
                @endif
            </tr>
        @endforeach
    </tbody>
</table>
@endforeach
