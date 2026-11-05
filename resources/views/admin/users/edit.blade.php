<div class="modal fade" id="editUser-{{ $user->id }}" tabindex="-1" role="dialog" aria-labelledby="editUserLabel-{{ $user->id }}" aria-hidden="true">
    <div class="modal-dialog modal-lg" role="document">
        <div class="modal-content shadow-lg border-0">
            
            {{-- Modal Header --}}
            <div class="modal-header bg-primary text-white">
                <h5 class="modal-title font-weight-bold" id="editUserLabel-{{ $user->id }}">
                    <i class="fas fa-user-edit mr-2"></i> Editar Usuario: {{ $user->name }}
                </h5>
                <button type="button" class="close text-white" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>

            {{-- Modal Body --}}
            <div class="modal-body px-4 py-3">
                <form action="{{ route('usuarios.update', $user->id) }}" method="POST" id="form-edit-user-{{ $user->id }}">
                    @csrf
                    @method('PUT')

                    <div class="row">

                        {{-- Nombre --}}
                        <div class="col-md-6 form-group py-2">
                            <label class="font-weight-bold text-dark small">
                                <i class="fas fa-user text-primary mr-1"></i> Nombre completo
                            </label>
                            <input type="text" class="form-control shadow-sm" name="name" value="{{ old('name', $user->name) }}" required>
                            @error('name')
                                <span class="text-danger small mt-1 d-block"><i class="fas fa-exclamation-circle"></i> {{ $message }}</span>
                            @enderror
                        </div>
                        
                        {{-- Correo --}}
                        <div class="col-md-6 form-group py-2">
                            <label class="font-weight-bold text-dark small">
                                <i class="fas fa-envelope text-primary mr-1"></i> Correo electrónico
                            </label>
                            <input type="email" class="form-control shadow-sm" name="email" value="{{ old('email', $user->email) }}" required>
                            @error('email')
                                <span class="text-danger small mt-1 d-block"><i class="fas fa-exclamation-circle"></i> {{ $message }}</span>
                            @enderror
                        </div>
            
                        {{-- Rol --}}
                        <div class="col-md-6 form-group py-2">
                            <label class="font-weight-bold text-dark small">
                                <i class="fas fa-user-tag text-primary mr-1"></i> Rol del Sistema
                            </label>
                            <select name="rol" class="form-control shadow-sm" required>
                                <option value="">Selecciona un rol</option>
                                @foreach ($roles as $rol)
                                    <option value="{{ $rol->id }}" 
                                        {{ in_array($rol->name,$user->getRoleNames()->toArray()) ? 'selected' : '' }}>
                                        {{ $rol->name }}
                                    </option>
                                @endforeach
                            </select>
                            @error('rol')
                                <span class="text-danger small mt-1 d-block"><i class="fas fa-exclamation-circle"></i> {{ $message }}</span>
                            @enderror
                        </div>

                        {{-- Contraseña (Opcional en edición) --}}
                        <div class="col-md-6 form-group py-2">
                            <label class="font-weight-bold text-dark small">
                                <i class="fas fa-lock text-primary mr-1"></i> Nueva contraseña <span class="text-muted font-weight-normal">(Opcional)</span>
                            </label>
                            <div class="input-group">
                                <input type="text" id="password-input-field-{{ $user->id }}" class="form-control shadow-sm" name="password" placeholder="Dejar en blanco para no cambiar">
                                <div class="input-group-append">
                                    {{-- Botón Generar --}}
                                    <button type="button" class="btn btn-outline-success shadow-sm" onclick="generateRandomPassword('{{ $user->id }}')" title="Generar contraseña aleatoria">
                                        <i class="fas fa-magic"></i>
                                    </button>
                                    {{-- Botón Copiar al Portapapeles --}}
                                    <button type="button" 
                                            id="btn-copy-password-{{ $user->id }}"
                                            class="btn btn-outline-secondary shadow-sm" 
                                            onclick="copyPasswordToClipboard('{{ $user->id }}')" 
                                            title="Copiar contraseña">
                                        <i class="fas fa-copy" id="copy-icon-{{ $user->id }}"></i>
                                    </button>
                                </div>
                            </div>
                            @error('password')
                                <span class="text-danger small mt-1 d-block"><i class="fas fa-exclamation-circle"></i> {{ $message }}</span>
                            @enderror
                            <small class="form-text text-muted" id="password-help-text-{{ $user->id }}">Si no deseas cambiarla, déjala vacía.</small>
                        </div>

                        {{-- Campos condicionales si tiene relación de agente --}}
                        @if ($user->agenteInmobiliario)
                            <div class="col-md-6 form-group py-2">
                                <label class="font-weight-bold text-dark small">
                                    <i class="fas fa-id-card text-primary mr-1"></i> Identificación
                                </label>
                                <input type="text" class="form-control shadow-sm" name="identificacion" value="{{ old('identificacion', $user->agenteInmobiliario->identificacion) }}">
                                @error('identificacion')
                                    <span class="text-danger small mt-1 d-block"><i class="fas fa-exclamation-circle"></i> {{ $message }}</span>
                                @enderror
                            </div>
                
                            <div class="col-md-6 form-group py-2">
                                <label class="font-weight-bold text-dark small">
                                    <i class="fas fa-phone-alt text-primary mr-1"></i> Teléfono
                                </label>
                                <input type="text" class="form-control shadow-sm" name="telefono" value="{{ old('telefono', $user->agenteInmobiliario->telefono) }}">
                                @error('telefono')
                                    <span class="text-danger small mt-1 d-block"><i class="fas fa-exclamation-circle"></i> {{ $message }}</span>
                                @enderror
                            </div>
                        @endif

                    </div>
                </form>
            </div>

            {{-- Modal Footer --}}
            <div class="modal-footer bg-light px-4 py-3">
                <button type="button" class="btn btn-secondary px-4 shadow-sm" data-dismiss="modal">
                    <i class="fas fa-times mr-1"></i> Cancelar
                </button>
                <button type="submit" form="form-edit-user-{{ $user->id }}" class="btn btn-primary px-4 shadow-sm">
                    <i class="fas fa-save mr-1"></i> Actualizar Usuario
                </button>
            </div>

        </div>
    </div>
