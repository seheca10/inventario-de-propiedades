<?php

namespace Tests\Feature;

use App\Models\Condominio;
use App\Models\InventoryTemplate;
use App\Models\User;
use App\Services\Inventarios\InventarioFormulario;
use Database\Seeders\InventoryTemplateSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

/**
 * Dashboard y listado de inventarios con datos reales (reemplaza los tests
 * heredados que apuntaban a rutas inexistentes).
 */
class InventoryListingTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RoleSeeder::class);
        $this->seed(InventoryTemplateSeeder::class);

        $this->admin = User::create(['name' => 'Admin', 'email' => 'admin@cartagenanorte.test', 'password' => Hash::make('x')]);
        $this->admin->assignRole(RoleSeeder::ADMIN);
    }

    private function crearInventarios(int $cantidad): void
    {
        $formulario = new InventarioFormulario();
        $plantilla = InventoryTemplate::where('nombre', 'Apartamento Tipo A')->firstOrFail();
        $condominio = Condominio::create(['nombre' => 'Brisas del Norte']);

        for ($i = 1; $i <= $cantidad; $i++) {
            $estado = $formulario->desdePlantilla($plantilla, $this->admin);
            $estado['inventario'] = array_merge($estado['inventario'], [
                'condominio' => (string) $condominio->id, 'numero_contrato' => "CTA-{$i}", 'fmi' => '060', 'arrendatario' => "Arrendatario {$i}",
                'numero_identificacion_arrendatario' => (string) $i, 'corre_electronico_arrendatario' => "a{$i}@cartagenanorte.test",
                'inmueble' => 'Apto', 'numero_inmueble' => (string) $i, 'torre' => '1', 'numero_apartamento' => (string) (100 + $i),
                'metros' => '60', 'aires_acondicinados' => '1', 'controles_aires_acondicinados' => '1', 'ventiladores' => '1',
                'numero_de_llaves' => '1', 'numero_de_llaves_depositos' => '0', 'numero_de_llaves_habitaciones' => '1',
                'lectura_medidor_luz' => '1', 'lectura_medidor_agua' => '1', 'lectura_medidor_gas' => '1',
            ]);
            $formulario->guardar($estado, $this->admin, null, $plantilla->id);
        }
    }

    public function test_dashboard_renders_with_inventories(): void
    {
        $this->crearInventarios(3);

        $this->actingAs($this->admin)->get(route('dashboard'))->assertOk();
    }

    public function test_inventory_list_is_paginated_by_20(): void
    {
        $this->crearInventarios(23);

        $primera = $this->actingAs($this->admin)->get(route('inventarios.index'))->assertOk();
        $segunda = $this->actingAs($this->admin)->get(route('inventarios.index', ['page' => 2]))->assertOk();

        // Orden descendente: la página 1 tiene del 23 al 4; la 2, del 3 al 1.
        $primera->assertSee('Arrendatario 23')->assertSee('Arrendatario 4');
        $segunda->assertSee('Arrendatario 3')->assertDontSee('Arrendatario 4')->assertDontSee('Arrendatario 23');
    }
}
