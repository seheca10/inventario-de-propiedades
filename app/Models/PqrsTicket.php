<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Str;

class PqrsTicket extends Model
{
    use HasFactory, Concerns\RegistraActividad;

    protected $table = 'pqrs_tickets';

    /**
     * `status` y sus fechas NO son asignables en masa: solo PqrsWorkflow los cambia.
     * ticket_number y public_token los genera PqrsTicketObserver.
     */
    protected $fillable = [
        'description',
        'category',
        'issue_type',
        'priority',
        'source',
        'reporter_type',
        'reporter_relationship',
        'channel',
        'cost_bearer',
        'managed_internally',
        'created_by',
        'contract_number',
        'owner_id',
        'tenant_id',
        'apartment_id',
        'reporter_name',
        'reporter_document',
        'reporter_email',
        'reporter_phone',
        'condominio_id',
        'reported_block',
        'reported_unit',
        'cancellation_reason',
    ];

    protected $hidden = [
        'public_token',
    ];

    protected $casts = [
        'assigned_at' => 'datetime',
        'completed_at' => 'datetime',
        'closed_at' => 'datetime',
        'cancelled_at' => 'datetime',
        'managed_internally' => 'boolean',
    ];

    /**
     * @deprecated Desde el sprint 7 el origen se guarda en `reporter_type` + `channel`.
     *             `source` se sigue escribiendo por compatibilidad con datos y vistas existentes.
     */
    public const SOURCE_TENANT = 'tenant';
    /** @deprecated Ver SOURCE_TENANT. */
    public const SOURCE_STAFF = 'staff';

    // Quién reporta.
    public const REPORTER_TENANT = 'tenant';
    public const REPORTER_OWNER = 'owner';
    public const REPORTER_AGENCY = 'agency';
    public const REPORTER_THIRD_PARTY = 'third_party';

    public const REPORTER_TYPES = [
        self::REPORTER_TENANT => 'Arrendatario',
        self::REPORTER_OWNER => 'Propietario',
        self::REPORTER_AGENCY => 'Inmobiliaria',
        self::REPORTER_THIRD_PARTY => 'Tercero',
    ];

    /**
     * Respuestas posibles a "Usted es" en el formulario público: solo arrendatarios y
     * propietarios. Terceros e inmobiliaria se radican desde la intranet.
     */
    public const PUBLIC_REPORTER_TYPES = [
        self::REPORTER_TENANT,
        self::REPORTER_OWNER,
    ];

    // Por dónde entró.
    public const CHANNEL_PUBLIC_FORM = 'public_form';
    public const CHANNEL_INTRANET = 'intranet';
    public const CHANNEL_INVENTORY = 'inventory';
    public const CHANNEL_PHONE = 'phone';
    public const CHANNEL_WHATSAPP = 'whatsapp';
    public const CHANNEL_EMAIL = 'email';

    public const CHANNELS = [
        self::CHANNEL_PUBLIC_FORM => 'Formulario público',
        self::CHANNEL_INTRANET => 'Intranet',
        self::CHANNEL_INVENTORY => 'Inventario',
        self::CHANNEL_PHONE => 'Llamada telefónica',
        self::CHANNEL_WHATSAPP => 'WhatsApp',
        self::CHANNEL_EMAIL => 'Correo electrónico',
    ];

    /** Canales que el operador puede elegir al radicar desde la intranet. */
    public const STAFF_CHANNELS = [
        self::CHANNEL_INTRANET,
        self::CHANNEL_PHONE,
        self::CHANNEL_WHATSAPP,
        self::CHANNEL_EMAIL,
    ];

    // Quién asume el costo de la reparación.
    public const COST_BEARER_OWNER = 'owner';
    public const COST_BEARER_TENANT = 'tenant';

    public const COST_BEARERS = [
        self::COST_BEARER_OWNER => 'Propietario',
        self::COST_BEARER_TENANT => 'Arrendatario',
    ];

    protected $attributes = [
        'cost_bearer' => self::COST_BEARER_OWNER,
        'managed_internally' => false,
    ];

