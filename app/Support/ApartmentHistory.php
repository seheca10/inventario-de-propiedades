<?php

namespace App\Support;

use App\Models\Apartment;
use App\Models\InventoryIncident;
use App\Models\PqrsTicket;
use App\Services\Pqrs\PqrsWorkflow;
use Illuminate\Support\Collection;

/**
 * Trazabilidad inventario ↔ PQRS (spec sprint 7), armada con datos que ya
 * existen (incidencias, tickets y su bitácora), sin duplicarlos.
 */
class ApartmentHistory
{
    /**
     * Historial del inmueble: inventarios y tickets en orden cronológico (más
     * reciente primero). Usa las relaciones ya cargadas cuando lo están:
     * inventarios.incidents.ticket y tickets.inventoryIncident.
     *
     * @return Collection<int, array{kind:string, date:\Carbon\CarbonInterface|null, model:mixed}>
     */
    public static function timeline(Apartment $apartment): Collection
    {
        $inventarios = $apartment->inventarios->map(fn ($inventario) => [
            'kind' => 'inventory',
            'date' => $inventario->created_at,
            'model' => $inventario,
        ]);

        $tickets = $apartment->tickets->map(fn ($ticket) => [
            'kind' => 'ticket',
            'date' => $ticket->created_at,
            'model' => $ticket,
        ]);

        return $inventarios->concat($tickets)->sortByDesc(fn ($entrada) => $entrada['date']?->getTimestamp() ?? 0)->values();
    }

    /**
     * Antecedentes para el siguiente inventario del inmueble: tickets abiertos y
     * resueltos desde el último inventario y, por ítem, qué pasó con el daño.
     * Nulo si el inmueble no tiene inventarios anteriores.
     *
     * @return array{last: \App\Models\Inventario, open: int, resolved: int, items: array<string, array{text:string, resolved:bool}>}|null
     */
    public static function forNextInventory(Apartment $apartment, ?int $exceptInventarioId = null): ?array
    {
        $anteriores = $apartment->inventarios()->when($exceptInventarioId, fn ($q) => $q->whereKeyNot($exceptInventarioId));

        $ultimo = (clone $anteriores)->latest('created_at')->latest('id')->first();
        if (! $ultimo) {
            return null;
        }

        $tickets = PqrsTicket::where('apartment_id', $apartment->id)
            ->where('created_at', '>=', $ultimo->created_at)
            ->get(['id', 'status']);

        $items = InventoryIncident::query()
            ->whereIn('inventario_id', (clone $anteriores)->select('id'))
            ->whereNotNull('item_key')
            ->whereNotNull('pqrs_ticket_id')
            ->with('ticket:id,ticket_number,status,closed_at,cancellation_reason')
            ->orderBy('id')
            ->get()
            ->filter(fn ($incident) => $incident->ticket)
            ->keyBy(fn ($incident) => $incident->section_key . '|' . $incident->item_key)
            ->map(fn ($incident) => self::itemStatus($incident->ticket))
            ->all();

        return [
            'last' => $ultimo,
            'open' => $tickets->filter(fn ($t) => $t->is_open)->count(),
            'resolved' => $tickets->where('status', PqrsWorkflow::CLOSED)->count(),
            'items' => $items,
        ];
    }

    /**
     * "Reparado según PQRS-2026-123 (cerrado el 10/12/2026)", o el estado si no.
     *
     * @return array{text:string, resolved:bool}
     */
    public static function itemStatus(PqrsTicket $ticket): array
    {
        return match ($ticket->status) {
            PqrsWorkflow::CLOSED => [
                'text' => "Reparado según {$ticket->ticket_number}" . ($ticket->closed_at ? ' (cerrado el ' . $ticket->closed_at->format('d/m/Y') . ')' : ''),
                'resolved' => true,
            ],
            PqrsWorkflow::CANCELLED => [
                'text' => "{$ticket->ticket_number} cancelado" . ($ticket->cancellation_reason ? ": {$ticket->cancellation_reason}" : '') . ' — no resuelto',
                'resolved' => false,
            ],
            default => [
                'text' => "{$ticket->ticket_number} en curso ({$ticket->status_label})",
                'resolved' => false,
            ],
        };
    }

    /**
     * Línea de tiempo de un ticket nacido de un inventario: la detección y luego
     * la bitácora del ticket (validación, asignación, visitas, cotización, cierre…).
     *
     * @return Collection<int, array{date:\Carbon\CarbonInterface|null, title:string, user:?string}>
     */
    public static function ticketTimeline(PqrsTicket $ticket): Collection
    {
        $entradas = collect();
        $incident = $ticket->inventoryIncident;

        if ($incident) {
            $entradas->push([
                'date' => $incident->created_at,
                'title' => "Incidencia detectada en el inventario #{$incident->inventario_id} ({$incident->location_label})",
                'user' => $incident->creator?->name,
            ]);
        }

        foreach ($ticket->logs->sortBy('id') as $log) {
            $entradas->push([
                'date' => $log->created_at,
                'title' => $log->description,
                'user' => $log->user?->name,
            ]);
        }

        if ($ticket->status === PqrsWorkflow::CANCELLED) {
            $entradas->push([
                'date' => $ticket->cancelled_at,
                'title' => 'Ticket cancelado' . ($ticket->cancellation_reason ? ": {$ticket->cancellation_reason}" : ''),
                'user' => null,
            ]);
        }

        return $entradas;
    }
}
