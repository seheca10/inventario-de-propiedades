<?php

namespace App\Models;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Inventario extends Model
{
    use HasFactory, SoftDeletes, Concerns\RegistraActividad;

    protected $table = 'inventarios';

    /** Entrega: el arrendatario recibe el inmueble. Recepción: lo devuelve. */
    public const TYPE_MOVE_IN = 'move_in';
    public const TYPE_MOVE_OUT = 'move_out';

    public const TYPES = [
        self::TYPE_MOVE_IN => 'Entrega',
        self::TYPE_MOVE_OUT => 'Recepción',
    ];

    /** Cómo quedó vinculado al inmueble (apartment_link_method). */
    public const LINK_AUTO_ON_SAVE = 'auto_on_save';
    public const LINK_CONFIRMED_ON_APARTMENT = 'confirmed_on_apartment';
    public const LINK_MANUAL = 'manual';

    protected $attributes = [
        'inventory_type' => self::TYPE_MOVE_IN,
        'unit_type' => 'apartment',
    ];

    protected $fillable = [
        'user_id',
        'tipo_de_propiedad',
        'fecha',
        'condominio',
        'numero_contrato',
        'arrendatario',
        'nombre_asesor',
        'direccion',
        'garaje',
        'deposito',
        'inmueble',
        'alcobas',
        'banos',
        'patio',
        'jardin',
        'metros',
        'estado',
        'tipo_de_contrato',
        'fmi',
        'numero_identificacion_arrendatario',
        'corre_electronico_arrendatario',
        'torre',
        'numero_apartamento',
        'aires_acondicinados',
        'controles_aires_acondicinados',
        'ventiladores',
        'calentador_de_agua',
        'numero_de_llaves',
        'numero_de_llaves_depositos',
        'numero_de_llaves_habitaciones',
        'lectura_medidor_luz',
        'evidencia_lectura_medidor_luz',
        'lectura_medidor_agua',
        'evidencia_lectura_medidor_agua',
        'lectura_medidor_gas',
        'evidencia_lectura_medidor_gas',
        'numero_inmueble',
        'plantilla_id',
        'alcoba_de_servicio',
        'bano_de_servicio',
        'sala_de_tv',
        'calentador_de_gas',
        'inventory_type',
        'grouping_type',
        'unit_type',
    ];

    public function agenteInmobiliario()
    {
        return $this->belongsTo(AgenteInmobiliario::class);
    }

    /** Quien diligenció el inventario (el inspector). */
    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function firma()
    {
        return $this->hasOne(FirmaInventario::class);
    }

    public function propiedad()
    {
        return $this->hasOne(Propiedad::class, 'inventario_id', 'id');
    }

    public function observaciones()
    {
        return $this->hasMany(ObservacionAdicional::class);
    }

    /**
     * Secciones sin tabla propia (balcón, patio, estudio...), en el orden de la plantilla.
     */
    public function seccionesExtra()
    {
        return $this->hasMany(InventarioSeccionExtra::class)->orderBy('orden');
    }

    /**
     * Residentes del inmueble (último paso del formulario). Los inventarios
     * anteriores a esta sección no tienen filas.
     */
    public function residentes()
    {
        return $this->hasMany(InventarioResidente::class)->orderBy('orden');
    }

    public function vehiculos()
    {
        return $this->hasMany(InventarioVehiculo::class)->orderBy('orden');
    }

    /** Inmueble del módulo PQRS al que corresponde (nulo si no se ha vinculado). */
    public function apartment()
    {
        return $this->belongsTo(Apartment::class);
    }

    public function tenant()
    {
        return $this->belongsTo(Tenant::class);
    }

    /** Incidencias encontradas al diligenciarlo (sprint 7). */
    public function incidents()
    {
        return $this->hasMany(InventoryIncident::class)->orderBy('id');
    }

    /** "Torre 3 · Apto 401". */
    public function getUnitLabelAttribute(): string
    {
        return \App\Support\UnitAddress::label($this->grouping_type, $this->torre, $this->unit_type, $this->numero_apartamento);
    }

    public function getInventoryTypeLabelAttribute(): string
    {
        return self::TYPES[$this->inventory_type] ?? self::TYPES[self::TYPE_MOVE_IN];
    }

    /**
     * Quién paga por defecto un daño encontrado: en la entrega, el propietario
     * (el inmueble debe entregarse en buen estado); en la recepción, el
     * arrendatario (lo devuelve con el daño).
     */
    public function getDefaultCostBearerAttribute(): string
    {
        return $this->inventory_type === self::TYPE_MOVE_OUT
            ? PqrsTicket::COST_BEARER_TENANT
            : PqrsTicket::COST_BEARER_OWNER;
    }

    public function plantilla()
    {
        return $this->belongsTo(InventoryTemplate::class, 'plantilla_id');
    }

    /**
     * Nombre del condominio. La columna `condominio` guarda el id (como texto);
     * si no corresponde a un registro, se muestra el valor tal cual (datos v1).
     */
    public function getNombreCondominioAttribute(): string
    {
        $valor = (string) $this->getAttribute('condominio');

        if (ctype_digit($valor)) {
            return Condominio::withTrashed()->find((int) $valor)?->nombre ?? $valor;
        }

        return $valor;
    }

    public function getEstado()
    {
        if (!$this->propiedad) {
            return 'pendiente_propiedad';
        }
        if (!$this->propiedad->habitaciones) {
            return 'pendiente_habitaciones';
        }
        if (!$this->firma) {
            return 'pendiente_firma';
        }
        return 'firmado';
    }

}