    /** Motivos predefinidos para actuar en nombre del arrendatario o del propietario. */
    public const ON_BEHALF_REASONS = [
        'Inmueble desocupado',
        'El arrendatario ya entregó el inmueble',
        'Acuerdo telefónico',
        'Acuerdo presencial en la oficina',
        'La parte no tiene datos de contacto',
    ];

    public function getReporterTypeLabelAttribute(): string
    {
        return self::REPORTER_TYPES[$this->reporter_type] ?? 'No registrado';
    }

    public function getChannelLabelAttribute(): string
    {
        return self::CHANNELS[$this->channel] ?? 'No registrado';
    }

    public function getCostBearerLabelAttribute(): string
    {
        return self::COST_BEARERS[$this->cost_bearer] ?? self::COST_BEARERS[self::COST_BEARER_OWNER];
    }

    public function getTenantPaysAttribute(): bool
    {
        return $this->cost_bearer === self::COST_BEARER_TENANT;
    }

    /** Quien aprueba la cotización: el responsable del costo. */
    public function getPayerNameAttribute(): ?string
    {
        return $this->tenant_pays ? $this->contact_name : $this->owner?->name;
    }

    public function getPayerEmailAttribute(): ?string
    {
        return $this->tenant_pays ? $this->contact_email : $this->owner?->email;
    }

    public function getPayerPhoneAttribute(): ?string
    {
        return $this->tenant_pays ? $this->contact_phone : $this->owner?->phone;
    }

    /**
     * El responsable del costo se puede cambiar mientras el ticket siga abierto
     * y ninguna cotización haya sido aprobada.
     */
    /**
     * Si el ticket debe coordinarse desde la inmobiliaria al crearse: lo reportó
     * alguien distinto del arrendatario (propietario, inmobiliaria o tercero), o
     * no hay a quién contactar (sin correo ni teléfono). El operador puede
     * cambiarlo después.
     */
    public function shouldBeManagedInternally(): bool
    {
        if ($this->reporter_type !== null && $this->reporter_type !== self::REPORTER_TENANT) {
            return true;
        }

        return ! $this->contact_email && ! $this->contact_phone;
    }

    /**
     * Si el último paso de este tipo (p. ej. "approve_quote", "choose_visit") lo
     * hizo la inmobiliaria en nombre de la parte. Para avisarlo en las páginas públicas.
     */
    public function wasManagedByAgency(string $eventType): bool
    {
        return $this->logs()
            ->where('event_type', $eventType)
            ->latest('id')
            ->value('on_behalf_of') !== null;
    }

    public function getCostBearerEditableAttribute(): bool
    {
        return $this->is_open && ! $this->quotes()->where('status', 'approved')->exists();
    }

    public function condominio(): BelongsTo
    {
        return $this->belongsTo(Condominio::class);
    }

    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * Correo de contacto: el del arrendatario verificado o, si aún no se vincula,
     * el que digitó quien radicó.
     */
    public function getContactEmailAttribute(): ?string
    {
        return $this->tenant?->email ?: $this->reporter_email;
    }

    public function getContactPhoneAttribute(): ?string
    {
        return $this->tenant?->phone ?: $this->reporter_phone;
    }

    public function getContactNameAttribute(): ?string
    {
        return $this->tenant?->name ?: $this->reporter_name;
    }

    public function getContactDocumentAttribute(): ?string
    {
        return $this->tenant?->document_number ?: $this->reporter_document;
    }

    public function getIsOpenAttribute(): bool
    {
        return ! in_array($this->status, \App\Services\Pqrs\PqrsWorkflow::FINAL_STATUSES, true);
    }

    /**
     * URL pública del ticket para el arrendatario (sin login, con token secreto).
     */
    public function getPublicUrlAttribute(): string
    {
        return route('pqrs.public.show', $this->public_token);
    }

    /**
     * Relación con las evidencias / archivos adjuntos del ticket.
     */
    public function attachments() : HasMany
    {
        return $this->hasMany(TicketAttachment::class, 'pqrs_ticket_id');
    }

