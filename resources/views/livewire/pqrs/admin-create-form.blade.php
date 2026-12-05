<div>
    <form wire:submit.prevent="submit">
        {{-- ENCABEZADO --}}
        <div class="modal-header bg-primary text-white">
            <h5 class="modal-title">
                <i class="fas fa-ticket-alt mr-2"></i> Nuevo ticket PQRS
            </h5>
            <button type="button" class="close text-white" data-dismiss="modal" aria-label="Cerrar" wire:click="resetForm">
                <span aria-hidden="true">&times;</span>
            </button>
        </div>

        <div class="modal-body">
            {{-- INMUEBLE DESOCUPADO: SIN ARRENDATARIO --}}
            <div class="custom-control custom-switch mb-3">
                <input type="checkbox" class="custom-control-input" id="without_tenant" wire:model.live="without_tenant">
                <label class="custom-control-label" for="without_tenant">
                    Sin arrendatario <small class="text-muted">(inmueble desocupado; la inmobiliaria gestiona los pasos)</small>
                </label>
            </div>

            {{-- BÚSQUEDA DEL ARRENDATARIO --}}
            @unless ($without_tenant)
            <div class="form-group">
                <label for="tenant_document_number" class="font-weight-bold small text-uppercase">
                    Cédula del arrendatario <span class="text-danger">*</span>
                </label>
                <div class="input-group">
                    <input id="tenant_document_number" type="text" class="form-control @error('tenant_document_number') is-invalid @enderror" wire:model="tenant_document_number" wire:keydown.enter.prevent="buscarInquilino" placeholder="Ej. 1047123456" autocomplete="off">
                    <div class="input-group-append">
                        <button type="button" class="btn btn-primary" wire:click="buscarInquilino" wire:loading.attr="disabled" wire:target="buscarInquilino">
                            <span wire:loading.remove wire:target="buscarInquilino">
                                <i class="fas fa-search mr-1"></i> Buscar
                            </span>
                            <span wire:loading wire:target="buscarInquilino">
                                <i class="fas fa-spinner fa-spin mr-1"></i> Buscando...
                            </span>
                        </button>
                    </div>
                </div>
                @error('tenant_document_number')
                    <div class="text-danger small mt-1">{{ $message }}</div>
                @enderror
            </div>
            @endunless

            @if ($cedulaValidada || $without_tenant)
                {{-- ARRENDATARIO EXISTENTE --}}
                @if ($without_tenant)
                    <div class="alert alert-warning py-2 mb-3">
                        <i class="fas fa-user-slash mr-1"></i> El ticket se radica sin arrendatario y nace en <strong>gestión interna</strong>.
                    </div>
                @elseif ($existTenant)
                    <div class="alert alert-success py-2 mb-3">
                        <div class="d-flex align-items-start">
                            <i class="fas fa-check-circle mr-2 mt-1"></i>
                            <div>
                                <strong>{{ $tenant_name }}</strong>
                                <small class="d-block text-muted">
                                    <i class="fas fa-phone mr-1"></i> {{ $tenant_phone ?: 'Sin teléfono' }}
                                </small>
                                <small class="d-block text-muted">
                                    <i class="fas fa-envelope mr-1"></i> {{ $tenant_email ?: 'Sin correo' }}
                                </small>
                            </div>
                        </div>
                    </div>
                @else
                    {{-- NUEVO ARRENDATARIO --}}
                    <div class="alert alert-info py-2 mb-3">
                        <i class="fas fa-info-circle mr-1"></i> No existe un arrendatario con esa cédula. Completa sus datos para registrarlo.
                    </div>
                    
                    <div class="form-row">
                        <div class="form-group col-md-6">
                            <label for="tenant_document_type" class="small font-weight-bold text-uppercase">
                                Tipo de documento <span class="text-danger">*</span>
                            </label>
                            <select id="tenant_document_type" class="form-control @error('tenant_document_type') is-invalid @enderror" wire:model.live="tenant_document_type">
                                <option value="">Selecciona un tipo de documento</option>
                                <option value="cedula">Cédula de ciudadanía</option>
                                <option value="cedula_extranjeria">Cédula de extranjería</option>
                                <option value="pasaporte">Pasaporte</option>
                                <option value="nit">NIT</option>
                            </select>
                            @error('tenant_document_type')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="form-group col-md-6">
                            <label for="tenant_name" class="small font-weight-bold text-uppercase">
                                Nombre completo <span class="text-danger">*</span>
                            </label>
                            <input id="tenantname" type="text" class="form-control @error('tenant_name') is-invalid @enderror" wire:model="tenant_name" placeholder="Nombre completo">
                            @error('tenant_name')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>
                    </div>

                    <div class="form-row">
                        <div class="form-group col-md-6">
                            <label for="tenant_phone" class="small font-weight-bold text-uppercase">
                                WhatsApp <span class="text-danger">*</span>
                            </label>
                            <div class="input-group">
                                <div class="input-group-prepend">
                                    <span class="input-group-text">+57</span>
                                </div>
                                <input id="tenantphone" type="tel" class="form-control @error('tenant_phone') is-invalid @enderror" wire:model="tenant_phone" placeholder="300 123 4567">
                            </div>
                            @error('tenant_phone')
                                <div class="text-danger small mt-1">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="form-group col-md-6">
                            <label for="tenant_email" class="small font-weight-bold text-uppercase">
                                Correo electrónico <span class="text-danger">*</span>
                            </label>
                            <input id="tenantemail" type="email" class="form-control @error('tenant_email') is-invalid @enderror" wire:model="tenant_email" placeholder="correo@ejemplo.com">
                            @error('tenant_email')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>
                    </div>
                @endif

                <hr>

                {{-- ORIGEN: QUIÉN REPORTA Y POR DÓNDE LLEGÓ --}}
                <div class="form-row">
                    <div class="form-group col-md-6">
                        <label for="reporter_type" class="small font-weight-bold text-uppercase">
                            ¿Quién reporta? <span class="text-danger">*</span>
                        </label>
                        <select id="reporter_type" class="form-control @error('reporter_type') is-invalid @enderror" wire:model.live="reporter_type">
                            @foreach ($reporterTypes as $value => $label)
                                <option value="{{ $value }}">{{ $label }}</option>
                            @endforeach
                        </select>
                        @error('reporter_type')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="form-group col-md-6">
                        <label for="channel" class="small font-weight-bold text-uppercase">
                            ¿Por dónde llegó? <span class="text-danger">*</span>
                        </label>
                        <select id="channel" class="form-control @error('channel') is-invalid @enderror" wire:model="channel">
                            @foreach ($channels as $value => $label)
                                <option value="{{ $value }}">{{ $label }}</option>
                            @endforeach
                        </select>
                        @error('channel')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>
                </div>

                @if ($reporter_type === \App\Models\PqrsTicket::REPORTER_THIRD_PARTY)
                    <div class="form-group">
                        <label for="reporter_relationship" class="small font-weight-bold text-uppercase">
                            ¿Quién es? <span class="text-danger">*</span>
                        </label>
                        <input id="reporter_relationship" type="text" class="form-control @error('reporter_relationship') is-invalid @enderror" wire:model="reporter_relationship" placeholder="Ej. Administración del conjunto, vecino del 502">
                        @error('reporter_relationship')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>
                @endif

                {{-- CATEGORÍA Y TIPO DE PROBLEMA --}}
                <div class="form-row">
                    <div class="form-group col-md-6">
                        <label for="category" class="small font-weight-bold text-uppercase">
                            Categoría <span class="text-danger">*</span>
                        </label>
                        <select id="category" class="form-control @error('category') is-invalid @enderror" wire:model.live="category">
                            <option value="">Selecciona una categoría</option>
                            @foreach ($categories as $cat)
                                <option value="{{ $cat }}">{{ $cat }}</option>
                            @endforeach
                        </select>
                        @error('category')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="form-group col-md-6">
                        <label for="issue_type" class="small font-weight-bold text-uppercase">
                            Tipo de problema <span class="text-danger">*</span>
                        </label>
                        <select id="issue_type" class="form-control @error('issue_type') is-invalid @enderror" wire:model="issue_type" @if (empty($category)) disabled @endif>
                            <option value="">Selecciona el problema</option>
                            @foreach ($issue_types as $type)
                                <option value="{{ $type }}">{{ $type }}</option>
                            @endforeach
                        </select>
                        @error('issue_type')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>
                </div>

                {{-- PRIORIDAD Y CONTRATO --}}
                <div class="form-row">
                    <div class="form-group col-md-6">
                        <label for="priority" class="small font-weight-bold text-uppercase">
                            Prioridad <span class="text-danger">*</span>
                        </label>
                        <select id="priority" class="form-control @error('priority') is-invalid @enderror" wire:model="priority">
                            <option value="low">Baja</option>
                            <option value="medium">Media</option>
                            <option value="high">Alta</option>
                            <option value="critical">Crítica</option>
                        </select>
                        @error('priority')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>
                </div>

                {{-- PROPIETARIO Y APARTAMENTO --}}
                <div class="form-row">
                    <div class="form-group col-md-6">
                        <label for="owner_id" class="small font-weight-bold text-uppercase">
                            Propietario <span class="text-danger">*</span>
                        </label>
                        <select id="ownerid" class="form-control @error('ownerid') is-invalid @enderror" wire:model.live="owner_id">
                            <option value="">Selecciona un propietario</option>
                            @foreach ($owners as $owner)
                                <option value="{{ $owner->id }}">{{ $owner->name }}</option>
                            @endforeach
                        </select>
                        @error('owner_id')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="form-group col-md-6">
                        <label for="issue_property" class="small font-weight-bold text-uppercase">
                            Apartamento <span class="text-danger">*</span>
                        </label>
                        <select id="issueproperty" class="form-control @error('issueproperty') is-invalid @enderror" wire:model="issue_property" @if (empty($owner_id) || $issue_properties->isEmpty()) disabled @endif>
                            <option value="">
                                @if (empty($owner_id))
                                    Selecciona primero un propietario
                                @elseif ($issue_properties->isEmpty())
                                    No hay propiedades disponibles
                                @else
                                    Selecciona un apartamento
                                @endif
                            </option>
                            @foreach ($issue_properties as $property)
                                <option value="{{ $property->id }}">
                                    {{ optional($property->condominio)->nombre ?? 'Sin condominio' }} | Bloque: {{ $property->bloque ?? 'N/A' }} | Apartamento: {{ $property->numero_apartamento ?? 'N/A' }}
                                </option>
                            @endforeach
                        </select>
                        @error('issue_property')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>
                </div>

                <div class="alert alert-light border py-2 mb-3">
                    <small class="text-muted">
                        <i class="fas fa-bolt text-warning mr-1"></i> Al indicar el contrato y el propietario, podrás asociar el ticket con la propiedad correspondiente. La validación definitiva depende de las reglas del componente.
                    </small>
                </div>

                {{-- DESCRIPCIÓN --}}
                <div class="form-group mb-0">
                    <label for="description" class="small font-weight-bold text-uppercase">
                        Descripción del problema
                    </label>
                    <textarea id="description" class="form-control @error('description') is-invalid @enderror" rows="3" wire:model="description" placeholder="Describe detalladamente el problema reportado..."></textarea>
                    @error('description')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                    <small class="form-text text-muted">
                        Máximo 1000 caracteres.
                    </small>
                </div>
            @endif
        </div>

        {{-- PIE DEL MODAL --}}
        <div class="modal-footer">
            <button type="button" class="btn btn-secondary" data-dismiss="modal" wire:click="resetForm">
                <i class="fas fa-times mr-1"></i> Cancelar
            </button>
            <button type="submit" class="btn btn-primary" @if (!$cedulaValidada && !$without_tenant) disabled @endif wire:loading.attr="disabled" wire:target="submit">
                <span wire:loading.remove wire:target="submit">
                    <i class="fas fa-save mr-1"></i> Crear ticket
                </span>
                <span wire:loading wire:target="submit">
                    <i class="fas fa-spinner fa-spin mr-1"></i> Creando...
                </span>
            </button>
        </div>
    </form>
</div>