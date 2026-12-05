<?php

namespace Tests\Feature;

use App\Models\Condominio;
use App\Models\Inventario;
use App\Models\InventoryTemplate;
use App\Models\User;
use App\Services\Inventarios\InventarioFormulario;
use App\Support\DocumentoInventario;
use Database\Seeders\InventoryTemplateSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

/**
 * Documento del inventario (vista HTML y PDF): debe reflejar lo diligenciado,
 * cada habitación con su nombre, secciones extra y observaciones por área.
 */
class DocumentoInventarioTest extends TestCase
{
    use RefreshDatabase;

    private const FOTO = 'observaciones/test-evidencia.png';

    private User $agente;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RoleSeeder::class);
        $this->seed(InventoryTemplateSeeder::class);

        $this->agente = User::create(['name' => 'Agente', 'email' => 'agente@cartagenanorte.test', 'password' => Hash::make('x')]);
        $this->agente->assignRole(RoleSeeder::AGENT);

        // PNG de 1x1 real en el disco público.
        @mkdir(storage_path('app/public/observaciones'), 0777, true);
        file_put_contents(storage_path('app/public/' . self::FOTO), base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg=='));
    }

    protected function tearDown(): void
    {
        @unlink(storage_path('app/public/' . self::FOTO));

        parent::tearDown();
    }

    private function inventarioCompleto(): Inventario
    {
        $formulario = new InventarioFormulario();
        $estado = $formulario->desdePlantilla(InventoryTemplate::where('nombre', 'Casa Grande')->firstOrFail(), $this->agente);
        $condominio = Condominio::create(['nombre' => 'Brisas del Norte']);

        $estado['inventario'] = array_merge($estado['inventario'], [
            'condominio' => (string) $condominio->id, 'numero_contrato' => 'CTA-326', 'fmi' => '060', 'arrendatario' => 'Juan Castro',
            'numero_identificacion_arrendatario' => '1077', 'corre_electronico_arrendatario' => 'j@cartagenanorte.test',
            'inmueble' => 'Casa 5', 'numero_inmueble' => '296', 'torre' => '1', 'numero_apartamento' => '5', 'metros' => '120',
            'aires_acondicinados' => '2', 'controles_aires_acondicinados' => '2', 'ventiladores' => '1', 'numero_de_llaves' => '2',
            'numero_de_llaves_depositos' => '0', 'numero_de_llaves_habitaciones' => '3',
            'lectura_medidor_luz' => '1', 'lectura_medidor_agua' => '1', 'lectura_medidor_gas' => '1',
        ]);

        $patio = collect($estado['secciones'])->firstWhere('tipo', 'patio')['key'];
        $habitacion = collect($estado['secciones'])->firstWhere('titulo', 'Habitación Adicional 2')['key'];
        $estado['valores'][$patio]['lavadero'] = 'Malo';
        $estado['observaciones'] = [
            ['seccion' => null, 'texto' => 'Se entrega con pintura nueva', 'imagen' => self::FOTO],
            ['seccion' => $habitacion, 'texto' => 'Vidrio de la ventana rayado', 'imagen' => null],
        ];

        return $formulario->guardar($estado, $this->agente);
    }

    public function test_html_document_shows_every_section_with_its_own_data(): void
    {
        $inventario = $this->inventarioCompleto();

        $this->actingAs($this->agente)->get(route('view-document', $inventario))
            ->assertOk()
            ->assertSee('Brisas del Norte')
            ->assertSee('HABITACIÓN ADICIONAL 2')
            ->assertSee('PATIO / ZONA DE ROPAS')
            ->assertSee('Lavadero')
            ->assertSee('Se entrega con pintura nueva')
            ->assertSee('Vidrio de la ventana rayado')
            ->assertSee('storage/' . self::FOTO);
    }

    public function test_pdf_is_generated_with_the_photo_embedded(): void
    {
        $inventario = $this->inventarioCompleto();

        $html = view('inventarios.download-file', ['inventario' => $inventario->fresh(), 'paraPdf' => true])->render();
        $this->assertStringContainsString('data:image/png;base64,', $html);
        $this->assertStringNotContainsString('storage/' . self::FOTO, $html);

        $respuesta = $this->actingAs($this->agente)->get(route('download-document', $inventario))->assertOk();
        $this->assertSame('application/pdf', $respuesta->headers->get('Content-Type'));
        $this->assertStringStartsWith('%PDF', $respuesta->getContent());

        // Las imágenes deben quedar DENTRO del PDF (logo con transparencia = imagen + máscara, más la foto).
        // DomPDF descarta en silencio los data: URI si el protocolo no está permitido en config/dompdf.php.
        $this->assertGreaterThanOrEqual(3, substr_count($respuesta->getContent(), '/Subtype /Image'));
    }

    public function test_missing_photo_is_skipped_instead_of_printing_a_broken_image(): void
    {
        $this->assertNull(DocumentoInventario::imagen('observaciones/no-existe.png', true));
        $this->assertNull(DocumentoInventario::imagen(null, false));
        $this->assertStringStartsWith('data:image/png;base64,', DocumentoInventario::imagen('public/' . self::FOTO, true));
    }

    public function test_inventory_without_inspection_still_renders(): void
    {
        // Copia de los datos generales sin propiedad (como un inventario v1 a medias).
        $sinInspeccion = $this->inventarioCompleto()->replicate();
        $sinInspeccion->save();

        $this->actingAs($this->agente)->get(route('view-document', $sinInspeccion))
            ->assertOk()
            ->assertSee('aún no se ha diligenciado');
    }

    public function test_document_lists_residents_and_vehicles(): void
    {
        $inventario = $this->inventarioCompleto();
        $inventario->residentes()->createMany([
            ['nombre' => 'Juan Castro', 'tipo_documento' => 'CC', 'numero_documento' => '1077084200', 'orden' => 0],
            ['nombre' => 'Sofía Castro', 'tipo_documento' => 'TI', 'numero_documento' => '1045123456', 'orden' => 1],
        ]);
        $inventario->vehiculos()->create(['tipo' => 'Moto', 'placa' => 'XYZ12D', 'orden' => 0]);

        $this->actingAs($this->agente)->get(route('view-document', $inventario))
            ->assertOk()
            ->assertSee('Residentes (2)')
            ->assertSee('Sofía Castro')
            ->assertSee('TI 1045123456')
            ->assertSee('Vehículos (1)')
            ->assertSee('XYZ12D');

        $this->actingAs($this->agente)->get(route('download-document', $inventario))->assertOk();
    }

    public function test_residents_without_vehicles_say_so_and_old_inventories_omit_the_section(): void
    {
        $inventario = $this->inventarioCompleto();

        // Inventario anterior a la sección: no aparece.
        $this->actingAs($this->agente)->get(route('view-document', $inventario))->assertOk()->assertDontSee('no registran vehículos')->assertDontSee('Residentes (');

        $inventario->residentes()->create(['nombre' => 'Juan Castro', 'tipo_documento' => 'CC', 'numero_documento' => '1077', 'orden' => 0]);

        $this->actingAs($this->agente)->get(route('view-document', $inventario))
            ->assertOk()
            ->assertSee('Residentes y vehículos')
            ->assertSee('no registran vehículos');
    }
}
