<div>
    @php
        $categorias = config('pqrs.categories', []);
        $prioridades = ['low' => 'Baja', 'medium' => 'Media', 'high' => 'Alta', 'critical' => 'Crítica'];
        $pendientes = $incidencias->where('status', 'pending');
    @endphp

    @if ($incidencias->isEmpty())
        <div class="card"><div class="card-body text-muted">Este inventario no tiene incidencias registradas.</div></div>
    @endif

    @if ($pendientes->isNotEmpty())
        <h5 class="mb-2"><i class="fas fa-inbox mr-1"></i> Pendientes ({{ $pendientes->count() }})</h5>
        @unless ($puedeDecidir)
            <div class="alert alert-info">No tienes permiso para crear PQRS ni descartar incidencias.</div>
        @endunless

        @foreach ($pendientes as $incidencia)
            @php $id = $incidencia->id; $tipos = $categorias[$form[$id]['category'] ?? ''] ?? []; @endphp
            <div class="card mb-3" wire:key="pendiente-{{ $id }}">
                <div class="card-header">
                    <strong>{{ $incidencia->location_label }}</strong>
                    @if ($incidencia->item_condition) <small class="text-muted">· estado {{ $incidencia->item_condition }}</small> @endif
                    <span class="badge {{ $incidencia->origin === 'suggested' ? 'badge-danger' : 'badge-warning' }} ml-1">
                        {{ $incidencia->origin === 'suggested' ? 'Sugerida' : 'Reportada a mano' }}
                    </span>
                    <small class="text-muted float-right">Reportó {{ $incidencia->creator?->name ?? '—' }}</small>
                </div>
                <div class="card-body">
                    @if (! empty($incidencia->photos))
                        <div class="d-flex flex-wrap mb-2" style="gap: .5rem;">
                            @foreach ($incidencia->photos as $foto)
                                <a href="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($foto) }}" target="_blank">
                                    <img src="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($foto) }}" alt="Foto del daño" style="height: 70px; border-radius: 6px;">
                                </a>
                            @endforeach
                        </div>
                    @endif

                    @if ($puedeDecidir)
                        <div class="form-group">
                            <label class="font-weight-bold">Descripción</label>
                            <textarea class="form-control @error("form.{$id}.description") is-invalid @enderror" rows="2" wire:model="form.{{ $id }}.description"></textarea>
                            @error("form.{$id}.description") <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>
                        <div class="form-row">
                            <div class="form-group col-md-3">
                                <label class="font-weight-bold">Categoría</label>
                                <select class="form-control @error("form.{$id}.category") is-invalid @enderror" wire:model.live="form.{{ $id }}.category">
                                    <option value="">Selecciona</option>
                                    @foreach (array_keys($categorias) as $categoria)
                                        <option value="{{ $categoria }}">{{ $categoria }}</option>
                                    @endforeach
                                </select>
                                @error("form.{$id}.category") <div class="invalid-feedback">{{ $message }}</div> @enderror
                            </div>
                            <div class="form-group col-md-3">
                                <label class="font-weight-bold">Tipo de daño</label>
                                <select class="form-control @error("form.{$id}.issue_type") is-invalid @enderror" wire:model="form.{{ $id }}.issue_type">
                                    <option value="">Selecciona</option>
                                    @foreach ($tipos as $tipo)
                                        <option value="{{ $tipo }}">{{ $tipo }}</option>
                                    @endforeach
                                </select>
                                @error("form.{$id}.issue_type") <div class="invalid-feedback">{{ $message }}</div> @enderror
                            </div>
                            <div class="form-group col-md-3">
                                <label class="font-weight-bold">Prioridad</label>
                                <select class="form-control" wire:model="form.{{ $id }}.priority">
                                    @foreach ($prioridades as $valor => $etiqueta)
                                        <option value="{{ $valor }}">{{ $etiqueta }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="form-group col-md-3">
                                <label class="font-weight-bold">Costo a cargo de</label>
                                <select class="form-control" wire:model="form.{{ $id }}.cost_bearer">
                                    @foreach (\App\Models\PqrsTicket::COST_BEARERS as $valor => $etiqueta)
                                        <option value="{{ $valor }}">{{ $etiqueta }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                        <div class="d-flex flex-wrap align-items-start" style="gap: .5rem;">
                            <button type="button" class="btn btn-primary" wire:click="convert({{ $id }})" wire:loading.attr="disabled">
                                <i class="fas fa-ticket-alt mr-1"></i> Crear PQRS
                            </button>
                            <div class="input-group" style="max-width: 460px;">
                                <input type="text" class="form-control @error("form.{$id}.dismissal_reason") is-invalid @enderror" maxlength="255"
                                       wire:model="form.{{ $id }}.dismissal_reason" placeholder="Motivo para descartar">
                                <div class="input-group-append">
                                    <button type="button" class="btn btn-outline-secondary" wire:click="dismiss({{ $id }})">Descartar</button>
                                </div>
                                @error("form.{$id}.dismissal_reason") <div class="invalid-feedback d-block">{{ $message }}</div> @enderror
                            </div>
                        </div>
                    @else
                        <p class="mb-0">{{ $incidencia->description ?: 'Sin descripción.' }}</p>
                    @endif
                </div>
            </div>
        @endforeach
    @endif

    @php $decididas = $incidencias->where('status', '!=', 'pending'); @endphp
    @if ($decididas->isNotEmpty())
        <h5 class="mb-2 mt-4"><i class="fas fa-history mr-1"></i> Decididas</h5>
        <div class="card">
            <ul class="list-group list-group-flush">
                @foreach ($decididas as $incidencia)
                    <li class="list-group-item">
                        <strong>{{ $incidencia->location_label }}</strong> — {{ str($incidencia->description ?: 'Sin descripción')->limit(100) }}
                        <div class="small text-muted">
                            @if ($incidencia->is_converted && $incidencia->ticket)
                                @php $ticket = $incidencia->ticket->setRelation('inventoryIncident', $incidencia); @endphp
                                <span class="badge {{ $ticket->status === 'cancelled' ? 'badge-secondary' : 'badge-success' }}">{{ $ticket->ticket_number }}</span>
                                {{ $ticket->status_label }}
                                @if ($ticket->completed_at) · trabajo terminado {{ $ticket->completed_at->format('d/m/Y') }} @endif
                                @if ($ticket->closed_at) · cerrado {{ $ticket->closed_at->format('d/m/Y') }} @endif
                                @if ($ticket->status === 'cancelled')
                                    · <span class="text-danger">Ticket cancelado{{ $ticket->cancellation_reason ? ': ' . $ticket->cancellation_reason : '' }}</span>
                                @endif
                                @can('tickets.show')
                                    · <a href="{{ route('pqrs.show-admin', $ticket) }}">ver ticket</a>
                                @endcan
                            @else
                                <span class="badge badge-secondary">Descartada</span> Motivo: {{ $incidencia->dismissal_reason }}
                            @endif
                            · {{ $incidencia->decider?->name ?? '—' }} {{ $incidencia->decided_at?->format('d/m/Y H:i') }}
                        </div>
                        @if ($incidencia->is_converted && $incidencia->ticket)
                            <details class="small mt-1">
                                <summary>Línea de tiempo</summary>
                                <ul class="mb-0 pl-3">
                                    @foreach (\App\Support\ApartmentHistory::ticketTimeline($incidencia->ticket) as $hito)
                                        <li>
                                            <span class="text-muted">{{ $hito['date']?->format('d/m/Y H:i') }}</span>
                                            {{ $hito['title'] }}
                                            @if ($hito['user']) <span class="text-muted">· {{ $hito['user'] }}</span> @endif
                                        </li>
                                    @endforeach
                                </ul>
                            </details>
                        @endif
                    </li>
                @endforeach
            </ul>
        </div>
    @endif
</div>
