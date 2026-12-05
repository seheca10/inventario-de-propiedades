@extends('adminlte::page')

@section('title', 'Registro del sistema')

@section('content_header')
    <div class="rs-head">
        <div>
            <h1><i class="fas fa-stream mr-2" style="color: var(--rs-acento)"></i>Registro del sistema</h1>
            <p>Errores, cambios en los datos y accesos. Solo lo ve el Super Administrador. Se conservan {{ config('registros.dias') }} días.</p>
        </div>
    </div>
@stop

@section('content')
    @php
        $tipos = ['error' => ['Errores', 'fas fa-bug'], 'actividad' => ['Actividad', 'fas fa-pen'], 'acceso' => ['Accesos', 'fas fa-sign-in-alt']];
        $hayFiltros = collect($filtros)->filter()->isNotEmpty();
    @endphp

    {{-- Resumen --}}
    <div class="rs-kpis">
        <a href="{{ route('registro-sistema.index', ['tipo' => 'error', 'desde' => now()->subDay()->toDateString()]) }}" class="rs-kpi {{ $resumen['errores24'] ? 'rs-kpi-mal' : 'rs-kpi-bien' }}">
            <span class="n">{{ $resumen['errores24'] }}</span><span class="l">Errores últimas 24 h</span>
        </a>
        <a href="{{ route('registro-sistema.index', ['tipo' => 'actividad', 'desde' => today()->toDateString()]) }}" class="rs-kpi">
            <span class="n">{{ $resumen['actividadHoy'] }}</span><span class="l">Cambios hoy</span>
        </a>
        <div class="rs-kpi"><span class="n">{{ $resumen['usuariosHoy'] }}</span><span class="l">Usuarios activos hoy</span></div>
        <a href="{{ route('registro-sistema.index', ['q' => 'login.', 'tipo' => 'acceso']) }}" class="rs-kpi {{ $resumen['fallidos24'] ? 'rs-kpi-alerta' : '' }}">
            <span class="n">{{ $resumen['fallidos24'] }}</span><span class="l">Logins fallidos 24 h</span>
        </a>
    </div>

    {{-- Filtros --}}
    <form method="GET" class="rs-filtros">
        <div class="rs-tipos">
            <a href="{{ route('registro-sistema.index', array_merge($filtros, ['tipo' => null])) }}" class="{{ empty($filtros['tipo']) ? 'activo' : '' }}">Todo</a>
            @foreach ($tipos as $clave => [$texto, $icono])
                <a href="{{ route('registro-sistema.index', array_merge($filtros, ['tipo' => $clave])) }}" class="{{ ($filtros['tipo'] ?? null) === $clave ? 'activo' : '' }}"><i class="{{ $icono }} mr-1"></i>{{ $texto }}</a>
            @endforeach
        </div>
        <input type="hidden" name="tipo" value="{{ $filtros['tipo'] ?? '' }}">
        <div class="rs-campos">
            <input type="search" name="q" value="{{ $filtros['q'] ?? '' }}" class="form-control" placeholder="Buscar texto, evento, excepción, URL…">
            <select name="usuario" class="form-control">
                <option value="">Todos los usuarios</option>
                @foreach ($usuarios as $u)
                    <option value="{{ $u->id }}" @selected(($filtros['usuario'] ?? null) == $u->id)>{{ $u->name }}</option>
                @endforeach
            </select>
            <select name="nivel" class="form-control">
                <option value="">Todos los niveles</option>
                @foreach ($niveles as $n)
                    <option value="{{ $n }}" @selected(($filtros['nivel'] ?? null) === $n)>{{ ucfirst($n) }}</option>
                @endforeach
            </select>
            <input type="date" name="desde" value="{{ $filtros['desde'] ?? '' }}" class="form-control" title="Desde">
            <input type="date" name="hasta" value="{{ $filtros['hasta'] ?? '' }}" class="form-control" title="Hasta">
            <button class="btn btn-primary"><i class="fas fa-filter mr-1"></i> Filtrar</button>
            @if ($hayFiltros)
                <a href="{{ route('registro-sistema.index') }}" class="btn btn-outline-secondary">Limpiar</a>
            @endif
        </div>
    </form>

    <div class="rs-meta">{{ number_format($registros->total(), 0, ',', '.') }} {{ $registros->total() === 1 ? 'entrada' : 'entradas' }}</div>

    {{-- Entradas --}}
    <div class="rs-lista">
        @forelse ($registros as $r)
            <details class="rs-item rs-{{ $r->tipo }} rs-nivel-{{ $r->nivel }}">
                <summary>
                    <span class="rs-hora" title="{{ $r->created_at->format('Y-m-d H:i:s') }}">
                        {{ $r->created_at->isToday() ? $r->created_at->format('H:i:s') : $r->created_at->format('d/m H:i') }}
                    </span>
                    <span class="rs-badge">{{ $tipos[$r->tipo][0] ?? $r->tipo }}</span>
                    <span class="rs-texto">
                        <span class="rs-desc">{{ $r->descripcion }}</span>
                        <span class="rs-sub">
                            <i class="fas fa-user mr-1"></i>{{ $r->user_name ?? 'Sin sesión' }}
                            · <code>{{ $r->evento }}</code>
                            @if ($r->huella && ($repeticiones[$r->huella] ?? 0) > 1)
                                · <span class="rs-repite" title="Veces en los últimos 7 días">×{{ $repeticiones[$r->huella] }} en 7 días</span>
                            @endif
                        </span>
                    </span>
                    <span class="rs-nivel">{{ $r->nivel }}</span>
                </summary>

                <div class="rs-detalle">
                    @if ($r->excepcion)
                        <div class="rs-bloque">
                            <div class="rs-etq">Excepción</div>
                            <div><strong>{{ $r->excepcion }}</strong></div>
                            <div class="rs-mono">{{ $r->archivo }}:{{ $r->linea }}</div>
                        </div>
                    @endif

                    @if (! empty($r->propiedades['cambios']))
                        <div class="rs-bloque">
                            <div class="rs-etq">Cambios</div>
                            <table class="rs-cambios">
                                @foreach ($r->propiedades['cambios'] as $campo => $c)
                                    <tr>
                                        <td class="rs-mono">{{ $campo }}</td>
                                        <td class="rs-antes">{{ is_scalar($c['antes'] ?? null) ? $c['antes'] : json_encode($c['antes'] ?? null) }}</td>
                                        <td><i class="fas fa-arrow-right rs-muted"></i></td>
                                        <td class="rs-despues">{{ is_scalar($c['despues'] ?? null) ? $c['despues'] : json_encode($c['despues'] ?? null) }}</td>
                                    </tr>
                                @endforeach
                            </table>
                        </div>
                    @endif

                    @php $otros = collect($r->propiedades ?? [])->except('cambios'); @endphp
                    @if ($otros->isNotEmpty())
                        <div class="rs-bloque">
                            <div class="rs-etq">Datos</div>
                            <pre class="rs-pre">{{ json_encode($otros, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) }}</pre>
                        </div>
                    @endif

                    <div class="rs-bloque rs-peticion">
                        @if ($r->url)<div><span class="rs-etq">Petición</span> <span class="rs-mono">{{ $r->metodo }} {{ $r->url }}</span></div>@endif
                        @if ($r->ip)<div><span class="rs-etq">IP</span> {{ $r->ip }}</div>@endif
                        @if ($r->user_agent)<div><span class="rs-etq">Navegador</span> <span class="rs-muted">{{ $r->user_agent }}</span></div>@endif
                        @if ($r->subject_type)<div><span class="rs-etq">Registro</span> <span class="rs-mono">{{ class_basename($r->subject_type) }} #{{ $r->subject_id }}</span></div>@endif
                        <div><span class="rs-etq">Fecha</span> {{ $r->created_at->format('Y-m-d H:i:s') }}</div>
                    </div>

                    @if ($r->traza)
                        <details class="rs-bloque">
                            <summary class="rs-etq" style="cursor: pointer">Traza completa</summary>
                            <pre class="rs-pre">{{ $r->traza }}</pre>
                        </details>
                    @endif
                </div>
            </details>
        @empty
            <div class="rs-vacio">
                <i class="fas fa-check-circle fa-2x mb-2"></i>
                <div>{{ $hayFiltros ? 'Nada coincide con los filtros.' : 'Todavía no hay entradas en el registro.' }}</div>
            </div>
        @endforelse
    </div>

    <div class="mt-3">{{ $registros->links() }}</div>
