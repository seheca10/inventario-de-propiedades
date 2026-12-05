@extends('adminlte::page')

@section('title', 'Roles y permisos')

@section('content_header')
    <div class="rl-head">
        <div>
            <h1><i class="fas fa-user-shield mr-2" style="color: var(--rl-acento)"></i>Roles y permisos</h1>
            <p>Cada rol agrupa los permisos que tienen sus usuarios. Un usuario tiene un rol.</p>
        </div>
        @can('roles.create')
            <a href="{{ route('roles.create') }}" class="btn btn-primary px-3" style="border-radius: 9px">
                <i class="fas fa-plus mr-1"></i> Nuevo rol
            </a>
        @endcan
    </div>
@stop

@section('content')
    @foreach (['success' => 'alert-success', 'danger' => 'alert-danger', 'warning' => 'alert-warning'] as $key => $class)
        @if ($message = Session::get($key))
            <div class="alert {{ $class }} alert-dismissible fade show rl-alert" role="alert">
                {{ $message }}
                <button type="button" class="close" data-dismiss="alert">&times;</button>
            </div>
        @endif
    @endforeach

    <div class="rl-tabs" role="tablist">
        <button type="button" class="activo" data-tab="roles"><i class="fas fa-id-badge mr-1"></i> Roles ({{ $roles->count() }})</button>
        <button type="button" data-tab="matriz"><i class="fas fa-th mr-1"></i> Permisos por rol</button>
    </div>

    {{-- ROLES --}}
    <div data-panel="roles">
        <div class="rl-grid">
            @foreach ($roles as $role)
                @php
                    $nombresRol = $role->permissions->pluck('name')->all();
                    $esAdmin = $role->name === \App\Support\CatalogoPermisos::SUPER_ADMIN;
                    $esSistema = in_array($role->name, \App\Support\CatalogoPermisos::ROLES_SISTEMA, true);
                    $porcentaje = $totalPermisos ? round(count($nombresRol) * 100 / $totalPermisos) : 0;
                @endphp
                <div class="rl-card">
                    <div class="rl-card-top">
                        <div class="rl-nombre">{{ $role->name }}</div>
                        @if ($esAdmin)
                            <span class="rl-tag rl-tag-admin" title="Acceso total a todo, incluido el registro del sistema. No se edita.">Acceso total</span>
                        @elseif ($esSistema)
                            <span class="rl-tag" title="El sistema usa este rol por nombre: no se puede renombrar ni eliminar">Sistema</span>
                        @endif
                    </div>

                    <div class="rl-datos">
                        <span><i class="fas fa-users mr-1"></i><strong>{{ $role->users_count }}</strong> {{ $role->users_count === 1 ? 'usuario' : 'usuarios' }}</span>
                        <span><i class="fas fa-key mr-1"></i><strong>{{ count($nombresRol) }}</strong> de {{ $totalPermisos }} permisos</span>
                    </div>
                    <div class="rl-barra"><span style="width: {{ $porcentaje }}%"></span></div>

                    <div class="rl-modulos">
                        @php $alguno = false; @endphp
                        @foreach ($grupos as $grupo)
                            @php $n = collect($grupo['permisos'])->whereIn('nombre', $nombresRol)->count(); @endphp
                            @if ($n > 0)
                                @php $alguno = true; @endphp
                                <span class="rl-chip" title="{{ $n }} de {{ count($grupo['permisos']) }} permisos">
                                    <i class="{{ $grupo['icono'] }} mr-1"></i>{{ $grupo['modulo'] }}
                                    @if ($n < count($grupo['permisos'])) <span class="rl-muted">· {{ $n }}/{{ count($grupo['permisos']) }}</span> @endif
                                </span>
                            @endif
                        @endforeach
                        @unless ($alguno)
                            <span class="rl-muted small font-italic">Sin permisos asignados</span>
                        @endunless
                    </div>

                    <div class="rl-acciones">
                        @can('roles.show')
                            <a href="{{ route('roles.show', $role) }}" class="btn btn-sm btn-outline-info"><i class="fas fa-eye mr-1"></i> Ver</a>
                        @endcan
                        @can('roles.edit')
                            @unless ($esAdmin)
                                <a href="{{ route('roles.edit', $role) }}" class="btn btn-sm btn-outline-warning"><i class="fas fa-pen mr-1"></i> Editar</a>
                            @endunless
                        @endcan
                        @can('roles.delete')
                            @if (! $esSistema)
                                @if ($role->users_count > 0)
                                    <button type="button" class="btn btn-sm btn-outline-danger ml-auto" disabled
                                            title="Lo tienen {{ $role->users_count }} usuario(s): cámbieles el rol primero">
                                        <i class="fas fa-trash-alt"></i>
                                    </button>
                                @else
                                    <form action="{{ route('roles.destroy', $role) }}" method="POST" class="ml-auto"
                                          onsubmit="return confirm('¿Eliminar el rol «{{ addslashes($role->name) }}»?')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn btn-sm btn-outline-danger" title="Eliminar"><i class="fas fa-trash-alt"></i></button>
                                    </form>
                                @endif
                            @endif
                        @endcan
                    </div>
                </div>
            @endforeach
        </div>
    </div>

    {{-- MATRIZ: permisos (filas) x roles (columnas). Solo lectura; se cambia editando el rol. --}}
    <div data-panel="matriz" hidden>
        <p class="rl-muted small mb-2">
            <i class="fas fa-info-circle mr-1"></i>
            Los permisos los define el sistema (cada uno protege pantallas concretas). Para cambiar qué tiene un rol, edítalo.
        </p>
        <div class="rl-matriz-wrap">
            <table class="rl-matriz">
                <thead>
                    <tr>
                        <th>Permiso</th>
                        @foreach ($roles as $role)
                            <th>{{ $role->name }}</th>
                        @endforeach
                    </tr>
                </thead>
                <tbody>
                    @foreach ($grupos as $grupo)
                        <tr class="rl-fila-modulo">
                            <td colspan="{{ $roles->count() + 1 }}"><i class="{{ $grupo['icono'] }} mr-1"></i> {{ $grupo['modulo'] }}</td>
                        </tr>
                        @foreach ($grupo['permisos'] as $permiso)
                            <tr>
                                <td>
                                    <div class="font-weight-bold">{{ $permiso['etiqueta'] }}</div>
                                    <div class="rl-muted small">{{ $permiso['descripcion'] }}</div>
                                    <code>{{ $permiso['nombre'] }}</code>
                                </td>
                                @foreach ($roles as $role)
                                    <td class="c">
                                        @if ($role->permissions->contains('name', $permiso['nombre']))
                                            <i class="fas fa-check-circle rl-si" title="{{ $role->name }}: sí"></i>
                                        @else
                                            <i class="fas fa-minus rl-no" title="{{ $role->name }}: no"></i>
                                        @endif
                                    </td>
                                @endforeach
                            </tr>
                        @endforeach
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
@stop

@section('css')
    @include('admin.users.roles.estilos')
@stop

@section('js')
    <script>
        document.querySelectorAll('.rl-tabs button').forEach(function (boton) {
            boton.addEventListener('click', function () {
                document.querySelectorAll('.rl-tabs button').forEach(b => b.classList.toggle('activo', b === boton));
                document.querySelectorAll('[data-panel]').forEach(p => p.hidden = p.dataset.panel !== boton.dataset.tab);
            });
        });
    </script>
@stop
