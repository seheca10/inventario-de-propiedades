<?php

namespace App\Http\Livewire;

use App\Http\Livewire\Traits\AuthorizesInventoryEdits;

use App\Models\Inventario;
use App\Models\Propiedad;
use App\Models\Habitacion;
use App\Models\BanoAdicional;
use App\Models\Condominio;
use App\Models\ObservacionAdicional;
use App\Models\ObservacionAdicionalHabitacion;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Livewire\Component;
use Livewire\WithFileUploads;

class EditarInventario extends Component
{
    use WithFileUploads, AuthorizesInventoryEdits;

    public $habitaciones = [];
    public $banosAdicionales = [];
    public $inventarioId;
    public $paso = 1;
    public $condominios = [];
    public $inventario = [];
    public $propiedad = null;
    public $secciones = [];
    public $valoresCampos = [];

    public $observacionesModal = false;
    public $observacionTipo = 'general';
    public $observacionHabitacionId = null;
    public $observacionHabitacionNombre = '';
    public $observacionTexto = '';
    public $observacionImagen = null;
    public $observacionesAgregadas = [];
    public $observacionesOriginales = [];

    public $observacionesExistentes = []; 

    public $modoEdicion = true;
    public $puedeEditar = false;

    protected $rules = [
        'inventario.fecha' => 'required|date',
        'inventario.tipo_de_propiedad' => 'required|string|max:100',
        'inventario.numero_contrato' => 'required|string|max:100',
        'inventario.tipo_de_contrato' => 'required|string',
        'inventario.fmi' => 'required|string|max:100',
        'inventario.arrendatario' => 'required|string|min:3|max:255',
        'inventario.numero_identificacion_arrendatario' => 'required|string|max:50',
        'inventario.corre_electronico_arrendatario' => 'required|email|max:255',
        'inventario.inmueble' => 'required|string|max:150',
        'inventario.condominio' => 'required|string|max:150',
        'inventario.direccion' => 'required|string|max:255',
        'inventario.numero_inmueble' => 'required|string|max:100',
        'inventario.torre' => 'required|string|max:50',
        'inventario.numero_apartamento' => 'required|string|max:50',
        'inventario.garaje' => 'required|in:Sí,No',
        'inventario.deposito' => 'required|in:Sí,No',
        'inventario.metros' => 'required|numeric|min:0',
        'inventario.alcobas' => 'required|integer|min:0',
        'inventario.banos' => 'required|integer|min:0',
        'inventario.patio' => 'required|in:Sí,No',
        'inventario.jardin' => 'required|in:Sí,No',
        'inventario.sala_de_tv' => 'nullable|in:Sí,No',
        'inventario.alcoba_de_servicio' => 'required|in:Sí,No',
        'inventario.bano_de_servicio' => 'required|in:Sí,No',
        'inventario.calentador_de_agua' => 'required|in:Sí,No',
        'inventario.calentador_de_gas' => 'required|in:Sí,No',
        'inventario.aires_acondicinados' => 'required|integer|min:0',
        'inventario.controles_aires_acondicinados' => 'required|integer|min:0',
        'inventario.ventiladores' => 'required|integer|min:0',
        'inventario.numero_de_llaves' => 'required|integer|min:0',
        'inventario.numero_de_llaves_depositos' => 'required|integer|min:0',
        'inventario.numero_de_llaves_habitaciones' => 'required|integer|min:0',
        'inventario.lectura_medidor_luz' => 'required|string|max:100',
        'inventario.lectura_medidor_agua' => 'required|string|max:100',
        'inventario.lectura_medidor_gas' => 'required|string|max:100',
        'inventario.evidencia_lectura_medidor_luz' => 'nullable',
        'inventario.evidencia_lectura_medidor_agua' => 'nullable',
        'inventario.evidencia_lectura_medidor_gas' => 'nullable',
    ];

