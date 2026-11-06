@extends('adminlte::page')

@section('title', "Rol {$role->name}")

@section('content_header')
    <div class="rl-head">
        <div>
            <a href="{{ route('roles.index') }}" class="rl-muted small"><i class="fas fa-arrow-left mr-1"></i> Roles y permisos</a>
            <h1 class="mt-1">{{ $role->name }}
                @if ($role->name === \App\Support\CatalogoPermisos::SUPER_ADMIN)
                    <span class="rl-tag rl-tag-admin align-middle ml-1">Acceso total</span>
                @elseif ($esSistema)
                    <span class="rl-tag align-middle ml-1">Sistema</span>
                @endif
            </h1>
        </div>
        @can('roles.edit')
            @unless ($role->name === \App\Support\CatalogoPermisos::SUPER_ADMIN)
                <a href="{{ route('roles.edit', $role) }}" class="btn btn-warning" style="border-radius: 9px"><i class="fas fa-pen mr-1"></i> Editar</a>
            @endunless
        @endcan
    </div>
@stop

@section('content')
    <div class="row">
        <div class="col-lg-8 mb-3">
            <h5 class="font-weight-bold mb-2">Permisos ({{ $role->permissions->count() }})</h5>
            @forelse ($grupos as $grupo)
                <div class="rl-modulo mb-3" style="height: auto">
                    <div class="rl-modulo-head"><h6><i class="{{ $grupo['icono'] }} mr-1"></i> {{ $grupo['modulo'] }}</h6></div>
                    @foreach ($grupo['permisos'] as $permiso)
                        <div class="rl-permiso" style="cursor: default">
                            <i class="fas fa-check-circle rl-si mt-1"></i>
                            <span>
                                <span class="t">{{ $permiso['etiqueta'] }}</span>
                                <span class="d d-block">{{ $permiso['descripcion'] }}</span>
                            </span>
                        </div>
                    @endforeach
                </div>
            @empty
                <div class="rl-panel rl-muted">Este rol no tiene permisos: sus usuarios no pueden abrir ninguna pantalla.</div>
            @endforelse
        </div>

        <div class="col-lg-4 mb-3">
            <h5 class="font-weight-bold mb-2">Usuarios ({{ $role->users->count() }})</h5>
            <div class="rl-panel p-0">
                @forelse ($role->users as $usuario)
                    <div class="rl-permiso" style="cursor: default">
                        <i class="fas fa-user-circle rl-muted mt-1"></i>
                        <span>
                            <span class="t">{{ $usuario->name }}</span>
                            <span class="d d-block">{{ $usuario->email }}</span>
                        </span>
                    </div>
                @empty
                    <div class="p-3 rl-muted">Ningún usuario tiene este rol.</div>
                @endforelse
            </div>
        </div>
    </div>
@stop

@section('css')
    @include('admin.users.roles.estilos')
@stop
