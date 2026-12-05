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
            ->withCount([
                'incidents',
                'incidents as pending_incidents_count' => fn ($q) => $q->where('status', 'pending'),
            ])
            ->orderBy('created_at', 'desc')
            // Desempate estable: con fechas iguales (p. ej. datos migrados) la
            // paginación repetía u omitía inventarios entre páginas.
            ->orderBy('id', 'desc')
            ->paginate(20);

        // inventarios.condominio guarda el id: un solo mapa id → nombre en vez de una consulta por fila.
        $condominios = Condominio::withTrashed()->pluck('nombre', 'id');

        return view('inventarios.index', compact('inventarios', 'condominios'));
    }

    /** Incidencias del inventario y bandeja de pendientes (sprint 7). */
    public function incidents(Inventario $inventario)
    {
        return view('inventarios.incidencias', compact('inventario'));
    }

    public function verObservaciones(Inventario $inventario)
    {
        return view('inventarios.observaciones.show', compact('inventario'));
    }

    public function manageTemplates()
    {
        $templates = InventoryTemplate::withCount(['inventarios', 'borradoresEnCurso'])
            ->orderBy('created_at', 'desc')
            ->orderBy('id', 'desc')
            ->get();

        return view('inventarios.plantillas.index', compact('templates'));
    }

    /**
     * Eliminar una plantilla. Solo si ningún inventario (terminado, eliminado o
     * en curso) la usa: los inventarios guardan plantilla_id y retomarlos o
     * regenerar su documento depende de ella. Es soft delete: deja de aparecer
     * para inventarios nuevos.
     */
    public function destroyTemplate(InventoryTemplate $template)
    {
        $inventarios = $template->inventarios()->count();
        $enCurso = $template->borradoresEnCurso()->count();

        if ($inventarios > 0 || $enCurso > 0) {
            $motivos = array_filter([
                $inventarios > 0 ? trans_choice('{1} 1 inventario|[2,*] :count inventarios', $inventarios) : null,
                $enCurso > 0 ? trans_choice('{1} 1 inventario en curso|[2,*] :count inventarios en curso', $enCurso) : null,
            ]);

            return redirect()->route('inventory-templates.index')
                ->with('danger', "No se puede eliminar «{$template->nombre}»: la usan " . implode(' y ', $motivos) . '.');
        }

        $template->delete();

        return redirect()->route('inventory-templates.index')
            ->with('success', "La plantilla «{$template->nombre}» fue eliminada.");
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
