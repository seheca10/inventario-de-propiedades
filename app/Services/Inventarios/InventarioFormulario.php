<?php

namespace App\Services\Inventarios;

use App\Models\BanoAdicional;
use App\Models\Habitacion;
use App\Models\Inventario;
use App\Models\InventarioResidente;
use App\Models\InventarioSeccionExtra;
use App\Models\InventarioVehiculo;
use App\Models\InventoryTemplate;
use App\Models\ObservacionAdicional;
use App\Models\ObservacionAdicionalHabitacion;
use App\Models\Propiedad;
use App\Models\User;
use App\Services\SeccionFields;
use App\Support\UnitAddress;
use Illuminate\Support\Facades\DB;

/**
 * Estado y persistencia del formulario de inventario (crear y editar).
 *
 * El estado del formulario es un array serializable (se guarda tal cual como
 * borrador):
 *
 *   [
 *     'inventario'    => [campo => valor, ...]                     // datos generales
 *     'secciones'     => [[key, tipo, titulo, campos[], record_id], ...]
 *     'valores'       => [seccionKey => [campo => 'Bueno'|...], ...]
 *     'observaciones' => [[id, seccion, seccion_titulo, texto, imagen], ...]
 *     'residentes'      => [[id, nombre, tipo_documento, numero_documento], ...]
 *     'tiene_vehiculos' => 'Sí' | 'No' | ''                       // '' = sin responder
 *     'vehiculos'       => [[id, tipo, placa], ...]
 *     'incidencias'     => [uuid => [...], ...]                    // ver InventoryIncidentForm
 *   ]
 *
 * Los valores van POR SECCIÓN. Antes se indexaban solo por nombre de campo, así
 * que todas las habitaciones y baños adicionales compartían "puerta", "pisos"...
 * y quedaban guardados con los mismos estados.
 *
 * Almacenamiento (compatible con los datos de v1):
 *  - entrada, hall, cocina, alcoba y baño principal → columnas de `propiedads`
 *  - habitación adicional → una fila de `habitacions`
 *  - baño adicional → una fila de `bano_adicionals`
 *  - cualquier otra sección (balcón, patio, estudio, o una principal repetida)
 *    → `inventario_secciones_extra` (JSON)
 *  - residentes y vehículos (último paso) → `inventario_residentes` e
 *    `inventario_vehiculos`. Los inventarios v1 no tienen filas ahí.
 */
class InventarioFormulario
{
    public const ESTADOS = ['Bueno', 'Regular', 'Malo', 'N/A'];

    /** Campos de inspección que son texto libre y no un estado. */
    public const CAMPOS_TEXTO = ['tipo_material_persianas'];

    public const TIPOS_PRINCIPALES = ['entrada', 'hall', 'cocina', 'alcoba_principal', 'bano_principal'];

    public const MAX_RESIDENTES = 20;

    public const MAX_VEHICULOS = 10;

    /** Datos generales del inventario con su valor por defecto. */
    public const CAMPOS_GENERALES = [
        // Entrega (move_in) o recepción (move_out). Vacío en uno nuevo: el agente lo elige.
        'inventory_type' => '',
        'tipo_de_propiedad' => '',
        'fecha' => '',
        'condominio' => '',
        'numero_contrato' => '',
        'tipo_de_contrato' => 'Arrendamiento',
        'fmi' => '',
        'arrendatario' => '',
        'numero_identificacion_arrendatario' => '',
        'corre_electronico_arrendatario' => '',
        'nombre_asesor' => '',
        'direccion' => 'Anillo Vial Km 12 / Anillo vial Km 8',
        'inmueble' => '',
        'numero_inmueble' => '',
        // Dirección de la unidad (UnitAddress): agrupación ("" = sin agrupación) + unidad.
        'grouping_type' => 'tower',
        'torre' => '',
        'unit_type' => 'apartment',
        'numero_apartamento' => '',
        'metros' => '',
        'alcobas' => '',
        'banos' => '',
        'garaje' => 'No',
        'deposito' => 'No',
        'patio' => 'No',
        'jardin' => 'No',
        'sala_de_tv' => 'No',
        'alcoba_de_servicio' => 'No',
        'bano_de_servicio' => 'No',
        'calentador_de_agua' => 'No',
        'calentador_de_gas' => 'No',
        'aires_acondicinados' => '',
        'controles_aires_acondicinados' => '',
        'ventiladores' => '',
        'numero_de_llaves' => '',
        'numero_de_llaves_depositos' => '',
        'numero_de_llaves_habitaciones' => '',
        'lectura_medidor_luz' => '',
        'lectura_medidor_agua' => '',
        'lectura_medidor_gas' => '',
    ];

