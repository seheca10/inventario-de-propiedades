<table class="table table-bordered tabla-ambiente">
  <thead>
    <tr>
      <th colspan="12" class="text-center titulo-seccion">ENTRADA PRINCIPAL</th>
    </tr>
  </thead>
  <tbody>
    <tr>
      <td colspan="5" class="campo">Puerta Principal</td>
      <td colspan="1"><span class="valor">{{ $inventario->propiedad->puerta_principal }}</span></td>
      <td colspan="5" class="campo">Cerradura Puerta</td>
      <td colspan="1"><span class="valor">{{ $inventario->propiedad->cerradura_puerta }}</span></td>
    </tr>
    <tr>
      <td colspan="5" class="campo">Otras puertas</td>
      <td colspan="1"><span class="valor">{{ $inventario->propiedad->otras_puertas }}</span></td>
      <td colspan="5" class="campo">Ventana</td>
      <td colspan="1"><span class="valor">{{ $inventario->propiedad->ventana }}</span></td>
    </tr>
    <tr>
      <td colspan="5" class="campo">Pisos</td>
      <td colspan="1"><span class="valor">{{ $inventario->propiedad->pisos }}</span></td>
      <td colspan="5" class="campo">Paredes</td>
      <td colspan="1"><span class="valor">{{ $inventario->propiedad->paredes }}</span></td>
    </tr>
    <tr>
      <td colspan="5" class="campo">Techos</td>
      <td colspan="1"><span class="valor">{{ $inventario->propiedad->techos }}</span></td>
      <td colspan="5" class="campo">Tomas eléctricas</td>
      <td colspan="1"><span class="valor">{{ $inventario->propiedad->tomas_electricas }}</span></td>
    </tr>
    <tr>
      <td colspan="5" class="campo">Interruptores</td>
      <td colspan="1"><span class="valor">{{ $inventario->propiedad->interruptores }}</span></td>
      <td colspan="5" class="campo">Lámparas</td>
      <td colspan="1"><span class="valor">{{ $inventario->propiedad->lamparas }}</span></td>
    </tr>
    <tr>
      <td colspan="5" class="campo">Persianas</td>
      <td colspan="1"><span class="valor">{{ $inventario->propiedad->persianas }}</span></td>
      <td colspan="5" class="campo">Material persianas</td>
      <td colspan="1"><span class="valor">{{ $inventario->propiedad->tipo_material_persianas }}</span></td>
    </tr>
    <tr>
      <td colspan="5" class="campo">Escaleras</td>
      <td colspan="1"><span class="valor">{{ $inventario->propiedad->escaleras }}</span></td>
      <td colspan="5" class="campo">Timbre</td>
      <td colspan="1"><span class="valor">{{ $inventario->propiedad->timbre }}</span></td>
    </tr>
    <tr>
      <td colspan="5" class="campo">Citofonos</td>
      <td colspan="1"><span class="valor">{{ $inventario->propiedad->citofonos }}</span></td>
      <td colspan="5" class="campo">Rosetas</td>
      <td colspan="1"><span class="valor">{{ $inventario->propiedad->rosetas }}</span></td>
    </tr>
    <tr>
      <td colspan="5" class="campo">Tablero eléctrico</td>
      <td colspan="1"><span class="valor">{{ $inventario->propiedad->caja_de_fusibles }}</span></td>
      <td colspan="5" class="campo">Otros</td>
      <td colspan="1"><span class="valor">{{ $inventario->propiedad->otros }}</span></td>
    </tr>
  </tbody>
</table>