<table class="table table-bordered tabla-ambiente">
    <thead>
        <tr>
          <th colspan="12" class="text-center titulo-seccion">OBSERVACIONES</th>
        </tr>
    </thead>
    @foreach ($inventario->propiedad->observaciones as $observacion)
    <tbody>
    <tr>
        <td colspan="6" class="celda-observacion">
            <p class="texto-observacion">{{ $observacion->observaciones }}</p>
            <img class="img-evidencia" src="{{ str_replace('public/', '', asset('storage/' . $observacion->imagen_evidencia)) }}" alt="Evidencia" width="200" height="200">
        </td>
    </tr>
    </tbody>
    @endforeach
</table>