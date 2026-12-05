<?php

namespace Tests\Feature;

use App\Http\Livewire\DiligenciarInventario;
use App\Http\Livewire\InventoryApartmentLink;
use App\Http\Livewire\Pqrs\OwnerTable;
use App\Models\Apartment;
use App\Models\Condominio;
use App\Models\Inventario;
use App\Models\InventoryTemplate;
use App\Models\Owner;
use App\Models\Tenant;
use App\Models\User;
use App\Services\Inventarios\InventarioFormulario;
use App\Services\Inventarios\InventoryPropertyResolver;
use Database\Seeders\InventoryTemplateSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * Sprint 7: dirección generalizada de la unidad (agrupación + unidad) y
 * vinculación continua de inventarios con inmuebles: al crear el apartamento
 * (sugerencia que el operador confirma) y a mano desde el listado.
 */
class UnitAddressLinkingTest extends TestCase
{
    use RefreshDatabase;

    private User $agente;
    private User $contratista;
    private InventoryTemplate $plantilla;
    private Condominio $condominio;
    private Owner $owner;
    private InventoryPropertyResolver $resolver;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RoleSeeder::class);
        $this->seed(InventoryTemplateSeeder::class);

        $this->agente = $this->usuario(RoleSeeder::AGENT);
        $this->contratista = $this->usuario(RoleSeeder::CONTRACTOR);
        $this->plantilla = InventoryTemplate::where('nombre', 'Apartamento Tipo A')->firstOrFail();
        $this->condominio = Condominio::create(['nombre' => 'Serena del Mar - Burano']);
        $this->owner = Owner::create(['name' => 'María Ortiz', 'email' => 'owner@cartagenanorte.test', 'phone' => '3000000301']);
        $this->resolver = app(InventoryPropertyResolver::class);
    }

    // -------------------------------------------------------------------------
    // Dirección de la unidad
    // -------------------------------------------------------------------------

    public function test_tower_and_block_are_equivalent_but_manzana_and_house_are_not(): void
    {
        $bloque = $this->apartment('block', '5', 'apartment', '12');
        $this->apartment('manzana', '5', 'house', '12');

        $torre = $this->inventario(['grouping_type' => 'tower', 'torre' => '5', 'unit_type' => 'apartment', 'numero_apartamento' => '12']);
        $this->assertSame(InventoryPropertyResolver::LINKED, $this->resolver->linkOnSave($torre));
        $this->assertSame($bloque->id, $torre->fresh()->apartment_id);

        $casa = $this->inventario(['grouping_type' => 'manzana', 'torre' => '5', 'unit_type' => 'apartment', 'numero_apartamento' => '12']);
        $this->assertSame(InventoryPropertyResolver::NO_MATCH, $this->resolver->linkOnSave($casa));
    }

    public function test_a_unit_without_grouping_only_matches_a_unit_without_grouping(): void
    {
        $local = $this->apartment(null, null, 'commercial', '4');
        $this->apartment('tower', '1', 'commercial', '4');

        $inventario = $this->inventario(['grouping_type' => '', 'torre' => 'ignorado', 'unit_type' => 'commercial', 'numero_apartamento' => '4']);

        $this->assertNull($inventario->grouping_type);
        $this->assertSame('', $inventario->torre);
        $this->assertSame('Local 4', $inventario->unit_label);
        $this->assertSame(InventoryPropertyResolver::LINKED, $this->resolver->linkOnSave($inventario));
        $this->assertSame($local->id, $inventario->fresh()->apartment_id);
    }

    public function test_the_field_form_requires_the_grouping_number_and_keeps_no_grouping_when_editing(): void
    {
        $this->actingAs($this->agente);
        $componente = Livewire::test(DiligenciarInventario::class)->call('seleccionarPlantilla', $this->plantilla->id)
            ->assertSet('inventario.grouping_type', 'tower')
            ->assertSet('inventario.unit_type', 'apartment');
        foreach ($this->datosBasicos(['torre' => '']) as $campo => $valor) {
            $componente->set("inventario.{$campo}", $valor);
        }
        $componente->call('irAPaso', 3)->assertHasErrors('inventario.torre');

        $componente->set('inventario.grouping_type', '')->set('inventario.unit_type', 'house')
            ->call('irAPaso', 3)->assertHasNoErrors()
            ->call('irAPaso', 4)->set('tiene_vehiculos', 'No')
            ->call('guardarInventario')->assertHasNoErrors();

        $inventario = Inventario::latest('id')->firstOrFail();
        $this->assertNull($inventario->grouping_type);
        $this->assertSame('house', $inventario->unit_type);
        $this->assertSame('', (new InventarioFormulario())->desdeInventario($inventario)['inventario']['grouping_type']);
    }

    public function test_backfill_marks_existing_apartments_as_blocks_and_inventories_as_towers(): void
    {
        $apartment = $this->apartment('block', '3', 'apartment', '401');
        $inventario = $this->inventario();
        DB::table('apartments')->where('id', $apartment->id)->update(['grouping_type' => null]);
        DB::table('inventarios')->where('id', $inventario->id)->update(['grouping_type' => null]);

        $migracion = require database_path('migrations/2026_12_04_130000_generalize_unit_address.php');
        $migracion->backfill();
        $migracion->backfill();

        $this->assertSame('block', $apartment->fresh()->grouping_type);
        $this->assertSame('apartment', $apartment->fresh()->unit_type);
        $this->assertSame('tower', $inventario->fresh()->grouping_type);
        $this->assertSame('Torre 3 · Apto 401', $inventario->fresh()->unit_label);
    }

    public function test_the_document_shows_the_unit_address(): void
    {
        $inventario = $this->inventario(['grouping_type' => 'manzana', 'torre' => '5', 'unit_type' => 'house', 'numero_apartamento' => '12']);

        $this->actingAs($this->agente)->get(route('view-document', $inventario))->assertOk()->assertSee('Manzana 5 · Casa 12');
    }

    // -------------------------------------------------------------------------
    // Al crear un apartamento
    // -------------------------------------------------------------------------

    public function test_creating_an_apartment_suggests_matching_inventories_without_linking_them(): void
    {
        $coincide = $this->inventario(['torre' => '3', 'numero_apartamento' => '401']);
        $otro = $this->inventario(['torre' => '3', 'numero_apartamento' => '402']);

        $componente = $this->crearApartamento(['bloque' => ' 3', 'apartmentNumber' => '401'])
            ->assertHasNoErrors()
            ->assertSee('Encontramos 1 inventario de esta unidad');

        $this->assertSame([$coincide->id], array_column($componente->get('suggestedInventories'), 'id'));
        $this->assertNull($coincide->fresh()->apartment_id);

        $apartment = Apartment::latest('id')->firstOrFail();
        $this->assertSame('tower', $apartment->grouping_type);

        $componente->call('linkSuggestedInventory', $coincide->id)->assertSet('suggestedInventories', []);
        $this->assertSame($apartment->id, $coincide->fresh()->apartment_id);
        $this->assertSame(Inventario::LINK_CONFIRMED_ON_APARTMENT, $coincide->fresh()->apartment_link_method);

        // Un inventario que no fue sugerido no se puede vincular por este camino.
        $componente->call('linkSuggestedInventory', $otro->id)->assertStatus(404);
        $this->assertNull($otro->fresh()->apartment_id);
    }

    public function test_an_inventory_already_linked_is_not_suggested_again(): void
    {
        $vinculado = $this->inventario(['torre' => '3', 'numero_apartamento' => '401']);
        $vinculado->forceFill(['apartment_id' => $this->apartment('tower', '9', 'apartment', '1')->id])->save();

        $this->crearApartamento(['bloque' => '3', 'apartmentNumber' => '401'])->assertSet('suggestedInventories', []);
    }

    public function test_a_property_can_be_created_without_tenant_or_with_an_existing_one(): void
    {
        $this->crearApartamento(['bloque' => '3', 'apartmentNumber' => '401'])->assertHasNoErrors();
        $this->assertSame(0, Tenant::count());

        $existente = Tenant::create(['name' => 'Juan Castro', 'document_type' => 'cedula', 'document_number' => '1143000001']);
        $this->crearApartamento([
            'bloque' => '3', 'apartmentNumber' => '402',
            'tenantName' => 'Juan Castro', 'tenantDocumentType' => 'cedula', 'tenantDocumentNumber' => '1143000001',
        ])->assertHasNoErrors();

        $this->assertSame(1, Tenant::count());
        $this->assertTrue($existente->apartments()->where('numero_apartamento', '402')->exists());

        $this->crearApartamento(['bloque' => '3', 'apartmentNumber' => '403', 'tenantDocumentNumber' => '999'])
            ->assertHasErrors(['tenantName', 'tenantDocumentType']);
    }

    // -------------------------------------------------------------------------
    // Vinculación manual
    // -------------------------------------------------------------------------

    public function test_staff_link_an_inventory_by_hand_and_can_correct_it(): void
    {
        $inventario = $this->inventario(['condominio' => 'Burano']); // dato v1: no se vincula solo
        $correcto = $this->apartment('tower', '3', 'apartment', '401');
        $equivocado = $this->apartment('tower', '4', 'apartment', '401');

        $this->actingAs($this->agente)->get(route('inventarios.index'))->assertOk()->assertSeeLivewire(InventoryApartmentLink::class);

        Livewire::test(InventoryApartmentLink::class)
            ->dispatch('link-inventory', inventarioId: $inventario->id)
            ->assertSet('open', true)
            ->set('condominioId', $this->condominio->id)
            ->set('search', '401')
            ->assertSee('Torre 3 · Apto 401')
            ->call('link', $equivocado->id)
            ->assertRedirect(route('inventarios.index'));

        $this->assertSame($equivocado->id, $inventario->fresh()->apartment_id);
        $this->assertSame(Inventario::LINK_MANUAL, $inventario->fresh()->apartment_link_method);

        Livewire::test(InventoryApartmentLink::class)
            ->dispatch('link-inventory', inventarioId: $inventario->id)
            ->call('link', $correcto->id);

        $this->assertSame($correcto->id, $inventario->fresh()->apartment_id);
        $this->assertDatabaseHas('system_logs', ['evento' => 'inventario.vinculado', 'descripcion' => "{$this->agente->name} vinculó el inventario #{$inventario->id} al inmueble #{$correcto->id} (Serena del Mar - Burano · Torre 3 · Apto 401); antes estaba vinculado al #{$equivocado->id}."]);

        Livewire::test(InventoryApartmentLink::class)
            ->dispatch('link-inventory', inventarioId: $inventario->id)
            ->call('unlink');

        $this->assertNull($inventario->fresh()->apartment_id);
        $this->assertDatabaseHas('system_logs', ['evento' => 'inventario.desvinculado']);
    }

    public function test_the_modal_suggests_the_exact_match(): void
    {
        $inventario = $this->inventario(['torre' => '3', 'numero_apartamento' => '401']);
        $this->apartment('block', '3', 'apartment', '401');

        $this->actingAs($this->agente);
        Livewire::test(InventoryApartmentLink::class)
            ->dispatch('link-inventory', inventarioId: $inventario->id)
            ->assertSee('Coincide con');
    }

    public function test_linking_by_hand_requires_managing_owners(): void
    {
        $inventario = $this->inventario();
        $apartment = $this->apartment('tower', '3', 'apartment', '401');

        $this->actingAs($this->contratista);
        Livewire::test(InventoryApartmentLink::class)
            ->dispatch('link-inventory', inventarioId: $inventario->id)
            ->assertForbidden();
        Livewire::test(InventoryApartmentLink::class)
            ->set('inventarioId', $inventario->id)
            ->call('link', $apartment->id)
            ->assertForbidden();

        $this->assertNull($inventario->fresh()->apartment_id);
    }

    // -------------------------------------------------------------------------
    // Helpers
    // -------------------------------------------------------------------------

    private function crearApartamento(array $datos)
    {
        $this->actingAs($this->agente);
        $componente = Livewire::test(OwnerTable::class)
            ->call('showAddPropertyForm', $this->owner->id)
            ->set('selectedCondominioId', $this->condominio->id);

        foreach ($datos as $campo => $valor) {
            $componente->set($campo, $valor);
        }

        return $componente->call('saveProperty');
    }

    private function datosBasicos(array $overrides = []): array
    {
        return array_merge([
            'inventory_type' => Inventario::TYPE_MOVE_IN,
            'condominio' => (string) $this->condominio->id, 'numero_contrato' => 'CTA-326', 'fmi' => '060-397363',
            'arrendatario' => 'Juan Castro', 'numero_identificacion_arrendatario' => '1077084200',
            'corre_electronico_arrendatario' => 'juan@cartagenanorte.test', 'inmueble' => 'Burano',
            'numero_inmueble' => '372', 'grouping_type' => 'tower', 'torre' => '3', 'unit_type' => 'apartment', 'numero_apartamento' => '401', 'metros' => '71',
            'aires_acondicinados' => '2', 'controles_aires_acondicinados' => '2', 'ventiladores' => '0',
            'numero_de_llaves' => '2', 'numero_de_llaves_depositos' => '0', 'numero_de_llaves_habitaciones' => '2',
            'lectura_medidor_luz' => '12345', 'lectura_medidor_agua' => '678.5', 'lectura_medidor_gas' => '90',
        ], $overrides);
    }

    private function inventario(array $overrides = []): Inventario
    {
        $formulario = new InventarioFormulario();
        $estado = $formulario->desdePlantilla($this->plantilla, $this->agente);
        $estado['inventario'] = array_merge($estado['inventario'], $this->datosBasicos($overrides));

        return $formulario->guardar($estado, $this->agente, null, $this->plantilla->id);
    }

    private function apartment(?string $groupingType, ?string $bloque, string $unitType, string $numero): Apartment
    {
        return Apartment::create([
            'owner_id' => $this->owner->id,
            'condominio_id' => $this->condominio->id,
            'grouping_type' => $groupingType,
            'bloque' => $bloque,
            'unit_type' => $unitType,
            'numero_apartamento' => $numero,
        ]);
    }

    private function usuario(string $rol): User
    {
        $user = User::create(['name' => $rol, 'email' => uniqid('u') . '@cartagenanorte.test', 'password' => Hash::make('x')]);
        $user->assignRole($rol);

        return $user;
    }
}
