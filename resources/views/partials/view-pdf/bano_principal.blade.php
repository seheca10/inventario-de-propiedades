<table class="table table-bordered tabla-ambiente">
    <thead>
        <tr><th colspan="12" class="text-center titulo-seccion">BAÑO ALCOBA PRINCIPAL</th></tr>
    </thead>
    <tbody>
        <tr>
            <td colspan="5" class="campo">Puerta</td>
            <td colspan="1">{!! \App\Support\DocumentoInventario::estado($inventario->propiedad->puerta_bano_principal) !!}</td>
            <td colspan="5" class="campo">Ventana</td>
            <td colspan="1">{!! \App\Support\DocumentoInventario::estado($inventario->propiedad->ventana_bano_principal) !!}</td>
        </tr>
        <tr>
            <td colspan="5" class="campo">Lavamanos</td>
            <td colspan="1">{!! \App\Support\DocumentoInventario::estado($inventario->propiedad->lavamanos_bano_principal) !!}</td>
            <td colspan="5" class="campo">Mesón</td>
            <td colspan="1">{!! \App\Support\DocumentoInventario::estado($inventario->propiedad->meson_bano_principal) !!}</td>
        </tr>
        <tr>
            <td colspan="5" class="campo">Mueble</td>
            <td colspan="1">{!! \App\Support\DocumentoInventario::estado($inventario->propiedad->mueble_bano_principal) !!}</td>
            <td colspan="5" class="campo">Sanitario</td>
            <td colspan="1">{!! \App\Support\DocumentoInventario::estado($inventario->propiedad->sanitario_bano_principal) !!}</td>
        </tr>
        <tr>
            <td colspan="5" class="campo">Toallero</td>
            <td colspan="1">{!! \App\Support\DocumentoInventario::estado($inventario->propiedad->toallero_bano_principal) !!}</td>
            <td colspan="5" class="campo">Jabonera</td>
            <td colspan="1">{!! \App\Support\DocumentoInventario::estado($inventario->propiedad->jabonera_bano_principal) !!}</td>
        </tr>
        <tr>
            <td colspan="5" class="campo">Cepillero</td>
            <td colspan="1">{!! \App\Support\DocumentoInventario::estado($inventario->propiedad->cepillero_bano_principal) !!}</td>
            <td colspan="5" class="campo">Espejos</td>
            <td colspan="1">{!! \App\Support\DocumentoInventario::estado($inventario->propiedad->espejos_bano_principal) !!}</td>
        </tr>
        <tr>
            <td colspan="5" class="campo">Paredes</td>
            <td colspan="1">{!! \App\Support\DocumentoInventario::estado($inventario->propiedad->paredes_bano_principal) !!}</td>
            <td colspan="5" class="campo">Techos</td>
            <td colspan="1">{!! \App\Support\DocumentoInventario::estado($inventario->propiedad->techos_bano_principal) !!}</td>
        </tr>
        <tr>
            <td colspan="5" class="campo">Lámparas</td>
            <td colspan="1">{!! \App\Support\DocumentoInventario::estado($inventario->propiedad->lamparas_bano_principal) !!}</td>
            <td colspan="5" class="campo">Interruptores</td>
            <td colspan="1">{!! \App\Support\DocumentoInventario::estado($inventario->propiedad->interruptores_bano_principal) !!}</td>
        </tr>
        <tr>
            <td colspan="5" class="campo">Bombillos</td>
            <td colspan="1">{!! \App\Support\DocumentoInventario::estado($inventario->propiedad->bombillos_bano_principal) !!}</td>
            <td colspan="5" class="campo">Soporte papel higiénico</td>
            <td colspan="1">{!! \App\Support\DocumentoInventario::estado($inventario->propiedad->soporte_papel_higienico_bano_principal) !!}</td>
        </tr>
        <tr>
            <td colspan="5" class="campo">Portavasos</td>
            <td colspan="1">{!! \App\Support\DocumentoInventario::estado($inventario->propiedad->portavasos_bano_principal) !!}</td>
            <td colspan="5" class="campo">Ducha</td>
            <td colspan="1">{!! \App\Support\DocumentoInventario::estado($inventario->propiedad->ducha_bano_principal) !!}</td>
        </tr>
        <tr>
            <td colspan="5" class="campo">Divisiones</td>
            <td colspan="1">{!! \App\Support\DocumentoInventario::estado($inventario->propiedad->divisiones_bano_principal) !!}</td>
            <td colspan="5" class="campo">Otros</td>
            <td colspan="1">{!! \App\Support\DocumentoInventario::estado($inventario->propiedad->otros_bano_principal) !!}</td>
        </tr>
    </tbody>
</table>