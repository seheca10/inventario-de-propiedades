{{-- Cotización del contratista. Variables: $trabajo (App\Support\TrabajoContratista), $tarifaAdministrativa. --}}
@php
    $ticket = $trabajo->ticket;
    $pesos = fn ($valor) => '$' . number_format((float) $valor, 0, ',', '.');
@endphp

<div class="modal fade" id="modalQuote-{{ $ticket->id }}" tabindex="-1" role="dialog" aria-labelledby="modalQuoteLabel-{{ $ticket->id }}" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-scrollable" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="modalQuoteLabel-{{ $ticket->id }}">
                    <i class="fas fa-file-invoice-dollar mr-2"></i> Cotización · {{ $ticket->ticket_number }}
                </h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="Cerrar"><span aria-hidden="true">&times;</span></button>
            </div>

            <form action="{{ route('contractors.quote-ticket', $ticket) }}" method="POST" enctype="multipart/form-data"
                  data-cotizacion data-tarifa="{{ $tarifaAdministrativa }}">
                @csrf
                <div class="modal-body">
                    <p class="ct-muted small mb-3">
                        La cotización le llega al <b>propietario</b> para que la apruebe. Sé específico: qué vas a reparar y qué materiales incluye.
                    </p>

                    @if ($trabajo->cotizacionRechazada)
                        <div class="ct-rechazo mb-3">
                            <b>Cotización anterior rechazada:</b> {{ $pesos($trabajo->cotizacionRechazada->total_amount) }}
                            @if ($trabajo->cotizacionRechazada->rejection_reason)
                                <div>Motivo del propietario: {{ $trabajo->cotizacionRechazada->rejection_reason }}</div>
                            @endif
                        </div>
                    @endif

                    @if ($diagnostico = $trabajo->diagnostico())
                        <details class="ct-desc mb-3">
                            <summary>Tu diagnóstico</summary>
                            <p>{{ $diagnostico }}</p>
                        </details>
                    @endif

                    <div class="form-group">
                        <label for="desc-{{ $ticket->id }}">Trabajo a realizar y materiales <span class="text-danger">*</span></label>
                        <textarea name="description" id="desc-{{ $ticket->id }}" class="form-control" rows="4" required
                                  placeholder="Ej. Cambio de sifón y empaque del lavaplatos. Incluye sifón PVC 1 1/2, cinta teflón y silicona.">{{ old('description') }}</textarea>
                    </div>

                    <div class="form-row">
                        <div class="form-group col-sm-6">
                            <label for="labor-{{ $ticket->id }}">Mano de obra <span class="text-danger">*</span></label>
                            <div class="input-group">
                                <div class="input-group-prepend"><span class="input-group-text">$</span></div>
                                <input type="number" name="labor_cost" id="labor-{{ $ticket->id }}" class="form-control" inputmode="numeric" min="0" step="1" placeholder="0" required value="{{ old('labor_cost') }}">
                            </div>
                        </div>
                        <div class="form-group col-sm-6">
                            <label for="material-{{ $ticket->id }}">Materiales <span class="text-danger">*</span></label>
                            <div class="input-group">
                                <div class="input-group-prepend"><span class="input-group-text">$</span></div>
                                <input type="number" name="material_cost" id="material-{{ $ticket->id }}" class="form-control" inputmode="numeric" min="0" step="1" placeholder="0" required value="{{ old('material_cost') }}">
                            </div>
                        </div>
                    </div>

                    <div class="ct-total">
                        <div class="d-flex justify-content-between small ct-muted">
                            <span>Tarifa administrativa de la inmobiliaria</span>
                            <span>{{ $pesos($tarifaAdministrativa) }}</span>
                        </div>
                        <div class="d-flex justify-content-between align-items-center mt-1">
                            <b>Total para el propietario</b>
                            <span class="ct-total-valor" data-total>{{ $pesos($tarifaAdministrativa) }}</span>
                        </div>
                    </div>

                    <div class="form-group mt-3 mb-0">
                        <label for="customFile-{{ $ticket->id }}">Cotización formal <span class="ct-muted">(opcional · PDF o foto, máx. 2 MB)</span></label>
                        <div class="custom-file">
                            <input type="file" name="pdf_path" class="custom-file-input" id="customFile-{{ $ticket->id }}" accept=".pdf,.jpg,.jpeg,.png">
                            <label class="custom-file-label" for="customFile-{{ $ticket->id }}" data-browse="Buscar">Seleccionar archivo...</label>
                        </div>
                    </div>
                </div>

                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary" data-dismiss="modal">Cancelar</button>
                    <button type="submit" class="btn ct-btn-primario"><i class="fas fa-paper-plane mr-1"></i> Enviar al propietario</button>
                </div>
            </form>
        </div>
    </div>
</div>
