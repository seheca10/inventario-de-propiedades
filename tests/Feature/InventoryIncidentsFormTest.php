<?php

namespace Tests\Feature;

use App\Http\Livewire\DiligenciarInventario;
use App\Models\Condominio;
use App\Models\Inventario;
use App\Models\InventarioBorrador;
use App\Models\InventoryIncident;
use App\Models\InventoryTemplate;
use App\Models\User;
use App\Services\Inventarios\InventarioFormulario;
use Database\Seeders\InventoryTemplateSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * Sprint 7: incidencias en el formulario de campo. Sugeridas por "Malo",
 * reportadas a mano, resumen antes de guardar y persistencia idempotente.
 */
class InventoryIncidentsFormTest extends TestCase
{
    use RefreshDatabase;

    private User $agente;
    private InventoryTemplate $plantilla;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('public');
        $this->seed(RoleSeeder::class);
        $this->seed(InventoryTemplateSeeder::class);
        Condominio::create(['nombre' => 'Brisas del Norte']);

        $this->agente = User::create(['name' => 'Agente', 'email' => 'agente@cartagenanorte.test', 'password' => Hash::make('x')]);
        $this->agente->assignRole(RoleSeeder::AGENT);
        $this->plantilla = InventoryTemplate::where('nombre', 'Apartamento Tipo A')->firstOrFail();
    }

    // -------------------------------------------------------------------------
    // Sugeridas y manuales
    // -------------------------------------------------------------------------

    public function test_a_bad_item_suggests_an_incident_that_goes_away_if_untouched(): void
    {
        $componente = $this->enInspeccion();
        $cocina = $this->claveDe($componente, 'Habitación Adicional 1');

        $componente->set("valores.{$cocina}.puerta", 'Malo')->assertSee('Incidencia sugerida');

        $incidencia = $this->unica($componente);
        $this->assertSame('suggested', $incidencia['origin']);
        $this->assertSame('puerta', $incidencia['item_key']);
        $this->assertSame('Malo', $incidencia['item_condition']);
        $this->assertSame('convert', $incidencia['decision']);
        $this->assertSame('owner', $incidencia['cost_bearer']);

        $componente->set("valores.{$cocina}.puerta", 'Bueno');
        $this->assertSame([], $componente->get('incidencias'));
    }

    public function test_an_edited_suggestion_is_kept_when_the_item_improves(): void
    {
        $componente = $this->enInspeccion();
        $cocina = $this->claveDe($componente, 'Habitación Adicional 1');

        $componente->set("valores.{$cocina}.puerta", 'Malo');
        $uuid = $this->unica($componente)['uuid'];

        $componente->set("incidencias.{$uuid}.description", 'Bisagra rota')
            ->set("valores.{$cocina}.puerta", 'Regular');

        $this->assertSame('Bisagra rota', $this->unica($componente)['description']);
        $this->assertSame('Regular', $this->unica($componente)['item_condition']);
    }

    public function test_damage_can_be_reported_by_hand_on_a_good_item_or_a_whole_section(): void
    {
        $componente = $this->enInspeccion();
        $cocina = $this->claveDe($componente, 'Habitación Adicional 1');

        $componente->call('reportarDano', $cocina, 'ventana');
        $manual = $this->unica($componente);
        $this->assertSame('manual', $manual['origin']);
        $this->assertSame('Bueno', $manual['item_condition']);
        $componente->assertSet('incidenciaEditando', $manual['uuid'])->assertSee('Daño reportado');

        $componente->call('cerrarIncidencia')->call('reportarDano', $cocina);
        $this->assertCount(2, $componente->get('incidencias'));
        $this->assertNull(collect($componente->get('incidencias'))->last()['item_key']);

        // Un ítem inexistente no se acepta.
        $componente->call('reportarDano', $cocina, 'campo_inventado');
        $this->assertCount(2, $componente->get('incidencias'));

        $componente->call('quitarIncidencia', $manual['uuid']);
        $this->assertCount(1, $componente->get('incidencias'));
    }

    public function test_a_move_out_inventory_charges_the_tenant_by_default(): void
    {
        $componente = $this->enInspeccion(['inventory_type' => 'move_out']);
        $cocina = $this->claveDe($componente, 'Habitación Adicional 1');

        $componente->set("valores.{$cocina}.puerta", 'Malo');
        $this->assertSame('tenant', $this->unica($componente)['cost_bearer']);

        // El inspector puede cambiarlo y su elección se respeta.
        $uuid = $this->unica($componente)['uuid'];
        $componente->set("incidencias.{$uuid}.cost_bearer", 'owner')->set('inventario.inventory_type', 'move_in')->set('inventario.inventory_type', 'move_out');
        $this->assertSame('owner', $this->unica($componente)['cost_bearer']);
    }

    public function test_a_photo_is_stored_with_the_incident(): void
    {
        $componente = $this->enInspeccion();
        $componente->call('reportarDano', $this->claveDe($componente, 'Habitación Adicional 1'), 'ventana')
            ->set('incidenciaFoto', UploadedFile::fake()->image('piso.jpg'))
            ->assertHasNoErrors();

        $fotos = $this->unica($componente)['photos'];
        $this->assertCount(1, $fotos);
        Storage::disk('public')->assertExists($fotos[0]);
    }

    // -------------------------------------------------------------------------
    // Sin conexión y borrador
    // -------------------------------------------------------------------------

    public function test_incidents_survive_the_server_draft_and_the_device_backup(): void
    {
        $componente = $this->enInspeccion();
        $cocina = $this->claveDe($componente, 'Habitación Adicional 1');
        $bano = $this->claveDe($componente, 'Baño Adicional / Social 1');
        $componente->set("valores.{$cocina}.puerta", 'Malo');
        $uuid = $this->unica($componente)['uuid'];

        // Sin conexión: la descripción y otro ítem en "Malo" llegan después desde el dispositivo.
        $componente->call('restaurarDesdeDispositivo', [
            "incidencias.{$uuid}.description" => 'Escrito sin conexión',
            "incidencias.{$uuid}.status" => 'converted', // no editable: se ignora
            "valores.{$bano}.puerta" => 'Malo',
        ]);

        $this->assertCount(2, $componente->get('incidencias'));
        $this->assertSame('Escrito sin conexión', $componente->get('incidencias')[$uuid]['description']);
        $this->assertSame('pending', $componente->get('incidencias')[$uuid]['status']);

        // Se retoma el borrador (otro dispositivo, otra sesión).
        $borradorId = $componente->get('borradorId');
        $this->assertCount(2, InventarioBorrador::findOrFail($borradorId)->estado['incidencias']);

        Livewire::actingAs($this->agente)
            ->test(DiligenciarInventario::class, ['borrador' => $borradorId])
            ->assertSet("incidencias.{$uuid}.description", 'Escrito sin conexión');
    }

    // -------------------------------------------------------------------------
    // Resumen y guardado
    // -------------------------------------------------------------------------

    public function test_the_summary_validates_what_each_decision_needs(): void
    {
        $componente = $this->enInspeccion();
        $cocina = $this->claveDe($componente, 'Habitación Adicional 1');
        $componente->set("valores.{$cocina}.puerta", 'Malo')->set("valores.{$cocina}.ventana", 'Malo');
        [$puerta, $ventana] = array_keys($componente->get('incidencias'));

        $componente->call('irAPaso', 4)->set('tiene_vehiculos', 'No')->call('irAPaso', 5)
            ->assertSet('paso', 5)
            ->assertSee('Se detectaron 2 incidencias')
            ->set("incidencias.{$ventana}.decision", 'dismiss')
            ->call('guardarInventario')
            ->assertHasErrors([
                "incidencias.{$puerta}.description", "incidencias.{$puerta}.category", "incidencias.{$puerta}.issue_type",
                "incidencias.{$ventana}.dismissal_reason",
            ])
            ->assertSet('paso', 5);

        $this->assertSame(0, Inventario::count());

        $componente
            ->set("incidencias.{$puerta}.description", 'La puerta no cierra')
            ->set("incidencias.{$puerta}.category", 'Carpinteria')
            ->set("incidencias.{$puerta}.issue_type", 'Puerta dañada')
            ->set("incidencias.{$ventana}.dismissal_reason", 'Desgaste normal')
            ->call('guardarInventario')
            ->assertHasNoErrors()
            ->assertRedirect(route('inventarios.index'));

        $guardadas = Inventario::firstOrFail()->incidents->keyBy('uuid');
        $this->assertSame('converted', $guardadas[$puerta]->status); // "Crear PQRS" se convierte al guardar
        $this->assertNotNull($guardadas[$puerta]->pqrs_ticket_id);
        $this->assertSame('Puerta dañada', $guardadas[$puerta]->issue_type);
        $this->assertSame('Habitación Adicional 1 › Puerta', $guardadas[$puerta]->location_label);
        $this->assertSame($this->agente->id, $guardadas[$puerta]->created_by);
        $this->assertSame('dismissed', $guardadas[$ventana]->status);
        $this->assertSame('Desgaste normal', $guardadas[$ventana]->dismissal_reason);
        $this->assertSame($this->agente->id, $guardadas[$ventana]->decided_by);
        $this->assertNotNull($guardadas[$ventana]->decided_at);
    }

    public function test_without_the_permission_incidents_stay_pending(): void
    {
        $this->agente->roles->each(fn ($rol) => $rol->revokePermissionTo('inventories.incidents'));
        $this->agente->refresh();
        app()['cache']->forget(config('permission.cache.key'));

        $componente = $this->enInspeccion();
        $cocina = $this->claveDe($componente, 'Habitación Adicional 1');
        $componente->set("valores.{$cocina}.puerta", 'Malo');
        $uuid = $this->unica($componente)['uuid'];

        $componente->call('irAPaso', 4)->set('tiene_vehiculos', 'No')->call('irAPaso', 5)
            ->assertSee('No tienes permiso para crear PQRS')
            ->set("incidencias.{$uuid}.decision", 'dismiss')
            ->call('guardarInventario')
            ->assertHasNoErrors();

        $this->assertSame('pending', InventoryIncident::where('uuid', $uuid)->value('status'));
    }

    public function test_saving_twice_with_the_same_uuid_does_not_duplicate_and_converted_ones_are_untouched(): void
    {
        $formulario = new InventarioFormulario();
        $estado = $this->estadoValido();
        $cocina = collect($estado['secciones'])->firstWhere('titulo', 'Habitación Adicional 1');
        $estado['valores'][$cocina['key']]['puerta'] = 'Malo';
        $estado['incidencias'] = app(\App\Services\Inventarios\InventoryIncidentForm::class)->syncSuggestions($estado);
        $uuid = array_key_first($estado['incidencias']);

        $inventario = $formulario->guardar($estado, $this->agente, null, $this->plantilla->id);
        $formulario->guardar($estado, $this->agente, $inventario, $this->plantilla->id);
        $this->assertSame(1, InventoryIncident::count());

        // Una convertida no se modifica ni se borra desde el inventario.
        InventoryIncident::where('uuid', $uuid)->update(['status' => 'converted', 'description' => 'Original']);
        $estado['incidencias'] = [];
        $formulario->guardar($estado, $this->agente, $inventario, $this->plantilla->id);

        $this->assertSame('Original', InventoryIncident::where('uuid', $uuid)->value('description'));

        // Al editar, la convertida aparece como solo lectura.
        $cargado = $formulario->desdeInventario($inventario->fresh());
        $this->assertSame('converted', $cargado['incidencias'][$uuid]['status']);
        $this->assertNull($cargado['incidencias'][$uuid]['decision']);
    }

    public function test_editing_removes_a_pending_incident_that_was_taken_out(): void
    {
        $formulario = new InventarioFormulario();
        $estado = $this->estadoValido();
        $cocina = collect($estado['secciones'])->firstWhere('titulo', 'Habitación Adicional 1');
        $estado['valores'][$cocina['key']]['puerta'] = 'Malo';
        $estado['incidencias'] = app(\App\Services\Inventarios\InventoryIncidentForm::class)->syncSuggestions($estado);
        $inventario = $formulario->guardar($estado, $this->agente, null, $this->plantilla->id);

        $cargado = $formulario->desdeInventario($inventario);
        $this->assertSame('later', collect($cargado['incidencias'])->first()['decision']);

        $cargado['incidencias'] = [];
        $formulario->guardar($cargado, $this->agente, $inventario, $this->plantilla->id);
        $this->assertSame(0, InventoryIncident::count());
    }

    // -------------------------------------------------------------------------
    // Helpers
    // -------------------------------------------------------------------------

    private function enInspeccion(array $datos = []): Testable
    {
        $this->actingAs($this->agente);
        $componente = Livewire::test(DiligenciarInventario::class)->call('seleccionarPlantilla', $this->plantilla->id);

        foreach (array_merge($this->datosBasicos(), $datos) as $campo => $valor) {
            $componente->set("inventario.{$campo}", $valor);
        }

        return $componente->call('irAPaso', 3)->assertHasNoErrors()->assertSet('paso', 3);
    }

    private function unica(Testable $componente): array
    {
        $incidencias = $componente->get('incidencias');
        $this->assertCount(1, $incidencias);

        return array_values($incidencias)[0];
    }

    private function claveDe(Testable $componente, string $titulo): string
    {
        return collect($componente->get('secciones'))->firstWhere('titulo', $titulo)['key'];
    }

    private function estadoValido(): array
    {
        $estado = (new InventarioFormulario())->desdePlantilla($this->plantilla, $this->agente);
        $estado['inventario'] = array_merge($estado['inventario'], $this->datosBasicos());

        return $estado;
    }

    private function datosBasicos(): array
    {
        return [
            'inventory_type' => 'move_in',
            'condominio' => (string) Condominio::first()->id, 'numero_contrato' => 'CTA-326', 'fmi' => '060-397363',
            'arrendatario' => 'Juan Castro', 'numero_identificacion_arrendatario' => '1077084200',
            'corre_electronico_arrendatario' => 'juan@cartagenanorte.test', 'inmueble' => 'PL 10-202',
            'numero_inmueble' => '296', 'torre' => '10', 'numero_apartamento' => '202', 'metros' => '71',
            'aires_acondicinados' => '2', 'controles_aires_acondicinados' => '2', 'ventiladores' => '0',
            'numero_de_llaves' => '2', 'numero_de_llaves_depositos' => '0', 'numero_de_llaves_habitaciones' => '2',
            'lectura_medidor_luz' => '12345', 'lectura_medidor_agua' => '678.5', 'lectura_medidor_gas' => '90',
        ];
    }
}