    private const CAMPOS_SI_NO = [
        'garaje', 'deposito', 'patio', 'jardin', 'sala_de_tv', 'alcoba_de_servicio',
        'bano_de_servicio', 'calentador_de_agua', 'calentador_de_gas',
    ];

    private const CAMPOS_ENTEROS = [
        'alcobas', 'banos', 'aires_acondicinados', 'controles_aires_acondicinados', 'ventiladores',
        'numero_de_llaves', 'numero_de_llaves_depositos', 'numero_de_llaves_habitaciones',
    ];

    // =========================================================================
    // Estado inicial
    // =========================================================================

    /**
     * Formulario nuevo a partir de una plantilla: secciones en el orden de la
     * plantilla y estados por defecto definidos en ella.
     */
    public function desdePlantilla(InventoryTemplate $plantilla, User $user): array
    {
        $secciones = [];
        $valores = [];

        $porArea = $plantilla->items()->orderBy('orden')->orderBy('id')->get()
            ->groupBy(fn ($item) => $item->orden . '|' . $item->area_nombre);

        foreach ($porArea->values() as $indice => $items) {
            $key = 's' . $indice;
            $campos = $items->pluck('campo')->unique()->values()->all();

            $secciones[] = [
                'key' => $key,
                'tipo' => $this->inferirTipo($campos),
                'titulo' => $items->first()->area_nombre,
                'campos' => $campos,
                'record_id' => null,
            ];

            foreach ($items as $item) {
                $valores[$key][$item->campo] = in_array($item->campo, self::CAMPOS_TEXTO, true)
                    ? ''
                    : ($item->valor_predeterminado ?: 'Bueno');
            }
        }

        return [
            'inventario' => array_merge(self::CAMPOS_GENERALES, [
                'tipo_de_propiedad' => $plantilla->tipo_de_propiedad,
                'fecha' => now()->toDateString(),
                'nombre_asesor' => $user->name,
                'alcobas' => (string) ($plantilla->numero_habitaciones ?? ''),
                'banos' => (string) ($plantilla->numero_banos ?? ''),
            ]),
            'secciones' => $secciones,
            'valores' => $valores,
            'observaciones' => [],
            'residentes' => [],
            'tiene_vehiculos' => '',
            'vehiculos' => [],
            'incidencias' => [],
        ];
    }

