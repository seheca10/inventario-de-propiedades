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
</head>

<body>

    <div>

        <div class="py-4">
            <center>
                <img src="https://cartagenanorte.com/wp-content/uploads/2021/07/LOGO-3D-PAGINA-CARTAGENA-NORTE.png"
                    width="22%">
            </center>
        </div>

        <div class="container-title">
            <h4 class="text-center font-weight-bold">
                INVENTARIO DE INMUEBLE ARRENDADO
            </h4>
        </div>

        <div class="title-bar"></div>

    </div>

    <div class="container-fluid">

        {{-- INFORMACIÓN GENERAL --}}
        <table class="table table-bordered table-striped">
            <tbody>

                <tr>
                    <td class="font-weight-bold" colspan="2">FECHA</td>
                    <td colspan="2">
                        {{ $inventario->created_at->format('Y-m-d') }}
                    </td>

                    <td class="font-weight-bold" colspan="3">CONDOMINIO</td>
                    <td colspan="5">
                        @php
                            $condominio = App\Models\Condominio::where('id', $inventario->condominio)->first();
                        @endphp
                        {{ $condominio->nombre }}
                    </td>
                </tr>

                <tr>
                    <td class="font-weight-bold" colspan="2">BLOQUE</td>
                    <td colspan="1">
                        {{ $inventario->bloque }}
                    </td>

                    <td class="font-weight-bold" colspan="2">APARTAMENTO</td>
                    <td colspan="1">
                        {{ $inventario->apartamento }}
                    </td>

                    <td class="font-weight-bold" colspan="2">GARAJE</td>
                    <td colspan="1">
                        {{ $inventario->garaje }}
                    </td>

                    <td class="font-weight-bold" colspan="2">DEPÓSITO</td>
                    <td colspan="1">
                        {{ $inventario->deposito }}
                    </td>
                </tr>

                <tr>
                    <td class="font-weight-bold" colspan="3">
                        ARRENDATARIO
                    </td>

                    <td colspan="3">
                        {{ $inventario->arrendatario }}
                    </td>

                    <td class="font-weight-bold" colspan="3">
                        ARRENDADOR
                    </td>

                    <td colspan="3">
                        {{ $inventario->arrendador }}
                    </td>
                </tr>

                <tr>
                    <td class="font-weight-bold" colspan="2">ALCOBAS</td>
                    <td colspan="1">
                        {{ $inventario->alcobas }}
                    </td>

                    <td class="font-weight-bold" colspan="1">BAÑOS</td>
                    <td colspan="1">
                        {{ $inventario->banos }}
                    </td>

                    <td class="font-weight-bold" colspan="1">PATIO</td>
                    <td colspan="1">
                        {{ $inventario->patio }}
                    </td>

                    <td class="font-weight-bold" colspan="2">JARDIN</td>
                    <td colspan="1">
                        {{ $inventario->jardin }}
                    </td>

                    <td class="font-weight-bold" colspan="1">MTS</td>
                    <td colspan="1">
                        {{ $inventario->metros }}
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
        <table class="table table-bordered table-striped">

            <thead>
                <tr>
                    <th colspan="12" class="text-center titulo-firmas">
                        FIRMAS
                    </th>
                </tr>
            </thead>

            <tbody>

                {{-- TEXTO LEGAL --}}
                <tr>
                    <td colspan="12" class="texto-legal">

                        <p>
                            Las partes expresamente declaran, que el inmueble objeto
                            del contrato de arrendamiento ha sido entregado por el
                            arrendador conforme al presente inventario, a la persona
                            delegada por el arrendatario para recibirlo.

                            <br>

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

                            <br>

                            Para constancia de nuestra conformidad firmamos el
                            presente documento el día

                            <b>
                                <u>
                                    {{ $inventario->created_at->toDateString() }}
                                </u>
                            </b>.
                        </p>

                    </td>
                </tr>


                {{-- FIRMAS --}}
                <tr>

                    {{-- FIRMA ARRENDATARIO --}}
                    <td colspan="6">

                        <h6>
                            <b>Firma arrendatario:</b>
                        </h6>

                        @if (optional($inventario->firma)->firma_arrendatario)

                            <img
                                src="data:image/png;base64,{{ $inventario->firma->firma_arrendatario }}"
                                width="350px"
                                height="150px">

                        @else

                            <div class="firma-vacia">
                                <span>Sin firma</span>
                            </div>

                        @endif

                    </td>


                    {{-- FIRMA ARRENDADOR --}}
                    <td colspan="6">

                        <h6>
                            <b>Firma arrendador:</b>
                        </h6>

                        @if (optional($inventario->firma)->firma_arrendador)

                            <img
                                src="data:image/png;base64,{{ $inventario->firma->firma_arrendador }}"
                                width="350px"
                                height="150px">

                        @else

                            <div class="firma-vacia">
                                <span>Sin firma</span>
                            </div>

                        @endif

                    </td>

                </tr>

            </tbody>

        </table>

    </div>


    {{-- FOOTER --}}
    <footer class="text-center py-4">

        <span>
            2024 &copy; Todos los derechos reservados
            <b>Cartagena Norte Inmobiliaria</b>
        </span>

        <br>

        <small style="font-size: 13px;">
            Versión 1.0 | Desarrollado por
            <u>Sebastian Henao Cardona</u>
        </small>

    </footer>


    {{-- ESTILOS --}}
    <style>
        /*
          Paleta tomada del logo de Cartagena Norte:
          azul oscuro #2E2A72 · cian #1FAEE0 · gris texto #5B5B66 · gris fondo #F4F6FA
          Se usan colores en hex directo (sin variables CSS, sin gradientes, sin
          fuentes remotas de Google) por compatibilidad con dompdf.
        */

        body {
            font-family: "Helvetica", "DejaVu Sans", Arial, sans-serif;
            color: #26262E;
        }

        .container-title {
            background: #F4F6FA;
            display: block;
            margin: auto;
            padding: 10px 20px;
            border-radius: 50px;
            max-width: 480px;
        }

        .container-title h4 {
            margin: 0;
            color: #2E2A72;
            font-size: 16px;
            letter-spacing: 0.5px;
        }

        .title-bar {
            height: 3px;
            background-color: #2E2A72;
            border-bottom: 3px solid #1FAEE0;
            width: 60%;
            margin: 16px auto 22px auto;
        }

        table td {
            font-size: 13px;
            vertical-align: middle;
        }

        table td.font-weight-bold {
            font-size: 10.5px;
            letter-spacing: 0.4px;
            text-transform: uppercase;
            color: #2E2A72;
            background-color: #F4F6FA;
        }

        .titulo-firmas {
            background-color: #2E2A72 !important;
            color: #FFFFFF !important;
            letter-spacing: 1.5px;
            font-size: 12px;
            padding: 9px 0;
        }

        .texto-legal p {
            font-size: 10.5px;
            line-height: 1.6;
            color: #5B5B66;
            text-align: justify;
            margin: 0;
        }

        .firma-vacia {
            height: 150px;
            width: 350px;
            max-width: 100%;
            border: 1px dashed #C7CCDA;
            border-bottom: 1px solid #26262E;
            display: flex;
            align-items: flex-end;
            justify-content: center;
            padding-bottom: 10px;
        }

        .firma-vacia span {
            color: #D9455F;
            font-weight: 700;
            font-size: 11px;
        }

        footer {
            font-size: 11px;
            color: #9A9AA5;
            border-top: 1px solid #E1E4EC;
        }

        footer b {
            color: #5B5B66;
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

</body>

</html>