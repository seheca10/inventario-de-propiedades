@extends('adminlte::page')

@section('title', 'Plantillas de inventarios')

@section('content_header')
    <div class="inventory-header">
        <div>
            <div class="d-flex align-items-center mb-1">
                <div class="page-icon">
                    <i class="fas fa-clipboard-list"></i>
                </div>

                <div>
                    <h1 class="mb-0">Plantillas de inventarios</h1>
                    <p class="page-description mb-0">
                        Administra las plantillas utilizadas para crear tus inventarios.
                    </p>
                </div>
            </div>
        </div>

        @can('templates.create')
            <a href="{{ route('inventory-templates.create') }}"
               class="btn btn-primary btn-add-template">
                <i class="fas fa-plus mr-2"></i>
                Añadir plantilla
            </a>
        @endcan
    </div>
@stop


@section('content')

@if ($message = Session::get('success'))
    <div class="alert alert-success custom-alert">
        <i class="fas fa-check-circle mr-2"></i>
        {{ $message }}
    </div>
@elseif ($message = Session::get('danger'))
    <div class="alert alert-danger custom-alert">
        <i class="fas fa-exclamation-circle mr-2"></i>
        {{ $message }}
    </div>
@endif


{{-- RESUMEN --}}
<div class="row inventory-stats">

    <div class="col-lg-3 col-md-6">
        <div class="stat-card">
            <div class="stat-icon blue">
                <i class="fas fa-layer-group"></i>
            </div>

            <div>
                <span class="stat-label">Total plantillas</span>
                <strong class="stat-value">{{ $templates->count() }}</strong>
            </div>
        </div>
    </div>


    <div class="col-lg-3 col-md-6">
        <div class="stat-card">
            <div class="stat-icon green">
                <i class="fas fa-home"></i>
            </div>

            <div>
                <span class="stat-label">Casas</span>
                <strong class="stat-value">
                    {{ $templates->where('tipo_de_propiedad', 'Casa')->count() }}
                </strong>
            </div>
        </div>
    </div>


    <div class="col-lg-3 col-md-6">
        <div class="stat-card">
            <div class="stat-icon purple">
                <i class="fas fa-building"></i>
            </div>

            <div>
                <span class="stat-label">Apartamentos</span>
                <strong class="stat-value">
                    {{ $templates->where('tipo_de_propiedad', 'Apartamento')->count() }}
                </strong>
            </div>
        </div>
    </div>


    <div class="col-lg-3 col-md-6">
        <div class="stat-card">
            <div class="stat-icon orange">
                <i class="fas fa-door-open"></i>
            </div>

            <div>
                <span class="stat-label">Otros tipos</span>
                <strong class="stat-value">
                    {{ $templates->whereNotIn('tipo_de_propiedad', ['Casa', 'Apartamento'])->count() }}
                </strong>
            </div>
        </div>
    </div>

</div>


