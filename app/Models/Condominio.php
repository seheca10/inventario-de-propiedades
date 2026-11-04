<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Condominio extends Model
{
    use HasFactory, SoftDeletes;

    protected $dates = ['deleted_at'];

    protected $table = 'condominios';

    protected $fillable = [
        'nombre'
    ];
    
    public function inventario()
    {
        return $this->belongsTo(Inventario::class);
    }

    public function apartments()
    {
        return $this->hasMany(Apartment::class, 'condominio_id');
    }
}
