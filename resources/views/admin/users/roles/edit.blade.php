<div class="modal fade" id="editRole-{{ $role->id }}" tabindex="-1" role="dialog" aria-labelledby="editRole-{{ $role->id }}" aria-hidden="true">
    <div class="modal-dialog modal-lg" role="document">
        <div class="modal-content border-0 shadow">
            
            {{-- MODAL HEADER --}}
            <div class="modal-header bg-light border-bottom py-3">
                <h5 class="modal-title font-weight-bold text-dark" id="exampleModalLabel">
                    <i class="fas fa-edit text-warning mr-2"></i> Editar rol: <span class="text-primary">{{ $role->name }}</span>
                </h5>
                <button type="button" class="close text-secondary" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>

            {{-- MODAL BODY --}}
            <div class="modal-body px-4 py-4">
                <form action="{{ route('roles.update', $role) }}" method="POST">
                    @csrf
                    @method('PUT')
                    
                    {{-- Nombre del rol --}}
                    <div class="form-group mb-4">
                        <label for="name-{{ $role->id }}" class="font-weight-bold text-secondary">
                            <i class="fas fa-shield-alt text-muted mr-1"></i> Nombre del rol
                        </label>
                        <input type="text" class="form-control shadow-sm" id="name-{{ $role->id }}" value="{{ $role->name }}" name="name" required>
                    </div>

                    {{-- Permisos asignados --}}
                    <div class="form-group mb-4">
                        <label class="font-weight-bold text-secondary d-block mb-2 text-left">
                            <i class="fas fa-key text-muted mr-1"></i> Asignar Permisos
                        </label>
                        
                        {{-- Se agregó 'text-left' aquí --}}
                        <div class="card bg-light border-0 p-3 text-left" style="max-height: 250px; overflow-y: auto;">
                            <div class="row">
                                @foreach ($permisos as $permiso)
                                    <div class="col-md-6 mb-2">
                                        <div class="custom-control custom-checkbox">
                                            <input type="checkbox" 
                                                class="custom-control-input" 
                                                id="permiso-edit-{{ $role->id }}-{{ $permiso->id }}" 
                                                name="permisos[]" 
                                                value="{{ $permiso->id }}" 
                                                {{ in_array($permiso->id, $role->permissions->pluck('id')->toArray()) ? 'checked' : '' }}>
                                            
                                            <label class="custom-control-label text-dark font-weight-normal" for="permiso-edit-{{ $role->id }}-{{ $permiso->id }}">
                                                {{ $permiso->name }}
                                            </label>
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    </div>

                    {{-- Botones de acción dentro del formulario --}}
                    <div class="d-flex justify-content-end align-items-center border-top pt-3 mt-4" style="gap: 0.5rem;">
                        <button type="button" class="btn btn-sm btn-secondary px-3 shadow-sm" data-dismiss="modal">
                            <i class="fas fa-times mr-1"></i> Cancelar
                        </button>
                        <button type="submit" class="btn btn-sm btn-warning px-4 shadow-sm text-white">
                            <i class="fas fa-save mr-1"></i> Actualizar Rol
                        </button>
                    </div>
                </form>
            </div>

        </div>
    </div>
</div>