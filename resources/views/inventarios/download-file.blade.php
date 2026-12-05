<!doctype html>
<html lang="es-CO">
<head>
    <meta charset="utf-8">
    <title>Inventario {{ \App\Support\DocumentoInventario::codigo($inventario) }} — {{ $inventario->arrendatario }}</title>
    <style>
        /* Márgenes de página; el número de página lo agrega FirmaInventarioController. */
        @page { margin: 14mm 13mm 16mm 13mm; }
        body { margin: 0; }
        @include('inventarios.documento.estilos')
    </style>
</head>
<body>
    @include('inventarios.documento.cuerpo', ['paraPdf' => true])
</body>
</html>
