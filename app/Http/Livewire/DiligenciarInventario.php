<?php

namespace App\Http\Livewire;

use App\Models\Inventario;
use App\Models\Propiedad;
use App\Models\Habitacion;
use App\Models\BanoAdicional;
use App\Models\InventoryTemplate;
use App\Models\Condominio;
use App\Models\ObservacionAdicional;
use App\Models\ObservacionAdicionalHabitacion;
use Livewire\Component;
use Livewire\WithFileUploads;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Auth;

class DiligenciarInventario extends Component
{
    use WithFileUploads;

    public $paso = 1;
    public $plantillaId = null;
    public $plantilla = null;
    public $condominios = [];
    
    public $inventario = [
        'tipo_de_propiedad' => '',
        'fecha' => '',
        'condominio' => '',
        'numero_contrato' => '',
        'arrendatario' => '',
        'nombre_asesor' => '',
        'direccion' => 'Anillo Vial Km 12 / Anillo vial Km 8',
        'garaje' => 'No',
        'deposito' => 'No',
        'inmueble' => '',
        'alcobas' => '',
        'banos' => '',
        'patio' => 'No',
        'jardin' => 'No',
        'metros' => '',
        'tipo_de_contrato' => 'Arrendamiento',
        'fmi' => '',
        'numero_identificacion_arrendatario' => '',
        'corre_electronico_arrendatario' => '',
        'torre' => '',
        'numero_apartamento' => '',
        'numero_inmueble' => '',
        'alcoba_de_servicio' => 'No',
        'bano_de_servicio' => 'No',
        'sala_de_tv' => 'No',
        'aires_acondicinados' => '',
        'controles_aires_acondicinados' => '',
        'ventiladores' => '',
        'calentador_de_agua' => 'No',
        'calentador_de_gas' => 'No',
        'numero_de_llaves' => '',
        'numero_de_llaves_depositos' => '',
        'numero_de_llaves_habitaciones' => '',
        'lectura_medidor_luz' => '',
        'lectura_medidor_agua' => '',
        'lectura_medidor_gas' => '',
        'evidencia_lectura_medidor_luz' => null,
        'evidencia_lectura_medidor_agua' => null,
        'evidencia_lectura_medidor_gas' => null,
    ];
    
    public $secciones = [];
    public $valoresCampos = [];
    public $plantillasDisponibles = [];
    
    // Observaciones
    public $observacionesModal = false;
    public $observacionTipo = 'general';
    public $observacionHabitacionId = null;
    public $observacionHabitacionNombre = '';
    public $observacionTexto = '';
    public $observacionImagen = null;
    public $observacionesAgregadas = [];
    