    protected $validationAttributes = [
        'inventario.numero_contrato' => 'número de contrato',
        'inventario.tipo_de_contrato' => 'tipo de contrato',
        'inventario.fmi' => 'FMI',
        'inventario.arrendatario' => 'arrendatario',
        'inventario.numero_identificacion_arrendatario' => 'identificación del arrendatario',
        'inventario.corre_electronico_arrendatario' => 'correo electrónico',
        'inventario.inmueble' => 'inmueble',
        'inventario.condominio' => 'condominio',
        'inventario.direccion' => 'dirección',
        'inventario.numero_inmueble' => 'número de inmueble',
        'inventario.torre' => 'torre',
        'inventario.numero_apartamento' => 'apartamento/casa',
        'inventario.metros' => 'metros m²',
        'inventario.alcobas' => 'alcobas',
        'inventario.banos' => 'baños',
        'inventario.aires_acondicinados' => 'aires acondicionados',
        'inventario.controles_aires_acondicinados' => 'controles de aire acondicionado',
        'inventario.ventiladores' => 'ventiladores',
        'inventario.numero_de_llaves' => 'número de llaves generales',
        'inventario.numero_de_llaves_depositos' => 'número de llaves de depósitos',
        'inventario.numero_de_llaves_habitaciones' => 'número de llaves de habitaciones',
        'inventario.lectura_medidor_luz' => 'lectura de medidor de luz',
        'inventario.lectura_medidor_agua' => 'lectura de medidor de agua',
        'inventario.lectura_medidor_gas' => 'lectura de medidor de gas',
    ];

    protected $messages = [
        'required' => 'El campo :attribute es obligatorio.',
        'email' => 'El campo :attribute debe ser un correo válido.',
        'numeric' => 'El campo :attribute debe ser numérico.',
        'integer' => 'El campo :attribute debe ser un número entero.',
        'in' => 'El campo :attribute contiene un valor no válido.',
    ];

    public function mount($inventarioId)
    {
        $this->authorizeInventarioEdit($inventarioId);

        $this->inventarioId = $inventarioId;
        $this->paso = 1;
        $this->condominios = Condominio::orderBy('nombre')->get();
        $this->cargarInventario();
    }

    protected function cargarInventario(): void
    {
        $inventarioDb = Inventario::findOrFail($this->inventarioId);

        $datos = $inventarioDb->toArray();
        
        if (!empty($datos['fecha'])) {
            $datos['fecha'] = \Carbon\Carbon::parse($datos['fecha'])->format('Y-m-d');
        }
        
        $this->inventario = $datos;

        if (!empty($this->inventario['fecha'])) {
            $this->inventario['fecha'] = \Carbon\Carbon::parse($this->inventario['fecha'])->format('Y-m-d');
        }

        $this->propiedad = Propiedad::where('inventario_id', $this->inventarioId)->first();

        $this->habitaciones = [];
        $this->banosAdicionales = [];
        $this->secciones = [];
        $this->valoresCampos = [];

        if ($this->propiedad) {
            $this->habitaciones = Habitacion::where('propiedad_id', $this->propiedad->id)
                ->orderBy('id')
                ->get()
                ->toArray();

            $this->banosAdicionales = BanoAdicional::where('propiedad_id', $this->propiedad->id)
                ->orderBy('id')
                ->get()
                ->toArray();

            $this->cargarSeccionesPropiedad();
            $this->inicializarValoresCamposDesdePropiedad();
        }

        $this->cargarObservacionesExistentes();
        $this->paso = 2;
    }

