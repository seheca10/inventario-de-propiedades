<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class AgenteInmobiliario extends Model
{
    use HasFactory, SoftDeletes;

    protected $dates = ['deleted_at'];

    // Laravel usará 'agente_inmobiliarios' por convención después del rename de tabla
    // protected $table = 'agente_inmobiliairios'; ← removido para usar convención

    protected $fillable = [
        'id',
        'user_id',
        'nombre',
        'identificacion',
        'telefono'
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