{{-- CONTENEDOR PRINCIPAL --}}
<div class="templates-container">

    {{-- TOOLBAR --}}
    <div class="templates-toolbar">

        <div>
            <h3 class="templates-title">
                Tus plantillas
            </h3>

            <span class="templates-subtitle">
                {{ $templates->count() }}
                {{ $templates->count() == 1 ? 'plantilla registrada' : 'plantillas registradas' }}
            </span>
        </div>


        <div class="toolbar-actions">

            <div class="search-box">
                <i class="fas fa-search"></i>

                <input type="text"
                       id="templateSearch"
                       placeholder="Buscar plantilla...">
            </div>

            <select id="propertyFilter" class="property-filter">
                <option value="">Todos los tipos</option>
                <option value="Casa">Casa</option>
                <option value="Apartamento">Apartamento</option>
                <option value="Local">Local</option>
                <option value="Oficina">Oficina</option>
            </select>

        </div>

    </div>


    {{-- TABLA --}}
    <div class="table-responsive">

        <table class="table templates-table" id="templatesTable">

            <thead>
                <tr>
                    <th>Plantilla</th>
                    <th>Tipo de propiedad</th>
                    <th class="text-center">Habitaciones</th>
                    <th class="text-center">Baños</th>
                    <th class="text-center">En uso</th>
                    <th class="text-right">Acciones</th>
                </tr>
            </thead>


            <tbody>

                @forelse ($templates as $template)

                    <tr class="template-row"
                        data-name="{{ strtolower($template->nombre) }}"
                        data-type="{{ $template->tipo_de_propiedad }}">

                        {{-- NOMBRE --}}
                        <td>

                            <div class="template-name">

                                <div class="template-avatar">
                                    <i class="fas fa-clipboard-check"></i>
                                </div>

                                <div>
                                    <strong>
                                        {{ $template->nombre }}
                                    </strong>

                                    <small>
                                        Plantilla de inventario
                                    </small>
                                </div>

                            </div>

                        </td>


                        {{-- TIPO --}}
                        <td>

                            @switch($template->tipo_de_propiedad)

                                @case('Casa')
                                    <span class="property-badge casa">
                                        <i class="fas fa-home"></i>
                                        Casa
                                    </span>
                                    @break

                                @case('Apartamento')
                                    <span class="property-badge apartamento">
                                        <i class="fas fa-building"></i>
                                        Apartamento
                                    </span>
                                    @break

                                @case('Local')
                                    <span class="property-badge local">
                                        <i class="fas fa-store"></i>
                                        Local
                                    </span>
                                    @break

                                @case('Oficina')
                                    <span class="property-badge oficina">
                                        <i class="fas fa-briefcase"></i>
                                        Oficina
                                    </span>
                                    @break

                                @default
                                    <span class="property-badge default">
                                        {{ $template->tipo_de_propiedad }}
                                    </span>

                            @endswitch

                        </td>


                        {{-- HABITACIONES --}}
                        <td class="text-center">

                            <div class="quantity-badge">
                                <i class="fas fa-bed"></i>
                                <span>
                                    {{ $template->numero_habitaciones }}
                                </span>
                            </div>

                        </td>


                        {{-- BAÑOS --}}
                        <td class="text-center">

                            <div class="quantity-badge">
                                <i class="fas fa-bath"></i>
                                <span>
                                    {{ $template->numero_banos }}
                                </span>
                            </div>

                        </td>


                        {{-- USO --}}
                        @php($enUso = $template->inventarios_count + $template->borradores_en_curso_count)
                        <td class="text-center">
                            @if ($enUso > 0)
                                <span class="usage-badge"
                                      title="{{ $template->inventarios_count }} inventario(s){{ $template->borradores_en_curso_count ? ' y ' . $template->borradores_en_curso_count . ' en curso' : '' }}">
                                    <i class="fas fa-file-signature"></i>
                                    {{ $enUso }}
                                </span>
                            @else
                                <span class="usage-none">Sin usar</span>
                            @endif
                        </td>


                        {{-- ACCIONES --}}
                        <td>

                            <div class="actions">

                                @can('templates.edit')
                                    <a href="{{ route('inventory-templates.edit', $template) }}"
                                       class="action-btn edit"
                                       title="Editar">
                                        <i class="fas fa-pen"></i>
                                    </a>
                                @endcan

                                {{-- Una plantilla usada por inventarios no se puede eliminar (ver destroyTemplate). --}}
                                @can('templates.delete')
                                    @if ($enUso > 0)
                                        <span class="action-btn delete disabled"
                                              title="No se puede eliminar: la usan {{ $enUso }} inventario(s)">
                                            <i class="fas fa-trash-alt"></i>
                                        </span>
                                    @else
                                        <form action="{{ route('inventory-templates.destroy', $template) }}" method="POST" class="m-0"
                                              onsubmit="return confirm('¿Eliminar la plantilla «{{ addslashes($template->nombre) }}»? Ya no se podrá elegir para inventarios nuevos.')">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="action-btn delete" title="Eliminar">
                                                <i class="fas fa-trash-alt"></i>
                                            </button>
                                        </form>
                                    @endif
                                @endcan

                            </div>

                        </td>

                    </tr>

                @empty

                    <tr>
                        <td colspan="6">

                            <div class="empty-state">

                                <div class="empty-icon">
                                    <i class="fas fa-clipboard-list"></i>
                                </div>

                                <h4>No hay plantillas todavía</h4>

                                <p>
                                    Crea tu primera plantilla de inventario
                                    para comenzar.
                                </p>

                                @can('templates.create')
                                    <a href="{{ route('inventory-templates.create') }}"
                                       class="btn btn-primary">
                                        <i class="fas fa-plus mr-2"></i>
                                        Crear plantilla
                                    </a>
                                @endcan

                            </div>

                        </td>
                    </tr>

                @endforelse

            </tbody>

        </table>

    </div>

</div>

@stop


@section('css')


