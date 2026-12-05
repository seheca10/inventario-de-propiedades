<?php

namespace App\Http\Livewire;

use App\Http\Livewire\Traits\AuthorizesInventoryEdits;
use App\Models\Condominio;
use App\Models\Inventario;
use App\Models\InventarioBorrador;
use App\Models\InventarioVehiculo;
use App\Models\InventoryTemplate;
use App\Models\InventoryIncident;
use App\Services\Inventarios\InventarioFormulario;
use App\Services\Inventarios\InventoryIncidentForm;
use App\Services\Inventarios\InventoryIncidentService;
use App\Services\Inventarios\InventoryPropertyResolver;
use App\Support\ApartmentHistory;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Livewire\Component;
use Livewire\WithFileUploads;

/**
 * Diligenciamiento de inventarios en campo (nuevo y edición).
 *
 * Pensado para condiciones de campo: internet intermitente, cortes de luz o un
 * dispositivo que se daña.
 *  - Borrador en el servidor (inventario_borradores): se guarda al cambiar de
 *    paso, al marcar estados, al agregar observaciones y cada 20 s. Se retoma
 *    desde la lista "Inventarios en curso", incluso desde otro dispositivo.
 *  - Respaldo en el dispositivo (localStorage, ver la vista): si se cae la
 *    conexión, el navegador conserva lo digitado y al volver lo reenvía con
 *    restaurarDesdeDispositivo().
 *
 * La estructura, validación y guardado los define InventarioFormulario.
 */
class DiligenciarInventario extends Component
{
    use WithFileUploads, AuthorizesInventoryEdits;

    private const SEGUNDOS_ENTRE_AUTOGUARDADOS = 5;

    public $paso = 1;
    public $inventarioId = null;
    public $borradorId = null;
    public $plantillaId = null;

    // Estado del formulario (ver InventarioFormulario)
    public $inventario = [];
    public $secciones = [];
    public $valores = [];
    public $observaciones = [];

    // Paso 4: residentes y vehículos
    public $residentes = [];
    public $tiene_vehiculos = '';
    public $vehiculos = [];

    public $ultimoGuardado = null;

    // Modal de observaciones
    public $observacionesModal = false;
    public $observacionSeccion = null;
    public $observacionTexto = '';

    // Incidencias (sprint 7): estado por uuid, ver InventoryIncidentForm.
    public $incidencias = [];
    public $incidenciaEditando = null;
    public $incidenciaFoto = null;
    public $observacionImagen = null;

    protected $validationAttributes = [
        'inventario.inventory_type' => 'tipo de inventario',
        'inventario.numero_contrato' => 'número de contrato',
        'inventario.tipo_de_contrato' => 'tipo de contrato',
        'inventario.fmi' => 'FMI',
        'inventario.arrendatario' => 'arrendatario',
        'inventario.numero_identificacion_arrendatario' => 'identificación del arrendatario',
        'inventario.corre_electronico_arrendatario' => 'correo electrónico',
        'inventario.nombre_asesor' => 'asesor',
        'inventario.inmueble' => 'inmueble',
        'inventario.condominio' => 'condominio',
        'inventario.direccion' => 'dirección',
        'inventario.numero_inmueble' => 'número de inmueble',
        'inventario.grouping_type' => 'agrupación',
        'inventario.torre' => 'número de la agrupación',
        'inventario.unit_type' => 'tipo de unidad',
        'inventario.numero_apartamento' => 'número de la unidad',
        'inventario.metros' => 'metros m²',
        'inventario.alcobas' => 'alcobas',
        'inventario.banos' => 'baños',
        'inventario.aires_acondicinados' => 'aires acondicionados',
        'inventario.controles_aires_acondicinados' => 'controles de aire acondicionado',
        'inventario.ventiladores' => 'ventiladores',
        'inventario.numero_de_llaves' => 'número de llaves generales',
        'inventario.numero_de_llaves_depositos' => 'número de llaves de depósitos',
        'inventario.numero_de_llaves_habitaciones' => 'número de llaves de habitaciones',
        'inventario.lectura_medidor_luz' => 'lectura del medidor de luz',
        'inventario.lectura_medidor_agua' => 'lectura del medidor de agua',
        'inventario.lectura_medidor_gas' => 'lectura del medidor de gas',
    ];