    /**
     * Formulario de edición a partir de un inventario guardado (v2 o v1).
     * No depende de la plantilla: reconstruye las secciones desde lo guardado.
     */
    public function desdeInventario(Inventario $inventario): array
    {
        $inventario->loadMissing(['propiedad.habitaciones', 'propiedad.banosAdicionales', 'seccionesExtra', 'observaciones', 'residentes', 'vehiculos']);
        $propiedad = $inventario->propiedad;
        $labels = SeccionFields::getSeccionesDisponibles();

        $secciones = [];
        $valores = [];
        $orden = 0;

        $agregar = function (string $key, string $tipo, string $titulo, array $campos, $registro, ?int $recordId) use (&$secciones, &$valores) {
            $secciones[] = compact('key', 'tipo', 'titulo', 'campos') + ['record_id' => $recordId];

            foreach ($campos as $campo) {
                $valor = is_array($registro) ? ($registro[$campo] ?? null) : $registro?->getAttribute($campo);
                $valores[$key][$campo] = $this->normalizarEstado($campo, $valor);
            }
        };

        // Las 5 secciones principales siempre se muestran. Un inventario v1 que quedó
        // sin inspección (sin propiedad) se completa desde aquí con estados por defecto.
        foreach (self::TIPOS_PRINCIPALES as $tipo) {
            $agregar($tipo, $tipo, $labels[$tipo], $this->camposDe($tipo), $propiedad ?? $this->estadosPorDefecto($tipo), null);
        }

        if ($propiedad) {

            foreach ($propiedad->habitaciones as $i => $habitacion) {
                $titulo = $habitacion->nombre ?: "{$labels['habitacion_adicional']} " . ($i + 1);
                $agregar("hab_{$habitacion->id}", 'habitacion_adicional', $titulo, $this->camposDe('habitacion_adicional'), $habitacion, $habitacion->id);
            }

            foreach ($propiedad->banosAdicionales as $i => $bano) {
                $titulo = $bano->nombre ?: "{$labels['bano_adicional']} " . ($i + 1);
                $agregar("bano_{$bano->id}", 'bano_adicional', $titulo, $this->camposDe('bano_adicional'), $bano, $bano->id);
            }
        }

        foreach ($inventario->seccionesExtra as $extra) {
            $agregar("extra_{$extra->id}", $extra->tipo, $extra->titulo, array_keys($extra->valores ?? []), $extra->valores ?? [], $extra->id);
        }

        $datos = [];
        foreach (self::CAMPOS_GENERALES as $campo => $defecto) {
            $datos[$campo] = $this->normalizarGeneral($campo, $inventario->getAttribute($campo), $defecto);
        }
        // Sin agrupación se guarda como nulo: no se reemplaza por el valor por defecto.
        $datos['grouping_type'] = (string) $inventario->grouping_type;
        $datos['fecha'] = $inventario->fecha ? substr((string) $inventario->fecha, 0, 10) : now()->toDateString();

        return [
            'inventario' => $datos,
            'secciones' => $secciones,
            'valores' => $valores,
            'observaciones' => $this->observacionesDe($inventario, $secciones),
            'residentes' => $inventario->residentes
                ->map(fn ($r) => ['id' => $r->id, 'nombre' => $r->nombre, 'tipo_documento' => $r->tipo_documento, 'numero_documento' => $r->numero_documento])
                ->all(),
            // Sin residentes = inventario anterior a esta sección: la pregunta queda sin responder.
            'tiene_vehiculos' => $inventario->vehiculos->isNotEmpty() ? 'Sí' : ($inventario->residentes->isNotEmpty() ? 'No' : ''),
            'vehiculos' => $inventario->vehiculos
                ->map(fn ($v) => ['id' => $v->id, 'tipo' => $v->tipo, 'placa' => $v->placa])
                ->all(),
            'incidencias' => app(InventoryIncidentForm::class)->fromInventario($inventario),
        ];
    }

    /**
     * Fila vacía de residente. El primero se precarga con el arrendatario.
     */
    public function residenteVacio(string $nombre = '', string $documento = ''): array
    {
        return ['id' => null, 'nombre' => $nombre, 'tipo_documento' => 'CC', 'numero_documento' => $documento];
    }

    public function vehiculoVacio(): array
    {
        return ['id' => null, 'tipo' => 'Carro', 'placa' => ''];
    }

    // =========================================================================
    // Validación
    // =========================================================================

    /**
     * Reglas de los datos generales (paso 2).
     *
     * @return array<string, string>
     */
    public function reglasGenerales(): array
    {
        $reglas = [
            'inventario.inventory_type' => 'required|in:' . implode(',', array_keys(Inventario::TYPES)),
            'inventario.fecha' => 'required|date',
            'inventario.tipo_de_propiedad' => 'required|string|max:100',
            'inventario.numero_contrato' => 'required|string|max:100',
            'inventario.tipo_de_contrato' => 'required|string|max:100',
            'inventario.fmi' => 'required|string|max:100',
            'inventario.arrendatario' => 'required|string|min:3|max:255',
            'inventario.numero_identificacion_arrendatario' => 'required|string|max:50',
            'inventario.corre_electronico_arrendatario' => 'required|email|max:255',
            'inventario.nombre_asesor' => 'required|string|max:255',
            'inventario.inmueble' => 'required|string|max:150',
            'inventario.condominio' => 'required|string|max:150',
            'inventario.direccion' => 'required|string|max:255',
            'inventario.numero_inmueble' => 'required|string|max:100',
            'inventario.grouping_type' => 'nullable|in:' . implode(',', array_keys(UnitAddress::GROUPING_TYPES)),
            'inventario.torre' => 'required_with:inventario.grouping_type|nullable|string|max:50',
            'inventario.unit_type' => 'required|in:' . implode(',', array_keys(UnitAddress::UNIT_TYPES)),
            'inventario.numero_apartamento' => 'required|string|max:50',
            'inventario.metros' => 'required|numeric|min:0',
            'inventario.lectura_medidor_luz' => 'required|numeric|min:0',
            'inventario.lectura_medidor_agua' => 'required|numeric|min:0',
            'inventario.lectura_medidor_gas' => 'required|numeric|min:0',
        ];

        foreach (self::CAMPOS_SI_NO as $campo) {
            $reglas["inventario.{$campo}"] = 'required|in:Sí,No';
        }

        foreach (self::CAMPOS_ENTEROS as $campo) {
            $reglas["inventario.{$campo}"] = 'required|integer|min:0';
        }

        return $reglas;
    }

