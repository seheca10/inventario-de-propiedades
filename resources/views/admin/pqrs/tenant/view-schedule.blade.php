<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta http-equiv="X-UA-Compatible" content="ie=edge">
    <title>Agenda de Visita Técnica - {{ $ticket->ticket_number }}</title>

    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@4.6.2/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.4/css/all.min.css">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">

    <style>
        body {
            background-color: #f8f9fa;
            font-family: 'Inter', sans-serif;
        }

        .logo-container img {
            max-height: 80px;
            width: auto;
            object-fit: contain;
        }

        .schedule-card {
            border-radius: 16px;
            border: none;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.05);
        }

        .date-option-wrapper input[type="radio"] {
            position: absolute;
            opacity: 0;
            width: 0;
            height: 0;
        }

        .date-option {
            border: 2px solid #e2e8f0;
            border-radius: 12px;
            padding: 18px 24px;
            margin-bottom: 12px;
            cursor: pointer;
            transition: all 0.2s ease-in-out;
            display: flex;
            justify-content: space-between;
            align-items: center;
            background-color: #ffffff;
        }

        .date-option:hover {
            border-color: #cbd5e1;
            background-color: #f1f5f9;
        }

        .date-option-wrapper input[type="radio"]:checked + .date-option {
            border-color: #4f46e5;
            background-color: #f5f3ff;
            box-shadow: 0 0 0 1px #4f46e5;
        }

        .date-option-wrapper input[type="radio"]:focus + .date-option {
            box-shadow: 0 0 0 3px rgba(79, 70, 229, 0.2);
        }

        .day-name {
            font-size: 1.15rem;
            font-weight: 700;
            text-transform: capitalize;
            color: #1e293b;
        }

        .date-option-wrapper input[type="radio"]:checked + .date-option .day-name {
            color: #4f46e5;
        }

        .date-detail {
            color: #64748b;
            font-size: 0.9rem;
            text-transform: capitalize;
        }

        .time-detail {
            font-size: 1.2rem;
            font-weight: 700;
            color: #334155;
        }

        .schedule-window {
            margin-top: 8px;
            color: #64748b;
            font-size: 0.78rem;
            line-height: 1.4;
        }

        .schedule-window i {
            color: #4f46e5;
        }

        .btn-confirm {
            background-color: #4f46e5;
            color: #ffffff;
            border: none;
            border-radius: 12px;
            padding: 14px;
            font-weight: 600;
            font-size: 1.05rem;
            transition: background-color 0.2s;
        }

        .btn-confirm:hover,
        .btn-confirm:focus {
            background-color: #4338ca;
            color: #ffffff;
        }

        .schedule-explanation {
            background-color: #f5f3ff;
            border: 1px solid #ddd6fe;
            border-radius: 10px;
            padding: 12px 15px;
            color: #4c1d95;
            font-size: 0.82rem;
            line-height: 1.5;
        }
    </style>
</head>

<body>

@php
    $workSchedules = $schedules->where('type', 'work');
    $hasWorkSchedules = $workSchedules->isNotEmpty();

    $activeSchedules = $hasWorkSchedules ? $workSchedules : $schedules;

    $confirmedSchedule = $activeSchedules->firstWhere('confirmed_at', '!=', null);
@endphp

