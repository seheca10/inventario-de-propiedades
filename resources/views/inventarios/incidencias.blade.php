@extends('adminlte::page')

@section('title', 'Incidencias del inventario')

@section('content_header')
    <div class="d-flex justify-content-between align-items-center">
        <h1 class="mb-0" style="font-weight:700; color:#fff;">
            <i class="fas fa-tools mr-2"></i> Incidencias del inventario #{{ $inventario->id }}
        </h1>
        <a href="{{ route('inventarios.index') }}" class="btn btn-light btn-sm"><i class="fas fa-arrow-left mr-1"></i> Inventarios</a>
    </div>
@stop

@section('content')
    @foreach (['success' => 'alert-success', 'danger' => 'alert-danger'] as $key => $class)
        @if (session($key))
            <div class="alert {{ $class }}">{{ session($key) }}</div>
        @endif
    @endforeach

    <p class="text-muted">
        Inventario de {{ mb_strtolower($inventario->inventory_type_label) }} · {{ $inventario->nombre_condominio }}
        · {{ $inventario->unit_label ?: 'sin unidad' }} · {{ $inventario->arrendatario }}
        · {{ $inventario->fecha ? substr((string) $inventario->fecha, 0, 10) : '' }}
    </p>

    <livewire:inventory-incidents-tray :inventario="$inventario" />
@stop
