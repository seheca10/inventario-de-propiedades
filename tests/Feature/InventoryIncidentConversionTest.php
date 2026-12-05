<?php

namespace Tests\Feature;

use App\Http\Livewire\DiligenciarInventario;
use App\Http\Livewire\InventoryIncidentsTray;
use App\Models\Apartment;
use App\Models\Condominio;
use App\Models\Inventario;
use App\Models\InventoryIncident;
use App\Models\InventoryTemplate;
use App\Models\Owner;
use App\Models\PqrsTicket;
use App\Models\PqrstLog;
use App\Models\Tenant;
use App\Models\TicketAttachment;
use App\Models\User;
use App\Services\Inventarios\InventoryIncidentService;
use App\Services\Pqrs\PqrsWorkflow;
use App\Services\PqrsService;
use Database\Seeders\InventoryTemplateSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;
use RuntimeException;
use Tests\TestCase;

/**
 * Sprint 7: conversión de incidencias de inventario en tickets PQRS, al
 * guardar el inventario y desde la bandeja de pendientes.
 */
class InventoryIncidentConversionTest extends TestCase
{
    use RefreshDatabase;

    private User $agente;
    private InventoryTemplate $plantilla;
    private Condominio $condominio;
    private Owner $owner;

    protected function setUp(): void
    {
        parent::setUp();

        Mail::fake();
        Storage::fake('public');
        $this->seed(RoleSeeder::class);
        $this->seed(InventoryTemplateSeeder::class);

        $this->agente = $this->usuario(RoleSeeder::AGENT);
        $this->plantilla = InventoryTemplate::where('nombre', 'Apartamento Tipo A')->firstOrFail();
        $this->condominio = Condominio::create(['nombre' => 'Brisas del Norte']);
        $this->owner = Owner::create(['name' => 'María Ortiz', 'email' => 'owner@cartagenanorte.test', 'phone' => '3000000301']);
    }

    // -------------------------------------------------------------------------
    // Al guardar el inventario
    // -------------------------------------------------------------------------

    public function test_with_a_linked_apartment_the_ticket_is_born_validated_with_its_photos(): void
    {
        $apartment = $this->apartamento();
        $tenant = Tenant::create(['name' => 'Juan Castro', 'document_type' => 'cedula', 'document_number' => '1077084200', 'email' => 'juan@cartagenanorte.test']);
        $apartment->tenants()->attach($tenant->id, ['active' => true, 'started_at' => now()->toDateString()]);

        $componente = $this->conIncidenciaEnPuerta();
        $componente->set('incidenciaFoto', UploadedFile::fake()->image('puerta.jpg'));
        $this->guardar($componente)->assertHasNoErrors();

        $ticket = PqrsTicket::firstOrFail();
        $this->assertSame(PqrsWorkflow::VALIDATED, $ticket->status);
        $this->assertSame(PqrsTicket::CHANNEL_INVENTORY, $ticket->channel);
        $this->assertSame(PqrsTicket::REPORTER_AGENCY, $ticket->reporter_type);
        $this->assertSame($apartment->id, $ticket->apartment_id);
        $this->assertSame($this->owner->id, $ticket->owner_id);
        $this->assertSame($tenant->id, $ticket->tenant_id);
        $this->assertSame('owner', $ticket->cost_bearer);
        $this->assertTrue($ticket->managed_internally);
        $this->assertSame('Carpinteria', $ticket->category);
        $this->assertStringContainsString('La puerta no cierra', $ticket->description);
        $this->assertStringContainsString('Detectado en el inventario de entrega #', $ticket->description);
        $this->assertStringContainsString('Habitación Adicional 1 › Puerta (estado: Malo)', $ticket->description);

        $foto = TicketAttachment::where('pqrs_ticket_id', $ticket->id)->firstOrFail();
        $this->assertSame(TicketAttachment::STAGE_REPORT, $foto->stage);
        Storage::disk('public')->assertExists($foto->file_path);

        $incidencia = InventoryIncident::firstOrFail();
        $this->assertSame(InventoryIncident::STATUS_CONVERTED, $incidencia->status);
        $this->assertSame($ticket->id, $incidencia->pqrs_ticket_id);
        $this->assertSame($this->agente->id, $incidencia->decided_by);

        $this->assertStringContainsString('Radicado desde el inventario de entrega #', PqrstLog::where('ticket_id', $ticket->id)->where('event_type', 'created')->value('description'));
        $this->assertStringContainsString("Se creó el PQRS {$ticket->ticket_number}", session('success'));
    }

