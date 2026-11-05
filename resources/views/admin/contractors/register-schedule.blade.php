@extends('adminlte::page')

@php
    $ticket = $trabajo->ticket;
    $visita = $trabajo->visita;
    $titulo = $esTrabajo ? 'Finalizar trabajo' : 'Registrar diagnóstico';
    $cotizacion = $ticket->quotes->where('status', 'approved')->sortByDesc('id')->first();
@endphp

@section('title', $titulo . ' · ' . $ticket->ticket_number)

@section('content_header')
    <div class="ct-head">
        <div>
            <div class="ct-eyebrow">{{ $ticket->ticket_number }} · {{ $ticket->issue_type }}</div>
            <h1 class="ct-hola">{{ $titulo }}</h1>
        </div>
    </div>
@stop

@section('content')
@include('partials.flash-messages')

<div class="rv">
    @if ($errors->any())
        <div class="alert alert-danger">
            <ul class="mb-0 pl-3">@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
        </div>
    @endif

    {{-- Contexto de la visita --}}
    <div class="card rv-card">
        <div class="card-body">
            <ul class="ct-datos">
                <li><i class="fas fa-map-marker-alt"></i><span>{{ $trabajo->ubicacion() ?? 'Ubicación por confirmar' }}</span></li>
                <li><i class="fas fa-user"></i><span>{{ $ticket->contact_name ?: '—' }}</span></li>
                @if ($visita?->scheduled_at)
                    <li><i class="far fa-calendar-alt"></i><span>{{ ucfirst($visita->scheduled_at->translatedFormat('l j \d\e F')) }}, {{ $visita->scheduled_at->format('g:i A') }}</span></li>
                @endif
                <li><i class="fas fa-tools"></i><span>{{ $ticket->category }} · {{ $ticket->issue_type }}</span></li>
            </ul>
            @if ($ticket->description)
                <details class="ct-desc mt-2"><summary>Descripción del arrendatario</summary><p>{{ $ticket->description }}</p></details>
            @endif
            @if ($ticket->damagePhotos->isNotEmpty())
                <div class="mt-3">
                    <div class="ct-label mb-1">Fotos del daño ({{ $ticket->damagePhotos->count() }})</div>
                    @include('partials.pqrs.fotos.galeria', ['fotos' => $ticket->damagePhotos])
                </div>
            @endif
            @if ($esTrabajo && ($diagnostico = $trabajo->diagnostico()))
                <details class="ct-desc mt-2"><summary>Tu diagnóstico</summary><p>{{ $diagnostico }}</p></details>
            @endif
            @if ($esTrabajo && $cotizacion)
                <div class="ct-sigue mt-2"><i class="fas fa-check-circle"></i><span>Cotización aprobada por <b>${{ number_format($cotizacion->total_amount, 0, ',', '.') }}</b>: {{ \Illuminate\Support\Str::limit($cotizacion->description, 140) }}</span></div>
            @endif
        </div>
    </div>

    <form action="{{ route('contractors.register-scheulde', $ticket) }}" method="POST" enctype="multipart/form-data" id="formReporte" novalidate>
        @csrf

        {{-- 1. Reporte --}}
        <div class="card rv-card">
            <div class="card-body">
                <h2 class="rv-paso"><span>1</span> {{ $esTrabajo ? '¿Qué trabajo hiciste?' : '¿Qué encontraste?' }}</h2>
                <textarea name="report" id="report" class="form-control" rows="5" maxlength="5000" required
                          placeholder="{{ $esTrabajo ? 'Ej. Se cambió el sifón y el empaque del lavaplatos. Se probó sin fugas durante 10 minutos.' : 'Ej. Fuga en el sifón del lavaplatos por empaque desgastado. Se recomienda cambiar sifón y empaque.' }}">{{ old('report') }}</textarea>
                <small class="ct-muted">{{ $esTrabajo ? 'Este reporte cierra técnicamente la solicitud.' : 'Con esto preparas la cotización para el propietario.' }}</small>
            </div>
        </div>

        {{-- 2. Evidencias --}}
        <div class="card rv-card">
            <div class="card-body">
                <h2 class="rv-paso"><span>2</span> Fotos o videos <small class="ct-muted">(opcional, hasta 15 · 20 MB c/u)</small></h2>
                <label class="rv-drop" for="mediaInput">
                    <i class="fas fa-camera"></i>
                    <span>{{ $esTrabajo ? 'Toma fotos de cómo quedó' : 'Toma fotos del daño' }}</span>
                </label>
                <input type="file" id="mediaInput" accept="image/*,video/*" multiple hidden>
                <input type="file" name="media[]" id="mediaFinal" multiple hidden>
                <div class="rv-previews" id="previews"></div>
            </div>
        </div>

        {{-- 3. Firma --}}
        <div class="card rv-card">
            <div class="card-body">
                <h2 class="rv-paso"><span>3</span> Firma del arrendatario <small class="ct-muted">· {{ $ticket->contact_name }}</small></h2>
                <p class="ct-muted small mb-2">{{ $esTrabajo ? 'Con su firma confirma que recibe el trabajo a satisfacción.' : 'Con su firma confirma que se realizó la visita.' }}</p>
                <div class="rv-lienzo" id="lienzo">
                    <canvas></canvas>
                    <span class="rv-guia">Firme aquí</span>
                </div>
                <input type="hidden" name="firma_arrendador" id="firma">
                <div class="d-flex justify-content-between align-items-center mt-2 flex-wrap" style="gap:8px">
                    <label class="mb-0 small font-weight-normal"><input type="checkbox" id="sinFirma" class="mr-1"> El arrendatario no está presente</label>
                    <div>
                        <button type="button" class="btn btn-sm btn-outline-secondary" id="deshacer"><i class="fas fa-undo"></i> Deshacer</button>
                        <button type="button" class="btn btn-sm btn-outline-secondary" id="borrar"><i class="fas fa-eraser"></i> Borrar</button>
                    </div>
                </div>
            </div>
        </div>

        <div class="rv-enviar">
            <a href="{{ route('contractors.admin') }}" class="btn btn-outline-secondary"><i class="fas fa-arrow-left"></i> Volver</a>
            <button type="submit" class="btn {{ $esTrabajo ? 'ct-btn-exito' : 'ct-btn-primario' }}" id="enviar">
                <i class="fas fa-paper-plane"></i> {{ $esTrabajo ? 'Finalizar y entregar' : 'Guardar diagnóstico' }}
            </button>
        </div>
        <div class="rv-falta" id="falta"></div>
    </form>
