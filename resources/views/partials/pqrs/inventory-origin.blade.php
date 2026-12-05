{{-- Origen del ticket cuando nació de una incidencia de inventario. --}}
@php $incidencia = $ticket->inventoryIncident; @endphp
@if ($incidencia && $incidencia->inventario)
    @php $inventarioOrigen = $incidencia->inventario; @endphp
    <div class="card card-outline card-info shadow-sm">
        <div class="card-header border-0">
            <h3 class="card-title font-weight-bold">
                <i class="fas fa-clipboard-check mr-2 text-info"></i>Origen: inventario
            </h3>
        </div>
        <div class="card-body pt-0">
            <div class="row">
                <div class="col-md-6">
                    <div class="info-item">
                        <label>Inventario</label>
                        <span class="text-white">
                            @can('inventories.list')
                                <a href="{{ route('inventarios.incidents', $inventarioOrigen) }}">#{{ $inventarioOrigen->id }}</a>
                            @else
                                #{{ $inventarioOrigen->id }}
                            @endcan
                            · {{ $inventarioOrigen->inventory_type_label }}
                            · {{ $inventarioOrigen->fecha ? substr((string) $inventarioOrigen->fecha, 0, 10) : '' }}
                        </span>
                    </div>
                    <div class="info-item">
                        <label>Inspector</label>
                        <span class="text-white">{{ $inventarioOrigen->user?->name ?? $incidencia->creator?->name ?? '—' }}</span>
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="info-item">
                        <label>Sección › ítem</label>
                        <span class="text-white">{{ $incidencia->location_label }}</span>
                    </div>
                    <div class="info-item">
                        <label>Estado del ítem</label>
                        <span class="text-white">{{ $incidencia->item_condition ?: '—' }}</span>
                    </div>
                    <div class="info-item">
                        <label>Incidencia detectada</label>
                        <span class="text-white">{{ $incidencia->created_at?->format('d/m/Y H:i') }} · {{ $incidencia->creator?->name ?? '—' }}</span>
                    </div>
                </div>
            </div>

            @if (! empty($incidencia->photos))
                <label class="small text-muted mb-1">Fotos originales del inventario</label>
                <div class="d-flex flex-wrap" style="gap: .5rem;">
                    @foreach ($incidencia->photos as $foto)
                        <a href="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($foto) }}" target="_blank">
                            <img src="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($foto) }}" alt="Foto original del daño" style="height: 70px; border-radius: 6px;">
                        </a>
                    @endforeach
                </div>
            @endif
        </div>
    </div>
@endif