    protected $messages = [
        'required' => 'El campo :attribute es obligatorio.',
        'required_with' => 'El campo :attribute es obligatorio.',
        'email' => 'El campo :attribute debe ser un correo válido.',
        'numeric' => 'El campo :attribute debe ser numérico.',
        'integer' => 'El campo :attribute debe ser un número entero.',
        'in' => 'Selecciona una opción válida para :attribute.',
    ];

    public function mount($inventarioId = null, $borrador = null): void
    {
        if ($inventarioId) {
            $this->iniciarEdicion($this->authorizeInventarioEdit($inventarioId));

            return;
        }

        if ($borrador) {
            $this->cargarBorrador($this->borradorPropio($borrador));
        }
    }

    // =========================================================================
    // Navegación
    // =========================================================================

    public function seleccionarPlantilla($plantillaId): void
    {
        if ($this->borradorId) {
            return; // Ya hay un inventario en curso con otra plantilla.
        }

        $plantilla = InventoryTemplate::findOrFail($plantillaId);

        $this->aplicarEstado($this->formulario()->desdePlantilla($plantilla, Auth::user()));
        $this->plantillaId = $plantilla->id;
        $this->paso = 2;

        // Desde aquí el inventario existe como borrador y se puede retomar.
        $this->crearBorrador(null);
    }

    public function irAPaso($paso): void
    {
        $paso = (int) $paso;

        if ($paso < 2 || $paso > 5 || ! $this->borradorId) {
            return;
        }

        if ($paso > 2) {
            $this->autoguardar(true); // guardar antes de validar: lo digitado no se pierde aunque falte algo
            $this->validarHasta($paso - 1);
        }

        // Al llegar a residentes por primera vez, el arrendatario es el primero.
        if ($paso === 4 && empty($this->residentes)) {
            $this->residentes = [$this->formulario()->residenteVacio(
                trim((string) ($this->inventario['arrendatario'] ?? '')),
                InventarioFormulario::normalizarDocumento($this->inventario['numero_identificacion_arrendatario'] ?? ''),
            )];
        }

        $this->paso = $paso;
        $this->autoguardar(true);
    }

    // =========================================================================
    // Residentes y vehículos (paso 4)
    // =========================================================================

    public function agregarResidente(): void
    {
        if (count($this->residentes) < InventarioFormulario::MAX_RESIDENTES) {
            $this->residentes[] = $this->formulario()->residenteVacio();
            $this->autoguardar(true);
        }
    }

    public function quitarResidente($indice): void
    {
        if (isset($this->residentes[$indice]) && count($this->residentes) > 1) {
            unset($this->residentes[$indice]);
            $this->residentes = array_values($this->residentes);
            $this->resetErrorBag();
            $this->autoguardar(true);
        }
    }

    public function agregarVehiculo(): void
    {
        if (count($this->vehiculos) < InventarioFormulario::MAX_VEHICULOS) {
            $this->vehiculos[] = $this->formulario()->vehiculoVacio();
            $this->autoguardar(true);
        }
    }

    public function quitarVehiculo($indice): void
    {
        if (isset($this->vehiculos[$indice])) {
            unset($this->vehiculos[$indice]);
            $this->vehiculos = array_values($this->vehiculos);
            $this->resetErrorBag();

            if (empty($this->vehiculos)) {
                $this->tiene_vehiculos = 'No';
            }

            $this->autoguardar(true);
        }
    }

    public function updatedTieneVehiculos($valor): void
    {
        if ($valor === 'Sí' && empty($this->vehiculos)) {
            $this->vehiculos = [$this->formulario()->vehiculoVacio()];
        }

        $this->resetErrorBag('tiene_vehiculos');
        $this->autoguardar(true);
    }

    /**
     * La placa se guarda en mayúsculas y sin guiones mientras se digita.
     */
    public function updatedVehiculos($valor, $clave): void
    {
        if (str_ends_with((string) $clave, '.placa')) {
            data_set($this->vehiculos, $clave, InventarioVehiculo::normalizarPlaca($valor));
        }
    }

    // =========================================================================
    // Guardado progresivo
    // =========================================================================

