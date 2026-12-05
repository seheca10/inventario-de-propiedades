<?php

namespace Database\Seeders;

use App\Config\TemplatePresets;
use App\Models\InventoryTemplate;
use App\Services\SeccionFields;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Crea las plantillas de inventario predefinidas en App\Config\TemplatePresets.
 *
 * Replica exactamente el formato con el que TemplateBuilder::guardarPlantilla()
 * persiste los items (area_tipo, area_nombre = título de la sección, orden = índice),
 * para que estas plantillas se puedan abrir y editar desde la UI sin diferencias.
 *
 * Es idempotente por nombre: si la plantilla ya existe no la toca, para no pisar
 * ajustes que el equipo haya hecho desde la interfaz.
 */
class InventoryTemplateSeeder extends Seeder
{
    /**
     * Mismo mapa que TemplateBuilder::determinarAreaTipo().
     */
    private const AREA_TYPE_BY_SECTION = [
        'alcoba_principal' => 'habitacion',
        'habitacion_adicional' => 'habitacion',
        'bano_principal' => 'bano',
        'bano_adicional' => 'bano',
    ];

    public function run(): void
    {
        foreach (TemplatePresets::getPresets() as $propertyType => $presets) {
            foreach ($presets as $preset) {
                $this->createTemplateFromPreset($propertyType, $preset);
            }
        }
    }

    private function createTemplateFromPreset(string $propertyType, array $preset): void
    {
        if (InventoryTemplate::where('nombre', $preset['nombre'])->exists()) {
            return;
        }

        $sections = $this->buildSections($preset);
        $sectionTypes = array_column($sections, 'tipo');

        // Igual que en TemplateBuilder: el total incluye la alcoba y el baño principal.
        $totalRooms = $preset['habitaciones_adicionales'] + (in_array('alcoba_principal', $sectionTypes, true) ? 1 : 0);
        $totalBathrooms = $preset['banos_adicionales'] + (in_array('bano_principal', $sectionTypes, true) ? 1 : 0);

        DB::transaction(function () use ($preset, $propertyType, $sections, $totalRooms, $totalBathrooms) {
            $template = InventoryTemplate::create([
                'nombre' => $preset['nombre'],
                'tipo_de_propiedad' => $propertyType,
                'numero_habitaciones' => $totalRooms,
                'numero_banos' => $totalBathrooms,
            ]);

            foreach ($sections as $order => $section) {
                foreach (array_keys(SeccionFields::getFieldsForSection($section['tipo'])) as $field) {
                    $template->items()->create([
                        'area_tipo' => self::AREA_TYPE_BY_SECTION[$section['tipo']] ?? 'propiedad',
                        'area_nombre' => $section['titulo'],
                        'campo' => $field,
                        'valor_predeterminado' => 'Bueno',
                        'orden' => $order,
                    ]);
                }
            }
        });
    }

    /**
     * Secciones comunes + habitaciones y baños adicionales numerados,
     * con los mismos títulos que genera TemplateBuilder::crearSeccion().
     *
     * @return array<int, array{tipo: string, titulo: string}>
     */
    private function buildSections(array $preset): array
    {
        $labels = SeccionFields::getSeccionesDisponibles();
        $sections = [];

        foreach ($preset['secciones_comunes'] as $type) {
            $sections[] = ['tipo' => $type, 'titulo' => $labels[$type]];
        }

        for ($i = 1; $i <= $preset['habitaciones_adicionales']; $i++) {
            $sections[] = ['tipo' => 'habitacion_adicional', 'titulo' => "{$labels['habitacion_adicional']} {$i}"];
        }

        for ($i = 1; $i <= $preset['banos_adicionales']; $i++) {
            $sections[] = ['tipo' => 'bano_adicional', 'titulo' => "{$labels['bano_adicional']} {$i}"];
        }

        return $sections;
    }
}
