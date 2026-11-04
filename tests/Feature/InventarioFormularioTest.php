<?php

namespace Tests\Feature;

use App\Models\Habitacion;
use App\Models\Inventario;
use App\Models\InventoryTemplate;
use App\Models\User;
use App\Services\Inventarios\InventarioFormulario;
use Database\Seeders\InventoryTemplateSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class InventarioFormularioTest extends TestCase
{
    use RefreshDatabase;

    private InventarioFormulario $formulario;
    private User $user;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(InventoryTemplateSeeder::class);
        $this->formulario = new InventarioFormulario();
        $this->user = User::create(['name' => 'Agente', 'email' => 'agente@cartagenanorte.test', 'password' => Hash::make('x')]);
    }

    private function estadoDe(string $plantilla): array
    {
        $estado = $this->formulario->desdePlantilla(InventoryTemplate::where('nombre', $plantilla)->firstOrFail(), $this->user);
        $estado['inventario'] = array_merge($estado['inventario'], [
            'condominio' => '1', 'numero_contrato' => 'CTA-1', 'fmi' => '060-1', 'arrendatario' => 'Juan Castro',
            'numero_identificacion_arrendatario' => '1143', 'corre_electronico_arrendatario' => 'j@cartagenanorte.test',
            'inmueble' => 'Apto', 'numero_inmueble' => '10-202', 'torre' => '10', 'numero_apartamento' => '202',
            'metros' => '71', 'aires_acondicinados' => '2', 'controles_aires_acondicinados' => '2', 'ventiladores' => '1',
            'numero_de_llaves' => '2', 'numero_de_llaves_depositos' => '0', 'numero_de_llaves_habitaciones' => '3',
            'lectura_medidor_luz' => '1000', 'lectura_medidor_agua' => '200', 'lectura_medidor_gas' => '30',
        ]);

        return $estado;
    }

    private function claveDe(array $estado, string $titulo): string
    {
        return collect($estado['secciones'])->firstWhere('titulo', $titulo)['key'];
    }

    public function test_sections_and_types_come_from_the_template(): void
    {
        $estado = $this->estadoDe('Apartamento Tipo E');

        $this->assertSame([
            'entrada', 'hall', 'cocina', 'alcoba_principal', 'bano_principal',
            'habitacion_adicional', 'habitacion_adicional', 'habitacion_adicional',
            'bano_adicional', 'bano_adicional',
        ], array_column($estado['secciones'], 'tipo'));
    }

    public function test_each_extra_room_and_bathroom_keeps_its_own_values(): void
    {
        $estado = $this->estadoDe('Apartamento Tipo E');
        $estado['valores'][$this->claveDe($estado, 'Habitación Adicional 1')]['puerta'] = 'Malo';
        $estado['valores'][$this->claveDe($estado, 'Habitación Adicional 2')]['puerta'] = 'Regular';
        $estado['valores'][$this->claveDe($estado, 'Baño Adicional / Social 2')]['puerta'] = 'Malo';

        $plantillaId = InventoryTemplate::where('nombre', 'Apartamento Tipo E')->value('id');
        $inventario = $this->formulario->guardar($estado, $this->user, null, $plantillaId);

        $habitaciones = $inventario->propiedad->habitaciones()->orderBy('id')->get();
        $this->assertSame(['Habitación Adicional 1', 'Habitación Adicional 2', 'Habitación Adicional 3'], $habitaciones->pluck('nombre')->all());
        $this->assertSame(['Malo', 'Regular', 'Bueno'], $habitaciones->pluck('puerta')->all());
        $this->assertSame(['Bueno', 'Malo'], $inventario->propiedad->banosAdicionales()->orderBy('id')->pluck('puerta')->all());

        // La alcoba principal NO se duplica como habitación adicional.
        $this->assertSame(3, $habitaciones->count());
        $this->assertSame((int) $plantillaId, (int) $inventario->plantilla_id);
        $this->assertSame(0, (int) $inventario->estado);
    }

    public function test_optional_sections_are_stored_without_overwriting_the_entrance(): void
    {
        $estado = $this->estadoDe('Casa Grande');
        $estado['valores'][$this->claveDe($estado, 'Entrada Principal')]['pisos'] = 'Bueno';
        $estado['valores'][$this->claveDe($estado, 'Patio / Zona de Ropas')]['pisos'] = 'Malo';
        $estado['valores'][$this->claveDe($estado, 'Estudio / Hall de TV')]['pintura'] = 'Regular';

        $inventario = $this->formulario->guardar($estado, $this->user);

        $this->assertSame('Bueno', $inventario->propiedad->pisos);
        $extras = $inventario->seccionesExtra->keyBy('tipo');
        $this->assertSame('Malo', $extras['patio']->valores['pisos']);
        $this->assertSame('Regular', $extras['estudio']->valores['pintura']);
    }

    public function test_editing_round_trip_updates_rows_in_place_and_removes_deleted_sections(): void
    {
        $inventario = $this->formulario->guardar($this->estadoDe('Apartamento Tipo E'), $this->user);
        $idsOriginales = $inventario->propiedad->habitaciones()->orderBy('id')->pluck('id')->all();

        $estado = $this->formulario->desdeInventario($inventario->fresh());
        $this->assertCount(10, $estado['secciones']);

        // Cambiar la segunda habitación y quitar la tercera.
        $segunda = "hab_{$idsOriginales[1]}";
        $estado['valores'][$segunda]['ventana'] = 'Malo';
        $estado['secciones'] = array_values(array_filter($estado['secciones'], fn ($s) => $s['key'] !== "hab_{$idsOriginales[2]}"));

        $this->formulario->guardar($estado, $this->user, $inventario->fresh());

        $this->assertSame([$idsOriginales[0], $idsOriginales[1]], Habitacion::where('propiedad_id', $inventario->propiedad->id)->orderBy('id')->pluck('id')->all());
        $this->assertSame('Malo', Habitacion::find($idsOriginales[1])->ventana);
    }

    public function test_observations_keep_their_section_after_reloading(): void
    {
        $estado = $this->estadoDe('Apartamento Tipo A');
        $clave = $this->claveDe($estado, 'Habitación Adicional 1');
        $estado['observaciones'] = [
            ['seccion' => null, 'texto' => 'Entrega con pintura nueva', 'imagen' => null],
            ['seccion' => $clave, 'texto' => 'Vidrio rayado', 'imagen' => null],
        ];

        $inventario = $this->formulario->guardar($estado, $this->user);
        $recargado = $this->formulario->desdeInventario($inventario->fresh());

        $porTexto = collect($recargado['observaciones'])->keyBy('texto');
        $this->assertNull($porTexto['Entrega con pintura nueva']['seccion']);
        $this->assertSame('Habitación Adicional 1', $porTexto['Vidrio rayado']['seccion_titulo']);
        $this->assertNotNull($porTexto['Vidrio rayado']['seccion']);
    }

    public function test_v1_inventory_left_without_inspection_can_be_completed(): void
    {
        // Inventario v1 a medias: datos generales guardados, sin propiedad.
        $v1 = $this->formulario->guardar($this->estadoDe('Apartamento Tipo A'), $this->user)->replicate();
        $v1->save();
        $this->assertNull($v1->propiedad);

        $estado = $this->formulario->desdeInventario($v1->fresh());
        $this->assertSame(InventarioFormulario::TIPOS_PRINCIPALES, array_column($estado['secciones'], 'tipo'));
        $this->assertSame('Bueno', $estado['valores']['cocina']['estufa_cocina']);

        $estado['valores']['cocina']['estufa_cocina'] = 'Malo';
        $completado = $this->formulario->guardar($estado, $this->user, $v1->fresh());

        $this->assertSame('Malo', $completado->propiedad->estufa_cocina);
        $this->assertSame('pendiente_firma', $completado->getEstado());
    }

    public function test_v1_values_are_normalized_when_editing(): void
    {
        $inventario = $this->formulario->guardar($this->estadoDe('Apartamento Tipo A'), $this->user);
        Inventario::whereKey($inventario->id)->update(['garaje' => 'si', 'ventiladores' => 'NA']);
        $inventario->propiedad->forceFill(['puerta_principal' => 'bueno'])->save();

        $estado = $this->formulario->desdeInventario($inventario->fresh());

        $this->assertSame('Sí', $estado['inventario']['garaje']);
        $this->assertSame('', $estado['inventario']['ventiladores'], 'lo no interpretable queda para completar');
        $this->assertSame('Bueno', $estado['valores']['entrada']['puerta_principal']);
    }
}
