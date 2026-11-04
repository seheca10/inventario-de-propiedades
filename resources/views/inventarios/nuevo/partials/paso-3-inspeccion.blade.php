<section class="ui-content-view">
            
    <!-- Alerta Informativa si hay elementos en estado "Malo" -->
    @if($this->tieneObservacionesRequeridas())
        <div class="ui-alert-notice mb-3">
            <div class="d-flex align-items-center gap-2">
                <i class="fas fa-exclamation-triangle text-amber"></i>
                <span>Hay elementos marcados como <strong>"Malo"</strong>. Te recomendamos adjuntar fotos y notas en la sección correspondiente como evidencia.</span>
            </div>
        </div>
    @endif

    <!-- Banner Dashboard Resumen -->
    <div class="ui-inspection-banner">
        <div class="ui-banner-col">
            <span class="ui-banner-label">CONTRATO EN REVISIÓN</span>
            <h3 class="ui-banner-title">{{ $inventario['numero_contrato'] ?: 'Sin Contrato' }}</h3>
            <div class="ui-banner-tags">
                <span><i class="fas fa-user"></i> {{ $inventario['arrendatario'] ?: 'No asignado' }}</span>
                <span><i class="fas fa-map-marker-alt"></i> {{ $inventario['direccion'] ?: 'Sin dirección' }}</span>
                <span><i class="fas fa-building"></i> {{ $inventario['tipo_de_propiedad'] }}</span>
            </div>
        </div>
        
        <div class="ui-banner-actions">
            <!-- Botón para Observación General -->
            <button type="button" class="ui-btn-action-banner" wire:click="abrirObservacionGeneral">
                <i class="fas fa-camera"></i>
                <span>Novedad General ({{ count($observacionesAgregadas['general'] ?? []) }})</span>
            </button>

            <div class="ui-banner-badge">
                <span class="ui-banner-number">{{ count($secciones) }}</span>
                <span class="ui-banner-text">Áreas para auditar</span>
            </div>
        </div>
    </div>

    <!-- Novedades / Observaciones Generales Registradas -->
    @if(!empty($observacionesAgregadas['general']))
        <div class="ui-general-obs-panel mb-4">
            <div class="ui-obs-panel-header">
                <h6><i class="fas fa-clipboard-list text-primary"></i> Observaciones Generales del Inmueble</h6>
                <button type="button" class="ui-btn-mini-add" wire:click="abrirObservacionGeneral">
                    <i class="fas fa-plus"></i> Agregar otra
                </button>
            </div>
            <div class="ui-obs-grid">
                @foreach($observacionesAgregadas['general'] as $idx => $obs)
                    <div class="ui-obs-card">
                        @if(!empty($obs['imagen']))
                            <div class="ui-obs-thumb">
                                <img src="{{ asset('storage/' . $obs['imagen']) }}" alt="Evidencia">
                            </div>
                        @endif
                        <div class="ui-obs-body">
                            <p class="ui-obs-text">{{ $obs['texto'] }}</p>
                            <span class="ui-obs-date"><i class="far fa-clock"></i> {{ $obs['timestamp'] }}</span>
                        </div>
                        <button type="button" class="ui-obs-delete-btn" wire:click="eliminarObservacion('general', {{ $idx }})" title="Eliminar observación">
                            <i class="fas fa-trash-alt"></i>
                        </button>
                    </div>
                @endforeach
            </div>
        </div>
    @endif

    <!-- Grilla de Secciones e Inspección -->
    <div class="ui-sections-stack">
        @foreach($secciones as $seccionIndex => $seccion)
            @php
                $seccionId = $seccion['id'] ?? $seccionIndex;
                $obsKey = 'habitacion_' . $seccionId;
                $observacionesSeccion = $observacionesAgregadas[$obsKey] ?? [];
            @endphp

            <article class="ui-section-card area-{{ $seccion['area_tipo'] }}">
                <header class="ui-section-header">
                    <div class="ui-section-title-wrap">
                        <span class="ui-area-icon">
                            <i class="fas fa-{{ $seccion['area_tipo'] == 'propiedad' ? 'city' : ($seccion['area_tipo'] == 'habitacion' ? 'bed' : 'bath') }}"></i>
                        </span>
                        <div>
                            <h4>{{ $seccion['titulo'] }}</h4>
                            <span class="ui-area-type">{{ $seccion['area_tipo'] }}</span>
                        </div>
                    </div>
                    
                    <div class="ui-section-header-actions">
                        <!-- Botón para añadir novedad de esta área -->
                        <button type="button" 
                                class="ui-btn-section-obs {{ count($observacionesSeccion) > 0 ? 'has-obs' : '' }}" 
                                wire:click="abrirObservacionHabitacion('{{ $seccionId }}', '{{ $seccion['titulo'] }}')"
                                title="Adjuntar nota o foto para esta área">
                            <i class="fas fa-camera"></i>
                            <span>{{ count($observacionesSeccion) > 0 ? count($observacionesSeccion) . ' Evidencias' : '+ Novedad' }}</span>
                        </button>

                        <span class="ui-counter-tag">{{ count($seccion['campos']) }} elementos</span>
                    </div>
                </header>

                <div class="ui-items-grid">
                    @foreach($seccion['campos'] as $campoKey => $campo)
                        @php
                            $valorActual = $valoresCampos[$campoKey] ?? 'Bueno';
                        @endphp
                        <div class="ui-item-box {{ $valorActual === 'Malo' ? 'border-danger-soft' : '' }}">
                            <div class="ui-item-header">
                                <label class="ui-item-name" title="{{ $campo['nombre'] }}">
                                    {{ $campo['nombre'] }}
                                </label>
                                @if($campo['obligatorio'])
                                    <span class="ui-dot-required" title="Obligatorio">*</span>
                                @endif
                            </div>

                            <!-- Selector de Estado con Validación -->
                            <div class="ui-status-select-wrap">
                                <select class="ui-status-select state-{{ strtolower(str_replace('/', '', $valorActual)) }} @error('valoresCampos.' . $campoKey) is-invalid-select @enderror" 
                                        wire:model="valoresCampos.{{ $campoKey }}">
                                    <option value="Bueno">✓ Bueno</option>
                                    <option value="Regular">⚠ Regular</option>
                                    <option value="Malo">✗ Malo</option>
                                    <option value="N/A">∅ N/A</option>
                                </select>
                            </div>
                            @error('valoresCampos.' . $campoKey)
                                <span class="ui-error-text small">{{ $message }}</span>
                            @enderror
                        </div>
                    @endforeach
                </div>

                <!-- Lista de Observaciones registradas para esta área -->
                @if(count($observacionesSeccion) > 0)
                    <div class="ui-section-obs-tray">
                        <div class="ui-tray-title">
                            <i class="fas fa-paperclip"></i> Evidencias y notas adjuntas ({{ count($observacionesSeccion) }}):
                        </div>
                        <div class="ui-obs-grid">
                            @foreach($observacionesSeccion as $idx => $obs)
                                <div class="ui-obs-card">
                                    @if(!empty($obs['imagen']))
                                        <div class="ui-obs-thumb">
                                            <img src="{{ asset('storage/' . $obs['imagen']) }}" alt="Foto evidencia">
                                        </div>
                                    @endif
                                    <div class="ui-obs-body">
                                        <p class="ui-obs-text">{{ $obs['texto'] }}</p>
                                        <span class="ui-obs-date"><i class="far fa-clock"></i> {{ $obs['timestamp'] }}</span>
                                    </div>
                                    <button type="button" 
                                            class="ui-obs-delete-btn" 
                                            wire:click="eliminarObservacion('{{ $obsKey }}', {{ $idx }})" 
                                            title="Eliminar observación">
                                        <i class="fas fa-trash-alt"></i>
                                    </button>
                                </div>
                            @endforeach
                        </div>
                    </div>
                @endif
            </article>
        @endforeach
    </div>

    <!-- Acciones Finales Paso 3 -->
    <footer class="ui-actions-footer">
        <button type="button" class="ui-btn ui-btn-outline" wire:click="irAPaso(2)">
            <i class="fas fa-arrow-left"></i> Modificar Datos Básicos
        </button>
        <button type="button" class="ui-btn ui-btn-success" wire:click="guardarInventario">
            <span wire:loading.remove wire:target="guardarInventario">
                <i class="fas fa-save"></i> Guardar Inventario Completo
            </span>
            <span wire:loading wire:target="guardarInventario">
                <i class="fas fa-circle-notch fa-spin"></i> Guardando información...
            </span>
        </button>
    </footer>

    <!-- MODAL DE OBSERVACIONES / EVIDENCIAS -->
    @if($observacionesModal)
        <div class="ui-modal-overlay">
            <div class="ui-modal-card">
                <div class="ui-modal-header">
                    <div class="d-flex align-items-center gap-2">
                        <span class="ui-modal-icon-badge">
                            <i class="fas fa-camera"></i>
                        </span>
                        <div>
                            <h5 class="ui-modal-title">
                                {{ $observacionTipo === 'general' ? 'Novedad General' : 'Novedad: ' . $observacionHabitacionNombre }}
                            </h5>
                            <span class="ui-modal-subtitle">Adjunta una descripción y foto de respaldo</span>
                        </div>
                    </div>
                    <button type="button" class="ui-modal-close" wire:click="cerrarObservacionesModal">
                        <i class="fas fa-times"></i>
                    </button>
                </div>

                <div class="ui-modal-body">
                    <div class="ui-field-group mb-3">
                        <label class="ui-label">Descripción de la observación <span class="ui-required">*</span></label>
                        <textarea class="ui-textarea" 
                                  wire:model.defer="observacionTexto" 
                                  rows="3" 
                                  placeholder="Detalla el daño, rayón, faltante o novedad encontrada..."></textarea>
                    </div>

                    <div class="ui-field-group mb-2">
                        <label class="ui-label">Foto de evidencia (opcional)</label>
                        <div class="ui-file-upload-box">
                            <input type="file" 
                                   id="input-evidencia-file" 
                                   wire:model="observacionImagen" 
                                   accept="image/*" 
                                   class="ui-file-input">
                            
                            <label for="input-evidencia-file" class="ui-file-label">
                                <i class="fas fa-cloud-upload-alt fa-2x mb-2 text-primary"></i>
                                <span>Haz clic para seleccionar o tomar una fotografía</span>
                                <small class="text-muted">JPG, PNG o WEBP</small>
                            </label>

                            <div wire:loading wire:target="observacionImagen" class="ui-upload-loading">
                                <i class="fas fa-spinner fa-spin mr-2"></i> Cargando imagen...
                            </div>
                        </div>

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
                    <button type="button" class="ui-btn ui-btn-outline" wire:click="cerrarObservacionesModal">
                        Cancelar
                    </button>
                    <button type="button" class="ui-btn ui-btn-primary" wire:click="guardarObservacion">
                        <i class="fas fa-check"></i> Agregar Observación
                    </button>
                </div>
            </div>
        </div>
    @endif

</section>