<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ObservacionAdicional;

/**
 * Listado de observaciones generales de inventarios. Las observaciones se crean
 * desde el formulario de diligenciamiento (InventarioFormulario); el detalle por
 * inventario está en InventarioController::verObservaciones.
 */
class ObservacionAdicionalController extends Controller
{
    public function index()
    {
        $observaciones = ObservacionAdicional::latest()->orderBy('id', 'desc')->get();

        return view('inventarios.observaciones.index', compact('observaciones'));
    }
}
