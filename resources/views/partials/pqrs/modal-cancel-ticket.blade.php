{{-- Cancelación del ticket por el operador (PqrsWorkflow: paso "cancel", requiere motivo). --}}
<div class="modal fade" id="modalCancelTicket" tabindex="-1" role="dialog" aria-labelledby="modalCancelTicketLabel" aria-hidden="true">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <form action="{{ route('pqrs.cancel', $ticket) }}" method="POST">
                @csrf
                <div class="modal-header bg-danger text-white">
                    <h5 class="modal-title" id="modalCancelTicketLabel">
                        <i class="fas fa-ban mr-2"></i> Cancelar ticket {{ $ticket->ticket_number }}
                    </h5>
                    <button type="button" class="close text-white" data-dismiss="modal" aria-label="Cerrar">&times;</button>
                </div>
                <div class="modal-body">
                    <p class="small text-muted">El ticket quedará cerrado como cancelado y no admitirá más pasos. Queda registrado en la bitácora.</p>
                    <label for="cancel-reason" class="font-weight-bold">Motivo <span class="text-danger">*</span></label>
                    <textarea id="cancel-reason" name="reason" class="form-control" rows="3" required maxlength="1000" placeholder="Ej: Reporte duplicado / El arrendatario resolvió por su cuenta"></textarea>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-dismiss="modal">Volver</button>
                    <button type="submit" class="btn btn-danger">Confirmar cancelación</button>
                </div>
            </form>
        </div>
    </div>
</div>
