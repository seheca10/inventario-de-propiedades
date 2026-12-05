@php $foto = \App\Support\DocumentoInventario::imagen($observacion->imagen_evidencia, $paraPdf ?? false); @endphp
<tr>
    <td colspan="12" class="celda-observacion">
        <p class="texto-observacion">{{ $observacion->observaciones }}</p>
        @if ($foto)
            <img class="img-evidencia" src="{{ $foto }}" alt="Evidencia" width="200" height="200">
        @endif
    </td>
</tr>