    /**
     * Guarda el borrador en el servidor. Lo llama wire:poll cada 20 s (que de
     * paso envía lo digitado en campos diferidos) y cada acción relevante.
     */
    public function autoguardar(bool $forzar = false): void
    {
        if (! $this->borradorId) {
            return;
        }

        $borrador = $this->borradorPropio($this->borradorId);

        if (! $forzar && $borrador->updated_at && $borrador->updated_at->diffInSeconds(now()) < self::SEGUNDOS_ENTRE_AUTOGUARDADOS) {
            return;
        }

        // updated_at explícito: marca el momento del guardado aunque nada haya cambiado.
        $borrador->forceFill(['paso' => $this->paso, 'estado' => $this->estadoActual(), 'updated_at' => now()])->save();
        $this->ultimoGuardado = $borrador->updated_at->toIso8601String();
    }

    public function updatedValores(): void
    {
        $this->sincronizarIncidencias();
        $this->autoguardar();
    }

    public function updatedInventario($valor, $clave): void
    {
        // El tipo de inventario define quién paga por defecto los daños.
        if ($clave === 'inventory_type') {
            $this->sincronizarIncidencias();
        }
    }

    /**
     * Recibe lo que el navegador conservó mientras no había conexión y lo aplica
     * sobre el estado actual. Solo acepta campos que existen en el formulario y
     * valores válidos; lo demás se ignora.
     *
     * @param  array<string, mixed>  $respaldo  ['inventario.arrendatario' => '...', 'valores.s3.puerta' => 'Malo']
     */
    public function restaurarDesdeDispositivo(array $respaldo): void
    {
        if (! $this->borradorId) {
            return;
        }

        $camposPorSeccion = array_column($this->secciones, 'campos', 'key');
        $aplicados = 0;

        foreach ($respaldo as $ruta => $valor) {
            $partes = explode('.', (string) $ruta);
            $valor = is_scalar($valor) ? (string) $valor : null;

            if ($valor === null) {
                continue;
            }

            if (count($partes) === 2 && $partes[0] === 'inventario' && array_key_exists($partes[1], InventarioFormulario::CAMPOS_GENERALES)) {
                $this->inventario[$partes[1]] = mb_substr($valor, 0, 255);
                $aplicados++;
                continue;
            }

            if ($ruta === 'tiene_vehiculos' && in_array($valor, ['Sí', 'No'], true)) {
                $this->tiene_vehiculos = $valor;
                $aplicados++;
                continue;
            }

            // Residentes y vehículos: solo filas que ya existen (agregar filas requiere conexión).
            $camposFila = ['residentes' => ['nombre', 'tipo_documento', 'numero_documento'], 'vehiculos' => ['tipo', 'placa']];

            if (count($partes) === 3 && isset($camposFila[$partes[0]]) && ctype_digit($partes[1])
                && isset($this->{$partes[0]}[(int) $partes[1]]) && in_array($partes[2], $camposFila[$partes[0]], true)) {
                $this->{$partes[0]}[(int) $partes[1]][$partes[2]] = mb_substr($valor, 0, 150);
                $aplicados++;
                continue;
            }

            // Incidencias: solo campos editables de las que ya existen y no están convertidas.
            if (count($partes) === 3 && $partes[0] === 'incidencias' && isset($this->incidencias[$partes[1]])
                && $this->incidencias[$partes[1]]['status'] !== InventoryIncident::STATUS_CONVERTED
                && in_array($partes[2], InventoryIncidentForm::EDITABLE_FIELDS, true)) {
                $this->incidencias[$partes[1]][$partes[2]] = mb_substr($valor, 0, 2000);
                $this->incidencias[$partes[1]]['edited'] = true;
                $aplicados++;
                continue;
            }

            if (count($partes) === 3 && $partes[0] === 'valores' && in_array($partes[2], $camposPorSeccion[$partes[1]] ?? [], true)) {
                $esTexto = in_array($partes[2], InventarioFormulario::CAMPOS_TEXTO, true);

                if ($esTexto || in_array($valor, InventarioFormulario::ESTADOS, true)) {
                    $this->valores[$partes[1]][$partes[2]] = $esTexto ? mb_substr($valor, 0, 255) : $valor;
                    $aplicados++;
                }
            }
        }

        // Los estados restaurados pueden sugerir o retirar incidencias.
        $this->sincronizarIncidencias();
        $this->autoguardar(true);

        if ($aplicados > 0) {
            $this->dispatch('notify', ...['type' => 'success', 'message' => 'Se sincronizaron los cambios hechos sin conexión.']);
        }
    }

