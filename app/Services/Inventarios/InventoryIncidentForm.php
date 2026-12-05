<?php

namespace App\Services\Inventarios;

use App\Models\Inventario;
use App\Models\InventoryIncident;
use App\Models\PqrsTicket;
use App\Models\User;
use App\Services\SeccionFields;
use Illuminate\Support\Str;

/**
 * Incidencias dentro del estado del formulario de inventario (clave
 * `incidencias`, indexada por uuid), su validación y su persistencia en
 * `inventory_incidents`. Spec sprint 7, "Flujo en el formulario de campo".
 *
 * Una incidencia en el estado:
 *
 *   [
 *     'uuid', 'id', 'section_key', 'section_title', 'item_key', 'item_label',
 *     'item_condition', 'origin', 'status', 'decision', 'description',
 *     'category', 'issue_type', 'priority', 'cost_bearer', 'photos' => [],
 *     'dismissal_reason', 'edited' => bool, 'ticket_number' => ?string,
 *   ]
 *
 * `decision` es lo que el inspector eligió en el resumen: crear PQRS,
 * descartar o decidir después. `edited` evita que una sugerencia que el
 * inspector ya completó desaparezca sola si el ítem deja de estar en "Malo".
 * Todo vive en el estado, así que se autoguarda en el borrador y en el
 * respaldo del dispositivo como el resto: nada de esto requiere conexión.
 */
class InventoryIncidentForm
{
    public const DECISION_CONVERT = 'convert';
    public const DECISION_DISMISS = 'dismiss';
    public const DECISION_LATER = 'later';

    public const DECISIONS = [
        self::DECISION_CONVERT => 'Crear PQRS',
        self::DECISION_DISMISS => 'Descartar',
        self::DECISION_LATER => 'Decidir después',
    ];

    public const PRIORITIES = ['low', 'medium', 'high', 'critical'];

    public const MAX_PHOTOS = 5;

    /** Campos que el inspector edita (y que se restauran desde el dispositivo). */
    public const EDITABLE_FIELDS = ['decision', 'description', 'category', 'issue_type', 'priority', 'cost_bearer', 'dismissal_reason'];

    public function empty(array $seccion, ?string $itemKey, string $origin, string $costBearer, ?string $condition = null): array
    {
        return [
            'uuid' => (string) Str::uuid(),
            'id' => null,
            'section_key' => $seccion['key'],
            'section_title' => $seccion['titulo'],
            'item_key' => $itemKey,
            'item_label' => $itemKey ? SeccionFields::formatNombreCampo($itemKey) : null,
            'item_condition' => $condition,
            'origin' => $origin,
            'status' => InventoryIncident::STATUS_PENDING,
            'decision' => self::DECISION_CONVERT,
            'description' => '',
            'category' => '',
            'issue_type' => '',
            'priority' => config('pqrs.default_priority', 'medium'),
            'cost_bearer' => $costBearer,
            'photos' => [],
            'dismissal_reason' => '',
            'edited' => $origin === InventoryIncident::ORIGIN_MANUAL,
            'ticket_number' => null,
        ];
    }

    /** Quién paga por defecto según el tipo de inventario del estado. */
    public static function defaultCostBearer(array $estado): string
    {
        return ($estado['inventario']['inventory_type'] ?? '') === Inventario::TYPE_MOVE_OUT
            ? PqrsTicket::COST_BEARER_TENANT
            : PqrsTicket::COST_BEARER_OWNER;
    }

