<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\MassPrunable;
use Illuminate\Database\Eloquent\Model;

/**
 * Una entrada del registro del sistema. Se escribe con App\Support\Registro,
 * nunca directamente.
 */
class RegistroSistema extends Model
{
    use MassPrunable;

    public const TIPO_ERROR = 'error';
    public const TIPO_ACTIVIDAD = 'actividad';
    public const TIPO_ACCESO = 'acceso';

    public const UPDATED_AT = null;

    protected $table = 'system_logs';

    protected $guarded = ['id'];

    protected $casts = [
        'propiedades' => 'array',
        'created_at' => 'datetime',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Antigüedad máxima (config registros.dias). `php artisan model:prune` corre
     * a diario desde el scheduler.
     */
    public function prunable(): Builder
    {
        return static::where('created_at', '<', now()->subDays((int) config('registros.dias', 180)));
    }

    public function esError(): bool
    {
        return $this->tipo === self::TIPO_ERROR;
    }
}