    /**
     * Guarda y sale; el inventario queda en "Inventarios en curso".
     */
    public function continuarDespues()
    {
        $this->autoguardar(true);
        session()->flash('success', 'Progreso guardado. Retómalo desde "Diligenciar inventario" → Inventarios en curso.');

        return redirect()->route('inventarios.index');
    }

    public function descartarBorrador($borradorId): void
    {
        $this->borradorPropio($borradorId)->delete();
        $this->dispatch('inventario-respaldo-limpiar', ...['borradorId' => (int) $borradorId]);
    }

    // =========================================================================
    // Observaciones
    // =========================================================================

    public function abrirObservacion($seccionKey = null): void
    {
        $this->observacionSeccion = $seccionKey ?: null;
        $this->observacionTexto = '';
        $this->observacionImagen = null;
        $this->resetErrorBag(['observacionTexto', 'observacionImagen']);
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
        $this->validate([
            'observacionTexto' => 'required|string|max:2000',
            'observacionImagen' => 'nullable|image|max:8192',
        ], [
            'observacionTexto.required' => 'Describe la novedad encontrada.',
            'observacionImagen.image' => 'La evidencia debe ser una imagen.',
            'observacionImagen.max' => 'La imagen no puede superar 8 MB.',
        ]);

        $titulos = array_column($this->secciones, 'titulo', 'key');
        $seccion = isset($titulos[$this->observacionSeccion]) ? $this->observacionSeccion : null;

        $this->observaciones[] = [
            'id' => null,
            'origen' => $seccion ? 'propiedad' : 'inventario',
            'seccion' => $seccion,
            'seccion_titulo' => $seccion ? $titulos[$seccion] : 'General',
            'texto' => trim($this->observacionTexto),
            'imagen' => $this->observacionImagen ? $this->observacionImagen->store('observaciones', 'public') : null,
            'registrada' => now()->format('Y-m-d H:i'),
        ];

        $this->cerrarObservacionesModal();
        $this->autoguardar(true);
        $this->dispatch('notify', ...['type' => 'success', 'message' => 'Observación agregada.']);
    }

    public function eliminarObservacion($indice): void
    {
        if (isset($this->observaciones[$indice])) {
            unset($this->observaciones[$indice]);
            $this->observaciones = array_values($this->observaciones);
            $this->autoguardar(true);
        }
    }

    // =========================================================================
    // Incidencias
    // =========================================================================

    /**
     * El inspector reporta un daño en un ítem (o en la sección, sin ítem),
     * con cualquier estado. Si el ítem ya tiene una incidencia, se abre esa.
     */
    public function reportarDano($seccionKey, $itemKey = null): void
    {
        $seccion = collect($this->secciones)->firstWhere('key', $seccionKey);
        $itemKey = $itemKey ?: null;

        if (! $seccion || ($itemKey !== null && ! in_array($itemKey, $seccion['campos'], true))) {
            return;
        }

        foreach ($this->incidencias as $uuid => $incidencia) {
            if ($itemKey !== null && $incidencia['section_key'] === $seccionKey && $incidencia['item_key'] === $itemKey) {
                $this->editarIncidencia($uuid);

                return;
            }
        }

        $nueva = $this->incidentForm()->empty(
            $seccion,
            $itemKey,
            InventoryIncident::ORIGIN_MANUAL,
            InventoryIncidentForm::defaultCostBearer($this->estadoActual()),
            $itemKey ? ($this->valores[$seccionKey][$itemKey] ?? null) : null,
        );
        $this->incidencias[$nueva['uuid']] = $nueva;
        $this->editarIncidencia($nueva['uuid']);
        $this->autoguardar(true);
    }

    public function editarIncidencia($uuid): void
    {
        if (isset($this->incidencias[$uuid]) && $this->incidencias[$uuid]['status'] !== InventoryIncident::STATUS_CONVERTED) {
            $this->incidenciaEditando = $uuid;
            $this->incidenciaFoto = null;
            $this->resetErrorBag('incidenciaFoto');
        }
    }

    public function cerrarIncidencia(): void
    {
        $this->incidenciaEditando = null;
        $this->incidenciaFoto = null;
        $this->autoguardar(true);
    }

