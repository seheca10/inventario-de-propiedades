<!doctype html>
<html lang="es-CO">

<head>
    <!-- Required meta tags -->
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">

    <!-- Bootstrap CSS -->
    <link rel="stylesheet"
        href="https://cdn.jsdelivr.net/npm/bootstrap@4.6.2/dist/css/bootstrap.min.css"
        integrity="sha384-xOolHFLEh07PJGoPkLv1IbcEPTNtaed2xpHsD9ESMhqIYd0nLMwNLD69Npy4HI+N"
        crossorigin="anonymous">

    <title>
        Inventario del arrendatario: {{ $inventario->arrendatario }}
    </title>

    {{-- ESTILOS --}}
    <style>
        /*
          NOTA PARA DOMPDF:
          - Sin CSS variables ni gradientes ni flexbox (soporte inconsistente en dompdf).
          - page-break-inside: avoid en cada bloque con fondo de color, para que dompdf
            no "estire" el color hasta el final de la página cuando una fila se corta
            entre páginas (esto era lo que producía las barras negras).
          - Colores en hex directo, sacados del logo de Cartagena Norte:
            azul oscuro #2E2A72 · azul medio #3E3A8F · cian #1FAEE0 · gris texto #5B5B66
        */

        body {
            font-family: "Helvetica", "DejaVu Sans", Arial, sans-serif;
            color: #26262E;
            font-size: 13px;
        }

        .wrapper{ padding: 0 20px; }

        /* ===== HEADER ===== */
        .header-table{
            width: 100%;
            border-collapse: collapse;
            page-break-inside: avoid;
        }
        .header-table td{ vertical-align: middle; padding: 14px 0; border: none; }
        .header-logo img{ max-width: 190px; }
        .header-doc-title{ text-align: right; }
        .header-doc-title .eyebrow{
            display: block;
            font-size: 10px;
            letter-spacing: 2px;
            font-weight: 700;
            color: #1FAEE0;
            text-transform: uppercase;
            margin-bottom: 3px;
        }
        .header-doc-title .title{
            display: block;
            font-size: 18px;
            font-weight: 800;
            color: #2E2A72;
        }
        .header-bar{
            height: 4px;
            background-color: #2E2A72;
            border-bottom: 4px solid #1FAEE0;
            margin-bottom: 16px;
            page-break-inside: avoid;
        }

        /* ===== TABLA GENERAL (Bootstrap + refinamiento) ===== */
        .table-refinada { margin-bottom: 18px; }
        .table-refinada th,
        .table-refinada td {
            font-size: 12.5px;
            padding: 7px 10px;
            vertical-align: middle;
            border-color: #E1E4EC;
        }
        .table-refinada .label {
            background-color: #F4F6FA;
            font-size: 10px;
            font-weight: 700;
            letter-spacing: 0.5px;
            text-transform: uppercase;
            color: #2E2A72;
            white-space: nowrap;
        }
        .table-refinada .value { font-weight: 500; }
        .table-refinada tr{ page-break-inside: avoid; }

        /* ===== TÍTULO DE SECCIÓN (ambientes) ===== */
        .section-title{
            background-color: #2E2A72;
            color: #FFFFFF;
            font-size: 11.5px;
            font-weight: 700;
            letter-spacing: 1px;
            text-transform: uppercase;
            padding: 7px 12px;
            page-break-inside: avoid;
            page-break-after: avoid;
        }

        /* ===== TABLA DE ÍTEMS POR AMBIENTE ===== */
        .room-table th{
            background-color: #F4F6FA;
            color: #2E2A72;
            font-size: 10px;
            text-transform: uppercase;
            letter-spacing: 0.4px;
            border-color: #E1E4EC;
        }
        .room-table td{
            font-size: 12px;
            border-color: #E1E4EC;
        }
        .room-table tr{ page-break-inside: avoid; }

        .badge-estado{
            display: inline;
            padding: 2px 8px;
            border-radius: 8px;
            font-size: 10.5px;
            font-weight: 700;
        }
        .badge-bueno{ background-color: #E8F7FC; color: #1FAEE0; }
        .badge-alerta{ background-color: #FBE9EC; color: #D9455F; }

        /* ===== OBSERVACIONES ===== */
        .observaciones-box{
            border: 1px solid #E1E4EC;
            border-left: 4px solid #1FAEE0;
            background-color: #F4F6FA;
            padding: 10px 14px;
            font-size: 12px;
            color: #5B5B66;
            margin-bottom: 18px;
            page-break-inside: avoid;
        }

        /* ===== FIRMAS ===== */
        .firmas-heading{
            background-color: #2E2A72;
            color: #FFFFFF;
            text-align: center;
            font-size: 11.5px;
            font-weight: 700;
            letter-spacing: 1.5px;
            text-transform: uppercase;
            padding: 9px 0;
            page-break-inside: avoid;
            page-break-after: avoid;
        }
        .firmas-legal{
            border: 1px solid #E1E4EC;
            border-top: none;
            padding: 14px 18px;
            font-size: 10.5px;
            line-height: 1.6;
            color: #5B5B66;
            text-align: justify;
            page-break-inside: avoid;
        }
        .firmas-legal p{ margin: 0; }
        .firmas-table{
            width: 100%;
            border-collapse: collapse;
            page-break-inside: avoid;
        }
        .firmas-table td{
            width: 50%;
            border: 1px solid #E1E4EC;
            border-top: none;
            vertical-align: top;
            padding: 18px 20px;
            text-align: center;
        }
        .firma-label{
            font-size: 11px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            color: #2E2A72;
            margin: 0 0 8px 0;
        }
        .firma-box{
            border: 1px dashed #C7CCDA;
            min-height: 150px;
            width: 350px;
            max-width: 100%;
            margin: 0 auto;
            padding: 6px;
        }
        .firma-box img{
            max-width: 100%;
            max-height: 130px;
        }
        .firma-vacia {
            height: 150px;
            width: 350px;
            max-width: 100%;
            margin: 0 auto;
            border: 1px dashed #C7CCDA;
            border-bottom: 1px solid #26262E;
            padding-top: 118px;
            text-align: center;
        }
        .firma-vacia span{
            color: #D9455F;
            font-size: 11px;
            font-weight: 700;
        }

        footer.doc-footer {
            text-align: center;
            padding: 16px 0 8px 0;
            font-size: 10px;
            color: #9A9AA5;
            border-top: 1px solid #E1E4EC;
            margin-top: 20px;
        }
    
        /* ===== TABLAS DE AMBIENTES (partials: entrada, alcobas, baños, cocina, sala, balcón, habitaciones, observaciones) ===== */
        .tabla-ambiente{ width:100%; border-collapse:collapse; margin-bottom:18px; }
        .tabla-ambiente .titulo-seccion{
            background-color:#2E2A72; color:#FFFFFF; text-transform:uppercase;
            letter-spacing:1px; font-size:11.5px; font-weight:700; padding:8px 0;
            page-break-inside:avoid; page-break-after:avoid;
        }
        .tabla-ambiente .subtitulo{
            background-color:#F4F6FA; color:#2E2A72; font-weight:700; text-transform:uppercase;
            letter-spacing:0.5px; font-size:11px; padding:7px 10px;
        }
        .tabla-ambiente td{ border:1px solid #E1E4EC; padding:6px 10px; font-size:12px; vertical-align:middle; }
        .tabla-ambiente tbody tr{ page-break-inside:avoid; }
        .tabla-ambiente tbody tr:nth-child(even) td{ background-color:#FAFBFD; }
        .tabla-ambiente .campo{ color:#5B5B66; }
        .tabla-ambiente .valor{ font-weight:700; color:#2E2A72; }
        .tabla-ambiente .celda-observacion{ padding:12px 14px; }
        .tabla-ambiente .texto-observacion{ font-size:12px; color:#26262E; margin-bottom:8px; }
        .tabla-ambiente .img-evidencia{ border:1px solid #E1E4EC; border-radius:4px; }
</style>
</head>

<body>

    <div class="wrapper">

        <table class="header-table">
            <tr>
                <td class="header-logo">
                    <img src="https://cartagenanorte.com/wp-content/uploads/2021/07/LOGO-3D-PAGINA-CARTAGENA-NORTE.png" alt="Cartagena Norte Inmobiliaria">
                </td>
                <td class="header-doc-title">
                    <span class="eyebrow">Documento oficial</span>
                    <span class="title">Inventario de inmueble arrendado</span>
                </td>
            </tr>
        </table>
        <div class="header-bar"></div>

        {{-- INFORMACIÓN GENERAL --}}
        <table class="table table-bordered table-refinada">
            <tbody>

                <tr>
                    <td class="label" width="12%">Fecha</td>
                    <td class="value" width="26%">
                        {{ $inventario->created_at->format('Y-m-d') }}
                    </td>

                    <td class="label" width="14%">Condominio</td>
                    <td class="value" colspan="3">
                        @php
                            $condominio = App\Models\Condominio::where('id', $inventario->condominio)->first();
                        @endphp
                        {{ $condominio->nombre }}
                    </td>
                </tr>

                <tr>
                    <td class="label">Bloque</td>
                    <td class="value">
                        {{ $inventario->torre }}
                    </td>

                    <td class="label">Apartamento</td>
                    <td class="value">
                        {{ $inventario->numero_apartamento }}
                    </td>

                    <td class="label">Garaje</td>
                    <td class="value">
                        {{ $inventario->garaje }}
                    </td>
                </tr>

                <tr>
                    <td class="label">Depósito</td>
                    <td class="value">
                        {{ $inventario->deposito }}
                    </td>

                    <td class="label">Alcobas</td>
                    <td class="value">
                        {{ $inventario->alcobas }}
                    </td>

                    <td class="label">Baños</td>
                    <td class="value">
                        {{ $inventario->banos }}
                    </td>
                </tr>

                <tr>
                    <td class="label">Patio</td>
                    <td class="value">
                        {{ $inventario->patio }}
                    </td>

                    <td class="label">Jardín</td>
                    <td class="value">
                        {{ $inventario->jardin }}
                    </td>

                    <td class="label">Mts²</td>
                    <td class="value">
                        {{ $inventario->metros }}
                    </td>
                </tr>

                <tr>
                    <td class="label">Arrendatario</td>
                    <td class="value" colspan="2">
                        {{ $inventario->arrendatario }}
                    </td>

                    <td class="label">Arrendador</td>
                    <td class="value" colspan="3">
                        @if ($inventario->arrendador)
                            {{ $inventario->arrendador }}
                        @else
                            Cartagena Norte Inmobiliaria
                        @endif
                    </td>
                </tr>

            </tbody>
        </table>


        {{-- ENTRADA PRINCIPAL --}}
        @include('partials.view-pdf.entrada_principal')


        {{-- SALA COMEDOR HALL BALCON --}}
        @include('partials.view-pdf.sala_comedor_hall')


        {{-- ALCOBA PRINCIPAL --}}
        @include('partials.view-pdf.alcoba_principal')


        {{-- BAÑO ALCOBA PRINCIPAL --}}
        @include('partials.view-pdf.bano_principal')


        {{-- COCINA --}}
        @include('partials.view-pdf.cocina')


        {{-- OBSERVACIONES --}}
        @if (optional($inventario->propiedad)->observaciones?->count() > 0)

            @include('partials.view-pdf.observaciones_propiedad')

        @endif


        {{-- OTRAS HABITACIONES --}}
        @include('partials.view-pdf.habitaciones')

        {{-- BAÑOS ADICIONALES --}}
        @include('partials.view-pdf.banos_adicionales')


        {{-- FIRMAS --}}
        <table class="table table-bordered table-refinada" style="margin-bottom:0;">
            <thead>
                <tr>
                    <th colspan="12" class="firmas-heading" style="text-align:center;">
                        Firmas
                    </th>
                </tr>
            </thead>
        </table>

        <div class="firmas-legal">
            <p>
                Las partes expresamente declaran, que el inmueble objeto
                del contrato de arrendamiento ha sido entregado por el
                arrendador conforme al presente inventario, a la persona
                delegada por el arrendatario para recibirlo.

                <br><br>

                Los arrendatarios se comprometen a conservar y mantener
                el inmueble y su correspondiente dotación, en el mismo
                estado en el que lo reciben, salvo los deterioros
                naturales originados por el adecuado uso del mismo.

                El arreglo de los daños resultantes del inadecuado uso
                o del descuido durante el tiempo de la tenencia serán
                asumidos por el arrendatario.

                Si estos arreglos no se realizaran, queda el arrendador
                autorizado para hacerlos por su cuenta y para cobrar
                ejecutivamente las sumas correspondientes a los
                arrendatarios.

                Para este efecto convienen las partes en que tanto el
                contrato firmado como las facturas de reparación de
                daños o de reposición de faltantes, prestaran mérito
                ejecutivo.

                <br><br>

                Para constancia de nuestra conformidad firmamos el
                presente documento el día

                <b>
                    <u>
                        {{ $inventario->created_at->toDateString() }}
                    </u>
                </b>.
            </p>
        </div>

        <table class="firmas-table">
            <tr>

                {{-- FIRMA ARRENDATARIO --}}
                <td>
                    <p class="firma-label">Firma arrendatario</p>

                    @if (optional($inventario->firma)->firma_arrendatario)

                        <div class="firma-box">
                            <img
                                src="data:image/png;base64,{{ $inventario->firma->firma_arrendatario }}"
                                alt="Firma arrendatario">
                        </div>

                    @else

                        <div class="firma-vacia">
                            <span>Sin firma</span>
                        </div>

                    @endif
                </td>


                {{-- FIRMA ARRENDADOR --}}
                <td>
                    <p class="firma-label">Firma arrendador</p>

                    @if (optional($inventario->firma)->firma_arrendador)

                        <div class="firma-box">
                            <img
                                src="data:image/png;base64,{{ $inventario->firma->firma_arrendador }}"
                                alt="Firma arrendador">
                        </div>

                    @else

                        <div class="firma-vacia">
                            <span>Sin firma</span>
                        </div>

                    @endif
                </td>

            </tr>
        </table>

    </div>


    {{-- FOOTER --}}
    <footer class="doc-footer">
        <span>
            2026 &copy; Todos los derechos reservados
            <b>Cartagena Norte Inmobiliaria</b>
        </span>
    </footer>

</body>

</html>