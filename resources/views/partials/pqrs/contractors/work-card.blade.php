{{-- Tarjeta de un trabajo del contratista. Variables: $trabajo (App\Support\TrabajoContratista), $tarifaAdministrativa. --}}
@php
    use App\Support\TrabajoContratista as T;

    $ticket = $trabajo->ticket;
    $visita = $trabajo->visita;
    $prioridad = match ($ticket->priority) {
        'critical', 'high' => 'ct-prio-alta',
        'medium' => 'ct-prio-media',
        default => 'ct-prio-baja',
    };
@endphp

<article class="card ct-card ct-{{ $trabajo->grupo }}">
    <div class="card-body">

        {{-- Encabezado --}}
        <div class="ct-card-top">
            <div>
                <div class="ct-numero">{{ $ticket->ticket_number }}</div>
                <div class="ct-problema">{{ $ticket->issue_type }}</div>
                <div class="ct-categoria">{{ $ticket->category }}</div>
            </div>
            <div class="text-right">
                <span class="ct-prio {{ $prioridad }}">{{ $ticket->priority_label }}</span>
            </div>
        </div>

        {{-- Qué sigue --}}
        <div class="ct-sigue">
            <i class="fas {{ $trabajo->grupo === T::POR_HACER ? 'fa-arrow-circle-right' : ($trabajo->grupo === T::HISTORIAL ? 'fa-check-circle' : 'fa-clock') }}"></i>
            <span>{{ $trabajo->siguientePaso }}</span>
        </div>

        {{-- Visita --}}
        @if ($visita?->scheduled_at && $visita->confirmed_at && $trabajo->grupo !== T::HISTORIAL)
            <div class="ct-visita {{ $trabajo->esHoy() ? 'hoy' : '' }}">
                <div>
                    <div class="ct-label">{{ $visita->type === 'work' ? 'Visita de trabajo' : 'Visita de diagnóstico' }}
                        @if ($trabajo->esHoy()) <span class="ct-hoy">HOY</span> @endif
                    </div>
                    <div class="ct-fecha">{{ ucfirst($visita->scheduled_at->translatedFormat('l j \d\e F')) }}</div>
                    <div class="ct-hora">{{ $visita->scheduled_at->format('g:i A') }} – {{ $visita->scheduled_at->copy()->addHour()->format('g:i A') }}</div>
                </div>
                @if ($calendario = $trabajo->enlaceCalendario())
                    <a href="{{ $calendario }}" target="_blank" rel="noopener" class="btn btn-sm btn-outline-light ct-btn-cal" title="Agregar a Google Calendar">
                        <i class="far fa-calendar-plus"></i><span class="d-none d-sm-inline"> Calendario</span>
                    </a>
                @endif
            </div>
        @endif

        {{-- Dónde y con quién --}}
        <ul class="ct-datos">
            <li>
                <i class="fas fa-map-marker-alt"></i>
                <span>{{ $trabajo->ubicacion() ?? 'Ubicación por confirmar con el operador' }}</span>
                @if ($mapa = $trabajo->enlaceMapa())
                    <a href="{{ $mapa }}" target="_blank" rel="noopener" class="ct-link">Cómo llegar</a>
                @endif
            </li>
            <li>
                <i class="fas fa-user"></i>
                <span>{{ $ticket->contact_name ?: 'Sin nombre' }}</span>
            </li>
        </ul>

        @if ($trabajo->grupo !== T::HISTORIAL && $trabajo->telefono())
            <div class="ct-contacto">
                <a href="tel:+57{{ ltrim(preg_replace('/^57/', '', $trabajo->telefono()), '+') }}" class="btn btn-sm btn-outline-light"><i class="fas fa-phone-alt"></i> Llamar</a>
                <a href="{{ $trabajo->enlaceWhatsApp() }}" target="_blank" rel="noopener" class="btn btn-sm ct-btn-wa"><i class="fab fa-whatsapp"></i> WhatsApp</a>
            </div>
        @endif

        @if ($ticket->damagePhotos->isNotEmpty())
            <div>
                <div class="ct-label mb-1"><i class="fas fa-camera"></i> Fotos del daño ({{ $ticket->damagePhotos->count() }})</div>
                @include('partials.pqrs.fotos.galeria', ['fotos' => $ticket->damagePhotos, 'max' => 4])
            </div>
        @elseif ($trabajo->grupo !== \App\Support\TrabajoContratista::HISTORIAL)
            <div class="ct-sin-fotos"><i class="fas fa-camera"></i> Sin fotos del daño todavía</div>
        @endif

        @if ($ticket->description)
            <details class="ct-desc">
                <summary>Descripción del arrendatario</summary>
                <p>{{ $ticket->description }}</p>
            </details>
        @endif

        @if ($trabajo->cotizacionRechazada && in_array($ticket->status, ['diagnosed', 'rejected'], true))
            <div class="ct-rechazo">
                <b><i class="fas fa-times-circle"></i> Cotización rechazada</b>
                ({{ '$' . number_format($trabajo->cotizacionRechazada->total_amount, 0, ',', '.') }})
                @if ($trabajo->cotizacionRechazada->rejection_reason)
                    <div>Motivo: {{ $trabajo->cotizacionRechazada->rejection_reason }}</div>
                @endif
            </div>
        @endif

        {{-- Acción principal --}}
        @if ($trabajo->grupo !== T::HISTORIAL)
            <div class="ct-acciones">
                @switch($trabajo->accion)
                    @case('accept')
                        <form action="{{ route('contractors.accept-ticket', $ticket) }}" method="POST">
                            @csrf
                            <button type="submit" class="btn ct-btn-primario btn-block"><i class="fas fa-check"></i> Aceptar el caso</button>
                        </form>
                        @break
                    @case('report_diagnosis')
                        @if ($trabajo->disponibleDesde)
                            <button class="btn btn-outline-secondary btn-block" disabled><i class="fas fa-lock"></i> Registrar diagnóstico · desde el {{ $trabajo->disponibleDesde->format('d/m') }}</button>
                        @else
                            <a href="{{ route('contractors.register-schedule-view', $ticket) }}" class="btn ct-btn-primario btn-block"><i class="fas fa-clipboard-check"></i> Registrar diagnóstico</a>
                        @endif
                        @break
                    @case('submit_quote')
                        <button type="button" class="btn ct-btn-primario btn-block" data-toggle="modal" data-target="#modalQuote-{{ $ticket->id }}">
                            <i class="fas fa-file-invoice-dollar"></i> {{ $trabajo->cotizacionRechazada ? 'Enviar nueva cotización' : 'Enviar cotización' }}
                        </button>
                        @break
                    @case('start_work')
                        @if ($trabajo->disponibleDesde)
                            <button class="btn btn-outline-secondary btn-block" disabled><i class="fas fa-lock"></i> Iniciar trabajo · desde el {{ $trabajo->disponibleDesde->format('d/m') }}</button>
                        @else
                            <form action="{{ route('start.work-schedule', $ticket) }}" method="POST">
                                @csrf
                                @method('PUT')
                                <button type="submit" class="btn ct-btn-primario btn-block"><i class="fas fa-play"></i> Iniciar trabajo</button>
                            </form>
                        @endif
                        @break
                    @case('finish_work')
                        <a href="{{ route('contractors.register-schedule-view', $ticket) }}" class="btn ct-btn-exito btn-block"><i class="fas fa-flag-checkered"></i> Finalizar trabajo</a>
                        @break
                @endswitch
            </div>
        @endif

        <div class="ct-pie">
            <span class="badge {{ $ticket->status_color }}">{{ $ticket->status_label }}</span>
            <span>Asignado {{ $trabajo->asignacion->assigned_at ? \Illuminate\Support\Carbon::parse($trabajo->asignacion->assigned_at)->format('d/m/Y') : '' }}</span>
        </div>
    </div>
</article>

@if ($trabajo->accion === 'submit_quote')
    @include('partials.pqrs.contractors.modal-quote', ['trabajo' => $trabajo, 'tarifaAdministrativa' => $tarifaAdministrativa])
@endif
