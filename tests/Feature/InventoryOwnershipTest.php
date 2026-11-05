<?php

namespace Tests\Feature;

use App\Http\Livewire\DiligenciarInventario;
use App\Models\Inventario;
use App\Models\Propiedad;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * Regla: un agente solo diligencia, edita y firma sus propios inventarios;
 * el administrador (inventories.edit-any) puede con todos. Ver es para todos
 * los que tienen inventories.list.
 */
class InventoryOwnershipTest extends TestCase
{
    use RefreshDatabase;

    private User $owner;
    private User $otherAgent;
    private User $admin;
    private User $assistant;
    private Inventario $inventario;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RoleSeeder::class);

        $this->owner = $this->userWithRole(RoleSeeder::AGENT);
        $this->otherAgent = $this->userWithRole(RoleSeeder::AGENT);
        $this->admin = $this->userWithRole(RoleSeeder::ADMIN);
        $this->assistant = $this->userWithRole(RoleSeeder::ASSISTANT);

        $this->inventario = $this->inventarioOwnedBy($this->owner);
    }

    /**
     * Rutas que permiten modificar un inventario.
     */
    public static function editRoutesProvider(): array
    {
        return [
            'editar / completar' => ['inventarios.editar'],
            'firmar' => ['sign-document'],
        ];
    }

    #[DataProvider('editRoutesProvider')]
    public function test_only_owner_and_admin_can_open_edit_screens(string $routeName): void
    {
        $url = route($routeName, $this->inventario->id);

        $this->assertNotSame(403, $this->actingAs($this->owner)->get($url)->status(), 'el agente dueño debe poder entrar');
        $this->assertNotSame(403, $this->actingAs($this->admin)->get($url)->status(), 'el admin debe poder entrar');
        $this->actingAs($this->otherAgent)->get($url)->assertForbidden();
        $this->actingAs($this->assistant)->get($url)->assertForbidden();
    }

    public function test_retired_v1_flow_is_no_longer_reachable(): void
    {
        $propiedad = $this->propiedadFor($this->inventario);

        foreach ([
            '/inventarios/create/apartamento',
            "/inventarios/informacion-de-la-propiedad/{$this->inventario->id}",
            "/informacion-propiedad/habitaciones/{$propiedad->id}",
            '/habitaciones',
            '/entrega-de-llaves', // oculto: módulo a medio construir
        ] as $url) {
            $this->actingAs($this->admin)->get($url)->assertNotFound();
        }
    }

    public function test_other_agent_cannot_store_signatures(): void
    {
        $this->actingAs($this->otherAgent)->post(route('signed-documents.store'), [
            'inventario_id' => $this->inventario->id,
            'tipo_firma_arrendatario' => 'digital',
            'tipo_firma_arrendador' => 'digital',
        ])->assertForbidden();

        $this->assertDatabaseMissing('firma_inventarios', ['inventario_id' => $this->inventario->id]);
    }

    public function test_everyone_with_list_permission_still_sees_the_listing(): void
    {
        foreach ([$this->owner, $this->otherAgent, $this->admin, $this->assistant] as $user) {
            $this->actingAs($user)->get(route('inventarios.index'))->assertOk();
        }
    }

    public function test_listing_hides_edit_buttons_on_inventories_of_others(): void
    {
        $editUrl = route('inventarios.editar', $this->inventario->id);

        $this->actingAs($this->owner)->get(route('inventarios.index'))->assertSee($editUrl, false);
        $this->actingAs($this->admin)->get(route('inventarios.index'))->assertSee($editUrl, false);
        $this->actingAs($this->otherAgent)->get(route('inventarios.index'))->assertDontSee($editUrl, false);
    }

    /**
     * En Livewire 2 las propiedades públicas viajan al navegador: un agente podría
     * abrir su propio formulario y cambiar el id para escribir en uno ajeno.
     */
    public function test_livewire_save_rejects_a_tampered_inventory_id(): void
    {
        $propio = $this->inventarioOwnedBy($this->otherAgent);
        $antes = $this->inventario->fresh()->arrendatario;

        $this->actingAs($this->otherAgent);

        Livewire::test(DiligenciarInventario::class, ['inventarioId' => $propio->id])
            ->set('inventarioId', $this->inventario->id)
            ->set('inventario.arrendatario', 'Escrito por otro agente')
            ->call('guardarInventario')
            ->assertForbidden();

        $this->assertSame($antes, $this->inventario->fresh()->arrendatario);
        $this->assertNull($this->inventario->fresh()->propiedad);
    }

    private function userWithRole(string $role): User
    {
        $user = User::create([
            'name' => $role,
            'email' => uniqid('user') . '@cartagenanorte.test',
            'password' => Hash::make('password'),
        ]);
        $user->assignRole($role);

        return $user;
    }

    private function inventarioOwnedBy(User $user): Inventario
    {
        $id = DB::table('inventarios')->insertGetId(
            ['user_id' => $user->id, 'tipo_de_propiedad' => 'Apartamento', 'created_at' => now(), 'updated_at' => now()]
                + $this->requiredColumnsOf('inventarios')
        );

        return Inventario::findOrFail($id);
    }

    private function propiedadFor(Inventario $inventario): Propiedad
    {
        $id = DB::table('propiedads')->insertGetId(
            ['inventario_id' => $inventario->id, 'created_at' => now(), 'updated_at' => now()]
                + $this->requiredColumnsOf('propiedads')
        );

        return Propiedad::findOrFail($id);
    }

    /**
     * Valores de relleno para las columnas NOT NULL sin default, para no acoplar
     * el test a las ~100 columnas de inventarios/propiedads.
     */
    private function requiredColumnsOf(string $table): array
    {
        $values = [];

        foreach (DB::select("SHOW COLUMNS FROM `{$table}`") as $column) {
            if ($column->Null === 'NO' && $column->Default === null && $column->Extra !== 'auto_increment' && $column->Key !== 'MUL') {
                $values[$column->Field] = str_contains($column->Type, 'int') ? 1 : 'Bueno';
            }
        }

        return $values;
    }
}
