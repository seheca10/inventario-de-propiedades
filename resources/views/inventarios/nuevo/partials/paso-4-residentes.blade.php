@php
    $tiposDocumento = \App\Models\InventarioResidente::TIPOS_DOCUMENTO;
    $tiposVehiculo = \App\Models\InventarioVehiculo::TIPOS;
    $maxResidentes = \App\Services\Inventarios\InventarioFormulario::MAX_RESIDENTES;
    $maxVehiculos = \App\Services\Inventarios\InventarioFormulario::MAX_VEHICULOS;
@endphp

<section class="ui-content-view">
    <header class="ui-view-header">
        <div>
            <h2>Residentes y vehículos</h2>
            <p>Quiénes vivirán en el inmueble y, si tienen, las placas de sus vehículos.</p>
        </div>
        <span class="ui-counter-badge">Último paso</span>
    </header>

    <div class="ui-form-sections-grid">

        {{-- ===== Residentes ===== --}}
        <div class="ui-form-column">
            <div class="ui-surface-card">
                <div class="ui-card-headline">
                    <i class="fas fa-users"></i>
                    <h4>Residentes</h4>
                    <span class="ui-res-count">{{ count($residentes) }} {{ count($residentes) === 1 ? 'persona' : 'personas' }}</span>
                </div>

                @error('residentes') <div class="ui-error-text mb-2">{{ $message }}</div> @enderror

                <div class="ui-res-list">
                    @foreach($residentes as $i => $residente)
                        <div class="ui-res-row" wire:key="residente-{{ $i }}-{{ $residente['id'] ?? 'nuevo' }}">
                            <div class="ui-res-row-head">
                                <span class="ui-res-num">Residente {{ $i + 1 }}</span>
                                @if(count($residentes) > 1)
                                    <button type="button" class="ui-res-remove" wire:click="quitarResidente({{ $i }})" title="Quitar residente">
                                        <i class="fas fa-trash-alt"></i>
                                    </button>
                                @endif
                            </div>

                            <div class="ui-field-group">
                                <label class="ui-label" for="residente-{{ $i }}-nombre">Nombre completo <span class="ui-required">*</span></label>
                                <input type="text" id="residente-{{ $i }}-nombre" class="ui-input @error("residentes.$i.nombre") is-invalid @enderror"
                                       wire:model="residentes.{{ $i }}.nombre" placeholder="Nombres y apellidos" autocomplete="off">
                                @error("residentes.$i.nombre") <span class="ui-error-text">{{ $message }}</span> @enderror
                            </div>

                            <div class="ui-res-doc">
                                <div class="ui-field-group">
                                    <label class="ui-label" for="residente-{{ $i }}-tipo">Tipo <span class="ui-required">*</span></label>
                                    <select id="residente-{{ $i }}-tipo" class="ui-select @error("residentes.$i.tipo_documento") is-invalid @enderror"
                                            wire:model="residentes.{{ $i }}.tipo_documento">
                                        @foreach($tiposDocumento as $codigo => $nombre)
                                            <option value="{{ $codigo }}" title="{{ $nombre }}">{{ $codigo }} · {{ $nombre }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="ui-field-group">
                                    <label class="ui-label" for="residente-{{ $i }}-doc">N° de documento <span class="ui-required">*</span></label>
                                    <input type="text" id="residente-{{ $i }}-doc" class="ui-input @error("residentes.$i.numero_documento") is-invalid @enderror"
                                           wire:model="residentes.{{ $i }}.numero_documento" placeholder="Ej. 1077084200" inputmode="text" autocomplete="off">
                                </div>
                            </div>
                            @error("residentes.$i.tipo_documento") <span class="ui-error-text">{{ $message }}</span> @enderror
                            @error("residentes.$i.numero_documento") <span class="ui-error-text">{{ $message }}</span> @enderror
                        </div>
                    @endforeach
                </div>

                @if(count($residentes) < $maxResidentes)
                    <button type="button" class="ui-btn ui-btn-outline ui-btn-block" wire:click="agregarResidente" wire:loading.attr="disabled" wire:target="agregarResidente">
                        <i class="fas fa-user-plus"></i> Agregar residente
                    </button>
                @endif
            </div>
        </div>

        {{-- ===== Vehículos ===== --}}
        <div class="ui-form-column">
            <div class="ui-surface-card">
                <div class="ui-card-headline">
                    <i class="fas fa-car"></i>
                    <h4>Vehículos</h4>
                    @if($tiene_vehiculos === 'Sí')
                        <span class="ui-res-count">{{ count($vehiculos) }} {{ count($vehiculos) === 1 ? 'vehículo' : 'vehículos' }}</span>
                    @endif
                </div>

                <div class="ui-field-group">
                    <span class="ui-label">¿Los residentes tienen vehículo? <span class="ui-required">*</span></span>
                    <div class="ui-segmented" role="radiogroup">
                        @foreach(['Sí', 'No'] as $opcion)
                            <label class="ui-segment {{ $tiene_vehiculos === $opcion ? 'is-on' : '' }}">
                                <input type="radio" name="tiene_vehiculos" value="{{ $opcion }}" wire:model.live="tiene_vehiculos">
                                {{ $opcion }}
                            </label>
                        @endforeach
                    </div>
                    @error('tiene_vehiculos') <span class="ui-error-text">{{ $message }}</span> @enderror
                </div>

                @if($tiene_vehiculos === 'Sí')
                    @error('vehiculos') <div class="ui-error-text mb-2">{{ $message }}</div> @enderror

                    <div class="ui-res-list">
                        @foreach($vehiculos as $i => $vehiculo)
                            <div class="ui-res-row" wire:key="vehiculo-{{ $i }}-{{ $vehiculo['id'] ?? 'nuevo' }}">
                                <div class="ui-res-row-head">
                                    <span class="ui-res-num">Vehículo {{ $i + 1 }}</span>
                                    <button type="button" class="ui-res-remove" wire:click="quitarVehiculo({{ $i }})" title="Quitar vehículo">
                                        <i class="fas fa-trash-alt"></i>
                                    </button>
                                </div>
                                <div class="ui-res-doc">
                                    <div class="ui-field-group">
                                        <label class="ui-label" for="vehiculo-{{ $i }}-tipo">Tipo <span class="ui-required">*</span></label>
                                        <select id="vehiculo-{{ $i }}-tipo" class="ui-select" wire:model="vehiculos.{{ $i }}.tipo">
                                            @foreach($tiposVehiculo as $tipo)
                                                <option value="{{ $tipo }}">{{ $tipo }}</option>
                                            @endforeach
                                        </select>
                                    </div>
                                    <div class="ui-field-group">
                                        <label class="ui-label" for="vehiculo-{{ $i }}-placa">Placa <span class="ui-required">*</span></label>
                                        <input type="text" id="vehiculo-{{ $i }}-placa" class="ui-input ui-placa @error("vehiculos.$i.placa") is-invalid @enderror"
                                               wire:model.blur="vehiculos.{{ $i }}.placa" placeholder="ABC123" maxlength="10" autocomplete="off" autocapitalize="characters">
                                    </div>
                                </div>
                                @error("vehiculos.$i.tipo") <span class="ui-error-text">{{ $message }}</span> @enderror
                                @error("vehiculos.$i.placa") <span class="ui-error-text">{{ $message }}</span> @enderror
                            </div>
                        @endforeach
                    </div>

                    @if(count($vehiculos) < $maxVehiculos)
                        <button type="button" class="ui-btn ui-btn-outline ui-btn-block" wire:click="agregarVehiculo" wire:loading.attr="disabled" wire:target="agregarVehiculo">
                            <i class="fas fa-plus"></i> Agregar vehículo
                        </button>
                    @endif
                @elseif($tiene_vehiculos === 'No')
                    <p class="ui-res-empty"><i class="fas fa-check-circle"></i> Sin vehículos registrados.</p>
                @endif
            </div>
        </div>
    </div>

    <!-- Acciones finales -->
    <footer class="ui-actions-footer">
        <button type="button" class="ui-btn ui-btn-outline" wire:click="irAPaso(3)">
            <i class="fas fa-arrow-left"></i> Inspección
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

    @if($errors->any())
        <div class="ui-alert-notice mt-3">
            <i class="fas fa-exclamation-circle text-danger"></i>
            Hay {{ $errors->count() }} {{ $errors->count() === 1 ? 'dato' : 'datos' }} por revisar. Están marcados en rojo.
        </div>
    @endif
</section>
