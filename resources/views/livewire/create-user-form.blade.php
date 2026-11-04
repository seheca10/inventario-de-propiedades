<div>
    <form wire:submit.prevent="submit">
        <div class="row">
            
            {{-- Nombre --}}
            <div class="col-md-6 form-group py-2">
                <label class="font-weight-bold text-dark small">
                    <i class="fas fa-user text-primary mr-1"></i> Nombre completo
                </label>
                <input type="text" class="form-control shadow-sm" wire:model.defer="name" placeholder="Ej. Juan Pérez">
                @error('name')
                    <span class="text-danger small mt-1 d-block"><i class="fas fa-exclamation-circle"></i> {{ $message }}</span>
                @enderror
            </div>
            
            {{-- Correo --}}
            <div class="col-md-6 form-group py-2">
                <label class="font-weight-bold text-dark small">
                    <i class="fas fa-envelope text-primary mr-1"></i> Correo electrónico
                </label>
                <input type="email" class="form-control shadow-sm" wire:model.defer="email" placeholder="correo@ejemplo.com">
                @error('email')
                    <span class="text-danger small mt-1 d-block"><i class="fas fa-exclamation-circle"></i> {{ $message }}</span>
                @enderror
            </div>

            {{-- Rol --}}
            <div class="col-md-6 form-group py-2">
                <label class="font-weight-bold text-dark small">
                    <i class="fas fa-user-tag text-primary mr-1"></i> Rol del Sistema
                </label>
                <select wire:model.defer="rol" class="form-control shadow-sm">
                    <option value="">Selecciona el rol que tendrá el usuario</option>
                    @foreach ($roles as $rol)
                        <option value="{{ $rol->id }}">{{ $rol->name }}</option>
                    @endforeach
                </select>
                @error('rol')
                    <span class="text-danger small mt-1 d-block"><i class="fas fa-exclamation-circle"></i> {{ $message }}</span>
                @enderror
            </div>

            {{-- Identificación --}}
            <div class="col-md-6 form-group py-2">
                <label class="font-weight-bold text-dark small">
                    <i class="fas fa-id-card text-primary mr-1"></i> Identificación
                </label>
                <input type="text" class="form-control shadow-sm" wire:model.defer="identificacion" placeholder="Número de cédula/documento">
                @error('identificacion')
                    <span class="text-danger small mt-1 d-block"><i class="fas fa-exclamation-circle"></i> {{ $message }}</span>
                @enderror
            </div>

            {{-- Teléfono --}}
            <div class="col-md-6 form-group py-2">
                <label class="font-weight-bold text-dark small">
                    <i class="fas fa-phone-alt text-primary mr-1"></i> Teléfono
                </label>
                <input type="text" class="form-control shadow-sm" wire:model.defer="telefono" placeholder="Número de contacto">
                @error('telefono')
                    <span class="text-danger small mt-1 d-block"><i class="fas fa-exclamation-circle"></i> {{ $message }}</span>
                @enderror
            </div>

            {{-- Contraseña con Generar y Copiar (JS Puro) --}}
            <div class="col-md-6 form-group py-2">
                <label class="font-weight-bold text-dark small">
                    <i class="fas fa-lock text-primary mr-1"></i> Contraseña
                </label>
                <div class="input-group">
                    <input type="text" id="password-input-field" class="form-control shadow-sm" wire:model="password" placeholder="Contraseña temporal">
                    <div class="input-group-append">
                        {{-- Botón Generar --}}
                        <button type="button" class="btn btn-outline-success shadow-sm" wire:click="generatePassword" title="Generar contraseña aleatoria">
                            <i class="fas fa-magic"></i>
                        </button>
                        {{-- Botón Copiar con JS Puro --}}
                        <button type="button" 
                                id="btn-copy-password"
                                class="btn btn-outline-secondary shadow-sm" 
                                onclick="copyPasswordToClipboard()" 
                                title="Copiar contraseña">
                            <i class="fas fa-copy" id="copy-icon"></i>
                        </button>
                    </div>
                </div>
                @error('password')
                    <span class="text-danger small mt-1 d-block"><i class="fas fa-exclamation-circle"></i> {{ $message }}</span>
                @enderror
                <small class="form-text text-muted" id="password-help-text">Genera una clave o cópiala directamente.</small>
            </div>

        </div>

        {{-- Botones de acción del formulario --}}
        <div class="d-flex justify-content-end align-items-center mt-3 pt-3 border-top" style="gap: 0.5rem;">
            <button type="button" class="btn btn-secondary px-4 shadow-sm" data-dismiss="modal">
                <i class="fas fa-times mr-1"></i> Cancelar
            </button>
            <button type="submit" class="btn btn-success px-4 shadow-sm">
                <i class="fas fa-save mr-1"></i> Guardar Usuario
            </button>
        </div>
    </form>    

    {{-- Script JavaScript Vanilla --}}
    <script>
        function copyPasswordToClipboard() {
            const passwordInput = document.getElementById('password-input-field');
            const copyBtn = document.getElementById('btn-copy-password');
            const copyIcon = document.getElementById('copy-icon');
            const helpText = document.getElementById('password-help-text');

            if (!passwordInput || !passwordInput.value) {
                alert('No hay ninguna contraseña para copiar.');
                return;
            }

            // Uso de la API moderna de portapapeles
            navigator.clipboard.writeText(passwordInput.value).then(() => {
                // Cambiar estilos del botón a éxito temporalmente
                copyBtn.classList.remove('btn-outline-secondary');
                copyBtn.classList.add('btn-success');
                copyIcon.classList.remove('fa-copy');
                copyIcon.classList.add('fa-check');
                helpText.textContent = '¡Contraseña copiada al portapapeles!';
                helpText.style.color = '#28a745';

                // Revertir cambios después de 2 segundos
                setTimeout(() => {
                    copyBtn.classList.remove('btn-success');
                    copyBtn.classList.add('btn-outline-secondary');
                    copyIcon.classList.remove('fa-check');
                    copyIcon.classList.add('fa-copy');
                    helpText.textContent = 'Genera una clave o cópiala directamente.';
                    helpText.style.color = '';
                }, 2000);
            }).catch(err => {
                console.error('Error al copiar: ', err);
            });
        }
    </script>
</div>