<table class="table table-bordered tabla-ambiente">
    <thead>
        <tr><th colspan="12" class="text-center titulo-seccion">SALA, COMEDOR Y HALL</th></tr>
    </thead>
    <tbody>
        <tr>
            <td colspan="5" class="campo">Puerta</td>
            <td colspan="1">{!! \App\Support\DocumentoInventario::estado($inventario->propiedad->puerta_hall) !!}</td>
            <td colspan="5" class="campo">Ventana</td>
            <td colspan="1">{!! \App\Support\DocumentoInventario::estado($inventario->propiedad->ventana_hall) !!}</td>
        </tr>
        <tr>
            <td colspan="5" class="campo">Cortinas / Persianas</td>
            <td colspan="1">{!! \App\Support\DocumentoInventario::estado($inventario->propiedad->cortinas_hall) !!}</td>
            <td colspan="5" class="campo">Pisos</td>
            <td colspan="1">{!! \App\Support\DocumentoInventario::estado($inventario->propiedad->pisos_hall) !!}</td>
        </tr>
        <tr>
            <td colspan="5" class="campo">Paredes</td>
            <td colspan="1">{!! \App\Support\DocumentoInventario::estado($inventario->propiedad->paredes_hall) !!}</td>
            <td colspan="5" class="campo">Techos</td>
            <td colspan="1">{!! \App\Support\DocumentoInventario::estado($inventario->propiedad->techos_hall) !!}</td>
        </tr>
        <tr>
            <td colspan="5" class="campo">Tomas eléctricas</td>
            <td colspan="1">{!! \App\Support\DocumentoInventario::estado($inventario->propiedad->tomas_electricas_hall) !!}</td>
            <td colspan="5" class="campo">Interruptores</td>
            <td colspan="1">{!! \App\Support\DocumentoInventario::estado($inventario->propiedad->interruptores_hall) !!}</td>
        </tr>
        <tr>
            <td colspan="5" class="campo">Lámparas</td>
            <td colspan="1">{!! \App\Support\DocumentoInventario::estado($inventario->propiedad->lamparas_hall) !!}</td>
            <td colspan="5" class="campo">Bombillos</td>
            <td colspan="1">{!! \App\Support\DocumentoInventario::estado($inventario->propiedad->bombillos_hall) !!}</td>
        </tr>
        <tr>
            <td colspan="5" class="campo">Muebles</td>
            <td colspan="1">{!! \App\Support\DocumentoInventario::estado($inventario->propiedad->muebles_hall) !!}</td>
            <td colspan="5" class="campo">Ventiladores de techo</td>
            <td colspan="1">{!! \App\Support\DocumentoInventario::estado($inventario->propiedad->ventiladores_de_techo_hall) !!}</td>
        </tr>
        <tr>
            <td colspan="5" class="campo">Anjeos</td>
            <td colspan="1">{!! \App\Support\DocumentoInventario::estado($inventario->propiedad->anjeos_hall) !!}</td>
            <td colspan="5" class="campo">Aires acondicionados</td>
            <td colspan="1">{!! \App\Support\DocumentoInventario::estado($inventario->propiedad->aires_acondicionados_hall) !!}</td>
        </tr>
        <tr>
            <td colspan="5" class="campo">Detector de humo</td>
            <td colspan="1">{!! \App\Support\DocumentoInventario::estado($inventario->propiedad->detecto_de_humo_hall) !!}</td>
            <td colspan="5" class="campo">Otros</td>
            <td colspan="1">{!! \App\Support\DocumentoInventario::estado($inventario->propiedad->otros_hall) !!}</td>
        </tr>
        {{-- Balcón --}}
        <tr><td colspan="12" class="text-center subtitulo">BALCÓN</td></tr>
        <tr>
            <td colspan="5" class="campo">Iluminación balcón</td>
            <td colspan="1">{!! \App\Support\DocumentoInventario::estado($inventario->propiedad->iluminacion_balcon) !!}</td>
            <td colspan="5" class="campo">Vidrio balcón</td>
            <td colspan="1">{!! \App\Support\DocumentoInventario::estado($inventario->propiedad->vidrio_balcon) !!}</td>
        </tr>
        <tr>
            <td colspan="5" class="campo">Baranda balcón</td>
            <td colspan="1">{!! \App\Support\DocumentoInventario::estado($inventario->propiedad->baranda_balcon) !!}</td>
            <td colspan="5" class="campo">Piso balcón</td>
            <td colspan="1">{!! \App\Support\DocumentoInventario::estado($inventario->propiedad->piso_balcon) !!}</td>
        </tr>
        <tr>
            <td colspan="5" class="campo">Paredes balcón</td>
            <td colspan="1">{!! \App\Support\DocumentoInventario::estado($inventario->propiedad->paredes_balcon) !!}</td>
            <td colspan="5"></td>
            <td colspan="1"></td>
        </tr>
    </tbody>
</table>