    protected function cargarSeccionesPropiedad(): void
    {
        $this->secciones = [
            [
                'id' => 'entrada',
                'area_tipo' => 'propiedad',
                'titulo' => 'Entrada principal',
                'campos' => $this->crearCamposSeccion([
                    'puerta_principal',
                    'cerradura_puerta',
                    'otras_puertas',
                    'ventana',
                    'pisos',
                    'paredes',
                    'techos',
                    'tomas_electricas',
                    'interruptores',
                    'lamparas',
                    'escaleras',
                    'citofonos',
                    'rosetas',
                    'caja_de_fusibles',
                    'persianas',
                    'tipo_material_persianas',
                    'timbre',
                    'detecto_de_humo_hall',
                    'otros',
                ]),
            ],
            [
                'id' => 'hall',
                'area_tipo' => 'propiedad',
                'titulo' => 'Sala, comedor y hall',
                'campos' => $this->crearCamposSeccion([
                    'puerta_hall',
                    'ventana_hall',
                    'pisos_hall',
                    'paredes_hall',
                    'techos_hall',
                    'tomas_electricas_hall',
                    'interruptores_hall',
                    'lamparas_hall',
                    'bombillos_hall',
                    'muebles_hall',
                    'otros_hall',
                    'ventiladores_de_techo_hall',
                    'anjeos_hall',
                    'aires_acondicionados_hall',
                    'cortinas_hall',
                    'iluminacion_balcon',
                    'vidrio_balcon',
                    'baranda_balcon',
                    'piso_balcon',
                    'paredes_balcon',
                ]),
            ],
            [
                'id' => 'cocina',
                'area_tipo' => 'propiedad',
                'titulo' => 'Cocina',
                'campos' => $this->crearCamposSeccion([
                    'puerta_cocina',
                    'ventana_cocina',
                    'cortinas_cocina',
                    'paredes_cocina',
                    'pisos_cocina',
                    'techos_cocina',
                    'tomas_electricas_cocina',
                    'lamparas_cocina',
                    'bombillos_cocina',
                    'interruptores_cocina',
                    'instalacion_gas_cocina',
                    'lavaplatos_cocina',
                    'grifeteria_cocina',
                    'estufa_cocina',
                    'horno_cocina',
                    'meson_cocina',
                    'muebles_cocina',
                    'puertas_muebles_cocina',
                    'cerraduras_muebles_cocina',
                    'llaves_muebles_cocina',
                    'cajones_muebles_cocina',
                    'entrepanos_muebles_cocina',
                    'calentador_cocina',
                    'campana_extractora_cocina',
                    'otros_cocina',
                ]),
            ],
            [
                'id' => 'alcoba_principal',
                'area_tipo' => 'propiedad',
                'titulo' => 'Alcoba principal',
                'campos' => $this->crearCamposSeccion([
                    'puerta_alcoba_principal',
                    'cerradura_alcoba_principal',
                    'llaves_alcoba_principal',
                    'ventana_alcoba_principal',
                    'cortinas_alcoba_principal',
                    'pisos_alcoba_principal',
                    'paredes_alcoba_principal',
                    'techos_alcoba_principal',
                    'tomas_electricas_alcoba_principal',
                    'interruptores_alcoba_principal',
                    'lamparas_alcoba_principal',
                    'bombillos_alcoba_principal',
                    'closet_alcoba_principal',
                    'puertas_alcoba_principal',
                    'ventiladores_alcoba_principal',
                ]),
            ],
            [
                'id' => 'bano_principal',
                'area_tipo' => 'propiedad',
                'titulo' => 'Baño principal',
                'campos' => $this->crearCamposSeccion([
                    'puerta_bano_principal',
                    'ventana_bano_principal',
                    'lavamanos_bano_principal',
                    'meson_bano_principal',
                    'mueble_bano_principal',
                    'sanitario_bano_principal',
                    'toallero_bano_principal',
                    'jabonera_bano_principal',
                    'cepillero_bano_principal',
                    'espejos_bano_principal',
                    'paredes_bano_principal',
                    'techos_bano_principal',
                    'lamparas_bano_principal',
                    'interruptores_bano_principal',
                    'bombillos_bano_principal',
                    'soporte_papel_higienico_bano_principal',
                    'portavasos_bano_principal',
                    'ducha_bano_principal',
                    'divisiones_bano_principal',
                    'otros_bano_principal',
                ]),
            ],
        ];
    }

