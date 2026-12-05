<?php

namespace Tests\Feature;

use App\Models\InventoryTemplate;
use App\Models\User;
use Database\Seeders\InventoryTemplateSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * Livewire 3 inyecta sus assets (e incluye Alpine.js). Cada página con
 * componentes debe cargar Livewire exactamente una vez y no traer Alpine aparte:
 * duplicados pasan los tests del servidor pero rompen la página en el navegador.
 *
 * Una petición por test: Livewire reinicia su estado de inyección al inicio de
 * cada petición real, cosa que varias peticiones simuladas en un mismo test no hacen.
 */
class LivewireAssetsTest extends TestCase
{
    use RefreshDatabase;

    public static function paginasProvider(): array
    {
        return [
            'diligenciar inventario' => ['inventarios.diligenciar', false, true],
            'crear plantilla' => ['inventory-templates.create', false, true],
            'editar plantilla' => ['inventory-templates.edit', true, true],
            'pqrs' => ['pqrs.index', false, true],
            'propietarios' => ['owners.list', false, true],
            'arrendatarios' => ['tenants.list', false, true],
            'contratistas' => ['contractors.index', false, true],
            'usuarios (modal crear usuario)' => ['usuarios.index', false, true],
            'radicar pqrs (pública)' => ['pqrs.create', false, false],
        ];
    }

    #[DataProvider('paginasProvider')]
    public function test_page_loads_livewire_once_and_no_separate_alpine(string $ruta, bool $conPlantilla, bool $autenticado): void
    {
        $this->seed(RoleSeeder::class);
        $this->seed(InventoryTemplateSeeder::class);

        if ($autenticado) {
            $admin = User::create(['name' => 'Admin', 'email' => 'admin@cartagenanorte.test', 'password' => Hash::make('x')]);
            $admin->assignRole(RoleSeeder::ADMIN);
            $this->actingAs($admin);
        }

        $url = $conPlantilla ? route($ruta, InventoryTemplate::firstOrFail()) : route($ruta);
        $html = $this->get($url)->assertOk()->getContent();

        $this->assertSame(1, preg_match_all('#<script[^>]+livewire(\.min)?\.js#', $html), "Livewire debe cargarse una sola vez en {$url}");
        $this->assertDoesNotMatchRegularExpression('#alpinejs@#', $html, "Alpine viene con Livewire 3; no debe cargarse aparte en {$url}");
    }
}