    // Reglas de validación Paso 2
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
    ];

    public function mount()
    {
        $this->cargarPlantillasDisponibles();
        $this->inventario['fecha'] = date('Y-m-d');
        $this->inventario['nombre_asesor'] = Auth::user()->name ?? '';
        $this->inventario['direccion'] = 'Anillo Vial Km 12 / Anillo vial Km 8';
        $this->condominios = Condominio::orderBy('nombre')->get();
        $this->observacionesAgregadas = [];
    }

    protected function cargarPlantillasDisponibles(): void
    {
        $this->plantillasDisponibles = InventoryTemplate::with('items')->orderBy('nombre')->get();
    }

    public function seleccionarPlantilla($plantillaId): void
    {
        $this->plantillaId = $plantillaId;
        $this->plantilla = InventoryTemplate::with('items')->findOrFail($plantillaId);
        $this->secciones = $this->agruparItemsPorArea($this->plantilla->items);
        $this->inicializarValoresCampos();
        
        $this->inventario['tipo_de_propiedad'] = $this->plantilla->tipo_de_propiedad;
        $this->inventario['alcobas'] = $this->plantilla->numero_habitaciones ?? '';
        $this->inventario['banos'] = $this->plantilla->numero_banos ?? '';
        
        $this->paso = 2;
    }

    public function irAPaso($paso): void
    {
        if ($paso >= 2 && !$this->plantillaId) {
            $this->dispatchBrowserEvent('notify', ['message' => 'Debe seleccionar una plantilla base primero', 'type' => 'warning']);
            return;
        }

        if ($paso == 3) {
            $this->validate();
        }

        $this->paso = $paso;
    }

    public function tieneObservacionesRequeridas(): bool
    {
        foreach ($this->valoresCampos as $valor) {
            if ($valor === 'Malo') return true;
        }
        return false;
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

    public function abrirObservacionHabitacion($seccionId, $titulo): void
    {
        $this->observacionTipo = 'habitacion';
        $this->observacionHabitacionId = $seccionId;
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
    }

    public function guardarObservacion(): void
    {
        if (empty(trim($this->observacionTexto))) {
            $this->dispatchBrowserEvent('notify', ['message' => 'Debes escribir una observación', 'type' => 'warning']);
            return;
        }

        $clave = $this->observacionTipo === 'general' ? 'general' : 'habitacion_' . $this->observacionHabitacionId;

        if (!isset($this->observacionesAgregadas[$clave])) {
            $this->observacionesAgregadas[$clave] = [];
        }

        $this->observacionesAgregadas[$clave][] = [
            'texto' => $this->observacionTexto,
            'imagen' => $this->observacionImagen ? $this->observacionImagen->store('observaciones', 'public') : null,
            'timestamp' => now()->format('Y-m-d H:i'),
            'tipo' => $this->observacionTipo,
            'habitacion_nombre' => $this->observacionHabitacionNombre,
        ];

        $this->dispatchBrowserEvent('notify', ['message' => 'Observación agregada correctamente', 'type' => 'success']);
        $this->cerrarObservacionesModal();
    }

    public function eliminarObservacion($clave, $index): void
    {
        if (isset($this->observacionesAgregadas[$clave][$index])) {
            unset($this->observacionesAgregadas[$clave][$index]);
            $this->observacionesAgregadas[$clave] = array_values($this->observacionesAgregadas[$clave]);
            $this->dispatchBrowserEvent('notify', ['message' => 'Observación eliminada', 'type' => 'info']);
        }
    }

    protected function agruparItemsPorArea($items): array
    {
        $secciones = [];
        $areas = [];
        
        foreach ($items as $item) {
            $key = $item->area_tipo . '_' . $item->area_nombre;
            
            if (!isset($areas[$key])) {
                $areas[$key] = [
                    'id' => 'sec_' . uniqid(),
                    'area_tipo' => $item->area_tipo,
                    'titulo' => $item->area_nombre,
                    'campos' => [],
                    'orden' => $item->orden ?? count($areas),
                ];
            }
            
            $areas[$key]['campos'][$item->campo] = [
                'nombre' => $this->formatNombreCampo($item->campo),
                'valor' => $item->valor_predeterminado ?? 'Bueno',
                'obligatorio' => $item->campo !== 'otros',
            ];
        }
        
        usort($areas, fn($a, $b) => $a['orden'] - $b['orden']);
        
        foreach ($areas as $area) {
            unset($area['orden']);
            $secciones[] = $area;
        }
        
        return $secciones;
    }

    protected function inicializarValoresCampos(): void
    {
        $this->valoresCampos = [];
        foreach ($this->secciones as $seccion) {
            foreach ($seccion['campos'] as $campoKey => $campo) {
                $this->valoresCampos[$campoKey] = $campo['valor'] ?? 'Bueno';
            }
        }
    }

    public function formatNombreCampo(string $campo): string
    {
        $nombre = ucwords(str_replace('_', ' ', $campo));
        return str_replace('N A', 'N/A', $nombre);
    }

    /**
     * Valida los campos de inspección del Paso 3
     */
    protected function validarCamposInspeccion(): void
    {
        $reglasInspeccion = [];
        $mensajesInspeccion = [];

        foreach ($this->secciones as $seccion) {
            foreach ($seccion['campos'] as $campoKey => $campo) {
                $reglasInspeccion["valoresCampos.{$campoKey}"] = 'required|in:Bueno,Regular,Malo,N/A';
                $mensajesInspeccion["valoresCampos.{$campoKey}.required"] = "El estado de '{$campo['nombre']}' es obligatorio.";
            }
        }

        $this->validate($reglasInspeccion, $mensajesInspeccion);
    }

    /**
     * Guardado completo con transacciones y llaves foráneas correctas
     */
    public function guardarInventario(): void
    {
        // 1. Validar Paso 2 y Paso 3
        $this->validate();
        $this->validarCamposInspeccion();

        try {
            DB::beginTransaction();

            // 2. Crear Inventario
            $this->inventario['user_id'] = Auth::id();
            $inventario = Inventario::create(['estado' => 1] + $this->inventario);

            // 3. Crear Propiedad principal con mapeo seguro
            $datosPropiedad = $this->prepararDatosPropiedad($inventario->id);
            $propiedad = Propiedad::create($datosPropiedad);

            // 4. Crear Habitaciones (vinculadas a propiedad_id)
            $this->crearHabitaciones($propiedad->id);

            // 5. Crear Baños Adicionales (vinculados a propiedad_id)
            $this->crearBanosAdicionales($propiedad->id);

            // 6. Guardar Observaciones generales (vinculadas a inventario_id)
            $this->guardarObservacionesGenerales($inventario->id);

            // 7. Guardar Observaciones de habitaciones (vinculadas a propiedad_id)
            $this->guardarObservacionesHabitaciones($propiedad->id);

            DB::commit();

            session()->flash('message', 'Inventario guardado exitosamente.');
            $this->dispatchBrowserEvent('notify', ['message' => 'Inventario guardado correctamente', 'type' => 'success']);
            $this->dispatchBrowserEvent('redirect', ['url' => route('inventarios.index')]);

        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Error al guardar inventario: ' . $e->getMessage() . ' en línea ' . $e->getLine());
            $this->dispatchBrowserEvent('notify', [
                'message' => 'Error al guardar el inventario: ' . $e->getMessage(),
                'type' => 'error'
            ]);
        }
    }

    /**
     * Mapea de forma segura los campos de la tabla `propiedads`
     */
    protected function prepararDatosPropiedad(int $inventarioId): array
    {
        // Columnas definidas en la migración de `propiedads`
        $columnasPropiedad = [
            'puerta_principal', 'cerradura_puerta', 'otras_puertas', 'ventana', 'pisos', 'paredes', 'techos',
            'tomas_electricas', 'interruptores', 'lamparas', 'timbre', 'persianas', 'tipo_material_persianas',
            'escaleras', 'otros', 'citofonos', 'rosetas', 'caja_de_fusibles',
            // Sala, Comedor y Hall
            'puerta_hall', 'ventana_hall', 'cortinas_hall', 'pisos_hall', 'paredes_hall', 'techos_hall',
            'tomas_electricas_hall', 'interruptores_hall', 'lamparas_hall', 'bombillos_hall', 'muebles_hall',
            'ventiladores_de_techo_hall', 'anjeos_hall', 'aires_acondicionados_hall', 'otros_hall',
            'iluminacion_balcon', 'vidrio_balcon', 'baranda_balcon', 'piso_balcon', 'paredes_balcon', 'detecto_de_humo_hall',
            // Cocina
            'puerta_cocina', 'ventana_cocina', 'cortinas_cocina', 'paredes_cocina', 'pisos_cocina', 'techos_cocina',
            'tomas_electricas_cocina', 'lamparas_cocina', 'bombillos_cocina', 'interruptores_cocina',
            'instalacion_gas_cocina', 'lavaplatos_cocina', 'grifeteria_cocina', 'estufa_cocina', 'horno_cocina',
            'meson_cocina', 'muebles_cocina', 'puertas_muebles_cocina', 'cerraduras_muebles_cocina',
            'llaves_muebles_cocina', 'cajones_muebles_cocina', 'entrepanos_muebles_cocina', 'calentador_cocina',
            'campana_extractora_cocina', 'otros_cocina',
            // Alcoba Principal
            'puerta_alcoba_principal', 'cerradura_alcoba_principal', 'llaves_alcoba_principal', 'ventana_alcoba_principal',
            'cortinas_alcoba_principal', 'pisos_alcoba_principal', 'paredes_alcoba_principal', 'techos_alcoba_principal',
            'tomas_electricas_alcoba_principal', 'interruptores_alcoba_principal', 'lamparas_alcoba_principal',
            'bombillos_alcoba_principal', 'closet_alcoba_principal', 'puertas_alcoba_principal', 'ventiladores_alcoba_principal',
            // Baño Principal
            'puerta_bano_principal', 'ventana_bano_principal', 'lavamanos_bano_principal', 'meson_bano_principal',
            'mueble_bano_principal', 'sanitario_bano_principal', 'toallero_bano_principal', 'jabonera_bano_principal',
            'cepillero_bano_principal', 'espejos_bano_principal', 'paredes_bano_principal', 'techos_bano_principal',
            'lamparas_bano_principal', 'interruptores_bano_principal', 'bombillos_bano_principal',
            'soporte_papel_higienico_bano_principal', 'portavasos_bano_principal', 'ducha_bano_principal',
            'divisiones_bano_principal', 'otros_bano_principal'
        ];

        $datos = ['inventario_id' => $inventarioId];

        foreach ($columnasPropiedad as $columna) {
            $datos[$columna] = $this->valoresCampos[$columna] ?? 'Bueno';
        }

        // Caso especial de texto no nulo en la migración
        if (!isset($datos['tipo_material_persianas']) || empty($datos['tipo_material_persianas'])) {
            $datos['tipo_material_persianas'] = 'N/A';
        }

        return $datos;
    }

    /**
     * Guarda habitaciones con propiedad_id y columnas exactas
     */
    protected function crearHabitaciones(int $propiedadId): void
    {
        $columnasHabitacion = [
            'puerta', 'cerradura', 'llaves', 'ventana', 'vidrio', 'rieles', 'cortinas', 'rejas',
            'pisos', 'paredes', 'techos', 'aires_acondicionados', 'ventiladores', 'anjeos',
            'tomacorrientes', 'tomas_television', 'interruptores', 'rosetas', 'lamparas', 'bombillos',
            'guarda_escobas', 'closet', 'entrepanos', 'puertas', 'cajones'
        ];

        $habitaciones = array_filter($this->secciones, function($seccion) {
            return in_array($seccion['area_tipo'], ['habitacion']) || 
                   str_contains($seccion['titulo'], 'Habitación') || 
                   (str_contains($seccion['titulo'], 'Alcoba') && !str_contains($seccion['titulo'], 'Principal'));
        });

        foreach ($habitaciones as $seccion) {
            $datosHabitacion = ['propiedad_id' => $propiedadId];

            foreach ($columnasHabitacion as $col) {
                $datosHabitacion[$col] = $this->valoresCampos[$col] ?? ($seccion['campos'][$col]['valor'] ?? 'Bueno');
            }

            Habitacion::create($datosHabitacion);
        }
    }

    /**
     * Guarda baños adicionales con propiedad_id y nombre
     */
    protected function crearBanosAdicionales(int $propiedadId): void
    {
        $columnasBano = [
            'puerta', 'cerradura', 'llaves', 'ventana', 'lavamanos', 'meson', 'mueble', 'puertas',
            'cerraduras', 'gabinete', 'entrepanos', 'sanitario', 'toallero', 'jabonera', 'cepillero',
            'espejos', 'paredes', 'techos', 'lamparas', 'interruptores', 'bombillos',
            'soporte_papel_higienico', 'rejillas_desague', 'portavasos', 'ducha', 'divisiones', 'otros'
        ];

        $banos = array_filter($this->secciones, function($seccion) {
            return $seccion['area_tipo'] === 'bano' && !str_contains($seccion['titulo'], 'Principal');
        });

        foreach ($banos as $seccion) {
            $datosBano = [
                'propiedad_id' => $propiedadId,
                'nombre' => $seccion['titulo'],
            ];

            foreach ($columnasBano as $col) {
                $datosBano[$col] = $this->valoresCampos[$col] ?? ($seccion['campos'][$col]['valor'] ?? 'Bueno');
            }

            BanoAdicional::create($datosBano);
        }
    }

    protected function guardarObservacionesGenerales(int $inventarioId): void
    {
        $observaciones = $this->observacionesAgregadas['general'] ?? [];
        foreach ($observaciones as $obs) {
            ObservacionAdicional::create([
                'inventario_id' => $inventarioId,
                'observaciones' => $obs['texto'],
                'imagen_evidencia' => $obs['imagen'],
            ]);
        }
    }

    protected function guardarObservacionesHabitaciones(int $propiedadId): void
    {
        foreach ($this->observacionesAgregadas as $clave => $observaciones) {
            if (strpos($clave, 'habitacion_') === 0) {
                foreach ($observaciones as $obs) {
                    ObservacionAdicionalHabitacion::create([
                        'propiedad_id' => $propiedadId,
                        'observaciones' => $obs['texto'],
                        'imagen_evidencia' => $obs['imagen'],
                    ]);
                }
            }
        }
    }

    public function render()
    {
        return view('livewire.diligenciar-inventario');
    }
}