<div>

    {{-- Flash messages --}}
    @foreach (['success' => 'alert-success', 'danger' => 'alert-danger', 'warning' => 'alert-warning'] as $key => $class)
        @if (session($key))
            <div class="alert {{ $class }} alert-dismissible fade show shadow-sm border-0" role="alert">
                <i class="icon fas fa-info-circle mr-1"></i> {{ session($key) }}
                <button type="button" class="close" data-dismiss="alert">&times;</button>
            </div>
        @endif
    @endforeach

    {{-- HEADER --}}
    <div class="d-flex flex-wrap justify-content-between align-items-center mb-4">
        <h3 class="mb-2 mb-md-0 font-weight-bold text-dark">
            <i class="fas fa-clipboard-list text-primary mr-2"></i> Administración de Contratistas
        </h3>

        <button wire:click='create' 
                class="btn btn-success shadow-sm px-3" 
                data-toggle="modal" 
                data-target="#seleccionarPropiedad">
            <i class="fas fa-plus mr-1"></i> Añadir contratista
        </button>
    </div>

    {{-- TABLE CARD --}}
    <div class="card card-primary card-outline shadow-sm">
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover text-center mb-0" id="contractors">
                    <thead class="bg-light text-secondary border-bottom">
                        <tr>
                            <th class="py-3 text-left">Nombre</th>
                            <th class="py-3 text-left">Correo</th>
                            <th class="py-3">Teléfono</th>
                            <th class="py-3">Tickets</th>
                            <th class="py-3">Acciones</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($contractors as $contractor)
                            <tr>
                                
                                {{-- Nombre --}}
                                <td class="align-middle text-left font-weight-bold text-dark">
                                    <i class="fas fa-user-tie text-muted mr-1"></i> {{ $contractor->name }}
                                </td>

                                {{-- Email --}}
                                <td class="align-middle text-left text-muted">
                                    {{ $contractor->email }}
                                </td>

                                {{-- Teléfono --}}
                                <td class="align-middle">
                                    <span class="badge badge-info border text-dark px-2 py-1">
                                        <i class="fas fa-mobile text-light mr-1"></i> {{ $contractor->phone ?? 'N/A' }}
                                    </span>
                                </td>

                                {{-- Tickets --}}
                                <td class="align-middle">
                                    <span class="badge badge-warning px-2 py-1 font-weight-bold">
                                        {{ $contractor->TicketAssignments->count() }}
                                    </span>
                                </td>

                                {{-- Acciones --}}
                                <td class="align-middle">
                                    <a href="{{ route('contractors.show', $contractor) }}"
                                       class="btn btn-sm btn-outline-primary shadow-sm px-3">
                                        <i class="fas fa-eye mr-1"></i> Ver
                                    </a>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="text-muted py-5">
                                    <div class="d-flex flex-column align-items-center justify-content-center">
                                        <i class="fas fa-folder-open fa-2x text-muted mb-2"></i>
                                        <span>No hay contratistas registrados actualmente.</span>
                                    </div>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        {{-- PAGINATION --}}
        @if ($contractors->hasPages())
            <div class="card-footer bg-white border-0 py-3">
                {{ $contractors->links() }}
            </div>
        @endif
    </div>

    {{-- MODAL CREAR / EDITAR --}}
    @if ($openCreateModal)
        <div class="modal fade show d-block" style="background: rgba(0,0,0,0.5);">
            <div class="modal-dialog modal-lg modal-dialog-centered">
                <div class="modal-content shadow-lg border-0" style="border-radius: 8px; overflow: hidden;">
                    <div class="modal-header bg-light">
                        <h5 class="modal-title font-weight-bold text-dark">
                            <i class="fas fa-user-plus text-primary mr-2"></i> Registrar Nuevo Contratista
                        </h5>
                        <button type="button" class="close text-dark" wire:click="closeModal">
                            &times;
                        </button>
                    </div>

                    <div class="modal-body bg-white py-4">
                        <div class="row">
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label class="font-weight-bold small text-muted">Nombre completo</label>
                                    <input type="text"
                                        class="form-control @error('name') is-invalid @enderror"
                                        wire:model.defer="name"
                                        placeholder="Ej. Juan Pérez">
                                    @error('name')
                                        <span class="invalid-feedback">{{ $message }}</span>
                                    @enderror
                                </div>
                            </div>

                            <div class="col-md-6">
                                <div class="form-group">
                                    <label class="font-weight-bold small text-muted">Correo electrónico</label>
                                    <input type="email"
                                        class="form-control @error('email') is-invalid @enderror"
                                        wire:model.defer="email"
                                        placeholder="correo@ejemplo.com">
                                    @error('email')
                                        <span class="invalid-feedback">{{ $message }}</span>
                                    @enderror
                                </div>
                            </div>

                            <div class="col-md-6">
                                <div class="form-group">
                                    <label class="font-weight-bold small text-muted">Teléfono</label>
                                    <input type="text"
                                        class="form-control @error('phone') is-invalid @enderror"
                                        wire:model.defer="phone"
                                        placeholder="+57 300 000 0000">
                                    @error('phone')
                                        <span class="invalid-feedback">{{ $message }}</span>
                                    @enderror
                                </div>
                            </div>

                            <div class="col-md-6">
                                <div class="form-group">
                                    <label class="font-weight-bold small text-muted">Contraseña</label>
                                    <input type="password"
                                        class="form-control @error('password') is-invalid @enderror"
                                        wire:model.defer="password"
                                        placeholder="••••••••">
                                    @error('password')
                                        <span class="invalid-feedback">{{ $message }}</span>
                                    @enderror
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="modal-footer bg-light">
                        <button class="btn btn-outline-secondary px-4 shadow-sm" wire:click="closeModal">
                            Cancelar
                        </button>
                        <button class="btn btn-success px-4 shadow-sm" wire:click="save">
                            <i class="fas fa-save mr-1"></i> Guardar contratista
                        </button>
                    </div>
                </div>
            </div>
        </div>
    @endif

</div>