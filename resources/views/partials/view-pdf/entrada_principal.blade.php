<table class="table table-bordered tabla-ambiente">
  <thead>
    <tr>
      <th colspan="12" class="text-center titulo-seccion">ENTRADA PRINCIPAL</th>
    </tr>
  </thead>
  <tbody>
    <tr>
      <td colspan="5" class="campo">Puerta Principal</td>
      <td colspan="1">{!! \App\Support\DocumentoInventario::estado($inventario->propiedad->puerta_principal) !!}</td>
      <td colspan="5" class="campo">Cerradura Puerta</td>
      <td colspan="1">{!! \App\Support\DocumentoInventario::estado($inventario->propiedad->cerradura_puerta) !!}</td>
    </tr>
    <tr>
      <td colspan="5" class="campo">Otras puertas</td>
      <td colspan="1">{!! \App\Support\DocumentoInventario::estado($inventario->propiedad->otras_puertas) !!}</td>
      <td colspan="5" class="campo">Ventana</td>
      <td colspan="1">{!! \App\Support\DocumentoInventario::estado($inventario->propiedad->ventana) !!}</td>
    </tr>
    <tr>
      <td colspan="5" class="campo">Pisos</td>
      <td colspan="1">{!! \App\Support\DocumentoInventario::estado($inventario->propiedad->pisos) !!}</td>
      <td colspan="5" class="campo">Paredes</td>
      <td colspan="1">{!! \App\Support\DocumentoInventario::estado($inventario->propiedad->paredes) !!}</td>
    </tr>
    <tr>
      <td colspan="5" class="campo">Techos</td>
      <td colspan="1">{!! \App\Support\DocumentoInventario::estado($inventario->propiedad->techos) !!}</td>
      <td colspan="5" class="campo">Tomas eléctricas</td>
      <td colspan="1">{!! \App\Support\DocumentoInventario::estado($inventario->propiedad->tomas_electricas) !!}</td>
    </tr>
    <tr>
      <td colspan="5" class="campo">Interruptores</td>
      <td colspan="1">{!! \App\Support\DocumentoInventario::estado($inventario->propiedad->interruptores) !!}</td>
      <td colspan="5" class="campo">Lámparas</td>
      <td colspan="1">{!! \App\Support\DocumentoInventario::estado($inventario->propiedad->lamparas) !!}</td>
    </tr>
    <tr>
      <td colspan="5" class="campo">Persianas</td>
      <td colspan="1">{!! \App\Support\DocumentoInventario::estado($inventario->propiedad->persianas) !!}</td>
      <td colspan="5" class="campo">Material persianas</td>
      <td colspan="1">{!! \App\Support\DocumentoInventario::estado($inventario->propiedad->tipo_material_persianas) !!}</td>
    </tr>
    <tr>
      <td colspan="5" class="campo">Escaleras</td>
      <td colspan="1">{!! \App\Support\DocumentoInventario::estado($inventario->propiedad->escaleras) !!}</td>
      <td colspan="5" class="campo">Timbre</td>
      <td colspan="1">{!! \App\Support\DocumentoInventario::estado($inventario->propiedad->timbre) !!}</td>
    </tr>
    <tr>
      <td colspan="5" class="campo">Citofonos</td>
      <td colspan="1">{!! \App\Support\DocumentoInventario::estado($inventario->propiedad->citofonos) !!}</td>
      <td colspan="5" class="campo">Rosetas</td>
      <td colspan="1">{!! \App\Support\DocumentoInventario::estado($inventario->propiedad->rosetas) !!}</td>
    </tr>
    <tr>
      <td colspan="5" class="campo">Tablero eléctrico</td>
      <td colspan="1">{!! \App\Support\DocumentoInventario::estado($inventario->propiedad->caja_de_fusibles) !!}</td>
      <td colspan="5" class="campo">Otros</td>
      <td colspan="1">{!! \App\Support\DocumentoInventario::estado($inventario->propiedad->otros) !!}</td>
    </tr>
  </tbody>
</table>