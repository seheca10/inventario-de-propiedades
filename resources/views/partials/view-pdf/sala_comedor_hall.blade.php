<table class="table table-bordered tabla-ambiente">
    <thead>
        <tr><th colspan="12" class="text-center titulo-seccion">SALA, COMEDOR Y HALL</th></tr>
    </thead>
    <tbody>
        <tr>
            <td colspan="5" class="campo">Puerta</td>
            <td colspan="1"><span class="valor">{{ $inventario->propiedad->puerta_hall }}</span></td>
            <td colspan="5" class="campo">Ventana</td>
            <td colspan="1"><span class="valor">{{ $inventario->propiedad->ventana_hall }}</span></td>
        </tr>
        <tr>
            <td colspan="5" class="campo">Cortinas / Persianas</td>
            <td colspan="1"><span class="valor">{{ $inventario->propiedad->cortinas_hall }}</span></td>
            <td colspan="5" class="campo">Pisos</td>
            <td colspan="1"><span class="valor">{{ $inventario->propiedad->pisos_hall }}</span></td>
        </tr>
        <tr>
            <td colspan="5" class="campo">Paredes</td>
            <td colspan="1"><span class="valor">{{ $inventario->propiedad->paredes_hall }}</span></td>
            <td colspan="5" class="campo">Techos</td>
            <td colspan="1"><span class="valor">{{ $inventario->propiedad->techos_hall }}</span></td>
        </tr>
        <tr>
            <td colspan="5" class="campo">Tomas eléctricas</td>
            <td colspan="1"><span class="valor">{{ $inventario->propiedad->tomas_electricas_hall }}</span></td>
            <td colspan="5" class="campo">Interruptores</td>
            <td colspan="1"><span class="valor">{{ $inventario->propiedad->interruptores_hall }}</span></td>
        </tr>
        <tr>
            <td colspan="5" class="campo">Lámparas</td>
            <td colspan="1"><span class="valor">{{ $inventario->propiedad->lamparas_hall }}</span></td>
            <td colspan="5" class="campo">Bombillos</td>
            <td colspan="1"><span class="valor">{{ $inventario->propiedad->bombillos_hall }}</span></td>
        </tr>
        <tr>
            <td colspan="5" class="campo">Muebles</td>
            <td colspan="1"><span class="valor">{{ $inventario->propiedad->muebles_hall }}</span></td>
            <td colspan="5" class="campo">Ventiladores de techo</td>
            <td colspan="1"><span class="valor">{{ $inventario->propiedad->ventiladores_de_techo_hall }}</span></td>
        </tr>
        <tr>
            <td colspan="5" class="campo">Anjeos</td>
            <td colspan="1"><span class="valor">{{ $inventario->propiedad->anjeos_hall }}</span></td>
            <td colspan="5" class="campo">Aires acondicionados</td>
            <td colspan="1"><span class="valor">{{ $inventario->propiedad->aires_acondicionados_hall }}</span></td>
        </tr>
        <tr>
            <td colspan="5" class="campo">Detector de humo</td>
            <td colspan="1"><span class="valor">{{ $inventario->propiedad->detecto_de_humo_hall }}</span></td>
            <td colspan="5" class="campo">Otros</td>
            <td colspan="1"><span class="valor">{{ $inventario->propiedad->otros_hall }}</span></td>
        </tr>
        {{-- Balcón --}}
        <tr><td colspan="12" class="text-center subtitulo">BALCÓN</td></tr>
        <tr>
            <td colspan="5" class="campo">Iluminación balcón</td>
            <td colspan="1"><span class="valor">{{ $inventario->propiedad->iluminacion_balcon }}</span></td>
            <td colspan="5" class="campo">Vidrio balcón</td>
            <td colspan="1"><span class="valor">{{ $inventario->propiedad->vidrio_balcon }}</span></td>
        </tr>
        <tr>
            <td colspan="5" class="campo">Baranda balcón</td>
            <td colspan="1"><span class="valor">{{ $inventario->propiedad->baranda_balcon }}</span></td>
            <td colspan="5" class="campo">Piso balcón</td>
            <td colspan="1"><span class="valor">{{ $inventario->propiedad->piso_balcon }}</span></td>
        </tr>
        <tr>
            <td colspan="5" class="campo">Paredes balcón</td>
            <td colspan="1"><span class="valor">{{ $inventario->propiedad->paredes_balcon }}</span></td>
            <td colspan="5"></td>
            <td colspan="1"></td>
        </tr>
    </tbody>
</table>