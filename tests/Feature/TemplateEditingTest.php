<?php

namespace Tests\Feature;

use App\Http\Livewire\TemplateBuilder;
use App\Models\Condominio;
use App\Models\InventarioBorrador;
use App\Models\InventoryTemplate;
use App\Models\User;
use App\Services\Inventarios\InventarioFormulario;
use Database\Seeders\InventoryTemplateSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Livewire\Livewire;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class TemplateEditingTest extends TestCase
{
    use RefreshDatabase;

    private User $agente;
    private InventoryTemplate $plantilla;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RoleSeeder::class);
        $this->seed(InventoryTemplateSeeder::class);

        $this->agente = $this->usuario(RoleSeeder::AGENT);
        $this->plantilla = InventoryTemplate::where('nombre', 'Apartamento Tipo A')->firstOrFail();
    }

    private function usuario(string $rol): User
    {
        $user = User::create(['name' => $rol, 'email' => uniqid('u') . '@cartagenanorte.test', 'password' => Hash::make('x')]);
        $user->assignRole($rol);

        return $user;
    }

    public function test_listing_links_to_the_edit_page(): void
    {
        $this->actingAs($this->agente)->get(route('inventory-templates.index'))
            ->assertOk()
            ->assertSee(route('inventory-templates.edit', $this->plantilla), false);

        $this->actingAs($this->agente)->get(route('inventory-templates.edit', $this->plantilla))
            ->assertOk()
            ->assertSee('Los cambios aplican a los inventarios que se creen desde ahora');
    }

    public function test_only_users_who_manage_templates_can_edit(): void
    {
        $this->actingAs($this->usuario(RoleSeeder::ASSISTANT))
            ->get(route('inventory-templates.edit', $this->plantilla))
            ->assertForbidden();
    }

    public function test_sections_are_loaded_with_their_real_types(): void
    {
        $this->actingAs($this->agente);

        $secciones = Livewire::test(TemplateBuilder::class, ['plantillaId' => $this->plantilla->id])->get('secciones');

        $this->assertSame(
            ['entrada', 'hall', 'cocina', 'alcoba_principal', 'bano_principal', 'habitacion_adicional', 'bano_adicional'],
            array_column($secciones, 'tipo')
        );
    }

    public function test_editing_updates_the_same_template_without_touching_existing_inventories(): void
    {
        $this->actingAs($this->agente);
        $inventario = $this->inventarioDesdePlantilla();
        $habitacionesAntes = $inventario->propiedad->habitaciones()->count();

        Livewire::test(TemplateBuilder::class, ['plantillaId' => $this->plantilla->id])
            ->set('nombrePlantilla', 'Apartamento Tipo A (2025)')
            ->set('numeroHabitaciones', 2)
            ->call('guardarPlantilla')
            ->assertHasNoErrors();

        $plantilla = $this->plantilla->fresh();
        $this->assertSame('Apartamento Tipo A (2025)', $plantilla->nombre);
        $this->assertSame(3, (int) $plantilla->numero_habitaciones); // 2 adicionales + alcoba principal
        $this->assertSame(1, InventoryTemplate::where('nombre', 'like', 'Apartamento Tipo A%')->count(), 'no crea una plantilla nueva');

        // Inventarios nuevos usan la estructura editada…
        $nuevo = (new InventarioFormulario())->desdePlantilla($plantilla, $this->agente);
        $this->assertSame(2, collect($nuevo['secciones'])->where('tipo', 'habitacion_adicional')->count());

        // …y el inventario ya diligenciado conserva la suya.
        $this->assertSame($habitacionesAntes, $inventario->propiedad->habitaciones()->count());
    }

    public function test_unused_template_can_be_deleted_by_admin_only(): void
    {
        $sinUso = InventoryTemplate::where('id', '!=', $this->plantilla->id)->firstOrFail();

        // El agente gestiona plantillas pero no tiene templates.delete.
        $this->actingAs($this->agente)
            ->delete(route('inventory-templates.destroy', $sinUso))
            ->assertForbidden();

        $this->actingAs($this->usuario(RoleSeeder::ADMIN))
            ->delete(route('inventory-templates.destroy', $sinUso))
            ->assertRedirect(route('inventory-templates.index'))
            ->assertSessionHas('success');

        $this->assertSoftDeleted($sinUso);
    }

    public function test_template_used_by_an_inventory_cannot_be_deleted(): void
    {
        $this->actingAs($this->agente);
        $inventario = $this->inventarioDesdePlantilla();
        $inventario->delete(); // aun eliminado, el inventario la sigue referenciando

        $this->actingAs($this->usuario(RoleSeeder::ADMIN))
            ->delete(route('inventory-templates.destroy', $this->plantilla))
            ->assertSessionHas('danger');

        $this->assertNotSoftDeleted($this->plantilla);
    }

    public function test_template_with_an_inventory_in_progress_cannot_be_deleted(): void
    {
        InventarioBorrador::create(['user_id' => $this->agente->id, 'plantilla_id' => $this->plantilla->id, 'paso' => 2, 'estado' => []]);

        $this->actingAs($this->usuario(RoleSeeder::ADMIN))
            ->delete(route('inventory-templates.destroy', $this->plantilla))
            ->assertSessionHas('danger');

        $this->assertNotSoftDeleted($this->plantilla);
    }

    public function test_listing_shows_actions_according_to_permissions(): void
    {
        $this->actingAs($this->agente)->get(route('inventory-templates.index'))
            ->assertOk()
            ->assertSee(route('inventory-templates.create'), false)
            ->assertDontSee('action="' . route('inventory-templates.destroy', $this->plantilla) . '"', false);

        $soloVer = Role::create(['name' => 'Solo ver plantillas', 'guard_name' => 'web']);
        $soloVer->givePermissionTo('templates.list');

        $this->actingAs($this->usuario('Solo ver plantillas'))->get(route('inventory-templates.index'))
            ->assertOk()
            ->assertSee($this->plantilla->nombre)
            ->assertDontSee(route('inventory-templates.create'), false)
            ->assertDontSee(route('inventory-templates.edit', $this->plantilla), false);
    }

    public function test_livewire_save_requires_the_matching_permission(): void
    {
        $soloCrear = Role::create(['name' => 'Solo crear plantillas', 'guard_name' => 'web']);
        $soloCrear->givePermissionTo(['templates.list', 'templates.create']);
        $this->actingAs($this->usuario('Solo crear plantillas'));

        Livewire::test(TemplateBuilder::class, ['plantillaId' => $this->plantilla->id])
            ->set('nombrePlantilla', 'Cambio no autorizado')
            ->call('guardarPlantilla')
            ->assertForbidden();

        $this->assertNotSame('Cambio no autorizado', $this->plantilla->fresh()->nombre);
    }

    private function inventarioDesdePlantilla()
    {
        $formulario = new InventarioFormulario();
        $estado = $formulario->desdePlantilla($this->plantilla, $this->agente);
        $estado['inventario'] = array_merge($estado['inventario'], [
            'condominio' => (string) Condominio::create(['nombre' => 'Brisas'])->id, 'numero_contrato' => 'CTA', 'fmi' => '1',
            'arrendatario' => 'Juan', 'numero_identificacion_arrendatario' => '1', 'corre_electronico_arrendatario' => 'j@cartagenanorte.test',
            'inmueble' => 'A', 'numero_inmueble' => '1', 'torre' => '1', 'numero_apartamento' => '1', 'metros' => '1',
            'aires_acondicinados' => '0', 'controles_aires_acondicinados' => '0', 'ventiladores' => '0', 'numero_de_llaves' => '1',
            'numero_de_llaves_depositos' => '0', 'numero_de_llaves_habitaciones' => '0',
            'lectura_medidor_luz' => '1', 'lectura_medidor_agua' => '1', 'lectura_medidor_gas' => '1',
        ]);

        return $formulario->guardar($estado, $this->agente, null, $this->plantilla->id);
    }
}