    public function test_without_a_registered_apartment_the_ticket_waits_for_validation_with_the_inventory_address(): void
    {
        $this->guardar($this->conIncidenciaEnPuerta())->assertHasNoErrors();

        $ticket = PqrsTicket::firstOrFail();
        $this->assertSame(PqrsWorkflow::CREATED, $ticket->status);
        $this->assertNull($ticket->apartment_id);
        $this->assertSame($this->condominio->id, $ticket->condominio_id);
        $this->assertSame('10', $ticket->reported_block);
        $this->assertSame('202', $ticket->reported_unit);
        $this->assertSame('Juan Castro', $ticket->reporter_name);
        $this->assertSame('1077084200', $ticket->reporter_document);
        Mail::assertNothingSent();
    }

    public function test_a_move_out_charges_the_tenant_unless_the_inspector_changed_it(): void
    {
        $componente = $this->conIncidenciaEnPuerta(['inventory_type' => 'move_out']);
        $this->guardar($componente)->assertHasNoErrors();
        $this->assertSame('tenant', PqrsTicket::firstOrFail()->cost_bearer);

        $componente = $this->conIncidenciaEnPuerta(['inventory_type' => 'move_out', 'numero_contrato' => 'CTA-2']);
        $uuid = array_key_first($componente->get('incidencias'));
        $componente->set("incidencias.{$uuid}.cost_bearer", 'owner');
        $this->guardar($componente)->assertHasNoErrors();
        $this->assertSame('owner', PqrsTicket::latest('id')->firstOrFail()->cost_bearer);
    }

    public function test_a_failed_conversion_keeps_the_inventory_and_leaves_the_incident_pending(): void
    {
        $this->mock(PqrsService::class, fn ($mock) => $mock->shouldReceive('createFromInventoryIncident')->andThrow(new RuntimeException('Sin conexión con el correo')));

        $this->guardar($this->conIncidenciaEnPuerta())->assertHasNoErrors()->assertRedirect(route('inventarios.index'));

        $this->assertSame(1, Inventario::count());
        $this->assertSame(0, PqrsTicket::count());
        $this->assertSame(InventoryIncident::STATUS_PENDING, InventoryIncident::firstOrFail()->status);
        $this->assertStringContainsString('No se pudo crear el PQRS de: Habitación Adicional 1 › Puerta', session('success'));
    }

    public function test_converting_again_never_duplicates_the_ticket(): void
    {
        $this->guardar($this->conIncidenciaEnPuerta())->assertHasNoErrors();
        $incidencia = InventoryIncident::firstOrFail();

        $resultado = app(InventoryIncidentService::class)->convertMarked($incidencia->inventario, [$incidencia->uuid], $this->agente);

        $this->assertSame([], $resultado['tickets']);
        $this->assertSame(1, PqrsTicket::count());
        $this->expectExceptionMessage('ya fue convertida');
        app(InventoryIncidentService::class)->convert($incidencia, $this->agente);
    }

    public function test_an_inventory_with_converted_incidents_cannot_be_deleted(): void
    {
        $this->guardar($this->conIncidenciaEnPuerta())->assertHasNoErrors();
        $admin = $this->usuario(RoleSeeder::ADMIN);
        $inventario = Inventario::firstOrFail();

        $this->assertFalse(Gate::forUser($admin)->allows('delete', $inventario));

        InventoryIncident::query()->update(['status' => 'dismissed', 'pqrs_ticket_id' => null]);
        $this->assertTrue(Gate::forUser($admin)->allows('delete', $inventario));
    }

    // -------------------------------------------------------------------------
    // Bandeja de pendientes
    // -------------------------------------------------------------------------

    public function test_pending_incidents_are_converted_or_dismissed_from_the_tray(): void
    {
        $componente = $this->conIncidenciaEnPuerta();
        $habitacion = $this->claveDe($componente, 'Habitación Adicional 1');
        $componente->set("valores.{$habitacion}.ventana", 'Malo');
        foreach (array_keys($componente->get('incidencias')) as $uuid) {
            $componente->set("incidencias.{$uuid}.decision", 'later');
        }
        $this->guardar($componente)->assertHasNoErrors();

        $inventario = Inventario::firstOrFail();
        [$puerta, $ventana] = $inventario->incidents->all();

        $this->get(route('inventarios.index'))->assertOk()->assertSee(route('inventarios.incidents', $inventario));
        $this->get(route('inventarios.incidents', $inventario))->assertOk()->assertSee('Pendientes (2)');

        $bandeja = Livewire::test(InventoryIncidentsTray::class, ['inventario' => $inventario]);
        $bandeja->call('dismiss', $ventana->id)->assertHasErrors("form.{$ventana->id}.dismissal_reason");
        $bandeja->set("form.{$ventana->id}.dismissal_reason", 'Desgaste normal')->call('dismiss', $ventana->id)
            ->assertRedirect(route('inventarios.incidents', $inventario));
        $this->assertSame('dismissed', $ventana->fresh()->status);
        $this->assertSame($this->agente->id, $ventana->fresh()->decided_by);

        $bandeja = Livewire::test(InventoryIncidentsTray::class, ['inventario' => $inventario])
            ->assertSet("form.{$puerta->id}.description", 'La puerta no cierra')
            ->set("form.{$puerta->id}.issue_type", 'Bisagras dañadas')
            ->call('convert', $puerta->id)
            ->assertHasNoErrors();

        $ticket = PqrsTicket::firstOrFail();
        $this->assertSame('Bisagras dañadas', $ticket->issue_type);
        $this->assertSame($ticket->id, $puerta->fresh()->pqrs_ticket_id);

        $this->get(route('inventarios.incidents', $inventario))->assertOk()->assertSee($ticket->ticket_number)->assertSee('Desgaste normal');
    }

