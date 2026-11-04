@extends('adminlte::page')

@section('title', 'Perfil de Contratista - ' . $contractor->name)

@section('content_header')
<div class="d-flex flex-wrap justify-content-between align-items-center">
    <h1 class="mb-2 mb-md-0 font-weight-bold">
        <i class="fas fa-user-hard-hat text-primary mr-2"></i>
        Contratista: <span class="font-weight-bold">{{ $contractor->name }}</span>
    </h1>

    <div class="d-flex align-items-center" style="gap: 0.75rem;">
        <span class="badge badge-primary px-3 py-2 shadow-sm font-weight-normal" style="font-size: 0.9rem;">
            <i class="fas fa-ticket-alt mr-1"></i> Total Asignados: {{ $contractor->assignedTickets->count() }}
        </span>
        <a class="btn btn-success btn-sm shadow-sm px-3" href="{{ url()->previous() }}">
            <i class="fas fa-arrow-left mr-1"></i> Regresar
        </a>
    </div>
</div>
@stop

@section('content')

{{-- Tarjeta de Datos Generales del Contratista --}}
<div class="card card-primary card-outline shadow-sm">
    <div class="card-header border-0 pt-3">
        <h3 class="card-title font-weight-bold text-dark">
            <i class="fas fa-id-card mr-2 text-primary"></i>Información General del Contratista
        </h3>
    </div>
    <div class="card-body pt-0">
        <div class="row">
            <div class="col-md-3 mb-2">
                <span class="text-muted d-block small">Nombre completo</span>
                <strong class="text-dark">{{ $contractor->name }}</strong>
            </div>
            <div class="col-md-3 mb-2">
                <span class="text-muted d-block small">Correo electrónico</span>
                <strong class="text-dark">{{ $contractor->email }}</strong>
            </div>
            <div class="col-md-3 mb-2">
                <span class="text-muted d-block small">Teléfono de contacto</span>
                <strong class="text-dark">
                    <i class="fas fa-phone-alt text-success mr-1 small"></i> {{ $contractor->phone ?? 'No registrado' }}
                </strong>
            </div>
            <div class="col-md-3 mb-2">
                <span class="text-muted d-block small">Usuario vinculado (Sistema)</span>
                <strong class="text-dark">
                    {{ $contractor->user->name ?? 'Independiente / Sin cuenta asociada' }}
                </strong>
            </div>
        </div>
    </div>
</div>

{{-- Tarjetas de Resumen / Estadísticas Rápidas --}}
@php
    $allTickets = $contractor->assignedTickets;
    
    // 1. Tickets Pendientes / En Gestión inicial
    $pendingTickets = $allTickets->filter(function($ticket) {
        return in_array($ticket->status, [
            'created', 'validated', 'assigned_pending_accept', 'assigned', 
            'visit_scheduled', 'visit_scheduled_confirmed', 'diagnosed', 
            'quoted_pending', 'quoted', 'approved', 'work_scheduled', 'work_scheduled_confirmed'
        ]);
    });
    
    // 2. Tickets En Ejecución Activa
    $inProgressTickets = $allTickets->filter(function($ticket) {
        return in_array($ticket->status, ['in_progress', 'work_reported']);
    });

    // 3. Tickets Finalizados / Cerrados
    $completedTickets = $allTickets->filter(function($ticket) {
        return in_array($ticket->status, ['finished', 'closed']);
    });
@endphp

<div class="row">
    <div class="col-lg-4 col-12">
        <div class="small-box bg-info shadow-sm">
            <div class="inner">
                <h3>{{ $pendingTickets->count() }}</h3>
                <p>Pendientes / En Gestión</p>
            </div>
            <div class="icon">
                <i class="fas fa-clock"></i>
            </div>
        </div>
    </div>

    <div class="col-lg-4 col-12">
        <div class="small-box bg-warning shadow-sm">
            <div class="inner">
                <h3>{{ $inProgressTickets->count() }}</h3>
                <p>En Ejecución / Activos</p>
            </div>
            <div class="icon">
                <i class="fas fa-tools"></i>
            </div>
        </div>
    </div>

    <div class="col-lg-4 col-12">
        <div class="small-box bg-success shadow-sm">
            <div class="inner">
                <h3>{{ $completedTickets->count() }}</h3>
                <p>Finalizados / Cerrados</p>
            </div>
            <div class="icon">
                <i class="fas fa-check-circle"></i>
            </div>
        </div>
    </div>
