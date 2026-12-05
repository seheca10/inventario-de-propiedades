<?php

namespace Tests\Feature;

use App\Models\Apartment;
use App\Models\Condominio;
use App\Models\Contractor;
use App\Models\Owner;
use App\Models\PqrsTicket;
use App\Models\SystemSetting;
use App\Models\TicketAssignment;
use App\Models\TicketSchedule;
use App\Models\User;
use App\Services\Pqrs\PqrsWorkflow as W;
use App\Support\TrabajoContratista;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

/**
 * Panel del contratista: qué ve en cada tarjeta, qué puede hacer y cuándo.
 */
class ContractorPanelTest extends TestCase
{
    use RefreshDatabase;

    private User $user;
    private Contractor $contractor;
    private Apartment $apartment;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RoleSeeder::class);
        $this->user = User::create(['name' => 'Carlos Pérez', 'email' => 'carlos@cartagenanorte.test', 'password' => Hash::make('x')]);
        $this->user->assignRole(RoleSeeder::CONTRACTOR);
        $this->contractor = Contractor::create(['user_id' => $this->user->id, 'name' => 'Carlos Pérez', 'email' => 'carlos@cartagenanorte.test', 'phone' => '3001112233']);

        $condominio = Condominio::create(['nombre' => 'Brisas del Norte']);
        $owner = Owner::create(['name' => 'María Ortiz', 'email' => 'owner@cartagenanorte.test', 'phone' => '3000000301']);
        $this->apartment = Apartment::create(['owner_id' => $owner->id, 'condominio_id' => $condominio->id, 'bloque' => 'A', 'numero_apartamento' => '302']);
    }

    private function ticket(string $status, array $extra = []): PqrsTicket
    {
        $ticket = PqrsTicket::create(array_merge([
            'category' => 'Plomeria', 'issue_type' => 'Fuga de agua', 'description' => 'Gotea el lavaplatos',
            'apartment_id' => $this->apartment->id, 'owner_id' => $this->apartment->owner_id,
            'reporter_name' => 'Juan Castro', 'reporter_phone' => '3000000401',
        ], $extra));
        $ticket->forceFill(['status' => $status])->save();
        TicketAssignment::create(['ticket_id' => $ticket->id, 'contractor_id' => $this->contractor->id, 'assigned_at' => now(), 'status' => 'accepted']);

        return $ticket;
    }

    private function visita(PqrsTicket $ticket, string $tipo, $fecha): TicketSchedule
    {
        return TicketSchedule::create(['ticket_id' => $ticket->id, 'type' => $tipo, 'scheduled_at' => $fecha, 'confirmed_at' => now()]);
    }

    public function test_panel_groups_jobs_and_shows_where_to_go(): void
    {
        $nuevo = $this->ticket(W::ASSIGNED_PENDING_ACCEPT);
        $esperando = $this->ticket(W::QUOTED);
        $cerrado = $this->ticket(W::CLOSED);

        $respuesta = $this->actingAs($this->user)->get(route('contractors.admin'))->assertOk()
            ->assertSee('Hola, Carlos')
            ->assertSee('Brisas del Norte · Bloque A · Apto 302')
            ->assertSee('Cómo llegar')
            ->assertSee('Aceptar el caso')
            ->assertSee('Esperando aprobación del propietario')
            ->assertSee('Historial');

        $grupos = $respuesta->viewData('grupos');
        $this->assertSame([$nuevo->id], $grupos[TrabajoContratista::POR_HACER]->pluck('ticket.id')->all());
        $this->assertSame([$esperando->id], $grupos[TrabajoContratista::EN_ESPERA]->pluck('ticket.id')->all());
        $this->assertSame([$cerrado->id], $grupos[TrabajoContratista::HISTORIAL]->pluck('ticket.id')->all());
    }

    public function test_unregistered_reporter_without_unit_still_renders(): void
    {
        $this->ticket(W::ASSIGNED_PENDING_ACCEPT, ['apartment_id' => null, 'owner_id' => null, 'reporter_phone' => null]);

        $this->actingAs($this->user)->get(route('contractors.admin'))->assertOk()
            ->assertSee('Ubicación por confirmar');
    }

    public function test_work_cannot_start_before_the_visit_day_but_can_after(): void
    {
        $ticket = $this->ticket(W::WORK_CONFIRMED);
        $visita = $this->visita($ticket, 'work', now()->addDay()->setTime(9, 0));

        $this->actingAs($this->user)->get(route('contractors.admin'))->assertSee('Iniciar trabajo · desde el');
        $this->actingAs($this->user)->from(route('contractors.admin'))
            ->put(route('start.work-schedule', $ticket))
            ->assertRedirect(route('contractors.admin'))
            ->assertSessionHas('error');
        $this->assertSame(W::WORK_CONFIRMED, $ticket->fresh()->status);

        // Si la visita se corrió y ya pasó el día, no queda bloqueado.
        $visita->update(['scheduled_at' => now()->subDays(2)]);
        $this->actingAs($this->user)->put(route('start.work-schedule', $ticket))->assertRedirect(route('contractors.admin'));
        $this->assertSame(W::IN_PROGRESS, $ticket->fresh()->status);
    }

    public function test_quote_shows_and_charges_the_same_administrative_fee(): void
    {
        SystemSetting::set('quote_administrative_fee', 25000);
        $ticket = $this->ticket(W::DIAGNOSED);

        $this->actingAs($this->user)->get(route('contractors.admin'))
            ->assertSee('Enviar cotización')
            ->assertSee('$25.000')
            ->assertSee('Enviar al propietario');

        $this->actingAs($this->user)->post(route('contractors.quote-ticket', $ticket), [
            'description' => 'Cambio de sifón', 'labor_cost' => 50000, 'material_cost' => 30000,
        ])->assertRedirect(route('contractors.admin'));

        $quote = $ticket->quotes()->firstOrFail();
        $this->assertEquals(25000, $quote->administrative_cost);
        $this->assertEquals(105000, $quote->total_amount);
    }

    public function test_diagnosis_report_page_and_invalid_signature(): void
    {
        $ticket = $this->ticket(W::VISIT_CONFIRMED);
        $this->visita($ticket, 'diagnostic', now()->setTime(8, 0));

        $this->actingAs($this->user)->get(route('contractors.register-schedule-view', $ticket))->assertOk()
            ->assertSee('Registrar diagnóstico')
            ->assertSee('Brisas del Norte · Bloque A · Apto 302')
            ->assertSee('https://cdnjs.cloudflare.com/ajax/libs/signature_pad/', false)
            ->assertDontSee('http://keith-wood.name', false);

        $this->actingAs($this->user)->from(route('contractors.register-schedule-view', $ticket))
            ->post(route('contractors.register-scheulde', $ticket), ['report' => 'Empaque dañado', 'firma_arrendador' => 'no-es-una-imagen'])
            ->assertSessionHasErrors('firma_arrendador');
        $this->assertSame(W::VISIT_CONFIRMED, $ticket->fresh()->status);

        // Sin firma (arrendatario ausente) se puede registrar.
        $this->actingAs($this->user)->post(route('contractors.register-scheulde', $ticket), ['report' => 'Empaque dañado'])
            ->assertRedirect(route('contractors.admin'));
        $this->assertSame(W::DIAGNOSED, $ticket->fresh()->status);
    }

    public function test_report_page_is_not_available_without_a_pending_visit(): void
    {
        $ticket = $this->ticket(W::QUOTED);

        $this->actingAs($this->user)->get(route('contractors.register-schedule-view', $ticket))
            ->assertRedirect(route('contractors.admin'))
            ->assertSessionHas('error');
    }
}
