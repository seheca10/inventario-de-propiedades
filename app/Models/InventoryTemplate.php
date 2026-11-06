<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class InventoryTemplate extends Model
{
    use HasFactory, SoftDeletes, Concerns\RegistraActividad;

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
     * Inventarios creados con esta plantilla (incluye los eliminados: siguen
     * apuntando a ella por FK).
     */
    public function inventarios()
    {
        return $this->hasMany(Inventario::class, 'plantilla_id')->withTrashed();
    }

    /**
     * Inventarios que se están diligenciando con esta plantilla (borradores sin terminar).
     */
    public function borradoresEnCurso()
    {
        return $this->hasMany(InventarioBorrador::class, 'plantilla_id')->whereNull('inventario_id');
    }

    /**
     * Opcional: Relación con el condominio si es una plantilla específica.
     */
    public function condominio()
    {
        return $this->belongsTo(Condominio::class, 'condominio_id');
    }
}
