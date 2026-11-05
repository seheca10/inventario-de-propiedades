@extends('adminlte::page')

@php
    use App\Support\DocumentoInventario as Doc;

    $agencia = config('pqrs.agency_name', 'Cartagena Norte Inmobiliaria');
    $firmaActual = $inventario->firma;
    $firmantes = [
        'arrendatario' => [
            'rol' => 'Arrendatario',
            'icono' => 'fa-user',
            'nombre' => $inventario->arrendatario ?: 'Arrendatario',
            'detalle' => 'C.C. ' . ($inventario->numero_identificacion_arrendatario ?: '—'),
        ],
        'arrendador' => [
            'rol' => 'Arrendador',
            'icono' => 'fa-building',
            'nombre' => $agencia,
            'detalle' => 'Por: ' . ($inventario->nombre_asesor ?: '—'),
        ],
    ];
@endphp

@section('title', 'Firmar ' . Doc::codigo($inventario))

@section('content_header')
    <div class="fx-head">
        <div>
            <div class="fx-eyebrow">Constancia y firmas</div>
            <h1 class="fx-title">Firmar inventario <span>{{ Doc::codigo($inventario) }}</span></h1>
        </div>
        <a href="{{ route('view-document', $inventario) }}" class="btn btn-outline-primary btn-sm" target="_blank" rel="noopener">
            <i class="fas fa-file-alt mr-1"></i> Revisar documento
        </a>
    </div>
@stop

