@extends('adminlte::page')

@php
    $editando = $role->exists;
    $esSistema = $editando && in_array($role->name, \App\Support\CatalogoPermisos::ROLES_SISTEMA, true);
    $marcados = old('permisos', $asignados);
@endphp

@section('title', $editando ? "Editar rol {$role->name}" : 'Nuevo rol')

@section('content_header')
    <div class="rl-head">
        <div>
            <a href="{{ route('roles.index') }}" class="rl-muted small"><i class="fas fa-arrow-left mr-1"></i> Roles y permisos</a>
            <h1 class="mt-1">{{ $editando ? "Editar rol: {$role->name}" : 'Nuevo rol' }}</h1>
        </div>
    </div>
@stop

@section('content')
    @if ($errors->any())
        <div class="alert alert-danger rl-alert">
            @foreach ($errors->all() as $error)
                <div>{{ $error }}</div>
            @endforeach
        </div>
    @endif

    <form action="{{ $editando ? route('roles.update', $role) : route('roles.store') }}" method="POST" id="formRol">
        @csrf
        @if ($editando) @method('PUT') @endif

        <div class="rl-panel">
            <label for="name" class="font-weight-bold mb-1">Nombre del rol</label>
            @if ($esSistema)
                <input type="text" id="name" class="form-control" value="{{ $role->name }}" disabled>
                <small class="rl-muted">Es un rol del sistema: el nombre no se puede cambiar, sus permisos sí.</small>
            @else
                <input type="text" id="name" name="name" class="form-control @error('name') is-invalid @enderror"
                       value="{{ old('name', $role->name) }}" maxlength="60" required autofocus
                       placeholder="Ej. Coordinador de mantenimiento">
            @endif
        </div>

        <div class="d-flex flex-wrap justify-content-between align-items-center mb-2" style="gap: 8px">
            <h5 class="mb-0 font-weight-bold">Permisos</h5>
            <div>
                <button type="button" class="btn btn-sm btn-outline-secondary" data-todos="1">Marcar todos</button>
                <button type="button" class="btn btn-sm btn-outline-secondary" data-todos="0">Quitar todos</button>
            </div>
        </div>

        <div class="row">
            @foreach ($grupos as $i => $grupo)
                <div class="col-lg-6 mb-3">
                    <div class="rl-modulo" data-modulo>
                        <div class="rl-modulo-head">
                            <h6><i class="{{ $grupo['icono'] }} mr-1"></i> {{ $grupo['modulo'] }}</h6>
                            <label><input type="checkbox" class="mr-1" data-marcar-modulo> Todo el módulo</label>
                        </div>
                        @foreach ($grupo['permisos'] as $permiso)
                            <label class="rl-permiso">
                                <input type="checkbox" name="permisos[]" value="{{ $permiso['nombre'] }}"
                                       @checked(in_array($permiso['nombre'], $marcados, true))>
                                <span>
                                    <span class="t">{{ $permiso['etiqueta'] }}</span>
                                    <span class="d d-block">{{ $permiso['descripcion'] }}</span>
                                    <code>{{ $permiso['nombre'] }}</code>
                                </span>
                            </label>
                        @endforeach
                    </div>
                </div>
            @endforeach
        </div>

        <div class="rl-barra-guardar">
            <span class="rl-muted"><strong id="contador">0</strong> permisos seleccionados</span>
            <div class="d-flex" style="gap: 8px">
                <a href="{{ route('roles.index') }}" class="btn btn-outline-secondary">Cancelar</a>
                <button type="submit" class="btn btn-primary px-4">
                    <i class="fas fa-save mr-1"></i> {{ $editando ? 'Guardar cambios' : 'Crear rol' }}
                </button>
            </div>
        </div>
    </form>
@stop

@section('css')
    @include('admin.users.roles.estilos')
@stop

@section('js')
    <script>
        (function () {
            const form = document.getElementById('formRol');
            const permisos = () => form.querySelectorAll('input[name="permisos[]"]');

            function refrescar() {
                document.getElementById('contador').textContent = [...permisos()].filter(c => c.checked).length;
                form.querySelectorAll('[data-modulo]').forEach(function (modulo) {
                    const casillas = [...modulo.querySelectorAll('input[name="permisos[]"]')];
                    const marcadas = casillas.filter(c => c.checked).length;
                    const todo = modulo.querySelector('[data-marcar-modulo]');
                    todo.checked = marcadas === casillas.length;
                    todo.indeterminate = marcadas > 0 && marcadas < casillas.length;
                });
            }

            form.addEventListener('change', function (e) {
                if (e.target.matches('[data-marcar-modulo]')) {
                    e.target.closest('[data-modulo]').querySelectorAll('input[name="permisos[]"]')
                        .forEach(c => c.checked = e.target.checked);
                }
                refrescar();
            });

            document.querySelectorAll('[data-todos]').forEach(function (boton) {
                boton.addEventListener('click', function () {
                    permisos().forEach(c => c.checked = boton.dataset.todos === '1');
                    refrescar();
                });
            });

            refrescar();
        })();
    </script>
@stop