    /**
     * Reglas de inspección (paso 3), una por campo de cada sección.
     *
     * @return array{0: array<string, string>, 1: array<string, string>}
     */
    public function reglasInspeccion(array $estado): array
    {
        $reglas = [];
        $mensajes = [];

        foreach ($estado['secciones'] as $seccion) {
            foreach ($seccion['campos'] as $campo) {
                $ruta = "valores.{$seccion['key']}.{$campo}";
                $etiqueta = SeccionFields::formatNombreCampo($campo) . ' (' . $seccion['titulo'] . ')';

                if (in_array($campo, self::CAMPOS_TEXTO, true)) {
                    $reglas[$ruta] = 'nullable|string|max:255';
                    continue;
                }

                $reglas[$ruta] = 'required|in:' . implode(',', self::ESTADOS);
                $mensajes["{$ruta}.required"] = "Evalúa el estado de «{$etiqueta}».";
                $mensajes["{$ruta}.in"] = "El estado de «{$etiqueta}» no es válido.";
            }
        }

        return [$reglas, $mensajes];
    }

    /**
     * Reglas de residentes y vehículos (paso 4). Obligatorio: al menos un
     * residente con nombre y documento, y responder si tienen vehículo; si la
     * respuesta es "Sí", al menos una placa.
     *
     * @return array{0: array<string, mixed>, 1: array<string, string>}
     */
    public function reglasOcupacion(array $estado): array
    {
        $reglas = [
            'residentes' => 'required|array|min:1|max:' . self::MAX_RESIDENTES,
            'tiene_vehiculos' => 'required|in:Sí,No',
        ];
        $mensajes = [
            'residentes.required' => 'Registra al menos un residente.',
            'residentes.min' => 'Registra al menos un residente.',
            'residentes.max' => 'Máximo ' . self::MAX_RESIDENTES . ' residentes.',
            'tiene_vehiculos.required' => 'Indica si los residentes tienen vehículo.',
            'tiene_vehiculos.in' => 'Indica si los residentes tienen vehículo.',
        ];

        foreach (array_keys($estado['residentes'] ?? []) as $i) {
            $n = $i + 1;
            $reglas["residentes.{$i}.nombre"] = 'required|string|min:3|max:150';
            $reglas["residentes.{$i}.tipo_documento"] = 'required|in:' . implode(',', array_keys(InventarioResidente::TIPOS_DOCUMENTO));
            $reglas["residentes.{$i}.numero_documento"] = 'required|string|min:3|max:30|distinct:ignore_case';
            $mensajes["residentes.{$i}.nombre.required"] = "Residente {$n}: escribe el nombre completo.";
            $mensajes["residentes.{$i}.nombre.min"] = "Residente {$n}: el nombre es muy corto.";
            $mensajes["residentes.{$i}.nombre.max"] = "Residente {$n}: el nombre es muy largo.";
            $mensajes["residentes.{$i}.tipo_documento.required"] = "Residente {$n}: selecciona el tipo de documento.";
            $mensajes["residentes.{$i}.tipo_documento.in"] = "Residente {$n}: selecciona el tipo de documento.";
            $mensajes["residentes.{$i}.numero_documento.required"] = "Residente {$n}: escribe el número de documento.";
            $mensajes["residentes.{$i}.numero_documento.min"] = "Residente {$n}: el documento es muy corto.";
            $mensajes["residentes.{$i}.numero_documento.max"] = "Residente {$n}: el documento es muy largo.";
            $mensajes["residentes.{$i}.numero_documento.distinct"] = "Residente {$n}: ese documento ya está en otro residente.";
        }

        if (($estado['tiene_vehiculos'] ?? '') === 'Sí') {
            $reglas['vehiculos'] = 'required|array|min:1|max:' . self::MAX_VEHICULOS;
            $mensajes['vehiculos.required'] = 'Registra la placa de al menos un vehículo.';
            $mensajes['vehiculos.min'] = 'Registra la placa de al menos un vehículo.';
            $mensajes['vehiculos.max'] = 'Máximo ' . self::MAX_VEHICULOS . ' vehículos.';

            foreach (array_keys($estado['vehiculos'] ?? []) as $i) {
                $n = $i + 1;
                $reglas["vehiculos.{$i}.tipo"] = 'required|in:' . implode(',', InventarioVehiculo::TIPOS);
                // Placas colombianas: ABC123 (carro) o ABC12D (moto); 5 a 7 caracteres por placas especiales.
                $reglas["vehiculos.{$i}.placa"] = ['required', 'string', 'regex:/^[A-Z0-9]{5,7}$/', 'distinct'];
                $mensajes["vehiculos.{$i}.tipo.required"] = "Vehículo {$n}: selecciona el tipo.";
                $mensajes["vehiculos.{$i}.tipo.in"] = "Vehículo {$n}: selecciona el tipo.";
                $mensajes["vehiculos.{$i}.placa.required"] = "Vehículo {$n}: escribe la placa.";
                $mensajes["vehiculos.{$i}.placa.regex"] = "Vehículo {$n}: la placa debe tener de 5 a 7 letras o números (ej. ABC123).";
                $mensajes["vehiculos.{$i}.placa.distinct"] = "Vehículo {$n}: esa placa está repetida.";
            }
        }

        return [$reglas, $mensajes];
    }

