<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\Pivot;

class ApartmentTenant extends Pivot
{
    protected $table = 'apartment_tenant';

    protected $fillable = [
        'apartment_id',
        'tenant_id',
        'start_date',
        'end_date',
    ];

    public function apartment()
    {
        return $this->belongsTo(Apartment::class);
    }

    public function tenant()
    {
        return $this->belongsTo(Tenant::class);
    }
}