    protected function crearCamposSeccion(array $campos): array
    {
        $resultado = [];

        foreach ($campos as $campo) {
            $resultado[$campo] = [
                'nombre' => $this->formatNombreCampo($campo),
                'valor' => 'Bueno',
                'obligatorio' => $campo !== 'otros',
            ];
        }

        return $resultado;
    }

    protected function inicializarValoresCamposDesdePropiedad(): void
    {
        $this->valoresCampos = [];

        if (!$this->propiedad) {
            return;
        }

        foreach ($this->secciones as $seccion) {
            foreach ($seccion['campos'] as $campoKey => $campo) {
                $valor = $this->propiedad->getAttribute($campoKey);

                $this->valoresCampos[$campoKey] = ($valor !== null && $valor !== '')
                    ? $valor
                    : 'Bueno';
            }
        }
    }

    protected function cargarObservacionesExistentes(): void
    {
        $this->observacionesAgregadas = [];
        $this->observacionesOriginales = [];

        $observacionesGenerales = ObservacionAdicional::where(
            'inventario_id',
            $this->inventarioId
        )->get();

        foreach ($observacionesGenerales as $obs) {
            $this->observacionesAgregadas['general'][] = [
                'id' => $obs->id,
                'texto' => $obs->observaciones,
                'imagen' => $obs->imagen_evidencia,
                'timestamp' => optional($obs->created_at)->format('Y-m-d H:i'),
                'tipo' => 'general',
                'habitacion_nombre' => '',
                'original' => true,
            ];
        }

        if (!$this->propiedad) {
            return;
        }

        $observacionesHabitaciones = ObservacionAdicionalHabitacion::where(
            'propiedad_id',
            $this->propiedad->id
        )->get();

        foreach ($observacionesHabitaciones as $obs) {
            $habitacionId = $obs->habitacion_id ?? null;

            $clave = $habitacionId
                ? 'habitacion_' . $habitacionId
                : 'propiedad_' . $this->propiedad->id;

            $nombreHabitacion = 'Propiedad';

            if ($habitacionId) {
                $habitacion = collect($this->habitaciones)->firstWhere('id', $habitacionId);

                if ($habitacion) {
                    $nombreHabitacion = $habitacion['nombre']
                        ?? $habitacion['nombre_habitacion']
                        ?? 'Habitación';
                }
            }

            $observacion = [
                'id' => $obs->id,
                'texto' => $obs->observaciones,
                'imagen' => $obs->imagen_evidencia,
                'timestamp' => optional($obs->created_at)->format('Y-m-d H:i'),
                'tipo' => 'habitacion',
                'habitacion_id' => $habitacionId,
                'habitacion_nombre' => $nombreHabitacion,
                'original' => true,
            ];

            $this->observacionesAgregadas[$clave][] = $observacion;
            $this->observacionesOriginales[$clave][] = $observacion;
        }
    }

    public function irAPaso($paso): void
    {
        if ($paso == 3) {
            $this->validate();
            $this->validarCamposInspeccion();
        }

        $this->paso = $paso;
    }

    public function tieneObservacionesRequeridas(): bool
    {
        foreach ($this->valoresCampos as $valor) {
            if ($valor === 'Malo') {
                return true;
            }
        }

        return false;
    }

    public function abrirObservacionModal($id, $nombre)
    {
        // Si el ID es 'general', abrimos el modal de tipo general
        if ($id === 'general') {
            $this->abrirObservacionGeneral();
        } else {
            // De lo contrario, lo tratamos como una habitación/área
            $this->abrirObservacionHabitacion($id, $nombre);
        }
    }