    /** Solo las reportadas a mano; una sugerida se descarta con motivo en el resumen. */
    public function quitarIncidencia($uuid): void
    {
        $incidencia = $this->incidencias[$uuid] ?? null;

        if ($incidencia && $incidencia['origin'] === InventoryIncident::ORIGIN_MANUAL && $incidencia['status'] !== InventoryIncident::STATUS_CONVERTED) {
            unset($this->incidencias[$uuid]);
            $this->incidenciaEditando = null;
            $this->autoguardar(true);
        }
    }

    public function updatedIncidencias($valor, $clave): void
    {
        [$uuid, $campo] = array_pad(explode('.', (string) $clave, 2), 2, null);

        if (! isset($this->incidencias[$uuid]) || ! in_array($campo, InventoryIncidentForm::EDITABLE_FIELDS, true)) {
            return;
        }

        $this->incidencias[$uuid]['edited'] = true;

        // Al cambiar la categoría, el tipo de daño anterior deja de aplicar.
        if ($campo === 'category') {
            $tipos = config("pqrs.categories.{$valor}", []);
            if (! in_array($this->incidencias[$uuid]['issue_type'], $tipos, true)) {
                $this->incidencias[$uuid]['issue_type'] = '';
            }
        }

        $this->autoguardar();
    }

    /** La foto se sube apenas se elige (requiere conexión, como las de las observaciones). */
    public function updatedIncidenciaFoto(): void
    {
        $uuid = $this->incidenciaEditando;

        if (! isset($this->incidencias[$uuid])) {
            $this->incidenciaFoto = null;

            return;
        }

        $this->validate(['incidenciaFoto' => 'image|max:8192'], [
            'incidenciaFoto.image' => 'La evidencia debe ser una imagen.',
            'incidenciaFoto.max' => 'La imagen no puede superar 8 MB.',
        ]);

        if (count($this->incidencias[$uuid]['photos']) < InventoryIncidentForm::MAX_PHOTOS) {
            $this->incidencias[$uuid]['photos'][] = $this->incidenciaFoto->store('inventarios/incidencias', 'public');
            $this->incidencias[$uuid]['edited'] = true;
        }

        $this->incidenciaFoto = null;
        $this->autoguardar(true);
    }

    public function quitarFotoIncidencia($uuid, $indice): void
    {
        if (isset($this->incidencias[$uuid]['photos'][$indice])) {
            unset($this->incidencias[$uuid]['photos'][$indice]);
            $this->incidencias[$uuid]['photos'] = array_values($this->incidencias[$uuid]['photos']);
            $this->autoguardar(true);
        }
    }

    /** Quien diligencia sin el permiso ve las incidencias, pero no las convierte ni las descarta. */
    public function puedeDecidirIncidencias(): bool
    {
        return (bool) Auth::user()?->can('inventories.incidents');
    }

    private function sincronizarIncidencias(): void
    {
        $this->incidencias = $this->incidentForm()->syncSuggestions($this->estadoActual());
    }

    /** Sin permiso, todo lo que no estaba decidido queda pendiente ("decidir después"). */
    private function normalizarIncidencias(): void
    {
        if ($this->puedeDecidirIncidencias()) {
            return;
        }

        foreach ($this->incidencias as $uuid => $incidencia) {
            if ($incidencia['status'] === InventoryIncident::STATUS_PENDING) {
                $this->incidencias[$uuid]['decision'] = InventoryIncidentForm::DECISION_LATER;
            }
            if ($incidencia['status'] === InventoryIncident::STATUS_DISMISSED) {
                $this->incidencias[$uuid]['decision'] = InventoryIncidentForm::DECISION_DISMISS;
            }
        }
    }

    private function incidentForm(): InventoryIncidentForm
    {
        return app(InventoryIncidentForm::class);
    }

    public function tieneEstadosMalos(): bool
    {
        foreach ($this->valores as $campos) {
            if (in_array('Malo', $campos, true)) {
                return true;
            }
        }

        return false;
    }

    // =========================================================================
    // Guardado final
    // =========================================================================