    /**
     * Ajusta las sugerencias a los estados actuales de los ítems:
     *  - ítem en "Malo" sin incidencia → se sugiere una;
     *  - ítem que dejó de estar en "Malo" → se retira la sugerencia si el
     *    inspector no la había tocado (si la tocó, se conserva y se avisa);
     *  - el responsable del costo de las no editadas sigue al tipo de inventario.
     *
     * @return array<string, array> incidencias por uuid
     */
    public function syncSuggestions(array $estado): array
    {
        $incidencias = $estado['incidencias'] ?? [];
        $pagador = self::defaultCostBearer($estado);

        foreach ($estado['secciones'] ?? [] as $seccion) {
            foreach ($seccion['campos'] as $campo) {
                if (in_array($campo, InventarioFormulario::CAMPOS_TEXTO, true)) {
                    continue;
                }

                $valor = (string) ($estado['valores'][$seccion['key']][$campo] ?? '');
                $uuid = $this->findFor($incidencias, $seccion['key'], $campo);

                if ($uuid === null) {
                    if ($valor === InventoryIncident::SUGGESTING_CONDITION) {
                        $nueva = $this->empty($seccion, $campo, InventoryIncident::ORIGIN_SUGGESTED, $pagador, $valor);
                        $incidencias[$nueva['uuid']] = $nueva;
                    }

                    continue;
                }

                $incidencia = $incidencias[$uuid];

                if ($incidencia['status'] === InventoryIncident::STATUS_CONVERTED) {
                    continue;
                }

                if ($valor !== InventoryIncident::SUGGESTING_CONDITION
                    && $incidencia['origin'] === InventoryIncident::ORIGIN_SUGGESTED
                    && ! $incidencia['edited']) {
                    unset($incidencias[$uuid]);
                    continue;
                }

                $incidencias[$uuid]['item_condition'] = $valor ?: null;
            }
        }

        foreach ($incidencias as $uuid => $incidencia) {
            if (! $incidencia['edited'] && $incidencia['status'] !== InventoryIncident::STATUS_CONVERTED) {
                $incidencias[$uuid]['cost_bearer'] = $pagador;
            }
        }

        return $incidencias;
    }

    /**
     * Reglas del paso de resumen. Las convertidas no se validan (son de solo lectura).
     *
     * @return array{0: array<string, mixed>, 1: array<string, string>}
     */
    public function rules(array $estado): array
    {
        $reglas = [];
        $categorias = array_keys(config('pqrs.categories', []));

        foreach ($estado['incidencias'] ?? [] as $uuid => $incidencia) {
            if (($incidencia['status'] ?? null) === InventoryIncident::STATUS_CONVERTED) {
                continue;
            }

            $base = "incidencias.{$uuid}";
            $reglas["{$base}.decision"] = 'required|in:' . implode(',', array_keys(self::DECISIONS));
            $reglas["{$base}.description"] = 'nullable|string|max:2000';
            $reglas["{$base}.cost_bearer"] = 'required|in:' . implode(',', array_keys(PqrsTicket::COST_BEARERS));

            if (($incidencia['decision'] ?? null) === self::DECISION_CONVERT) {
                $reglas["{$base}.description"] = 'required|string|max:2000';
                $reglas["{$base}.category"] = 'required|in:' . implode(',', $categorias);
                $reglas["{$base}.issue_type"] = 'required|string|max:150';
                $reglas["{$base}.priority"] = 'required|in:' . implode(',', self::PRIORITIES);
            }

            if (($incidencia['decision'] ?? null) === self::DECISION_DISMISS) {
                $reglas["{$base}.dismissal_reason"] = 'required|string|max:255';
            }
        }

        return [$reglas, [
            'incidencias.*.decision.required' => 'Elige qué hacer con esta incidencia.',
            'incidencias.*.description.required' => 'Describe el daño para crear el PQRS.',
            'incidencias.*.category.required' => 'Elige la categoría del daño.',
            'incidencias.*.category.in' => 'Elige la categoría del daño.',
            'incidencias.*.issue_type.required' => 'Elige el tipo de daño.',
            'incidencias.*.priority.required' => 'Elige la prioridad.',
            'incidencias.*.dismissal_reason.required' => 'Indica por qué se descarta (p. ej. "desgaste normal").',
        ]];
    }

    /**
     * Incidencias guardadas de un inventario, como estado del formulario.
     *
     * @return array<string, array>
     */
    public function fromInventario(Inventario $inventario): array
    {
        $incidencias = [];

        foreach ($inventario->incidents()->with('ticket:id,ticket_number')->get() as $incidente) {
            $incidencias[$incidente->uuid] = [
                'uuid' => $incidente->uuid,
                'id' => $incidente->id,
                'section_key' => $incidente->section_key,
                'section_title' => $incidente->section_title,
                'item_key' => $incidente->item_key,
                'item_label' => $incidente->item_label,
                'item_condition' => $incidente->item_condition,
                'origin' => $incidente->origin,
                'status' => $incidente->status,
                'decision' => match ($incidente->status) {
                    InventoryIncident::STATUS_DISMISSED => self::DECISION_DISMISS,
                    InventoryIncident::STATUS_CONVERTED => null,
                    default => self::DECISION_LATER,
                },
                'description' => (string) $incidente->description,
                'category' => (string) $incidente->category,
                'issue_type' => (string) $incidente->issue_type,
                'priority' => $incidente->priority ?: config('pqrs.default_priority', 'medium'),
                'cost_bearer' => $incidente->cost_bearer,
                'photos' => $incidente->photos ?? [],
                'dismissal_reason' => (string) $incidente->dismissal_reason,
                // Lo guardado ya fue revisado por alguien: no se retira solo.
                'edited' => true,
                'ticket_number' => $incidente->ticket?->ticket_number,
            ];
        }

        return $incidencias;
    }

