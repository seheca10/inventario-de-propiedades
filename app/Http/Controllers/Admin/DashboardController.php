<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Inventario;
use App\Models\User;
use Carbon\Carbon;

class DashboardController extends Controller
{
    public function home()
    {
        $inicioSemana = Carbon::now()->startOfWeek();
        $finSemana = Carbon::now()->endOfWeek();

        // Inventarios de la semana (tabla y gráfico por tipo de propiedad).
        $inventarios = Inventario::whereBetween('created_at', [$inicioSemana, $finSemana])
            ->with(['propiedad.habitaciones', 'propiedad.observaciones', 'firma'])
            ->orderBy('created_at', 'desc')
            ->orderBy('id', 'desc')
            ->get();

        // Antes las etiquetas iban [Casas, Apartamentos] y los datos al revés.
        $graficoTipos = [
            'labels' => ['Apartamentos', 'Casas'],
            'data' => [
                $inventarios->where('tipo_de_propiedad', 'Apartamento')->count(),
                $inventarios->where('tipo_de_propiedad', 'Casa')->count(),
            ],
            'colors' => ['#4BC0C0', '#99FF99'],
        ];

        // Inventarios por asesor en los últimos 30 días. Antes contaba todos los
        // inventarios del asesor (de cualquier fecha) y dependía de una relación rota.
        $porAsesor = Inventario::where('created_at', '>=', Carbon::now()->subDays(30))
            ->selectRaw('user_id, COUNT(*) as total')
            ->groupBy('user_id')
            ->orderByDesc('total')
            ->get();
        $nombres = User::whereIn('id', $porAsesor->pluck('user_id'))->pluck('name', 'id');

        $graficoAsesores = [
            'labels' => $porAsesor->map(fn ($fila) => $nombres[$fila->user_id] ?? 'Usuario eliminado')->values()->all(),
            'data' => $porAsesor->pluck('total')->map(fn ($total) => (int) $total)->values()->all(),
            'colors' => ['#FF6384', '#36A2EB', '#FFCE56', '#4BC0C0', '#99FF99'],
        ];

        return view('admin.home', compact('inventarios', 'graficoTipos', 'graficoAsesores'));
    }
}
