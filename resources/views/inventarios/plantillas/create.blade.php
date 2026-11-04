@extends('adminlte::page')

@section('title', $plantilla ? 'Editar plantilla: ' . $plantilla->nombre : 'Diseñador de plantillas')

@section('content')
    <div class="px-3 py-3">
        @if ($plantilla)
            <div class="alert alert-info small">
                <i class="fas fa-info-circle mr-1"></i>
                Los cambios aplican a los inventarios que se creen desde ahora. Los inventarios ya diligenciados conservan su estructura.
            </div>
        @endif

        @livewire('template-builder', ['plantillaId' => $plantilla?->id])
    </div>
@stop

@section('css')
  @livewireStyles
  <link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
@stop

@section('js')
  @livewireScripts
    <!-- SortableJS para Drag and Drop -->
    <script src="https://cdn.jsdelivr.net/npm/sortablejs@1.15.0/Sortable.min.js"></script>

    <!-- Alpine.js v3 -->
    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js"></script>
@stop