@section('content')
<form action="{{ route('signed-documents.store') }}" method="POST" enctype="multipart/form-data" id="firmaForm" novalidate>
    @csrf
    <input type="hidden" name="inventario_id" value="{{ $inventario->id }}">

    {{-- Resumen del documento que se firma --}}
    <div class="fx-resumen">
        <div><span>Arrendatario</span><b>{{ $inventario->arrendatario ?: '—' }}</b></div>
        <div><span>Inmueble</span><b>{{ $inventario->direccion ?: '—' }}{{ $inventario->numero_apartamento ? ' · Apto ' . $inventario->numero_apartamento : '' }}</b></div>
        <div><span>Contrato</span><b>{{ $inventario->numero_contrato ?: '—' }}</b></div>
        <div><span>Fecha</span><b>{{ Doc::fecha($inventario->fecha) }}</b></div>
    </div>

    @if ($firmaActual)
        <div class="fx-aviso">
            <i class="fas fa-exclamation-triangle"></i>
            <div>
                Este inventario ya fue firmado el <b>{{ $firmaActual->updated_at?->format('d/m/Y h:i A') }}</b>.
                Al guardar, las firmas nuevas <b>reemplazan</b> a las anteriores en el documento.
            </div>
        </div>
    @endif

    @if ($errors->any())
        <div class="fx-error-box">
            <i class="fas fa-times-circle"></i>
            <ul>
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <div class="row">
        @foreach ($firmantes as $parte => $f)
            @php $tipo = old("tipo_firma_{$parte}", 'digital'); @endphp
            <div class="col-lg-6 mb-4">
                <section class="fx-card" data-parte="{{ $parte }}">
                    <header class="fx-card-head">
                        <div class="fx-avatar"><i class="fas {{ $f['icono'] }}"></i></div>
                        <div class="fx-quien">
                            <div class="fx-rol">{{ $f['rol'] }}</div>
                            <div class="fx-nombre">{{ $f['nombre'] }}</div>
                            <div class="fx-detalle">{{ $f['detalle'] }}</div>
                        </div>
                        <span class="fx-estado" data-estado>Pendiente</span>
                    </header>

                    <div class="fx-tabs" role="tablist">
                        <label class="fx-tab {{ $tipo === 'digital' ? 'active' : '' }}">
                            <input type="radio" name="tipo_firma_{{ $parte }}" value="digital" {{ $tipo === 'digital' ? 'checked' : '' }}>
                            <i class="fas fa-pen-nib"></i> Dibujar
                        </label>
                        <label class="fx-tab {{ $tipo === 'imagen' ? 'active' : '' }}">
                            <input type="radio" name="tipo_firma_{{ $parte }}" value="imagen" {{ $tipo === 'imagen' ? 'checked' : '' }}>
                            <i class="fas fa-image"></i> Subir imagen
                        </label>
                    </div>

                    {{-- Dibujar --}}
                    <div class="fx-panel" data-panel="digital" @if ($tipo !== 'digital') hidden @endif>
                        <div class="fx-lienzo">
                            <canvas aria-label="Área de firma de {{ strtolower($f['rol']) }}"></canvas>
                            <div class="fx-guia">
                                <span class="fx-x">✕</span>
                                <span class="fx-placeholder">Firme aquí con el dedo, lápiz o mouse</span>
                            </div>
                        </div>
                        <input type="hidden" name="firma_{{ $parte }}" value="">
                        <div class="fx-acciones">
                            <button type="button" class="btn btn-light btn-sm" data-accion="deshacer"><i class="fas fa-undo"></i> Deshacer</button>
                            <button type="button" class="btn btn-light btn-sm" data-accion="limpiar"><i class="fas fa-eraser"></i> Borrar</button>
                        </div>
                    </div>

                    {{-- Subir imagen --}}
                    <div class="fx-panel" data-panel="imagen" @if ($tipo !== 'imagen') hidden @endif>
                        <label class="fx-drop">
                            <input type="file" name="imagen_firma_{{ $parte }}" accept="image/png,image/jpeg">
                            <img alt="" hidden>
                            <span class="fx-drop-texto"><i class="fas fa-cloud-upload-alt"></i> Toca para elegir una foto de la firma<br><small>PNG o JPG · máximo 2 MB · fondo claro</small></span>
                        </label>
                    </div>

                    <div class="fx-pie">{{ $f['nombre'] }} · {{ $f['rol'] }}</div>
                </section>
            </div>
        @endforeach
    </div>

    {{-- Aceptación y envío --}}
    <div class="fx-final">
        <label class="fx-acepto">
            <input type="checkbox" name="acepta_terminos" value="1" {{ old('acepta_terminos') ? 'checked' : '' }}>
            <span>
                Las partes revisaron el inventario <b>{{ Doc::codigo($inventario) }}</b> y declaran su conformidad con el estado
                del inmueble y su dotación, en los términos de la constancia del documento.
            </span>
        </label>
        <div class="fx-enviar">
            <a href="{{ route('inventarios.index') }}" class="btn btn-link text-muted">Cancelar</a>
            <button type="submit" class="btn fx-btn" id="submitBtn" disabled>
                <i class="fas fa-file-signature mr-1"></i> Firmar y generar documento
            </button>
        </div>
        <div class="fx-falta" id="faltantes"></div>
    </div>
</form>

<div class="fx-version">Inventarios v{{ Doc::version() }} · Desarrollado por <b>Sebastian Henao Cardona</b></div>
@stop

