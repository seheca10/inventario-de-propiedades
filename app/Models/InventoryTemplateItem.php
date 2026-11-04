<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class InventoryTemplateItem extends Model
{
    use HasFactory;

    protected $table = 'inventory_template_items';

    protected $fillable = [
        'plantilla_id',
        'area_tipo',            // 'propiedad', 'habitacion', 'bano'
        'area_nombre',          // 'Área General', 'Habitación 1', 'Baño Principal', etc.
        'campo',                // 'puerta', 'ventana', 'pisos', 'lavamanos', etc.
        'valor_predeterminado', // 'Bueno', 'Regular', 'Malo', 'N/A'
        'orden',                // Nuevo campo para el orden de los ítems
    ];

    /**
     * Relación inversa con la plantilla cabecera.
     */
    public function plantilla()
    {
        return $this->belongsTo(InventoryTemplate::class, 'plantilla_id');
    }
}
