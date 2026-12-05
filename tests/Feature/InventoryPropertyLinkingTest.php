<?php

namespace Tests\Feature;

use App\Http\Livewire\DiligenciarInventario;
use App\Models\Apartment;
use App\Models\Condominio;
use App\Models\Inventario;
use App\Models\InventoryTemplate;
use App\Models\Owner;
use App\Models\PqrsTicket;
use App\Models\Tenant;
use App\Models\User;
use App\Services\Inventarios\InventarioFormulario;
use App\Services\Inventarios\InventoryPropertyResolver;
use Database\Seeders\InventoryTemplateSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * Sprint 7: tipo de inventario (entrega / recepción) y vínculo del inventario
 * con su inmueble y su arrendatario del módulo PQRS.
 */
class InventoryPropertyLinkingTest extends TestCase
{
    use RefreshDatabase;

    private User $agente;
    private InventoryTemplate $plantilla;
    private Condominio $condominio;
    private Owner $owner;
    private InventoryPropertyResolver $resolver;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RoleSeeder::class);
        $this->seed(InventoryTemplateSeeder::class);

        $this->agente = User::create(['name' => 'Agente', 'email' => 'agente@cartagenanorte.test', 'password' => Hash::make('x')]);
        $this->agente->assignRole(RoleSeeder::AGENT);
        $this->plantilla = InventoryTemplate::where('nombre', 'Apartamento Tipo A')->firstOrFail();
        $this->condominio = Condominio::create(['nombre' => 'Serena del Mar - Burano']);
        $this->owner = Owner::create(['name' => 'María Ortiz', 'email' => 'owner@cartagenanorte.test', 'phone' => '3000000301']);
        $this->resolver = app(InventoryPropertyResolver::class);
    }

    // -------------------------------------------------------------------------
    // Tipo de inventario
    // -------------------------------------------------------------------------

    public function test_a_new_inventory_requires_choosing_its_type(): void
    {
        $this->actingAs($this->agente);

        Livewire::test(DiligenciarInventario::class)
            ->call('seleccionarPlantilla', $this->plantilla->id)
            ->assertSet('inventario.inventory_type', '')
            ->call('irAPaso', 3)
            ->assertHasErrors('inventario.inventory_type')
            ->assertSet('paso', 2);
    }

    public function test_existing_inventories_are_move_in_and_the_type_drives_the_default_payer(): void
    {
        $existente = $this->inventario(['inventory_type' => '']);
        $this->assertSame(Inventario::TYPE_MOVE_IN, $existente->fresh()->inventory_type);
        $this->assertSame('Entrega', $existente->inventory_type_label);
        $this->assertSame(PqrsTicket::COST_BEARER_OWNER, $existente->default_cost_bearer);
        $this->assertSame(Inventario::TYPE_MOVE_IN, (new InventarioFormulario())->desdeInventario($existente->fresh())['inventario']['inventory_type']);

        $recepcion = $this->inventario(['inventory_type' => Inventario::TYPE_MOVE_OUT]);
        $this->assertSame('Recepción', $recepcion->inventory_type_label);
        $this->assertSame(PqrsTicket::COST_BEARER_TENANT, $recepcion->default_cost_bearer);
    }

    public function test_the_document_shows_the_inventory_type(): void
    {
        $inventario = $this->inventario(['inventory_type' => Inventario::TYPE_MOVE_OUT]);

        $this->actingAs($this->agente)
            ->get(route('view-document', $inventario))
            ->assertOk()
            ->assertSee('Inventario de recepción del inmueble');
    }

    // -------------------------------------------------------------------------
    // Resolución del inmueble
    // -------------------------------------------------------------------------

    public function test_saving_from_the_field_form_links_the_apartment_and_the_tenant(): void
    {
        $apartment = $this->apartment('3', '401');
        $tenant = $this->tenant('1077084200', $apartment);

        $this->actingAs($this->agente);
        $componente = Livewire::test(DiligenciarInventario::class)->call('seleccionarPlantilla', $this->plantilla->id);
        foreach ($this->datosBasicos(['torre' => ' 3', 'numero_apartamento' => '401 ', 'numero_identificacion_arrendatario' => '1.077.084.200']) as $campo => $valor) {
            $componente->set("inventario.{$campo}", $valor);
        }
        $componente->call('irAPaso', 3)->call('irAPaso', 4)->set('tiene_vehiculos', 'No')
            ->call('guardarInventario')->assertHasNoErrors();

        $inventario = Inventario::latest('id')->firstOrFail();
        $this->assertSame($apartment->id, $inventario->apartment_id);
        $this->assertSame($tenant->id, $inventario->tenant_id);
        $this->assertSame(Inventario::LINK_AUTO_ON_SAVE, $inventario->apartment_link_method);
        $this->assertStringContainsString('vinculado a su inmueble', session('success'));
        $this->assertDatabaseHas('system_logs', ['evento' => 'inventario.vinculado']);
    }

    public function test_matching_ignores_spaces_and_case_but_keeps_letters(): void
    {
        $apartment = $this->apartment('3', '302A');
        $this->apartment('3', '302');

        $this->assertSame(InventoryPropertyResolver::LINKED, $this->resolver->linkOnSave($this->inventario(['torre' => '3 ', 'numero_apartamento' => ' 302a'])));
        $this->assertSame($apartment->id, Inventario::latest('id')->first()->apartment_id);

        $this->apartment('7', '2B');
        $this->assertSame(InventoryPropertyResolver::NO_MATCH, $this->resolver->linkOnSave($this->inventario(['torre' => '7', 'numero_apartamento' => '2'])));
    }

    public function test_another_condominium_or_tower_does_not_match(): void
    {
        $this->apartment('3', '401');
        $otro = Condominio::create(['nombre' => 'Serena del Mar - Palladio']);

        $this->assertSame(InventoryPropertyResolver::NO_MATCH, $this->resolver->linkOnSave($this->inventario(['condominio' => (string) $otro->id, 'torre' => '3', 'numero_apartamento' => '401'])));
        $this->assertSame(InventoryPropertyResolver::NO_MATCH, $this->resolver->linkOnSave($this->inventario(['torre' => '4', 'numero_apartamento' => '401'])));
        // Datos v1 con el nombre del condominio en vez del id: no se adivina.
        $this->assertSame(InventoryPropertyResolver::NO_MATCH, $this->resolver->linkOnSave($this->inventario(['condominio' => 'Burano', 'torre' => '3', 'numero_apartamento' => '401'])));
    }

    public function test_a_tenant_registered_in_another_apartment_is_a_conflict(): void
    {
        $this->apartment('3', '401');
        $otro = $this->apartment('9', '301');
        $tenant = $this->tenant('1143000001', $otro);

        $inventario = $this->inventario(['torre' => '3', 'numero_apartamento' => '401', 'numero_identificacion_arrendatario' => '1143000001']);

        $this->assertSame(InventoryPropertyResolver::CONFLICT, $this->resolver->linkOnSave($inventario));
        $this->assertNull($inventario->fresh()->apartment_id);
        $this->assertSame($tenant->id, $inventario->fresh()->tenant_id);
        $this->assertDatabaseHas('system_logs', ['evento' => 'inventario.vinculo_conflicto']);
    }

    public function test_an_existing_link_is_never_overwritten(): void
    {
        $manual = $this->apartment('5', '101');
        $this->apartment('3', '401');

        $inventario = $this->inventario(['torre' => '3', 'numero_apartamento' => '401']);
        $inventario->forceFill(['apartment_id' => $manual->id, 'apartment_link_method' => Inventario::LINK_MANUAL])->save();

        $this->assertSame(InventoryPropertyResolver::ALREADY_LINKED, $this->resolver->linkOnSave($inventario));
        $this->assertSame($manual->id, $inventario->fresh()->apartment_id);
        $this->assertSame(Inventario::LINK_MANUAL, $inventario->fresh()->apartment_link_method);
    }

    public function test_without_a_registered_apartment_nothing_is_linked(): void
    {
        $inventario = $this->inventario(['torre' => '3', 'numero_apartamento' => '401']);

        $this->assertSame(InventoryPropertyResolver::NO_MATCH, $this->resolver->linkOnSave($inventario));
        $this->assertNull($inventario->fresh()->apartment_id);
        $this->assertNull($inventario->fresh()->apartment_link_method);
    }

    // -------------------------------------------------------------------------
    // Helpers
    // -------------------------------------------------------------------------

    private function datosBasicos(array $overrides = []): array
    {
        return array_merge([
            'inventory_type' => Inventario::TYPE_MOVE_IN,
            'condominio' => (string) $this->condominio->id, 'numero_contrato' => 'CTA-326', 'fmi' => '060-397363',
            'arrendatario' => 'Juan Castro', 'numero_identificacion_arrendatario' => '1077084200',
            'corre_electronico_arrendatario' => 'juan@cartagenanorte.test', 'inmueble' => 'Burano',
            'numero_inmueble' => '372', 'torre' => '3', 'numero_apartamento' => '401', 'metros' => '71',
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

    private function apartment(string $bloque, string $numero): Apartment
    {
        return Apartment::create([
            'owner_id' => $this->owner->id,
            'condominio_id' => $this->condominio->id,
            'bloque' => $bloque,
            'numero_apartamento' => $numero,
        ]);
    }

    private function tenant(string $documento, Apartment $apartment): Tenant
    {
        $tenant = Tenant::create([
            'name' => 'Juan Castro',
            'document_type' => 'cedula',
            'document_number' => $documento,
            'email' => uniqid('t') . '@cartagenanorte.test',
            'phone' => '3000000401',
        ]);
        $apartment->tenants()->attach($tenant->id, ['active' => true, 'started_at' => now()->toDateString()]);

        return $tenant;
    }
}
