<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;

class TicketAttachment extends Model
{
    use HasFactory;

    /** Fotos del daño (arrendatario u operador), antes de la visita. */
    public const STAGE_REPORT = 'report';
    /** Evidencias del contratista al registrar el diagnóstico. */
    public const STAGE_DIAGNOSTIC = 'diagnostic';
    /** Evidencias del contratista al terminar el trabajo. */
    public const STAGE_WORK = 'work';
    /** Soporte de una decisión tomada en nombre de otro (p. ej. pantallazo del WhatsApp en que el propietario aprueba). */
    public const STAGE_AUTHORIZATION = 'authorization';

    /** Máximo de fotos del daño por solicitud. */
    public const MAX_REPORT_PHOTOS = 10;

    protected $table = 'ticket_attachments';

    protected $fillable = [
        'pqrs_ticket_id',
        'original_name',
        'file_path',
        'file_type',
        'stage',
        'uploaded_by',
    ];

    /** Validación de un envío de fotos del daño (seguimiento público y operador). */
    public static function reglasFotosDelDano(): array
    {
        return [
            'fotos' => 'required|array|min:1|max:' . self::MAX_REPORT_PHOTOS,
            'fotos.*' => 'image|mimes:jpg,jpeg,png,webp|max:8192',
        ];
    }

    public static function mensajesFotosDelDano(): array
    {
        return [
            'fotos.required' => 'Elige al menos una foto.',
            'fotos.max' => 'Puedes subir hasta ' . self::MAX_REPORT_PHOTOS . ' fotos.',
            'fotos.*.image' => 'Solo se aceptan fotos (JPG, PNG o WEBP).',
            'fotos.*.mimes' => 'Solo se aceptan fotos (JPG, PNG o WEBP).',
            'fotos.*.max' => 'Cada foto puede pesar máximo 8 MB.',
        ];
    }

    public function ticket(): BelongsTo
    {
        return $this->belongsTo(PqrsTicket::class, 'pqrs_ticket_id');
    }

    /** URL pública. Uso en Blade: <img src="{{ $adjunto->url }}"> */
    public function getUrlAttribute(): string
    {
        return Storage::disk('public')->url($this->file_path);
    }

    public function getEsImagenAttribute(): bool
    {
        return str_starts_with((string) $this->file_type, 'image/');
    }

    public function getEtapaAttribute(): string
    {
        return match ($this->stage) {
            self::STAGE_REPORT => 'Fotos del daño',
            self::STAGE_DIAGNOSTIC => 'Evidencias del diagnóstico',
            self::STAGE_WORK => 'Trabajo terminado',
            self::STAGE_AUTHORIZATION => 'Soporte de autorización',
            default => 'Evidencia del técnico',
        };
    }
}