@section('css')
<style>
    .fx-head { display: flex; align-items: flex-end; justify-content: space-between; gap: 12px; flex-wrap: wrap; }
    .fx-eyebrow { font-size: 11px; font-weight: 700; letter-spacing: .12em; text-transform: uppercase; color: #1FAEE0; }
    .fx-title { margin: 0; font-size: 1.6rem; font-weight: 700; color: #2E2A72; }
    .fx-title span { font-weight: 400; color: #8A8DA0; font-size: 1.1rem; }
    /* AdminLTE corre en modo oscuro: el encabezado va sobre fondo oscuro. */
    .dark-mode .fx-title { color: #F3F4F6; }
    .dark-mode .fx-title span, .dark-mode .fx-version { color: #A7AEBB; }

    .fx-resumen { display: grid; grid-template-columns: repeat(auto-fit, minmax(180px, 1fr)); gap: 1px; background: #E3E6EF; border: 1px solid #E3E6EF; border-radius: 12px; overflow: hidden; margin-bottom: 16px; }
    .fx-resumen > div { background: #fff; padding: 12px 16px; }
    .fx-resumen span { display: block; font-size: 11px; text-transform: uppercase; letter-spacing: .08em; color: #8A8DA0; }
    .fx-resumen b { color: #26262E; font-size: .95rem; word-break: break-word; }

    .fx-aviso, .fx-error-box { display: flex; gap: 12px; align-items: flex-start; border-radius: 10px; padding: 12px 16px; margin-bottom: 16px; font-size: .92rem; }
    .fx-aviso { background: #FFF4E0; color: #7A4700; border: 1px solid #F5D9A8; }
    .fx-error-box { background: #FCE8EC; color: #8E1F33; border: 1px solid #F2C0CB; }
    .fx-error-box ul { margin: 0; padding-left: 18px; }
    .fx-aviso i, .fx-error-box i { margin-top: 3px; }

    .fx-card { background: #fff; border-radius: 14px; box-shadow: 0 4px 18px rgba(20, 18, 60, .08); overflow: hidden; height: 100%; display: flex; flex-direction: column; border: 2px solid transparent; transition: border-color .2s; }
    .fx-card.lista { border-color: #9ED9B4; }
    .fx-card-head { display: flex; align-items: center; gap: 12px; padding: 16px 18px; border-bottom: 1px solid #EEF0F5; }
    .fx-avatar { width: 42px; height: 42px; border-radius: 50%; background: #ECEBF8; color: #2E2A72; display: flex; align-items: center; justify-content: center; flex-shrink: 0; }
    .fx-quien { flex: 1; min-width: 0; }
    .fx-rol { font-size: 11px; font-weight: 700; letter-spacing: .1em; text-transform: uppercase; color: #1FAEE0; }
    .fx-nombre { font-weight: 700; color: #26262E; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
    .fx-detalle { font-size: .82rem; color: #5B5B66; }
    .fx-estado { font-size: 11px; font-weight: 700; padding: 4px 10px; border-radius: 999px; background: #FFF4E0; color: #A25E00; white-space: nowrap; }
    .fx-card.lista .fx-estado { background: #E6F6EC; color: #1E7B45; }

    .fx-tabs { display: flex; gap: 6px; padding: 12px 18px 0; }
    .fx-tab { flex: 1; margin: 0; text-align: center; padding: 8px 0; border-radius: 8px; font-size: .85rem; font-weight: 600; color: #5B5B66; background: #F4F6FA; cursor: pointer; user-select: none; border: 1px solid transparent; }
    .fx-tab.active { background: #ECEBF8; color: #2E2A72; border-color: #CFCCF0; }
    .fx-tab input { display: none; }

    .fx-panel { padding: 12px 18px 0; flex: 1; }
    .fx-lienzo { position: relative; height: 220px; border-radius: 10px; background: #FBFCFE; border: 1.5px dashed #C9CDDA; touch-action: none; }
    .fx-lienzo canvas { position: absolute; inset: 0; width: 100%; height: 100%; z-index: 2; cursor: crosshair; touch-action: none; }
    .fx-guia { position: absolute; left: 22px; right: 22px; bottom: 46px; border-bottom: 1.5px solid #B8BDCC; z-index: 1; pointer-events: none; }
    .fx-x { position: absolute; left: 0; bottom: 4px; color: #B8BDCC; font-size: 14px; }
    .fx-placeholder { position: absolute; left: 0; right: 0; top: -70px; text-align: center; color: #A9AEC0; font-size: .9rem; transition: opacity .2s; }
    .fx-lienzo.con-trazo .fx-placeholder { opacity: 0; }
    .fx-acciones { display: flex; justify-content: flex-end; gap: 6px; margin-top: 8px; }

    .fx-drop { display: flex; align-items: center; justify-content: center; height: 220px; border: 1.5px dashed #C9CDDA; border-radius: 10px; background: #FBFCFE; cursor: pointer; text-align: center; color: #5B5B66; margin: 0; overflow: hidden; }
    .fx-drop input { display: none; }
    .fx-drop img { max-width: 92%; max-height: 92%; object-fit: contain; }
    .fx-drop-texto i { font-size: 1.6rem; color: #1FAEE0; display: block; margin-bottom: 6px; }

    .fx-pie { margin: 12px 18px 16px; padding-top: 8px; border-top: 1px solid #26262E; text-align: center; font-size: .8rem; color: #5B5B66; }

    .fx-final { background: #fff; border-radius: 14px; box-shadow: 0 4px 18px rgba(20, 18, 60, .08); padding: 18px; margin-bottom: 16px; }
    .fx-acepto { display: flex; gap: 12px; align-items: flex-start; font-weight: 400; margin: 0; cursor: pointer; color: #26262E; }
    .fx-acepto input { width: 20px; height: 20px; margin-top: 2px; flex-shrink: 0; accent-color: #2E2A72; }
    .fx-enviar { display: flex; justify-content: flex-end; align-items: center; gap: 8px; margin-top: 16px; flex-wrap: wrap; }
    .fx-btn { background: #2E2A72; color: #fff; font-weight: 700; padding: 10px 22px; border-radius: 10px; }
    .fx-btn:hover { background: #3A358C; color: #fff; }
    .fx-btn:disabled { background: #B8BDCC; color: #fff; cursor: not-allowed; }
    .fx-falta { text-align: right; font-size: .82rem; color: #A25E00; margin-top: 6px; min-height: 1em; }

    .fx-version { text-align: center; font-size: .78rem; color: #8A8DA0; margin: 8px 0 24px; }

    @media (max-width: 575px) {
        .fx-title { font-size: 1.3rem; }
        .fx-lienzo, .fx-drop { height: 190px; }
        .fx-enviar { justify-content: stretch; }
        .fx-enviar .fx-btn { width: 100%; }
        .fx-falta { text-align: center; }
    }
</style>
@stop

@section('js')
<script src="https://cdnjs.cloudflare.com/ajax/libs/signature_pad/4.1.7/signature_pad.umd.min.js"></script>
<script>
(function () {
    var form = document.getElementById('firmaForm');
    var submit = document.getElementById('submitBtn');
    var faltantes = document.getElementById('faltantes');
    var acepto = form.querySelector('input[name="acepta_terminos"]');
    var partes = [];

    // Recorta el espacio vacío alrededor del trazo: la firma llena su recuadro en el documento.
    function pngRecortado(canvas) {
        var ctx = canvas.getContext('2d');
        var w = canvas.width, h = canvas.height;
        var datos = ctx.getImageData(0, 0, w, h).data;
        var minX = w, minY = h, maxX = -1, maxY = -1;
        for (var y = 0; y < h; y++) {
            for (var x = 0; x < w; x++) {
                if (datos[(y * w + x) * 4 + 3] > 0) {
                    if (x < minX) minX = x; if (x > maxX) maxX = x;
                    if (y < minY) minY = y; if (y > maxY) maxY = y;
                }
            }
        }
        if (maxX < 0) return '';
        var margen = 8;
        minX = Math.max(0, minX - margen); minY = Math.max(0, minY - margen);
        maxX = Math.min(w - 1, maxX + margen); maxY = Math.min(h - 1, maxY + margen);
        var out = document.createElement('canvas');
        out.width = maxX - minX + 1; out.height = maxY - minY + 1;
        out.getContext('2d').drawImage(canvas, minX, minY, out.width, out.height, 0, 0, out.width, out.height);
        return out.toDataURL('image/png');
    }

    form.querySelectorAll('.fx-card').forEach(function (card) {
        var parte = card.dataset.parte;
        var canvas = card.querySelector('canvas');
        var lienzo = card.querySelector('.fx-lienzo');
        var oculto = card.querySelector('input[name="firma_' + parte + '"]');
        var archivo = card.querySelector('input[type="file"]');
        var preview = card.querySelector('.fx-drop img');
        var textoDrop = card.querySelector('.fx-drop-texto');
        var pad = new SignaturePad(canvas, { penColor: '#1B1A4A', minWidth: 0.8, maxWidth: 2.6, throttle: 8 });

        var estado = {
            parte: parte,
            nombre: card.querySelector('.fx-rol').textContent.trim().toLowerCase(),
            tipo: function () { return card.querySelector('input[name="tipo_firma_' + parte + '"]:checked').value; },
            lista: function () {
                return this.tipo() === 'digital' ? !pad.isEmpty() : !!(archivo.files && archivo.files.length);
            }
        };
        partes.push(estado);

        // Alta densidad (celulares/tablets) sin perder lo ya dibujado al girar la pantalla.
        function ajustar() {
            var ratio = Math.max(window.devicePixelRatio || 1, 1);
            var trazos = pad.toData();
            canvas.width = canvas.offsetWidth * ratio;
            canvas.height = canvas.offsetHeight * ratio;
            canvas.getContext('2d').scale(ratio, ratio);
            pad.clear();
            if (trazos.length) pad.fromData(trazos);
        }

        function sincronizar() {
            oculto.value = pad.isEmpty() ? '' : pngRecortado(canvas);
            lienzo.classList.toggle('con-trazo', !pad.isEmpty());
            refrescar();
        }

        pad.addEventListener('endStroke', sincronizar);

        card.querySelector('[data-accion="limpiar"]').addEventListener('click', function () { pad.clear(); sincronizar(); });
        card.querySelector('[data-accion="deshacer"]').addEventListener('click', function () {
            var trazos = pad.toData();
            if (trazos.length) { trazos.pop(); pad.fromData(trazos); }
            sincronizar();
        });

        archivo.addEventListener('change', function () {
            var file = archivo.files && archivo.files[0];
            if (file && file.size > 2 * 1024 * 1024) {
                alert('La imagen supera 2 MB. Toma una foto más liviana o recórtala.');
                archivo.value = '';
                file = null;
            }
            if (file) {
                var reader = new FileReader();
                reader.onload = function (e) { preview.src = e.target.result; preview.hidden = false; textoDrop.hidden = true; };
                reader.readAsDataURL(file);
            } else {
                preview.hidden = true; textoDrop.hidden = false;
            }
            refrescar();
        });

        card.querySelectorAll('.fx-tab input').forEach(function (radio) {
            radio.addEventListener('change', function () {
                card.querySelectorAll('.fx-tab').forEach(function (t) { t.classList.toggle('active', t.contains(radio) && radio.checked); });
                card.querySelectorAll('[data-panel]').forEach(function (p) { p.hidden = p.dataset.panel !== radio.value; });
                if (radio.value === 'digital') requestAnimationFrame(ajustar);
                refrescar();
            });
        });

        estado.card = card;
        window.addEventListener('resize', ajustar);
        ajustar();
    });

    function refrescar() {
        var pendientes = [];
        partes.forEach(function (p) {
            var lista = p.lista();
            p.card.classList.toggle('lista', lista);
            p.card.querySelector('[data-estado]').textContent = lista ? 'Lista' : 'Pendiente';
            if (!lista) pendientes.push('firma del ' + p.nombre);
        });
        if (!acepto.checked) pendientes.push('aceptar la constancia');
        submit.disabled = pendientes.length > 0;
        faltantes.textContent = pendientes.length ? 'Falta: ' + pendientes.join(', ') + '.' : '';
    }

    acepto.addEventListener('change', refrescar);

    form.addEventListener('submit', function (e) {
        refrescar();
        if (submit.disabled) { e.preventDefault(); return; }
        submit.disabled = true;
        submit.innerHTML = '<i class="fas fa-spinner fa-spin mr-1"></i> Guardando firmas…';
    });

    refrescar();
})();
</script>
@stop
