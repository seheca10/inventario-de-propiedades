{{-- Historial del inmueble (sprint 7): inventarios y tickets en orden cronológico. --}}
@php $historial = \App\Support\ApartmentHistory::timeline($apartment); @endphp
<h6 class="text-uppercase text-muted font-weight-bold mt-4 mb-2 small" style="letter-spacing: .5px;">
    <i class="fas fa-stream mr-1 text-primary"></i> Historial del inmueble
</h6>
@if ($historial->isEmpty())
    <div class="text-muted font-italic small">Sin inventarios vinculados ni tickets.</div>
@else
    <ul class="list-unstyled mb-0">
        @foreach ($historial as $entrada)
            <li class="border-left pl-3 pb-2 mb-1" style="border-width: 3px !important;">
                <span class="badge badge-light border text-muted">{{ $entrada['date']?->format('d/m/Y') }}</span>
                @if ($entrada['kind'] === 'inventory')
                    @php $inventarioHist = $entrada['model']; @endphp
                    <strong>Inventario de {{ mb_strtolower($inventarioHist->inventory_type_label) }} #{{ $inventarioHist->id }}</strong>
                    @if ($inventarioHist->incidents->isNotEmpty())
                        @can('inventories.list')<a class="small ml-1" href="{{ route('inventarios.incidents', $inventarioHist) }}">incidencias</a>@endcan
                        <ul class="small mb-0 pl-3">
                            @foreach ($inventarioHist->incidents as $incidenciaHist)
                                <li>
                                    {{ $incidenciaHist->location_label }}:
                                    @if ($incidenciaHist->ticket)
                                        @php $estadoItem = \App\Support\ApartmentHistory::itemStatus($incidenciaHist->ticket); @endphp
                                        <span class="{{ $estadoItem['resolved'] ? 'text-success' : ($incidenciaHist->ticket->status === 'cancelled' ? 'text-danger' : 'text-warning') }}">{{ $estadoItem['text'] }}</span>
                                    @else
                                        <span class="text-muted">{{ $incidenciaHist->status_label }}</span>
                                    @endif
                                </li>
                            @endforeach
                        </ul>
                    @endif
                @else
                    @php $ticketHist = $entrada['model']; @endphp
                    <strong>{{ $ticketHist->ticket_number }}</strong> {{ $ticketHist->category }} · {{ $ticketHist->status_label }}
                    @if ($ticketHist->inventoryIncident)
                        <small class="text-muted">· desde el inventario #{{ $ticketHist->inventoryIncident->inventario_id }}</small>
                    @endif
                    @can('tickets.show')
                        <a class="small ml-1" href="{{ route('pqrs.show-admin', $ticketHist) }}">ver</a>
                    @endcan
                @endif
            </li>
        @endforeach
    </ul>
@endif
