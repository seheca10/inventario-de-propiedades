<div class="ui-app-wrapper"
     data-inventario-form
     data-borrador-id="{{ $borradorId }}"
     data-ultimo-guardado="{{ $ultimoGuardado }}"
     @if($borradorId) wire:poll.20s.keep-alive="autoguardar" @endif>

    {{-- Sin conexión: lo digitado se conserva en este dispositivo y se sincroniza al volver. --}}
    <div wire:offline class="ui-alert-notice mb-3" role="status">
        <i class="fas fa-wifi text-danger"></i>
        <strong>Sin conexión.</strong> Puedes seguir diligenciando: tus cambios se guardan en este dispositivo y se enviarán al recuperar la conexión. Las fotos necesitan conexión.
    </div>

    @if($borradorId)
        <div class="ui-autosave-status" aria-live="polite">
            <i class="fas fa-cloud-upload-alt"></i>
            @if($ultimoGuardado)
                Progreso guardado {{ \Illuminate\Support\Carbon::parse($ultimoGuardado)->diffForHumans() }}
            @else
                Guardando progreso...
            @endif
            <span wire:loading wire:target="autoguardar"> · guardando...</span>
        </div>
    @endif

    <!-- Stepper -->
    <nav class="ui-stepper-panel">
        <div class="ui-stepper-track">
            @unless($inventarioId)
                <button type="button" class="ui-step-btn {{ $paso == 1 ? 'is-active' : '' }} {{ $paso > 1 ? 'is-done' : '' }}" disabled>
                    <div class="ui-step-indicator">
                        @if($paso > 1) <i class="fas fa-check"></i> @else <span>1</span> @endif
                    </div>
                    <div class="ui-step-meta">
                        <span class="ui-step-title">Plantilla</span>
                        <span class="ui-step-subtitle">Distribución base</span>
                    </div>
                </button>
                <div class="ui-stepper-divider {{ $paso >= 2 ? 'is-filled' : '' }}"></div>
            @endunless

            <button type="button" wire:click="irAPaso(2)" class="ui-step-btn {{ $paso == 2 ? 'is-active' : '' }} {{ $paso > 2 ? 'is-done' : '' }}" @if($paso < 2) disabled @endif>
                <div class="ui-step-indicator">
                    @if($paso > 2) <i class="fas fa-check"></i> @else <span>{{ $inventarioId ? 1 : 2 }}</span> @endif
                </div>
                <div class="ui-step-meta">
                    <span class="ui-step-title">Datos básicos</span>
                    <span class="ui-step-subtitle">Inmueble y contrato</span>
                </div>
            </button>

            <div class="ui-stepper-divider {{ $paso >= 3 ? 'is-filled' : '' }}"></div>

            <button type="button" wire:click="irAPaso(3)" class="ui-step-btn {{ $paso == 3 ? 'is-active' : '' }} {{ $paso > 3 ? 'is-done' : '' }}" @if($paso < 2) disabled @endif>
                <div class="ui-step-indicator">
                    @if($paso > 3) <i class="fas fa-check"></i> @else <span>{{ $inventarioId ? 2 : 3 }}</span> @endif
                </div>
                <div class="ui-step-meta">
                    <span class="ui-step-title">Inspección</span>
                    <span class="ui-step-subtitle">Revisión de áreas</span>
                </div>
            </button>

            <div class="ui-stepper-divider {{ $paso >= 4 ? 'is-filled' : '' }}"></div>

            <button type="button" wire:click="irAPaso(4)" class="ui-step-btn {{ $paso == 4 ? 'is-active' : '' }} {{ $paso > 4 ? 'is-done' : '' }}" @if($paso < 2) disabled @endif>
                <div class="ui-step-indicator">
                    @if($paso > 4) <i class="fas fa-check"></i> @else <span>{{ $inventarioId ? 3 : 4 }}</span> @endif
                </div>
                <div class="ui-step-meta">
                    <span class="ui-step-title">Residentes</span>
                    <span class="ui-step-subtitle">Personas y vehículos</span>
                </div>
            </button>

            <div class="ui-stepper-divider {{ $paso >= 5 ? 'is-filled' : '' }}"></div>

            <button type="button" wire:click="irAPaso(5)" class="ui-step-btn {{ $paso == 5 ? 'is-active' : '' }}" @if($paso < 2) disabled @endif>
                <div class="ui-step-indicator"><span>{{ $inventarioId ? 4 : 5 }}</span></div>
                <div class="ui-step-meta">
                    <span class="ui-step-title">Incidencias{{ count($incidencias) ? ' (' . count($incidencias) . ')' : '' }}</span>
                    <span class="ui-step-subtitle">Daños y PQRS</span>
                </div>
            </button>
        </div>
    </nav>

    @if($paso == 1)
        <section class="ui-content-view">

            {{-- Inventarios en curso: se retoman desde aquí, también desde otro dispositivo. --}}
            @if($borradores->isNotEmpty())
                <header class="ui-view-header">
                    <div>
                        <h2>Inventarios en curso</h2>
                        <p>Quedaron guardados automáticamente. Continúa donde los dejaste.</p>
                    </div>
                    <span class="ui-counter-badge">{{ $borradores->count() }}</span>
                </header>

                <div class="ui-template-grid mb-4">
                    @foreach($borradores as $borrador)
                        <article class="ui-template-card" wire:key="borrador-{{ $borrador->id }}">
                            <div class="ui-card-topbar">
                                <span class="ui-prop-type"><i class="fas fa-history"></i> Paso {{ $borrador->paso }} de 5</span>
                            </div>
                            <h3 class="ui-card-title">{{ $borrador->resumen }}</h3>
                            <p class="ui-condominio-tag">
                                {{ $borrador->plantilla?->nombre ?? 'Plantilla eliminada' }} · actualizado {{ $borrador->updated_at->diffForHumans() }}
                            </p>
                            <a href="{{ route('inventarios.diligenciar', ['borrador' => $borrador->id]) }}" class="ui-btn ui-btn-select">
                                Continuar
                            </a>
                            <button type="button" class="ui-btn ui-btn-outline mt-2"
                                    wire:click="descartarBorrador({{ $borrador->id }})"
                                    onclick="confirm('¿Descartar este inventario en curso? Se perderá lo diligenciado.') || event.stopImmediatePropagation()">
                                Descartar
                            </button>
                        </article>
                    @endforeach
                </div>
            @endif

            <header class="ui-view-header">
                <div>
                    <h2>Selecciona una plantilla</h2>
                    <p>Elige el modelo con los ambientes que corresponden a esta propiedad.</p>
                </div>
                <span class="ui-counter-badge">{{ $plantillasDisponibles->count() }} disponibles</span>
            </header>

            @if($plantillasDisponibles->isNotEmpty())
                <div class="ui-template-grid">
                    @foreach($plantillasDisponibles as $plantilla)
                        <article class="ui-template-card" wire:key="plantilla-{{ $plantilla->id }}">
                            <div class="ui-card-topbar">
                                <span class="ui-prop-type"><i class="fas fa-building"></i> {{ $plantilla->tipo_de_propiedad }}</span>
                            </div>

                            <h3 class="ui-card-title">{{ $plantilla->nombre }}</h3>

                            <p class="ui-condominio-tag {{ $plantilla->condominio ? '' : 'text-muted' }}">
                                @if($plantilla->condominio)
                                    <i class="fas fa-map-marker-alt"></i> {{ $plantilla->condominio->nombre }}
                                @else
                                    Plantilla genérica
                                @endif
                            </p>

                            <div class="ui-specs-row">
                                <div class="ui-spec-chip"><i class="fas fa-bed"></i><span>{{ $plantilla->numero_habitaciones }} hab</span></div>
                                <div class="ui-spec-chip"><i class="fas fa-bath"></i><span>{{ $plantilla->numero_banos }} baños</span></div>
                            </div>

                            <button type="button" wire:click="seleccionarPlantilla({{ $plantilla->id }})" wire:loading.attr="disabled" class="ui-btn ui-btn-select">
                                Usar esta plantilla
                            </button>
                        </article>
                    @endforeach
                </div>
            @else
                <div class="ui-empty-panel">
                    <div class="ui-empty-icon"><i class="fas fa-folder-plus"></i></div>
                    <h3>No hay plantillas creadas</h3>
                    <p>Necesitas al menos una plantilla de inventario para empezar.</p>
                    @can('templates.create')
                        <a href="{{ route('inventory-templates.create') }}" class="ui-btn ui-btn-primary">
                            <i class="fas fa-plus"></i> Crear plantilla
                        </a>
                    @endcan
                </div>
            @endif
        </section>

    @elseif($paso == 2)
        @include('inventarios.nuevo.partials.paso-2-datos-basicos')

    @elseif($paso == 3)
        @include('inventarios.nuevo.partials.paso-3-inspeccion')

    @elseif($paso == 4)
        @include('inventarios.nuevo.partials.paso-4-residentes')

    @elseif($paso == 5)
        @include('inventarios.nuevo.partials.paso-5-incidencias')
    @endif
