<div class="container-fluid">
    <div class="row">
        <div class="col-md-8">
            <!-- Mensaje de éxito -->
            @if($showSuccessMessage)
                <div class="alert alert-success alert-dismissible fade show" role="alert">
                    <i class="fas fa-check-circle mr-2"></i>
                    {{ $successMessage }}
                    <button type="button" class="close" wire:click="cerrarMensajeExito">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
            @endif
            
            <!-- Mensajes de sesión -->
            @if(session()->has('message'))
                <div class="alert alert-success alert-dismissible fade show" role="alert">
                    <i class="fas fa-check-circle mr-2"></i>
                    {{ session('message') }}
                    <button type="button" class="close" data-dismiss="alert">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
            @endif
            
            <div class="card card-primary card-outline">
                <div class="card-header">
                    <h3 class="card-title">
                        <i class="fas fa-clipboard-list mr-2"></i>
                        {{ $plantillaId ? 'Editar Plantilla' : 'Nueva Plantilla' }}
                    </h3>
                </div>
                <div class="card-body">
                    <!-- Datos básicos -->
                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group">
                                <label>Nombre de la Plantilla <span class="text-danger">*</span></label>
                                <input type="text" 
                                       class="form-control @error('nombrePlantilla') is-invalid @enderror" 
                                       wire:model.live="nombrePlantilla"
                                       placeholder="Ej: Inventario Apartamento Estándar">
                                @error('nombrePlantilla')
                                    <span class="invalid-feedback">{{ $message }}</span>
                                @enderror
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group">
                                <label>Condominio</label>
                                <select class="form-control @error('condominio_id') is-invalid @enderror" 
                                        wire:model.live="condominio_id">
                                    <option value="">Seleccione un condominio (opcional)</option>
                                    @foreach($condominios as $condominio)
                                        <option value="{{ $condominio->id }}">{{ $condominio->nombre }}</option>
                                    @endforeach
                                </select>
                                @error('condominio_id')
                                    <span class="invalid-feedback">{{ $message }}</span>
                                @enderror
                            </div>
                        </div>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-4">
                            <div class="form-group">
                                <label>Tipo de Propiedad <span class="text-danger">*</span></label>
                                <select class="form-control @error('tipoPropiedad') is-invalid @enderror" 
                                        wire:model.live="tipoPropiedad">
                                    <option value="Apartamento">Apartamento</option>
                                    <option value="Casa">Casa</option>
                                    <option value="Oficina">Oficina</option>
                                    <option value="Local Comercial">Local Comercial</option>
                                    <option value="Bodega">Bodega</option>
                                </select>
                                @error('tipoPropiedad')
                                    <span class="invalid-feedback">{{ $message }}</span>
                                @enderror
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="form-group">
                                <label>N° de Habitaciones Adicionales</label>
                                <input type="number" 
                                       class="form-control @error('numeroHabitaciones') is-invalid @enderror" 
                                       wire:model.live="numeroHabitaciones"
                                       min="0" 
                                       max="10"
                                       wire:change="actualizarSeccionesAutomaticas">
                                <small class="text-muted">Se agregarán automáticamente</small>
                                @error('numeroHabitaciones')
                                    <span class="invalid-feedback">{{ $message }}</span>
                                @enderror
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="form-group">
                                <label>N° de Baños Adicionales</label>
                                <input type="number" 
                                       class="form-control @error('numeroBanos') is-invalid @enderror" 
                                       wire:model.live="numeroBanos"
                                       min="0" 
                                       max="10"
                                       wire:change="actualizarSeccionesAutomaticas">
                                <small class="text-muted">Se agregarán automáticamente</small>
                                @error('numeroBanos')
                                    <span class="invalid-feedback">{{ $message }}</span>
                                @enderror
                            </div>
                        </div>
                    </div>

                    <!-- Catálogo de secciones -->
                    <div class="mb-4">
                        <h5><i class="fas fa-plus-circle mr-2"></i>Agregar Secciones Manualmente</h5>
                        <div class="d-flex flex-wrap">
                            @foreach($catalogoSecciones as $tipo => $nombre)
                                <button type="button"
                                        wire:click="agregarSeccion('{{ $tipo }}')" 
                                        class="btn btn-outline-primary btn-sm m-1">
                                    <i class="fas fa-plus mr-1"></i> {{ $nombre }}
                                </button>
                            @endforeach
                        </div>
                    </div>

                    <!-- Secciones actuales -->
                    <h5>
                        <i class="fas fa-sitemap mr-2"></i>
                        Estructura de la Plantilla
                        <small class="text-muted ml-2">
                            <i class="fas fa-info-circle"></i> 
                            Arrastra las tarjetas para reordenar
                        </small>
                    </h5>
                    
                    @if(count($secciones) > 0)
                        <div id="lista-secciones" class="list-group">
                            @foreach($secciones as $index => $seccion)
                                <div class="list-group-item seccion-item" 
                                     data-id="{{ $seccion['id'] }}"
                                     wire:key="seccion-{{ $seccion['id'] }}">
                                    
                                    <div class="d-flex justify-content-between align-items-center">
                                        <div class="d-flex align-items-center flex-grow-1">
                                            <i class="fas fa-grip-vertical drag-handle mr-3 text-muted"></i>
                                            <div>
                                                <h6 class="mb-1">
                                                    {{ $seccion['titulo'] }}
                                                    <span class="badge badge-primary ml-2">
                                                        {{ count($seccion['campos'] ?? []) }} campos
                                                    </span>
                                                    <span class="badge badge-info ml-1">
                                                        {{ $seccion['area_tipo'] ?? 'propiedad' }}
                                                    </span>
                                                </h6>
                                                <small class="text-muted">
                                                    Posición: {{ $index + 1 }}
                                                </small>
                                            </div>
                                        </div>
                                        <div class="btn-group">
                                            <button type="button" 
                                                    wire:click="duplicarSeccion({{ $index }})" 
                                                    class="btn btn-sm btn-outline-info"
                                                    title="Duplicar sección">
                                                <i class="fas fa-copy"></i>
                                            </button>
                                            <button type="button" 
                                                    wire:click="eliminarSeccion({{ $index }})" 
                                                    class="btn btn-sm btn-outline-danger"
                                                    title="Eliminar sección">
                                                <i class="fas fa-trash"></i>
                                            </button>
                                        </div>
                                    </div>

                                    <!-- Vista previa de campos -->
                                    @if(count($seccion['campos'] ?? []) > 0)
                                        <div class="mt-3">
                                            <button class="btn btn-link btn-sm p-0" 
                                                    type="button" 
                                                    data-toggle="collapse" 
                                                    data-target="#campos-{{ $index }}">
                                                <i class="fas fa-chevron-down mr-1"></i>
                                                Ver campos ({{ count($seccion['campos']) }})
                                            </button>
                                            <div id="campos-{{ $index }}" class="collapse mt-2">
                                                <div class="table-responsive">
                                                    <table class="table table-sm table-striped table-bordered">
                                                        <thead class="thead-light">
                                                            <tr>
                                                                <th style="width: 5%">#</th>
                                                                <th style="width: 45%">Campo</th>
                                                                <th style="width: 25%">Valor Default</th>
                                                                <th style="width: 10%">Obligatorio</th>
                                                                <th style="width: 15%">Opciones</th>
                                                            </tr>
                                                        </thead>
                                                        <tbody>
                                                            @foreach($seccion['campos'] as $key => $campo)
                                                                @php
                                                                    $nombreCampo = is_array($campo) ? ($campo['nombre'] ?? $key) : $key;
                                                                    $valorCampo = is_array($campo) ? ($campo['valor'] ?? 'Bueno') : $campo;
                                                                    $esObligatorio = is_array($campo) ? ($campo['obligatorio'] ?? false) : false;
                                                                    $opciones = is_array($campo) ? ($campo['opciones'] ?? ['Bueno', 'Regular', 'Malo', 'N/A']) : ['Bueno', 'Regular', 'Malo', 'N/A'];
                                                                @endphp
                                                                <tr>
                                                                    <td>{{ $loop->iteration }}</td>
                                                                    <td>
                                                                        <i class="fas fa-check-circle text-success mr-1"></i>
                                                                        {{ $nombreCampo }}
                                                                    </td>
                                                                    <td>
                                                                        <span class="badge badge-success">
                                                                            {{ $valorCampo }}
                                                                        </span>
                                                                    </td>
                                                                    <td class="text-center">
                                                                        @if($esObligatorio)
                                                                            <span class="badge badge-danger">Sí</span>
                                                                        @else
                                                                            <span class="badge badge-secondary">No</span>
                                                                        @endif
                                                                    </td>
                                                                    <td>
                                                                        <div class="btn-group btn-group-sm">
                                                                            @foreach($opciones as $opcion)
                                                                                <button type="button" 
                                                                                        class="btn btn-outline-secondary btn-xs"
                                                                                        style="padding: 0.1rem 0.3rem; font-size: 0.7rem;">
                                                                                    {{ $opcion }}
                                                                                </button>
                                                                            @endforeach
                                                                        </div>
                                                                    </td>
                                                                </tr>
                                                            @endforeach
                                                        </tbody>
                                                    </table>
                                                </div>
                                            </div>
                                        </div>
                                    @endif
                                </div>
                            @endforeach
                        </div>
                    @else
                        <div class="alert alert-info">
                            <i class="fas fa-info-circle mr-2"></i>
                            No hay secciones. Agrega algunas secciones para comenzar.
                        </div>
                    @endif
                </div>
            </div>
        </div>

        <!-- Panel lateral -->
        <div class="col-md-4">
            <div class="card card-default">
                <div class="card-header">
                    <h3 class="card-title"><i class="fas fa-cog mr-2"></i>Acciones</h3>
                </div>
                <div class="card-body">
                    <button type="button"
                            wire:click="guardarPlantilla"
                            wire:loading.attr="disabled"
                            class="btn btn-success btn-block mb-2">
                        <i class="fas fa-save mr-2"></i>
                        <span wire:loading.remove>Guardar Plantilla</span>
                        <span wire:loading>
                            <i class="fas fa-spinner fa-spin mr-1"></i> Guardando...
                        </span>
                    </button>

                    <a href="{{ route('inventory-templates.index') }}"
                            class="btn btn-info btn-block mb-2">
                        <i class="fas fa-arrow-left mr-2"></i>
                        <span>Regresar</span>
                    </a>
                    
                    @if($plantillaId)
                        <button type="button"
                                wire:click="resetearFormulario"
                                class="btn btn-outline-primary btn-block mb-3">
                            <i class="fas fa-plus mr-2"></i>
                            Nueva Plantilla
                        </button>
                    @endif
                    
                    <h5 class="mt-4">Estadísticas</h5>
                    <ul class="list-group">
                        <li class="list-group-item d-flex justify-content-between align-items-center">
                            Secciones Totales
                            <span class="badge badge-primary badge-pill">{{ $estadisticas['total_secciones'] }}</span>
                        </li>
                        <li class="list-group-item d-flex justify-content-between align-items-center">
                            Campos Totales
                            <span class="badge badge-success badge-pill">{{ $estadisticas['total_campos'] }}</span>
                        </li>
                        <li class="list-group-item d-flex justify-content-between align-items-center">
                            Campos Obligatorios
                            <span class="badge badge-warning badge-pill">{{ $estadisticas['campos_obligatorios'] }}</span>
                        </li>
                        <li class="list-group-item d-flex justify-content-between align-items-center">
                            Habitaciones Adicionales
                            <span class="badge badge-info badge-pill">{{ $estadisticas['habitaciones_adicionales'] }}</span>
                        </li>
                        <li class="list-group-item d-flex justify-content-between align-items-center">
                            Baños Adicionales
                            <span class="badge badge-info badge-pill">{{ $estadisticas['banos_adicionales'] }}</span>
                        </li>
                    </ul>

                    <!-- Instrucciones -->
                    <div class="alert alert-info mt-4">
                        <h6><i class="fas fa-info-circle mr-1"></i>Instrucciones:</h6>
                        <ul class="small mb-0 pl-3">
                            <li>Arrastra las tarjetas para reordenar</li>
                            <li>Usa los botones para duplicar/eliminar</li>
                            <li>Los campos con * son obligatorios</li>
                            <li>Las habitaciones y baños se agregan automáticamente</li>
                        </ul>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Scripts -->
    {{-- La página usa el layout de AdminLTE, que renderiza los stacks 'js' y 'css'
         (antes se empujaba a 'scripts'/'styles' y este código nunca se ejecutaba).
         SortableJS lo carga la página (plantillas/create). --}}
    @push('js')
    <script>
        document.addEventListener('livewire:init', function () {
            // Livewire 3: re-inicializar el arrastre después de cada actualización.
            Livewire.hook('commit', function ({ succeed }) {
                succeed(function () { queueMicrotask(initSortable); });
            });
        });
        document.addEventListener('livewire:initialized', initSortable);
        
        function initSortable() {
            var el = document.getElementById('lista-secciones');
            
            if (el && !el.classList.contains('sortable-initialized')) {
                el.classList.add('sortable-initialized');
                
                var sortable = Sortable.create(el, {
                    handle: '.drag-handle',
                    animation: 150,
                    ghostClass: 'sortable-ghost',
                    chosenClass: 'sortable-chosen',
                    dragClass: 'sortable-drag',
                    onEnd: function () {
                        var ordenIds = Array.from(el.children).map(function (item) {
                            return item.getAttribute('data-id');
                        });
                        
                        @this.call('reordenarSecciones', ordenIds);
                    }
                });
            }
        }
        
        // Notificaciones
        window.addEventListener('notify', event => {
            const notification = event.detail;
            
            if (typeof toastr !== 'undefined') {
                toastr[notification.type || 'info'](notification.message);
            } else {
                console.log(notification.type + ': ' + notification.message);
            }
        });
    </script>
    @endpush

    @push('css')
    <style>
        .seccion-item {
            transition: all 0.3s ease;
            border-left: 4px solid transparent;
            margin-bottom: 10px;
        }
        
        .seccion-item:hover {
            background-color: #f8f9fa;
            border-left-color: #007bff;
        }
        
        .drag-handle {
            cursor: grab;
            font-size: 1.5rem;
            color: #6c757d;
            transition: color 0.3s;
            min-width: 30px;
        }
        
        .drag-handle:hover {
            color: #007bff;
        }
        
        .drag-handle:active {
            cursor: grabbing;
        }
        
        .sortable-ghost {
            opacity: 0.4;
            background-color: #f8f9fa;
            border: 2px dashed #007bff;
        }
        
        .sortable-chosen {
            background-color: #e3f2fd;
        }
        
        .sortable-drag {
            opacity: 0.8;
            cursor: grabbing;
            transform: rotate(1deg);
            box-shadow: 0 10px 20px rgba(0,0,0,0.2);
        }
        
        .list-group-item {
            border-radius: 8px !important;
            border: 1px solid #dee2e6;
            box-shadow: 0 2px 4px rgba(0,0,0,0.05);
        }
        
        .btn-group .btn {
            margin-left: 2px;
        }
        
        .badge {
            font-weight: normal;
        }
        
        .table-sm td, .table-sm th {
            padding: 0.4rem;
            font-size: 0.85rem;
        }
        
        .table-responsive {
            max-height: 400px;
            overflow-y: auto;
        }
        
        .alert {
            border-radius: 8px;
        }
    </style>
    @endpush
</div>