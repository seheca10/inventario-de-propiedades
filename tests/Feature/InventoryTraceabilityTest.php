<?php

namespace Tests\Feature;

use App\Http\Livewire\DiligenciarInventario;
use App\Models\Condominio;
use App\Models\Inventario;
use App\Models\InventoryIncident;
use App\Models\InventoryTemplate;
use App\Models\Owner;
use App\Models\PqrsTicket;
use App\Models\RegistroSistema;
use App\Models\User;
use App\Services\Inventarios\InventoryIncidentService;
use App\Services\Pqrs\PqrsWorkflow;
use Database\Seeders\InventoryTemplateSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\Feature\Concerns\FillsInventoryIncidents;
use Tests\TestCase;

/**
 * Sprint 7: trazabilidad inventario ↔ PQRS (origen en el ticket, historial del
 * inmueble, aviso en el siguiente inventario, PDF y registro del sistema).
 */
class InventoryTraceabilityTest extends TestCase
{
    use RefreshDatabase, FillsInventoryIncidents;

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

    public function test_the_ticket_shows_its_inventory_origin(): void
    {
        $this->guardar($this->conIncidenciaEnPuerta())->assertHasNoErrors();
        $ticket = PqrsTicket::firstOrFail();
        $inventario = Inventario::firstOrFail();

        $this->get(route('pqrs.show-admin', $ticket))->assertOk()
            ->assertSee('Origen: inventario')
            ->assertSee('#' . $inventario->id)
            ->assertSee('Entrega')
            ->assertSee('Habitación Adicional 1 › Puerta');
    }

    public function test_the_tray_shows_the_ticket_timeline_and_a_cancellation(): void
    {
        $this->guardar($this->conIncidenciaEnPuerta())->assertHasNoErrors();
        $ticket = PqrsTicket::firstOrFail();
        $ticket->forceFill(['status' => PqrsWorkflow::CANCELLED, 'cancellation_reason' => 'El arrendatario lo reparó', 'cancelled_at' => now()])->save();

        $this->get(route('inventarios.incidents', Inventario::firstOrFail()))->assertOk()
            ->assertSee('Línea de tiempo')
            ->assertSee('Incidencia detectada en el inventario')
            ->assertSee('Radicado desde el inventario de entrega')
            ->assertSee('Ticket cancelado: El arrendatario lo reparó');
    }

    public function test_the_apartment_history_lists_inventories_and_tickets(): void
    {
        $apartment = $this->apartamento();
        $this->guardar($this->conIncidenciaEnPuerta())->assertHasNoErrors();
        $ticket = PqrsTicket::firstOrFail();
        $ticket->forceFill(['status' => PqrsWorkflow::CLOSED, 'closed_at' => '2026-12-10 10:00:00'])->save();

        $this->actingAs($this->usuario(RoleSeeder::ADMIN));
        $this->get(route('owners.show', $apartment->owner_id))->assertOk()
            ->assertSee('Historial del inmueble')
            ->assertSee('Inventario de entrega #' . Inventario::firstOrFail()->id)
            ->assertSee("Reparado según {$ticket->ticket_number} (cerrado el 10/12/2026)")
            ->assertSee('desde el inventario #');
    }

    public function test_the_next_inventory_of_the_apartment_shows_what_happened_before(): void
    {
        $this->apartamento();
        $this->guardar($this->conIncidenciaEnPuerta())->assertHasNoErrors();
        $ticket = PqrsTicket::firstOrFail();
        $ticket->forceFill(['status' => PqrsWorkflow::CLOSED, 'closed_at' => '2026-12-10 10:00:00'])->save();

        // Recepción del mismo inmueble: en la inspección se ve el antecedente.
        Livewire::test(DiligenciarInventario::class)
            ->call('seleccionarPlantilla', $this->plantilla->id)
            ->tap(function ($componente) {
                foreach (array_merge($this->datosBasicos(), ['inventory_type' => 'move_out', 'numero_contrato' => 'CTA-2']) as $campo => $valor) {
                    $componente->set("inventario.{$campo}", $valor);
                }
            })
            ->call('irAPaso', 3)
            ->assertHasNoErrors()
            ->assertSee('Este inmueble tiene')
            ->assertSee('resuelto')
            ->assertSee("Reparado según {$ticket->ticket_number} (cerrado el 10/12/2026)");
    }

    public function test_the_document_lists_reported_incidents_with_their_ticket(): void
    {
        $this->guardar($this->conIncidenciaEnPuerta())->assertHasNoErrors();
        $ticket = PqrsTicket::firstOrFail();

        $this->get(route('view-document', Inventario::firstOrFail()))->assertOk()
            ->assertSee('Incidencias reportadas')
            ->assertSee('La puerta no cierra')
            ->assertSee($ticket->ticket_number);
    }

    public function test_conversion_and_dismissal_are_logged_as_activity(): void
    {
        $componente = $this->conIncidenciaEnPuerta();
        $uuid = array_key_first($componente->get('incidencias'));
        $componente->set("incidencias.{$uuid}.decision", 'later');
        $this->guardar($componente)->assertHasNoErrors();

        $incidencia = InventoryIncident::firstOrFail();
        app(InventoryIncidentService::class)->dismiss($incidencia, 'Desgaste normal', $this->agente);

        $this->assertTrue(RegistroSistema::where('evento', 'incidencia.descartada')->where('descripcion', 'like', '%Desgaste normal%')->exists());

        InventoryIncident::whereKey($incidencia->id)->update(['status' => 'pending', 'decided_by' => null, 'decided_at' => null]);
        $ticket = app(InventoryIncidentService::class)->convert($incidencia, $this->agente);

        $this->assertTrue(RegistroSistema::where('evento', 'incidencia.convertida')->where('descripcion', 'like', "%{$ticket->ticket_number}%")->exists());
    }
}
