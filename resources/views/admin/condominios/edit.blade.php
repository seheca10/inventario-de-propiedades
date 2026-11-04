<!-- Modal -->
<div class="modal fade" id="editCondominio-{{ $condominio->id }}" tabindex="-1" role="dialog" aria-labelledby="editCondominioLabel-{{ $condominio->id }}" aria-hidden="true">
    <div class="modal-dialog" role="document">
        <div class="modal-content border-0 shadow">
            
            {{-- MODAL HEADER --}}
            <div class="modal-header bg-light border-bottom py-3">
                <h5 class="modal-title font-weight-bold text-dark" id="editCondominioLabel-{{ $condominio->id }}">
                    <i class="fas fa-edit text-warning mr-2"></i> Editar condominio: <span class="text-primary">{{ $condominio->nombre }}</span>
                </h5>
                <button type="button" class="close text-secondary" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>

            {{-- MODAL BODY --}}
            <div class="modal-body px-4 py-4">
                {!! Form::model($condominio, ['route' => ['condominios.update', $condominio->id], 'method' => 'PUT']) !!}

                    {{-- Nota: Laravel Collective ya incluye el @method('PUT') internamente, pero el @csrf es recomendado para mayor seguridad --}}
                    @csrf

                    {{-- Nombre del condominio --}}
                    <div class="form-group mb-4">
                        {!! Form::label('nombre', 'Nombre del condominio', ['class' => 'font-weight-bold text-secondary']) !!}
                        <div class="input-group">
                            <div class="input-group-prepend">
                                <span class="input-group-text bg-light border-right-0 text-muted">
                                    <i class="fas fa-home"></i>
                                </span>
                            </div>
                            {!! Form::text('nombre', null, [
                                'class' => 'form-control shadow-sm border-left-0 ' . ($errors->has('nombre') ? 'is-invalid' : ''), 
                                'required' => 'required',
                                'placeholder' => 'Ej. Condominio Los Pinos',
                                'id' => 'nombre-' . $condominio->id
                            ]) !!}
                            
                            @error('nombre')
                                <span class="invalid-feedback" role="alert">
                                    <strong>{{ $message }}</strong>
                                </span>
                            @enderror
                        </div>
                    </div>

                    {{-- Botones de acción dentro del formulario (Unificados) --}}
                    <div class="d-flex justify-content-end align-items-center border-top pt-3 mt-4" style="gap: 0.5rem;">
                        <button type="button" class="btn btn-sm btn-secondary px-3 shadow-sm" data-dismiss="modal">
                            <i class="fas fa-times mr-1"></i> Cancelar
                        </button>
                        <button type="submit" class="btn btn-sm btn-warning px-4 shadow-sm text-white">
                            <i class="fas fa-sync-alt mr-1"></i> Actualizar Condominio
                        </button>
                    </div>

                {!! Form::close() !!}
            </div>

        </div>
    </div>
</div>