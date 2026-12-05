<table class="table table-bordered tabla-ambiente">
    <thead>
        <tr><th colspan="12" class="text-center titulo-seccion">ALCOBA PRINCIPAL</th></tr>
    </thead>
    <tbody>
        <tr>
            <td colspan="5" class="campo">Puerta</td>
            <td colspan="1">{!! \App\Support\DocumentoInventario::estado($inventario->propiedad->puerta_alcoba_principal) !!}</td>
            <td colspan="5" class="campo">Cerradura</td>
            <td colspan="1">{!! \App\Support\DocumentoInventario::estado($inventario->propiedad->cerradura_alcoba_principal) !!}</td>
        </tr>
        <tr>
            <td colspan="5" class="campo">Llaves</td>
            <td colspan="1">{!! \App\Support\DocumentoInventario::estado($inventario->propiedad->llaves_alcoba_principal) !!}</td>
            <td colspan="5" class="campo">Ventana</td>
            <td colspan="1">{!! \App\Support\DocumentoInventario::estado($inventario->propiedad->ventana_alcoba_principal) !!}</td>
        </tr>
        <tr>
            <td colspan="5" class="campo">Cortinas</td>
            <td colspan="1">{!! \App\Support\DocumentoInventario::estado($inventario->propiedad->cortinas_alcoba_principal) !!}</td>
            <td colspan="5" class="campo">Pisos</td>
            <td colspan="1">{!! \App\Support\DocumentoInventario::estado($inventario->propiedad->pisos_alcoba_principal) !!}</td>
        </tr>
        <tr>
            <td colspan="5" class="campo">Paredes</td>
            <td colspan="1">{!! \App\Support\DocumentoInventario::estado($inventario->propiedad->paredes_alcoba_principal) !!}</td>
            <td colspan="5" class="campo">Techos</td>
            <td colspan="1">{!! \App\Support\DocumentoInventario::estado($inventario->propiedad->techos_alcoba_principal) !!}</td>
        </tr>
        <tr>
            <td colspan="5" class="campo">Tomas eléctricas</td>
            <td colspan="1">{!! \App\Support\DocumentoInventario::estado($inventario->propiedad->tomas_electricas_alcoba_principal) !!}</td>
            <td colspan="5" class="campo">Interruptores</td>
            <td colspan="1">{!! \App\Support\DocumentoInventario::estado($inventario->propiedad->interruptores_alcoba_principal) !!}</td>
        </tr>
        <tr>
            <td colspan="5" class="campo">Lámparas</td>
            <td colspan="1">{!! \App\Support\DocumentoInventario::estado($inventario->propiedad->lamparas_alcoba_principal) !!}</td>
            <td colspan="5" class="campo">Bombillos</td>
            <td colspan="1">{!! \App\Support\DocumentoInventario::estado($inventario->propiedad->bombillos_alcoba_principal) !!}</td>
        </tr>
        <tr>
            <td colspan="5" class="campo">Closet</td>
            <td colspan="1">{!! \App\Support\DocumentoInventario::estado($inventario->propiedad->closet_alcoba_principal) !!}</td>
            <td colspan="5" class="campo">Puertas closet</td>
            <td colspan="1">{!! \App\Support\DocumentoInventario::estado($inventario->propiedad->puertas_alcoba_principal) !!}</td>
        </tr>
        <tr>
            <td colspan="5" class="campo">Ventiladores de techo</td>
            <td colspan="1">{!! \App\Support\DocumentoInventario::estado($inventario->propiedad->ventiladores_alcoba_principal) !!}</td>
            <td colspan="5"></td>
            <td colspan="1"></td>
        </tr>
    </tbody>
</table>