    // =========================================================================
    // Persistencia
    // =========================================================================

    /**
     * Guarda el formulario completo en una transacción: crea el inventario o
     * actualiza el existente (sincronizando habitaciones, baños, secciones extra
     * y observaciones). Si algo falla, no queda nada a medias.
     */
    public function guardar(array $estado, User $user, ?Inventario $inventario = null, ?int $plantillaId = null): Inventario
    {
        return DB::transaction(function () use ($estado, $user, $inventario, $plantillaId) {
            $datosGenerales = array_intersect_key($estado['inventario'], self::CAMPOS_GENERALES);

            // Un estado sin tipo (borradores anteriores) conserva el valor guardado o "entrega".
            if (! array_key_exists($datosGenerales['inventory_type'] ?? '', Inventario::TYPES)) {
                unset($datosGenerales['inventory_type']);
            }
            $datosGenerales = array_merge($datosGenerales, $this->direccionUnidad($estado['inventario']));

            if ($inventario === null) {
                $inventario = new Inventario();
                $inventario->forceFill([
                    'user_id' => $user->id,
                    'plantilla_id' => $plantillaId,
                    'estado' => 0, // 0 = sin firmar; la firma lo pasa a 1
                ]);
            }

            $inventario->forceFill($datosGenerales)->save();

            $propiedad = $inventario->propiedad ?: new Propiedad();
            $propiedad->forceFill(['inventario_id' => $inventario->id] + $this->columnasPrincipales($estado));
            $propiedad->save();

            $this->sincronizarHabitaciones($estado, $propiedad);
            $this->sincronizarBanos($estado, $propiedad);
            $this->sincronizarExtras($estado, $inventario);
            $this->sincronizarObservaciones($estado, $inventario, $propiedad);
            $this->sincronizarResidentes($estado, $inventario);
            $this->sincronizarVehiculos($estado, $inventario);
            app(InventoryIncidentForm::class)->persist($estado, $inventario, $user);

            return $inventario->fresh();
        });
    }

    // =========================================================================
    // Internos
    // =========================================================================

    /**
     * Agrupación + unidad listas para guardar. Los borradores anteriores a la
     * dirección generalizada no traen grouping_type: si hay torre, es "Torre".
     */
    private function direccionUnidad(array $datos): array
    {
        $agrupacion = array_key_exists('grouping_type', $datos)
            ? (string) $datos['grouping_type']
            : (filled($datos['torre'] ?? null) ? UnitAddress::GROUPING_TOWER : '');

        if (! array_key_exists($agrupacion, UnitAddress::GROUPING_TYPES)) {
            $agrupacion = '';
        }

        $unidad = (string) ($datos['unit_type'] ?? '');

        return [
            'grouping_type' => $agrupacion === '' ? null : $agrupacion,
            // La columna `torre` no admite nulos: sin agrupación queda vacía.
            'torre' => $agrupacion === '' ? '' : trim((string) ($datos['torre'] ?? '')),
            'unit_type' => array_key_exists($unidad, UnitAddress::UNIT_TYPES) ? $unidad : UnitAddress::UNIT_APARTMENT,
        ];
    }

