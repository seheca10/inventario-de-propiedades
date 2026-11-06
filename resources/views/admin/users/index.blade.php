@extends('adminlte::page')

@section('title', 'Listado de Usuarios')

@section('content_header')
<div class="d-flex flex-wrap justify-content-between align-items-center">
    <h1 class="mb-2 mb-md-0 font-weight-bold text-dark">
        <i class="fas fa-users text-primary mr-2"></i> Administración de Usuarios
    </h1>

    <button data-toggle="modal" data-target="#createUser" class="btn btn-success shadow-sm px-3">
        <i class="fas fa-user-plus mr-1"></i> Añadir usuario
    </button>
    @include('admin.users.create')
</div>
@stop

@section('content')

    {{-- Flash messages con diseño moderno y sombreado --}}
    @foreach (['success' => 'alert-success', 'danger' => 'alert-danger', 'warning' => 'alert-warning'] as $key => $class)
        @if ($message = Session::get($key))
            <div class="alert {{ $class }} alert-dismissible fade show shadow-sm border-0" role="alert">
                <i class="icon fas fa-info-circle mr-1"></i> {{ $message }}
                <button type="button" class="close" data-dismiss="alert">&times;</button>
            </div>
        @endif
    @endforeach

    {{-- TABLE CARD --}}
    <div class="card card-primary card-outline shadow-sm">
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover text-center mb-0">
                    <thead class="bg-light text-secondary border-bottom">
                        <tr>
                            <th class="py-3">ID</th>
                            <th class="py-3 text-left">Nombre</th>
                            <th class="py-3">Rol del Sistema</th>
                            <th class="py-3">Acciones</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($users as $user)
                            <tr>
                                {{-- ID --}}
                                <td class="align-middle">
                                    <span class="text-muted font-weight-bold small">
                                        #{{ $user->id }}
                                    </span>
                                </td>

                                {{-- Nombre --}}
                                <td class="align-middle text-left font-weight-bold text-dark">
                                    <i class="fas fa-user-circle text-muted mr-1"></i> {{ $user->name }}
                                </td>

                                {{-- Roles --}}
                                <td class="align-middle">
                                    @foreach ($user->getRoleNames() as $role)
                                        @switch($role)
                                            @case('Super Administrador')
                                                <span class="badge badge-danger px-2 py-1">Super Administrador</span>
                                                @break
                                            @case('Administrador')
                                                <span class="badge badge-success px-2 py-1">Administrador</span>
                                                @break
                                            @case('Agente Inmobiliario')
                                                <span class="badge badge-primary px-2 py-1">Agente Inmobiliario</span>
                                                @break
                                            @case('Asistente administrativa')
                                                <span class="badge badge-warning px-2 py-1">Asistente administrativa</span>
                                                @break
                                            @case('Contratista')
                                                <span class="badge badge-info px-2 py-1">Contratista</span>
                                                @break
                                            @default
                                                <span class="badge badge-secondary px-2 py-1">{{ $role }}</span>
                                                @break
                                        @endswitch
                                    @endforeach
                                </td>

                                {{-- Acciones --}}
                                <td class="align-middle">
                                    <div class="d-flex justify-content-center align-items-center" style="gap: 0.5rem;">
                                        {{-- Botón Editar (a un Super Administrador solo lo edita otro) --}}
                                        @if (auth()->user()->puedeGestionarA($user))
                                            <button class="btn btn-sm btn-outline-warning shadow-sm px-3"
                                                    data-toggle="modal"
                                                    data-target="#editUser-{{ $user->id }}">
                                                <i class="fas fa-edit mr-1"></i> Editar
                                            </button>
                                            @include('admin.users.edit')
                                        @endif

                                        {{-- Botón Eliminar --}}
                                        <form action="{{-- {{ route('admin.users.destroy', $user) }} --}}" method="POST" class="m-0">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" 
                                                    onclick="return confirm('¿Desea eliminar este registro permanentemente?')" 
                                                    class="btn btn-sm btn-outline-danger shadow-sm px-3">
                                                <i class="fas fa-trash-alt mr-1"></i> Eliminar
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="4" class="text-muted py-5">
                                    <div class="d-flex flex-column align-items-center justify-content-center">
                                        <i class="fas fa-folder-open fa-2x text-muted mb-2"></i>
                                        <span>No hay usuarios registrados actualmente.</span>
                                    </div>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
        
        {{-- Footer por si necesitas agregar paginación en el futuro --}}
        @if(method_exists($users, 'hasPages') && $users->hasPages())
            <div class="card-footer bg-white border-0 py-3">
                {{ $users->links() }}
            </div>
        @endif
    </div>

@stop

@section('css')
@stop

@section('js')
@stop