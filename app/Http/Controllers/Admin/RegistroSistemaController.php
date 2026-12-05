<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\RegistroSistema;
use App\Models\User;
use Illuminate\Http\Request;

/**
 * Registro del sistema: errores, actividad y accesos. Solo el Super
 * Administrador (habilidad system.logs, ver CatalogoPermisos::VER_REGISTROS).
 */
class RegistroSistemaController extends Controller
{
    public function index(Request $request)
    {
        $filtros = $request->validate([
            'tipo' => ['nullable', 'in:error,actividad,acceso'],
            'nivel' => ['nullable', 'string', 'max:20'],
            'usuario' => ['nullable', 'integer'],
            'q' => ['nullable', 'string', 'max:200'],
            'desde' => ['nullable', 'date'],
            'hasta' => ['nullable', 'date'],
        ]);

        $registros = RegistroSistema::query()
            ->when($filtros['tipo'] ?? null, fn ($q, $tipo) => $q->where('tipo', $tipo))
            ->when($filtros['nivel'] ?? null, fn ($q, $nivel) => $q->where('nivel', $nivel))
            ->when($filtros['usuario'] ?? null, fn ($q, $id) => $q->where('user_id', $id))
            ->when($filtros['q'] ?? null, function ($q, $texto) {
                $q->where(function ($q) use ($texto) {
                    $like = '%' . addcslashes($texto, '%_\\') . '%';
                    $q->where('descripcion', 'like', $like)
                        ->orWhere('evento', 'like', $like)
                        ->orWhere('excepcion', 'like', $like)
                        ->orWhere('url', 'like', $like)
                        ->orWhere('user_name', 'like', $like);
                });
            })
            ->when($filtros['desde'] ?? null, fn ($q, $d) => $q->where('created_at', '>=', $d . ' 00:00:00'))
            ->when($filtros['hasta'] ?? null, fn ($q, $h) => $q->where('created_at', '<=', $h . ' 23:59:59'))
            ->orderByDesc('id')
            ->paginate(50)
            ->withQueryString();

        // Cuántas veces ocurrió cada error de la página en los últimos 7 días.
        $huellas = $registros->getCollection()->pluck('huella')->filter()->unique();
        $repeticiones = $huellas->isEmpty() ? collect() : RegistroSistema::whereIn('huella', $huellas)
            ->where('created_at', '>=', now()->subDays(7))
            ->selectRaw('huella, COUNT(*) as total')
            ->groupBy('huella')
            ->pluck('total', 'huella');

        $resumen = [
            'errores24' => RegistroSistema::where('tipo', RegistroSistema::TIPO_ERROR)->where('created_at', '>=', now()->subDay())->count(),
            'actividadHoy' => RegistroSistema::where('tipo', RegistroSistema::TIPO_ACTIVIDAD)->where('created_at', '>=', today())->count(),
            'usuariosHoy' => RegistroSistema::where('created_at', '>=', today())->whereNotNull('user_id')->distinct()->count('user_id'),
            'fallidos24' => RegistroSistema::whereIn('evento', ['login.fallido', 'login.bloqueado'])->where('created_at', '>=', now()->subDay())->count(),
        ];

        return view('admin.registro-sistema.index', [
            'registros' => $registros,
            'repeticiones' => $repeticiones,
            'resumen' => $resumen,
            'filtros' => $filtros,
            'usuarios' => User::orderBy('name')->get(['id', 'name']),
            'niveles' => RegistroSistema::query()->distinct()->orderBy('nivel')->pluck('nivel'),
        ]);
    }
}
