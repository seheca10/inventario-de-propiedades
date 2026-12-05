{{--
    Gestión interna: el operador hace el paso del arrendatario o del propietario en su nombre.
    Variable: $ticket (con schedules y quotes cargados). Solo se incluye para quien tiene tickets.manage.
--}}
@php
    $motivos = \App\Models\PqrsTicket::ON_BEHALF_REASONS;
    $fasePendiente = match ($ticket->status) {
        'visit_scheduled' => 'diagnostic',
        'work_scheduled' => 'work',
        default => null,
    };
    $opciones = $fasePendiente
        ? $ticket->schedules->where('type', $fasePendiente)->whereNull('confirmed_at')->sortBy('scheduled_at')
        : collect();
    $pagador = mb_strtolower($ticket->cost_bearer_label);
@endphp

{{-- Elegir la fecha en nombre del arrendatario --}}
@if ($opciones->isNotEmpty())
<div class="modal fade" id="modalOnBehalfSchedule" tabindex="-1" role="dialog" aria-labelledby="modalOnBehalfScheduleLabel" aria-hidden="true">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <form action="{{ route('pqrs.on-behalf.schedule', $ticket) }}" method="POST">
                @csrf
                <div class="modal-header bg-info text-white">
                    <h5 class="modal-title" id="modalOnBehalfScheduleLabel">
                        <i class="fas fa-user-shield mr-2"></i> Elegir fecha en nombre del arrendatario
                    </h5>
                    <button type="button" class="close text-white" data-dismiss="modal" aria-label="Cerrar">&times;</button>
                </div>
                <div class="modal-body">
                    <p class="small text-muted">Queda en la bitácora que la inmobiliaria eligió la fecha, quién lo hizo y por qué.</p>

                    <label class="font-weight-bold">Fecha {{ $fasePendiente === 'work' ? 'del trabajo' : 'de la visita de diagnóstico' }} <span class="text-danger">*</span></label>
                    @foreach ($opciones as $opcion)
                        <div class="custom-control custom-radio mb-1">
                            <input type="radio" class="custom-control-input" id="schedule-{{ $opcion->id }}" name="schedule_id" value="{{ $opcion->id }}" required @checked($loop->first)>
                            <label class="custom-control-label" for="schedule-{{ $opcion->id }}">
                                {{ $opcion->scheduled_at->translatedFormat('l d \d\e F Y, h:i A') }}
                            </label>
                        </div>
                    @endforeach

                    @include('partials.pqrs.on-behalf-reason-fields', ['prefijo' => 'schedule', 'motivos' => $motivos])
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-dismiss="modal">Volver</button>
                    <button type="submit" class="btn btn-info">Confirmar fecha</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endif

{{-- Aprobar o rechazar la cotización en nombre de quien paga --}}
@if ($ticket->status === 'quoted')
<div class="modal fade" id="modalOnBehalfQuote" tabindex="-1" role="dialog" aria-labelledby="modalOnBehalfQuoteLabel" aria-hidden="true">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <form action="{{ route('pqrs.on-behalf.quote', $ticket) }}" method="POST" enctype="multipart/form-data">
                @csrf
                <div class="modal-header bg-warning">
                    <h5 class="modal-title" id="modalOnBehalfQuoteLabel">
                        <i class="fas fa-user-shield mr-2"></i> Decidir la cotización en nombre del {{ $pagador }}
                    </h5>
                    <button type="button" class="close" data-dismiss="modal" aria-label="Cerrar">&times;</button>
                </div>
                <div class="modal-body">
                    <p class="small text-muted">
                        Usa esto solo si el {{ $pagador }} ya dio su respuesta por otro medio. El soporte es obligatorio:
                        es la prueba de que la decisión fue suya.
                    </p>

                    <label class="font-weight-bold d-block">Decisión del {{ $pagador }} <span class="text-danger">*</span></label>
                    <div class="custom-control custom-radio custom-control-inline">
                        <input type="radio" class="custom-control-input" id="decision-approve" name="decision" value="approve" required checked
                               onchange="document.getElementById('on-behalf-rejection').classList.add('d-none')">
                        <label class="custom-control-label" for="decision-approve">Aprobó</label>
                    </div>
                    <div class="custom-control custom-radio custom-control-inline mb-2">
                        <input type="radio" class="custom-control-input" id="decision-reject" name="decision" value="reject"
                               onchange="document.getElementById('on-behalf-rejection').classList.remove('d-none')">
                        <label class="custom-control-label" for="decision-reject">Rechazó</label>
                    </div>

                    <div id="on-behalf-rejection" class="form-group d-none">
                        <label for="on-behalf-rejection-reason" class="font-weight-bold">¿Por qué la rechazó?</label>
                        <textarea id="on-behalf-rejection-reason" name="rejection_reason" class="form-control" rows="2" maxlength="1000"></textarea>
                    </div>

                    <div class="form-group">
                        <label for="on-behalf-support" class="font-weight-bold">Soporte <span class="text-danger">*</span></label>
                        <input type="file" id="on-behalf-support" name="support" class="form-control-file" accept="image/jpeg,image/png,image/webp,application/pdf" required>
                        <small class="form-text text-muted">Pantallazo del WhatsApp, correo o documento firmado (imagen o PDF, máx. 8 MB).</small>
                    </div>

                    @include('partials.pqrs.on-behalf-reason-fields', ['prefijo' => 'quote', 'motivos' => $motivos])
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-dismiss="modal">Volver</button>
                    <button type="submit" class="btn btn-warning">Registrar decisión</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endif