    /**
     * @return array<int, string>
     */
    public function camposDe(string $tipo): array
    {
        return array_keys(SeccionFields::getFieldsForSection($tipo));
    }

    /**
     * Valores iniciales de una sección sin datos guardados: 'Bueno' en los
     * estados y vacío en los campos de texto.
     *
     * @return array<string, string>
     */
    private function estadosPorDefecto(string $tipo): array
    {
        $valores = [];

        foreach ($this->camposDe($tipo) as $campo) {
            $valores[$campo] = in_array($campo, self::CAMPOS_TEXTO, true) ? '' : 'Bueno';
        }

        return $valores;
    }

    /**
     * Tipo de una sección según sus campos (más robusto que el título, que el
     * usuario puede cambiar o duplicar). También lo usa el TemplateBuilder.
     */
    public function inferirTipo(array $campos): string
    {
        $mejorTipo = 'otra';
        $mejorPuntaje = 0.0;

        foreach (array_keys(SeccionFields::getSeccionesDisponibles()) as $tipo) {
            $camposTipo = $this->camposDe($tipo);
            $union = count(array_unique(array_merge($campos, $camposTipo)));
            $puntaje = $union ? count(array_intersect($campos, $camposTipo)) / $union : 0;

            if ($puntaje > $mejorPuntaje) {
                [$mejorTipo, $mejorPuntaje] = [$tipo, $puntaje];
            }
        }

        return $mejorTipo;
    }

    /**
     * Columnas de `propiedads`: primera sección de cada tipo principal. Las
     * principales que la plantilla no incluye quedan en 'N/A' (columnas NOT NULL).
     */
    private function columnasPrincipales(array $estado): array
    {
        $columnas = [];

        foreach (self::TIPOS_PRINCIPALES as $tipo) {
            foreach ($this->camposDe($tipo) as $campo) {
                $columnas[$campo] = 'N/A';
            }
        }

        foreach ($this->seccionesPrincipales($estado) as $seccion) {
            foreach ($seccion['campos'] as $campo) {
                if (array_key_exists($campo, $columnas)) {
                    $valor = $estado['valores'][$seccion['key']][$campo] ?? null;
                    $columnas[$campo] = ($valor === null || $valor === '') ? 'N/A' : $valor;
                }
            }
        }

        return $columnas;
    }

    /**
     * Primera sección de cada tipo principal (una principal repetida va a extras).
     */
    private function seccionesPrincipales(array $estado): array
    {
        $usadas = [];

        foreach ($estado['secciones'] as $seccion) {
            if (in_array($seccion['tipo'], self::TIPOS_PRINCIPALES, true) && ! isset($usadas[$seccion['tipo']])) {
                $usadas[$seccion['tipo']] = $seccion;
            }
        }

        return $usadas;
    }

    private function seccionesExtra(array $estado): array
    {
        $principales = array_column($this->seccionesPrincipales($estado), 'key');

        return array_values(array_filter($estado['secciones'], fn ($seccion) => ! in_array($seccion['key'], $principales, true)
            && ! in_array($seccion['tipo'], ['habitacion_adicional', 'bano_adicional'], true)));
    }

    private function sincronizarHabitaciones(array $estado, Propiedad $propiedad): void
    {
        $this->sincronizarFilas($estado, 'habitacion_adicional', Habitacion::class, $propiedad);
    }

    private function sincronizarBanos(array $estado, Propiedad $propiedad): void
    {
        $this->sincronizarFilas($estado, 'bano_adicional', BanoAdicional::class, $propiedad);
    }