    /** Fotos del daño (las que ve el técnico antes de la visita). */
    public function damagePhotos(): HasMany
    {
        return $this->attachments()->where('stage', TicketAttachment::STAGE_REPORT)->orderBy('id');
    }

    /** Si todavía se pueden agregar fotos del daño. */
    public function getAcceptsDamagePhotosAttribute(): bool
    {
        return ! in_array($this->status, ['finished', 'closed', 'cancelled'], true);
    }

    /**
     * Relación con el reporte final de cierre.
     */
    public function report() : HasOne
    {
        return $this->hasOne(PqrsReport::class, 'pqrs_ticket_id');
    }

    public function owner() : BelongsTo
    {
        return $this->belongsTo(Owner::class, 'owner_id');
    }

    public function rating() : HasOne
    {
        return $this->hasOne(TicketRating::class, 'ticket_id');
    }

    public function closure() : HasOne
    {
        return $this->hasOne(TicketClosure::class, 'ticket_id');
    }

    public function tenant() {
        return $this->belongsTo(Tenant::class);
    }

    /** Incidencia de inventario de la que nació el ticket (canal "inventario"). */
    public function inventoryIncident()
    {
        return $this->hasOne(InventoryIncident::class, 'pqrs_ticket_id');
    }

    public function apartment() {
        return $this->belongsTo(Apartment::class);
    }

    /**
     * Accesor para obtener el contratista actual de forma fácil
     * Uso: $ticket->current_contractor
     */
    public function getCurrentContractorAttribute()
    {
        return $this->currentAssignment?->contractor;
    }

    // En PqrsTicket — accessors para fechas de agenda
    public function getConfirmedDiagnosticScheduleAttribute()
    {
        return $this->schedules
            ->where('type', 'diagnostic')
            ->whereNotNull('confirmed_at')
            ->sortByDesc('confirmed_at')
            ->first();
    }

    public function getConfirmedWorkScheduleAttribute()
    {
        return $this->schedules
            ->where('type', 'work')
            ->whereNotNull('confirmed_at')
            ->sortByDesc('confirmed_at')
            ->first();
    }

