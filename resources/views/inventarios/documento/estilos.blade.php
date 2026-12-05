{{--
    Estilos del documento de inventario. Los usan por igual la previsualización y
    el PDF, para que lo que se ve en pantalla sea lo que se descarga.

    Compatibles con DomPDF: tablas para el layout, sin flex/grid, sin variables
    CSS ni gradientes, colores en hex. Paleta del logo de Cartagena Norte:
    índigo #2E2A72 · cian #1FAEE0 · texto #26262E · gris #5B5B66 · fondo #F4F6FA
--}}
.doc { font-family: "Helvetica", "Arial", sans-serif; color: #26262E; font-size: 11px; line-height: 1.4; }
.doc table { width: 100%; border-collapse: collapse; }
.doc p { margin: 0; }

/* ===== Encabezado ===== */
.doc-header td { vertical-align: middle; padding: 0 0 10px 0; }
.doc-header .logo img { width: 190px; }
.doc-header .titulo { text-align: right; }
.doc-eyebrow { font-size: 8.5px; letter-spacing: 2px; text-transform: uppercase; color: #1FAEE0; font-weight: bold; }
.doc-title { font-size: 17px; font-weight: bold; color: #2E2A72; margin-top: 2px; }
.doc-meta { font-size: 9.5px; color: #5B5B66; margin-top: 4px; }
.doc-meta b { color: #2E2A72; }
.doc-chip { display: inline-block; padding: 3px 10px; border-radius: 10px; font-size: 8.5px; font-weight: bold; letter-spacing: 0.8px; text-transform: uppercase; margin-top: 6px; }
.chip-firmado { background-color: #E6F6EC; color: #1E7B45; }
.chip-pendiente { background-color: #FFF4E0; color: #A25E00; }
.doc-bar { height: 3px; background-color: #2E2A72; border-bottom: 2px solid #1FAEE0; margin-bottom: 14px; }

/* ===== Títulos de bloque ===== */
.doc-heading { font-size: 10px; font-weight: bold; letter-spacing: 1.2px; text-transform: uppercase; color: #2E2A72; padding: 0 0 5px 0; border-bottom: 1.5px solid #1FAEE0; margin: 16px 0 8px 0; page-break-after: avoid; }

/* ===== Datos generales (pares etiqueta / valor) ===== */
.datos td { padding: 5px 8px; border: 1px solid #E4E7EF; vertical-align: top; }
.datos .k { width: 17%; background-color: #F4F6FA; color: #5B5B66; font-size: 8.5px; font-weight: bold; text-transform: uppercase; letter-spacing: 0.4px; }
.datos .v { width: 33%; color: #26262E; font-weight: bold; }
.datos tr { page-break-inside: avoid; }

/* ===== Resumen de la inspección ===== */
.resumen td { width: 25%; text-align: center; padding: 8px 4px; border: 1px solid #E4E7EF; }
.resumen .n { font-size: 18px; font-weight: bold; display: block; }
.resumen .l { font-size: 8.5px; text-transform: uppercase; letter-spacing: 0.6px; color: #5B5B66; }
.resumen .bueno .n { color: #1E7B45; }
.resumen .regular .n { color: #A25E00; }
.resumen .malo .n { color: #C0324B; }
.resumen .na .n { color: #7A7F8E; }
.resumen-nota { font-size: 9px; color: #5B5B66; margin-top: 5px; }

/* ===== Tablas de ambientes (partials/view-pdf) ===== */
.tabla-ambiente { width: 100%; border-collapse: collapse; margin-bottom: 12px; }
.tabla-ambiente .titulo-seccion { background-color: #2E2A72; color: #FFFFFF; text-transform: uppercase; letter-spacing: 1px; font-size: 9.5px; font-weight: bold; padding: 6px 10px; text-align: left; page-break-inside: avoid; page-break-after: avoid; }
.tabla-ambiente .subtitulo { background-color: #EEF0F7; color: #2E2A72; font-weight: bold; text-transform: uppercase; letter-spacing: 0.5px; font-size: 9px; padding: 5px 10px; text-align: left; }
.tabla-ambiente td { border: 1px solid #E4E7EF; padding: 4px 8px; font-size: 10px; vertical-align: middle; }
.tabla-ambiente tbody tr { page-break-inside: avoid; }
.tabla-ambiente .campo { color: #5B5B66; }
.tabla-ambiente .celda-observacion { padding: 8px 10px; }
.tabla-ambiente .texto-observacion { font-size: 10px; color: #26262E; margin-bottom: 6px; }
.tabla-ambiente .img-evidencia { border: 1px solid #E4E7EF; }

/* ===== Ocupación (residentes / placas) ===== */
.placa { letter-spacing: 1px; }

/* Estados (DocumentoInventario::estado) */
.valor { font-weight: bold; font-size: 9px; padding: 1px 6px; border-radius: 6px; white-space: nowrap; }
.estado-bueno { background-color: #E6F6EC; color: #1E7B45; }
.estado-regular { background-color: #FFF4E0; color: #A25E00; }
.estado-malo { background-color: #FCE8EC; color: #C0324B; }
.estado-na { background-color: #F0F1F5; color: #7A7F8E; }

/* ===== Firmas ===== */
.firmas { page-break-inside: avoid; }
.legal { background-color: #F7F8FB; border: 1px solid #E4E7EF; border-left: 3px solid #2E2A72; padding: 10px 12px; font-size: 9px; line-height: 1.55; color: #44444F; text-align: justify; }
.legal p + p { margin-top: 5px; }
.firmantes { margin-top: 14px; }
.firmantes td { width: 50%; vertical-align: bottom; text-align: center; padding: 0 18px; }
.firma-area { height: 95px; vertical-align: bottom; text-align: center; }
.firma-area img { max-height: 90px; max-width: 230px; }
.firma-pendiente { font-size: 9px; color: #A25E00; font-weight: bold; letter-spacing: 0.5px; text-transform: uppercase; padding-bottom: 6px; }
.firma-linea { border-top: 1px solid #26262E; margin-top: 2px; padding-top: 5px; }
.firma-nombre { font-size: 10.5px; font-weight: bold; color: #26262E; }
.firma-detalle { font-size: 9px; color: #5B5B66; }
.firma-rol { font-size: 8.5px; font-weight: bold; letter-spacing: 1px; text-transform: uppercase; color: #1FAEE0; margin-top: 3px; }
.firma-fecha { text-align: center; font-size: 9px; color: #5B5B66; margin-top: 12px; }

/* ===== Pie ===== */
.doc-pie { margin-top: 18px; padding-top: 8px; border-top: 1px solid #E4E7EF; font-size: 8.5px; color: #8A8F9C; }
.doc-pie td { vertical-align: top; }
.doc-pie .der { text-align: right; }
.doc-pie b { color: #5B5B66; }