    public function guardarInventario()
    {
        // Autorizar antes de validar: quien no puede editar recibe 403, no los
        // errores de validación de un inventario ajeno.
        $existente = $this->inventarioId ? $this->authorizeInventarioEdit($this->inventarioId) : null;

        $this->normalizarOcupacion();
        $this->autoguardar(true);

        // Si algo falta, el formulario vuelve al paso donde está el error.
        $this->normalizarIncidencias();
        $this->validarHasta(5);

        $inventario = $this->formulario()->guardar($this->estadoActual(), Auth::user(), $existente, $this->plantillaId);

        if ($this->borradorId) {
            $this->borradorPropio($this->borradorId)->delete();
        }

        $vinculo = $this->vincularInmueble($inventario);
        $vinculo .= $this->convertirIncidencias($inventario);

        $this->dispatch('inventario-respaldo-limpiar', ...['borradorId' => (int) $this->borradorId]);
        session()->flash('success', ($existente
            ? 'Inventario actualizado correctamente.'
            : 'Inventario guardado. Ya puedes generar el documento para firmas.') . $vinculo);

        return redirect()->route('inventarios.index')->with('inventario_guardado', $inventario->id);
    }

    /**
     * Crea los PQRS de las incidencias marcadas "Crear PQRS". Va después de
     * guardar: si una falla, queda pendiente en la bandeja y se avisa.
     */
    private function convertirIncidencias(Inventario $inventario): string
    {
        if (! $this->puedeDecidirIncidencias()) {
            return '';
        }

        $marcadas = collect($this->incidencias)
            ->filter(fn ($i) => $i['status'] === InventoryIncident::STATUS_PENDING && ($i['decision'] ?? null) === InventoryIncidentForm::DECISION_CONVERT)
            ->keys()
            ->all();

        $resultado = app(InventoryIncidentService::class)->convertMarked($inventario, $marcadas, Auth::user());
        $texto = '';

        if ($resultado['tickets'] !== []) {
            $radicados = collect($resultado['tickets'])->pluck('ticket_number')->implode(', ');
            $texto .= count($resultado['tickets']) === 1 ? " Se creó el PQRS {$radicados}." : " Se crearon los PQRS {$radicados}.";
        }

        if ($resultado['failed'] !== []) {
            $texto .= ' No se pudo crear el PQRS de: ' . implode('; ', $resultado['failed']) . '. Quedó pendiente en las incidencias del inventario.';
        }

        return $texto;
    }

    /**
     * Vincula el inventario con su inmueble del módulo PQRS. Va después de
     * guardar: si falla, el inventario ya quedó guardado y solo se reporta.
     * Devuelve el texto que se agrega al mensaje de éxito.
     */
    private function vincularInmueble(Inventario $inventario): string
    {
        try {
            $resultado = app(InventoryPropertyResolver::class)->linkOnSave($inventario);
        } catch (\Throwable $e) {
            report($e);

            return '';
        }

        return match ($resultado) {
            InventoryPropertyResolver::LINKED => ' Quedó vinculado a su inmueble en PQRS.',
            InventoryPropertyResolver::CONFLICT => ' Ojo: la dirección coincide con un inmueble, pero el arrendatario está registrado en otro. Revisa los datos antes de vincularlo.',
            default => '',
        };
    }

    public function render()
    {
        return view('livewire.diligenciar-inventario', [
            'plantillasDisponibles' => (int) $this->paso === 1 ? InventoryTemplate::with('condominio')->orderBy('nombre')->get() : collect(),
            'borradores' => (int) $this->paso === 1
                ? InventarioBorrador::where('user_id', Auth::id())->whereNull('inventario_id')->latest('updated_at')->get()
                : collect(),
            'condominios' => (int) $this->paso === 2 ? Condominio::orderBy('nombre')->get(['id', 'nombre']) : collect(),
            'antecedentes' => (int) $this->paso === 3 ? $this->antecedentesInmueble() : null,
        ]);
    }

    /**
     * Antecedentes del inmueble para la inspección (sprint 7): tickets desde el
     * último inventario y, por ítem, qué pasó con el daño reportado antes.
     */
    private function antecedentesInmueble(): ?array
    {
        $direccion = new Inventario(array_intersect_key($this->inventario, array_flip(['condominio', 'grouping_type', 'torre', 'unit_type', 'numero_apartamento'])));
        $apartment = app(InventoryPropertyResolver::class)->findApartment($direccion);

        return $apartment ? ApartmentHistory::forNextInventory($apartment, $this->inventarioId) : null;
    }

    // =========================================================================
    // Internos
    // =========================================================================

