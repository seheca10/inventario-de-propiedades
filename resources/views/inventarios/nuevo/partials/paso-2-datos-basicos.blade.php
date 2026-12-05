<section class="ui-content-view">
    <header class="ui-view-header">
        <div>
            <h2>Ficha del Inmueble y Contrato</h2>
            <p>Completa la información formal, características físicas, llaves y lecturas de medidores.</p>
        </div>
        <span class="ui-counter-badge">Paso 2 de 4</span>
    </header>

    {{-- Tipo de inventario: define, entre otras cosas, quién paga por defecto los daños encontrados. --}}
    <div class="ui-surface-card" style="margin-bottom: 1.25rem;">
        <div class="ui-card-headline">
            <i class="fas fa-exchange-alt"></i>
            <h4>Tipo de inventario <span class="ui-required">*</span></h4>
        </div>
        <div class="ui-grid-2">
            @foreach ([
                \App\Models\Inventario::TYPE_MOVE_IN => ['Entrega', 'El arrendatario recibe el inmueble.', 'fa-key'],
                \App\Models\Inventario::TYPE_MOVE_OUT => ['Recepción', 'El arrendatario devuelve el inmueble.', 'fa-door-open'],
            ] as $valor => [$titulo, $ayuda, $icono])
                <label class="ui-field-group" style="cursor: pointer; border: 2px solid {{ ($inventario['inventory_type'] ?? '') === $valor ? '#1a3c5e' : '#dee2e6' }}; border-radius: .5rem; padding: .75rem 1rem; margin: 0;">
                    <input type="radio" wire:model.live="inventario.inventory_type" value="{{ $valor }}" style="margin-right: .5rem;">
                    <i class="fas {{ $icono }}" style="margin-right: .35rem;"></i><strong>{{ $titulo }}</strong>
                    <small class="d-block text-muted" style="margin-left: 1.5rem;">{{ $ayuda }}</small>
                </label>
            @endforeach
        </div>
        @error('inventario.inventory_type') <span class="ui-error-text">{{ $message }}</span> @enderror
    </div>

    <div class="ui-form-sections-grid">

        <!-- ================= COLUMNA IZQUIERDA ================= -->
        <div class="ui-form-column">
            
            <!-- 1. Datos del Arrendatario -->
            <div class="ui-surface-card">
                <div class="ui-card-headline">
                    <i class="fas fa-user-circle"></i>
                    <h4>Información del Arrendatario</h4>
                </div>

                <div class="ui-field-group">
                    <label class="ui-label">Nombre del Arrendatario <span class="ui-required">*</span></label>
                    <input type="text" class="ui-input @error('inventario.arrendatario') is-invalid @enderror" 
                            wire:model="inventario.arrendatario" placeholder="Nombre completo">
                    @error('inventario.arrendatario') <span class="ui-error-text">{{ $message }}</span> @enderror
                </div>

                <div class="ui-grid-2">
                    <div class="ui-field-group">
                        <label class="ui-label">Identificación (C.C. / NIT) <span class="ui-required">*</span></label>
                        <input type="text" class="ui-input @error('inventario.numero_identificacion_arrendatario') is-invalid @enderror" 
                               wire:model="inventario.numero_identificacion_arrendatario" placeholder="Ej. 10203040">
                        @error('inventario.numero_identificacion_arrendatario') <span class="ui-error-text">{{ $message }}</span> @enderror
                    </div>
                    <div class="ui-field-group">
                        <label class="ui-label">Correo Electrónico <span class="ui-required">*</span></label>
                        <input type="email" class="ui-input @error('inventario.corre_electronico_arrendatario') is-invalid @enderror" 
                                wire:model="inventario.corre_electronico_arrendatario" placeholder="correo@ejemplo.com">
                        @error('inventario.corre_electronico_arrendatario') <span class="ui-error-text">{{ $message }}</span> @enderror
                    </div>
                </div>
            </div>

            <!-- 2. Información del Contrato y Registro -->
            <div class="ui-surface-card">
                <div class="ui-card-headline">
                    <i class="fas fa-file-signature"></i>
                    <h4>Contrato y Registro Jurídico</h4>
                </div>

                <div class="ui-grid-2">
                    <div class="ui-field-group">
                        <label class="ui-label">N° de Contrato <span class="ui-required">*</span></label>
                        <input type="text" class="ui-input @error('inventario.numero_contrato') is-invalid @enderror" 
                                wire:model="inventario.numero_contrato" placeholder="CNT-001">
                        @error('inventario.numero_contrato') <span class="ui-error-text">{{ $message }}</span> @enderror
                    </div>
                    <div class="ui-field-group">
                        <label class="ui-label">Tipo de Contrato <span class="ui-required">*</span></label>
                        <select class="ui-select @error('inventario.tipo_de_contrato') is-invalid @enderror" wire:model="inventario.tipo_de_contrato">
                            <option value="">Seleccione...</option>
                            <option value="Arrendamiento">Arrendamiento</option>
                            <option value="Venta">Venta</option>
                            <option value="Administración">Administración</option>
                        </select>
                        @error('inventario.tipo_de_contrato') <span class="ui-error-text">{{ $message }}</span> @enderror
                    </div>
                </div>

                <div class="ui-grid-2">
                    <div class="ui-field-group">
                        <label class="ui-label">Fecha del Inventario <span class="ui-required">*</span></label>
                        <input type="date" class="ui-input @error('inventario.fecha') is-invalid @enderror" wire:model="inventario.fecha">
                        @error('inventario.fecha') <span class="ui-error-text">{{ $message }}</span> @enderror
                    </div>
                    <div class="ui-field-group">
                        <label class="ui-label">Asesor Responsable</label>
                        <input type="text" class="ui-input" wire:model="inventario.nombre_asesor" placeholder="Nombre asesor">
                    </div>
                </div>

                <div class="ui-grid-2">
                    <div class="ui-field-group">
                        <label class="ui-label">Folio Matrícula Inmobiliaria (FMI) <span class="ui-required">*</span></label>
                        <input type="text" class="ui-input @error('inventario.fmi') is-invalid @enderror" 
                               wire:model="inventario.fmi" placeholder="Ej. 001-123456">
                        @error('inventario.fmi') <span class="ui-error-text">{{ $message }}</span> @enderror
                    </div>
                    <div class="ui-field-group">
                        <label class="ui-label">N° Código Inmueble <span class="ui-required">*</span></label>
                        <input type="text" class="ui-input @error('inventario.numero_inmueble') is-invalid @enderror" 
                               wire:model="inventario.numero_inmueble" placeholder="Código interno">
                        @error('inventario.numero_inmueble') <span class="ui-error-text">{{ $message }}</span> @enderror
                    </div>
                </div>
            </div>

            <!-- 3. Ubicación del Inmueble -->
            <div class="ui-surface-card">
                <div class="ui-card-headline">
                    <i class="fas fa-map-marked-alt"></i>
                    <h4>Ubicación y Dirección</h4>
                </div>

                <div class="ui-field-group">
                    <label class="ui-label">Dirección Completa <span class="ui-required">*</span></label>
                    <input type="text" class="ui-input @error('inventario.direccion') is-invalid @enderror" 
                            wire:model="inventario.direccion" placeholder="Calle / Carrera # -">
                    @error('inventario.direccion') <span class="ui-error-text">{{ $message }}</span> @enderror
                </div>

                <div class="ui-grid-2">
                    <!-- SELECT DE CONDOMINIO DINÁMICO -->
                    <div class="ui-field-group">
                        <label class="ui-label">Condominio / Conjunto <span class="ui-required">*</span></label>
                        <select class="ui-select @error('inventario.condominio') is-invalid @enderror" wire:model="inventario.condominio">
                            <option value="">Seleccione un condominio...</option>
                            @foreach($condominios as $condo)
                                <option value="{{ $condo->id }}">{{ $condo->nombre }}</option>
                            @endforeach
                        </select>
                        @error('inventario.condominio') <span class="ui-error-text">{{ $message }}</span> @enderror
                    </div>

                    <div class="ui-field-group">
                        <label class="ui-label">Nombre / Tipo Inmueble <span class="ui-required">*</span></label>
                        <input type="text" class="ui-input @error('inventario.inmueble') is-invalid @enderror" 
                               wire:model="inventario.inmueble" placeholder="Ej. Casa 5 o Local 1">
                        @error('inventario.inmueble') <span class="ui-error-text">{{ $message }}</span> @enderror
                    </div>
                </div>

                {{-- Dirección de la unidad: agrupación (o ninguna) + unidad. Las etapas son condominios aparte. --}}
                @php
                    $agrupaciones = \App\Support\UnitAddress::GROUPING_TYPES;
                    $unidades = \App\Support\UnitAddress::UNIT_TYPES;
                    $agrupacion = $inventario['grouping_type'] ?? '';
                @endphp
                <div class="ui-grid-2">
                    <div class="ui-field-group">
                        <label class="ui-label">Agrupación</label>
                        <select class="ui-select @error('inventario.grouping_type') is-invalid @enderror" wire:model.live="inventario.grouping_type">
                            @foreach ($agrupaciones as $valor => $etiqueta)
                                <option value="{{ $valor }}">{{ $etiqueta }}</option>
                            @endforeach
                            <option value="">Sin agrupación</option>
                        </select>
                        @error('inventario.grouping_type') <span class="ui-error-text">{{ $message }}</span> @enderror
                    </div>
                    @if ($agrupacion !== '')
                        <div class="ui-field-group">
                            <label class="ui-label">{{ $agrupaciones[$agrupacion] ?? 'Agrupación' }} N° <span class="ui-required">*</span></label>
                            <input type="text" class="ui-input @error('inventario.torre') is-invalid @enderror"
                                   wire:model="inventario.torre" placeholder="Ej. 3">
                            @error('inventario.torre') <span class="ui-error-text">{{ $message }}</span> @enderror
                        </div>
                    @endif
                </div>

                <div class="ui-grid-2">
                    <div class="ui-field-group">
                        <label class="ui-label">Unidad <span class="ui-required">*</span></label>
                        <select class="ui-select @error('inventario.unit_type') is-invalid @enderror" wire:model.live="inventario.unit_type">
                            @foreach ($unidades as $valor => $etiqueta)
                                <option value="{{ $valor }}">{{ $etiqueta }}</option>
                            @endforeach
                        </select>
                        @error('inventario.unit_type') <span class="ui-error-text">{{ $message }}</span> @enderror
                    </div>
                    <div class="ui-field-group">
                        <label class="ui-label">{{ $unidades[$inventario['unit_type'] ?? 'apartment'] ?? 'Unidad' }} N° <span class="ui-required">*</span></label>
                        <input type="text" class="ui-input @error('inventario.numero_apartamento') is-invalid @enderror"
                               wire:model="inventario.numero_apartamento" placeholder="Ej. 401 o 2B">
                        @error('inventario.numero_apartamento') <span class="ui-error-text">{{ $message }}</span> @enderror
                    </div>
                </div>
            </div>

            <!-- 4. Lecturas de Medidores de Servicios (Opcionales) -->
            <div class="ui-surface-card">
                <div class="ui-card-headline">
                    <i class="fas fa-tachometer-alt"></i>
                    <h4>Lectura de Medidores de Servicios</h4>
                </div>

                <div class="ui-field-group">
                    <label class="ui-label">Lectura Contador Luz (kWh)</label>
                    <input type="text" inputmode="decimal" class="ui-input" wire:model="inventario.lectura_medidor_luz" placeholder="Lectura medidor de energía">
                    @error('inventario.lectura_medidor_luz') <span class="ui-error-text">{{ $message }}</span> @enderror
                </div>

                <div class="ui-grid-2">
                    <div class="ui-field-group">
                        <label class="ui-label">Lectura Contador Agua (m³)</label>
                        <input type="text" inputmode="decimal" class="ui-input" wire:model="inventario.lectura_medidor_agua" placeholder="Lectura acueducto">
                        @error('inventario.lectura_medidor_agua') <span class="ui-error-text">{{ $message }}</span> @enderror
                    </div>
                    <div class="ui-field-group">
                        <label class="ui-label">Lectura Contador Gas (m³)</label>
                        <input type="text" inputmode="decimal" class="ui-input" wire:model="inventario.lectura_medidor_gas" placeholder="Lectura gas natural">
                        @error('inventario.lectura_medidor_gas') <span class="ui-error-text">{{ $message }}</span> @enderror
                    </div>
                </div>
            </div>

        </div>

        <!-- ================= COLUMNA DERECHA ================= -->
        <div class="ui-form-column">
            
            <!-- 5. Especificaciones Físicas y Dimensiones -->
            <div class="ui-surface-card">
                <div class="ui-card-headline">
                    <i class="fas fa-ruler-combined"></i>
                    <h4>Dimensiones y Distribución Principal</h4>
                </div>

                <div class="ui-grid-2">
                    <div class="ui-field-group">
                        <label class="ui-label">Tipo de Propiedad <span class="ui-required">*</span></label>
                        <input type="text" class="ui-input ui-input-readonly" wire:model="inventario.tipo_de_propiedad" readonly>
                        @error('inventario.tipo_de_propiedad') <span class="ui-error-text">{{ $message }}</span> @enderror
                    </div>
                    <div class="ui-field-group">
                        <label class="ui-label">Área Construida (m²) <span class="ui-required">*</span></label>
                        <input type="number" step="0.01" class="ui-input @error('inventario.metros') is-invalid @enderror" 
                               wire:model="inventario.metros" placeholder="Ej. 85">
                        @error('inventario.metros') <span class="ui-error-text">{{ $message }}</span> @enderror
                    </div>
                </div>

                <div class="ui-grid-2">
                    <div class="ui-field-group">
                        <label class="ui-label">N° de Habitaciones / Alcobas <span class="ui-required">*</span></label>
                        <input type="number" min="0" class="ui-input @error('inventario.alcobas') is-invalid @enderror" 
                               wire:model="inventario.alcobas" placeholder="Total habitaciones">
                        @error('inventario.alcobas') <span class="ui-error-text">{{ $message }}</span> @enderror
                    </div>
                    <div class="ui-field-group">
                        <label class="ui-label">N° de Baños <span class="ui-required">*</span></label>
                        <input type="number" min="0" class="ui-input @error('inventario.banos') is-invalid @enderror" 
                               wire:model="inventario.banos" placeholder="Total baños">
                        @error('inventario.banos') <span class="ui-error-text">{{ $message }}</span> @enderror
                    </div>
                </div>
            </div>

            <!-- 6. Áreas Complementarias y Dependencias -->
            <div class="ui-surface-card">
                <div class="ui-card-headline">
                    <i class="fas fa-door-open"></i>
                    <h4>Dependencias y Áreas Anexas</h4>
                </div>

                <div class="ui-grid-2">
                    <div class="ui-field-group">
                        <label class="ui-label">¿Tiene Garaje? <span class="ui-required">*</span></label>
                        <select class="ui-select @error('inventario.garaje') is-invalid @enderror" wire:model="inventario.garaje">
                            <option value="No">No</option>
                            <option value="Sí">Sí</option>
                        </select>
                        @error('inventario.garaje') <span class="ui-error-text">{{ $message }}</span> @enderror
                    </div>
                    <div class="ui-field-group">
                        <label class="ui-label">¿Tiene Depósito? <span class="ui-required">*</span></label>
                        <select class="ui-select @error('inventario.deposito') is-invalid @enderror" wire:model="inventario.deposito">
                            <option value="No">No</option>
                            <option value="Sí">Sí</option>
                        </select>
                        @error('inventario.deposito') <span class="ui-error-text">{{ $message }}</span> @enderror
                    </div>
                </div>

                <div class="ui-grid-2">
                    <div class="ui-field-group">
                        <label class="ui-label">¿Tiene Patio? <span class="ui-required">*</span></label>
                        <select class="ui-select @error('inventario.patio') is-invalid @enderror" wire:model="inventario.patio">
                            <option value="No">No</option>
                            <option value="Sí">Sí</option>
                        </select>
                        @error('inventario.patio') <span class="ui-error-text">{{ $message }}</span> @enderror
                    </div>
                    <div class="ui-field-group">
                        <label class="ui-label">¿Tiene Jardín? <span class="ui-required">*</span></label>
                        <select class="ui-select @error('inventario.jardin') is-invalid @enderror" wire:model="inventario.jardin">
                            <option value="No">No</option>
                            <option value="Sí">Sí</option>
                        </select>
                        @error('inventario.jardin') <span class="ui-error-text">{{ $message }}</span> @enderror
                    </div>
                </div>

                <div class="ui-grid-2">
                    <div class="ui-field-group">
                        <label class="ui-label">¿Alcoba de Servicio? <span class="ui-required">*</span></label>
                        <select class="ui-select @error('inventario.alcoba_de_servicio') is-invalid @enderror" wire:model="inventario.alcoba_de_servicio">
                            <option value="No">No</option>
                            <option value="Sí">Sí</option>
                        </select>
                        @error('inventario.alcoba_de_servicio') <span class="ui-error-text">{{ $message }}</span> @enderror
                    </div>
                    <div class="ui-field-group">
                        <label class="ui-label">¿Baño de Servicio? <span class="ui-required">*</span></label>
                        <select class="ui-select @error('inventario.bano_de_servicio') is-invalid @enderror" wire:model="inventario.bano_de_servicio">
                            <option value="No">No</option>
                            <option value="Sí">Sí</option>
                        </select>
                        @error('inventario.bano_de_servicio') <span class="ui-error-text">{{ $message }}</span> @enderror
                    </div>
                </div>
            </div>

            <!-- 7. Climatización y Gas -->
            <div class="ui-surface-card">
                <div class="ui-card-headline">
                    <i class="fas fa-snowflake"></i>
                    <h4>Climatización y Calentadores</h4>
                </div>

                <div class="ui-grid-2">
                    <div class="ui-field-group">
                        <label class="ui-label">Aires Acondicionados <span class="ui-required">*</span></label>
                        <input type="number" min="0" class="ui-input @error('inventario.aires_acondicinados') is-invalid @enderror" 
                               wire:model="inventario.aires_acondicinados" placeholder="0">
                        @error('inventario.aires_acondicinados') <span class="ui-error-text">{{ $message }}</span> @enderror
                    </div>
                    <div class="ui-field-group">
                        <label class="ui-label">Controles de A/A <span class="ui-required">*</span></label>
                        <input type="number" min="0" class="ui-input @error('inventario.controles_aires_acondicinados') is-invalid @enderror" 
                               wire:model="inventario.controles_aires_acondicinados" placeholder="0">
                        @error('inventario.controles_aires_acondicinados') <span class="ui-error-text">{{ $message }}</span> @enderror
                    </div>
                </div>

                <div class="ui-field-group">
                    <label class="ui-label">Ventiladores de Techo / Pared <span class="ui-required">*</span></label>
                    <input type="number" min="0" class="ui-input @error('inventario.ventiladores') is-invalid @enderror" 
                           wire:model="inventario.ventiladores" placeholder="0">
                    @error('inventario.ventiladores') <span class="ui-error-text">{{ $message }}</span> @enderror
                </div>

                <div class="ui-grid-2">
                    <div class="ui-field-group">
                        <label class="ui-label">Calentador de Agua <span class="ui-required">*</span></label>
                        <select class="ui-select @error('inventario.calentador_de_agua') is-invalid @enderror" wire:model="inventario.calentador_de_agua">
                            <option value="No">No</option>
                            <option value="Sí">Sí</option>
                        </select>
                        @error('inventario.calentador_de_agua') <span class="ui-error-text">{{ $message }}</span> @enderror
                    </div>
                    <div class="ui-field-group">
                        <label class="ui-label">Calentador de Gas <span class="ui-required">*</span></label>
                        <select class="ui-select @error('inventario.calentador_de_gas') is-invalid @enderror" wire:model="inventario.calentador_de_gas">
                            <option value="No">No</option>
                            <option value="Sí">Sí</option>
                        </select>
                        @error('inventario.calentador_de_gas') <span class="ui-error-text">{{ $message }}</span> @enderror
                    </div>
                </div>
            </div>

            <!-- 8. Control de Llaves Entregadas -->
            <div class="ui-surface-card">
                <div class="ui-card-headline">
                    <i class="fas fa-key"></i>
                    <h4>Control de Llaves Entregadas</h4>
                </div>

                <div class="ui-grid-2">
                    <div class="ui-field-group">
                        <label class="ui-label">Llaves Principales / Acceso <span class="ui-required">*</span></label>
                        <input type="number" min="0" class="ui-input @error('inventario.numero_de_llaves') is-invalid @enderror" 
                               wire:model="inventario.numero_de_llaves" placeholder="0">
                        @error('inventario.numero_de_llaves') <span class="ui-error-text">{{ $message }}</span> @enderror
                    </div>
                    <div class="ui-field-group">
                        <label class="ui-label">Llaves de Habitaciones <span class="ui-required">*</span></label>
                        <input type="number" min="0" class="ui-input @error('inventario.numero_de_llaves_habitaciones') is-invalid @enderror" 
                               wire:model="inventario.numero_de_llaves_habitaciones" placeholder="0">
                        @error('inventario.numero_de_llaves_habitaciones') <span class="ui-error-text">{{ $message }}</span> @enderror
                    </div>
                </div>

                <div class="ui-field-group">
                    <label class="ui-label">Llaves de Depósitos / Candados <span class="ui-required">*</span></label>
                    <input type="number" min="0" class="ui-input @error('inventario.numero_de_llaves_depositos') is-invalid @enderror" 
                           wire:model="inventario.numero_de_llaves_depositos" placeholder="0">
                    @error('inventario.numero_de_llaves_depositos') <span class="ui-error-text">{{ $message }}</span> @enderror
                </div>
            </div>

        </div>

    </div>

    <!-- Barra de Acciones y Navegación -->
    <footer class="ui-actions-footer">
        {{-- El progreso queda guardado: se puede salir y retomar desde "Inventarios en curso". --}}
        <button type="button" class="ui-btn ui-btn-outline" wire:click="continuarDespues">
            <i class="fas fa-pause"></i> Continuar después
        </button>
        <button type="button" class="ui-btn ui-btn-primary" wire:click="irAPaso(3)">
            Continuar a Inspección <i class="fas fa-arrow-right"></i>
        </button>
    </footer>
</section>