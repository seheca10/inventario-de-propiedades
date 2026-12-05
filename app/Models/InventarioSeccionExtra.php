<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Sección de inventario sin tabla propia (balcón, patio, estudio o una sección
 * principal repetida). Guarda sus estados como JSON: ['campo' => 'Bueno', ...].
 */
class InventarioSeccionExtra extends Model
{
    protected $table = 'inventario_secciones_extra';

    protected $fillable = ['inventario_id', 'tipo', 'titulo', 'valores', 'orden'];

    protected $casts = [
        'valores' => 'array',
    ];

    public function inventario()
    {
        return $this->belongsTo(Inventario::class);
    }
}
