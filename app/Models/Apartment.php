<?php

namespace App\Models;

use App\Support\UnitAddress;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Apartment extends Model
{
    use HasFactory, Concerns\RegistraActividad;

    protected $fillable = [
        'owner_id',
        'condominio_id',
        'grouping_type',
        'bloque',
        'unit_type',
        'numero_apartamento',
    ];

    protected $attributes = [
        'unit_type' => UnitAddress::UNIT_APARTMENT,
    ];

    public function owner()
    {
        return $this->belongsTo(Owner::class);
    }

    public function condominio()
    {
        return $this->belongsTo(Condominio::class);
    }

    // Crear relacion a la tabla pivote apartment_tenant
    public function tenants()
    {
        return $this->belongsToMany(Tenant::class, 'apartment_tenant', 'apartment_id', 'tenant_id');
    }

    public function inventarios()
    {
        return $this->hasMany(Inventario::class);
    }

    public function tickets()
    {
        return $this->hasMany(PqrsTicket::class);
    }

    /** "Torre 3 · Apto 401" (sin el condominio). */
    public function getUnitLabelAttribute(): string
    {
        return UnitAddress::label($this->grouping_type, $this->bloque, $this->unit_type, $this->numero_apartamento);
    }

    /** "Serena del Mar - Burano · Torre 3 · Apto 401". Carga `condominio` si hace falta. */
    public function getAddressLabelAttribute(): string
    {
        return collect([$this->condominio?->nombre, $this->unit_label])->filter()->implode(' · ');
    }
}