@stop

@section('css')
<style>
    :root {
        --rs-texto: #1F2430; --rs-suave: #6B7280; --rs-borde: rgba(17, 24, 39, .10); --rs-fondo: rgba(17, 24, 39, .04);
        --rs-tarjeta: #FFFFFF; --rs-acento: #2563EB; --rs-verde: #15803D; --rs-ambar: #B45309; --rs-rojo: #B91C1C; --rs-violeta: #6D28D9;
    }
    .dark-mode {
        --rs-texto: #F3F4F6; --rs-suave: #A7AEBB; --rs-borde: rgba(255, 255, 255, .09); --rs-fondo: rgba(255, 255, 255, .045);
        --rs-tarjeta: #343A40; --rs-acento: #5AA9FF; --rs-verde: #4ADE80; --rs-ambar: #FBBF24; --rs-rojo: #F87171; --rs-violeta: #A78BFA;
    }
    .rs-head h1 { margin: 0; font-size: 1.6rem; font-weight: 700; }
    .rs-head p { margin: 2px 0 0; color: var(--rs-suave); font-size: .9rem; }
    .rs-muted { color: var(--rs-suave); }

    .rs-kpis { display: grid; grid-template-columns: repeat(4, 1fr); gap: 12px; margin-bottom: 1rem; }
    .rs-kpi { display: flex; flex-direction: column; padding: 14px 16px; border-radius: 12px; background: var(--rs-tarjeta); border: 1px solid var(--rs-borde); color: inherit !important; text-decoration: none !important; }
    .rs-kpi .n { font-size: 1.8rem; font-weight: 800; line-height: 1; }
    .rs-kpi .l { font-size: .8rem; color: var(--rs-suave); margin-top: 6px; }
    .rs-kpi-mal { border-color: var(--rs-rojo); } .rs-kpi-mal .n { color: var(--rs-rojo); }
    .rs-kpi-bien .n { color: var(--rs-verde); }
    .rs-kpi-alerta .n { color: var(--rs-ambar); }

    .rs-filtros { padding: 12px; border-radius: 12px; background: var(--rs-tarjeta); border: 1px solid var(--rs-borde); margin-bottom: .75rem; }
    .rs-tipos { display: flex; flex-wrap: wrap; gap: 4px; margin-bottom: 10px; }
    .rs-tipos a { padding: 6px 12px; border-radius: 8px; color: var(--rs-suave); font-weight: 600; font-size: .88rem; text-decoration: none; }
    .rs-tipos a.activo { background: var(--rs-fondo); color: var(--rs-texto); border: 1px solid var(--rs-borde); }
    .rs-campos { display: grid; grid-template-columns: 2fr 1.2fr 1fr 1fr 1fr auto auto; gap: 8px; }
    .rs-meta { font-size: .8rem; color: var(--rs-suave); margin: 0 0 6px 2px; }

    .rs-lista { display: flex; flex-direction: column; gap: 6px; }
    .rs-item { border-radius: 10px; background: var(--rs-tarjeta); border: 1px solid var(--rs-borde); border-left: 4px solid var(--rs-borde); }
    .rs-item.rs-error { border-left-color: var(--rs-rojo); }
    .rs-item.rs-actividad { border-left-color: var(--rs-acento); }
    .rs-item.rs-acceso { border-left-color: var(--rs-violeta); }
    .rs-item.rs-nivel-warning { border-left-color: var(--rs-ambar); }
    .rs-item > summary { display: grid; grid-template-columns: 78px 84px 1fr auto; gap: 10px; align-items: center; padding: 10px 14px; cursor: pointer; list-style: none; }
    .rs-item > summary::-webkit-details-marker { display: none; }
    .rs-item[open] > summary { border-bottom: 1px solid var(--rs-borde); }
    .rs-hora { font-variant-numeric: tabular-nums; font-size: .85rem; color: var(--rs-suave); }
    .rs-badge { font-size: .7rem; font-weight: 700; text-transform: uppercase; letter-spacing: .05em; text-align: center; padding: 3px 6px; border-radius: 999px; background: var(--rs-fondo); }
    .rs-error .rs-badge { color: var(--rs-rojo); } .rs-actividad .rs-badge { color: var(--rs-acento); } .rs-acceso .rs-badge { color: var(--rs-violeta); }
    .rs-texto { min-width: 0; }
    .rs-desc { display: block; font-weight: 600; color: var(--rs-texto); overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
    .rs-item[open] .rs-desc { white-space: normal; }
    .rs-sub { display: block; font-size: .78rem; color: var(--rs-suave); }
    .rs-sub code { color: var(--rs-suave); background: transparent; padding: 0; font-size: .75rem; }
    .rs-repite { color: var(--rs-rojo); font-weight: 700; }
    .rs-nivel { font-size: .72rem; text-transform: uppercase; color: var(--rs-suave); }
    .rs-nivel-error .rs-nivel, .rs-nivel-critical .rs-nivel, .rs-nivel-alert .rs-nivel, .rs-nivel-emergency .rs-nivel { color: var(--rs-rojo); font-weight: 700; }
    .rs-nivel-warning .rs-nivel { color: var(--rs-ambar); font-weight: 700; }

    .rs-detalle { padding: 12px 14px; display: flex; flex-direction: column; gap: 12px; font-size: .88rem; }
    .rs-etq { font-size: .68rem; font-weight: 700; text-transform: uppercase; letter-spacing: .08em; color: var(--rs-suave); margin-right: 6px; }
    .rs-mono { font-family: SFMono-Regular, Consolas, monospace; font-size: .8rem; word-break: break-all; }
    .rs-pre { margin: 6px 0 0; padding: 10px; border-radius: 8px; background: var(--rs-fondo); color: var(--rs-texto); font-size: .75rem; max-height: 340px; overflow: auto; white-space: pre-wrap; word-break: break-all; }
    .rs-cambios { margin-top: 4px; border-collapse: collapse; }
    .rs-cambios td { padding: 3px 10px 3px 0; vertical-align: top; word-break: break-word; }
    .rs-antes { color: var(--rs-rojo); text-decoration: line-through; }
    .rs-despues { color: var(--rs-verde); }
    .rs-peticion > div { margin-bottom: 2px; }
    .rs-vacio { text-align: center; padding: 50px 20px; color: var(--rs-suave); border-radius: 12px; border: 1px dashed var(--rs-borde); }

    @media (max-width: 991px) { .rs-campos { grid-template-columns: 1fr 1fr; } .rs-campos input[type=search] { grid-column: 1 / -1; } }
    @media (max-width: 575px) {
        .rs-kpis { grid-template-columns: repeat(2, 1fr); }
        .rs-item > summary { grid-template-columns: 1fr auto; }
        .rs-hora { order: 1; } .rs-nivel { order: 2; } .rs-texto { order: 3; grid-column: 1 / -1; } .rs-badge { display: none; }
    }
</style>
@stop
