<table class="table table-bordered tabla-ambiente">
  <thead>
    <tr>
      <th colspan="12" class="text-center titulo-seccion">COCINA</th>
    </tr>
  </thead>
  <tbody>
    <tr>
      <td colspan="5" class="campo">Puerta</td>
      <td colspan="1">{!! \App\Support\DocumentoInventario::estado($inventario->propiedad->puerta_cocina) !!}</td>
      <td colspan="5" class="campo">Cerradura</td>
      <td colspan="1">{!! \App\Support\DocumentoInventario::estado($inventario->propiedad->cerradura_cocina) !!}</td>
    </tr>
    <tr>
      <td colspan="5" class="campo">Llaves</td>
      <td colspan="1">{!! \App\Support\DocumentoInventario::estado($inventario->propiedad->llaves_cocina) !!}</td>
      <td colspan="5" class="campo">Ventana</td>
      <td colspan="1">{!! \App\Support\DocumentoInventario::estado($inventario->propiedad->ventana_cocina) !!}</td>
    </tr>
    <tr>
      <td colspan="5" class="campo">Cortinas</td>
      <td colspan="1">{!! \App\Support\DocumentoInventario::estado($inventario->propiedad->cortinas_cocina) !!}</td>
      <td colspan="5" class="campo">Paredes</td>
      <td colspan="1">{!! \App\Support\DocumentoInventario::estado($inventario->propiedad->paredes_cocina) !!}</td>
    </tr>
    <tr>
      <td colspan="5" class="campo">Pisos</td>
      <td colspan="1">{!! \App\Support\DocumentoInventario::estado($inventario->propiedad->pisos_cocina) !!}</td>
      <td colspan="5" class="campo">Techos</td>
      <td colspan="1">{!! \App\Support\DocumentoInventario::estado($inventario->propiedad->techos_cocina) !!}</td>
    </tr>
    <tr>
      <td colspan="5" class="campo">Tomas eléctricas</td>
      <td colspan="1">{!! \App\Support\DocumentoInventario::estado($inventario->propiedad->tomas_electricas_cocina) !!}</td>
      <td colspan="5" class="campo">Lámparas</td>
      <td colspan="1">{!! \App\Support\DocumentoInventario::estado($inventario->propiedad->lamparas_cocina) !!}</td>
    </tr>
    <tr>
      <td colspan="5" class="campo">Bombillos</td>
      <td colspan="1">{!! \App\Support\DocumentoInventario::estado($inventario->propiedad->bombillos_cocina) !!}</td>
      <td colspan="5" class="campo">Interruptores</td>
      <td colspan="1">{!! \App\Support\DocumentoInventario::estado($inventario->propiedad->interruptores_cocina) !!}</td>
    </tr>
    <tr>
      <td colspan="5" class="campo">Instalación gas</td>
      <td colspan="1">{!! \App\Support\DocumentoInventario::estado($inventario->propiedad->instalacion_gas_cocina) !!}</td>
      <td colspan="5" class="campo">Lavaplatos</td>
      <td colspan="1">{!! \App\Support\DocumentoInventario::estado($inventario->propiedad->lavaplatos_cocina) !!}</td>
    </tr>
    <tr>
      <td colspan="5" class="campo">Grifetería</td>
      <td colspan="1">{!! \App\Support\DocumentoInventario::estado($inventario->propiedad->grifeteria_cocina) !!}</td>
      <td colspan="5" class="campo">Estufa</td>
      <td colspan="1">{!! \App\Support\DocumentoInventario::estado($inventario->propiedad->estufa_cocina) !!}</td>
    </tr>
    <tr>
      <td colspan="5" class="campo">Horno</td>
      <td colspan="1">{!! \App\Support\DocumentoInventario::estado($inventario->propiedad->horno_cocina) !!}</td>
      <td colspan="5" class="campo">Mesón</td>
      <td colspan="1">{!! \App\Support\DocumentoInventario::estado($inventario->propiedad->meson_cocina) !!}</td>
    </tr>
    <tr>
      <td colspan="5" class="campo">Muebles cocina</td>
      <td colspan="1">{!! \App\Support\DocumentoInventario::estado($inventario->propiedad->muebles_cocina) !!}</td>
      <td colspan="5" class="campo">Puertas muebles cocina</td>
      <td colspan="1">{!! \App\Support\DocumentoInventario::estado($inventario->propiedad->puertas_muebles_cocina) !!}</td>
    </tr>
    <tr>
      <td colspan="5" class="campo">Cerraduras muebles cocina</td>
      <td colspan="1">{!! \App\Support\DocumentoInventario::estado($inventario->propiedad->cerraduras_muebles_cocina) !!}</td>
      <td colspan="5" class="campo">Llaves muebles cocina</td>
      <td colspan="1">{!! \App\Support\DocumentoInventario::estado($inventario->propiedad->llaves_muebles_cocina) !!}</td>
    </tr>
    <tr>
      <td colspan="5" class="campo">Cajones muebles cocina</td>
      <td colspan="1">{!! \App\Support\DocumentoInventario::estado($inventario->propiedad->cajones_muebles_cocina) !!}</td>
      <td colspan="5" class="campo">Entrepaños muebles cocina</td>
      <td colspan="1">{!! \App\Support\DocumentoInventario::estado($inventario->propiedad->entrepanos_muebles_cocina) !!}</td>
    </tr>
    <tr>
      <td colspan="5" class="campo">Calentador</td>
      <td colspan="1">{!! \App\Support\DocumentoInventario::estado($inventario->propiedad->calentador_cocina) !!}</td>
      <td colspan="5" class="campo">Campana extractora</td>
      <td colspan="1">{!! \App\Support\DocumentoInventario::estado($inventario->propiedad->campana_extractora_cocina) !!}</td>
    </tr>
    <tr>
      <td colspan="5" class="campo">Otros</td>
      <td colspan="1">{!! \App\Support\DocumentoInventario::estado($inventario->propiedad->otros_cocina) !!}</td>
    </tr>
  </tbody>
</table>