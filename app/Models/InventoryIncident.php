<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Incidencia encontrada al diligenciar un inventario (spec sprint 7).
 *
 *   pending ──► dismissed (con motivo)
 *          └──► converted (pqrs_ticket_id; inmutable desde el inventario)
 *
 * Se sugiere sola cuando un ítem queda en "Malo" (origin = suggested) o la
 * reporta el inspector en cualquier ítem (origin = manual). El seguimiento
 * (en curso, finalizado, cerrado) se deriva del ticket, no se duplica aquí.
 */
class InventoryIncident extends Model
{
    use Concerns\RegistraActividad;

    public const ORIGIN_SUGGESTED = 'suggested';
    public const ORIGIN_MANUAL = 'manual';

    public const STATUS_PENDING = 'pending';
    public const STATUS_DISMISSED = 'dismissed';
    public const STATUS_CONVERTED = 'converted';

    public const STATUSES = [
        self::STATUS_PENDING => 'Pendiente',
        self::STATUS_DISMISSED => 'Descartada',
        self::STATUS_CONVERTED => 'Convertida en PQRS',
    ];

    /** Estado del ítem que hace que el sistema sugiera una incidencia. */
    public const SUGGESTING_CONDITION = 'Malo';

    protected $fillable = [
        'inventario_id',
        'uuid',
        'section_key',
        'section_title',
        'item_key',
        'item_label',
        'item_condition',
        'origin',
        'status',
        'description',
        'category',
        'issue_type',
        'priority',
        'cost_bearer',
        'photos',
        'dismissal_reason',
        'pqrs_ticket_id',
        'created_by',
        'decided_by',
        'decided_at',
    ];

    protected $casts = [
        'photos' => 'array',
        'decided_at' => 'datetime',
    ];

    protected $attributes = [
        'status' => self::STATUS_PENDING,
        'cost_bearer' => PqrsTicket::COST_BEARER_OWNER,
    ];

    public function inventario()
    {
        return $this->belongsTo(Inventario::class);
    }

    public function ticket()
    {
        return $this->belongsTo(PqrsTicket::class, 'pqrs_ticket_id');
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function decider()
    {
        return $this->belongsTo(User::class, 'decided_by');
    }

    public function getIsConvertedAttribute(): bool
    {
        return $this->status === self::STATUS_CONVERTED;
    }

    public function getStatusLabelAttribute(): string
    {
        return self::STATUSES[$this->status] ?? $this->status;
    }

    /** "Cocina › Puerta" (o solo la sección si el daño es general). */
    public function getLocationLabelAttribute(): string
    {
        return $this->item_label ? "{$this->section_title} › {$this->item_label}" : $this->section_title;
    }
}
