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
        return view('admin.owners.show', compact('owner'));
    }
}
