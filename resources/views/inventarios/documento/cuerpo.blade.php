{{--
    Documento de inventario. Plantilla única para la previsualización
    (inventarios/view-document) y el PDF (inventarios/download-file).
    Variables: $inventario (con relaciones precargadas), $paraPdf (bool).
--}}
@php
    use App\Support\DocumentoInventario as Doc;

    $firma = $inventario->firma;
    $firmado = $firma && ($firma->firma_arrendatario || $firma->firma_arrendador);
    $resumen = Doc::resumen($inventario);
    $logo = Doc::logo($paraPdf);
    $agencia = config('pqrs.agency_name', 'Cartagena Norte Inmobiliaria');
    $siNo = fn ($valor) => filled($valor) ? $valor : '—';
@endphp

<div class="doc">

    {{-- ===== Encabezado ===== --}}
    <table class="doc-header">
        <tr>
            <td class="logo">
                @if ($logo)
                    <img src="{{ $logo }}" alt="{{ $agencia }}">
                @else
                    <b>{{ $agencia }}</b>
                @endif
            </td>
            <td class="titulo">
                <div class="doc-eyebrow">Documento oficial</div>
                <div class="doc-title">Inventario de {{ mb_strtolower($inventario->inventory_type_label) }} del inmueble</div>
                <div class="doc-meta">
                    Código <b>{{ Doc::codigo($inventario) }}</b> &nbsp;·&nbsp;
                    Fecha <b>{{ Doc::fecha($inventario->fecha) }}</b> &nbsp;·&nbsp;
                    Contrato <b>{{ $siNo($inventario->numero_contrato) }}</b>
                </div>
                <span class="doc-chip {{ $firmado ? 'chip-firmado' : 'chip-pendiente' }}">
                    {{ $firmado ? 'Firmado' : 'Pendiente de firma' }}
                </span>
            </td>
        </tr>
    </table>
    <div class="doc-bar"></div>

    {{-- ===== Contrato y partes ===== --}}
    <div class="doc-heading">Contrato y partes</div>
    <table class="datos">
        <tr>
            <td class="k">Arrendatario</td><td class="v">{{ $siNo($inventario->arrendatario) }}</td>
            <td class="k">Identificación</td><td class="v">{{ $siNo($inventario->numero_identificacion_arrendatario) }}</td>
        </tr>
        <tr>
            <td class="k">Correo</td><td class="v">{{ $siNo($inventario->corre_electronico_arrendatario) }}</td>
            <td class="k">Arrendador</td><td class="v">{{ $agencia }}</td>
        </tr>
        <tr>
            <td class="k">Tipo de contrato</td><td class="v">{{ $siNo($inventario->tipo_de_contrato) }}</td>
            <td class="k">FMI</td><td class="v">{{ $siNo($inventario->fmi) }}</td>
        </tr>
        <tr>
            <td class="k">Asesor</td><td class="v">{{ $siNo($inventario->nombre_asesor) }}</td>
            <td class="k">N° de contrato</td><td class="v">{{ $siNo($inventario->numero_contrato) }}</td>
        </tr>
    </table>

    {{-- ===== Inmueble ===== --}}
    <div class="doc-heading">Inmueble</div>
    <table class="datos">
        <tr>
            <td class="k">Tipo</td><td class="v">{{ $siNo($inventario->tipo_de_propiedad) }}</td>
            <td class="k">Condominio</td><td class="v">{{ $siNo($inventario->nombre_condominio) }}</td>
        </tr>
        <tr>
            <td class="k">Dirección</td><td class="v">{{ $siNo($inventario->direccion) }}</td>
            <td class="k">Unidad</td><td class="v">{{ $siNo($inventario->unit_label) }}</td>
        </tr>
        <tr>
            <td class="k">Inmueble</td><td class="v">{{ $siNo($inventario->inmueble) }}</td>
            <td class="k">N° de inmueble</td><td class="v">{{ $siNo($inventario->numero_inmueble) }}</td>
        </tr>
        <tr>
            <td class="k">Área</td><td class="v">{{ $siNo($inventario->metros) }} m²</td>
            <td class="k">Alcobas / Baños</td><td class="v">{{ $siNo($inventario->alcobas) }} / {{ $siNo($inventario->banos) }}</td>
        </tr>
        <tr>
            <td class="k">Garaje / Depósito</td><td class="v">{{ $siNo($inventario->garaje) }} / {{ $siNo($inventario->deposito) }}</td>
            <td class="k">Patio / Jardín</td><td class="v">{{ $siNo($inventario->patio) }} / {{ $siNo($inventario->jardin) }}</td>
        </tr>
        <tr>
            <td class="k">Sala de TV</td><td class="v">{{ $siNo($inventario->sala_de_tv) }}</td>
            <td class="k">Alcoba / Baño servicio</td><td class="v">{{ $siNo($inventario->alcoba_de_servicio) }} / {{ $siNo($inventario->bano_de_servicio) }}</td>
        </tr>
    </table>

    {{-- ===== Dotación, llaves y medidores ===== --}}
    <div class="doc-heading">Dotación, llaves y medidores</div>
    <table class="datos">
        <tr>
            <td class="k">Aires acondicionados</td><td class="v">{{ $siNo($inventario->aires_acondicinados) }} ({{ $siNo($inventario->controles_aires_acondicinados) }} controles)</td>
            <td class="k">Ventiladores</td><td class="v">{{ $siNo($inventario->ventiladores) }}</td>
        </tr>
        <tr>
            <td class="k">Calentador agua / gas</td><td class="v">{{ $siNo($inventario->calentador_de_agua) }} / {{ $siNo($inventario->calentador_de_gas) }}</td>
            <td class="k">Llaves</td><td class="v">{{ $siNo($inventario->numero_de_llaves) }} generales · {{ $siNo($inventario->numero_de_llaves_habitaciones) }} habitaciones · {{ $siNo($inventario->numero_de_llaves_depositos) }} depósito</td>
        </tr>
        <tr>
            <td class="k">Medidor de energía</td><td class="v">{{ $siNo($inventario->lectura_medidor_luz) }}</td>
            <td class="k">Medidor de agua / gas</td><td class="v">{{ $siNo($inventario->lectura_medidor_agua) }} / {{ $siNo($inventario->lectura_medidor_gas) }}</td>
        </tr>
    </table>

    {{-- ===== Resumen de la inspección ===== --}}
    @if ($resumen['total'] > 0)
        <div class="doc-heading">Resumen de la inspección</div>
        <table class="resumen">
            <tr>
                <td class="bueno"><span class="n">{{ $resumen['Bueno'] }}</span><span class="l">Bueno</span></td>
                <td class="regular"><span class="n">{{ $resumen['Regular'] }}</span><span class="l">Regular</span></td>
                <td class="malo"><span class="n">{{ $resumen['Malo'] }}</span><span class="l">Malo</span></td>
                <td class="na"><span class="n">{{ $resumen['N/A'] }}</span><span class="l">No aplica</span></td>
            </tr>
        </table>
        @php
            $areas = ($inventario->propiedad ? 5 + $inventario->propiedad->habitaciones->count() + $inventario->propiedad->banosAdicionales->count() : 0)
                + $inventario->seccionesExtra->count();
        @endphp
        <p class="resumen-nota">{{ $resumen['total'] }} elementos inspeccionados en {{ $areas }} áreas.</p>
    @endif

    {{-- ===== Detalle por área y observaciones ===== --}}
    <div class="doc-heading">Detalle por área</div>
    @include('partials.view-pdf.ambientes')

    {{-- ===== Residentes y vehículos (los inventarios anteriores a esta sección no tienen) ===== --}}
    @if ($inventario->residentes->isNotEmpty())
        <div class="ocupacion">
            <div class="doc-heading">Residentes y vehículos</div>
            <table class="tabla-ambiente">
                <thead>
                    <tr><th class="titulo-seccion" colspan="3">Residentes ({{ $inventario->residentes->count() }})</th></tr>
                    <tr>
                        <th class="subtitulo" style="width: 6%">#</th>
                        <th class="subtitulo">Nombre</th>
                        <th class="subtitulo" style="width: 34%">Documento</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($inventario->residentes as $i => $residente)
                        <tr>
                            <td class="campo">{{ $i + 1 }}</td>
                            <td><b>{{ $residente->nombre }}</b></td>
                            <td>{{ $residente->tipo_documento }} {{ $residente->numero_documento }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>

            <table class="tabla-ambiente">
                <thead>
                    <tr><th class="titulo-seccion" colspan="3">Vehículos ({{ $inventario->vehiculos->count() }})</th></tr>
                    @if ($inventario->vehiculos->isNotEmpty())
                        <tr>
                            <th class="subtitulo" style="width: 6%">#</th>
                            <th class="subtitulo">Tipo</th>
                            <th class="subtitulo" style="width: 34%">Placa</th>
                        </tr>
                    @endif
                </thead>
                <tbody>
                    @forelse ($inventario->vehiculos as $i => $vehiculo)
                        <tr>
                            <td class="campo">{{ $i + 1 }}</td>
                            <td>{{ $vehiculo->tipo }}</td>
                            <td><b class="placa">{{ $vehiculo->placa }}</b></td>
                        </tr>
                    @empty
                        <tr><td colspan="3" class="campo">Los residentes no registran vehículos.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    @endif

    {{-- ===== Incidencias reportadas (sprint 7; las descartadas no se incluyen) ===== --}}
    @php $reportadas = $inventario->incidents->where('status', '!=', 'dismissed'); @endphp
    @if ($reportadas->isNotEmpty())
        <div class="incidencias">
            <div class="doc-heading">Incidencias reportadas</div>
            <table class="tabla-ambiente">
                <thead>
                    <tr>
                        <th class="subtitulo" style="width: 26%">Ítem</th>
                        <th class="subtitulo">Descripción</th>
                        <th class="subtitulo" style="width: 16%">Costo a cargo de</th>
                        <th class="subtitulo" style="width: 18%">Radicado</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($reportadas as $incidencia)
                        <tr>
                            <td class="campo">{{ $incidencia->location_label }}</td>
                            <td>{{ $incidencia->description ?: 'Sin descripción' }}</td>
                            <td>{{ \App\Models\PqrsTicket::COST_BEARERS[$incidencia->cost_bearer] ?? $incidencia->cost_bearer }}</td>
                            <td><b>{{ $incidencia->ticket?->ticket_number ?? 'Pendiente' }}</b></td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif

    {{-- ===== Firmas ===== --}}
    <div class="firmas">
        <div class="doc-heading">Constancia y firmas</div>
        <div class="legal">
            <p>Las partes declaran expresamente que el inmueble objeto del contrato de arrendamiento ha sido entregado por el arrendador conforme al presente inventario, a la persona delegada por el arrendatario para recibirlo.</p>
            <p>Los arrendatarios se comprometen a conservar y mantener el inmueble y su correspondiente dotación en el mismo estado en el que lo reciben, salvo los deterioros naturales originados por su adecuado uso. El arreglo de los daños resultantes del uso inadecuado o del descuido durante la tenencia será asumido por el arrendatario. Si estos arreglos no se realizan, el arrendador queda autorizado para hacerlos por su cuenta y cobrar ejecutivamente las sumas correspondientes a los arrendatarios. Para este efecto, las partes convienen en que tanto el contrato firmado como las facturas de reparación de daños o de reposición de faltantes prestarán mérito ejecutivo.</p>
            <p>Para constancia de nuestra conformidad, firmamos el presente documento.</p>
        </div>

        <table class="firmantes">
            <tr>
                @foreach ([
                    ['firma' => $firma?->firma_arrendatario, 'nombre' => $siNo($inventario->arrendatario), 'detalle' => 'C.C. ' . $siNo($inventario->numero_identificacion_arrendatario), 'rol' => 'Arrendatario'],
                    ['firma' => $firma?->firma_arrendador, 'nombre' => $agencia, 'detalle' => 'Por: ' . $siNo($inventario->nombre_asesor), 'rol' => 'Arrendador'],
                ] as $firmante)
                    <td>
                        <table>
                            <tr>
                                <td class="firma-area">
                                    @if ($imagen = Doc::firma($firmante['firma']))
                                        <img src="{{ $imagen }}" alt="Firma {{ strtolower($firmante['rol']) }}">
                                    @else
                                        <div class="firma-pendiente">Pendiente de firma</div>
                                    @endif
                                </td>
                            </tr>
                        </table>
                        <div class="firma-linea">
                            <div class="firma-nombre">{{ $firmante['nombre'] }}</div>
                            <div class="firma-detalle">{{ $firmante['detalle'] }}</div>
                            <div class="firma-rol">{{ $firmante['rol'] }}</div>
                        </div>
                    </td>
                @endforeach
            </tr>
        </table>

        @if ($firmado && $firma->updated_at)
            <div class="firma-fecha">Firmado electrónicamente el {{ $firma->updated_at->format('d/m/Y') }} a las {{ $firma->updated_at->format('h:i A') }}</div>
        @endif
    </div>

    {{-- ===== Pie ===== --}}
    <table class="doc-pie">
        <tr>
            <td>&copy; {{ now()->year }} <b>{{ $agencia }}</b>. Todos los derechos reservados.</td>
            <td class="der">Inventarios v{{ Doc::version() }} &nbsp;·&nbsp; Desarrollado por <b>Sebastian Henao Cardona</b></td>
        </tr>
    </table>
</div>
