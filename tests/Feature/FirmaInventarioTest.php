<?php

namespace Tests\Feature;

use App\Models\FirmaInventario;
use App\Models\Inventario;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * Firma del inventario: solo se guardan imágenes reales de ambas partes y con
 * la constancia aceptada; el documento final muestra las dos firmas.
 */
class FirmaInventarioTest extends TestCase
{
    use RefreshDatabase;

    /** PNG 1x1 real, como lo genera el lienzo de firma. */
    private const PNG = 'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==';

    private User $agente;
    private Inventario $inventario;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RoleSeeder::class);
        $this->agente = User::create(['name' => 'Laura Gómez', 'email' => 'laura@cartagenanorte.test', 'password' => Hash::make('x')]);
        $this->agente->assignRole(RoleSeeder::AGENT);

        $id = DB::table('inventarios')->insertGetId([
            'user_id' => $this->agente->id, 'tipo_de_propiedad' => 'Apartamento', 'arrendatario' => 'Angie Moreno',
            'numero_identificacion_arrendatario' => '1077084200', 'nombre_asesor' => 'Laura Gómez',
            'estado' => 0, 'created_at' => now(), 'updated_at' => now(),
        ] + $this->columnasObligatorias());
        $this->inventario = Inventario::findOrFail($id);
    }

    private function datos(array $cambios = []): array
    {
        return array_merge([
            'inventario_id' => $this->inventario->id,
            'tipo_firma_arrendatario' => 'digital',
            'tipo_firma_arrendador' => 'digital',
            'firma_arrendatario' => 'data:image/png;base64,' . self::PNG,
            'firma_arrendador' => 'data:image/png;base64,' . self::PNG,
            'acepta_terminos' => '1',
        ], $cambios);
    }

    public function test_sign_page_shows_both_signers_and_uses_https_signature_library(): void
    {
        $this->actingAs($this->agente)->get(route('sign-document', $this->inventario))
            ->assertOk()
            ->assertSee('Angie Moreno')
            ->assertSee('C.C. 1077084200')
            ->assertSee('Por: Laura Gómez')
            ->assertSee('https://cdnjs.cloudflare.com/ajax/libs/signature_pad/', false)
            ->assertDontSee('http://keith-wood.name', false)
            ->assertDontSee('ya fue firmado');
    }

    public function test_drawn_signatures_are_saved_and_shown_in_the_document(): void
    {
        $this->actingAs($this->agente)->post(route('signed-documents.store'), $this->datos())
            ->assertRedirect(route('view-document', $this->inventario));

        $firma = FirmaInventario::where('inventario_id', $this->inventario->id)->firstOrFail();
        $this->assertSame(self::PNG, $firma->firma_arrendatario);
        $this->assertSame(self::PNG, $firma->firma_arrendador);
        $this->assertSame(1, (int) $this->inventario->fresh()->estado);

        $this->actingAs($this->agente)->get(route('view-document', $this->inventario))
            ->assertOk()
            ->assertSee('El inventario quedó firmado')
            ->assertSee('data:image/png;base64,' . self::PNG, false)
            ->assertDontSee('Pendiente de firma');
    }

    public function test_uploaded_image_signature_is_accepted(): void
    {
        $this->actingAs($this->agente)->post(route('signed-documents.store'), $this->datos([
            'tipo_firma_arrendador' => 'imagen',
            'firma_arrendador' => null,
            'imagen_firma_arrendador' => UploadedFile::fake()->image('firma.jpg', 300, 120),
        ]))->assertRedirect(route('view-document', $this->inventario));

        $guardada = base64_decode(FirmaInventario::where('inventario_id', $this->inventario->id)->value('firma_arrendador'));
        $this->assertSame('image/jpeg', (new \finfo(FILEINFO_MIME_TYPE))->buffer($guardada));
    }

    public function test_re_signing_replaces_previous_signatures_and_warns_first(): void
    {
        $this->actingAs($this->agente)->post(route('signed-documents.store'), $this->datos());

        $this->actingAs($this->agente)->get(route('sign-document', $this->inventario))->assertSee('ya fue firmado');

        $this->actingAs($this->agente)->post(route('signed-documents.store'), $this->datos([
            'tipo_firma_arrendatario' => 'imagen',
            'firma_arrendatario' => null,
            'imagen_firma_arrendatario' => UploadedFile::fake()->image('nueva.png', 200, 80),
        ]));

        $this->assertSame(1, FirmaInventario::where('inventario_id', $this->inventario->id)->count());
        $this->assertNotSame(self::PNG, FirmaInventario::where('inventario_id', $this->inventario->id)->value('firma_arrendatario'));
    }

    public static function invalidos(): array
    {
        return [
            'sin firma del arrendatario' => [['firma_arrendatario' => ''], 'firma_arrendatario'],
            'texto que no es imagen' => [['firma_arrendador' => base64_encode('hola')], 'firma_arrendador'],
            'base64 corrupto' => [['firma_arrendador' => 'data:image/png;base64,@@@'], 'firma_arrendador'],
            'sin aceptar la constancia' => [['acepta_terminos' => null], 'acepta_terminos'],
            'imagen sin archivo' => [['tipo_firma_arrendatario' => 'imagen', 'firma_arrendatario' => null], 'imagen_firma_arrendatario'],
            'archivo que no es imagen' => [['tipo_firma_arrendatario' => 'imagen', 'archivo_pdf' => true], 'imagen_firma_arrendatario'],
        ];
    }

    #[DataProvider('invalidos')]
    public function test_invalid_signatures_are_rejected(array $cambios, string $campo): void
    {
        // Los UploadedFile no se pueden crear en un data provider estático (antes de arrancar la app).
        if (isset($cambios['archivo_pdf'])) {
            unset($cambios['archivo_pdf']);
            $cambios['imagen_firma_arrendatario'] = UploadedFile::fake()->create('firma.pdf', 10, 'application/pdf');
        }

        $this->actingAs($this->agente)
            ->from(route('sign-document', $this->inventario))
            ->post(route('signed-documents.store'), $this->datos($cambios))
            ->assertRedirect(route('sign-document', $this->inventario))
            ->assertSessionHasErrors($campo);

        $this->assertDatabaseMissing('firma_inventarios', ['inventario_id' => $this->inventario->id]);
        $this->assertSame(0, (int) $this->inventario->fresh()->estado);
    }

    public function test_large_signature_fits_in_the_column(): void
    {
        // Más de 64 KB en base64: con TEXT, MySQL lo rechazaba.
        $png = imagecreatetruecolor(1400, 500);
        for ($i = 0; $i < 20000; $i++) {
            imagesetpixel($png, random_int(0, 1399), random_int(0, 499), random_int(0, 0xFFFFFF));
        }
        ob_start();
        imagepng($png);
        $grande = base64_encode(ob_get_clean());
        $this->assertGreaterThan(65535, strlen($grande));

        $this->actingAs($this->agente)->post(route('signed-documents.store'), $this->datos(['firma_arrendatario' => $grande]))
            ->assertRedirect(route('view-document', $this->inventario));

        $this->assertSame($grande, FirmaInventario::where('inventario_id', $this->inventario->id)->value('firma_arrendatario'));
    }

    private function columnasObligatorias(): array
    {
        $valores = [];
        foreach (DB::select('SHOW COLUMNS FROM `inventarios`') as $columna) {
            if ($columna->Null === 'NO' && $columna->Default === null && $columna->Extra !== 'auto_increment' && $columna->Key !== 'MUL') {
                $valores[$columna->Field] = str_contains($columna->Type, 'int') ? 1 : 'Bueno';
            }
        }

        return $valores;
    }
}
