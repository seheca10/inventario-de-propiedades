<div>
    <!-- Modal HTML Bootstrap Estándar -->
    <div class="modal fade" id="modalValidateTicket" tabindex="-1" role="dialog" aria-labelledby="validateTicketModalLabel" aria-hidden="true" wire:ignore.self>
        <div class="modal-dialog modal-lg modal-dialog-centered" role="document">
            <div class="modal-content shadow-lg">
                
                <div class="modal-header bg-primary text-white">
                    <h5 class="modal-title font-weight-bold" id="validateTicketModalLabel">
                        <!-- Corrección: Se usa la propiedad computada $this->pqrsTicket o $ticket_number -->
                        <i class="fas fa-check-circle mr-2"></i> Validar Ticket #{{ $this->pqrsTicket?->ticket_number ?? $ticket_number }}
                    </h5>
                    <button type="button" class="close text-white" data-dismiss="modal" aria-label="Close">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>

                <!-- Banner dentro del modal (Si decides NO cerrar el modal inmediatamente) -->
                @if (session()->has('ticket_success'))
                    <div class="alert alert-success alert-dismissible fade show m-3" role="alert">
                        <i class="fas fa-check-circle mr-1"></i> {{ session('ticket_success') }}
                        <button type="button" class="close" data-dismiss="alert" aria-label="Close">
                            <span aria-hidden="true">&times;</span>
                        </button>
                    </div>
                @endif

                <div class="modal-body p-4">
                    @if (session()->has('owner_message'))
                        <div class="alert alert-success alert-dismissible fade show" role="alert">
                            {{ session('owner_message') }}
                            <button type="button" class="close" data-dismiss="alert" aria-label="Close">
                                <span aria-hidden="true">&times;</span>
                            </button>
                        </div>
                    @endif

                    <form wire:submit.prevent="saveTicket">
                        <div class="row">
                            {{-- Número de Contrato --}}
                            <div class="col-md-6 form-group">
                                <label class="font-weight-bold">Apartamento <span class="text-danger">*</span></label>
                                <input type="text" class="form-control" 
                                    value="{{ 
                                    "Condominio: " . $ticket->apartment->condominio->nombre
                                    .' | '. "Bloque: " . $ticket->apartment->bloque
                                    .' | '. "Bloque: " . $ticket->apartment->numero_apartamento
                                    }}"
                                    readonly
                                >
                                @error('contract_number') <span class="invalid-feedback">{{ $message }}</span> @enderror
                            </div>

                            {{-- Prioridad --}}
                            <div class="col-md-6 form-group">
                                <label class="font-weight-bold">Prioridad <span class="text-danger">*</span></label>
                                <select class="form-control @error('priority') is-invalid @enderror" wire:model.defer="priority">
                                    <option value="">-- Seleccionar Prioridad --</option>
                                    <option value="low">Baja</option>
                                    <option value="medium">Media</option>
                                    <option value="high">Alta</option>
                                    <option value="critical">Crítica</option>
                                </select>
                                @error('priority') <span class="invalid-feedback">{{ $message }}</span> @enderror
                            </div>
                        </div>

                        {{-- Propietario --}}
                        <div class="form-group">
                            <div class="d-flex justify-content-between align-items-center mb-1">
                                <label class="font-weight-bold mb-0">Propietario del Inmueble <span class="text-danger">*</span></label>
                                <button type="button" class="btn btn-sm btn-outline-primary" wire:click="toggleCreateOwner">
                                    <i class="fas {{ $showCreateOwnerForm ? 'fa-minus' : 'fa-user-plus' }} mr-1"></i>
                                    {{ $showCreateOwnerForm ? 'Cancelar Registro' : 'Nuevo Propietario' }}
                                </button>
                            </div>

                            {{-- Desplegable inline para crear un nuevo propietario --}}
                            @if($showCreateOwnerForm)
                                <div class="card card-body bg-light border-primary my-3">
                                    <h6 class="text-primary font-weight-bold mb-3">
                                        <i class="fas fa-plus-circle mr-1"></i> Registrar Nuevo Propietario
                                    </h6>
                                    <div class="row">
                                        <div class="col-md-4 form-group">
                                            <label class="small font-weight-bold">Nombre Completo</label>
                                            <input type="text" class="form-control form-control-sm @error('new_owner_name') is-invalid @enderror" 
                                                   wire:model.defer="new_owner_name" placeholder="Ej: Juan Pérez">
                                            @error('new_owner_name') <span class="invalid-feedback">{{ $message }}</span> @enderror
                                        </div>
                                        <div class="col-md-4 form-group">
                                            <label class="small font-weight-bold">Correo Electrónico</label>
                                            <input type="email" class="form-control form-control-sm @error('new_owner_email') is-invalid @enderror" 
                                                   wire:model.defer="new_owner_email" placeholder="correo@ejemplo.com">
                                            @error('new_owner_email') <span class="invalid-feedback">{{ $message }}</span> @enderror
                                        </div>
                                        <div class="col-md-4 form-group">
                                            <label class="small font-weight-bold">Teléfono / WhatsApp</label>
                                            <input type="text" class="form-control form-control-sm @error('new_owner_phone') is-invalid @enderror" 
                                                   wire:model.defer="new_owner_phone" placeholder="Ej: 3001234567">
                                            @error('new_owner_phone') <span class="invalid-feedback">{{ $message }}</span> @enderror
                                        </div>
                                    </div>
                                    <div>
                                        <button type="button" class="btn btn-sm btn-success" wire:click="saveNewOwner">
                                            <i class="fas fa-save mr-1"></i> Guardar Propietario
                                        </button>
                                    </div>
                                </div>
                            @endif

                            {{-- Selector de Propietarios --}}
                            <select class="form-control @error('owner_id') is-invalid @enderror" wire:model.defer="owner_id">
                                <option value="">-- Seleccionar Propietario --</option>
                                @foreach($owners as $owner)
                                    <option value="{{ $owner->id }}">{{ $owner->name }} ({{ $owner->email }})</option>
                                @endforeach
                            </select>
                            @error('owner_id') <span class="invalid-feedback">{{ $message }}</span> @enderror
                        </div>

                        {{-- Descripción --}}
                        <div class="form-group">
                            <label class="font-weight-bold">Observaciones / Descripción del Ajuste</label>
                            <textarea class="form-control @error('description') is-invalid @enderror" 
                                      wire:model.defer="description" rows="3" placeholder="Detalles sobre la validación..."></textarea>
                            @error('description') <span class="invalid-feedback">{{ $message }}</span> @enderror
                        </div>

                        <div class="modal-footer px-0 pb-0 pt-3">
                            <button type="button" class="btn btn-secondary" data-dismiss="modal">Cancelar</button>
                            <button type="submit" class="btn btn-primary">
                                <i class="fas fa-save mr-1"></i> Validar Ticket
                            </button>
                        </div>
                    </form>
                </div>

            </div>
        </div>
    </div>
</div>

@push('scripts')
<script>
    document.addEventListener('livewire:load', function () {
        // Corrección del ID del modal: 'modalValidateTicket'
        Livewire.on('closeValidateModal', function () {
            $('#modalValidateTicket').modal('hide');
        });

        // Opcional: Notificación Toastr o SweetAlert al cerrar
        window.addEventListener('notify', event => {
            if (typeof Swal !== 'undefined') {
                Swal.fire({
                    icon: event.detail.type,
                    title: '¡Éxito!',
                    text: event.detail.message,
                    timer: 3000,
                    showConfirmButton: false
                });
            }
        });
    });
</script>
@endpush