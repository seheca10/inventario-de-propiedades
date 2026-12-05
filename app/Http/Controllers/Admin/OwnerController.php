<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Owner;

/**
 * Propietarios. El listado, la creación y la importación desde Excel los maneja
 * el componente Livewire Pqrs\OwnerTable. La revisión de cotizaciones por parte
 * del propietario está en App\Http\Controllers\PqrsPublicController.
 */
class OwnerController extends Controller
{
    public function index()
    {
        return view('admin.owners.index');
    }

    public function showProperties(Owner $owner)
    {
        // Historial de cada inmueble (inventarios, incidencias y tickets) de una vez, sin N+1.
        $owner->load([
            'apartments.condominio',
            'apartments.tenants.tickets',
            'apartments.inventarios.incidents.ticket:id,ticket_number,status,closed_at,cancellation_reason',
            'apartments.tickets.inventoryIncident:id,inventario_id,pqrs_ticket_id',
        ]);

        return view('admin.owners.show', compact('owner'));
    }
}