</div>

{{-- Sección de Tickets Asignados --}}
<div class="card card-outline card-info shadow-sm">
    <div class="card-header bg-white border-0 pt-3">
        <h3 class="card-title font-weight-bold text-dark">
            <i class="fas fa-tasks mr-2 text-info"></i>Historial de Tickets y Solicitudes Asignadas
        </h3>
    </div>
    
    <div class="card-body">
        @if($allTickets->isEmpty())
            <div class="alert alert-info mb-0 shadow-sm">
                <i class="icon fas fa-info-circle"></i> Este contratista no tiene tickets asignados actualmente.
            </div>
        @else
            <div class="table-responsive">
                <table class="table table-hover text-center mb-0">
                    <thead class="bg-light text-secondary border-bottom">
                        <tr>
                            <th class="py-3"># Ticket</th>
                            <th class="py-3 text-left">Categoría / Asunto</th>
                            <th class="py-3">Fecha Asignación</th>
                            <th class="py-3">Prioridad</th>
                            <th class="py-3">Estado Actual</th>
                            <th class="py-3">Acciones</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($allTickets as $ticket)
                            <tr>
                                <td class="align-middle font-weight-bold text-dark">
                                    #{{ $ticket->ticket_number ?? $ticket->id }}
                                </td>
                                <td class="align-middle text-left">
                                    <span class="font-weight-bold text-dark">{{ $ticket->category ?? 'Solicitud General' }}</span>
                                    @if(!empty($ticket->subject))
                                        <small class="d-block text-muted">{{ Str::limit($ticket->subject, 40) }}</small>
                                    @endif
                                </td>
                                <td class="align-middle text-muted small">
                                    <i class="far fa-calendar-alt mr-1"></i>
                                    {{ optional($ticket->created_at)->format('d-m-Y H:i') }}
                                </td>
                                <td class="align-middle">
                                    <span class="badge badge-warning px-2 py-1">
                                        {{ $ticket->priority_label ?? 'Normal' }}
                                    </span>
                                </td>
                                <td class="align-middle">
                                    @php
                                        $statusColors = [
                                            'created' => 'badge-secondary',
                                            'cancelled' => 'badge-danger',
                                            'validated' => 'badge-info',
                                            'assigned_pending_accept' => 'badge-warning',
                                            'assigned' => 'badge-primary',
                                            'visit_scheduled' => 'badge-info',
                                            'visit_scheduled_confirmed' => 'badge-info',
                                            'diagnosed' => 'badge-primary',
                                            'quoted_pending' => 'badge-warning',
                                            'quoted' => 'badge-info',
                                            'approved' => 'badge-success',
                                            'rejected' => 'badge-danger',
                                            'work_scheduled' => 'badge-primary',
                                            'work_scheduled_confirmed' => 'badge-primary',
                                            'in_progress' => 'badge-warning',
                                            'work_reported' => 'badge-info',
                                            'finished' => 'badge-success',
                                            'closed' => 'badge-dark',
                                        ];
                                        $badgeClass = $statusColors[$ticket->status] ?? 'badge-secondary';
                                    @endphp
                                    <span class="badge {{ $badgeClass }} px-2 py-1 font-weight-bold">
                                        {{ $ticket->status_text ?? $ticket->status_label }}
                                    </span>
                                </td>
                                <td class="align-middle">
                                    {{-- Ajusta esta ruta según la vista de detalle de ticket que maneje tu sistema --}}
                                    <a href="{{ route('pqrs.show-admin', $ticket->id) }}"
                                        target="_blank"
                                        class="btn btn-sm btn-outline-primary shadow-sm px-3">
                                        <i class="fas fa-eye mr-1"></i> Ver Detalle
                                    </a>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>
</div>

@stop