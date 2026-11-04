@extends('adminlte::page')

@section('title', 'Listado de Condominios')

@section('content_header')
<div class="d-flex flex-wrap justify-content-between align-items-center">
    <h1 class="mb-2 mb-md-0 font-weight-bold text-dark">
        <i class="fas fa-building text-primary mr-2"></i> Administración de Condominios
    </h1>

    <button data-toggle="modal" data-target="#crearCondominio" class="btn btn-success shadow-sm px-3">
        <i class="fas fa-plus-circle mr-1"></i> Añadir condominio
    </button>
    @include('admin.condominios.create')
</div>
@stop

@section('content')

    {{-- Flash messages modernos con sombreado --}}
    @foreach (['success' => 'alert-success', 'danger' => 'alert-danger', 'warning' => 'alert-warning'] as $key => $class)
        @if ($message = Session::get($key))
            <div class="alert {{ $class }} alert-dismissible fade show shadow-sm border-0" role="alert">
                <i class="icon fas fa-info-circle mr-1"></i> {{ $message }}
                <button type="button" class="close" data-dismiss="alert">&times;</button>
            </div>
        @endif
    @endforeach

    {{-- CARD PRINCIPAL --}}
    <div class="card card-primary card-outline shadow-sm">
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover text-center mb-0">
                    <thead class="bg-light text-secondary border-bottom">
                        <tr>
                            <th class="py-3 text-left pl-4" style="width: 10%;">ID</th>
                            <th class="py-3 text-left">Nombre del Condominio</th>
                            <th class="py-3 text-left">Cantidad de Propiedades</th>
                            <th class="py-3" style="width: 20%;">Acciones</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($condominios as $condominio)
                            <tr>
                                {{-- ID --}}
                                <td class="align-middle text-left pl-4 font-weight-bold text-muted">
                                    #{{ $condominio->id }}
                                </td>

                                {{-- Nombre --}}
                                <td class="align-middle text-left font-weight-bold text-dark">
                                    <i class="fas fa-home text-muted mr-1"></i> {{ $condominio->nombre }}
                                </td>

                                {{-- Cantidad de propiedades --}}
                                <td class="align-middle text-left font-weight-bold text-dark">
                                   {{ $condominio->apartments->count() }}
                                </td>

                                {{-- Acciones --}}
                                <td class="align-middle">
                                    <div class="d-flex justify-content-center align-items-center" style="gap: 0.5rem;">
                                        {{-- Botón Editar --}}
                                        <button class="btn btn-sm btn-outline-warning shadow-sm px-3" 
                                                data-toggle="modal" 
                                                data-target="#editCondominio-{{ $condominio->id }}">
                                            <i class="fas fa-edit mr-1"></i>
                                        </button>
                                        @include('admin.condominios.edit')

                                        {{-- Botón Eliminar --}}
                                        <form action="{{ route('condominios.destroy', $condominio->id) }}" method="POST" class="m-0">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" 
                                                    onclick="return confirm('¿Desea eliminar este condominio permanentemente?')" 
                                                    class="btn btn-sm btn-outline-danger shadow-sm px-3">
                                                <i class="fas fa-trash-alt mr-1"></i>
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="3" class="text-muted py-5">
                                    <div class="d-flex flex-column align-items-center justify-content-center">
                                        <i class="fas fa-folder-open fa-2x text-muted mb-2"></i>
                                        <span>No hay condominios registrados actualmente.</span>
                                    </div>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        {{-- Footer por si implementas paginación más adelante --}}
        @if(method_exists($condominios, 'hasPages') && $condominios->hasPages())
            <div class="card-footer bg-white border-0 py-3">
                {{ $condominios->links() }}
            </div>
        @endif
    </div>

@stop

@section('css')
    @livewireStyles
@stop

@section('js')
    @livewireScripts
@stop