</div>

@push('styles')
<style>
    /* ==========================================================
       VARIABLES Y RESET LOCAL
       ========================================================== */
    .ui-app-wrapper {
        --ui-primary: #4f46e5;
        --ui-primary-hover: #4338ca;
        --ui-bg: #f8fafc;
        --ui-surface: #ffffff;
        --ui-text-main: #0f172a;
        --ui-text-muted: #64748b;
        --ui-border: #e2e8f0;
        --ui-radius: 12px;
        --ui-shadow-sm: 0 1px 3px rgba(0,0,0,0.06), 0 1px 2px rgba(0,0,0,0.03);
        --ui-shadow-md: 0 4px 6px -1px rgba(0,0,0,0.08), 0 2px 4px -2px rgba(0,0,0,0.05);
        
        font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, "Helvetica Neue", sans-serif;
        color: var(--ui-text-main);
        background-color: var(--ui-bg);
        padding: 1.5rem 1rem;
        max-width: 1280px;
        margin: 0 auto;
        box-sizing: border-box;
    }

    .ui-app-wrapper *, .ui-app-wrapper *::before, .ui-app-wrapper *::after {
        box-sizing: border-box;
    }

    /* ==========================================================
       ALERTA PERSONALIZADA
       ========================================================== */
    .ui-alert-banner {
        display: flex;
        justify-content: space-between;
        align-items: center;
        background: #ecfdf5;
        border: 1px solid #6ee7b7;
        border-radius: var(--ui-radius);
        padding: 1rem 1.25rem;
        margin-bottom: 1.5rem;
    }
    .ui-alert-content { display: flex; align-items: center; gap: 0.875rem; }
    .ui-alert-icon {
        width: 34px;
        height: 34px;
        border-radius: 50%;
        background: #10b981;
        color: #fff;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 0.9rem;
    }
    .ui-alert-content strong { display: block; font-size: 0.95rem; color: #065f46; }
    .ui-alert-content p { margin: 0; font-size: 0.85rem; color: #047857; }
    .ui-alert-close {
        background: none;
        border: none;
        color: #065f46;
        cursor: pointer;
        font-size: 1.1rem;
    }

    /* ==========================================================
       STEPPER MODERNO
       ========================================================== */
    .ui-stepper-panel {
        background: var(--ui-surface);
        border: 1px solid var(--ui-border);
        border-radius: var(--ui-radius);
        padding: 1rem 1.5rem;
        margin-bottom: 2rem;
        box-shadow: var(--ui-shadow-sm);
    }
    .ui-stepper-track {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 1rem;
    }
    .ui-step-btn {
        display: flex;
        align-items: center;
        gap: 0.875rem;
        background: transparent;
        border: none;
        cursor: pointer;
        text-align: left;
        padding: 0.5rem;
        border-radius: 8px;
        transition: all 0.2s ease;
    }
    .ui-step-btn:disabled { cursor: not-allowed; opacity: 0.5; }
    .ui-step-indicator {
        width: 38px;
        height: 38px;
        border-radius: 50%;
        background: #f1f5f9;
        color: var(--ui-text-muted);
        font-weight: 700;
        font-size: 0.95rem;
        display: flex;
        align-items: center;
        justify-content: center;
        transition: all 0.25s ease;
    }
    .ui-step-title {
        display: block;
        font-size: 0.9rem;
        font-weight: 600;
        color: var(--ui-text-muted);
    }
    .ui-step-subtitle {
        display: block;
        font-size: 0.75rem;
        color: #94a3b8;
    }
    .ui-step-btn.is-active .ui-step-indicator {
        background: var(--ui-primary);
        color: #fff;
        box-shadow: 0 0 0 4px rgba(79, 70, 229, 0.15);
    }
    .ui-step-btn.is-active .ui-step-title { color: var(--ui-primary); font-weight: 700; }
    .ui-step-btn.is-done .ui-step-indicator { background: #10b981; color: #fff; }
    .ui-step-btn.is-done .ui-step-title { color: var(--ui-text-main); }
    .ui-stepper-divider {
        flex: 1;
        height: 3px;
        background: #e2e8f0;
        border-radius: 3px;
        transition: background 0.3s ease;
    }
    .ui-stepper-divider.is-filled { background: #10b981; }

    /* ==========================================================
       CABECERA DE VISTAS
       ========================================================== */
    .ui-view-header {
        display: flex;
        justify-content: space-between;
        align-items: flex-end;
        margin-bottom: 1.5rem;
    }
    .ui-view-header h2 {
        font-size: 1.5rem;
        font-weight: 700;
        color: var(--ui-text-main);
        margin: 0 0 0.25rem 0;
        letter-spacing: -0.02em;
    }
    .ui-view-header p {
        font-size: 0.9rem;
        color: var(--ui-text-muted);
        margin: 0;
    }
    .ui-counter-badge {
        background: #e0e7ff;
        color: var(--ui-primary);
        font-weight: 600;
        font-size: 0.85rem;
        padding: 0.35rem 0.75rem;
        border-radius: 20px;
    }

    /* ==========================================================
       TARJETAS DE PLANTILLA (PASO 1)
       ========================================================== */
    .ui-template-grid {
        display: grid;
        grid-template-columns: repeat(auto-fill, minmax(280px, 1fr));
        gap: 1.25rem;
    }
    .ui-template-card {
        background: var(--ui-surface);
        border: 2px solid var(--ui-border);
        border-radius: var(--ui-radius);
        padding: 1.25rem;
        cursor: pointer;
        display: flex;
        flex-direction: column;
        transition: all 0.2s ease;
    }
    .ui-template-card:hover {
        border-color: var(--ui-primary);
        transform: translateY(-3px);
        box-shadow: var(--ui-shadow-md);
    }
    .ui-template-card.is-selected {
        border-color: #10b981;
        background: #fcfdfc;
        box-shadow: 0 4px 12px rgba(16, 185, 129, 0.12);
    }
    .ui-card-topbar {
        display: flex;
        justify-content: space-between;
        align-items: center;
        margin-bottom: 0.75rem;
    }
    .ui-prop-type {
        font-size: 0.78rem;
        font-weight: 600;
        color: var(--ui-text-muted);
        background: #f1f5f9;
        padding: 3px 8px;
        border-radius: 6px;
    }
    .ui-pill-selected {
        background: #10b981;
        color: #fff;
        font-size: 0.72rem;
        font-weight: 700;
        padding: 2px 7px;
        border-radius: 12px;
    }
    .ui-card-title {
        font-size: 1.15rem;
        font-weight: 700;
        color: var(--ui-text-main);
        margin: 0 0 0.5rem 0;
    }
    .ui-condominio-tag {
        font-size: 0.85rem;
        color: var(--ui-text-muted);
        margin: 0 0 1rem 0;
    }
    .ui-specs-row {
        display: flex;
        gap: 0.75rem;
        margin-top: auto;
        padding-top: 1rem;
        border-top: 1px dashed var(--ui-border);
    }
    .ui-spec-chip {
        display: flex;
        align-items: center;
        gap: 0.4rem;
        font-size: 0.82rem;
        font-weight: 500;
        color: var(--ui-text-muted);
    }
    .ui-empty-panel {
        background: var(--ui-surface);
        border: 2px dashed var(--ui-border);
        border-radius: var(--ui-radius);
        text-align: center;
        padding: 4rem 1.5rem;
    }
    .ui-empty-icon {
        font-size: 2.5rem;
        color: #cbd5e1;
        margin-bottom: 1rem;
    }

    /* ==========================================================
       FORMULARIO (PASO 2)
       ========================================================== */
    .ui-form-sections-grid {
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: 1.5rem;
    }
    .ui-surface-card {
        background: var(--ui-surface);
        border: 1px solid var(--ui-border);
        border-radius: var(--ui-radius);
        padding: 1.5rem;
        margin-bottom: 1.5rem;
        box-shadow: var(--ui-shadow-sm);
    }
    .ui-card-headline {
        display: flex;
        align-items: center;
        gap: 0.5rem;
        margin-bottom: 1.25rem;
        padding-bottom: 0.75rem;
        border-bottom: 1px solid #f1f5f9;
        color: var(--ui-primary);
    }
    .ui-card-headline h4 {
        font-size: 1rem;
        font-weight: 700;
        color: var(--ui-text-main);
        margin: 0;
    }
    .ui-field-group {
        margin-bottom: 1.15rem;
    }
    .ui-grid-2 {
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: 1rem;
    }
    .ui-label {
        display: block;
        font-size: 0.82rem;
        font-weight: 600;
        color: #334155;
        margin-bottom: 0.4rem;
    }
    .ui-required { color: #ef4444; }
    .ui-input, .ui-select {
        width: 100%;
        height: 42px;
        padding: 0 0.85rem;
        border: 1px solid var(--ui-border);
        border-radius: 8px;
        font-size: 0.92rem;
        background: #fff;
        color: var(--ui-text-main);
        outline: none;
        transition: border-color 0.2s ease, box-shadow 0.2s ease;
    }
    .ui-input:focus, .ui-select:focus {
        border-color: var(--ui-primary);
        box-shadow: 0 0 0 3px rgba(79, 70, 229, 0.12);
    }
    .ui-input-readonly {
        background: #f1f5f9;
        color: #475569;
        font-weight: 600;
        cursor: not-allowed;
    }
    .ui-input.is-invalid, .ui-select.is-invalid {
        border-color: #ef4444;
    }

    /* ==========================================================
       RESIDENTES Y VEHÍCULOS (PASO 4)
       ========================================================== */
    .ui-res-count {
        margin-left: auto;
        background: #e0e7ff;
        color: var(--ui-primary);
        font-size: 0.75rem;
        font-weight: 700;
        padding: 0.2rem 0.6rem;
        border-radius: 20px;
    }
    .ui-res-list { display: flex; flex-direction: column; gap: 0.85rem; margin-bottom: 1rem; }
    .ui-res-row {
        border: 1px solid var(--ui-border);
        border-radius: 10px;
        padding: 0.85rem 1rem 0.25rem;
        background: #f8fafc;
    }
    .ui-res-row-head { display: flex; justify-content: space-between; align-items: center; margin-bottom: 0.5rem; }
    .ui-res-num { font-size: 0.78rem; font-weight: 700; text-transform: uppercase; letter-spacing: 0.04em; color: var(--ui-text-muted); }
    .ui-res-remove {
        border: 0; background: transparent; color: #ef4444; cursor: pointer;
        width: 34px; height: 34px; border-radius: 8px;
    }
    .ui-res-remove:hover { background: #fee2e2; }
    .ui-res-doc { display: grid; grid-template-columns: minmax(0, 1fr) minmax(0, 1.3fr); gap: 0.75rem; }
    .ui-res-doc .ui-field-group { margin-bottom: 0.75rem; }
    .ui-placa { text-transform: uppercase; letter-spacing: 0.12em; font-weight: 700; }
    .ui-btn-block { width: 100%; justify-content: center; }
    .ui-segmented { display: inline-flex; border: 1px solid var(--ui-border); border-radius: 10px; overflow: hidden; }
    .ui-segment {
        margin: 0; padding: 0.6rem 1.6rem; cursor: pointer; font-weight: 600; color: #475569;
        background: #fff; user-select: none; min-width: 80px; text-align: center;
    }
    .ui-segment + .ui-segment { border-left: 1px solid var(--ui-border); }
    .ui-segment input { position: absolute; opacity: 0; pointer-events: none; }
    .ui-segment.is-on { background: var(--ui-primary); color: #fff; }
    .ui-res-empty { margin: 0; color: #059669; font-weight: 600; font-size: 0.9rem; }
    @media (max-width: 520px) {
        .ui-res-doc { grid-template-columns: 1fr; gap: 0; }
    }
    .ui-error-text {
        color: #ef4444;
        font-size: 0.78rem;
        margin-top: 0.3rem;
        display: block;
    }

    /* ==========================================================
       INSPECCIÓN (PASO 3)
       ========================================================== */
    .ui-inspection-banner {
        background: linear-gradient(135deg, #1e293b 0%, #0f172a 100%);
        border-radius: var(--ui-radius);
        padding: 1.5rem 2rem;
        color: #fff;
        display: flex;
        justify-content: space-between;
        align-items: center;
        margin-bottom: 2rem;
        box-shadow: var(--ui-shadow-md);
    }
    .ui-banner-label {
        font-size: 0.72rem;
        letter-spacing: 0.08em;
        color: #94a3b8;
        font-weight: 700;
    }
    .ui-banner-title {
        font-size: 1.5rem;
        font-weight: 800;
        margin: 0.2rem 0 0.6rem 0;
    }
    .ui-banner-tags {
        display: flex;
        flex-wrap: wrap;
        gap: 1.25rem;
        font-size: 0.85rem;
        color: #cbd5e1;
    }
    .ui-banner-badge {
        background: rgba(255, 255, 255, 0.08);
        border: 1px solid rgba(255, 255, 255, 0.15);
        padding: 0.85rem 1.25rem;
        border-radius: 12px;
        text-align: center;
    }
    .ui-banner-number {
        display: block;
        font-size: 1.6rem;
        font-weight: 800;
        color: #38bdf8;
    }
    .ui-banner-text {
        font-size: 0.75rem;
        color: #94a3b8;
    }

    /* Secciones de Áreas */
    .ui-sections-stack {
        display: flex;
        flex-direction: column;
        gap: 1.75rem;
    }
    .ui-section-card {
        background: var(--ui-surface);
        border: 1px solid var(--ui-border);
        border-radius: var(--ui-radius);
        overflow: hidden;
        box-shadow: var(--ui-shadow-sm);
        border-left: 6px solid var(--ui-primary);
    }
    .ui-section-card.area-propiedad { border-left-color: #3b82f6; }
    .ui-section-card.area-habitacion { border-left-color: #10b981; }
    .ui-section-card.area-bano { border-left-color: #06b6d4; }

    .ui-section-header {
        display: flex;
        justify-content: space-between;
        align-items: center;
        padding: 1.25rem 1.5rem;
        background: #ffffff;
        border-bottom: 1px solid #f1f5f9;
    }
    .ui-section-title-wrap {
        display: flex;
        align-items: center;
        gap: 0.875rem;
    }
    .ui-area-icon {
        width: 38px;
        height: 38px;
        border-radius: 8px;
        background: #f1f5f9;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 1.05rem;
        color: #334155;
    }
    .ui-section-title-wrap h4 {
        margin: 0;
        font-size: 1.1rem;
        font-weight: 700;
    }
    .ui-area-type {
        font-size: 0.75rem;
        color: var(--ui-text-muted);
        text-transform: capitalize;
    }
    .ui-counter-tag {
        font-size: 0.78rem;
        font-weight: 600;
        background: #f1f5f9;
        color: #475569;
        padding: 4px 10px;
        border-radius: 12px;
    }

    /* Grilla de Ítems / Inspección */
    .ui-items-grid {
        display: grid;
        grid-template-columns: repeat(auto-fill, minmax(210px, 1fr));
        gap: 1rem;
        padding: 1.5rem;
    }
    .ui-item-box {
        background: #f8fafc;
        border: 1px solid #e2e8f0;
        border-radius: 8px;
        padding: 0.85rem;
        transition: background 0.2s ease;
    }
    .ui-item-box:hover {
        background: #fff;
        border-color: #cbd5e1;
    }
    .ui-item-header {
        display: flex;
        justify-content: space-between;
        align-items: center;
        margin-bottom: 0.5rem;
    }
    .ui-item-name {
        font-size: 0.85rem;
        font-weight: 600;
        color: #1e293b;
        margin: 0;
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
        max-width: 90%;
    }
    .ui-dot-required {
        color: #ef4444;
        font-weight: 700;
    }
    .ui-status-select {
        width: 100%;
        height: 36px;
        padding: 0 0.5rem;
        border-radius: 6px;
        font-size: 0.82rem;
        font-weight: 600;
        outline: none;
        cursor: pointer;
        border: 1px solid transparent;
        transition: all 0.2s ease;
    }
    .ui-status-select.state-bueno {
        background: #ecfdf5;
        color: #065f46;
        border-color: #a7f3d0;
    }
    .ui-status-select.state-regular {
        background: #fffbeb;
        color: #92400e;
        border-color: #fde68a;
    }
    .ui-status-select.state-malo {
        background: #fef2f2;
        color: #991b1b;
        border-color: #fca5a5;
    }
    .ui-status-select.state-na {
        background: #f1f5f9;
        color: #475569;
        border-color: #cbd5e1;
    }

    /* ==========================================================
       BOTONES Y FOOTER
       ========================================================== */
    .ui-actions-footer {
        display: flex;
        justify-content: space-between;
        align-items: center;
        margin-top: 2rem;
        padding-top: 1.5rem;
        border-top: 1px solid var(--ui-border);
    }
    .ui-btn {
        height: 44px;
        padding: 0 1.5rem;
        border-radius: 8px;
        font-size: 0.92rem;
        font-weight: 600;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 0.5rem;
        cursor: pointer;
        border: 1px solid transparent;
        transition: all 0.2s ease;
        text-decoration: none;
    }
    .ui-btn-primary {
        background: var(--ui-primary);
        color: #fff;
    }
    .ui-btn-primary:hover { background: var(--ui-primary-hover); }
    .ui-btn-success {
        background: #10b981;
        color: #fff;
    }
    .ui-btn-success:hover { background: #059669; }
    .ui-btn-outline {
        background: transparent;
        border-color: #cbd5e1;
        color: #475569;
    }
    .ui-btn-outline:hover { background: #f1f5f9; }
    .ui-btn-select {
        margin-top: 1rem;
        width: 100%;
        background: #f8fafc;
        border: 1px solid var(--ui-border);
        color: var(--ui-text-main);
        font-size: 0.85rem;
    }
    .ui-btn-select:hover { background: var(--ui-primary); color: #fff; border-color: var(--ui-primary); }
    .ui-btn-selected {
        margin-top: 1rem;
        width: 100%;
        background: #10b981;
        color: #fff;
        font-size: 0.85rem;
    }

    /* ==========================================================
       RESPONSIVE
       ========================================================== */
    @media (max-width: 900px) {
        .ui-form-sections-grid { grid-template-columns: 1fr; }
        .ui-stepper-track { flex-direction: column; align-items: stretch; gap: 0.5rem; }
        .ui-stepper-divider { display: none; }
        .ui-inspection-banner { flex-direction: column; align-items: flex-start; gap: 1rem; }
    }

    /* Alerta cuando hay elementos en "Malo" */
    .ui-alert-notice {
        background: #fffbeb;
        border: 1px solid #fde68a;
        color: #92400e;
        padding: 0.85rem 1.25rem;
        border-radius: 8px;
        font-size: 0.88rem;
    }
    .text-amber { color: #d97706; }
    /*
     * Utilidades que usan las incidencias y los antecedentes (pasos 3 y 5 y el
     * modal). Este layout no carga Bootstrap, así que se definen aquí.
     */
    .d-flex { display: flex; }
    .d-block { display: block; }
    .flex-wrap { flex-wrap: wrap; }
    .align-items-center { align-items: center; }
    .align-items-start { align-items: flex-start; }
    .justify-content-between { justify-content: space-between; }
    .gap-2 { gap: 0.5rem; }
    .mb-0 { margin-bottom: 0; } .mb-1 { margin-bottom: 0.25rem; } .mb-2 { margin-bottom: 0.5rem; }
    .mb-3 { margin-bottom: 1rem; } .mb-4 { margin-bottom: 1.5rem; }
    .mt-1 { margin-top: 0.25rem; } .mt-2 { margin-top: 0.5rem; } .mt-3 { margin-top: 1rem; }
    .mr-1 { margin-right: 0.25rem; } .mr-2 { margin-right: 0.5rem; } .ml-1 { margin-left: 0.25rem; }
    .p-0 { padding: 0; }
    .text-left { text-align: left; } .text-center { text-align: center; }
    .small { font-size: 0.8rem; }
    .text-muted { color: #64748b; }
    .text-primary { color: #302c91; }
    .text-success { color: #059669; }
    .text-danger { color: #dc2626; }
    .text-warning { color: #b45309; }
    .badge {
        display: inline-flex; align-items: center; gap: 0.25rem;
        padding: 0.2rem 0.55rem; border-radius: 999px;
        font-size: 0.72rem; font-weight: 600; line-height: 1.3;
        background: #e2e8f0; color: #334155;
    }
    .badge-success { background: #d1fae5; color: #065f46; }
    .badge-danger { background: #fee2e2; color: #991b1b; }
    .badge-warning { background: #fef3c7; color: #92400e; }
    .btn {
        display: inline-flex; align-items: center; gap: 0.35rem;
        border: 1px solid #e2e8f0; border-radius: 8px; background: #fff;
        padding: 0.45rem 0.9rem; font: inherit; font-size: 0.85rem; font-weight: 600;
        color: #1e293b; cursor: pointer;
    }
    .btn:hover { background: #f8fafc; }
    .btn-sm { padding: 0.3rem 0.65rem; font-size: 0.8rem; }
    .btn-link { background: none; border: 0; padding: 0; font-weight: 600; color: #302c91; }
    .btn-link:hover { background: none; text-decoration: underline; }
    .btn-link.text-muted { color: #64748b; font-weight: 500; }
    .btn-link.text-danger { color: #dc2626; }
    .btn-link.text-warning { color: #b45309; }
    .border { border: 1px solid #e2e8f0; }
    .border-danger { border-color: #fca5a5 !important; }
    .ui-item-box .btn-link { font-size: 0.78rem; line-height: 1.3; }

    /* Antecedentes del inmueble (inventarios y PQRS anteriores) */
    .ui-alert-history {
        display: flex; gap: 0.6rem; align-items: flex-start;
        background: #eff6ff;
        border: 1px solid #bfdbfe;
        color: #1e3a8a;
        padding: 0.85rem 1.25rem;
        border-radius: 8px;
        font-size: 0.88rem;
    }
    .ui-alert-history i { color: #2563eb; margin-top: 0.15rem; }

    /* Acciones en el banner */
    .ui-banner-actions {
        display: flex;
        align-items: center;
        gap: 1rem;
    }
    .ui-btn-action-banner {
        background: rgba(255, 255, 255, 0.15);
        border: 1px solid rgba(255, 255, 255, 0.3);
        color: #ffffff;
        padding: 0.65rem 1.15rem;
        border-radius: 8px;
        font-size: 0.85rem;
        font-weight: 600;
        cursor: pointer;
        display: flex;
        align-items: center;
        gap: 0.5rem;
        transition: background 0.2s ease;
    }
    .ui-btn-action-banner:hover {
        background: rgba(255, 255, 255, 0.25);
    }

    /* Botón de observación dentro de cada sección */
    .ui-section-header-actions {
        display: flex;
        align-items: center;
        gap: 0.75rem;
    }
    .ui-btn-section-obs {
        background: #f1f5f9;
        border: 1px solid #cbd5e1;
        color: #334155;
        font-size: 0.78rem;
        font-weight: 600;
        padding: 0.35rem 0.75rem;
        border-radius: 6px;
        display: flex;
        align-items: center;
        gap: 0.4rem;
        cursor: pointer;
        transition: all 0.2s ease;
    }
    .ui-btn-section-obs:hover {
        background: #e2e8f0;
        border-color: #94a3b8;
    }
    .ui-btn-section-obs.has-obs {
        background: #e0e7ff;
        border-color: #818cf8;
        color: #4338ca;
    }

    /* Bandeja de observaciones en la tarjeta de sección */
    .ui-section-obs-tray {
        padding: 1rem 1.5rem;
        background: #f8fafc;
        border-top: 1px dashed #e2e8f0;
    }
    .ui-tray-title {
        font-size: 0.8rem;
        font-weight: 700;
        color: #64748b;
        margin-bottom: 0.75rem;
    }

    /* Panel de observaciones generales */
    .ui-general-obs-panel {
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 12px;
        padding: 1.25rem 1.5rem;
    }
    .ui-obs-panel-header {
        display: flex;
        justify-content: space-between;
        align-items: center;
        margin-bottom: 1rem;
    }
    .ui-obs-panel-header h6 {
        margin: 0;
        font-size: 0.95rem;
        font-weight: 700;
    }
    .ui-btn-mini-add {
        background: transparent;
        border: 1px solid #cbd5e1;
        border-radius: 6px;
        font-size: 0.75rem;
        font-weight: 600;
        padding: 0.25rem 0.6rem;
        cursor: pointer;
        color: #4f46e5;
    }

    /* Tarjetas de observación / evidencia */
    .ui-obs-grid {
        display: grid;
        grid-template-columns: repeat(auto-fill, minmax(260px, 1fr));
        gap: 0.85rem;
    }
    .ui-obs-card {
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 8px;
        display: flex;
        padding: 0.65rem;
        gap: 0.65rem;
        align-items: flex-start;
        position: relative;
    }
    .ui-obs-thumb {
        width: 54px;
        height: 54px;
        border-radius: 6px;
        overflow: hidden;
        flex-shrink: 0;
        border: 1px solid #e2e8f0;
    }
    .ui-obs-thumb img {
        width: 100%;
        height: 100%;
        object-fit: cover;
    }
    .ui-obs-body {
        flex: 1;
        min-width: 0;
    }
    .ui-obs-text {
        font-size: 0.8rem;
        color: #1e293b;
        margin: 0 0 0.25rem 0;
        line-height: 1.3;
        word-break: break-word;
    }
    .ui-obs-date {
        font-size: 0.7rem;
        color: #94a3b8;
    }
    .ui-obs-delete-btn {
        background: none;
        border: none;
        color: #ef4444;
        cursor: pointer;
        font-size: 0.8rem;
        padding: 2px 4px;
        opacity: 0.7;
        transition: opacity 0.2s;
    }
    .ui-obs-delete-btn:hover {
        opacity: 1;
    }

    /* Modal Moderno */
    .ui-modal-overlay {
        position: fixed;
        top: 0;
        left: 0;
        width: 100vw;
        height: 100vh;
        background: rgba(15, 23, 42, 0.6);
        backdrop-filter: blur(4px);
        display: flex;
        align-items: center;
        justify-content: center;
        z-index: 1050;
        padding: 1rem;
    }
    .ui-modal-card {
        background: #ffffff;
        border-radius: 12px;
        width: 100%;
        max-width: 520px;
        box-shadow: 0 20px 25px -5px rgba(0, 0, 0, 0.1), 0 10px 10px -5px rgba(0, 0, 0, 0.04);
        overflow: hidden;
    }
    .ui-modal-header {
        display: flex;
        justify-content: space-between;
        align-items: center;
        padding: 1.25rem 1.5rem;
        border-bottom: 1px solid #f1f5f9;
    }
    .ui-modal-icon-badge {
        width: 36px;
        height: 36px;
        border-radius: 8px;
        background: #e0e7ff;
        color: #4f46e5;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 1rem;
    }
    .ui-modal-title {
        margin: 0;
        font-size: 1.05rem;
        font-weight: 700;
        color: #0f172a;
    }
    .ui-modal-subtitle {
        font-size: 0.78rem;
        color: #64748b;
    }
    .ui-modal-close {
        background: none;
        border: none;
        font-size: 1.1rem;
        color: #94a3b8;
        cursor: pointer;
    }
    .ui-modal-body {
        padding: 1.5rem;
    }
    .ui-modal-footer {
        display: flex;
        justify-content: flex-end;
        gap: 0.75rem;
        padding: 1rem 1.5rem;
        background: #f8fafc;
        border-top: 1px solid #e2e8f0;
    }
    .ui-textarea {
        width: 100%;
        padding: 0.75rem;
        border: 1px solid #cbd5e1;
        border-radius: 8px;
        font-size: 0.9rem;
        outline: none;
        resize: vertical;
    }
    .ui-textarea:focus {
        border-color: #4f46e5;
        box-shadow: 0 0 0 3px rgba(79, 70, 229, 0.12);
    }

    /* Caja para Subir Archivos */
    .ui-file-upload-box {
        position: relative;
        border: 2px dashed #cbd5e1;
        border-radius: 8px;
        text-align: center;
        padding: 1.25rem;
        background: #f8fafc;
        cursor: pointer;
    }
    .ui-file-input {
        position: absolute;
        width: 100%;
        height: 100%;
        top: 0;
        left: 0;
        opacity: 0;
        cursor: pointer;
    }
    .ui-file-label {
        display: flex;
        flex-direction: column;
        align-items: center;
        font-size: 0.85rem;
        color: #475569;
        margin: 0;
        cursor: pointer;
    }
    .ui-upload-loading {
        font-size: 0.85rem;
        color: #4f46e5;
        font-weight: 600;
        margin-top: 0.5rem;
    }
    .ui-image-preview {
        position: relative;
        display: inline-block;
        max-width: 120px;
        border-radius: 8px;
        overflow: hidden;
        border: 1px solid #cbd5e1;
    }
    .ui-image-preview img {
        width: 100%;
        height: 90px;
        object-fit: cover;
        display: block;
    }
    .ui-btn-remove-preview {
        position: absolute;
        top: 4px;
        right: 4px;
        background: rgba(0, 0, 0, 0.6);
        color: #fff;
        border: none;
        border-radius: 50%;
        width: 22px;
        height: 22px;
        font-size: 0.7rem;
        cursor: pointer;
    }
    .border-danger-soft {
        border-color: #fca5a5 !important;
    }


/* ===== Estado del guardado automático ===== */
.ui-autosave-status {
    display: flex;
    align-items: center;
    gap: .4rem;
    margin-bottom: .75rem;
    font-size: .8rem;
    color: #64748b;
}
.ui-autosave-status i { color: #16a34a; }

</style>
@endpush

@push('scripts')
<script>
/**
 * Respaldo en el dispositivo para trabajo en campo.
 *
 * Livewire 2 descarta en silencio una petición que falla por red, incluidos los
 * cambios diferidos que llevaba. Por eso el navegador guarda en localStorage
 * todo lo que se digita en el formulario y, al volver la conexión (o al
 * reabrir la página tras un corte de luz), lo reenvía con
 * restaurarDesdeDispositivo() para que el servidor quede al día.
 */
(function () {
    const PREFIJO = 'inventario-respaldo-';

    function raiz() {
        return document.querySelector('[data-inventario-form]');
    }

    function componente() {
        const el = raiz();
        const id = el && el.closest('[wire\\:id]') ? el.closest('[wire\\:id]').getAttribute('wire:id') : null;
        return id && window.Livewire ? window.Livewire.find(id) : null;
    }

    function claveActual() {
        const el = raiz();
        const borrador = el ? el.dataset.borradorId : '';
        return borrador ? PREFIJO + borrador : null;
    }

    function leer(clave) {
        try { return JSON.parse(localStorage.getItem(clave) || 'null'); } catch (e) { return null; }
    }

    function escribir(clave, valor) {
        try { localStorage.setItem(clave, JSON.stringify(valor)); } catch (e) { /* almacenamiento lleno o bloqueado */ }
    }

    function borrar(clave) {
        try { localStorage.removeItem(clave); } catch (e) {}
    }

    // Guarda en el dispositivo todos los campos ligados a Livewire (se acumulan entre pasos).
    function respaldar() {
        const clave = claveActual();
        const el = raiz();
        if (!clave || !el) return;

        const respaldo = leer(clave) || { datos: {} };
        el.querySelectorAll('input, select, textarea').forEach(function (campo) {
            const modelo = Array.from(campo.attributes).find(function (a) { return a.name.indexOf('wire:model') === 0; });
            // De un grupo de radios solo cuenta el marcado (si no, gana el último del grupo).
            if (modelo && campo.type !== 'file' && !(campo.type === 'radio' && !campo.checked)) {
                respaldo.datos[modelo.value] = campo.value;
            }
        });
        respaldo.guardadoEn = Date.now();
        escribir(clave, respaldo);
    }

    // Una petición falló (sin red): el servidor puede no tener lo digitado.
    function marcarPendiente() {
        const clave = claveActual();
        const respaldo = clave ? leer(clave) : null;
        if (respaldo) {
            respaldo.pendiente = true;
            escribir(clave, respaldo);
        }
    }

    // Envía el respaldo completo al servidor y, si llega, lo da por sincronizado.
    function sincronizar() {
        const clave = claveActual();
        const respaldo = clave ? leer(clave) : null;
        const lw = componente();
        if (!respaldo || !lw || !navigator.onLine) return;

        lw.call('restaurarDesdeDispositivo', respaldo.datos).then(function () {
            const actual = leer(clave);
            if (actual && actual.guardadoEn === respaldo.guardadoEn) {
                actual.pendiente = false;
                escribir(clave, actual);
            }
        });
    }

    // ¿El dispositivo tiene cambios posteriores al último guardado del servidor?
    // (p. ej. se fue la luz antes del siguiente guardado automático)
    function dispositivoMasReciente() {
        const clave = claveActual();
        const respaldo = clave ? leer(clave) : null;
        const servidor = Date.parse((raiz() && raiz().dataset.ultimoGuardado) || '') || 0;
        return respaldo && (respaldo.pendiente || respaldo.guardadoEn > servidor + 2000);
    }

    let temporizador = null;
    document.addEventListener('input', function (e) {
        if (!raiz() || !raiz().contains(e.target)) return;
        clearTimeout(temporizador);
        temporizador = setTimeout(respaldar, 400);
    });
    document.addEventListener('change', function (e) {
        if (raiz() && raiz().contains(e.target)) respaldar();
    });

    window.addEventListener('offline', marcarPendiente);
    window.addEventListener('online', function () {
        const clave = claveActual();
        const respaldo = clave ? leer(clave) : null;
        if (respaldo && respaldo.pendiente) setTimeout(sincronizar, 1000);
    });

    document.addEventListener('livewire:init', function () {
        // Livewire 3: una petición que falla por red llega como fail({ status: 503 }).
        window.Livewire.hook('request', function ({ fail }) {
            fail(function () { marcarPendiente(); });
        });

        // Al abrir la página (tras un corte de luz o en otro intento) se reenvía
        // solo si el dispositivo tiene algo que el servidor no alcanzó a guardar.
        setTimeout(function () { if (dispositivoMasReciente()) sincronizar(); }, 800);
    });

    window.addEventListener('inventario-respaldo-limpiar', function (e) {
        if (e.detail && e.detail.borradorId) borrar(PREFIJO + e.detail.borradorId);
    });

    window.addEventListener('notify', function (event) {
        const n = event.detail || {};
        if (typeof toastr !== 'undefined') {
            toastr.options = { closeButton: true, progressBar: true, positionClass: 'toast-top-right', timeOut: 3500 };
            toastr[n.type || 'info'](n.message);
        } else if (window.console) {
            console.info(n.message);
        }
    });
})();
</script>
@endpush
