<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Condominio;
use App\Models\Inventario;
use App\Models\InventarioBorrador;
use App\Models\InventoryTemplate;
use Illuminate\Http\Request;

/**
 * Páginas del módulo de inventarios. El diligenciamiento y la edición los hace
 * el componente Livewire DiligenciarInventario (formulario v2); el flujo v1 por
 * partes (propiedad → habitaciones → baños) se retiró.
 */
class InventarioController extends Controller
{
    public function index()
    {
        $inventarios = Inventario::with(['propiedad.habitaciones', 'propiedad.observaciones', 'firma'])
            ->orderBy('created_at', 'desc')
            // Desempate estable: con fechas iguales (p. ej. datos migrados) la
            // paginación repetía u omitía inventarios entre páginas.
            ->orderBy('id', 'desc')
            ->paginate(20);

        // inventarios.condominio guarda el id: un solo mapa id → nombre en vez de una consulta por fila.
        $condominios = Condominio::withTrashed()->pluck('nombre', 'id');

        return view('inventarios.index', compact('inventarios', 'condominios'));
    }

    public function verObservaciones(Inventario $inventario)
    {
        return view('inventarios.observaciones.show', compact('inventario'));
    }

    public function manageTemplates()
    {
        $templates = InventoryTemplate::orderBy('created_at', 'desc')->orderBy('id', 'desc')->get();

        return view('inventarios.plantillas.index', compact('templates'));
    }

    public function createTemplate()
    {
        return view('inventarios.plantillas.create', ['plantilla' => null]);
    }

    /**
     * Editar una plantilla. Los inventarios ya creados no cambian: guardan su
     * propia estructura de secciones; el cambio aplica a los inventarios nuevos.
     */
    public function editTemplate(InventoryTemplate $template)
    {
        return view('inventarios.plantillas.create', ['plantilla' => $template]);
    }

    /**
     * Formulario de diligenciamiento. Con ?borrador=ID retoma un inventario en
     * curso; el borrador debe ser del usuario (si no, 404 antes de renderizar).
     */
    public function newFormatInventory(Request $request)
    {
        $borradorId = $request->query('borrador');

        if ($borradorId !== null) {
            abort_unless(
                InventarioBorrador::whereKey((int) $borradorId)->where('user_id', $request->user()->id)->whereNull('inventario_id')->exists(),
                404
            );
        }

        return view('inventarios.nuevo.diligenciar', ['borradorId' => $borradorId]);
    }

    /**
     * Edición (también completa inventarios v1 que quedaron a medias).
     */
    public function editnewFormatInventory($inventory)
    {
        $this->authorize('update', Inventario::findOrFail($inventory));

        return view('inventarios.nuevo.editar', compact('inventory'));
    }
}
