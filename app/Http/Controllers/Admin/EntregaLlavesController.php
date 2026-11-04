<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\EntregaLlaves;

/**
 * PENDIENTE (módulo a medio construir): no existe forma de crear registros de
 * entrega de llaves y la vista llama a métodos de Inventario (getEstado,
 * propiedad) sobre EntregaLlaves, así que fallaría con el primer registro.
 * Se conserva solo el listado mientras se define el alcance del módulo.
 */
class EntregaLlavesController extends Controller
{
    public function index()
    {
        $entregaLlaves = EntregaLlaves::orderBy('created_at', 'asc')->orderBy('id')->get();

        return view('inventarios.entrega-de-llaves.index', compact('entregaLlaves'));
    }
}
