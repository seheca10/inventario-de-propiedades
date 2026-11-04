<?php

namespace Tests\Feature;

use App\Http\Livewire\DiligenciarInventario;
use App\Models\Condominio;
use App\Models\Inventario;
use App\Models\InventarioBorrador;
use App\Models\InventoryTemplate;
use App\Models\User;
use App\Services\Inventarios\InventarioFormulario;
use Database\Seeders\InventoryTemplateSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Livewire\Livewire;
use Livewire\Testing\TestableLivewire;
use Tests\TestCase;

/**
 * Diligenciamiento en campo: flujo completo, borrador y retoma, sincronización
 * después de estar sin conexión y edición con el mismo formulario.
 */
class DiligenciarInventarioTest extends TestCase
{
    use RefreshDatabase;

    private User $agente;
    private InventoryTemplate $plantilla;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RoleSeeder::class);
        $this->seed(InventoryTemplateSeeder::class);
        Condominio::create(['nombre' => 'Brisas del Norte']);

        $this->agente = $this->usuario(RoleSeeder::AGENT);
        $this->plantilla = InventoryTemplate::where('nombre', 'Apartamento Tipo A')->firstOrFail();
    }

    public function test_full_flow_creates_the_inventory_and_removes_the_draft(): void
    {
        $componente = $this->iniciar();
        $this->llenarDatosBasicos($componente)->call('irAPaso', 3)->assertHasNoErrors()->assertSet('paso', 3);

        $habitacion = $this->claveDe($componente, 'Habitación Adicional 1');
        $bano = $this->claveDe($componente, 'Baño Adicional / Social 1');

        $componente
            ->set("valores.{$habitacion}.puerta", 'Malo')
            ->set("valores.{$bano}.puerta", 'Regular')
            ->call('abrirObservacion', $habitacion)
            ->set('observacionTexto', 'Puerta descolgada')
            ->call('guardarObservacion')
            ->assertHasNoErrors()
            ->call('guardarInventario')
            ->assertHasNoErrors()
            ->assertRedirect(route('inventarios.index'));

        $inventario = Inventario::latest('id')->firstOrFail();
        $this->assertSame($this->agente->id, (int) $inventario->user_id);
        $this->assertSame('Malo', $inventario->propiedad->habitaciones()->first()->puerta);
        $this->assertSame('Regular', $inventario->propiedad->banosAdicionales()->first()->puerta);
        $this->assertSame('Bueno', $inventario->propiedad->puerta_bano_principal);
        $this->assertSame('Habitación Adicional 1', $inventario->propiedad->observacionesHabitaciones()->first()->area_nombre);
        $this->assertSame(0, InventarioBorrador::count());
    }

    public function test_progress_is_saved_and_can_be_resumed_after_closing_the_page(): void
    {
        $componente = $this->iniciar();
        $borradorId = $componente->get('borradorId');

        $componente->set('inventario.arrendatario', 'Juan Castro')->call('autoguardar', true);

        // Se fue la luz: al reabrir, el inventario sigue donde quedó.
        $this->get(route('inventarios.diligenciar'))->assertOk()->assertSee('Inventarios en curso')->assertSee('Juan Castro');

        Livewire::actingAs($this->agente)
            ->test(DiligenciarInventario::class, ['borrador' => $borradorId])
            ->assertSet('paso', 2)
            ->assertSet('inventario.arrendatario', 'Juan Castro')
            ->assertSet('plantillaId', $this->plantilla->id);
    }

    public function test_moving_to_inspection_saves_typed_data_even_if_validation_fails(): void
    {
        $componente = $this->iniciar()
            ->set('inventario.arrendatario', 'Juan Castro')
            ->call('irAPaso', 3)
            ->assertHasErrors('inventario.fmi')
            ->assertSet('paso', 2);

        $borrador = InventarioBorrador::findOrFail($componente->get('borradorId'));
        $this->assertSame('Juan Castro', $borrador->estado['inventario']['arrendatario']);
    }

    public function test_offline_backup_is_applied_only_for_valid_fields(): void
    {
        $componente = $this->iniciar();
        $habitacion = $this->claveDe($componente, 'Habitación Adicional 1');

        $componente->call('restaurarDesdeDispositivo', [
            'inventario.arrendatario' => 'Escrito sin conexión',
            "valores.{$habitacion}.puerta" => 'Malo',
            "valores.{$habitacion}.campo_inventado" => 'Malo',   // no existe en la sección
            "valores.{$habitacion}.ventana" => 'Pésimo',         // estado inválido
            'inventario.user_id' => '999',                        // no es un campo del formulario
            'paso' => '3',
        ])
            ->assertSet('inventario.arrendatario', 'Escrito sin conexión')
            ->assertSet("valores.{$habitacion}.puerta", 'Malo')
            ->assertSet("valores.{$habitacion}.ventana", 'Bueno')
            ->assertSet('paso', 2);

        $this->assertArrayNotHasKey('user_id', $componente->get('inventario'));
        $this->assertArrayNotHasKey('campo_inventado', $componente->get('valores')[$habitacion]);

        $borrador = InventarioBorrador::findOrFail($componente->get('borradorId'));
        $this->assertSame('Malo', $borrador->estado['valores'][$habitacion]['puerta']);
    }

    public function test_drafts_are_private_to_their_author(): void
    {
        $borradorId = $this->iniciar()->get('borradorId');
        $otro = $this->usuario(RoleSeeder::AGENT);

        $this->actingAs($otro)->get(route('inventarios.diligenciar'))->assertDontSee('Inventarios en curso');
        $this->actingAs($otro)->get(route('inventarios.diligenciar', ['borrador' => $borradorId]))->assertNotFound();
    }

    public function test_editing_uses_the_same_form_and_updates_in_place(): void
    {
        $inventario = $this->inventarioGuardado();
        $habitacionId = $inventario->propiedad->habitaciones()->first()->id;

        $this->actingAs($this->agente)->get(route('inventarios.editar', $inventario->id))->assertOk()->assertSee('Datos básicos');

        Livewire::actingAs($this->agente)
            ->test(DiligenciarInventario::class, ['inventarioId' => $inventario->id])
            ->assertSet('paso', 2)
            ->call('irAPaso', 3)
            ->set("valores.hab_{$habitacionId}.ventana", 'Malo')
            ->call('guardarInventario')
            ->assertHasNoErrors()
            ->assertRedirect(route('inventarios.index'));

        $this->assertSame('Malo', $inventario->propiedad->habitaciones()->first()->ventana);
        $this->assertSame($habitacionId, $inventario->propiedad->habitaciones()->first()->id);
        $this->assertSame(1, Inventario::count());
        $this->assertSame(0, InventarioBorrador::count());
    }

    public function test_another_agent_cannot_open_the_edit_form(): void
    {
        $inventario = $this->inventarioGuardado();

        Livewire::actingAs($this->usuario(RoleSeeder::AGENT))
            ->test(DiligenciarInventario::class, ['inventarioId' => $inventario->id])
            ->assertForbidden();
    }

    // =====================================================================

    private function usuario(string $rol): User
    {
        $user = User::create(['name' => $rol, 'email' => uniqid('u') . '@cartagenanorte.test', 'password' => Hash::make('x')]);
        $user->assignRole($rol);

        return $user;
    }

    private function iniciar(): TestableLivewire
    {
        $this->actingAs($this->agente);

        return Livewire::test(DiligenciarInventario::class)
            ->call('seleccionarPlantilla', $this->plantilla->id)
            ->assertSet('paso', 2);
    }

    private function llenarDatosBasicos(TestableLivewire $componente): TestableLivewire
    {
        $datos = [
            'condominio' => (string) Condominio::first()->id, 'numero_contrato' => 'CTA-326', 'fmi' => '060-397363',
            'arrendatario' => 'Juan Castro', 'numero_identificacion_arrendatario' => '1077084200',
            'corre_electronico_arrendatario' => 'juan@cartagenanorte.test', 'inmueble' => 'PL 10-202',
            'numero_inmueble' => '296', 'torre' => '10', 'numero_apartamento' => '202', 'metros' => '71',
            'aires_acondicinados' => '2', 'controles_aires_acondicinados' => '2', 'ventiladores' => '0',
            'numero_de_llaves' => '2', 'numero_de_llaves_depositos' => '0', 'numero_de_llaves_habitaciones' => '2',
            'lectura_medidor_luz' => '12345', 'lectura_medidor_agua' => '678.5', 'lectura_medidor_gas' => '90',
        ];

        foreach ($datos as $campo => $valor) {
            $componente->set("inventario.{$campo}", $valor);
        }

        return $componente;
    }

    private function claveDe(TestableLivewire $componente, string $titulo): string
    {
        return collect($componente->get('secciones'))->firstWhere('titulo', $titulo)['key'];
    }

    private function inventarioGuardado(): Inventario
    {
        $componente = $this->iniciar();
        $this->llenarDatosBasicos($componente)->call('irAPaso', 3)->call('guardarInventario')->assertHasNoErrors();

        return Inventario::latest('id')->firstOrFail();
    }
}
