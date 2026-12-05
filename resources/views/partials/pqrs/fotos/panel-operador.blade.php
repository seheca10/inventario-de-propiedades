{{-- Fotos y evidencias del ticket en el detalle del operador. Variable: $ticket (con attachments cargados). --}}
@php
    use App\Models\TicketAttachment;

    $orden = [TicketAttachment::STAGE_REPORT, TicketAttachment::STAGE_DIAGNOSTIC, TicketAttachment::STAGE_WORK, TicketAttachment::STAGE_AUTHORIZATION, null];
    $grupos = $ticket->attachments->groupBy(fn ($a) => $a->stage ?? '')->sortBy(fn ($_, $etapa) => array_search($etapa ?: null, $orden, true));
    $fotosDano = $ticket->attachments->where('stage', TicketAttachment::STAGE_REPORT);
    $disponibles = TicketAttachment::MAX_REPORT_PHOTOS - $fotosDano->count();
@endphp

<div class="card card-outline card-info shadow-sm" id="fotos">
    <div class="card-header">
        <h3 class="card-title font-weight-bold"><i class="fas fa-camera mr-2"></i>Fotos y evidencias</h3>
        <div class="card-tools">
            <span class="badge badge-info">{{ $ticket->attachments->count() }}</span>
        </div>
    </div>
    <div class="card-body">
        @if ($ticket->attachments->isEmpty())
            <p class="text-muted mb-3">
                <i class="fas fa-exclamation-circle mr-1 text-warning"></i>
                Aún no hay fotos. Pídeselas al arrendatario para que el técnico sepa qué va a encontrar.
            </p>
        @endif

        @foreach ($grupos as $etapa => $adjuntos)
            <div class="mb-3">
                <div class="small text-uppercase font-weight-bold text-muted mb-2">
                    {{ $adjuntos->first()->etapa }} <span class="font-weight-normal">({{ $adjuntos->count() }})</span>
                </div>
                @include('partials.pqrs.fotos.galeria', ['fotos' => $adjuntos])
            </div>
        @endforeach

        @can('tickets.manage')
            @if ($ticket->accepts_damage_photos)
                <div class="d-flex flex-wrap align-items-start" style="gap:8px">
                    @if ($ticket->contact_phone)
                        <a href="{{ $ticket->getWhatsAppLink('request_photos') }}" target="_blank" rel="noopener" class="btn btn-sm btn-success">
                            <i class="fab fa-whatsapp mr-1"></i> Pedir fotos al arrendatario
                        </a>
                    @endif

                    @if ($disponibles > 0)
                        <form action="{{ route('pqrs.photos', $ticket) }}" method="POST" enctype="multipart/form-data" class="d-inline-block">
                            @csrf
                            <label class="btn btn-sm btn-outline-info mb-0">
                                <i class="fas fa-upload mr-1"></i> Cargar fotos recibidas
                                <input type="file" name="fotos[]" accept="image/*" multiple hidden data-comprimir="fotos-operador-preview" data-max="{{ $disponibles }}">
                            </label>
                            <button type="submit" class="btn btn-sm btn-info" disabled>Guardar</button>
                            <div id="fotos-operador-preview" class="fotos-preview"></div>
                        </form>
                    @else
                        <span class="small text-muted align-self-center">Máximo de {{ TicketAttachment::MAX_REPORT_PHOTOS }} fotos del daño alcanzado.</span>
                    @endif
                </div>
                @error('fotos') <div class="text-danger small mt-2">{{ $message }}</div> @enderror
                @error('fotos.*') <div class="text-danger small mt-2">{{ $message }}</div> @enderror
            @endif
        @endcan
    </div>
</div>

@include('partials.pqrs.fotos.compresor')
