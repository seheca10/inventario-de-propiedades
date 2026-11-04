<div class="container-fluid pt-4" x-data>
    {{-- Mensaje de éxito --}}
    @if (session()->has('message'))
        <div class="alert alert-success alert-dismissible shadow-sm">
            <button type="button" class="close" data-dismiss="alert" aria-hidden="true">&times;</button>
            <h5><i class="icon fas fa-check"></i> ¡Operación completada!</h5>
            {{ session('message') }}
        </div>
    @endif

    {{-- Navegación de Pasos --}}
    <div class="card shadow-sm mb-4">
        <div class="card-body">
            <div class="row">
                @foreach([1 => 'Datos Básicos', 2 => 'Inspección'] as $i => $label)
                    <div class="col-6">
                        <button type="button"
                                wire:click="irAPaso({{ $i }})"
                                class="btn btn-block {{ $paso == $i ? 'btn-primary' : ($paso > $i ? 'btn-success' : 'btn-default') }}">
                            {{ $label }}
                        </button>
                    </div>
                @endforeach
            </div>
        </div>
    </div>

    @if($paso == 1)
        {{-- PASO 1: DATOS BÁSICOS COMPLETO --}}
        <div class="card card-outline card-info">
            <div class="card-header">
                <h3 class="card-title">Datos del Inventario #{{ $inventarioId }}</h3>
            </div>
            <div class="card-body">
                <div class="row">
                    <div class="col-md-3 form-group">
                        <label>Fecha *</label>
                        <input type="date"
                               wire:key="fecha-{{ $inventarioId }}"
                               class="form-control @error('inventario.fecha') is-invalid @enderror"
                               wire:model="inventario.fecha">
                        @error('inventario.fecha') <span class="invalid-feedback">{{ $message }}</span> @enderror
                    </div>
                    <div class="col-md-3 form-group">
                        <label>Tipo de propiedad *</label>
                        <input type="text" class="form-control" wire:model="inventario.tipo_de_propiedad">
                    </div>
                    <div class="col-md-3 form-group">
                        <label>Tipo de contrato *</label>
                        <input type="text" class="form-control" wire:model="inventario.tipo_de_contrato">
                    </div>
                    <div class="col-md-3 form-group">
                        <label>Número de contrato *</label>
                        <input type="text" class="form-control" wire:model="inventario.numero_contrato">
                    </div>
                </div>

                <div class="row">
                    <div class="col-md-4 form-group">
                        <label>Arrendatario *</label>
                        <input type="text" class="form-control" wire:model="inventario.arrendatario">
                    </div>
                    <div class="col-md-4 form-group">
                        <label>Identificación del arrendatario *</label>
                        <input type="text" class="form-control" wire:model="inventario.numero_identificacion_arrendatario">
                    </div>
                    <div class="col-md-4 form-group">
                        <label>Nombre Asesor</label>
                        <input type="text" class="form-control" wire:model="inventario.nombre_asesor">
                    </div>
                </div>

                <div class="row">
                    <div class="col-md-6 form-group">
                        <label>Correo electrónico *</label>
                        <input type="email" class="form-control" wire:model="inventario.corre_electronico_arrendatario">
                    </div>
                    <div class="col-md-6 form-group">
                        <label>FMI *</label>
                        <input type="text" class="form-control" wire:model="inventario.fmi">
                    </div>
                </div>

                <div class="row">
                    <div class="col-md-6 form-group">
                        <label>Inmueble *</label>
                        <input type="text" class="form-control" wire:model="inventario.inmueble">
                    </div>
                    <div class="col-md-6 form-group">
                        <label>Número de inmueble *</label>
                        <input type="text" class="form-control" wire:model="inventario.numero_inmueble">
                    </div>
                </div>

                <div class="row">
                    <div class="col-md-6 form-group">
                        <label>Condominio *</label>
                        <input type="text" class="form-control" wire:model="inventario.condominio">
                    </div>
                    <div class="col-md-6 form-group">
                        <label>Dirección *</label>
                        <input type="text" class="form-control" wire:model="inventario.direccion">
                    </div>
                </div>

                <div class="row">
                    <div class="col-md-4 form-group">
                        <label>Torre *</label>
                        <input type="text" class="form-control" wire:model="inventario.torre">
                    </div>
                    <div class="col-md-4 form-group">
                        <label>Apartamento / Casa *</label>
                        <input type="text" class="form-control" wire:model="inventario.numero_apartamento">
                    </div>
                    <div class="col-md-4 form-group">
                        <label>Metros m² *</label>
                        <input type="number" step="0.01" class="form-control" wire:model="inventario.metros">
                    </div>
                </div>

                <div class="row">
                    <div class="col-md-3 form-group">
                        <label>Alcobas *</label>
                        <input type="number" min="0" class="form-control" wire:model="inventario.alcobas">
                    </div>
                    <div class="col-md-3 form-group">
                        <label>Baños *</label>
                        <input type="number" min="0" class="form-control" wire:model="inventario.banos">
                    </div>
                    <div class="col-md-3 form-group">
                        <label>Garaje *</label>
                        <select class="form-control" wire:model="inventario.garaje">
                            <option value="">Seleccione</option>
                            <option value="Sí">Sí</option>
                            <option value="No">No</option>
                        </select>
                    </div>
                    <div class="col-md-3 form-group">
                        <label>Depósito *</label>
                        <select class="form-control" wire:model="inventario.deposito">
                            <option value="">Seleccione</option>
                            <option value="Sí">Sí</option>
                            <option value="No">No</option>
                        </select>
                    </div>
                </div>

                <div class="row">
                    <div class="col-md-3 form-group">
                        <label>Patio *</label>
                        <select class="form-control" wire:model="inventario.patio">
                            <option value="">Seleccione</option>
                            <option value="Sí">Sí</option>
                            <option value="No">No</option>
                        </select>
                    </div>
                    <div class="col-md-3 form-group">
                        <label>Jardín *</label>
                        <select class="form-control" wire:model="inventario.jardin">
                            <option value="">Seleccione</option>
                            <option value="Sí">Sí</option>
                            <option value="No">No</option>
                        </select>
                    </div>
                    <div class="col-md-3 form-group">
                        <label>Alcoba de servicio *</label>
                        <select class="form-control" wire:model="inventario.alcoba_de_servicio">
                            <option value="">Seleccione</option>
                            <option value="Sí">Sí</option>
                            <option value="No">No</option>
                        </select>
                    </div>
                    <div class="col-md-3 form-group">
                        <label>Baño de servicio *</label>
                        <select class="form-control" wire:model="inventario.bano_de_servicio">
                            <option value="">Seleccione</option>
                            <option value="Sí">Sí</option>
                            <option value="No">No</option>
                        </select>
                    </div>
                </div>

                <div class="row">
                    <div class="col-md-3 form-group">
                        <label>Sala de TV *</label>
                        <select class="form-control" wire:model="inventario.sala_de_tv">
                            <option value="">Seleccione</option>
                            <option value="Sí">Sí</option>
                            <option value="No">No</option>
                        </select>
                    </div>
                    <div class="col-md-3 form-group">
                        <label>Calentador de agua *</label>
                        <select class="form-control" wire:model="inventario.calentador_de_agua">
                            <option value="">Seleccione</option>
                            <option value="Sí">Sí</option>
                            <option value="No">No</option>
                        </select>
                    </div>
                    <div class="col-md-3 form-group">
                        <label>Calentador de gas *</label>
                        <select class="form-control" wire:model="inventario.calentador_de_gas">
                            <option value="">Seleccione</option>
                            <option value="Sí">Sí</option>
                            <option value="No">No</option>
                        </select>
                    </div>
                    <div class="col-md-3 form-group">
                        <label>Estado del inventario</label>
                        <input type="text" class="form-control" wire:model="inventario.estado">
                    </div>
                </div>

                <div class="row">
                    <div class="col-md-3 form-group">
                        <label>Aires acondicionados</label>
                        <input type="number" min="0" class="form-control" wire:model="inventario.aires_acondicinados">
                    </div>
                    <div class="col-md-3 form-group">
                        <label>Controles aires ac.</label>
                        <input type="number" min="0" class="form-control" wire:model="inventario.controles_aires_acondicinados">
                    </div>
                    <div class="col-md-3 form-group">
                        <label>Ventiladores</label>
                        <input type="number" min="0" class="form-control" wire:model="inventario.ventiladores">
                    </div>
                    <div class="col-md-3 form-group">
                        <label>Número de llaves</label>
                        <input type="number" min="0" class="form-control" wire:model="inventario.numero_de_llaves">
                    </div>
                </div>

                <div class="row">
                    <div class="col-md-6 form-group">
                        <label>Llaves depósitos</label>
                        <input type="number" min="0" class="form-control" wire:model="inventario.numero_de_llaves_depositos">
                    </div>
                    <div class="col-md-6 form-group">
                        <label>Llaves habitaciones</label>
                        <input type="number" min="0" class="form-control" wire:model="inventario.numero_de_llaves_habitaciones">
                    </div>
                </div>

                <div class="row">
                    <div class="col-md-4 form-group">
                        <label>Lectura medidor luz</label>
                        <input type="text" class="form-control" wire:model="inventario.lectura_medidor_luz">
                    </div>
                    <div class="col-md-4 form-group">
                        <label>Lectura medidor agua</label>
                        <input type="text" class="form-control" wire:model="inventario.lectura_medidor_agua">
                    </div>
                    <div class="col-md-4 form-group">
                        <label>Lectura medidor gas</label>
                        <input type="text" class="form-control" wire:model="inventario.lectura_medidor_gas">
                    </div>
                </div>
            </div>
            <div class="card-footer">
                <button wire:click="irAPaso(2)" class="btn btn-primary float-right">
                    Continuar a Inspección <i class="fas fa-arrow-right"></i>
                </button>
            </div>
        </div>
    @endif

    @if($paso == 2)
        {{-- PASO 2: INSPECCIÓN Y CAMPOS DINÁMICOS --}}
        <div class="card card-outline card-success">
            <div class="card-header">
                <h3 class="card-title">Inspección de la Propiedad</h3>
                <div class="card-tools">
                    <button type="button"
                            class="btn btn-sm btn-outline-info"
                            wire:click="abrirObservacionModal('general', 'Observación General')">
                        <i class="fas fa-comment"></i> Observación general
                    </button>
                </div>
            </div>

            <div class="card-body">
                {{-- Iteración de Secciones Generales Dinámicas --}}
                @foreach($secciones as $seccionKey => $seccion)
                    @php $secId = $seccion['id'] ?? $seccionKey; @endphp
                    <div class="card card-outline card-secondary mb-4">
                        <div class="card-header">
                            <h3 class="card-title">{{ $seccion['titulo'] ?? $seccion['nombre'] ?? 'Sección' }}</h3>
                            <div class="card-tools">
                                <button type="button"
                                        class="btn btn-sm btn-outline-info"
                                        wire:click="abrirObservacionModal('{{ $secId }}', '{{ $seccion['titulo'] ?? $seccion['nombre'] ?? 'Sección' }}')">
                                    <i class="fas fa-comment"></i> Observación
                                </button>
                            </div>
                        </div>
                        <div class="card-body">
                            <div class="row">
                                @php 
                                    $items = $seccion['campos'] ?? $seccion['elementos'] ?? $seccion['items'] ?? []; 
                                @endphp
                                @foreach($items as $campoKey => $campo)
                                    @php $cId = is_array($campo) ? ($campo['id'] ?? $campoKey) : $campoKey; @endphp
                                    <div class="col-md-3 form-group">
                                        <label>{{ is_array($campo) ? ($campo['nombre'] ?? $campo['titulo'] ?? '') : $campo }}</label>
                                        <select wire:model="valoresCamposKeyed.{{ $cId }}" class="form-control">
                                            <option value="Bueno">Bueno</option>
                                            <option value="Regular">Regular</option>
                                            <option value="Malo">Malo</option>
                                            <option value="N/A">N/A</option>
                                        </select>
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    </div>
                @endforeach

                {{-- Sección Dinámica: Habitaciones --}}
                {{-- @if(count($habitaciones) > 0) --}}
                @if(is_array($habitaciones) && count($habitaciones) > 0)
                    <div class="card card-outline card-primary mb-4">
                        <div class="card-header"><h3 class="card-title">Habitaciones</h3></div>
                        <div class="card-body">
                            @foreach($habitaciones as $index => $hab)
                                <div class="card mb-3">
                                    <div class="card-header bg-light"><strong>{{ $hab['nombre_habitacion'] ?? 'Habitación ' . ($index + 1) }}</strong></div>
                                    <div class="card-body">
                                        <div class="row">
                                            {{-- Aquí recorremos los campos dinámicamente --}}
                                            @foreach($hab as $campo => $valor)
                                                @if(!in_array($campo, ['id', 'propiedad_id', 'created_at', 'updated_at', 'nombre_habitacion']))
                                                    <div class="col-md-3 form-group">
                                                        <label>{{ $this->formatNombreCampo($campo) }}</label>
                                                        <select wire:model="habitaciones.{{ $index }}.{{ $campo }}" class="form-control">
                                                            <option value="Bueno">Bueno</option>
                                                            <option value="Regular">Regular</option>
                                                            <option value="Malo">Malo</option>
                                                            <option value="N/A">N/A</option>
                                                        </select>
                                                    </div>
                                                @endif
                                            @endforeach
                                        </div>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    </div>
                @endif

                {{-- Sección Dinámica: Baños Adicionales --}}
                {{-- @if(count($banosAdicionales) > 0) --}}
                @if(is_array($banosAdicionales) && count($banosAdicionales) > 0)
                    <div class="card card-outline card-warning mb-4">
                        <div class="card-header">
                            <h3 class="card-title">Baños Adicionales</h3>
                        </div>
                        <div class="card-body">
                            @foreach($banosAdicionales as $index => $bano)
                                <div class="card card-outline card-secondary mb-4">
                                    <div class="card-header">
                                        <h3 class="card-title">
                                            {{ $bano['nombre'] ?? 'Baño adicional ' . ($index + 1) }}
                                        </h3>
                                        <div class="card-tools">
                                            <button type="button" class="btn btn-sm btn-outline-info"
                                                    wire:click="abrirObservacionModal('{{ $bano['id'] }}', '{{ $bano['nombre'] ?? 'Baño ' . ($index + 1) }}')">
                                                <i class="fas fa-comment"></i> Observación
                                            </button>
                                        </div>
                                    </div>
                                    <div class="card-body">
                                        <div class="row">
                                            {{-- ITERAMOS DIRECTAMENTE SOBRE LAS COLUMNAS DEL BAÑO --}}
                                            @foreach($bano as $campo => $valor)
                                                {{-- Filtramos las columnas que NO son campos de inspección --}}
                                                @if(!in_array($campo, ['id', 'propiedad_id', 'habitacion_id', 'created_at', 'updated_at', 'deleted_at', 'nombre', 'evidencias']))
                                                    <div class="col-md-3 form-group">
                                                        <label>{{ $this->formatNombreCampo($campo) }}</label>
                                                        <select wire:model="banosAdicionales.{{ $index }}.{{ $campo }}" class="form-control">
                                                            <option value="Bueno">Bueno</option>
                                                            <option value="Regular">Regular</option>
                                                            <option value="Malo">Malo</option>
                                                            <option value="N/A">N/A</option>
                                                        </select>
                                                    </div>
                                                @endif
                                            @endforeach
                                        </div>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    </div>
                @endif

                @if(count($secciones) === 0 && count($habitaciones) === 0 && count($banosAdicionales) === 0)
                    <div class="alert alert-warning">
                        No se encontraron datos de inspección asociados a este inventario.
                    </div>
                @endif
            </div>

            <div class="card-footer">
                <a href="{{ route('inventarios.index') }}" class="btn btn-secondary">
                    <i class="fas fa-arrow-left"></i> Volver
                </a>
                <button wire:click="guardarInventario" class="btn btn-success btn-lg float-right">
                    <span wire:loading.remove wire:target="guardarInventario">
                        <i class="fas fa-save"></i> Guardar Inventario
                    </span>
                    <span wire:loading wire:target="guardarInventario">
                        <i class="fas fa-spinner fa-spin"></i> Guardando...
                    </span>
                </button>
            </div>
        </div>
    @endif

    {{-- MODAL DE OBSERVACIONES Y EVIDENCIAS --}}
    @if($observacionesModal)
        <div class="modal fade show" style="display: block; background: rgba(0,0,0,0.5);" tabindex="-1">
            <div class="modal-dialog modal-lg">
                <div class="modal-content">
                    <div class="modal-header">
                        <h4 class="modal-title">
                            Observación: {{ $observacionHabitacionNombre }}
                        </h4>
                        <button type="button" class="close" wire:click="cerrarObservacionesModal">&times;</button>
                    </div>
                    <div class="modal-body">
                        {{-- Formulario para crear una nueva observación --}}
                        <div class="form-group">
                            <label>Nueva Observación</label>
                            <textarea wire:model="observacionTexto"
                                      class="form-control"
                                      rows="3"
                                      placeholder="Escriba los detalles de la observación..."></textarea>
                        </div>
                        <div class="form-group">
                            <label>Adjuntar Evidencia (Opcional)</label>
                            <input type="file" wire:model="observacionImagen" class="form-control">
                            @error('observacionImagen') <span class="text-danger d-block">{{ $message }}</span> @enderror
                        </div>
                        <div wire:loading wire:target="observacionImagen" class="text-info mb-3">
                            <i class="fas fa-spinner fa-spin"></i> Cargando imagen...
                        </div>
                        <button type="button" class="btn btn-primary btn-block mb-4" wire:click="guardarObservacion">
                            <i class="fas fa-plus"></i> Agregar observación
                        </button>

                        <hr>

                        {{-- Lista de observaciones registradas para esta sección --}}
                        <h5>Observaciones Registradas</h5>
                        {{-- @if(count($observacionesExistentes) > 0) --}}
                        @if(is_array($observacionesExistentes) && count($observacionesExistentes) > 0)
                            <ul class="list-group">
                                @foreach($observacionesExistentes as $obs)
                                    <li class="list-group-item d-flex justify-content-between align-items-center">
                                        <div>
                                            <p class="mb-1">{{ $obs['observacion'] }}</p>
                                            @if(!empty($obs['imagen_url']))
                                                <a href="{{ Storage::url($obs['imagen_url']) }}" target="_blank" class="btn btn-xs btn-outline-secondary">
                                                    <i class="fas fa-image"></i> Ver Evidencia
                                                </a>
                                            @endif
                                        </div>
                                    </li>
                                @endforeach
                            </ul>
                        @else
                            <p class="text-muted">No hay observaciones registradas para esta área.</p>
                        @endif
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-default" wire:click="cerrarObservacionesModal">
                            Cerrar
                        </button>
                    </div>
                </div>
            </div>
        </div>
    @endif
</div>

<script>

    window.addEventListener('redirect', event => {
        // Esto funciona si el evento fue disparado como: 
        // $this->dispatchBrowserEvent('redirect', ['url' => '...'])
        if (event.detail && event.detail.url) {
            window.location.href = event.detail.url;
        }
    });

</script>