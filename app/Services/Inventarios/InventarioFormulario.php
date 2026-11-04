<?php

namespace App\Services\Inventarios;

use App\Models\BanoAdicional;
use App\Models\Habitacion;
use App\Models\Inventario;
use App\Models\InventarioSeccionExtra;
use App\Models\InventoryTemplate;
use App\Models\ObservacionAdicional;
use App\Models\ObservacionAdicionalHabitacion;
use App\Models\Propiedad;
use App\Models\User;
use App\Services\SeccionFields;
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
 */
class InventarioFormulario
{
    public const ESTADOS = ['Bueno', 'Regular', 'Malo', 'N/A'];

    /** Campos de inspección que son texto libre y no un estado. */
    public const CAMPOS_TEXTO = ['tipo_material_persianas'];

    public const TIPOS_PRINCIPALES = ['entrada', 'hall', 'cocina', 'alcoba_principal', 'bano_principal'];

    /** Datos generales del inventario con su valor por defecto. */
    public const CAMPOS_GENERALES = [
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
        'torre' => '',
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
        ];
    }

    /**
     * Formulario de edición a partir de un inventario guardado (v2 o v1).
     * No depende de la plantilla: reconstruye las secciones desde lo guardado.
     */
    public function desdeInventario(Inventario $inventario): array
    {
        $inventario->loadMissing(['propiedad.habitaciones', 'propiedad.banosAdicionales', 'seccionesExtra', 'observaciones']);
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
        $datos['fecha'] = $inventario->fecha ? substr((string) $inventario->fecha, 0, 10) : now()->toDateString();

        return [
            'inventario' => $datos,
            'secciones' => $secciones,
            'valores' => $valores,
            'observaciones' => $this->observacionesDe($inventario, $secciones),
        ];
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
            'inventario.torre' => 'required|string|max:50',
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

            return $inventario->fresh();
        });
    }

    // =========================================================================
    // Internos
    // =========================================================================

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