    /**
     * Guarda las incidencias del estado. Idempotente por uuid (reintentar el
     * guardado no duplica nada). Las convertidas no se tocan; las que ya no
     * están en el estado se eliminan, salvo las convertidas.
     */
    public function persist(array $estado, Inventario $inventario, User $user): void
    {
        $guardadas = $inventario->incidents()->get()->keyBy('uuid');
        $vistas = [];

        foreach ($estado['incidencias'] ?? [] as $incidencia) {
            $uuid = (string) ($incidencia['uuid'] ?? '');

            if (! Str::isUuid($uuid)) {
                continue;
            }

            $fila = $guardadas->get($uuid);
            $vistas[] = $uuid;

            if ($fila?->is_converted) {
                continue;
            }

            // Un uuid de otro inventario no se adopta.
            if ($fila === null && InventoryIncident::where('uuid', $uuid)->exists()) {
                continue;
            }

            $descartar = ($incidencia['decision'] ?? null) === self::DECISION_DISMISS;
            $fila ??= new InventoryIncident([
                'inventario_id' => $inventario->id,
                'uuid' => $uuid,
                'created_by' => $user->id,
            ]);

            $yaDescartada = $fila->status === InventoryIncident::STATUS_DISMISSED;

            $fila->fill([
                'section_key' => mb_substr((string) $incidencia['section_key'], 0, 60),
                'section_title' => mb_substr((string) $incidencia['section_title'], 0, 255),
                'item_key' => $incidencia['item_key'] ?: null,
                'item_label' => $incidencia['item_label'] ?: null,
                'item_condition' => $incidencia['item_condition'] ?: null,
                'origin' => $incidencia['origin'] === InventoryIncident::ORIGIN_MANUAL ? InventoryIncident::ORIGIN_MANUAL : InventoryIncident::ORIGIN_SUGGESTED,
                'status' => $descartar ? InventoryIncident::STATUS_DISMISSED : InventoryIncident::STATUS_PENDING,
                'description' => trim((string) $incidencia['description']) ?: null,
                'category' => $incidencia['category'] ?: null,
                'issue_type' => $incidencia['issue_type'] ?: null,
                'priority' => in_array($incidencia['priority'] ?? null, self::PRIORITIES, true) ? $incidencia['priority'] : null,
                'cost_bearer' => array_key_exists($incidencia['cost_bearer'] ?? '', PqrsTicket::COST_BEARERS) ? $incidencia['cost_bearer'] : PqrsTicket::COST_BEARER_OWNER,
                'photos' => array_values(array_slice($incidencia['photos'] ?? [], 0, self::MAX_PHOTOS)),
                'dismissal_reason' => $descartar ? trim((string) $incidencia['dismissal_reason']) : null,
            ]);

            if ($descartar && ! $yaDescartada) {
                $fila->fill(['decided_by' => $user->id, 'decided_at' => now()]);
            } elseif (! $descartar) {
                $fila->fill(['decided_by' => null, 'decided_at' => null]);
            }

            $fila->save();
        }

        $guardadas
            ->reject(fn (InventoryIncident $fila) => in_array($fila->uuid, $vistas, true) || $fila->is_converted)
            ->each->delete();
    }

    /** uuid de la incidencia de un ítem (la primera), o null. */
    private function findFor(array $incidencias, string $seccionKey, string $itemKey): ?string
    {
        foreach ($incidencias as $uuid => $incidencia) {
            if ($incidencia['section_key'] === $seccionKey && $incidencia['item_key'] === $itemKey) {
                return $uuid;
            }
        }

        return null;
    }
}