    public function abrirObservacionGeneral(): void
    {
        $this->observacionTipo = 'general';
        $this->observacionHabitacionId = null;
        $this->observacionHabitacionNombre = '';
        $this->observacionTexto = '';
        $this->observacionImagen = null;
        $this->observacionesModal = true;
    }

    public function abrirObservacionHabitacion($habitacionId, $titulo): void
    {
        $this->observacionTipo = 'habitacion';
        $this->observacionHabitacionId = $habitacionId;
        $this->observacionHabitacionNombre = $titulo;
        $this->observacionTexto = '';
        $this->observacionImagen = null;
        $this->observacionesModal = true;
    }

    public function cerrarObservacionesModal(): void
    {
        $this->observacionesModal = false;
        $this->observacionTexto = '';
        $this->observacionImagen = null;
        $this->resetValidation();
    }

    public function guardarObservacion(): void
    {
        if (empty(trim($this->observacionTexto))) {
            $this->dispatchBrowserEvent('notify', [
                'message' => 'Debes escribir una observación',
                'type' => 'warning',
            ]);

            return;
        }

        if ($this->observacionTipo === 'habitacion' && !$this->observacionHabitacionId) {
            $this->dispatchBrowserEvent('notify', [
                'message' => 'No se pudo identificar la habitación',
                'type' => 'warning',
            ]);

            return;
        }

        $clave = $this->observacionTipo === 'general'
            ? 'general'
            : 'habitacion_' . $this->observacionHabitacionId;

        if (!isset($this->observacionesAgregadas[$clave])) {
            $this->observacionesAgregadas[$clave] = [];
        }

        $imagen = null;

        if ($this->observacionImagen) {
            $imagen = $this->observacionImagen->store('observaciones', 'public');
        }

        $this->observacionesAgregadas[$clave][] = [
            'id' => null,
            'texto' => trim($this->observacionTexto),
            'imagen' => $imagen,
            'timestamp' => now()->format('Y-m-d H:i'),
            'tipo' => $this->observacionTipo,
            'habitacion_id' => $this->observacionHabitacionId,
            'habitacion_nombre' => $this->observacionHabitacionNombre,
            'original' => false,
        ];

        $this->dispatchBrowserEvent('notify', [
            'message' => 'Observación agregada correctamente',
            'type' => 'success',
        ]);

        $this->cerrarObservacionesModal();
    }

    public function eliminarObservacion($clave, $index): void
    {
        if (!isset($this->observacionesAgregadas[$clave][$index])) {
            return;
        }

        $observacion = $this->observacionesAgregadas[$clave][$index];

        if (!empty($observacion['id'])) {
            if (!isset($this->observacionesAgregadas[$clave . '_para_eliminar'])) {
                $this->observacionesAgregadas[$clave . '_para_eliminar'] = [];
            }

            $this->observacionesAgregadas[$clave . '_para_eliminar'][] = $observacion['id'];
        }

        unset($this->observacionesAgregadas[$clave][$index]);

        $this->observacionesAgregadas[$clave] = array_values(
            $this->observacionesAgregadas[$clave]
        );

        $this->dispatchBrowserEvent('notify', [
            'message' => 'Observación eliminada',
            'type' => 'info',
        ]);
    }

    protected function validarCamposInspeccion(): void
    {
        $reglas = [];
        $mensajes = [];

        foreach ($this->secciones as $seccion) {
            foreach ($seccion['campos'] as $campoKey => $campo) {
                $reglas["valoresCampos.{$campoKey}"] = 'required|in:Bueno,Regular,Malo,N/A';
                $mensajes["valoresCampos.{$campoKey}.required"] =
                    "El estado de '{$campo['nombre']}' es obligatorio.";
            }
        }

        if (!empty($reglas)) {
            $this->validate($reglas, $mensajes);
        }
    }

