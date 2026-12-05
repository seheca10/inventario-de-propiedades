@php
    $iconos = [
        'entrada' => 'door-open', 'hall' => 'couch', 'cocina' => 'utensils', 'alcoba_principal' => 'bed',
        'bano_principal' => 'bath', 'habitacion_adicional' => 'bed', 'bano_adicional' => 'bath',
        'balcon' => 'wind', 'patio' => 'tshirt', 'estudio' => 'tv',
    ];
    $observacionesPorSeccion = collect($observaciones)->map(fn ($obs, $i) => $obs + ['indice' => $i])->groupBy(fn ($obs) => $obs['seccion'] ?? 'general');
    $camposTexto = \App\Services\Inventarios\InventarioFormulario::CAMPOS_TEXTO;
    // Incidencias por ítem y las de la sección en general (sin ítem).
    $incidenciaPorItem = collect($incidencias)->filter(fn ($i) => $i['item_key'])->keyBy(fn ($i) => $i['section_key'] . '|' . $i['item_key']);
    $incidenciasDeSeccion = collect($incidencias)->filter(fn ($i) => ! $i['item_key'])->groupBy('section_key');
@endphp

<section class="ui-content-view">

    @if($this->tieneEstadosMalos())
        <div class="ui-alert-notice mb-3">
            <div class="d-flex align-items-center gap-2">
                <i class="fas fa-exclamation-triangle text-amber"></i>
                <span>Hay elementos marcados como <strong>"Malo"</strong>. Adjunta una foto y una nota en la sección correspondiente como evidencia.</span>
            </div>
        </div>
    @endif

    {{-- Antecedentes del inmueble (inventarios y PQRS anteriores) --}}
    @if($antecedentes && ($antecedentes['open'] || $antecedentes['resolved'] || $antecedentes['items']))
        <div class="ui-alert-history mb-3" role="status">
            <i class="fas fa-history"></i>
            <span>Este inmueble tiene <strong>{{ $antecedentes['open'] }}</strong> {{ $antecedentes['open'] === 1 ? 'ticket abierto' : 'tickets abiertos' }}
            y <strong>{{ $antecedentes['resolved'] }}</strong> {{ $antecedentes['resolved'] === 1 ? 'resuelto' : 'resueltos' }}
            desde el último inventario (#{{ $antecedentes['last']->id }}, {{ mb_strtolower($antecedentes['last']->inventory_type_label) }}).
            @if($antecedentes['items'])
                Los ítems con daños reportados antes muestran qué pasó con ellos.
            @endif
            </span>
        </div>
    @endif

    <!-- Banner resumen -->
    <div class="ui-inspection-banner">
        <div class="ui-banner-col">
            <span class="ui-banner-label">CONTRATO EN REVISIÓN</span>
            <h3 class="ui-banner-title">{{ $inventario['numero_contrato'] ?: 'Sin contrato' }}</h3>
            <div class="ui-banner-tags">
                <span><i class="fas fa-user"></i> {{ $inventario['arrendatario'] ?: 'No asignado' }}</span>
                <span><i class="fas fa-map-marker-alt"></i> {{ $inventario['direccion'] ?: 'Sin dirección' }}</span>
                <span><i class="fas fa-building"></i> {{ $inventario['tipo_de_propiedad'] }}</span>
            </div>
        </div>

        <div class="ui-banner-actions">
            <button type="button" class="ui-btn-action-banner" wire:click="abrirObservacion">
                <i class="fas fa-camera"></i>
                <span>Novedad general ({{ count($observacionesPorSeccion['general'] ?? []) }})</span>
            </button>

            <div class="ui-banner-badge">
                <span class="ui-banner-number">{{ count($secciones) }}</span>
                <span class="ui-banner-text">Áreas para auditar</span>
            </div>
        </div>
    </div>

    <!-- Observaciones generales -->
    @if(!empty($observacionesPorSeccion['general']))
        <div class="ui-general-obs-panel mb-4">
            <div class="ui-obs-panel-header">
                <h6><i class="fas fa-clipboard-list text-primary"></i> Observaciones generales del inmueble</h6>
                <button type="button" class="ui-btn-mini-add" wire:click="abrirObservacion">
                    <i class="fas fa-plus"></i> Agregar otra
                </button>
            </div>
            <div class="ui-obs-grid">
                @foreach($observacionesPorSeccion['general'] as $obs)
                    @include('inventarios.nuevo.partials.observacion-card', ['obs' => $obs])
                @endforeach
            </div>
        </div>
    @endif

    <!-- Secciones -->
    <div class="ui-sections-stack">
        @foreach($secciones as $seccion)
            @php
                $key = $seccion['key'];
                $obsSeccion = $observacionesPorSeccion[$key] ?? collect();
            @endphp

            <article class="ui-section-card area-{{ $seccion['tipo'] }}" wire:key="seccion-{{ $key }}">
                <header class="ui-section-header">
                    <div class="ui-section-title-wrap">
                        <span class="ui-area-icon">
                            <i class="fas fa-{{ $iconos[$seccion['tipo']] ?? 'th-large' }}"></i>
                        </span>
                        <div>
                            <h4>{{ $seccion['titulo'] }}</h4>
                        </div>
                    </div>

                    <div class="ui-section-header-actions">
                        <button type="button"
                                class="ui-btn-section-obs {{ $obsSeccion->isNotEmpty() ? 'has-obs' : '' }}"
                                wire:click="abrirObservacion('{{ $key }}')"
                                title="Adjuntar nota o foto para esta área">
                            <i class="fas fa-camera"></i>
                            <span>{{ $obsSeccion->isNotEmpty() ? $obsSeccion->count() . ' evidencias' : '+ Novedad' }}</span>
                        </button>
                        <button type="button" class="ui-btn-section-obs" wire:click="reportarDano('{{ $key }}')" title="Reportar un daño de esta área en general">
                            <i class="fas fa-tools"></i> <span>Reportar daño</span>
                        </button>
                        <span class="ui-counter-tag">{{ count($seccion['campos']) }} elementos</span>
                    </div>
                </header>

                <div class="ui-items-grid">
                    @foreach($seccion['campos'] as $campo)
                        @php
                            $ruta = "valores.{$key}.{$campo}";
                            $valorActual = $valores[$key][$campo] ?? 'Bueno';
                            $esTexto = in_array($campo, $camposTexto, true);
                        @endphp
                        <div class="ui-item-box {{ $valorActual === 'Malo' ? 'border-danger-soft' : '' }}" wire:key="campo-{{ $key }}-{{ $campo }}">
                            <div class="ui-item-header">
                                <label class="ui-item-name" for="{{ $key }}-{{ $campo }}">
                                    {{ \App\Services\SeccionFields::formatNombreCampo($campo) }}
                                </label>
                            </div>

                            <div class="ui-status-select-wrap">
                                @if($esTexto)
                                    <input type="text" id="{{ $key }}-{{ $campo }}" class="ui-input" wire:model="{{ $ruta }}" placeholder="Ej. aluminio, PVC">
                                @else
                                    <select id="{{ $key }}-{{ $campo }}"
                                            class="ui-status-select state-{{ strtolower(str_replace('/', '', $valorActual)) }} @error($ruta) is-invalid-select @enderror"
                                            wire:model.live="{{ $ruta }}">
                                        <option value="Bueno">✓ Bueno</option>
                                        <option value="Regular">⚠ Regular</option>
                                        <option value="Malo">✗ Malo</option>
                                        <option value="N/A">∅ N/A</option>
                                    </select>
                                @endif
                            </div>
                            @error($ruta)
                                <span class="ui-error-text small">{{ $message }}</span>
                            @enderror

                            @if($antecedentes && isset($antecedentes['items'][$key . '|' . $campo]))
                                @php $previo = $antecedentes['items'][$key . '|' . $campo]; @endphp
                                <small class="d-block mt-1 {{ $previo['resolved'] ? 'text-success' : 'text-warning' }}">
                                    <i class="fas {{ $previo['resolved'] ? 'fa-check-circle' : 'fa-history' }} mr-1"></i>{{ $previo['text'] }}
                                </small>
                            @endif

                            @unless($esTexto)
                                @php $inc = $incidenciaPorItem[$key . '|' . $campo] ?? null; @endphp
                                @if($inc)
                                    @if($inc['status'] === 'converted')
                                        <span class="badge badge-success mt-1"><i class="fas fa-ticket-alt mr-1"></i>{{ $inc['ticket_number'] ?? 'PQRS creado' }}</span>
                                    @else
                                        <button type="button" class="btn btn-link btn-sm p-0 mt-1 text-left {{ $inc['origin'] === 'suggested' ? 'text-danger' : 'text-warning' }}"
                                                wire:click="editarIncidencia('{{ $inc['uuid'] }}')">
                                            <i class="fas fa-exclamation-circle mr-1"></i>{{ $inc['origin'] === 'suggested' ? 'Incidencia sugerida' : 'Daño reportado' }}
                                            · {{ filled($inc['description']) ? 'editar' : 'completar' }}
                                        </button>
                                        @if($inc['item_condition'] !== 'Malo' && $inc['origin'] === 'suggested')
                                            <small class="d-block text-muted">El ítem ya no está en "Malo": descártala en el resumen si no aplica.</small>
                                        @endif
                                    @endif
                                @else
                                    <button type="button" class="btn btn-link btn-sm p-0 mt-1 text-muted text-left" wire:click="reportarDano('{{ $key }}', '{{ $campo }}')">
                                        <i class="fas fa-plus-circle mr-1"></i>Reportar daño
                                    </button>
                                @endif
                            @endunless
                        </div>
                    @endforeach
                </div>

                @if(isset($incidenciasDeSeccion[$key]))
                    <div class="ui-section-obs-tray">
                        <div class="ui-tray-title"><i class="fas fa-tools"></i> Daños reportados del área:</div>
                        @foreach($incidenciasDeSeccion[$key] as $inc)
                            <button type="button" class="btn btn-link btn-sm p-0 d-block text-left" wire:click="editarIncidencia('{{ $inc['uuid'] }}')" @disabled($inc['status'] === 'converted')>
                                <i class="fas fa-exclamation-circle mr-1"></i>{{ str($inc['description'] ?: 'Sin descripción')->limit(80) }}
                                @if($inc['status'] === 'converted') · {{ $inc['ticket_number'] }} @endif
                            </button>
                        @endforeach
                    </div>
                @endif

                @if($obsSeccion->isNotEmpty())
                    <div class="ui-section-obs-tray">
                        <div class="ui-tray-title">
                            <i class="fas fa-paperclip"></i> Evidencias y notas ({{ $obsSeccion->count() }}):
                        </div>
                        <div class="ui-obs-grid">
                            @foreach($obsSeccion as $obs)
                                @include('inventarios.nuevo.partials.observacion-card', ['obs' => $obs])
                            @endforeach
                        </div>
                    </div>
                @endif
            </article>
        @endforeach
    </div>

    <!-- Acciones finales -->
    <footer class="ui-actions-footer">
        <button type="button" class="ui-btn ui-btn-outline" wire:click="irAPaso(2)">
            <i class="fas fa-arrow-left"></i> Datos básicos
        </button>
        <button type="button" class="ui-btn ui-btn-primary" wire:click="irAPaso(4)" wire:loading.attr="disabled" wire:target="irAPaso">
            Residentes y vehículos <i class="fas fa-arrow-right"></i>
        </button>
    </footer>

    @if($errors->any())
        <div class="ui-alert-notice mt-3">
            <i class="fas fa-exclamation-circle text-danger"></i>
            Hay {{ $errors->count() }} {{ $errors->count() === 1 ? 'campo' : 'campos' }} por revisar. Están marcados en rojo.
        </div>
    @endif

    @include('inventarios.nuevo.partials.incidencia-modal')

    <!-- Modal de observación -->
    @if($observacionesModal)
        @php $tituloSeccion = collect($secciones)->firstWhere('key', $observacionSeccion)['titulo'] ?? null; @endphp
        <div class="ui-modal-overlay">
            <div class="ui-modal-card">
                <div class="ui-modal-header">
                    <div class="d-flex align-items-center gap-2">
                        <span class="ui-modal-icon-badge"><i class="fas fa-camera"></i></span>
                        <div>
                            <h5 class="ui-modal-title">{{ $tituloSeccion ? 'Novedad: ' . $tituloSeccion : 'Novedad general' }}</h5>
                            <span class="ui-modal-subtitle">Describe la novedad y, si puedes, adjunta una foto</span>
                        </div>
                    </div>
                    <button type="button" class="ui-modal-close" wire:click="cerrarObservacionesModal">
                        <i class="fas fa-times"></i>
                    </button>
                </div>

                <div class="ui-modal-body">
                    <div class="ui-field-group mb-3">
                        <label class="ui-label" for="observacion-texto">Descripción <span class="ui-required">*</span></label>
                        <textarea id="observacion-texto" class="ui-textarea" wire:model="observacionTexto" rows="3"
                                  placeholder="Detalla el daño, rayón, faltante o novedad encontrada..."></textarea>
                        @error('observacionTexto') <span class="ui-error-text">{{ $message }}</span> @enderror
                    </div>

                    <div class="ui-field-group mb-2">
                        <label class="ui-label">Foto de evidencia (opcional)</label>
                        <div class="ui-file-upload-box">
                            <input type="file" id="input-evidencia-file" wire:model.live="observacionImagen" accept="image/*" capture="environment" class="ui-file-input">
                            <label for="input-evidencia-file" class="ui-file-label">
                                <i class="fas fa-cloud-upload-alt fa-2x mb-2 text-primary"></i>
                                <span>Toma o selecciona una fotografía</span>
                                <small class="text-muted">La foto necesita conexión a internet para subirse</small>
                            </label>
                            <div wire:loading wire:target="observacionImagen" class="ui-upload-loading">
                                <i class="fas fa-spinner fa-spin mr-2"></i> Subiendo imagen...
                            </div>
                        </div>
                        @error('observacionImagen') <span class="ui-error-text">{{ $message }}</span> @enderror

                        @if($observacionImagen)
                            <div class="ui-image-preview mt-2">
                                <img src="{{ $observacionImagen->temporaryUrl() }}" alt="Previsualización">
                                <button type="button" class="ui-btn-remove-preview" wire:click="$set('observacionImagen', null)">
                                    <i class="fas fa-times"></i>
                                </button>
                            </div>
                        @endif
                    </div>
                </div>

                <div class="ui-modal-footer">
                    <button type="button" class="ui-btn ui-btn-outline" wire:click="cerrarObservacionesModal">Cancelar</button>
                    <button type="button" class="ui-btn ui-btn-primary" wire:click="guardarObservacion" wire:loading.attr="disabled" wire:target="guardarObservacion, observacionImagen">
                        <i class="fas fa-check"></i> Agregar observación
                    </button>
                </div>
            </div>
        </div>
    @endif

</section>
