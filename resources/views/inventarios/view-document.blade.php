<!doctype html>
<html lang="es-CO">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Inventario {{ \App\Support\DocumentoInventario::codigo($inventario) }} — {{ $inventario->arrendatario }}</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.4/css/all.min.css">
    <style>
        /* Documento: mismos estilos que el PDF */
        @include('inventarios.documento.estilos')

        /* ===== Marco de previsualización (solo pantalla) ===== */
        body { margin: 0; background-color: #E9ECF3; font-family: "Helvetica", "Arial", sans-serif; }

        .toolbar { position: sticky; top: 0; z-index: 10; background-color: #2E2A72; color: #FFFFFF; box-shadow: 0 2px 10px rgba(20, 18, 60, 0.25); }
        .toolbar-inner { max-width: 1000px; margin: 0 auto; padding: 10px 16px; display: flex; align-items: center; gap: 12px; flex-wrap: wrap; }
        .toolbar-info { flex: 1; min-width: 180px; }
        .toolbar-info .codigo { font-weight: bold; font-size: 15px; }
        .toolbar-info .sub { font-size: 12px; color: #C9C7EE; }
        .toolbar-actions { display: flex; gap: 8px; flex-wrap: wrap; }
        .btn { display: inline-flex; align-items: center; gap: 6px; padding: 8px 14px; border-radius: 8px; font-size: 13px; font-weight: bold; text-decoration: none; border: 1px solid transparent; cursor: pointer; }
        .btn-ghost { color: #FFFFFF; border-color: rgba(255, 255, 255, 0.35); background: transparent; }
        .btn-ghost:hover { background-color: rgba(255, 255, 255, 0.1); }
        .btn-primary { background-color: #1FAEE0; color: #0B2433; }
        .btn-primary:hover { background-color: #45C0EA; }
        .btn-light { background-color: #FFFFFF; color: #2E2A72; }
        .btn-light:hover { background-color: #F1F0FB; }

        .aviso-ok { max-width: 1000px; margin: 16px auto 0 auto; padding: 0 16px; box-sizing: border-box; }
        .aviso-ok div { background-color: #E6F6EC; color: #1E7B45; border: 1px solid #A9DDBC; border-radius: 10px; padding: 12px 16px; font-size: 14px; }
        .aviso-ok i { margin-right: 6px; }
        @media print { .aviso-ok { display: none; } }

        .pagina { max-width: 1000px; margin: 24px auto 40px auto; padding: 0 16px; box-sizing: border-box; }
        .hoja { background-color: #FFFFFF; border-radius: 6px; box-shadow: 0 6px 24px rgba(20, 18, 60, 0.12); padding: 40px 44px; overflow-x: auto; }
        /* Los tamaños del documento están pensados para A4; en pantalla se amplía (el PDF no cambia). */
        .hoja .doc { zoom: 1.25; }

        @media (max-width: 640px) {
            .hoja { padding: 20px 16px; }
            .hoja .doc { zoom: 1.1; }
            .btn span { display: none; } /* solo íconos en pantallas pequeñas */
            .doc-header .titulo { text-align: left; }
            .doc-header .logo img { width: 150px; }
        }

        @media print {
            body { background: #FFFFFF; }
            .toolbar { display: none; }
            .pagina { margin: 0; padding: 0; max-width: none; }
            .hoja { box-shadow: none; border-radius: 0; padding: 0; }
            .hoja .doc { zoom: 1; }
        }
    </style>
</head>
<body>
    <header class="toolbar">
        <div class="toolbar-inner">
            <div class="toolbar-info">
                <div class="codigo">{{ \App\Support\DocumentoInventario::codigo($inventario) }}</div>
                <div class="sub">{{ $inventario->arrendatario }} · Vista previa del documento</div>
            </div>
            <div class="toolbar-actions">
                <a href="{{ route('inventarios.index') }}" class="btn btn-ghost" title="Volver al listado">
                    <i class="fas fa-arrow-left"></i><span>Volver</span>
                </a>
                @can('update', $inventario)
                    <a href="{{ route('sign-document', $inventario) }}" class="btn btn-light" title="Firmar">
                        <i class="fas fa-signature"></i><span>{{ $inventario->firma ? 'Volver a firmar' : 'Firmar' }}</span>
                    </a>
                @endcan
                <a href="{{ route('download-document', $inventario) }}" class="btn btn-primary" title="Descargar PDF">
                    <i class="fas fa-file-pdf"></i><span>Descargar PDF</span>
                </a>
                <button type="button" class="btn btn-ghost" onclick="window.print()" title="Imprimir">
                    <i class="fas fa-print"></i><span>Imprimir</span>
                </button>
            </div>
        </div>
    </header>

    @if (session('success'))
        <div class="aviso-ok"><div><i class="fas fa-check-circle"></i>{{ session('success') }}</div></div>
    @endif

    <main class="pagina">
        <div class="hoja">
            @include('inventarios.documento.cuerpo', ['paraPdf' => false])
        </div>
    </main>
</body>
</html>