    public function guardarInventario(): void
    {
        $this->authorizeInventarioEdit($this->inventarioId);

        /* $this->validate(); */
        $this->validarCamposInspeccion();

        try {
            DB::beginTransaction();

            $inventario = Inventario::findOrFail($this->inventarioId);

            $datosInventario = $this->prepararDatosInventario();

            $inventario->update($datosInventario);

            $propiedad = Propiedad::where(
                'inventario_id',
                $this->inventarioId
            )->first();

            if (!$propiedad) {
                $propiedad = Propiedad::create([
                    'inventario_id' => $this->inventarioId,
                ]);
            }

            $propiedad->update($this->prepararDatosPropiedad());

            
            $this->actualizarHabitaciones($propiedad);
            $this->actualizarBanosAdicionales($propiedad);
            $this->actualizarObservaciones();
            
            
            DB::commit();
            
            $this->propiedad = $propiedad->fresh();
            
            $this->cargarInventario();
            
            session()->flash(
                'message',
                'Inventario actualizado exitosamente.'
            );

            
            $this->dispatchBrowserEvent('notify', [
                'message' => 'Inventario actualizado correctamente',
                'type' => 'success',
            ]);

            $this->dispatchBrowserEvent('redirect', [
                'url' => route('inventarios.index'),
            ]);

        } catch (\Throwable $e) {
            DB::rollBack();

            Log::error('Error al actualizar inventario', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString() // Esto te dirá la columna exacta
            ]);

            $this->dispatchBrowserEvent('notify', [
                'message' => 'Error: ' . $e->getMessage(), // Te dirá qué columna falta
                'type' => 'error'
            ]);

            Log::error(
                'Error al actualizar inventario',
                [
                    'inventario_id' => $this->inventarioId,
                    'error' => $e->getMessage(),
                    'line' => $e->getLine(),
                    'file' => $e->getFile(),
                ]
            );

            $this->dispatchBrowserEvent('notify', [
                'message' => 'Error al actualizar el inventario: ' . $e->getMessage(),
                'type' => 'error',
            ]);
        }
    }

    protected function prepararDatosInventario(): array
    {
        $datos = $this->inventario;

        unset(
            $datos['id'],
            $datos['created_at'],
            $datos['updated_at'],
            $datos['deleted_at']
        );

        return $datos;
    }

    protected function prepararDatosPropiedad(): array
    {
        $columnas = [
            'puerta_principal',
            'cerradura_puerta',
            'otras_puertas',
            'ventana',
            'pisos',
            'paredes',
            'techos',
            'tomas_electricas',
            'interruptores',
            'lamparas',
            'escaleras',
            'citofonos',
            'rosetas',
            'caja_de_fusibles',
            'otros',
            'persianas',
            'tipo_material_persianas',
            'timbre',
            'detecto_de_humo_hall',
            'puerta_hall',
            'ventana_hall',
            'pisos_hall',
            'paredes_hall',
            'techos_hall',
            'tomas_electricas_hall',
            'interruptores_hall',
            'lamparas_hall',
            'bombillos_hall',
            'muebles_hall',
            'otros_hall',
            'ventiladores_de_techo_hall',
            'anjeos_hall',
            'aires_acondicionados_hall',
            'cortinas_hall',
            'iluminacion_balcon',
            'vidrio_balcon',
            'baranda_balcon',
            'piso_balcon',
            'paredes_balcon',
            'puerta_cocina',
            'ventana_cocina',
            'cortinas_cocina',
            'paredes_cocina',
            'pisos_cocina',
            'techos_cocina',
            'tomas_electricas_cocina',
            'lamparas_cocina',
            'bombillos_cocina',
            'interruptores_cocina',
            'instalacion_gas_cocina',
            'lavaplatos_cocina',
            'grifeteria_cocina',
            'estufa_cocina',
            'horno_cocina',
            'meson_cocina',
            'muebles_cocina',
            'puertas_muebles_cocina',
            'cerraduras_muebles_cocina',
            'llaves_muebles_cocina',
            'cajones_muebles_cocina',
            'entrepanos_muebles_cocina',
            'calentador_cocina',
            'campana_extractora_cocina',
            'otros_cocina',
            'puerta_alcoba_principal',
            'cerradura_alcoba_principal',
            'llaves_alcoba_principal',
            'ventana_alcoba_principal',
            'cortinas_alcoba_principal',
            'pisos_alcoba_principal',
            'paredes_alcoba_principal',
            'techos_alcoba_principal',
            'tomas_electricas_alcoba_principal',
            'interruptores_alcoba_principal',
            'lamparas_alcoba_principal',
            'bombillos_alcoba_principal',
            'closet_alcoba_principal',
            'puertas_alcoba_principal',
            'ventiladores_alcoba_principal',
            'puerta_bano_principal',
            'ventana_bano_principal',
            'lavamanos_bano_principal',
            'meson_bano_principal',
            'mueble_bano_principal',
            'sanitario_bano_principal',
            'toallero_bano_principal',
            'jabonera_bano_principal',
            'cepillero_bano_principal',
            'espejos_bano_principal',
            'paredes_bano_principal',
            'techos_bano_principal',
            'lamparas_bano_principal',
            'interruptores_bano_principal',
            'bombillos_bano_principal',
            'soporte_papel_higienico_bano_principal',
            'portavasos_bano_principal',
            'ducha_bano_principal',
            'divisiones_bano_principal',
            'otros_bano_principal',
        ];

        $datos = [];

        foreach ($columnas as $columna) {
            $datos[$columna] = $this->valoresCampos[$columna] ?? 'Bueno';
        }

        if (empty($datos['tipo_material_persianas'])) {
            $datos['tipo_material_persianas'] = 'N/A';
        }

        return $datos;
    }

    protected function actualizarHabitaciones(Propiedad $propiedad): void
    {
        $habitacionesExistentes = Habitacion::where(
            'propiedad_id',
            $propiedad->id
        )->get()->keyBy('id');

        $idsRecibidos = [];

        foreach ($this->habitaciones as $datosHabitacion) {
            if (!is_array($datosHabitacion)) {
                continue;
            }

            $id = $datosHabitacion['id'] ?? null;

            $datos = $this->filtrarDatosModelo(
                $datosHabitacion,
                (new Habitacion())->getFillable()
            );

            $datos['propiedad_id'] = $propiedad->id;

            if ($id && isset($habitacionesExistentes[$id])) {
                $habitacion = $habitacionesExistentes[$id];
                $habitacion->update($datos);
                $idsRecibidos[] = $habitacion->id;
            } else {
                $habitacion = Habitacion::create($datos);
                $idsRecibidos[] = $habitacion->id;
            }
        }

        foreach ($habitacionesExistentes as $habitacion) {
            if (!in_array($habitacion->id, $idsRecibidos)) {
                $habitacion->delete();
            }
        }
    }

    protected function actualizarBanosAdicionales(Propiedad $propiedad): void
    {
        $banosExistentes = BanoAdicional::where(
            'propiedad_id',
            $propiedad->id
        )->get()->keyBy('id');

        $idsRecibidos = [];

        foreach ($this->banosAdicionales as $datosBano) {
            if (!is_array($datosBano)) {
                continue;
            }

            $id = $datosBano['id'] ?? null;

            $datos = $this->filtrarDatosModelo(
                $datosBano,
                (new BanoAdicional())->getFillable()
            );

            $datos['propiedad_id'] = $propiedad->id;

            if ($id && isset($banosExistentes[$id])) {
                $bano = $banosExistentes[$id];
                $bano->update($datos);
                $idsRecibidos[] = $bano->id;
            } else {
                $bano = BanoAdicional::create($datos);
                $idsRecibidos[] = $bano->id;
            }
        }

        foreach ($banosExistentes as $bano) {
            if (!in_array($bano->id, $idsRecibidos)) {
                $bano->delete();
            }
        }
    }

    protected function filtrarDatosModelo(array $datos, array $fillable): array
    {
        $resultado = [];

        foreach ($fillable as $campo) {
            if (array_key_exists($campo, $datos)) {
                $resultado[$campo] = $datos[$campo];
            }
        }

        unset(
            $resultado['id'],
            $resultado['created_at'],
            $resultado['updated_at'],
            $resultado['deleted_at']
        );

        return $resultado;
    }

    protected function actualizarObservaciones(): void
    {
        $idsGeneralesAEliminar = $this->observacionesAgregadas['general_para_eliminar'] ?? [];

        if (!empty($idsGeneralesAEliminar)) {
            ObservacionAdicional::where('inventario_id', $this->inventarioId)
                ->whereIn('id', $idsGeneralesAEliminar)
                ->delete();
        }

        if (isset($this->observacionesAgregadas['general'])) {
            foreach ($this->observacionesAgregadas['general'] as $observacion) {
                if (!is_array($observacion) || !empty($observacion['id'])) {
                    continue;
                }

                ObservacionAdicional::create([
                    'inventario_id' => $this->inventarioId,
                    'observaciones' => $observacion['texto'],
                    'imagen_evidencia' => $observacion['imagen'] ?? null,
                ]);
            }
        }

        if (!$this->propiedad) {
            return;
        }

        foreach ($this->observacionesAgregadas as $clave => $observaciones) {
            if (!is_string($clave) || !str_starts_with($clave, 'habitacion_')) {
                continue;
            }

            if (!is_array($observaciones)) {
                continue;
            }

            $habitacionId = (int) str_replace('habitacion_', '', $clave);

            $claveEliminar = $clave . '_para_eliminar';
            $idsAEliminar = $this->observacionesAgregadas[$claveEliminar] ?? [];

            if (!empty($idsAEliminar)) {
                ObservacionAdicionalHabitacion::where(
                    'propiedad_id',
                    $this->propiedad->id
                )
                    ->whereIn('id', $idsAEliminar)
                    ->delete();
            }

            foreach ($observaciones as $observacion) {
                if (!is_array($observacion) || !empty($observacion['id'])) {
                    continue;
                }

                ObservacionAdicionalHabitacion::create([
                    'propiedad_id' => $this->propiedad->id,
                    'habitacion_id' => $habitacionId,
                    'observaciones' => $observacion['texto'],
                    'imagen_evidencia' => $observacion['imagen'] ?? null,
                ]);
            }
        }

        $clavePropiedad = 'propiedad_' . $this->propiedad->id;
        $idsPropiedadAEliminar = $this->observacionesAgregadas[
            $clavePropiedad . '_para_eliminar'
        ] ?? [];

        if (!empty($idsPropiedadAEliminar)) {
            ObservacionAdicionalHabitacion::where(
                'propiedad_id',
                $this->propiedad->id
            )
                ->whereIn('id', $idsPropiedadAEliminar)
                ->delete();
        }

        if (isset($this->observacionesAgregadas[$clavePropiedad])) {
            foreach ($this->observacionesAgregadas[$clavePropiedad] as $observacion) {
                if (!is_array($observacion) || !empty($observacion['id'])) {
                    continue;
                }

                ObservacionAdicionalHabitacion::create([
                    'propiedad_id' => $this->propiedad->id,
                    'habitacion_id' => null,
                    'observaciones' => $observacion['texto'],
                    'imagen_evidencia' => $observacion['imagen'] ?? null,
                ]);
            }
        }
    }

    public function formatNombreCampo(string $campo): string
    {
        $nombre = ucwords(str_replace('_', ' ', $campo));

        return str_replace(
            ['N A', 'Id'],
            ['N/A', 'ID'],
            $nombre
        );
    }

    public function render()
    {
        return view('livewire.editar-inventario');
    }
}