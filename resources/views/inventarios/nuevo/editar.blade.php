@extends('adminlte::page')

@section('title', 'Editar Inventario')

@section('content_header')
    <div class="d-flex justify-content-between align-items-center">
        <div>
            <h1 class="m-0">
                <i class="fas fa-edit mr-2"></i>Editar Inventario
            </h1>
           {{--  <small class="text-muted">Contrato: {{ $this->inventario['numero_contrato'] ?? 'N/A' }}</small> --}}
        </div>
        <a href="{{ route('inventarios.index') }}" class="btn btn-secondary">
            <i class="fas fa-arrow-left mr-2"></i>Volver
        </a>
    </div>
@stop

@section('content')

    @livewire('editar-inventario', ['inventarioId' => $inventory])

@stop

@section('css')
    @livewireStyles
    <style>
        .paso-indicator {
            display: flex;
            justify-content: center;
            margin-bottom: 30px;
            gap: 40px;
        }

        .paso-item {
            display: flex;
            flex-direction: column;
            align-items: center;
            cursor: pointer;
            opacity: 0.5;
            transition: all 0.3s ease;
        }

        .paso-item.active {
            opacity: 1;
        }

        .paso-numero {
            width: 45px;
            height: 45px;
            border-radius: 50%;
            background: #007bff;
            color: white;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: bold;
            margin-bottom: 10px;
        }

        .paso-item.active .paso-numero {
            background: #28a745;
            box-shadow: 0 0 10px rgba(40, 167, 69, 0.3);
        }

        .paso-titulo {
            font-weight: 600;
            font-size: 14px;
            text-align: center;
            color: #495057;
        }
    </style>
@stop

@section('js')
    @livewireScripts
@endsection