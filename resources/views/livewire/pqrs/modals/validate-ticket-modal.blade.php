<div>
    <div class="modal fade" id="modalValidateTicket" tabindex="-1" role="dialog" aria-labelledby="validateTicketModalLabel" aria-hidden="true" wire:ignore.self>
        <div class="modal-dialog modal-lg modal-dialog-centered" role="document">
            <div class="modal-content shadow-lg">

                <div class="modal-header bg-primary text-white">
                    <h5 class="modal-title font-weight-bold" id="validateTicketModalLabel">
                        <i class="fas fa-check-circle mr-2"></i> Validar ticket #{{ $ticket->ticket_number }}
                    </h5>
                    <button type="button" class="close text-white" data-dismiss="modal" aria-label="Cerrar">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>

                <div class="modal-body p-4">
                    @if (session()->has('owner_message'))
                        <div class="alert alert-success">{{ session('owner_message') }}</div>
                    @endif

                    {{-- LO REPORTADO --}}
                    <div class="card bg-light mb-3">
                        <div class="card-body py-2">
                            <h6 class="font-weight-bold text-uppercase small text-muted mb-2">
                                <i class="fas fa-bullhorn mr-1"></i> Reportado {{ $ticket->source === 'tenant' ? 'por el arrendatario' : 'por el operador' }}
                            </h6>
                            <div class="row small">
                                <div class="col-md-6">
                                    <div><strong>{{ $ticket->reporter_name ?: '—' }}</strong></div>
                                    <div>CC {{ $ticket->reporter_document ?: '—' }}</div>
                                    <div><i class="fas fa-phone mr-1"></i> {{ $ticket->reporter_phone ?: '—' }}</div>
                                    <div><i class="fas fa-envelope mr-1"></i> {{ $ticket->reporter_email ?: '—' }}</div>
                                </div>
                                <div class="col-md-6">
                                    <div><strong>{{ $ticket->condominio?->nombre ?? 'Condominio no indicado' }}</strong></div>
                                    <div>Bloque {{ $ticket->reported_block ?: '—' }} · Apto {{ $ticket->reported_unit ?: '—' }}</div>
                                    @if ($ticket->apartment_id)
                                        <span class="badge badge-success mt-1"><i class="fas fa-check mr-1"></i> Apartamento identificado</span>
                                    @else
                                        <span class="badge badge-warning mt-1"><i class="fas fa-exclamation mr-1"></i> Apartamento sin identificar</span>
                                    @endif
                                </div>
                            </div>
                        </div>
                    </div>

                    <form wire:submit.prevent="saveTicket">

                        {{-- ARRENDATARIO --}}
                        <h6 class="font-weight-bold">Arrendatario</h6>
                        @if ($linkedTenant)
                            <div class="alert alert-success py-2">
                                <i class="fas fa-user-check mr-1"></i>
                                <strong>{{ $linkedTenant->name }}</strong> — CC {{ $linkedTenant->document_number }}
                                <small class="d-block">{{ $linkedTenant->phone ?: 'Sin teléfono' }} · {{ $linkedTenant->email ?: 'Sin correo' }}</small>
                                @if ($ticket->reporter_name && $ticket->reporter_name !== $linkedTenant->name)
                                    <small class="d-block text-dark mt-1"><i class="fas fa-info-circle mr-1"></i> El nombre reportado difiere del registrado. Verifica antes de validar.</small>
                                @endif
                            </div>
                        @else
                            <div class="alert alert-info py-2 small">
                                <i class="fas fa-user-plus mr-1"></i> No hay un arrendatario registrado con la cédula {{ $ticket->reporter_document }}. Confirma sus datos y se registrará al validar.
                            </div>
                            <div class="form-row">
                                <div class="form-group col-md-4">
                                    <label class="small font-weight-bold">Nombre <span class="text-danger">*</span></label>
                                    <input type="text" class="form-control form-control-sm @error('tenant_name') is-invalid @enderror" wire:model.defer="tenant_name">
                                    @error('tenant_name') <span class="invalid-feedback">{{ $message }}</span> @enderror
                                </div>
                                <div class="form-group col-md-4">
                                    <label class="small font-weight-bold">WhatsApp <span class="text-danger">*</span></label>
                                    <input type="text" class="form-control form-control-sm @error('tenant_phone') is-invalid @enderror" wire:model.defer="tenant_phone">
                                    @error('tenant_phone') <span class="invalid-feedback">{{ $message }}</span> @enderror
                                </div>
                                <div class="form-group col-md-4">
                                    <label class="small font-weight-bold">Correo <span class="text-danger">*</span></label>
                                    <input type="email" class="form-control form-control-sm @error('tenant_email') is-invalid @enderror" wire:model.defer="tenant_email">
                                    @error('tenant_email') <span class="invalid-feedback">{{ $message }}</span> @enderror
                                </div>
                            </div>
                        @endif

                        <hr>

                        {{-- APARTAMENTO Y PROPIETARIO --}}
                        <div class="form-row">
                            <div class="form-group col-md-6">
                                <label class="font-weight-bold">Apartamento <span class="text-danger">*</span></label>
                                <select class="form-control @error('apartment_id') is-invalid @enderror" wire:model="apartment_id">
                                    <option value="">-- Seleccionar apartamento --</option>
                                    @foreach ($apartments as $apartment)
                                        <option value="{{ $apartment->id }}">
                                            {{ $apartment->condominio?->nombre }} · Bloque {{ $apartment->bloque }} · Apto {{ $apartment->numero_apartamento }}
                                        </option>
                                    @endforeach
                                </select>
                                @error('apartment_id') <span class="invalid-feedback">{{ $message }}</span> @enderror
                            </div>

                            <div class="form-group col-md-6">
                                <div class="d-flex justify-content-between align-items-center mb-1">
                                    <label class="font-weight-bold mb-0">Propietario <span class="text-danger">*</span></label>
                                    <button type="button" class="btn btn-xs btn-link p-0" wire:click="toggleCreateOwner">
                                        {{ $showCreateOwnerForm ? 'Cancelar' : '+ Nuevo propietario' }}
                                    </button>
                                </div>
                                <select class="form-control @error('owner_id') is-invalid @enderror" wire:model.defer="owner_id">
                                    <option value="">-- Seleccionar propietario --</option>
                                    @foreach ($owners as $owner)
                                        <option value="{{ $owner->id }}">{{ $owner->name }} ({{ $owner->email }})</option>
                                    @endforeach
                                </select>
                                @error('owner_id') <span class="invalid-feedback">{{ $message }}</span> @enderror
                            </div>
                        </div>

                        @if ($showCreateOwnerForm)
                            <div class="card card-body bg-light border-primary mb-3">
                                <div class="form-row">
                                    <div class="col-md-4 form-group">
                                        <input type="text" class="form-control form-control-sm @error('new_owner_name') is-invalid @enderror" wire:model.defer="new_owner_name" placeholder="Nombre completo">
                                        @error('new_owner_name') <span class="invalid-feedback">{{ $message }}</span> @enderror
                                    </div>
                                    <div class="col-md-4 form-group">
                                        <input type="email" class="form-control form-control-sm @error('new_owner_email') is-invalid @enderror" wire:model.defer="new_owner_email" placeholder="correo@ejemplo.com">
                                        @error('new_owner_email') <span class="invalid-feedback">{{ $message }}</span> @enderror
                                    </div>
                                    <div class="col-md-4 form-group">
                                        <input type="text" class="form-control form-control-sm @error('new_owner_phone') is-invalid @enderror" wire:model.defer="new_owner_phone" placeholder="WhatsApp">
                                        @error('new_owner_phone') <span class="invalid-feedback">{{ $message }}</span> @enderror
                                    </div>
                                </div>
                                <div>
                                    <button type="button" class="btn btn-sm btn-success" wire:click="saveNewOwner">
                                        <i class="fas fa-save mr-1"></i> Guardar propietario
                                    </button>
                                </div>
                            </div>
                        @endif

                        <div class="form-row">
                            <div class="form-group col-md-6">
                                <label class="font-weight-bold">Prioridad <span class="text-danger">*</span></label>
                                <select class="form-control @error('priority') is-invalid @enderror" wire:model.defer="priority">
                                    <option value="low">Baja</option>
                                    <option value="medium">Media</option>
                                    <option value="high">Alta</option>
                                    <option value="critical">Crítica</option>
                                </select>
                                @error('priority') <span class="invalid-feedback">{{ $message }}</span> @enderror
                            </div>
                            <div class="form-group col-md-6">
                                <label class="font-weight-bold">N° de contrato</label>
                                <input type="text" class="form-control @error('contract_number') is-invalid @enderror" wire:model.defer="contract_number" placeholder="Opcional">
                                @error('contract_number') <span class="invalid-feedback">{{ $message }}</span> @enderror
                            </div>
                        </div>

                        <div class="form-group">
                            <label class="font-weight-bold">Descripción</label>
                            <textarea class="form-control @error('description') is-invalid @enderror" wire:model.defer="description" rows="3"></textarea>
                            @error('description') <span class="invalid-feedback">{{ $message }}</span> @enderror
                        </div>

                        <div class="modal-footer px-0 pb-0 pt-3">
                            <button type="button" class="btn btn-secondary" data-dismiss="modal">Cancelar</button>
                            <button type="submit" class="btn btn-primary" wire:loading.attr="disabled" wire:target="saveTicket">
                                <i class="fas fa-save mr-1"></i> Validar ticket
                            </button>
                        </div>
                    </form>
                </div>

            </div>
        </div>
    </div>
</div>