    /**
     * Genera el enlace de WhatsApp con mensajes dinámicos según el estado del ticket y el flujo de PQRS.
     * Cubre fases de validación, diagnóstico, cotización, ejecución de trabajo y cierre.
    */
    public function getWhatsAppLink(string $actionType): string
    {
        $agencyPhone = config('pqrs.agency_phone', '573137915029');
        $agencyName  = config('pqrs.agency_name', 'Cartagena Norte Inmobiliaria');

        // 1. DESTINATARIO según la acción
        $agencyActions = [
            'default', 'scheduled', 'work_scheduled_chosen', 'diagnosed',
            'quoted_notify_agency', 'approved', 'rejected', 'work_reported', 'finished',
        ];
        // La cotización va a quien asume el costo (propietario o arrendatario).
        $payerActions = ['quote_to_payer', 'quote_to_payer_reminder'];
        $contractorActions = [
            'assigned_pending_accept', 'scheduledContractor', 'work_scheduled_tenant_choice',
            'work_scheduled_confirmed', 'approvedContractor', 'quoted_pending_reminder', 'contractor_contact',
        ];

        $phoneClean = match (true) {
            in_array($actionType, $agencyActions, true) => $this->formatPhone($agencyPhone),
            in_array($actionType, $payerActions, true) => $this->formatPhone($this->payer_phone ?? ''),
            in_array($actionType, $contractorActions, true) => $this->formatPhone($this->current_contractor?->phone ?? ''),
            default => $this->formatPhone($this->contact_phone ?? ''),
        };

        // 2. ENLACES (por token secreto; nunca por id)
        $urlAgenda = route('pqrs.public.schedule', $this->public_token);
        $urlPublica = route('pqrs.public.show', $this->public_token);
        $urlContratista = route('contractors.admin');
        $pendingQuote = $this->quotes()->where('status', 'pending')->latest()->first();
        $urlCotizacion = $pendingQuote ? route('pqrs.public.quote', $pendingQuote->access_token) : $urlPublica;

        // Fecha REAL de la visita (scheduled_at), no el momento en que se confirmó.
        $fechaDiag = $this->confirmed_diagnostic_schedule?->scheduled_at?->format('d/m/Y h:i A')
            ?? 'la fecha seleccionada en plataforma';
        $fechaTrabajo = $this->confirmed_work_schedule?->scheduled_at?->format('d/m/Y h:i A')
            ?? 'la fecha seleccionada en plataforma';

        $motivo = $this->issue_type ?? $this->category ?? 'Requerimiento técnico';
        $arrendatario = $this->contact_name ?? 'arrendatario';
        $contratista = $this->current_contractor?->name ?? 'contratista';
        $pagador = $this->payer_name ?? mb_strtolower($this->cost_bearer_label);
        $inmueble = $this->contract_number
            ? "del contrato *{$this->contract_number}*"
            : 'reportado';

        // 3. MENSAJES
        $message = match ($actionType) {
            'default' => "Hola *{$agencyName}*, acabo de registrar el radicado *{$this->ticket_number}* para el inmueble {$inmueble}. Seguimiento: \n{$urlPublica}",
            'validated' => "Hola *{$arrendatario}*, tu reporte *{$this->ticket_number}* por *{$motivo}* fue recibido y validado por *{$agencyName}*. Sigue tu solicitud aquí: \n{$urlPublica}",
            // El arrendatario sube las fotos en su página de seguimiento (destino: su teléfono).
            'request_photos' => "Hola *{$arrendatario}*, para que el técnico llegue preparado a revisar *{$motivo}* (radicado *{$this->ticket_number}*), envíanos fotos del daño. Puedes subirlas aquí: \n{$urlPublica}#fotos",
            'assigned_pending_accept' => "Hola *{$contratista}*, tienes un nuevo caso disponible (#{$this->ticket_number}). Por favor acéptalo aquí: \n{$urlContratista}",
            'visitScheduled' => "Hola *{$arrendatario}*, por favor selecciona el horario para la *visita de diagnóstico* del reporte *{$this->ticket_number}*: \n{$urlAgenda}",
            'scheduled' => "Hola *{$agencyName}*, el arrendatario del radicado *{$this->ticket_number}* ya eligió fecha de diagnóstico: *{$fechaDiag}*.",
            'scheduledContractor' => "Hola *{$contratista}*, el arrendatario eligió fecha de *diagnóstico* para el ticket *{$this->ticket_number}*.\n*Motivo:* {$motivo}\n*Fecha:* {$fechaDiag}\nDetalle: \n{$urlContratista}",
            'scheduledSuccessContractor' => "Hola *{$arrendatario}*, confirmamos la visita de diagnóstico para el *{$fechaDiag}*.",
            'diagnosed' => "Hola *{$agencyName}*, realicé el diagnóstico del radicado *{$this->ticket_number}* y procedo a cotizar.",
            'quoted_pending_reminder' => "Hola *{$contratista}*, tienes pendiente la cotización del radicado *{$this->ticket_number}*: \n{$urlContratista}",
            'contractor_contact' => "Hola *{$contratista}*, te escribimos de *{$agencyName}* por el radicado *{$this->ticket_number}* ({$motivo}).",
            'quoted_notify_agency' => "Hola *{$agencyName}*, he cargado la cotización para el radicado *{$this->ticket_number}*.",
            'quote_to_payer' => "Hola *{$pagador}*, revise la cotización del radicado *{$this->ticket_number}* ({$motivo}) aquí: \n{$urlCotizacion}",
            'quote_to_payer_reminder' => "Hola *{$pagador}*, recordatorio de cotización pendiente del ticket *{$this->ticket_number}*: \n{$urlCotizacion}",
            'approved' => "Hola *{$agencyName}*, he aprobado la cotización del radicado *{$this->ticket_number}*.",
            'rejected' => "Hola *{$agencyName}*, he rechazado el presupuesto del radicado *{$this->ticket_number}*.",
            'approvedContractor' => "Hola *{$contratista}*, el presupuesto de *{$this->ticket_number}* fue *aprobado*. Pronto se agendará la fecha del trabajo.",
            'workScheduled' => "¡Buenas noticias *{$arrendatario}*! El presupuesto fue aprobado. Elige la fecha para el trabajo: \n{$urlAgenda}",
            'work_scheduled_chosen' => "Hola *{$agencyName}*, el arrendatario eligió fecha de *trabajo*: *{$fechaTrabajo}*.",
            'work_scheduled_tenant_choice', 'work_scheduled_confirmed' => "Hola *{$contratista}*, el arrendatario eligió fecha de *trabajo* (#{$this->ticket_number}).\n*Fecha:* {$fechaTrabajo}\nDetalle: \n{$urlContratista}",
            'work_reported', 'finished' => "Hola *{$agencyName}*, he finalizado el trabajo del radicado *{$this->ticket_number}*.",
            'completed' => "Hola *{$arrendatario}*, el técnico terminó el trabajo del radicado *{$this->ticket_number}*. ¿Quedaste conforme? Responde este mensaje.",
            'closed' => "Hola *{$arrendatario}*, el radicado *{$this->ticket_number}* ha sido cerrado: \n{$urlPublica}",
            default => "Hola, información sobre el radicado *{$this->ticket_number}* — *{$agencyName}*: \n{$urlPublica}",
        };

        return "https://wa.me/{$phoneClean}?text=" . urlencode($message);
    }
    
