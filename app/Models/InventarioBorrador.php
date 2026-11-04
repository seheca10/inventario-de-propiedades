<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Progreso de un inventario mientras se diligencia (nuevo o en edición).
 * `estado` es el estado completo del formulario (ver InventarioFormulario).
 */
class InventarioBorrador extends Model
{
    protected $table = 'inventario_borradores';

    protected $fillable = ['user_id', 'inventario_id', 'plantilla_id', 'paso', 'estado'];

    protected $casts = [
        'estado' => 'array',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function inventario()
    {
        return $this->belongsTo(Inventario::class);
    }

    public function plantilla()
    {
        return $this->belongsTo(InventoryTemplate::class, 'plantilla_id');
    }

    /**
     * Texto corto para listar el borrador: arrendatario e inmueble si ya se digitaron.
     */
    public function getResumenAttribute(): string
    {
        $datos = $this->estado['inventario'] ?? [];
        $partes = array_filter([
            $datos['arrendatario'] ?? null,
            trim(($datos['torre'] ?? '') . ' ' . ($datos['numero_apartamento'] ?? '')) ?: null,
        ]);

        return $partes ? implode(' · ', $partes) : 'Sin datos del arrendatario aún';
    }
}
