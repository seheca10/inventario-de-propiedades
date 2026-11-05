<div class="modal fade show d-block" tabindex="-1" role="dialog">
    <div class="modal-dialog modal-lg" role="document">
        <div class="modal-content shadow border-0">

            {{-- HEADER --}}
            <div class="modal-header bg-light border-bottom">
                <div>
                    @php
                        $owner = App\Models\Owner::findOrFail($ownerId);
                    @endphp

                    <h5 class="modal-title fw-bold mb-1">
                        Añadir propiedad al propietario {{ $owner->name }}
                    </h5>
                </div>

                <button
                    type="button"
                    wire:click="closeAddPropertyForm"
                    class="btn-close"
                    aria-label="Cerrar"
                >
                <i class="fa fa-window-close"></i>
                </button>
            </div>

            {{-- BODY --}}
            <div class="modal-body p-4" style="max-height: 70vh; overflow-y: auto;">

                {{-- ============================= --}}
                {{-- INFORMACIÓN DE LA PROPIEDAD --}}
                {{-- ============================= --}}
                <div class="mb-4">

                    <div class="d-flex align-items-center mb-3">
                        <div
                            class="bg-primary text-white rounded-circle d-flex align-items-center justify-content-center me-2"
                            style="width: 36px; height: 36px;"
                        >
                            <i class="bi bi-building"></i>
                        </div>

                        <div class="ml-2">
                            <h6 class="mb-0 fw-bold">
                                Información de la propiedad
                            </h6>

                            <small class="text-muted">
                                Datos de ubicación del apartamento
                            </small>
                        </div>
                    </div>

                    <div class="row g-3">

                        <input type="hidden" wire:model.live="ownerId">

                        {{-- CONDOMINIO --}}
                        <div class="col-md-12">
                            <label for="selectedCondominioId" class="form-label fw-semibold">
                                Condominio
                                <span class="text-danger">*</span>
                            </label>

                            <select
                                wire:model.live="selectedCondominioId"
                                id="selectedCondominioId"
                                class="form-control @error('selectedCondominioId') is-invalid @enderror"
                            >
                                <option value="">
                                    Selecciona el condominio
                                </option>

                                @foreach ($condominios as $condominio)
                                    <option value="{{ $condominio->id }}">
                                        {{ $condominio->nombre }}
                                    </option>
                                @endforeach
                            </select>

                            @error('selectedCondominioId')
                                <div class="invalid-feedback">
                                    {{ $message }}
                                </div>
                            @enderror
                        </div>

                        {{-- BLOQUE --}}
                        <div class="col-md-6">
                            <label for="bloque" class="form-label fw-semibold">
                                Bloque
                            </label>

                            <input
                                type="text"
                                id="bloque"
                                class="form-control @error('bloque') is-invalid @enderror"
                                wire:model.live="bloque"
                                placeholder="Ej. 1"
                            >

                            @error('bloque')
                                <div class="invalid-feedback">
                                    {{ $message }}
                                </div>
                            @enderror
                        </div>

                        {{-- APARTAMENTO --}}
                        <div class="col-md-6">
                            <label for="apartmentNumber" class="form-label fw-semibold">
                                Número de apartamento
                                <span class="text-danger">*</span>
                            </label>

                            <input
                                type="text"
                                id="apartmentNumber"
                                class="form-control @error('apartmentNumber') is-invalid @enderror"
                                wire:model.live="apartmentNumber"
                                placeholder="Ej. 302"
                            >

                            @error('apartmentNumber')
                                <div class="invalid-feedback">
                                    {{ $message }}
                                </div>
                            @enderror
                        </div>

                    </div>
                </div>


                {{-- SEPARADOR --}}
                <hr class="my-4">


                {{-- ============================= --}}
                {{-- INFORMACIÓN DEL INQUILINO --}}
                {{-- ============================= --}}
                <div>

                    <div class="d-flex align-items-center mb-3">
                        <div
                            class="bg-success text-white rounded-circle d-flex align-items-center justify-content-center me-2"
                            style="width: 36px; height: 36px;"
                        >
                            <i class="bi bi-person"></i>
                        </div>

                        <div class="ml-2">
                            <h6 class="mb-0 fw-bold">
                                Información del inquilino
                            </h6>

                            <small class="text-muted">
                                Datos de la persona que ocupa la propiedad
                            </small>
                        </div>
                    </div>

                    <div class="row g-3">

                        {{-- NOMBRE --}}
                        <div class="col-md-12">
                            <label for="tenantName" class="form-label fw-semibold">
                                Nombre completo
                                <span class="text-danger">*</span>
                            </label>

                            <input
                                type="text"
                                id="tenantName"
                                class="form-control @error('tenantName') is-invalid @enderror"
                                wire:model.live="tenantName"
                                placeholder="Nombre completo del inquilino"
                            >

                            @error('tenantName')
                                <div class="invalid-feedback">
                                    {{ $message }}
                                </div>
                            @enderror
                        </div>


                        {{-- TIPO DOCUMENTO --}}
                        <div class="col-md-5">
                            <label for="tenantDocumentType" class="form-label fw-semibold">
                                Tipo de documento
                                <span class="text-danger">*</span>
                            </label>

                            <select
                                wire:model.live="tenantDocumentType"
                                id="tenantDocumentType"
                                class="form-control @error('tenantDocumentType') is-invalid @enderror"
                            >
                                <option value="">
                                    Selecciona el tipo
                                </option>

                                <option value="cedula">
                                    Cédula de ciudadanía
                                </option>

                                <option value="pasaporte">
                                    Pasaporte
                                </option>

                                <option value="extranjero">
                                    Cédula de extranjería
                                </option>
                            </select>

                            @error('tenantDocumentType')
                                <div class="invalid-feedback">
                                    {{ $message }}
                                </div>
                            @enderror
                        </div>


                        {{-- DOCUMENTO --}}
                        <div class="col-md-7">
                            <label for="tenantDocumentNumber" class="form-label fw-semibold">
                                Número de documento
                                <span class="text-danger">*</span>
                            </label>

                            <input
                                type="text"
                                id="tenantDocumentNumber"
                                class="form-control @error('tenantDocumentNumber') is-invalid @enderror"
                                wire:model.live="tenantDocumentNumber"
                                placeholder="Número de documento"
                            >

                            @error('tenantDocumentNumber')
                                <div class="invalid-feedback">
                                    {{ $message }}
                                </div>
                            @enderror
                        </div>


                        {{-- EMAIL --}}
                        <div class="col-md-7">
                            <label for="tenantEmail" class="form-label fw-semibold">
                                Correo electrónico
                            </label>

                            <input
                                type="email"
                                id="tenantEmail"
                                class="form-control @error('tenantEmail') is-invalid @enderror"
                                wire:model.live="tenantEmail"
                                placeholder="correo@ejemplo.com"
                            >

                            @error('tenantEmail')
                                <div class="invalid-feedback">
                                    {{ $message }}
                                </div>
                            @enderror
                        </div>


                        {{-- TELÉFONO --}}
                        <div class="col-md-5">
                            <label for="tenantPhone" class="form-label fw-semibold">
                                Teléfono
                            </label>

                            <input
                                type="tel"
                                id="tenantPhone"
                                class="form-control @error('tenantPhone') is-invalid @enderror"
                                wire:model.live="tenantPhone"
                                placeholder="300 000 0000"
                            >

                            @error('tenantPhone')
                                <div class="invalid-feedback">
                                    {{ $message }}
                                </div>
                            @enderror
                        </div>

                    </div>
                </div>

            </div>


            {{-- FOOTER --}}
            <div class="modal-footer bg-light border-top">

                <button
                    type="button"
                    wire:click="closeAddPropertyForm"
                    class="btn btn-outline-secondary"
                >
                    Cancelar
                </button>

                <button
                    type="button"
                    wire:click="saveProperty"
                    class="btn btn-primary px-4"
                >
                    <i class="bi bi-check-lg me-1"></i>
                    Guardar propiedad
                </button>

            </div>

        </div>
    </div>
</div>