    /**
     * Formatea un número de teléfono colombiano para wa.me.
     * Elimina caracteres no numéricos y agrega indicativo +57 si falta.
     */
    private function formatPhone(string $phone): string
    {
        $clean = preg_replace('/[^0-9]/', '', $phone);
        return str_starts_with($clean, '57') ? $clean : '57' . $clean;
    }

    //Obtener el estado legible del ticket
    public function getStatusLabelAttribute()
    {
        return match($this->status) {
            'created' => 'Creado',
            'cancelled' => 'Cancelado',
            'validated' => 'Validado',
            'assigned_pending_accept' => 'Pendiente de aceptación',
            'assigned' => 'Asignado',
            'visit_scheduled' => 'Visita por confirmar',
            'visit_scheduled_confirmed' => 'Visita de diagnóstico confirmada',
            'diagnosed' => 'Diagnosticado',
            'quoted_pending' => 'Cotización pendiente',
            'quoted' => 'Cotizado',
            'approved' => 'Cotización aprobada',
            'rejected' => 'Cotización rechazada',
            'work_scheduled' => 'Trabajo programado',
            'work_scheduled_confirmed' => 'Visita de trabajo confirmada',
            'in_progress' => 'En ejecución',
            'work_reported' => 'Trabajo reportado como finalizado',
            'finished' => 'Finalizado',
            'closed' => 'Cerrado',
            default => 'Desconocido',
        };
    }

    public function logs()
    {
        return $this->hasMany(PqrstLog::class, 'ticket_id');
    }

    //Obtener la prioridad legible del ticket
    public function getPriorityLabelAttribute()
    {
        return match($this->priority) {
            'low' => 'Baja',
            'medium' => 'Media',
            'high' => 'Alta',
            'critical' => 'Crítica',
            default => 'Desconocida',
        };
    }

    // Relación con todas las asignaciones (historial)
    public function assignments()
    {
        return $this->hasMany(TicketAssignment::class, 'ticket_id');
    }

    // Relación con la asignación más reciente (el contratista actual)
    public function currentAssignment()
    {
        return $this->hasOne(TicketAssignment::class, 'ticket_id')->latestOfMany();
    }

    //Acceso a la cotizacion o cotizaciones relacionadas al ticket
    public function quotes()
    {
        return $this->hasMany(TicketQuote::class, 'ticket_id');
    }