    private function iniciarEdicion(Inventario $inventario): void
    {
        $this->inventarioId = $inventario->id;
        $this->plantillaId = $inventario->plantilla_id;

        // Si quedó una edición a medias de este mismo usuario, se retoma.
        $borrador = InventarioBorrador::where('user_id', Auth::id())->where('inventario_id', $inventario->id)->latest('updated_at')->first();

        if ($borrador) {
            $this->cargarBorrador($borrador);

            return;
        }

        $this->aplicarEstado($this->formulario()->desdeInventario($inventario));
        $this->paso = 2;
        $this->crearBorrador($inventario->id);
    }

    private function crearBorrador(?int $inventarioId): void
    {
        $this->borradorId = InventarioBorrador::create([
            'user_id' => Auth::id(),
            'inventario_id' => $inventarioId,
            'plantilla_id' => $this->plantillaId,
            'paso' => $this->paso,
            'estado' => $this->estadoActual(),
        ])->id;

        $this->ultimoGuardado = now()->toIso8601String();
    }

    private function cargarBorrador(InventarioBorrador $borrador): void
    {
        $this->borradorId = $borrador->id;
        $this->inventarioId = $borrador->inventario_id ?: $this->inventarioId;
        $this->plantillaId = $borrador->plantilla_id;
        $this->paso = max(2, (int) $borrador->paso);
        $this->ultimoGuardado = $borrador->updated_at?->toIso8601String();
        $this->aplicarEstado($borrador->estado);
    }

    private function borradorPropio($borradorId): InventarioBorrador
    {
        return InventarioBorrador::where('user_id', Auth::id())->findOrFail((int) $borradorId);
    }

    private function aplicarEstado(array $estado): void
    {
        // Los borradores anteriores no traen los campos nuevos (tipo, agrupación, unidad).
        $this->inventario = array_merge(InventarioFormulario::CAMPOS_GENERALES, $estado['inventario'] ?? []);
        $this->secciones = $estado['secciones'] ?? [];
        $this->valores = $estado['valores'] ?? [];
        $this->observaciones = $estado['observaciones'] ?? [];
        // Los borradores creados antes del paso 4 no traen estas claves.
        $this->residentes = $estado['residentes'] ?? [];
        $this->tiene_vehiculos = $estado['tiene_vehiculos'] ?? '';
        $this->vehiculos = $estado['vehiculos'] ?? [];
        $this->incidencias = $estado['incidencias'] ?? [];
    }

    private function estadoActual(): array
    {
        return [
            'inventario' => $this->inventario,
            'secciones' => $this->secciones,
            'valores' => $this->valores,
            'observaciones' => $this->observaciones,
            'residentes' => $this->residentes,
            'tiene_vehiculos' => $this->tiene_vehiculos,
            'vehiculos' => $this->vehiculos,
            'incidencias' => $this->incidencias,
        ];
    }

    /**
     * Valida los pasos 2..$hasta en orden. Si uno falla, el formulario se ubica
     * en ese paso para que los errores queden a la vista.
     */
    private function validarHasta(int $hasta): void
    {
        $formulario = $this->formulario();
        $pasos = [
            2 => fn () => [$formulario->reglasGenerales(), []],
            3 => fn () => $formulario->reglasInspeccion($this->estadoActual()),
            4 => fn () => $formulario->reglasOcupacion($this->estadoActual()),
            5 => fn () => $this->incidentForm()->rules($this->estadoActual()),
        ];

        foreach ($pasos as $paso => $reglas) {
            if ($paso > $hasta) {
                break;
            }

            [$reglasPaso, $mensajes] = $reglas();

            if ($reglasPaso === []) {
                continue; // p. ej. un inventario sin incidencias
            }

            try {
                $this->validate($reglasPaso, $mensajes);
            } catch (ValidationException $e) {
                $this->paso = $paso;
                throw $e;
            }
        }
    }

    /**
     * Placas y documentos en formato canónico antes de validar y guardar.
     */
    private function normalizarOcupacion(): void
    {
        foreach ($this->residentes as $i => $residente) {
            $this->residentes[$i]['nombre'] = trim((string) ($residente['nombre'] ?? ''));
            $this->residentes[$i]['numero_documento'] = InventarioFormulario::normalizarDocumento($residente['numero_documento'] ?? '');
        }

        foreach ($this->vehiculos as $i => $vehiculo) {
            $this->vehiculos[$i]['placa'] = InventarioVehiculo::normalizarPlaca($vehiculo['placa'] ?? '');
        }
    }

    private function formulario(): InventarioFormulario
    {
        return app(InventarioFormulario::class);
    }
}
