<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Inventario;
use App\Models\InventarioBorrador;
use Illuminate\Http\Request;
use App\Models\Condominio;
use App\Models\InventoryTemplate;
use Carbon\Carbon;
use Illuminate\Support\Facades\Crypt;
use App\Models\Propiedad;

class InventarioController extends Controller
{
    /**
     * Display a listing of the resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function index()
    {
        // OPTIMIZATION: Paginación y eager loading para evitar traer miles de registros
        $inventarios = Inventario::with(['agenteInmobiliario', 'propiedad'])
            ->orderBy('created_at', 'desc')
            // Desempate estable: con fechas iguales (p. ej. datos migrados) la
            // paginación repetía u omitía inventarios entre páginas.
            ->orderBy('id', 'desc')
            ->paginate(20);

        return view('inventarios.index', compact('inventarios'));
    }

    /**
     * Show the form for creating a new resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function create(string $tipo_de_propiedad)
    {
        $fecha_de_hoy = Carbon::now()->toDayDateTimeString();
        $condominios = Condominio::all();

        return view('inventarios.create', compact('fecha_de_hoy', 'condominios', 'tipo_de_propiedad'));
    }

    /**
     * Store a newly created resource in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\Response
     */
    public function store(Request $request)
    {
        //
    }

    /**
     * Display the specified resource.
     *
     * @param  \App\Models\Inventario  $inventario
     * @return \Illuminate\Http\Response
     */
    public function show(Inventario $inventario)
    {
        //
    }

    /**
     * Show the form for editing the specified resource.
     *
     * @param  \App\Models\Inventario  $inventario
     * @return \Illuminate\Http\Response
     */
    public function edit(Inventario $inventario)
    {
        //
    }

    /**
     * Update the specified resource in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  \App\Models\Inventario  $inventario
     * @return \Illuminate\Http\Response
     */
    public function update(Request $request, Inventario $inventario)
    {
        //
    }

    /**
     * Remove the specified resource from storage.
     *
     * @param  \App\Models\Inventario  $inventario
     * @return \Illuminate\Http\Response
     */
    public function destroy(Inventario $inventario)
    {
        //
    }

    public function informacionPropiedad(Inventario $inventario)
    {
        $this->authorize('update', $inventario);

        return view('inventarios.informacion-propiedad', compact('inventario'));
    }

    public function informacionHabitacion(Propiedad $propiedad)
    {
        $this->authorize('update', $propiedad->inventario);

        return view('inventarios.habitaciones.create', compact('propiedad'));
    }

    public function observacionPropiedad(Propiedad $propiedad) {
        $this->authorize('update', $propiedad->inventario);

        return view('inventarios.propiedad.observaciones', compact('propiedad'));
    }

    public function verObservaciones(Inventario $inventario)
    {
        return view('inventarios.observaciones.show', compact('inventario'));
    }

    public function informacionBanos(Propiedad $propiedad)
    {
        $this->authorize('update', $propiedad->inventario);

        return view('inventarios.banos.create', compact('propiedad'));
    }

    //Gestion de la plantilla de inventarios
    public function manageTemplates()
    {
        $templates = InventoryTemplate::orderBy('created_at', 'desc')->get();

        return view('inventarios.plantillas.index', compact('templates'));
    }

    public function createTemplate()
    {
        return view('inventarios.plantillas.create');
    }

    // Diligenciamiento del nuevo inventario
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

    public function editnewFormatInventory($inventory)
    {
        $this->authorize('update', Inventario::findOrFail($inventory));

        return view('inventarios.nuevo.editar', compact('inventory'));
    }
}