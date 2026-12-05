<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Tenant extends Model
{
    use HasFactory, Concerns\RegistraActividad;

    protected $fillable = [
        'name',
        'document_type',
        'document_number',
        'email',
        'phone',
    ];

    public function tickets()
    {
        return $this->hasMany(PqrsTicket::class);
    }

    // Crear relacion a la tabla pivote apartment_tenant
    public function apartments()
    {
        return $this->belongsToMany(Apartment::class, 'apartment_tenant', 'tenant_id', 'apartment_id');
    }
}
