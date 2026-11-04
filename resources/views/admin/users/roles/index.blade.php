@extends('adminlte::page')

@section('title', 'Listado de Roles')

@section('content_header')
<div class="d-flex flex-wrap justify-content-between align-items-center">
    <h1 class="mb-2 mb-md-0 font-weight-bold text-dark">
        <i class="fas fa-user-shield text-primary mr-2"></i> Administración de Roles y Permisos
    </h1>

    <button data-toggle="modal" data-target="#createRole" class="btn btn-success shadow-sm px-3">
        <i class="fas fa-plus-circle mr-1"></i> Añadir rol
    </button>
    @include('admin.users.roles.create')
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
                            <th class="py-3 text-left pl-4">Nombre del Rol</th>
                            <th class="py-3 text-left">Permisos Asignados</th>
                            <th class="py-3">Acciones</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($roles as $role)
                            <tr>
                                {{-- Nombre del Rol --}}
                                <td class="align-middle text-left pl-4 font-weight-bold text-dark">
                                    <i class="fas fa-shield-alt text-muted mr-1"></i> {{ $role->name }}
                                </td>

                                {{-- Permisos --}}
                                <td class="align-middle text-left">
                                    <div class="d-flex flex-wrap" style="gap: 0.3rem;">
                                        @forelse ($role->permissions as $permiso)
                                            <span class="badge badge-info px-2 py-1 font-weight-normal">
                                                {{ $permiso->name }}
                                            </span>
                                        @empty
                                            <span class="text-muted small font-italic">Sin permisos asignados</span>
                                        @endforelse
                                    </div>
                                </td>

                                {{-- Acciones --}}
                                <td class="align-middle">
                                    <div class="d-flex justify-content-center align-items-center" style="gap: 0.5rem;">
                                        {{-- Botón Editar --}}
                                        <button class="btn btn-sm btn-outline-warning shadow-sm px-3" 
                                                data-toggle="modal" 
                                                data-target="#editRole-{{ $role->id }}">
                                            <i class="fas fa-edit mr-1"></i>
                                        </button>
                                        @include('admin.users.roles.edit')

                                        {{-- Botón Eliminar --}}
                                        <form action="{{ route('roles.destroy', $role->id) }}" method="POST" class="m-0">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" 
                                                    onclick="return confirm('¿Desea eliminar este rol permanentemente?')" 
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
                                        <span>No hay roles registrados actualmente.</span>
                                    </div>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        {{-- Footer por si implementas paginación más adelante --}}
        @if(method_exists($roles, 'hasPages') && $roles->hasPages())
            <div class="card-footer bg-white border-0 py-3">
                {{ $roles->links() }}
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