</div>

{{-- Scripts JS Vanilla adaptados para soportar IDs dinámicos por usuario --}}
<script>
    if (typeof generateRandomPassword !== 'function') {
        function generateRandomPassword(userId) {
            const chars = "ABCDEFGHIJKLMNOPQRSTUVWXYZabcdefghijklmnopqrstuvwxyz0123456789@$!%*?&";
            let password = "";
            for (let i = 0; i < 10; i++) {
                password += chars.charAt(Math.floor(Math.random() * chars.length));
            }
            const inputField = document.getElementById(`password-input-field-${userId}`);
            if (inputField) {
                inputField.value = password;
            }
        }
    }

    if (typeof copyPasswordToClipboard !== 'function') {
        function copyPasswordToClipboard(userId) {
            const passwordInput = document.getElementById(`password-input-field-${userId}`);
            const copyBtn = document.getElementById(`btn-copy-password-${userId}`);
            const copyIcon = document.getElementById(`copy-icon-${userId}`);
            const helpText = document.getElementById(`password-help-text-${userId}`);

            if (!passwordInput || !passwordInput.value) {
                alert('No hay ninguna contraseña escrita para copiar.');
                return;
            }

            navigator.clipboard.writeText(passwordInput.value).then(() => {
                copyBtn.classList.remove('btn-outline-secondary');
                copyBtn.classList.add('btn-success');
                copyIcon.classList.remove('fa-copy');
                copyIcon.classList.add('fa-check');
                helpText.textContent = '¡Contraseña copiada al portapapeles!';
                helpText.style.color = '#28a745';

                setTimeout(() => {
                    copyBtn.classList.remove('btn-success');
                    copyBtn.classList.add('btn-outline-secondary');
                    copyIcon.classList.remove('fa-check');
                    copyIcon.classList.add('fa-copy');
                    helpText.textContent = 'Si no deseas cambiarla, déjala vacía.';
                    helpText.style.color = '';
                }, 2000);
            }).catch(err => {
                console.error('Error al copiar: ', err);
            });
        }
    }
</script>