    public function test_the_tray_requires_the_incidents_permission_to_decide(): void
    {
        $componente = $this->conIncidenciaEnPuerta();
        $uuid = array_key_first($componente->get('incidencias'));
        $componente->set("incidencias.{$uuid}.decision", 'later');
        $this->guardar($componente)->assertHasNoErrors();
        $inventario = Inventario::firstOrFail();
        $incidencia = $inventario->incidents->first();

        $this->actingAs($this->usuario(RoleSeeder::ASSISTANT));
        $this->get(route('inventarios.incidents', $inventario))->assertOk()->assertSee('No tienes permiso para crear PQRS');

        Livewire::test(InventoryIncidentsTray::class, ['inventario' => $inventario])->call('convert', $incidencia->id)->assertForbidden();
        Livewire::test(InventoryIncidentsTray::class, ['inventario' => $inventario])
            ->set("form.{$incidencia->id}.dismissal_reason", 'x')->call('dismiss', $incidencia->id)->assertForbidden();

        $this->assertSame('pending', $incidencia->fresh()->status);
    }

    // -------------------------------------------------------------------------
    // Helpers
    // -------------------------------------------------------------------------

    /** Formulario en el paso 3 con la puerta en "Malo" y la incidencia completa para crear el PQRS. */
    private function conIncidenciaEnPuerta(array $datos = []): Testable
    {
        $this->actingAs($this->agente);
        $componente = Livewire::test(DiligenciarInventario::class)->call('seleccionarPlantilla', $this->plantilla->id);

        foreach (array_merge($this->datosBasicos(), $datos) as $campo => $valor) {
            $componente->set("inventario.{$campo}", $valor);
        }

        $componente->call('irAPaso', 3)->assertHasNoErrors();
        $componente->set('valores.' . $this->claveDe($componente, 'Habitación Adicional 1') . '.puerta', 'Malo');
        $uuid = array_key_first($componente->get('incidencias'));

        return $componente->call('editarIncidencia', $uuid)
            ->set("incidencias.{$uuid}.description", 'La puerta no cierra')
            ->set("incidencias.{$uuid}.category", 'Carpinteria')
            ->set("incidencias.{$uuid}.issue_type", 'Puerta dañada');
    }

    private function guardar(Testable $componente): Testable
    {
        return $componente->call('cerrarIncidencia')->call('irAPaso', 4)->set('tiene_vehiculos', 'No')->call('irAPaso', 5)->call('guardarInventario');
    }

    private function apartamento(): Apartment
    {
        return Apartment::create([
            'owner_id' => $this->owner->id,
            'condominio_id' => $this->condominio->id,
            'grouping_type' => 'tower',
            'bloque' => '10',
            'numero_apartamento' => '202',
        ]);
    }

    private function claveDe(Testable $componente, string $titulo): string
    {
        return collect($componente->get('secciones'))->firstWhere('titulo', $titulo)['key'];
    }

    private function datosBasicos(): array
    {
        return [
            'inventory_type' => 'move_in',
            'condominio' => (string) $this->condominio->id, 'numero_contrato' => 'CTA-326', 'fmi' => '060-397363',
            'arrendatario' => 'Juan Castro', 'numero_identificacion_arrendatario' => '1077084200',
            'corre_electronico_arrendatario' => 'juan@cartagenanorte.test', 'inmueble' => 'PL 10-202',
            'numero_inmueble' => '296', 'torre' => '10', 'numero_apartamento' => '202', 'metros' => '71',
            'aires_acondicinados' => '2', 'controles_aires_acondicinados' => '2', 'ventiladores' => '0',
            'numero_de_llaves' => '2', 'numero_de_llaves_depositos' => '0', 'numero_de_llaves_habitaciones' => '2',
            'lectura_medidor_luz' => '12345', 'lectura_medidor_agua' => '678.5', 'lectura_medidor_gas' => '90',
        ];
    }

    private function usuario(string $rol): User
    {
        $user = User::create(['name' => $rol, 'email' => uniqid('u') . '@cartagenanorte.test', 'password' => Hash::make('x')]);
        $user->assignRole($rol);

        return $user;
    }
}
