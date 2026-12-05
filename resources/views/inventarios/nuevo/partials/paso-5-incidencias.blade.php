{{--
    Resumen de incidencias antes de guardar (spec sprint 7). Por cada una: crear
    PQRS (por defecto), descartar con motivo o decidir después. Las ya
    convertidas se muestran con su radicado y no se pueden cambiar.
--}}
@php
    $lista = collect($incidencias);
    $abiertas = $lista->where('status', '!=', 'converted');
    $convertidas = $lista->where('status', 'converted');
    $puedeDecidir = $this->puedeDecidirIncidencias();
    $decisiones = \App\Services\Inventarios\InventoryIncidentForm::DECISIONS;
    $pagadores = \App\Models\PqrsTicket::COST_BEARERS;
@endphp

<section class="ui-content-view">
    <header class="ui-view-header">
        <div>
            <h2>Incidencias encontradas</h2>
            <p>
                @if ($lista->isEmpty())
                    No se reportaron daños en este inventario.
                @else
                    Se {{ $lista->count() === 1 ? 'detectó 1 incidencia' : 'detectaron ' . $lista->count() . ' incidencias' }}.
                    Decide qué hacer con cada una antes de guardar.
                @endif
            </p>
        </div>
        <span class="ui-counter-badge">Paso 5 de 5</span>
    </header>

    @unless ($puedeDecidir)
        <div class="ui-alert-notice mb-3">
            <i class="fas fa-info-circle text-primary"></i>
            No tienes permiso para crear PQRS ni descartar incidencias: quedarán pendientes para que alguien del equipo las revise.
        </div>
    @endunless

    @if ($lista->isEmpty())
        <div class="ui-surface-card text-center text-muted">
            <i class="fas fa-check-circle fa-2x text-success mb-2"></i>
            <p class="mb-0">Si encuentras algo, vuelve a la inspección y usa "Reportar daño". Los ítems en "Malo" se sugieren solos.</p>
        </div>
    @endif

    @foreach ($abiertas as $uuid => $inc)
        @php
            $base = "incidencias.{$uuid}";
            $completa = filled($inc['description']) && filled($inc['category']) && filled($inc['issue_type']);
        @endphp
        <div class="ui-surface-card mb-3 @if($errors->has($base . '.*')) border border-danger @endif" wire:key="resumen-{{ $uuid }}">
            <div class="d-flex justify-content-between align-items-start flex-wrap" style="gap: .5rem;">
                <div>
                    <span class="badge {{ $inc['origin'] === 'suggested' ? 'badge-danger' : 'badge-warning' }}">
                        {{ $inc['origin'] === 'suggested' ? 'Sugerida (Malo)' : 'Reportada a mano' }}
                    </span>
                    <strong class="ml-1">{{ $inc['item_label'] ? $inc['section_title'] . ' › ' . $inc['item_label'] : $inc['section_title'] }}</strong>
                    @if ($inc['item_condition'])
                        <small class="text-muted">· estado {{ $inc['item_condition'] }}</small>
                    @endif
                    <p class="mb-1 mt-1 {{ filled($inc['description']) ? '' : 'text-muted' }}">
                        {{ filled($inc['description']) ? $inc['description'] : 'Sin descripción todavía.' }}
                    </p>
                    <small class="text-muted">
                        {{ $inc['category'] ?: 'Sin categoría' }}{{ $inc['issue_type'] ? ' › ' . $inc['issue_type'] : '' }}
                        · Costo a cargo del {{ mb_strtolower($pagadores[$inc['cost_bearer']] ?? 'propietario') }}
                        · {{ count($inc['photos']) }} {{ count($inc['photos']) === 1 ? 'foto' : 'fotos' }}
                    </small>
                </div>
                <button type="button" class="ui-btn ui-btn-outline" wire:click="editarIncidencia('{{ $uuid }}')">
                    <i class="fas fa-pen"></i> {{ $completa ? 'Editar' : 'Completar' }}
                </button>
            </div>

            <div class="d-flex flex-wrap mt-2" style="gap: 1rem;">
                @foreach ($decisiones as $valor => $etiqueta)
                    <label class="mb-0" style="cursor: pointer;">
                        <input type="radio" wire:model.live="{{ $base }}.decision" value="{{ $valor }}" @disabled(! $puedeDecidir && $valor !== 'later')>
                        {{ $etiqueta }}
                    </label>
                @endforeach
            </div>

            @if (($inc['decision'] ?? null) === 'dismiss')
                <div class="ui-field-group mt-2 mb-0">
                    <input type="text" class="ui-input @error($base . '.dismissal_reason') is-invalid @enderror" maxlength="255"
                           wire:model="{{ $base }}.dismissal_reason" placeholder="Motivo: desgaste normal, ya reportado en PQRS-2026-000041...">
                </div>
            @endif

            @foreach (['decision', 'description', 'category', 'issue_type', 'priority', 'dismissal_reason'] as $campo)
                @error("{$base}.{$campo}") <span class="ui-error-text d-block">{{ $message }}</span> @enderror
            @endforeach
        </div>
    @endforeach

    @if ($convertidas->isNotEmpty())
        <div class="ui-surface-card mb-3">
            <h6 class="mb-2"><i class="fas fa-ticket-alt mr-1 text-success"></i> Ya convertidas en PQRS</h6>
            @foreach ($convertidas as $inc)
                <div class="small">
                    <strong>{{ $inc['ticket_number'] ?? 'PQRS' }}</strong> ·
                    {{ $inc['item_label'] ? $inc['section_title'] . ' › ' . $inc['item_label'] : $inc['section_title'] }}
                    — {{ str($inc['description'])->limit(80) }}
                </div>
            @endforeach
        </div>
    @endif

    @include('inventarios.nuevo.partials.incidencia-modal')

    <footer class="ui-actions-footer">
        <button type="button" class="ui-btn ui-btn-outline" wire:click="irAPaso(4)">
            <i class="fas fa-arrow-left"></i> Residentes
        </button>
        <button type="button" class="ui-btn ui-btn-success" wire:click="guardarInventario" wire:loading.attr="disabled" wire:target="guardarInventario">
            <span wire:loading.remove wire:target="guardarInventario">
                <i class="fas fa-save"></i> {{ $inventarioId ? 'Guardar cambios' : 'Guardar inventario completo' }}
            </span>
            <span wire:loading wire:target="guardarInventario">
                <i class="fas fa-circle-notch fa-spin"></i> Guardando...
            </span>
        </button>
    </footer>

    @if ($errors->any())
        <div class="ui-alert-notice mt-3">
            <i class="fas fa-exclamation-circle text-danger"></i>
            Hay {{ $errors->count() }} {{ $errors->count() === 1 ? 'dato' : 'datos' }} por revisar. Están marcados en rojo.
        </div>
    @endif
</section>
