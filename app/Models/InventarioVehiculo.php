<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Vehículo de los residentes del inmueble, registrado al final del inventario.
 */
class InventarioVehiculo extends Model
{
    protected $table = 'inventario_vehiculos';

    protected $fillable = ['inventario_id', 'tipo', 'placa', 'orden'];

    public const TIPOS = ['Carro', 'Moto', 'Otro'];

    public function inventario()
    {
        return $this->belongsTo(Inventario::class);
    }

    /**
     * Placa en formato canónico: mayúsculas, sin espacios ni guiones ("abc-123" → "ABC123").
     */
    public static function normalizarPlaca(?string $placa): string
    {
        return preg_replace('/[^A-Z0-9]/', '', mb_strtoupper((string) $placa));
    }
}
