<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Persona que vive en el inmueble, registrada al final del inventario.
 */
class InventarioResidente extends Model
{
    protected $table = 'inventario_residentes';

    protected $fillable = ['inventario_id', 'nombre', 'tipo_documento', 'numero_documento', 'orden'];

    /** Tipos de documento de identidad en Colombia (código → nombre). */
    public const TIPOS_DOCUMENTO = [
        'CC' => 'Cédula de ciudadanía',
        'TI' => 'Tarjeta de identidad',
        'RC' => 'Registro civil',
        'CE' => 'Cédula de extranjería',
        'PPT' => 'Permiso por protección temporal',
        'PA' => 'Pasaporte',
    ];

    public function inventario()
    {
        return $this->belongsTo(Inventario::class);
    }
}
