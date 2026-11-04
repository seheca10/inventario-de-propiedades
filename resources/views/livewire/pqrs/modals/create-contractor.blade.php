<div>
    <div class="form-group mb-2">
        <button type="button" class="btn btn-sm btn-outline-primary" wire:click="toggleForm">
            <i class="fas {{ $showForm ? 'fa-minus' : 'fa-plus' }} mr-1"></i>
            {{ $showForm ? 'Cancelar Registro' : 'Añadir Contratista' }}
        </button>
    </div>

    @if (session()->has('contractor_created'))
        <div class="alert alert-success alert-dismissible fade show my-2" role="alert">
            {{ session('contractor_created') }}
            <button type="button" class="close" data-dismiss="alert" aria-label="Close">
                <span aria-hidden="true">&times;</span>
            </button>
        </div>
    @endif

    @if ($showForm)
        <div class="card card-body bg-light border-primary my-3">
            <h6 class="text-primary font-weight-bold mb-3">
                <i class="fas fa-plus-circle mr-1"></i>
                Registrar Nuevo Contratista
            </h6>

            <div class="row">
                <div class="col-md-6 form-group">
                    <label class="small font-weight-bold">Nombre Completo</label>
                    <input
                        type="text"
                        class="form-control form-control-sm @error('name') is-invalid @enderror"
                        wire:model.defer="name"
                        placeholder="Ej: Carlos Gómez"
                    >
                    @error('name')
                        <span class="invalid-feedback">{{ $message }}</span>
                    @enderror
                </div>

                <div class="col-md-6 form-group">
                    <label class="small font-weight-bold">Correo Electrónico</label>
                    <input
                        type="email"
                        class="form-control form-control-sm @error('email') is-invalid @enderror"
                        wire:model.defer="email"
                        placeholder="correo@ejemplo.com"
                    >
                    @error('email')
                        <span class="invalid-feedback">{{ $message }}</span>
                    @enderror
                </div>

                <div class="col-md-6 form-group">
                    <label class="small font-weight-bold">Teléfono / WhatsApp</label>
                    <input
                        type="text"
                        class="form-control form-control-sm @error('phone') is-invalid @enderror"
                        wire:model.defer="phone"
                        placeholder="Ej: 3001234567"
                    >
                    @error('phone')
                        <span class="invalid-feedback">{{ $message }}</span>
                    @enderror
                </div>

                <div class="col-md-6 form-group">
                    <label class="small font-weight-bold">Contraseña</label>

                    <div class="input-group input-group-sm">
                        <input
                            type="text"
                            id="contractor-password"
                            class="form-control @error('password') is-invalid @enderror"
                            wire:model.defer="password"
                            placeholder="Genera una contraseña"
                        >

                        <div class="input-group-append">
                            <button
                                type="button"
                                class="btn btn-success"
                                wire:click="generatePassword"
                                title="Generar contraseña"
                            >
                                <i class="fas fa-random"></i>
                            </button>

                            <button
                                type="button"
                                class="btn btn-primary"
                                onclick="copyContractorPassword()"
                                title="Copiar contraseña"
                            >
                                <i class="fas fa-copy"></i>
                            </button>
                        </div>
                    </div>

                    @error('password')
                        <span class="invalid-feedback d-block">{{ $message }}</span>
                    @enderror

                    <small id="password-copy-message" class="text-success d-none">
                        <i class="fas fa-check mr-1"></i>
                        Contraseña copiada
                    </small>
                </div>
            </div>

            <div>
                <button
                    type="button"
                    class="btn btn-sm btn-success"
                    wire:click="saveContractor"
                >
                    <i class="fas fa-save mr-1"></i>
                    Guardar Contratista
                </button>
            </div>
        </div>
    @endif

    <script>
        function copyContractorPassword() {
            const input = document.getElementById('contractor-password');
            const message = document.getElementById('password-copy-message');

            if (!input || !input.value) {
                return;
            }

            navigator.clipboard.writeText(input.value).then(() => {
                message.classList.remove('d-none');

                setTimeout(() => {
                    message.classList.add('d-none');
                }, 2000);
            });
        }
    </script>
</div>