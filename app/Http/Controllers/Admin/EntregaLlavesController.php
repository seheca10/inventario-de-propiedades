<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\EntregaLlaves;

/**
 * OCULTO desde 2026-11-04: sin ruta ni entrada en el menú. Módulo a medio
 * construir: no existe forma de crear registros de entrega de llaves y la vista
 * llama a métodos de Inventario (getEstado, propiedad) sobre EntregaLlaves, así
 * que fallaría con el primer registro. Se conserva el código hasta definir el
 * alcance; para reactivarlo hay que agregar la ruta y corregir la vista.
 */
class EntregaLlavesController extends Controller
{
    public function index()
    {
        $entregaLlaves = EntregaLlaves::orderBy('created_at', 'asc')->orderBy('id')->get();

        return view('inventarios.entrega-de-llaves.index', compact('entregaLlaves'));
    }
}
