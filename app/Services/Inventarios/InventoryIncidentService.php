<?php

namespace App\Services\Inventarios;

use App\Exceptions\InvalidPqrsTransition;
use App\Models\Inventario;
use App\Models\InventoryIncident;
use App\Models\PqrsTicket;
use App\Models\User;
use App\Services\PqrsService;
use App\Support\Registro;
use Illuminate\Support\Facades\DB;
use Throwable;

/**
 * Casos de uso de las incidencias de inventario ya guardadas: convertirlas en
 * PQRS (vía PqrsService::createFromInventoryIncident, el único punto de
 * conversión), descartarlas con motivo y completar sus datos desde la bandeja.
 *
 * La autorización (permiso inventories.incidents) se resuelve antes, en el
 * componente que llama.
 */
class InventoryIncidentService
{
    public function __construct(private readonly PqrsService $pqrs)
    {
    }

    public function convert(InventoryIncident $incident, User $user): PqrsTicket
    {
        $ticket = $this->pqrs->createFromInventoryIncident($incident, $user);

        Registro::actividad(
            'incidencia.convertida',
            "Convirtió la incidencia {$incident->location_label} del inventario #{$incident->inventario_id} en el PQRS {$ticket->ticket_number}",
            $ticket,
            ['incidencia_id' => $incident->id, 'inventario_id' => $incident->inventario_id]
        );

        return $ticket;
    }

    /**
     * Convierte las incidencias marcadas al guardar el inventario. Una que falle
     * no revierte el inventario ni las demás: queda pendiente y se reporta.
     *
     * @param  array<int, string>  $uuids
     * @return array{tickets: array<int, PqrsTicket>, failed: array<int, string>}
     */
    public function convertMarked(Inventario $inventario, array $uuids, User $user): array
    {
        $resultado = ['tickets' => [], 'failed' => []];

        if ($uuids === []) {
            return $resultado;
        }

        $pendientes = $inventario->incidents()
            ->whereIn('uuid', $uuids)
            ->where('status', InventoryIncident::STATUS_PENDING)
            ->get();

        foreach ($pendientes as $incident) {
            try {
                $resultado['tickets'][] = $this->convert($incident, $user);
            } catch (Throwable $e) {
                report($e);
                $resultado['failed'][] = $incident->location_label;
            }
        }

        return $resultado;
    }

    public function dismiss(InventoryIncident $incident, string $reason, User $user): InventoryIncident
    {
        return DB::transaction(function () use ($incident, $reason, $user) {
            $incident = $this->lockPending($incident);

            $incident->forceFill([
                'status' => InventoryIncident::STATUS_DISMISSED,
                'dismissal_reason' => mb_substr(trim($reason), 0, 255),
                'decided_by' => $user->id,
                'decided_at' => now(),
            ])->save();

            Registro::actividad(
                'incidencia.descartada',
                "Descartó la incidencia {$incident->location_label} del inventario #{$incident->inventario_id}: {$incident->dismissal_reason}",
                $incident,
                ['inventario_id' => $incident->inventario_id]
            );

            return $incident;
        });
    }

    /**
     * Completa los datos de una pendiente (desde la bandeja) antes de convertirla.
     *
     * @param  array{description:string, category:string, issue_type:string, priority:string, cost_bearer:string}  $data
     */
    public function updateDetails(InventoryIncident $incident, array $data): InventoryIncident
    {
        return DB::transaction(function () use ($incident, $data) {
            $incident = $this->lockPending($incident);
            $incident->fill(array_intersect_key($data, array_flip(['description', 'category', 'issue_type', 'priority', 'cost_bearer'])))->save();

            return $incident;
        });
    }

    private function lockPending(InventoryIncident $incident): InventoryIncident
    {
        $incident = InventoryIncident::whereKey($incident->id)->lockForUpdate()->firstOrFail();

        if ($incident->status !== InventoryIncident::STATUS_PENDING) {
            throw new InvalidPqrsTransition('Esta incidencia ya fue convertida o descartada.');
        }

        return $incident;
    }
}