    /**
     * Una fila por sección del tipo: actualiza las existentes, crea las nuevas y
     * elimina las que se quitaron del formulario.
     */
    private function sincronizarFilas(array $estado, string $tipo, string $modelo, Propiedad $propiedad): void
    {
        $campos = $this->camposDe($tipo);
        $conservar = [];

        foreach ($estado['secciones'] as $seccion) {
            if ($seccion['tipo'] !== $tipo) {
                continue;
            }

            $fila = $seccion['record_id']
                ? $modelo::where('propiedad_id', $propiedad->id)->find($seccion['record_id'])
                : null;
            $fila ??= new $modelo();

            $datos = ['propiedad_id' => $propiedad->id, 'nombre' => $seccion['titulo']];
            foreach ($campos as $campo) {
                $valor = $estado['valores'][$seccion['key']][$campo] ?? null;
                $datos[$campo] = ($valor === null || $valor === '') ? 'N/A' : $valor;
            }

            $fila->forceFill($datos)->save();
            $conservar[] = $fila->id;
        }

        $modelo::where('propiedad_id', $propiedad->id)->whereNotIn('id', $conservar)->delete();
    }

    private function sincronizarExtras(array $estado, Inventario $inventario): void
    {
        $conservar = [];

        foreach ($this->seccionesExtra($estado) as $orden => $seccion) {
            $extra = $seccion['record_id'] && str_starts_with($seccion['key'], 'extra_')
                ? InventarioSeccionExtra::where('inventario_id', $inventario->id)->find($seccion['record_id'])
                : null;
            $extra ??= new InventarioSeccionExtra(['inventario_id' => $inventario->id]);

            $extra->fill([
                'inventario_id' => $inventario->id,
                'tipo' => $seccion['tipo'],
                'titulo' => $seccion['titulo'],
                'valores' => array_intersect_key($estado['valores'][$seccion['key']] ?? [], array_flip($seccion['campos'])),
                'orden' => $orden,
            ])->save();

            $conservar[] = $extra->id;
        }

        InventarioSeccionExtra::where('inventario_id', $inventario->id)->whereNotIn('id', $conservar)->delete();
    }

    /**
     * Observaciones según su origen: 'inventario' → observacion_adicionals (generales);
     * 'propiedad' → observacion_adicional_habitacions con el nombre de la sección.
     * El origen se conserva para no mover observaciones v1 de tabla al editar.
     */
    private function sincronizarObservaciones(array $estado, Inventario $inventario, Propiedad $propiedad): void
    {
        $titulos = array_column($estado['secciones'], 'titulo', 'key');
        $conservarGenerales = [];
        $conservarSeccion = [];

        foreach ($estado['observaciones'] as $observacion) {
            $origen = $observacion['origen'] ?? (empty($observacion['seccion']) ? 'inventario' : 'propiedad');
            $id = $observacion['id'] ?? null;

            if ($origen === 'inventario') {
                $registro = $id ? ObservacionAdicional::where('inventario_id', $inventario->id)->find($id) : null;
                $registro ??= new ObservacionAdicional();
                $registro->forceFill([
                    'inventario_id' => $inventario->id,
                    'observaciones' => $observacion['texto'],
                    'imagen_evidencia' => $observacion['imagen'] ?? null,
                ])->save();
                $conservarGenerales[] = $registro->id;
                continue;
            }

            $registro = $id ? ObservacionAdicionalHabitacion::where('propiedad_id', $propiedad->id)->find($id) : null;
            $registro ??= new ObservacionAdicionalHabitacion();
            $registro->forceFill([
                'propiedad_id' => $propiedad->id,
                'area_nombre' => $titulos[$observacion['seccion'] ?? ''] ?? ($observacion['area_nombre'] ?? null),
                'observaciones' => $observacion['texto'],
                'imagen_evidencia' => $observacion['imagen'] ?? null,
            ])->save();
            $conservarSeccion[] = $registro->id;
        }

        ObservacionAdicional::where('inventario_id', $inventario->id)->whereNotIn('id', $conservarGenerales)->delete();
        ObservacionAdicionalHabitacion::where('propiedad_id', $propiedad->id)->whereNotIn('id', $conservarSeccion)->delete();
    }

    private function sincronizarResidentes(array $estado, Inventario $inventario): void
    {
        $conservar = [];

        foreach (array_values($estado['residentes'] ?? []) as $orden => $residente) {
            $fila = ! empty($residente['id']) ? InventarioResidente::where('inventario_id', $inventario->id)->find($residente['id']) : null;
            $fila ??= new InventarioResidente();

            $fila->forceFill([
                'inventario_id' => $inventario->id,
                'nombre' => trim((string) $residente['nombre']),
                'tipo_documento' => $residente['tipo_documento'],
                'numero_documento' => self::normalizarDocumento($residente['numero_documento'] ?? ''),
                'orden' => $orden,
            ])->save();
            $conservar[] = $fila->id;
        }

        InventarioResidente::where('inventario_id', $inventario->id)->whereNotIn('id', $conservar)->delete();
    }