<style>

    /* =========================
       HEADER
    ========================= */

    .inventory-header {
        display: flex;
        align-items: center;
        justify-content: space-between;
        margin-bottom: 25px;
    }

    .inventory-header h1 {
        font-size: 27px;
        font-weight: 700;
        color: #f4f6f9;
    }

    .page-description {
        color: #9ba4af;
        font-size: 14px;
        margin-top: 3px;
    }

    .page-icon {
        width: 45px;
        height: 45px;
        border-radius: 12px;
        background: rgba(0, 123, 255, .15);
        color: #3f9cff;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 20px;
        margin-right: 14px;
    }

    .btn-add-template {
        border-radius: 9px;
        padding: 10px 18px;
        font-weight: 600;
        box-shadow: 0 5px 15px rgba(0, 123, 255, .20);
    }


    /* =========================
       ALERT
    ========================= */

    .custom-alert {
        border: 0;
        border-radius: 10px;
        padding: 13px 18px;
    }


    /* =========================
       STATS
    ========================= */

    .inventory-stats {
        margin-bottom: 22px;
    }

    .stat-card {
        background: #343a40;
        border: 1px solid rgba(255,255,255,.055);
        border-radius: 12px;
        padding: 18px;
        display: flex;
        align-items: center;
        min-height: 88px;
        transition: all .2s ease;
    }

    .stat-card:hover {
        transform: translateY(-2px);
        border-color: rgba(255,255,255,.10);
    }

    .stat-icon {
        width: 48px;
        height: 48px;
        border-radius: 11px;
        display: flex;
        align-items: center;
        justify-content: center;
        margin-right: 14px;
        font-size: 18px;
    }

    .stat-icon.blue {
        background: rgba(0,123,255,.15);
        color: #4da3ff;
    }

    .stat-icon.green {
        background: rgba(40,167,69,.15);
        color: #48d36a;
    }

    .stat-icon.purple {
        background: rgba(111,66,193,.18);
        color: #a87df0;
    }

    .stat-icon.orange {
        background: rgba(255,153,0,.15);
        color: #ffad32;
    }

    .stat-label {
        display: block;
        color: #9ba4af;
        font-size: 12px;
        margin-bottom: 2px;
    }

    .stat-value {
        display: block;
        color: #fff;
        font-size: 23px;
        line-height: 1.1;
    }


    /* =========================
       MAIN CONTAINER
    ========================= */

    .templates-container {
        background: #343a40;
        border: 1px solid rgba(255,255,255,.055);
        border-radius: 13px;
        overflow: hidden;
        box-shadow: 0 8px 25px rgba(0,0,0,.10);
    }


    /* =========================
       TOOLBAR
    ========================= */

    .templates-toolbar {
        padding: 21px 24px;
        display: flex;
        align-items: center;
        justify-content: space-between;
        border-bottom: 1px solid rgba(255,255,255,.07);
    }

    .templates-title {
        margin: 0;
        color: #fff;
        font-size: 17px;
        font-weight: 700;
    }

    .templates-subtitle {
        display: block;
        color: #89939e;
        font-size: 12px;
        margin-top: 3px;
    }

    .toolbar-actions {
        display: flex;
        gap: 10px;
    }

    .search-box {
        position: relative;
    }

    .search-box i {
        position: absolute;
        left: 13px;
        top: 11px;
        color: #7d8792;
        font-size: 13px;
    }

    .search-box input {
        width: 230px;
        height: 38px;
        padding: 0 12px 0 35px;
        border-radius: 8px;
        border: 1px solid rgba(255,255,255,.08);
        background: #2f343a;
        color: #fff;
        outline: none;
        font-size: 13px;
    }

    .search-box input:focus {
        border-color: #007bff;
    }

    .property-filter {
        height: 38px;
        padding: 0 12px;
        border-radius: 8px;
        border: 1px solid rgba(255,255,255,.08);
        background: #2f343a;
        color: #cfd5db;
        font-size: 13px;
        outline: none;
    }


    /* =========================
       TABLE
    ========================= */

    .templates-table {
        margin: 0;
        color: #dce1e5;
    }

    .templates-table thead {
        background: rgba(0,0,0,.10);
    }

    .templates-table th {
        border: 0 !important;
        color: #8f99a4;
        font-size: 11px;
        text-transform: uppercase;
        letter-spacing: .5px;
        font-weight: 700;
        padding: 14px 24px;
    }

    .templates-table td {
        border-top: 1px solid rgba(255,255,255,.055) !important;
        padding: 16px 24px;
        vertical-align: middle;
    }

    .template-row {
        transition: background .18s ease;
    }

    .template-row:hover {
        background: rgba(255,255,255,.025);
    }


    /* =========================
       TEMPLATE NAME
    ========================= */

    .template-name {
        display: flex;
        align-items: center;
    }

    .template-avatar {
        width: 40px;
        height: 40px;
        border-radius: 10px;
        background: rgba(0,123,255,.13);
        color: #4da3ff;
        display: flex;
        align-items: center;
        justify-content: center;
        margin-right: 12px;
        font-size: 15px;
    }

    .template-name strong {
        display: block;
        color: #f5f6f7;
        font-size: 14px;
        font-weight: 600;
    }

    .template-name small {
        display: block;
        color: #78838e;
        font-size: 11px;
        margin-top: 3px;
    }


    /* =========================
       PROPERTY BADGES
    ========================= */

    .property-badge {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        padding: 6px 10px;
        border-radius: 7px;
        font-size: 12px;
        font-weight: 600;
    }

    .property-badge.casa {
        background: rgba(40,167,69,.12);
        color: #55d976;
    }

    .property-badge.apartamento {
        background: rgba(0,123,255,.12);
        color: #50a2ff;
    }

    .property-badge.local {
        background: rgba(255,193,7,.12);
        color: #ffc94d;
    }

    .property-badge.oficina {
        background: rgba(23,162,184,.12);
        color: #45d0e8;
    }

    .property-badge.default {
        background: rgba(255,255,255,.08);
        color: #c5ccd2;
    }


    /* =========================
       QUANTITIES
    ========================= */

    .quantity-badge {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 7px;
        min-width: 58px;
        padding: 6px 10px;
        border-radius: 7px;
        background: #2c3136;
        color: #dce1e5;
        font-weight: 600;
        font-size: 13px;
    }

    .quantity-badge i {
        color: #84909b;
        font-size: 12px;
    }


    /* =========================
       ACTIONS
    ========================= */

    .actions {
        display: flex;
        justify-content: flex-end;
        gap: 6px;
    }

    .action-btn {
        width: 34px;
        height: 34px;
        border-radius: 7px;
        border: 1px solid transparent;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        cursor: pointer;
        transition: all .18s ease;
        background: transparent;
    }

    .action-btn.edit {
        color: #ffb52e;
        background: rgba(255,193,7,.08);
    }

    .action-btn.edit:hover {
        background: #f39c12;
        color: #fff;
    }

    .action-btn.delete {
        color: #ef6262;
        background: rgba(220,53,69,.08);
    }

    .action-btn.delete:hover {
        background: #dc3545;
        color: #fff;
    }

    .action-btn.disabled,
    .action-btn.disabled:hover {
        opacity: .35;
        cursor: not-allowed;
        background: rgba(220,53,69,.08);
        color: #ef6262;
    }

    .usage-badge {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        padding: 5px 10px;
        border-radius: 7px;
        background: rgba(0,123,255,.12);
        color: #50a2ff;
        font-weight: 600;
        font-size: 12px;
    }

    .usage-none {
        color: #78838e;
        font-size: 12px;
    }


    /* =========================
       EMPTY STATE
    ========================= */

    .empty-state {
        text-align: center;
        padding: 60px 20px;
    }

    .empty-icon {
        width: 70px;
        height: 70px;
        margin: 0 auto 15px;
        border-radius: 18px;
        background: rgba(0,123,255,.10);
        color: #4da3ff;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 27px;
    }

    .empty-state h4 {
        color: #fff;
        font-size: 17px;
        margin-bottom: 7px;
    }

    .empty-state p {
        color: #89939e;
        font-size: 13px;
        margin-bottom: 20px;
    }


    /* =========================
       RESPONSIVE
    ========================= */

    @media (max-width: 768px) {

        .inventory-header,
        .templates-toolbar {
            flex-direction: column;
            align-items: stretch;
            gap: 15px;
        }

        .btn-add-template {
            width: 100%;
        }

        .toolbar-actions {
            flex-direction: column;
        }

        .search-box input,
        .property-filter {
            width: 100%;
        }

        .templates-table {
            min-width: 800px;
        }

    }

</style>

@stop


@section('js')


<script>

    document.addEventListener('DOMContentLoaded', function () {

        const searchInput = document.getElementById('templateSearch');
        const filter = document.getElementById('propertyFilter');
        const rows = document.querySelectorAll('.template-row');

        function filterTemplates() {

            const search = searchInput.value.toLowerCase().trim();
            const type = filter.value;

            rows.forEach(row => {

                const name = row.dataset.name;
                const rowType = row.dataset.type;

                const matchesSearch = name.includes(search);
                const matchesType = !type || rowType === type;

                row.style.display =
                    matchesSearch && matchesType
                        ? ''
                        : 'none';

            });
        }

        searchInput.addEventListener('input', filterTemplates);
        filter.addEventListener('change', filterTemplates);

    });

</script>

@stop