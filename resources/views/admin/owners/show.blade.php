@extends('adminlte::page')

@section('title', 'PQRS ' . $owner->name)

@section('content_header')
<div class="d-flex flex-wrap justify-content-between align-items-center">
    <!-- Título principal -->
    <h1 class="mb-2 mb-md-0">
        <i class="fas fa-building text-primary mr-2"></i>
        Propietario: <span class="font-weight-bold">{{ $owner->name }}</span>
    </h1>

    <!-- Acciones / Insignia y Botón alineados -->
    <div class="d-flex align-items-center" style="gap: 0.75rem;">
        <span class="badge badge-primary px-3 py-2 shadow-sm font-weight-normal" style="font-size: 0.9rem;">
            <i class="fas fa-door-open mr-1"></i> Propiedades: {{ $owner->apartments->count() }}
        </span>
        <a class="btn btn-success btn-sm shadow-sm px-3" href="{{ route('owners.list') }}">
            <i class="fas fa-arrow-left mr-1"></i> Regresar
        </a>
    </div>
</div>
@stop

@section('content')

{{-- Tarjeta de información del propietario optimizada --}}
<div class="card card-primary card-outline shadow-sm">
    <div class="card-header border-0">
        <h3 class="card-title font-weight-bold">
            <i class="fas fa-user-tie mr-2 text-primary"></i>Datos Generales del Propietario
        </h3>
    </div>
    <div class="card-body pt-0">
        <div class="row">
            <div class="col-md-3 mb-2">
                <span class="text-muted d-block small">Nombre completo</span>
                <strong class="text-dark">{{ $owner->name }}</strong>
            </div>
            <div class="col-md-3 mb-2">
                <span class="text-muted d-block small">Correo electrónico</span>
                <strong class="text-dark">{{ $owner->email }}</strong>
            </div>
            <div class="col-md-3 mb-2">
                <span class="text-muted d-block small">Teléfono de contacto</span>
                <strong class="text-dark">{{ $owner->phone }}</strong>
            </div>
        </div>
    </div>
</div>

{{-- Listado de Propiedades con Acordeón Estilizado --}}
<div class="card shadow-sm">
    <div class="card-header bg-white border-0 pt-3">
        <h3 class="card-title font-weight-bold text-dark">
            <i class="fas fa-home mr-2 text-primary"></i>Propiedades Asociadas
        </h3>
    </div>

    <div class="card-body">
        @if($owner->apartments->isEmpty())
            <div class="alert alert-info mb-0 shadow-sm">
                <i class="icon fas fa-info-circle"></i> Este propietario no tiene propiedades registradas actualmente.
            </div>
        @else
            <div id="accordion">
                @foreach ($owner->apartments as $apartment)
                    <div class="card card-secondary card-outline mb-3 shadow-sm" style="border-radius: 8px; overflow: hidden;">
                        <div class="card-header bg-light" id="heading-{{ $apartment->id }}">
                            <h5 class="mb-0">
                                <button class="btn btn-link btn-block text-left text-dark font-weight-bold text-decoration-none p-0" data-toggle="collapse" data-target="#collapseApartment-{{ $apartment->id }}" aria-expanded="true" aria-controls="collapseApartment-{{ $apartment->id }}">
                                    <div class="d-flex justify-content-between align-items-center">
                                        <span>
                                            <i class="fas fa-door-open mr-2 text-primary"></i>
                                            Torre: <span class="text-dark">{{ $apartment->bloque }}</span> | 
                                            Apto: <span class="text-dark">{{ $apartment->numero_apartamento }}</span> | 
                                            Condominio: <span class="text-muted">{{ $apartment->condominio->nombre }}</span>
                                        </span>
                                        <i class="fas fa-chevron-down text-muted small"></i>
                                    </div>
                                </button>
                            </h5>
                        </div>

                        <div id="collapseApartment-{{ $apartment->id }}" class="collapse" aria-labelledby="heading-{{ $apartment->id }}" data-parent="#accordion">
                            <div class="card-body bg-white">
                                <h6 class="text-uppercase text-muted font-weight-bold mb-3 small" style="letter-spacing: .5px;">
                                    <i class="fas fa-user-shield mr-1 text-primary"></i> Información del Inquilino y Solicitudes
                                </h6>

                                @forelse ($apartment->tenants as $tenant)
                                    <div class="card bg-light border-0 mb-3 shadow-none" style="border-left: 4px solid #007bff !important;">
                                        <div class="card-body py-3">
                                            <div class="row">
                                                <div class="col-md-4 mb-2">
                                                    <span class="text-muted small d-block">Inquilino</span>
                                                    <strong>{{ $tenant->name }}</strong>
                                                </div>
                                                <div class="col-md-4 mb-2">
                                                    <span class="text-muted small d-block">Documento</span>
                                                    <span>{{ $tenant->document_type }}: {{ $tenant->document_number }}</span>
                                                </div>
                                                <div class="col-md-4 mb-2">
                                                    <span class="text-muted small d-block">Contacto</span>
                                                    <span><i class="fas fa-phone-alt mr-1 text-success small"></i> {{ $tenant->phone }}</span>
                                                </div>
                                            </div>
                                        </div>
                                    </div>

                                    @if ($tenant->tickets && $tenant->tickets->count() > 0)
                                        <div class="ml-md-3 pl-md-3 border-left mb-4">
                                            <span class="text-secondary font-weight-bold small d-mb-2">
                                                <i class="fas fa-ticket-alt mr-1 text-warning"></i> Solicitudes asociadas ({{ $tenant->tickets->count() }})
                                            </span>
                                            
                                            @foreach ($tenant->tickets as $ticket)
                                                <div class="card border-0 shadow-sm mt-2 mb-2" style="border-left: 3px solid #17a2b8 !important;">
                                                    <div class="card-body py-2 px-3">
                                                        <div class="row text-sm align-items-center">
                                                            <div class="col-md-3 mb-1 mb-md-0">
                                                                <span class="badge badge-light border text-muted">
                                                                    <i class="far fa-clock mr-1"></i>{{ $ticket->created_at->format('d-m-Y H:i') }}
                                                                </span>
                                                            </div>
                                                            <div class="col-md-3 mb-1 mb-md-0">
                                                                <strong>#{{ $ticket->ticket_number }}</strong>
                                                            </div>
                                                            <div class="col-md-3 mb-1 mb-md-0 text-muted">
                                                                {{ $ticket->category }}
                                                            </div>
                                                            <div class="col-md-3 text-md-right">
                                                                <span class="badge badge-warning px-2 py-1">{{ $ticket->priority_label }}</span>
                                                                <span class="badge badge-primary px-2 py-1 ml-1">{{ $ticket->status_label }}</span>
                                                            </div>
                                                        </div>
                                                    </div>
                                                </div>
                                            @endforeach
                                        </div>
                                    @endif
                                @empty
                                    <div class="text-muted font-italic py-2">
                                        <i class="fas fa-info-circle mr-1"></i> No hay inquilinos registrados para esta propiedad.
                                    </div>
                                @endforelse

                            </div>
                        </div>
                    </div>
                @endforeach
            </div>
        @endif
    </div>
</div>
@stop