<div class="container py-5">

    <div class="text-center mb-4 logo-container">
        <img
            src="{{ asset('assets/images/LOGO-3D-PAGINA-CARTAGENA-NORTE-color.png') }}"
            width="160"
            height="auto"
            alt="Logo"
            class="mb-3"
        >

        <h2 class="font-weight-bold text-dark mt-2" style="font-size: 1.75rem;">
            Agenda de Visita Técnica
        </h2>

        <p class="text-muted small">
            Ticket #{{ $ticket->ticket_number }}
        </p>
    </div>

    <div class="row justify-content-center">
        <div class="col-md-9 col-lg-7">

            <div class="card schedule-card">
                <div class="card-body p-4 p-md-5">

                    @if(session('success'))
                        <div class="alert alert-success alert-dismissible fade show" role="alert">
                            {{ session('success') }}

                            <button type="button" class="close" data-dismiss="alert" aria-label="Close">
                                <span aria-hidden="true">&times;</span>
                            </button>
                        </div>
                    @endif

                    <div class="text-center mb-4">

                        @if(!$confirmedSchedule)

                            <div class="text-primary mb-3">
                                <i class="fas fa-calendar-alt fa-2x" style="color: #4f46e5;"></i>
                            </div>

                            <h5 class="font-weight-bold text-dark">
                                ¿Cuándo podemos visitarte?
                            </h5>

                            <p class="text-muted small mb-3">
                                Selecciona uno de los horarios disponibles para tu revisión.
                            </p>

                            <div class="schedule-explanation text-left">
                                <i class="fas fa-info-circle mr-1"></i>
                                <strong>Ten en cuenta:</strong> la hora indicada corresponde
                                al inicio de la ventana de visita. El técnico podrá llegar
                                en cualquier momento durante la siguiente hora.
                            </div>

                        @else

                            <div class="text-success mb-3">
                                <i class="fas fa-check-circle fa-2x"></i>
                            </div>

                            <h5 class="font-weight-bold text-dark">
                                Visita de {{ $confirmedSchedule->type_label }} Programada
                            </h5>

                            <p class="text-muted small">
                                Esta cita ya se encuentra confirmada en nuestro sistema.
                            </p>

                        @endif

                    </div>

                    <hr class="my-4">

                    @if(!$confirmedSchedule)

                        <form action="{{ route('tenant.schedule.confirm', $ticket->id) }}" method="POST">
                            @csrf

                            <div class="form-group">

                                @foreach ($activeSchedules->whereNull('confirmed_at') as $schedule)

                                    @php
                                        $date = \Carbon\Carbon::parse($schedule->scheduled_at);
                                        $endDate = $date->copy()->addHour();
                                    @endphp

                                    <div class="date-option-wrapper">

                                        <input
                                            type="radio"
                                            name="selected_option"
                                            id="schedule_{{ $schedule->id }}"
                                            value="{{ $schedule->id }}"
                                            required
                                        >

                                        <label
                                            for="schedule_{{ $schedule->id }}"
                                            class="date-option"
                                        >

                                            <div>

                                                <div class="day-name">
                                                    {{ $date->translatedFormat('l d') }}
                                                </div>

                                                <div class="date-detail">
                                                    {{ $date->translatedFormat('F Y') }}
                                                </div>

                                                <div class="schedule-window">
                                                    <i class="fas fa-clock mr-1"></i>
                                                    Visita entre
                                                    <strong>{{ $date->format('h:i A') }}</strong>
                                                    y
                                                    <strong>{{ $endDate->format('h:i A') }}</strong>
                                                </div>

                                            </div>

                                            <div class="time-detail text-right">
                                                {{ $date->format('h:i A') }}

                                                <div class="small text-muted font-weight-normal">
                                                    Inicio
                                                </div>
                                            </div>

                                        </label>

                                    </div>

                                @endforeach

                            </div>

                            <button
                                type="submit"
                                class="btn btn-confirm btn-block shadow-sm mt-4"
                            >
                                <i class="fas fa-calendar-check mr-2"></i>
                                Confirmar Cita
                            </button>

                        </form>

                        <!-- Section: Add to Calendar -->
                        <div class="mt-4 p-3 rounded-lg" style="background-color: #f8f9fa;">
                            <h6 class="font-weight-bold text-primary small mb-3">
                                <i class="fas fa-calendar mr-1"></i>
                                Agregar a tu calendario
                            </h6>
                            
                            @php
                            $calendarData = json_decode(session('calendarData', '{}'), true) ?? [];
                            $scheduleId = null;
                            @endphp
                            
                            @foreach ($activeSchedules->whereNull('confirmed_at') as $schedule)
                                @php
                                    $scheduleId = $schedule->id;
                                @endphp>
                                
                                @if(isset($calendarData[$scheduleId]))
                                    <div class="calendar-links-row">
                                        <div class="calendar-link-item">
                                            <a 
                                                href="{{ $calendarData[$scheduleId]['google'] }}" 
                                                target="_blank" 
                                                rel="noopener noreferrer"
                                                class="btn-sm calendar-btn google-btn"
                                                title="Agregar a Google Calendar"
                                            >
                                                <i class="fab fa-google-calendar mr-1 text-primary"></i>
                                                Google
                                            </a>
                                        </div>
                                        <div class="calendar-link-item">
                                            <a 
                                                href="{{ $calendarData[$scheduleId]['outlook'] }}" 
                                                target="_blank" 
                                                rel="noopener noreferrer"
                                                class="btn-sm calendar-btn outlook-btn"
                                                title="Agregar a Outlook Calendar"
                                            >
                                                <i class="fas fa-outlook text-info"></i>
                                                Outlook
                                            </a>
                                        </div>
                                        <div class="calendar-link-item">
                                            <a 
                                                href="data:text/calendar;charset=utf-8,{{ urlencode(substr($calendarData[$scheduleId]['apple'], 0, 200)) }}" 
                                                target="_blank" 
                                                rel="noopener noreferrer"
                                                class="btn-sm calendar-btn apple-btn"
                                                title="Agendar en Apple Calendar (iCal)"
                                            >
                                                <i class="fas fa-calendar-check text-success"></i>
                                                Apple
                                            </a>
                                        </div>
                                    </div>
                                @endif
                            @endforeach
                        </div>
                        
                        <!-- End Add to Calendar Section -->

                    @else

                        @php
                            $date = \Carbon\Carbon::parse($confirmedSchedule->scheduled_at);
                            $endDate = $date->copy()->addHour();
                        @endphp

                        <div class="text-center py-4 px-3 bg-light rounded-lg border">

                            <p class="text-uppercase text-muted font-weight-bold small mb-2">
                                Cita Confirmada
                            </p>

                            <h2
                                class="text-success font-weight-bold mb-1"
                                style="font-size: 1.5rem;"
                            >
                                {{ $date->translatedFormat('l d \d\e F') }}
                            </h2>

                            <h3
                                class="text-dark font-weight-bold mb-2"
                                style="font-size: 1.3rem;"
                            >
                                {{ $date->format('h:i A') }}
                                -
                                {{ $endDate->format('h:i A') }}
                            </h3>

                            <p class="text-muted small mb-0">
                                <i class="fas fa-clock mr-1"></i>
                                Ventana de llegada del técnico: 1 hora
                            </p>

                            <div class="mt-4">
                                <span
                                    class="badge badge-success px-4 py-2 font-weight-bold"
                                    style="font-size: 0.85rem; border-radius: 30px;"
                                >
                                    <i class="fas fa-user-shield mr-1"></i>
                                    Técnico Notificado
                                </span>
                            </div>

                        </div>

                        <div
                            class="alert alert-warning d-flex align-items-center mt-4 p-3"
                            role="alert"
                        >
                            <i class="fas fa-exclamation-triangle mr-3 fa-lg text-warning"></i>

                            <div class="small">
                                <strong>Importante:</strong>
                                asegúrate de que un adulto se encuentre en el inmueble
                                durante toda la ventana de visita seleccionada.
                                El técnico puede llegar en cualquier momento entre
                                <strong>{{ $date->format('h:i A') }}</strong> y
                                <strong>{{ $endDate->format('h:i A') }}</strong>.
                            </div>
                        </div>

                    @endif

                </div>
            </div>

            <div class="text-center mt-4">
                <a
                    href="https://wa.me/573137915029"
                    target="_blank"
                    class="text-muted font-weight-bold small btn-link text-decoration-none"
                >
                    <i class="fab fa-whatsapp text-success mr-1"></i>
                    ¿Necesitas ayuda? Contactar soporte
                </a>
            </div>

        </div>
    </div>
</div>

</body>
</html>