    // Accesor para obtener la cotización aprobada (si existe)
    public function getApprovedQuoteAttribute()
    {
        return $this->quotes()->where('status', 'approved')->first();
    }

    // Accesor para obtener la cotización rechazada (si existe)
    public function getRejectedQuoteAttribute()
    {
        return $this->quotes()->where('status', 'rejected')->first();
    }

    //Accesor para obtener la cotización pendiente (si existe)
    public function getPendingQuoteAttribute()
    {
        return $this->quotes()
            ->where('status', 'pending')
            ->latest()
            ->first();
    }

    //Accessor para saber si el ticket puede generar cotización (solo si fue aceptado por el contratista y no tiene cotización aprobada o pendiente)
    public function getCanQuoteAttribute(): bool
    {
        return app(\App\Services\Pqrs\PqrsWorkflow::class)->can($this, 'submit_quote');
    }

    // Accesor para obtener si aún no esta asignado el ticket
    public function getIsAssignedAttribute()
    {
        return !is_null($this->currentAssignment);
    }

    //Relacion con la agenda de visitas
    public function schedules()
    {
        return $this->hasMany(TicketSchedule::class, 'ticket_id');
    }

    //Accesor para saber si el ticket fue aceptado por el contratista
    public function getIsAcceptedByContractorAttribute()
    {
        /* return $this->assignments()->where('status', 'in_progress')->exists(); */
        return $this->assignments->contains(fn($a) => $a->isAccepted());
    }

    //Helper para obtener la asignación actual del ticket
    public function currentSchedule()
    {
        return $this->hasOne(TicketSchedule::class)->latestOfMany();
    }

    //Accesor para saber si la visita programada ya fue confirmada por el inquilino y el contratista
    public function getIsScheduleConfirmedAttribute()
    {
        $schedule = $this->currentSchedule;

        return $schedule
            && $schedule->confirmed_at_tenant
            && $schedule->confirmed_at_contractor;
    }

    public function getCanAssignAttribute()
    {
        return !$this->currentAssignment()->exists();
    }

    public function getCanScheduleAttribute()
    {
        return $this->approved_quote && $this->status !== 'scheduled';
    }

    public function getCanFinishAttribute()
    {
        return $this->status === 'in_progress';
    }

    public function getStatusColorAttribute()
    {
        return match($this->status) {
            // Fase Inicial
            'created'                   => 'badge-info',          // Azul claro
            'cancelled'                 => 'badge-dark',          // Gris muy oscuro/Negro
            'validated'                 => 'badge-primary',       // Azul estándar
            
            // Fase Asignación
            'assigned_pending_accept'   => 'bg-warning',          // Amarillo/Naranja (Alerta)
            'assigned'                  => 'bg-orange text-white',// Naranja fuerte
            
            // Fase Diagnóstico
            'visit_scheduled'           => 'bg-indigo',           // Índigo (Programación)
            'visit_scheduled_confirmed' => 'bg-purple',           // Púrpura (Confirmación)
            'diagnosed'                 => 'bg-teal',             // Turquesa (Resultado técnico)
            
            // Fase Cotización
            'quoted_pending'            => 'bg-olive',            // Verde oliva (Esperando presupuesto)
            'quoted'                    => 'badge-warning',       // Amarillo (Revisión de dueño)
            'approved'                  => 'badge-success',       // Verde (Aceptado)
            'rejected'                  => 'badge-danger',        // Rojo (Rechazado)
            
            // Fase Ejecución
            'work_scheduled'            => 'bg-lightblue',        // Azul cielo
            'work_scheduled_confirmed'  => 'bg-navy',             // Azul naval
            'in_progress'               => 'bg-maroon text-white',// Bordó/Marron (Acción)
            'work_reported'             => 'bg-lime',             // Verde lima (Pre-finalizado)
            
            // Fase Cierre
            'finished'                  => 'badge-success',       // Verde estándar
            'closed'                    => 'bg-gray',             // Gris (Archivado)
            
            default                     => 'badge-secondary',     // Gris estándar para desconocidos
        };
    }
}