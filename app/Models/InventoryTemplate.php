<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class InventoryTemplate extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'inventory_templates';

    protected $fillable = [
        'nombre',
        'condominio_id',
        'tipo_de_propiedad',
        'numero_habitaciones',
        'numero_banos',
    ];

    /**
     * Relación con los elementos/ítems de esta plantilla.
     */
    public function items()
    {
        return $this->hasMany(InventoryTemplateItem::class, 'plantilla_id');
    }

    /**
     * Opcional: Relación con el condominio si es una plantilla específica.
     */
    public function condominio()
    {
        return $this->belongsTo(Condominio::class, 'condominio_id');
    }
}
