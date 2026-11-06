<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Apartment extends Model
{
    use HasFactory, Concerns\RegistraActividad;

    protected $fillable = [
        'owner_id',
        'condominio_id',
        'bloque',
        'numero_apartamento',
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
}