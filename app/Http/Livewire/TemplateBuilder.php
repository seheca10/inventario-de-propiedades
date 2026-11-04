<?php

namespace App\Http\Livewire;

use App\Models\InventoryTemplate;
use App\Models\InventoryTemplateItem;
use App\Models\Condominio;
use Livewire\Component;
use App\Services\SeccionFields;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class TemplateBuilder extends Component
{
    public $plantillaId = null;
    public string $nombrePlantilla = '';
    public string $tipoPropiedad = 'Apartamento';
    
    // Representan las habitaciones y baños adicionales (0 por defecto porque la principal ya viene creada)
    public int $numeroHabitaciones = 0;
    public int $numeroBanos = 0;
    public $condominio_id = null;
    public $condominios = [];
    
    public array $secciones = [];
    public array $catalogoSecciones = [];
    
    public $showSuccessMessage = false;
    public $successMessage = '';
    
    protected $listeners = ['reordenarSecciones'];
    
    protected $rules = [
        'nombrePlantilla' => 'required|string|max:255',
        'tipoPropiedad' => 'required|string|max:100',
        'secciones' => 'required|array|min:1',
        'condominio_id' => 'nullable|exists:condominios,id',
        'numeroHabitaciones' => 'required|integer|min:0|max:10',
        'numeroBanos' => 'required|integer|min:0|max:10',
    ];
    
    protected $messages = [
        'nombrePlantilla.required' => 'El nombre de la plantilla es obligatorio.',
        'nombrePlantilla.max' => 'El nombre no puede superar los 255 caracteres.',
        'tipoPropiedad.required' => 'El tipo de propiedad es obligatorio.',
        'secciones.required' => 'Debe incluir al menos una sección.',
        'secciones.min' => 'La plantilla debe tener al menos una sección.',
        'condominio_id.exists' => 'El condominio seleccionado no es válido.',
        'numeroHabitaciones.required' => 'El número de habitaciones es obligatorio.',
        'numeroHabitaciones.min' => 'El número de habitaciones no puede ser negativo.',
        'numeroHabitaciones.max' => 'El número máximo de habitaciones es 10.',
        'numeroBanos.required' => 'El número de baños es obligatorio.',
        'numeroBanos.min' => 'El número de baños no puede ser negativo.',
        'numeroBanos.max' => 'El número máximo de baños es 10.',
    ];

    public function mount($plantillaId = null)
    {
        $this->catalogoSecciones = SeccionFields::getSeccionesDisponibles();
        $this->cargarCondominios();
        
        if ($plantillaId) {
            $this->cargarPlantilla($plantillaId);
        } else {
            $this->cargarPlantillaPorDefecto();
        }
    }
    
    protected function cargarCondominios(): void
    {
        $this->condominios = Condominio::orderBy('nombre')->get();
    }
    
    protected function cargarPlantilla(int $plantillaId): void
    {
        $plantilla = InventoryTemplate::with('items')->findOrFail($plantillaId);
        $this->plantillaId = $plantilla->id;
        $this->nombrePlantilla = $plantilla->nombre;
        $this->tipoPropiedad = $plantilla->tipo_de_propiedad;
        $this->condominio_id = $plantilla->condominio_id;
        
        // Agrupar items por área desde la BD
        $this->secciones = $this->agruparItemsPorArea($plantilla->items);
        
        // El input muestra las adicionales que tiene la plantilla
        $this->sincronizarContadoresDesdeSecciones();
    }
    
    protected function cargarPlantillaPorDefecto(): void
    {
        // 0 adicionales al inicio, ya que solo se carga la principal
        $this->numeroHabitaciones = 0;
        $this->numeroBanos = 0;

        $seccionesPorDefecto = ['entrada', 'hall', 'cocina', 'alcoba_principal', 'bano_principal'];
        
        $this->secciones = array_map(
            fn($tipo) => $this->crearSeccion($tipo),
            $seccionesPorDefecto
        );
    }
    
    public function updatedNumeroHabitaciones($valor): void
    {
        $this->numeroHabitaciones = max(0, (int) $valor);
        $this->actualizarSeccionesAutomaticas();
    }
    
    public function updatedNumeroBanos($valor): void
    {
        $this->numeroBanos = max(0, (int) $valor);
        $this->actualizarSeccionesAutomaticas();
    }
    
    /**
     * Genera exactamente la cantidad de habitaciones y baños adicionales digitados en el formulario
     */
    public function actualizarSeccionesAutomaticas(): void
    {
        // Contar secciones de adicionales actuales
        $habitacionesActuales = array_values(array_filter($this->secciones, function($seccion) {
            return ($seccion['tipo'] ?? '') === 'habitacion_adicional';
        }));
        
        $banosActuales = array_values(array_filter($this->secciones, function($seccion) {
            return ($seccion['tipo'] ?? '') === 'bano_adicional';
        }));

        $numHabitacionesActuales = count($habitacionesActuales);
        
        // Si en el form pide más adicionales de las que hay, se agregan
        if ($this->numeroHabitaciones > $numHabitacionesActuales) {
            for ($i = $numHabitacionesActuales + 1; $i <= $this->numeroHabitaciones; $i++) {
                $this->secciones[] = $this->crearSeccion('habitacion_adicional', $i);
            }
        } elseif ($this->numeroHabitaciones < $numHabitacionesActuales) {
            // Si pide menos, se eliminan las sobrantes desde el final
            $habitacionesAEliminar = $numHabitacionesActuales - $this->numeroHabitaciones;
            $this->secciones = array_values(array_filter(array_reverse($this->secciones), function($seccion) use (&$habitacionesAEliminar) {
                if (($seccion['tipo'] ?? '') === 'habitacion_adicional' && $habitacionesAEliminar > 0) {
                    $habitacionesAEliminar--;
                    return false;
                }
                return true;
            }));
            $this->secciones = array_reverse($this->secciones);
        }
        
        // Ajustar baños adicionales solicitados en el form
        $numBanosActuales = count($banosActuales);
        
        if ($this->numeroBanos > $numBanosActuales) {
            for ($i = $numBanosActuales + 1; $i <= $this->numeroBanos; $i++) {
                $this->secciones[] = $this->crearSeccion('bano_adicional', $i);
            }
        } elseif ($this->numeroBanos < $numBanosActuales) {
            $banosAEliminar = $numBanosActuales - $this->numeroBanos;
            $this->secciones = array_values(array_filter(array_reverse($this->secciones), function($seccion) use (&$banosAEliminar) {
                if (($seccion['tipo'] ?? '') === 'bano_adicional' && $banosAEliminar > 0) {
                    $banosAEliminar--;
                    return false;
                }
                return true;
            }));
            $this->secciones = array_reverse($this->secciones);
        }
    }

    /**
     * Sincroniza el número del formulario con las adicionales reales que hay en pantalla
     */
    protected function sincronizarContadoresDesdeSecciones(): void
    {
        $habsAdicionales = 0;
        $banosAdicionales = 0;

        foreach ($this->secciones as $sec) {
            $tipo = $sec['tipo'] ?? '';
            if ($tipo === 'habitacion_adicional') {
                $habsAdicionales++;
            }
            if ($tipo === 'bano_adicional') {
                $banosAdicionales++;
            }
        }

        $this->numeroHabitaciones = $habsAdicionales;
        $this->numeroBanos = $banosAdicionales;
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
                    'tipo' => $this->determinarTipoPorArea($item->area_tipo, $item->area_nombre),
                    'titulo' => $item->area_nombre,
                    'area_tipo' => $item->area_tipo,
                    'campos' => [],
                    'personalizada' => false,
                    'order' => $item->orden ?? count($areas),
                ];
            }
            
            $areas[$key]['campos'][$item->campo] = [
                'nombre' => SeccionFields::formatNombreCampo($item->campo),
                'valor' => $item->valor_predeterminado ?? 'Bueno',
                'obligatorio' => $item->campo !== 'otros',
                'tipo' => 'string',
                'opciones' => ['Bueno', 'Regular', 'Malo', 'N/A'],
                'descripcion' => ''
            ];
        }
        
        usort($areas, fn($a, $b) => ($a['order'] ?? 0) - ($b['order'] ?? 0));
        
        foreach ($areas as $area) {
            unset($area['order']);
            $secciones[] = $area;
        }
        
        return $secciones;
    }
    
    private function determinarTipoPorArea(string $areaTipo, string $areaNombre): string
    {
        // 1. Distinguir la Principal. El baño se evalúa primero porque su título
        //    ("Baño Alcoba Principal") también contiene "Alcoba Principal"; al revés,
        //    el baño se cargaba como alcoba y al guardar se perdía un baño del conteo.
        if (str_contains($areaNombre, 'Baño Principal') || str_contains($areaNombre, 'Bano Principal') || (str_contains($areaNombre, 'Principal') && (str_contains($areaNombre, 'Baño') || str_contains($areaNombre, 'Bano')))) {
            return 'bano_principal';
        }

        if (str_contains($areaNombre, 'Alcoba Principal') || (str_contains($areaNombre, 'Principal') && (str_contains($areaNombre, 'Habitaci') || str_contains($areaNombre, 'Alcoba')))) {
            return 'alcoba_principal';
        }

        // 2. Distinguir las Adicionales
        if (str_contains($areaNombre, 'Habitación') || str_contains($areaNombre, 'Habitacion') || str_contains($areaNombre, 'Alcoba')) {
            return 'habitacion_adicional';
        }
        
        if (str_contains($areaNombre, 'Baño') || str_contains($areaNombre, 'Bano')) {
            return 'bano_adicional';
        }
        
        return $areaTipo;
    }

    private function crearSeccion(string $tipo, ?int $numero = null): array
    {
        $campos = SeccionFields::getFieldsForSection($tipo);
        
        $nombreBase = $this->catalogoSecciones[$tipo] ?? 'Nueva Sección';
        $areaTipo = $this->determinarAreaTipo($tipo);
        $titulo = $numero ? "{$nombreBase} {$numero}" : $nombreBase;

        return [
            'id' => 'sec_' . uniqid(),
            'tipo' => $tipo,
            'area_tipo' => $areaTipo,
            'titulo' => $titulo,
            'campos' => $campos,
            'personalizada' => false,
        ];
    }
    
    private function determinarAreaTipo(string $tipo): string
    {
        $mapaAreas = [
            'habitacion_adicional' => 'habitacion',
            'bano_adicional' => 'bano',
            'bano_principal' => 'bano',
            'alcoba_principal' => 'habitacion',
        ];
        
        return $mapaAreas[$tipo] ?? 'propiedad';
    }

    public function agregarSeccion($tipo): void
    {
        if (!isset($this->catalogoSecciones[$tipo])) {
            $this->dispatchBrowserEvent('notify', [
                'message' => 'Tipo de sección no válido',
                'type' => 'error'
            ]);
            return;
        }
        
        $count = count(array_filter($this->secciones, fn($s) => ($s['tipo'] ?? '') === $tipo)) + 1;
        $this->secciones[] = $this->crearSeccion($tipo, $count);
        
        $this->sincronizarContadoresDesdeSecciones();
        
        $this->dispatchBrowserEvent('notify', [
            'message' => "Sección '{$this->catalogoSecciones[$tipo]}' agregada correctamente",
            'type' => 'success'
        ]);
    }

    public function eliminarSeccion($index): void
    {
        if (count($this->secciones) <= 1) {
            $this->dispatchBrowserEvent('notify', [
                'message' => 'La plantilla debe tener al menos una sección',
                'type' => 'warning'
            ]);
            return;
        }
        
        $seccionEliminada = $this->secciones[$index]['titulo'] ?? 'Sección';
        unset($this->secciones[$index]);
        $this->secciones = array_values($this->secciones);
        
        $this->sincronizarContadoresDesdeSecciones();
        
        $this->dispatchBrowserEvent('notify', [
            'message' => "Sección '{$seccionEliminada}' eliminada correctamente",
            'type' => 'success'
        ]);
    }
    
    public function duplicarSeccion($index): void
    {
        if (!isset($this->secciones[$index])) {
            return;
        }
        
        $seccion = $this->secciones[$index];
        $seccion['id'] = 'sec_' . uniqid();
        $seccion['titulo'] = $seccion['titulo'] . ' (copia)';
        
        array_splice($this->secciones, $index + 1, 0, [$seccion]);
        
        $this->sincronizarContadoresDesdeSecciones();
        
        $this->dispatchBrowserEvent('notify', [
            'message' => 'Sección duplicada correctamente',
            'type' => 'success'
        ]);
    }

    public function reordenarSecciones($nuevoOrdenIds): void
    {
        if (empty($nuevoOrdenIds) || !is_array($nuevoOrdenIds)) {
            return;
        }
        
        $ordenado = [];
        $noEncontrados = $this->secciones;
        
        foreach ($nuevoOrdenIds as $id) {
            foreach ($noEncontrados as $index => $seccion) {
                if (($seccion['id'] ?? '') === $id) {
                    $ordenado[] = $seccion;
                    unset($noEncontrados[$index]);
                    break;
                }
            }
        }
        
        $ordenado = array_merge($ordenado, array_values($noEncontrados));
        $this->secciones = $ordenado;
    }

    public function guardarPlantilla(): void
    {
        $this->validate();
        
        try {
            DB::beginTransaction();
            
            // =========================================================================
            // AQUÍ: Se calcula el TOTAL = (Lo digitado en el form) + (1 de la principal)
            // =========================================================================
            $tieneAlcobaPrincipal = collect($this->secciones)->contains(fn($s) => ($s['tipo'] ?? '') === 'alcoba_principal');
            $tieneBanoPrincipal = collect($this->secciones)->contains(fn($s) => ($s['tipo'] ?? '') === 'bano_principal');

            $totalHabitacionesGuardar = (int) $this->numeroHabitaciones + ($tieneAlcobaPrincipal ? 1 : 0);
            $totalBanosGuardar = (int) $this->numeroBanos + ($tieneBanoPrincipal ? 1 : 0);

            $datosPlantilla = [
                'nombre' => $this->nombrePlantilla,
                'tipo_de_propiedad' => $this->tipoPropiedad,
                'numero_habitaciones' => $totalHabitacionesGuardar, // Total real en BD
                'numero_banos' => $totalBanosGuardar,               // Total real en BD
            ];
            
            if ($this->condominio_id) {
                $datosPlantilla['condominio_id'] = $this->condominio_id;
            }
            
            if ($this->plantillaId) {
                $plantilla = InventoryTemplate::find($this->plantillaId);
                if ($plantilla) {
                    $plantilla->update($datosPlantilla);
                    $mensajeAccion = 'actualizada';
                } else {
                    $plantilla = InventoryTemplate::create($datosPlantilla);
                    $this->plantillaId = $plantilla->id;
                    $mensajeAccion = 'creada';
                }
            } else {
                $plantilla = InventoryTemplate::create($datosPlantilla);
                $this->plantillaId = $plantilla->id;
                $mensajeAccion = 'creada';
            }
            
            // Eliminar items existentes
            InventoryTemplateItem::where('plantilla_id', $plantilla->id)->delete();
            
            // Crear nuevos items
            $contadorItems = 0;
            foreach ($this->secciones as $index => $seccion) {
                $areaTipo = $seccion['area_tipo'] ?? 'propiedad';
                $areaNombre = $seccion['titulo'] ?? 'Sección ' . ($index + 1);
                $campos = $seccion['campos'] ?? [];
                
                foreach ($campos as $campoKey => $campo) {
                    $valorPredeterminado = 'Bueno';
                    
                    if (is_array($campo)) {
                        $valorPredeterminado = $campo['valor'] ?? $campo['valor_predeterminado'] ?? 'Bueno';
                    } elseif (is_string($campo)) {
                        $valorPredeterminado = $campo;
                    }
                    
                    InventoryTemplateItem::create([
                        'plantilla_id' => $plantilla->id,
                        'area_tipo' => $areaTipo,
                        'area_nombre' => $areaNombre,
                        'campo' => $campoKey,
                        'valor_predeterminado' => $valorPredeterminado,
                        'orden' => $index,
                    ]);
                    
                    $contadorItems++;
                }
            }
            
            DB::commit();
            
            $this->successMessage = "Plantilla '{$this->nombrePlantilla}' {$mensajeAccion} con éxito. Total: {$totalHabitacionesGuardar} habitaciones y {$totalBanosGuardar} baños.";
            $this->showSuccessMessage = true;
            
            $this->dispatchBrowserEvent('notify', [
                'message' => $this->successMessage,
                'type' => 'success'
            ]);
            
        } catch (\Exception $e) {
            DB::rollBack();
            
            Log::error('Error al guardar plantilla', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);
            
            $this->dispatchBrowserEvent('notify', [
                'message' => 'Error al guardar la plantilla: ' . $e->getMessage(),
                'type' => 'error'
            ]);
        }
    }
    
    public function resetearFormulario(): void
    {
        $this->plantillaId = null;
        $this->nombrePlantilla = '';
        $this->tipoPropiedad = 'Apartamento';
        $this->condominio_id = null;
        
        $this->cargarPlantillaPorDefecto();
        
        $this->showSuccessMessage = false;
        $this->successMessage = '';
    }
    
    public function cerrarMensajeExito(): void
    {
        $this->showSuccessMessage = false;
        $this->successMessage = '';
    }
    
    public function getEstadisticasProperty(): array
    {
        $totalCampos = 0;
        $camposObligatorios = 0;
        $seccionesPersonalizadas = 0;
        $habitacionesAdicionales = 0;
        $banosAdicionales = 0;
        
        foreach ($this->secciones as $seccion) {
            $campos = $seccion['campos'] ?? [];
            $totalCampos += count($campos);
            
            foreach ($campos as $campo) {
                if (is_array($campo) && ($campo['obligatorio'] ?? false)) {
                    $camposObligatorios++;
                }
            }
            
            if ($seccion['personalizada'] ?? false) {
                $seccionesPersonalizadas++;
            }
            
            if (($seccion['tipo'] ?? '') === 'habitacion_adicional') {
                $habitacionesAdicionales++;
            }
            
            if (($seccion['tipo'] ?? '') === 'bano_adicional') {
                $banosAdicionales++;
            }
        }
        
        return [
            'total_secciones' => count($this->secciones),
            'total_campos' => $totalCampos,
            'campos_obligatorios' => $camposObligatorios,
            'secciones_personalizadas' => $seccionesPersonalizadas,
            'habitaciones_adicionales' => $habitacionesAdicionales,
            'banos_adicionales' => $banosAdicionales,
        ];
    }

    public function render()
    {
        return view('livewire.template-builder', [
            'estadisticas' => $this->estadisticas,
        ]);
    }
}