    /**
     * Con la respuesta "No" se eliminan los vehículos que hubiera.
     */
    private function sincronizarVehiculos(array $estado, Inventario $inventario): void
    {
        $vehiculos = ($estado['tiene_vehiculos'] ?? '') === 'Sí' ? array_values($estado['vehiculos'] ?? []) : [];
        $conservar = [];

        foreach ($vehiculos as $orden => $vehiculo) {
            $fila = ! empty($vehiculo['id']) ? InventarioVehiculo::where('inventario_id', $inventario->id)->find($vehiculo['id']) : null;
            $fila ??= new InventarioVehiculo();

            $fila->forceFill([
                'inventario_id' => $inventario->id,
                'tipo' => $vehiculo['tipo'],
                'placa' => InventarioVehiculo::normalizarPlaca($vehiculo['placa'] ?? ''),
                'orden' => $orden,
            ])->save();
            $conservar[] = $fila->id;
        }

        InventarioVehiculo::where('inventario_id', $inventario->id)->whereNotIn('id', $conservar)->delete();
    }

    /**
     * Documento sin puntos ni espacios ("1.077.084 200" → "1077084200").
     */
    public static function normalizarDocumento(?string $documento): string
    {
        return mb_strtoupper(preg_replace('/[\s.]+/u', '', (string) $documento));
    }

    private function observacionesDe(Inventario $inventario, array $secciones): array
    {
        $porTitulo = array_column($secciones, 'key', 'titulo');
        $observaciones = [];

        foreach ($inventario->observaciones as $observacion) {
            $observaciones[] = [
                'id' => $observacion->id,
                'origen' => 'inventario',
                'seccion' => null,
                'seccion_titulo' => 'General',
                'area_nombre' => null,
                'texto' => $observacion->observaciones,
                'imagen' => $observacion->imagen_evidencia,
            ];
        }

        if ($inventario->propiedad) {
            foreach ($inventario->propiedad->observacionesHabitaciones as $observacion) {
                $observaciones[] = [
                    'id' => $observacion->id,
                    'origen' => 'propiedad',
                    // Las observaciones v1 no tienen sección: se muestran como de la propiedad.
                    'seccion' => $porTitulo[$observacion->area_nombre] ?? null,
                    'seccion_titulo' => $observacion->area_nombre ?? 'Propiedad',
                    'area_nombre' => $observacion->area_nombre,
                    'texto' => $observacion->observaciones,
                    'imagen' => $observacion->imagen_evidencia,
                ];
            }
        }

        return $observaciones;
    }

    /**
     * Estado de inspección guardado → valor válido del formulario.
     */
    private function normalizarEstado(string $campo, $valor): string
    {
        if (in_array($campo, self::CAMPOS_TEXTO, true)) {
            return (string) ($valor ?? '');
        }

        $mapa = ['bueno' => 'Bueno', 'regular' => 'Regular', 'malo' => 'Malo', 'n/a' => 'N/A', 'na' => 'N/A'];

        return $mapa[mb_strtolower(trim((string) $valor))] ?? 'N/A';
    }

    /**
     * Dato general guardado → valor del formulario. Los datos de v1 usan formatos
     * distintos ('si', 'NA'...): se normalizan, y lo que no es interpretable queda
     * vacío para que el agente lo complete en vez de inventarlo.
     */
    private function normalizarGeneral(string $campo, $valor, string $defecto): string
    {
        $texto = trim((string) ($valor ?? ''));

        if (in_array($campo, self::CAMPOS_SI_NO, true)) {
            $minuscula = mb_strtolower($texto);

            return in_array($minuscula, ['si', 'sí', 's', '1', 'yes'], true) ? 'Sí' : ($texto === '' ? $defecto : 'No');
        }

        if (in_array($campo, self::CAMPOS_ENTEROS, true)) {
            return ctype_digit($texto) ? $texto : '';
        }

        return $texto === '' ? $defecto : $texto;
    }
}
