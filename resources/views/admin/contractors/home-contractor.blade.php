@extends('adminlte::page')

@php
    use App\Support\TrabajoContratista as T;

    $nombre = explode(' ', trim($contractor->name))[0] ?: $contractor->name;
    $secciones = [
        T::POR_HACER => ['titulo' => 'Por hacer', 'icono' => 'fa-bolt', 'vacio' => 'No tienes nada pendiente por hacer. ¡Al día!'],
        T::EN_ESPERA => ['titulo' => 'En espera', 'icono' => 'fa-hourglass-half', 'vacio' => 'Nada en espera.'],
    ];
@endphp

@section('title', 'Mis trabajos')

@section('content_header')
    <div class="ct-head">
        <div>
            <div class="ct-eyebrow">{{ ucfirst(now()->translatedFormat('l j \d\e F')) }}</div>
            <h1 class="ct-hola">Hola, {{ $nombre }}</h1>
        </div>
    </div>
@stop

@section('content')
@include('partials.flash-messages')

{{-- Resumen --}}
<div class="ct-kpis">
    <a href="#por_hacer" class="ct-kpi ct-kpi-accion">
        <span class="n">{{ $grupos[T::POR_HACER]->count() }}</span>
        <span class="l"><i class="fas fa-bolt"></i> Por hacer</span>
    </a>
    <a href="#por_hacer" class="ct-kpi ct-kpi-hoy">
        <span class="n">{{ $visitasHoy }}</span>
        <span class="l"><i class="fas fa-calendar-day"></i> Visitas hoy</span>
    </a>
    <a href="#en_espera" class="ct-kpi">
        <span class="n">{{ $grupos[T::EN_ESPERA]->count() }}</span>
        <span class="l"><i class="fas fa-hourglass-half"></i> En espera</span>
    </a>
    <a href="#historial" class="ct-kpi">
        <span class="n">{{ $grupos[T::HISTORIAL]->count() }}</span>
        <span class="l"><i class="fas fa-check-circle"></i> Finalizados</span>
    </a>
</div>

@if ($grupos[T::POR_HACER]->isEmpty() && $grupos[T::EN_ESPERA]->isEmpty() && $grupos[T::HISTORIAL]->isEmpty())
    <div class="card"><div class="card-body text-center py-5">
        <i class="fas fa-clipboard-list fa-3x mb-3 ct-muted"></i>
        <h4>Aún no tienes trabajos asignados</h4>
        <p class="ct-muted mb-0">Cuando la inmobiliaria te asigne una solicitud aparecerá aquí y te avisaremos por WhatsApp.</p>
    </div></div>
@else
    @foreach ($secciones as $grupo => $seccion)
        <section id="{{ $grupo }}" class="mb-4">
            <h2 class="ct-seccion"><i class="fas {{ $seccion['icono'] }}"></i> {{ $seccion['titulo'] }} <span>{{ $grupos[$grupo]->count() }}</span></h2>
            @if ($grupos[$grupo]->isEmpty())
                <p class="ct-muted small mb-0">{{ $seccion['vacio'] }}</p>
            @else
                <div class="row">
                    @foreach ($grupos[$grupo] as $trabajo)
                        <div class="col-lg-6 col-xl-4 mb-3">
                            @include('partials.pqrs.contractors.work-card', ['trabajo' => $trabajo, 'tarifaAdministrativa' => $tarifaAdministrativa])
                        </div>
                    @endforeach
                </div>
            @endif
        </section>
    @endforeach

    @if ($grupos[T::HISTORIAL]->isNotEmpty())
        <section id="historial">
            <details class="ct-historial">
                <summary class="ct-seccion"><i class="fas fa-history"></i> Historial <span>{{ $grupos[T::HISTORIAL]->count() }}</span></summary>
                <div class="row mt-3">
                    @foreach ($grupos[T::HISTORIAL] as $trabajo)
                        <div class="col-lg-6 col-xl-4 mb-3">
                            @include('partials.pqrs.contractors.work-card', ['trabajo' => $trabajo, 'tarifaAdministrativa' => $tarifaAdministrativa])
                        </div>
                    @endforeach
                </div>
            </details>
        </section>
    @endif
@endif

<div class="ct-version">Inventarios v{{ \App\Support\DocumentoInventario::version() }} · Desarrollado por <b>Sebastian Henao Cardona</b></div>
@stop

@section('css')
    @include('partials.pqrs.contractors.estilos')
@stop

@section('js')
<script>
    // Muestra el nombre del archivo elegido en los campos de archivo de Bootstrap.
    document.addEventListener('change', function (e) {
        if (e.target.matches('.custom-file-input')) {
            e.target.nextElementSibling.textContent = e.target.files[0] ? e.target.files[0].name : 'Seleccionar archivo...';
        }
    });

    // Total de la cotización en pesos, en vivo.
    var pesos = new Intl.NumberFormat('es-CO', { style: 'currency', currency: 'COP', maximumFractionDigits: 0 });
    document.addEventListener('input', function (e) {
        var form = e.target.closest('[data-cotizacion]');
        if (!form) return;
        var valor = function (n) { return parseFloat(form.querySelector('[name="' + n + '"]').value) || 0; };
        var total = valor('labor_cost') + valor('material_cost') + parseFloat(form.dataset.tarifa || 0);
        form.querySelector('[data-total]').textContent = pesos.format(total);
    });

    // Evita doble envío en los formularios de acción.
    document.addEventListener('submit', function (e) {
        var btn = e.target.querySelector('button[type="submit"]');
        if (btn) { setTimeout(function () { btn.disabled = true; }, 0); }
    });
</script>
@stop
