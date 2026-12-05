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
use Livewire\Features\SupportTesting\Testable;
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
            ->call('irAPaso', 4)
            ->assertHasNoErrors()
            ->assertSet('paso', 4)
            ->set('tiene_vehiculos', 'No');

        // La puerta en "Malo" sugirió una incidencia; se deja para decidir después.
        $this->assertCount(1, $componente->get('incidencias'));
        $this->decidirDespues($componente)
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
        $this->assertSame(['pending'], $inventario->incidents()->pluck('status')->all());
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

        $componente = Livewire::actingAs($this->agente)
            ->test(DiligenciarInventario::class, ['inventarioId' => $inventario->id])
            ->assertSet('paso', 2)
            ->call('irAPaso', 3)
            ->set("valores.hab_{$habitacionId}.ventana", 'Malo')
            ->call('irAPaso', 4);

        $this->decidirDespues($componente)
            ->call('guardarInventario')
            ->assertHasNoErrors()
            ->assertRedirect(route('inventarios.index'));

        $this->assertSame('Malo', $inventario->propiedad->habitaciones()->first()->ventana);
        $this->assertSame($habitacionId, $inventario->propiedad->habitaciones()->first()->id);
        $this->assertSame(1, Inventario::count());
        $this->assertSame(0, InventarioBorrador::count());
    }

    // ===== Residentes y vehículos (paso 4) =====

    public function test_residents_step_starts_with_the_tenant_and_saves_people_and_vehicles(): void
    {
        $componente = $this->iniciar();
        $this->llenarDatosBasicos($componente)->set('inventario.numero_identificacion_arrendatario', '1.077.084.200')
            ->call('irAPaso', 3)->call('irAPaso', 4)
            ->assertSet('paso', 4)
            ->assertSet('residentes.0.nombre', 'Juan Castro')
            ->assertSet('residentes.0.numero_documento', '1077084200');

        $componente
            ->call('agregarResidente')
            ->set('residentes.1.nombre', 'Sofía Castro')
            ->set('residentes.1.tipo_documento', 'TI')
            ->set('residentes.1.numero_documento', '1045 123 456')
            ->set('tiene_vehiculos', 'Sí')
            ->assertCount('vehiculos', 1)
            ->set('vehiculos.0.placa', 'abc-123')
            ->assertSet('vehiculos.0.placa', 'ABC123')
            ->call('agregarVehiculo')
            ->set('vehiculos.1.tipo', 'Moto')
            ->set('vehiculos.1.placa', 'xyz12d')
            ->call('guardarInventario')
            ->assertHasNoErrors()
            ->assertRedirect(route('inventarios.index'));

        $inventario = Inventario::latest('id')->firstOrFail();
        $this->assertSame(['Juan Castro', 'Sofía Castro'], $inventario->residentes->pluck('nombre')->all());
        $this->assertSame('1045123456', $inventario->residentes[1]->numero_documento);
        $this->assertSame(['ABC123', 'XYZ12D'], $inventario->vehiculos->pluck('placa')->all());
        $this->assertSame('Moto', $inventario->vehiculos[1]->tipo);
    }

    public function test_residents_step_is_mandatory(): void
    {
        $componente = $this->iniciar();
        $this->llenarDatosBasicos($componente)->call('irAPaso', 3)->call('irAPaso', 4)
            ->set('residentes.0.numero_documento', '')
            ->call('guardarInventario')
            ->assertHasErrors(['tiene_vehiculos', 'residentes.0.numero_documento'])
            ->assertSet('paso', 4)
            ->set('residentes.0.numero_documento', '1077084200')
            ->set('tiene_vehiculos', 'Sí')
            ->set('vehiculos.0.placa', 'AB')
            ->call('guardarInventario')
            ->assertHasErrors('vehiculos.0.placa');

        $this->assertSame(0, Inventario::count());
    }

    public function test_saving_goes_back_to_the_step_with_the_error(): void
    {
        $componente = $this->iniciar();
        $habitacion = $this->claveDe($componente, 'Habitación Adicional 1');

        $this->llenarDatosBasicos($componente)->call('irAPaso', 3)->call('irAPaso', 4)
            ->set('tiene_vehiculos', 'No')
            ->set("valores.{$habitacion}.puerta", '')
            ->call('guardarInventario')
            ->assertHasErrors("valores.{$habitacion}.puerta")
            ->assertSet('paso', 3);

        $this->assertSame(0, Inventario::count());
    }

    public function test_answering_no_removes_vehicles_when_editing(): void
    {
        $inventario = $this->inventarioGuardado();
        $inventario->vehiculos()->create(['tipo' => 'Carro', 'placa' => 'ABC123', 'orden' => 0]);

        Livewire::actingAs($this->agente)
            ->test(DiligenciarInventario::class, ['inventarioId' => $inventario->id])
            ->assertSet('tiene_vehiculos', 'Sí')
            ->assertSet('vehiculos.0.placa', 'ABC123')
            ->call('irAPaso', 3)->call('irAPaso', 4)
            ->set('tiene_vehiculos', 'No')
            ->call('guardarInventario')
            ->assertHasNoErrors();

        $this->assertSame(0, $inventario->vehiculos()->count());
        $this->assertSame(1, $inventario->residentes()->count());
    }

    public function test_inventory_from_before_this_step_must_complete_it_when_edited(): void
    {
        $inventario = $this->inventarioGuardado();
        $inventario->residentes()->delete(); // como los inventarios que ya están en producción

        Livewire::actingAs($this->agente)
            ->test(DiligenciarInventario::class, ['inventarioId' => $inventario->id])
            ->assertSet('residentes', [])
            ->assertSet('tiene_vehiculos', '')
            ->call('irAPaso', 3)->call('irAPaso', 4)
            ->assertSet('residentes.0.nombre', 'Juan Castro')
            ->call('guardarInventario')
            ->assertHasErrors('tiene_vehiculos');
    }

    public function test_offline_backup_restores_residents_and_vehicles_of_existing_rows(): void
    {
        $componente = $this->iniciar();
        $this->llenarDatosBasicos($componente)->call('irAPaso', 3)->call('irAPaso', 4)->set('tiene_vehiculos', 'Sí');

        $componente->call('restaurarDesdeDispositivo', [
            'residentes.0.nombre' => 'Juan Castro Pérez',
            'residentes.5.nombre' => 'Fila que no existe',
            'residentes.0.id' => '999',
            'vehiculos.0.placa' => 'QWE987',
            'tiene_vehiculos' => 'Sí',
        ])
            ->assertSet('residentes.0.nombre', 'Juan Castro Pérez')
            ->assertSet('residentes.0.id', null)
            ->assertCount('residentes', 1)
            ->assertSet('vehiculos.0.placa', 'QWE987');
    }

    public function test_draft_saved_before_this_step_still_loads(): void
    {
        $borradorId = $this->iniciar()->get('borradorId');
        $borrador = InventarioBorrador::findOrFail($borradorId);
        $estado = $borrador->estado;
        unset($estado['residentes'], $estado['tiene_vehiculos'], $estado['vehiculos']);
        $borrador->forceFill(['estado' => $estado])->save();

        Livewire::actingAs($this->agente)
            ->test(DiligenciarInventario::class, ['borrador' => $borradorId])
            ->assertSet('residentes', [])
            ->assertSet('tiene_vehiculos', '');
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

    private function iniciar(): Testable
    {
        $this->actingAs($this->agente);

        return Livewire::test(DiligenciarInventario::class)
            ->call('seleccionarPlantilla', $this->plantilla->id)
            ->assertSet('paso', 2);
    }

    private function llenarDatosBasicos(Testable $componente): Testable
    {
        $datos = [
            'inventory_type' => 'move_in',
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

    /** Deja todas las incidencias sugeridas en "decidir después". */
    private function decidirDespues(Testable $componente): Testable
    {
        foreach (array_keys($componente->get('incidencias')) as $uuid) {
            $componente->set("incidencias.{$uuid}.decision", 'later');
        }

        return $componente;
    }

    private function claveDe(Testable $componente, string $titulo): string
    {
        return collect($componente->get('secciones'))->firstWhere('titulo', $titulo)['key'];
    }

    private function inventarioGuardado(): Inventario
    {
        $componente = $this->iniciar();
        $this->llenarDatosBasicos($componente)->call('irAPaso', 3)->call('irAPaso', 4)
            ->set('tiene_vehiculos', 'No')
            ->call('guardarInventario')->assertHasNoErrors();

        return Inventario::latest('id')->firstOrFail();
    }
}
