{{-- Editor de una incidencia (paso 3 y resumen). Variables del componente: $incidencias, $incidenciaEditando, $incidenciaFoto. --}}
@if ($incidenciaEditando && isset($incidencias[$incidenciaEditando]))
    @php
        $inc = $incidencias[$incidenciaEditando];
        $base = "incidencias.{$incidenciaEditando}";
        $categorias = config('pqrs.categories', []);
        $tipos = $categorias[$inc['category']] ?? [];
        $prioridades = ['low' => 'Baja', 'medium' => 'Media', 'high' => 'Alta', 'critical' => 'Crítica'];
    @endphp
    <div class="ui-modal-overlay">
        <div class="ui-modal-card">
            <div class="ui-modal-header">
                <div class="d-flex align-items-center gap-2">
                    <span class="ui-modal-icon-badge"><i class="fas fa-tools"></i></span>
                    <div>
                        <h5 class="ui-modal-title">
                            {{ $inc['origin'] === 'suggested' ? 'Incidencia sugerida' : 'Daño reportado' }}:
                            {{ $inc['item_label'] ? $inc['section_title'] . ' › ' . $inc['item_label'] : $inc['section_title'] }}
                        </h5>
                        <span class="ui-modal-subtitle">
                            @if ($inc['item_condition']) Estado del ítem: {{ $inc['item_condition'] }} · @endif
                            Al guardar el inventario puedes convertirla en un PQRS.
                        </span>
                    </div>
                </div>
                <button type="button" class="ui-modal-close" wire:click="cerrarIncidencia"><i class="fas fa-times"></i></button>
            </div>

            <div class="ui-modal-body">
                <div class="ui-field-group mb-3">
                    <label class="ui-label" for="inc-descripcion">Descripción del daño</label>
                    <textarea id="inc-descripcion" class="ui-textarea" wire:model="{{ $base }}.description" rows="3" maxlength="2000"
                              placeholder="Ej. La puerta no cierra, la bisagra superior está suelta."></textarea>
                    @error("{$base}.description") <span class="ui-error-text">{{ $message }}</span> @enderror
                </div>

                <div class="ui-grid-2">
                    <div class="ui-field-group mb-3">
                        <label class="ui-label" for="inc-categoria">Categoría</label>
                        <select id="inc-categoria" class="ui-select" wire:model.live="{{ $base }}.category">
                            <option value="">Selecciona</option>
                            @foreach (array_keys($categorias) as $categoria)
                                <option value="{{ $categoria }}">{{ $categoria }}</option>
                            @endforeach
                        </select>
                        @error("{$base}.category") <span class="ui-error-text">{{ $message }}</span> @enderror
                    </div>
                    <div class="ui-field-group mb-3">
                        <label class="ui-label" for="inc-tipo">Tipo de daño</label>
                        <select id="inc-tipo" class="ui-select" wire:model.live="{{ $base }}.issue_type" @disabled(empty($tipos))>
                            <option value="">{{ empty($tipos) ? 'Elige primero la categoría' : 'Selecciona' }}</option>
                            @foreach ($tipos as $tipo)
                                <option value="{{ $tipo }}">{{ $tipo }}</option>
                            @endforeach
                        </select>
                        @error("{$base}.issue_type") <span class="ui-error-text">{{ $message }}</span> @enderror
                    </div>
                </div>

                <div class="ui-grid-2">
                    <div class="ui-field-group mb-3">
                        <label class="ui-label" for="inc-prioridad">Prioridad</label>
                        <select id="inc-prioridad" class="ui-select" wire:model.live="{{ $base }}.priority">
                            @foreach ($prioridades as $valor => $etiqueta)
                                <option value="{{ $valor }}">{{ $etiqueta }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="ui-field-group mb-3">
                        <label class="ui-label" for="inc-pagador">Costo a cargo de</label>
                        <select id="inc-pagador" class="ui-select" wire:model.live="{{ $base }}.cost_bearer">
                            @foreach (\App\Models\PqrsTicket::COST_BEARERS as $valor => $etiqueta)
                                <option value="{{ $valor }}">{{ $etiqueta }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <div class="ui-field-group mb-2">
                    <label class="ui-label">Fotos del daño ({{ count($inc['photos']) }}/{{ \App\Services\Inventarios\InventoryIncidentForm::MAX_PHOTOS }})</label>
                    @if (! empty($inc['photos']))
                        <div class="d-flex flex-wrap gap-2 mb-2">
                            @foreach ($inc['photos'] as $i => $foto)
                                <div class="ui-image-preview" style="width: 90px;" wire:key="inc-foto-{{ $i }}">
                                    <img src="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($foto) }}" alt="Foto {{ $i + 1 }}">
                                    <button type="button" class="ui-btn-remove-preview" wire:click="quitarFotoIncidencia('{{ $incidenciaEditando }}', {{ $i }})">
                                        <i class="fas fa-times"></i>
                                    </button>
                                </div>
                            @endforeach
                        </div>
                    @endif
                    @if (count($inc['photos']) < \App\Services\Inventarios\InventoryIncidentForm::MAX_PHOTOS)
                        <div class="ui-file-upload-box">
                            <input type="file" id="input-incidencia-foto" wire:model.live="incidenciaFoto" accept="image/*" capture="environment" class="ui-file-input">
                            <label for="input-incidencia-foto" class="ui-file-label">
                                <i class="fas fa-camera fa-2x mb-2 text-primary"></i>
                                <span>Toma o selecciona una foto</span>
                                <small class="text-muted">La foto necesita conexión a internet para subirse; lo demás se guarda sin conexión</small>
                            </label>
                            <div wire:loading wire:target="incidenciaFoto" class="ui-upload-loading">
                                <i class="fas fa-spinner fa-spin mr-2"></i> Subiendo foto...
                            </div>
                        </div>
                    @endif
                    @error('incidenciaFoto') <span class="ui-error-text">{{ $message }}</span> @enderror
                </div>
            </div>

            <div class="ui-modal-footer">
                @if ($inc['origin'] === 'manual')
                    <button type="button" class="ui-btn ui-btn-outline" wire:click="quitarIncidencia('{{ $incidenciaEditando }}')"
                            wire:confirm="¿Quitar este daño reportado?">
                        <i class="fas fa-trash"></i> Quitar
                    </button>
                @endif
                <button type="button" class="ui-btn ui-btn-primary" wire:click="cerrarIncidencia">
                    <i class="fas fa-check"></i> Listo
                </button>
            </div>
        </div>
    </div>
@endif
