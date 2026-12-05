<div>

    {{-- Flash --}}
    @if(session('success'))
        <div class="alert alert-success alert-dismissible fade show" role="alert">
            <i class="fas fa-check-circle mr-2"></i> {{ session('success') }}
            <button type="button" class="close" data-dismiss="alert">&times;</button>
        </div>
    @endif

    {{-- ══════════════════════════════════════════════════════════════
         CONFIRMACIÓN DE ELIMINACIÓN
         ══════════════════════════════════════════════════════════════ --}}
    @if($showConfirm)
    <div class="alert alert-danger d-flex align-items-center justify-content-between shadow-sm">
        <span>
            <i class="fas fa-exclamation-triangle mr-2"></i>
            ¿Estás seguro de que deseas eliminar este propietario? Esta acción no se puede deshacer.
        </span>
        <div class="ml-3 d-flex gap-2">
            <button wire:click="destroy"      class="btn btn-danger btn-sm mr-1">
                <i class="fas fa-trash mr-1"></i> Sí, eliminar
            </button>
            <button wire:click="cancelDelete" class="btn btn-secondary btn-sm">
                Cancelar
            </button>
        </div>
    </div>
    @endif

    {{-- ══════════════════════════════════════════════════════════════
         FORMULARIO INLINE (crear / editar)
         ══════════════════════════════════════════════════════════════ --}}
    @if($showForm)
    <div class="card card-outline card-primary shadow-sm mb-3">
        <div class="card-header">
            <h3 class="card-title font-weight-bold">
                <i class="fas fa-{{ $editingId ? 'edit' : 'user-plus' }} mr-2 text-primary"></i>
                {{ $editingId ? 'Editar propietario' : 'Nuevo propietario' }}
            </h3>
        </div>
        <div class="card-body">
            <div class="row">
                <div class="col-md-6 mb-3">
                    <label class="font-weight-bold">Nombre completo <span class="text-danger">*</span></label>
                    <input type="text"
                           wire:model="name"
                           class="form-control @error('name') is-invalid @enderror"
                           placeholder="Ej: Juan García">
                    @error('name') <div class="invalid-feedback">{{ $message }}</div> @enderror
                </div>
                <div class="col-md-3 mb-3">
                    <label class="font-weight-bold">Teléfono <span class="text-danger">*</span></label>
                    <input type="text"
                           wire:model="phone"
                           class="form-control @error('phone') is-invalid @enderror"
                           placeholder="Ej: 3001234567">
                    @error('phone') <div class="invalid-feedback">{{ $message }}</div> @enderror
                </div>
                <div class="col-md-3 mb-3">
                    <label class="font-weight-bold">Email <span class="text-danger">*</span></label>
                    <input type="email"
                           wire:model="email"
                           class="form-control @error('email') is-invalid @enderror"
                           placeholder="correo@ejemplo.com">
                    @error('email') <div class="invalid-feedback">{{ $message }}</div> @enderror
                </div>
            </div>
        </div>
        <div class="card-footer bg-light d-flex justify-content-end gap-2">
            <button wire:click="cancel" class="btn btn-secondary btn-sm mr-2">
                <i class="fas fa-times mr-1"></i> Cancelar
            </button>
            <button wire:click="save" class="btn btn-primary btn-sm">
                <div wire:loading wire:target="save">
                    <i class="fas fa-spinner fa-spin mr-1"></i>
                </div>
                <div wire:loading.remove wire:target="save">
                    <i class="fas fa-save mr-1"></i>
                </div>
                {{ $editingId ? 'Actualizar' : 'Guardar propietario' }}
            </button>
        </div>
    </div>
    @endif

    {{-- ══════════════════════════════════════════════════════════════
         FORMULARIO PARA IMPORTAR PROPIETARIOS MASIVAMENTE
         ══════════════════════════════════════════════════════════════ --}}
    @if($importing)
    <div class="card card-outline card-primary shadow-sm mb-3">
        <div class="card-header">
            <h3 class="card-title font-weight-bold">
                Importación masiva de propietarios
            </h3>
        </div>
        <div class="card-body">
            <div class="row">
                <div class="col-md-12 mb-3">
                    <label class="font-weight-bold">
                        Archivo CSV <span class="text-danger">*</span>
                    </label>
                    <span class="text-muted">
                        Es importante que valides que el archivo contenga los nombre de las columnas corresponientes "name", "email", "phone"
                    </span>
                    <div class="custom-file">
                        <input type="file"
                            wire:model.live="importFile"
                            class="custom-file-input @error('importFile') is-invalid @enderror"
                            id="customFileImport"
                            accept=".csv,.xlsx">
                        <label class="custom-file-label" for="customFileImport">
                            Seleccionar archivo…
                        </label>
                    </div>
                    @error('importFile') <div class="invalid-feedback">{{ $message }}</div> @enderror
                </div>
            </div>
        </div>
        <div class="card-footer bg-light d-flex justify-content-end gap-2">
            <button wire:click="cancelImport" class="btn btn-secondary btn-sm mr-2">
                <i class="fas fa-times mr-1"></i> Cancelar
            </button>
            <button wire:click="importOwners" class="btn btn-primary btn-sm">
                <div wire:loading wire:target="importOwners">
                    <i class="fas fa-spinner fa-spin mr-1"></i>
                </div>
                <div wire:loading.remove wire:target="importOwners">
                    <i class="fas fa-save mr-1"></i>
                </div>
                {{ $editingId ? 'Actualizar' : 'Importar' }}
            </button>
        </div>
    </div>
    @endif

    @if ($showAddPropertyForm)
        @include('admin.owners.modals.add-property-form')
    @endif

    {{-- Inventarios de esta unidad que aún no estaban vinculados: el operador decide. --}}
    @if (! empty($suggestedInventories))
        <div class="alert alert-info shadow-sm">
            <div class="d-flex justify-content-between align-items-start">
                <div>
                    <i class="fas fa-link mr-1"></i>
                    <strong>
                        Encontramos {{ count($suggestedInventories) }} {{ count($suggestedInventories) === 1 ? 'inventario' : 'inventarios' }} de esta unidad.
                    </strong>
                    ¿{{ count($suggestedInventories) === 1 ? 'Vincularlo' : 'Vincularlos' }} al inmueble?
                </div>
                <button type="button" class="close" wire:click="dismissSuggestions" aria-label="Ignorar">&times;</button>
            </div>
            <ul class="list-unstyled mb-0 mt-2">
                @foreach ($suggestedInventories as $sugerencia)
                    <li class="d-flex align-items-center justify-content-between border-top pt-2 mt-2" wire:key="sugerencia-{{ $sugerencia['id'] }}">
                        <span>
                            {{ $sugerencia['label'] }}
                            @if ($sugerencia['conflict'])
                                <span class="badge badge-warning ml-1" title="La cédula del arrendatario del inventario está registrada en otro inmueble">
                                    <i class="fas fa-exclamation-triangle mr-1"></i>Arrendatario en otro inmueble
                                </span>
                            @endif
                        </span>
                        <button type="button" class="btn btn-sm btn-primary" wire:click="linkSuggestedInventory({{ $sugerencia['id'] }})">
                            Vincular
                        </button>
                    </li>
                @endforeach
            </ul>
        </div>
    @endif

    {{-- ══════════════════════════════════════════════════════════════
         HEADER + BÚSQUEDA
         ══════════════════════════════════════════════════════════════ --}}
    <div class="card shadow-sm">
        <div class="card-body p-3">

            <div class="d-flex align-items-center justify-content-end mb-3 flex-wrap gap-2">
                <div class="input-group input-group-sm" style="max-width:320px;">
                    <div class="input-group-prepend">
                        <span class="input-group-text bg-white">
                            <i class="fas fa-search text-muted"></i>
                        </span>
                    </div>
                    <input type="text"
                           class="form-control border-left-0"
                           wire:model.live.debounce.400ms="search"
                           placeholder="Buscar por nombre, email o teléfono...">
                    @if($search)
                        <div class="input-group-append">
                            <button class="btn btn-outline-secondary btn-sm"
                                    wire:click="$set('search','')">
                                <i class="fas fa-times"></i>
                            </button>
                        </div>
                    @endif
                </div>

                @if(!$showForm)
                <button wire:click="create" class="btn btn-primary btn-sm">
                    <i class="fas fa-user-plus mr-1"></i> Nuevo Propietario
                </button>
                @endif

                @if(!$importing)
                <button wire:click="showImportForm" class="btn btn-success btn-sm">
                    <i class="fas fa-file-excel mr-1"></i> Importar Propietarios
                </button>
                @endif
            </div>

            {{-- Tabla --}}
            <div class="table-responsive">
                <table class="table table-hover mb-0" style="font-size:.85rem;">
                    <thead style="background:#1a3c5e; color:#fff;">
                        <tr>
                            <th>Nombre</th>
                            <th>Teléfono</th>
                            <th>Email</th>
                            <th class="text-center">Tickets</th>
                            <th class="text-center">Propiedades</th>
                            <th class="text-center">Acciones</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($owners as $owner)
                        <tr>
                            <td class="align-middle font-weight-bold">
                                <i class="fas fa-user-tie text-success mr-1"></i>
                                {{ $owner->name }}
                            </td>
                            <td class="align-middle">
                                <i class="fas fa-phone text-muted mr-1"></i>
                                {{ $owner->phone }}
                            </td>
                            <td class="align-middle">
                                <i class="fas fa-envelope text-muted mr-1"></i>
                                {{ $owner->email }}
                            </td>
                            <td class="align-middle text-center">
                                <span class="badge {{ $owner->tickets_count > 0 ? 'badge-primary' : 'badge-secondary' }}">
                                    {{ $owner->tickets_count }}
                                </span>
                            </td>

                            <td class="align-middle text-center">
                                <span class="badge {{ $owner->apartments_count > 0 ? 'badge-success' : 'badge-secondary' }}">
                                    {{ $owner->apartments_count }}
                                </span>
                            </td>
                            <td class="align-middle text-center">

                                {{-- Ver propiedades --}}
                                @if ($owner->apartments_count > 0)
                                <a class="btn btn-xs btn-info"
                                    href="{{ route('owners.show', $owner) }}">
                                    Ver propiedades
                                </a>
                                @endif
                            
                                {{-- Añadir propiedades --}}
                                <button wire:click="showAddPropertyForm({{ $owner->id }})"
                                        class="btn btn-xs btn-warning mr-1"
                                        title="Añadir propiedad">
                                    <i class="fas fa-building"></i>
                                </button>
                                
                                {{-- Editar --}}
                                <button wire:click="edit({{ $owner->id }})"
                                        class="btn btn-xs btn-primary mr-1">
                                    <i class="fas fa-edit"></i>
                                </button>

                                {{-- Eliminar --}}
                                <button wire:click="confirmDelete({{ $owner->id }})"
                                        class="btn btn-xs btn-danger"
                                        {{ $owner->tickets_count > 0 ? 'disabled title=Tiene tickets asociados' : '' }}>
                                    <i class="fas fa-trash"></i>
                                </button>
                            </td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="6" class="text-center py-5 text-muted">
                                <i class="fas fa-users fa-2x mb-2 d-block"></i>
                                No se encontraron propietarios.
                                @if(!$showForm)
                                    <br>
                                    <button wire:click="create" class="btn btn-sm btn-primary mt-2">
                                        <i class="fas fa-user-plus mr-1"></i> Crear el primero
                                    </button>
                                @endif
                            </td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <div class="mt-3">
                {{ $owners->links() }}
            </div>

        </div>
    </div>

    <style>
        .gap-2 { gap: .5rem; }
        .btn-xs { padding: .2rem .45rem; font-size: .75rem; }
    </style>
</div>