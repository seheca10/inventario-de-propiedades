<div class="modal fade" id="assignmentTicket" tabindex="-1" role="dialog" aria-labelledby="assignmentTicket" aria-hidden="true">
  <div class="modal-dialog" role="document">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title" id="exampleModalLabel">Asignar caso #{{ $ticket->ticket_number }}</h5>
        <button type="button" class="close" data-dismiss="modal" aria-label="Close">
          <span aria-hidden="true">&times;</span>
        </button>
      </div>

      <form action="{{ route('pqrs.assignments', $ticket->id) }}" method="post">
        @csrf
        <div class="modal-body">

          <!-- Subcomponente Livewire -->
          @livewire('pqrs.modals.create-contractor')

          <div class="form-group mt-3">
              <label class="font-weight-bold">Contratista <span class="text-danger">*</span></label>
              
              <!-- Se agrega el id="contractor_select" para identificarlo con JavaScript -->
              <select name="contractor_id" id="contractor_select" class="form-control">
                  <option selected disabled>Seleccione el contratista</option>
                  @foreach ($contractors as $contractor)
                      <option value="{{ $contractor->id }}">{{ $contractor->name }}</option>
                  @endforeach
              </select>

              @error('contractor_id')
                  <span class="text-danger text-sm">{{ $message }}</span>
              @enderror
          </div>

          <div class="form-group">
              <small><i>El ticket será asignado al contratista y el arrendatario será notificado de este proceso.</i></small>
          </div>
        </div>

        <div class="modal-footer">
          <button type="button" class="btn btn-secondary" data-dismiss="modal">Cerrar</button>
          <button type="submit" class="btn btn-success">Asignar</button>
        </div>
      </form>

    </div>
  </div>
</div>

<!-- JavaScript para inyectar la opción creada sin recargar -->
<script>
    window.addEventListener('contractorAdded', event => {
        const select = document.getElementById('contractor_select');
        
        // Extraer los datos enviados desde Livewire
        const contractorId = event.detail.id;
        const contractorName = event.detail.name;

        // Crear el nuevo elemento <option>
        const newOption = new Option(contractorName, contractorId, true, true);
        
        // Inyectarlo al select
        select.add(newOption);
    });
</script>