</div>
@stop

@section('css')
    @include('partials.pqrs.contractors.estilos')
    <style>
        .rv { max-width: 760px; margin: 0 auto; }
        .rv-card { border-radius: 14px; }
        .rv-paso { font-size: 1rem; font-weight: 700; margin: 0 0 .75rem; display: flex; align-items: center; gap: 10px; flex-wrap: wrap; }
        .rv-paso > span { width: 26px; height: 26px; border-radius: 50%; background: var(--ct-cian); color: #04222E; display: inline-flex; align-items: center; justify-content: center; font-size: .85rem; }
        .rv-drop { display: flex; align-items: center; justify-content: center; gap: 10px; padding: 22px; border: 1.5px dashed var(--ct-borde); border-radius: 12px; cursor: pointer; color: var(--ct-suave); margin: 0; font-weight: 600; }
        .rv-drop i { font-size: 1.4rem; color: var(--ct-cian); }
        .rv-previews { display: grid; grid-template-columns: repeat(auto-fill, minmax(92px, 1fr)); gap: 8px; margin-top: 10px; }
        .rv-prev { position: relative; aspect-ratio: 1; border-radius: 8px; overflow: hidden; background: var(--ct-fondo); display: flex; align-items: center; justify-content: center; font-size: .7rem; color: var(--ct-suave); text-align: center; }
        .rv-prev img { width: 100%; height: 100%; object-fit: cover; }
        .rv-prev button { position: absolute; top: 4px; right: 4px; width: 24px; height: 24px; border-radius: 50%; border: 0; background: rgba(185, 28, 28, .9); color: #fff; font-size: 12px; line-height: 1; }
        .rv-lienzo { position: relative; height: 200px; border-radius: 12px; background: #FFFFFF; touch-action: none; }
        .rv-lienzo canvas { position: absolute; inset: 0; width: 100%; height: 100%; z-index: 2; touch-action: none; }
        .rv-guia { position: absolute; left: 18px; right: 18px; bottom: 40px; border-bottom: 1.5px solid #C9CDDA; color: #A9AEC0; font-size: .85rem; padding-bottom: 4px; z-index: 1; pointer-events: none; }
        .rv-lienzo.con-trazo .rv-guia { color: transparent; }
        .rv-lienzo.deshabilitado { opacity: .35; pointer-events: none; }
        .rv-enviar { display: flex; justify-content: space-between; gap: 10px; margin-bottom: 6px; }
        .rv-enviar .btn:last-child { flex: 1; max-width: 320px; }
        .rv-falta { text-align: right; font-size: .82rem; color: var(--ct-ambar); min-height: 1.2em; margin-bottom: 24px; }
    </style>
@stop

@section('js')
<script src="https://cdnjs.cloudflare.com/ajax/libs/signature_pad/4.1.7/signature_pad.umd.min.js"></script>
<script>
(function () {
    var MAX_ARCHIVOS = 15, MAX_BYTES = 20 * 1024 * 1024;
    var form = document.getElementById('formReporte');
    var reporte = document.getElementById('report');
    var enviar = document.getElementById('enviar');
    var falta = document.getElementById('falta');
    var sinFirma = document.getElementById('sinFirma');
    var lienzo = document.getElementById('lienzo');
    var canvas = lienzo.querySelector('canvas');
    var campoFirma = document.getElementById('firma');
    var pad = new SignaturePad(canvas, { penColor: '#1B1A4A', minWidth: 0.8, maxWidth: 2.6 });

    // Lienzo nítido en celulares, sin perder lo dibujado al girar la pantalla.
    function ajustar() {
        var ratio = Math.max(window.devicePixelRatio || 1, 1), trazos = pad.toData();
        canvas.width = canvas.offsetWidth * ratio;
        canvas.height = canvas.offsetHeight * ratio;
        canvas.getContext('2d').scale(ratio, ratio);
        pad.clear();
        if (trazos.length) pad.fromData(trazos);
    }
    window.addEventListener('resize', ajustar);
    ajustar();

    function sincronizarFirma() {
        campoFirma.value = pad.isEmpty() || sinFirma.checked ? '' : pad.toDataURL('image/png');
        lienzo.classList.toggle('con-trazo', !pad.isEmpty());
        refrescar();
    }
    pad.addEventListener('endStroke', sincronizarFirma);
    document.getElementById('borrar').onclick = function () { pad.clear(); sincronizarFirma(); };
    document.getElementById('deshacer').onclick = function () { var t = pad.toData(); t.pop(); pad.fromData(t); sincronizarFirma(); };
    sinFirma.addEventListener('change', function () { lienzo.classList.toggle('deshabilitado', sinFirma.checked); sincronizarFirma(); });

    // Evidencias: se pueden agregar en varias tandas y quitar antes de enviar.
    var archivos = [];
    var elegir = document.getElementById('mediaInput');
    var finales = document.getElementById('mediaFinal');
    var previews = document.getElementById('previews');

    elegir.addEventListener('change', function () {
        Array.from(elegir.files).forEach(function (f) {
            if (archivos.length >= MAX_ARCHIVOS) { alert('Puedes adjuntar hasta ' + MAX_ARCHIVOS + ' archivos.'); return; }
            if (f.size > MAX_BYTES) { alert('"' + f.name + '" pesa más de 20 MB y no se agregó.'); return; }
            archivos.push(f);
        });
        elegir.value = '';
        pintar();
    });

    function pintar() {
        var dt = new DataTransfer();
        archivos.forEach(function (f) { dt.items.add(f); });
        finales.files = dt.files;
        previews.innerHTML = '';
        archivos.forEach(function (f, i) {
            var item = document.createElement('div');
            item.className = 'rv-prev';
            if (f.type.indexOf('image/') === 0) {
                var img = document.createElement('img'); img.src = URL.createObjectURL(f); item.appendChild(img);
            } else {
                item.innerHTML = '<span><i class="fas fa-film fa-2x d-block mb-1"></i>' + f.name.slice(0, 18) + '</span>';
            }
            var quitar = document.createElement('button');
            quitar.type = 'button'; quitar.innerHTML = '&times;'; quitar.title = 'Quitar';
            quitar.onclick = function () { archivos.splice(i, 1); pintar(); };
            item.appendChild(quitar);
            previews.appendChild(item);
        });
    }

    function refrescar() {
        var pendientes = [];
        if (!reporte.value.trim()) pendientes.push('{{ $esTrabajo ? 'describir el trabajo' : 'describir lo encontrado' }}');
        if (pad.isEmpty() && !sinFirma.checked) pendientes.push('la firma (o marcar que el arrendatario no está)');
        enviar.disabled = pendientes.length > 0;
        falta.textContent = pendientes.length ? 'Falta: ' + pendientes.join(' y ') + '.' : '';
    }
    reporte.addEventListener('input', refrescar);

    form.addEventListener('submit', function (e) {
        sincronizarFirma();
        if (enviar.disabled) { e.preventDefault(); return; }
        enviar.disabled = true;
        enviar.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Enviando…';
    });

    refrescar();
})();
</script>
@stop
