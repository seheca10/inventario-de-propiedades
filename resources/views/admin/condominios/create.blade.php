<!-- Modal -->
<div class="modal fade" id="crearCondominio" tabindex="-1" role="dialog" aria-labelledby="crearCondominio" aria-hidden="true">
    <div class="modal-dialog" role="document">
        <div class="modal-content border-0 shadow">
            
            {{-- MODAL HEADER --}}
            <div class="modal-header bg-light border-bottom py-3">
                <h5 class="modal-title font-weight-bold text-dark" id="crearCondominioLabel">
                    <i class="fas fa-building text-success mr-2"></i> Añadir un nuevo condominio
                </h5>
                <button type="button" class="close text-secondary" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>

            {{-- MODAL BODY --}}
            <div class="modal-body px-4 py-4">
                <form action="{{ route('condominios.store') }}" method="POST">
                    @csrf

                    {{-- Nombre del condominio --}}
                    <div class="form-group mb-4">
                        <label for="nombre" class="font-weight-bold text-secondary">
                            <i class="fas fa-home text-muted mr-1"></i> Nombre del condominio
                        </label>
                        <input type="text" class="form-control shadow-sm" id="nombre" name="nombre" placeholder="Ej. Condominio Los Pinos" required>
                    </div>

                    {{-- Botones de acción dentro del formulario --}}
                    <div class="d-flex justify-content-end align-items-center border-top pt-3 mt-4" style="gap: 0.5rem;">
                        <button type="button" class="btn btn-sm btn-secondary px-3 shadow-sm" data-dismiss="modal">
                            <i class="fas fa-times mr-1"></i> Cancelar
                        </button>
                        <button type="submit" class="btn btn-sm btn-success px-4 shadow-sm">
                            <i class="fas fa-save mr-1"></i> Guardar Condominio
                        </button>
                    </div>
                </form>
            </div>

        </div>
    </div>
</div>