<?php

namespace Tests\Feature;

use App\Mail\GenerateTicketQuote;
use App\Mail\QuoteReadyForApproval;
use App\Models\Apartment;
use App\Models\Condominio;
use App\Models\Contractor;
use App\Models\Owner;
use App\Models\PqrsTicket;
use App\Models\PqrstLog;
use App\Models\Tenant;
use App\Models\TicketQuote;
use App\Models\User;
use App\Services\Pqrs\PqrsWorkflow;
use App\Services\PqrsService;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

/**
 * Quien asume el costo (spec sprint 7): recibe la cotización y la aprueba o
 * rechaza. El operador puede cambiarlo mientras no haya cotización aprobada.
 */
class PqrsCostBearerTest extends TestCase
{
    use RefreshDatabase;

    private User $operator;
    private User $contractorUser;
    private Contractor $contractor;
    private Owner $owner;
    private Tenant $tenant;
    private Apartment $apartment;

    protected function setUp(): void
    {
        parent::setUp();

        Mail::fake();
        $this->seed(RoleSeeder::class);

        $this->operator = $this->user(RoleSeeder::ASSISTANT);
        $this->contractorUser = $this->user(RoleSeeder::CONTRACTOR);
        $this->contractor = Contractor::create([
            'user_id' => $this->contractorUser->id,
            'name' => 'Técnico Uno',
            'email' => 'tecnico@cartagenanorte.test',
            'phone' => '3000000201',
        ]);

        $condominio = Condominio::create(['nombre' => 'Brisas del Norte']);
        $this->owner = Owner::create(['name' => 'María Ortiz', 'email' => 'owner@cartagenanorte.test', 'phone' => '3000000301']);
        $this->apartment = Apartment::create([
            'owner_id' => $this->owner->id,
            'condominio_id' => $condominio->id,
            'bloque' => 'A',
            'numero_apartamento' => '302',
        ]);
        $this->tenant = Tenant::create([
            'name' => 'Juan Castro',
            'document_type' => 'cedula',
            'document_number' => '1143000001',
            'email' => 'juan@cartagenanorte.test',
            'phone' => '3000000401',
        ]);
    }

    // -------------------------------------------------------------------------
    // Envío y aprobación de la cotización
    // -------------------------------------------------------------------------

    public function test_owner_receives_and_approves_the_quote_by_default(): void
    {
        $ticket = $this->ticketReadyToQuote();
        $quote = $this->submitQuote($ticket);

        Mail::assertSent(QuoteReadyForApproval::class, fn ($mail) => $mail->hasTo('owner@cartagenanorte.test'));
        Mail::assertSent(GenerateTicketQuote::class, fn ($mail) => $mail->hasTo('juan@cartagenanorte.test'));

        $this->post(route('pqrs.public.quote.approve', $quote->access_token))->assertRedirect();

        $this->assertSame(PqrsWorkflow::APPROVED, $ticket->fresh()->status);
        $log = PqrstLog::where('ticket_id', $ticket->id)->where('event_type', 'approve_quote')->firstOrFail();
        $this->assertSame(PqrsWorkflow::ACTOR_OWNER, $log->source);
        $this->assertSame('El propietario aprobó la cotización.', $log->description);
    }

    public function test_tenant_who_pays_receives_and_approves_the_quote(): void
    {
        $ticket = $this->ticketReadyToQuote(PqrsTicket::COST_BEARER_TENANT);
        $quote = $this->submitQuote($ticket);

        Mail::assertSent(QuoteReadyForApproval::class, fn ($mail) => $mail->hasTo('juan@cartagenanorte.test'));
        Mail::assertNotSent(QuoteReadyForApproval::class, fn ($mail) => $mail->hasTo('owner@cartagenanorte.test'));
        Mail::assertNotSent(GenerateTicketQuote::class);

        // Su página de seguimiento le muestra la cotización para aprobarla.
        $this->get(route('pqrs.public.show', $ticket->public_token))
            ->assertOk()
            ->assertSee('Cotización pendiente de tu aprobación')
            ->assertSee($quote->review_url, false);

        $this->post(route('pqrs.public.quote.approve', $quote->access_token))->assertRedirect();

        $this->assertSame(PqrsWorkflow::APPROVED, $ticket->fresh()->status);
        $log = PqrstLog::where('ticket_id', $ticket->id)->where('event_type', 'approve_quote')->firstOrFail();
        $this->assertSame(PqrsWorkflow::ACTOR_TENANT, $log->source);
        $this->assertSame('El arrendatario aprobó la cotización.', $log->description);
    }

    public function test_rejection_is_logged_with_the_payer(): void
    {
        $ticket = $this->ticketReadyToQuote(PqrsTicket::COST_BEARER_TENANT);
        $quote = $this->submitQuote($ticket);

        $this->post(route('pqrs.public.quote.reject', $quote->access_token), ['rejection_reason' => 'Muy costoso'])->assertRedirect();

        $log = PqrstLog::where('ticket_id', $ticket->id)->where('event_type', 'reject_quote')->firstOrFail();
        $this->assertSame(PqrsWorkflow::ACTOR_TENANT, $log->source);
        $this->assertSame('El arrendatario rechazó la cotización.', $log->description);
    }

    public function test_quote_whatsapp_goes_to_the_payer(): void
    {
        $ticket = $this->ticketReadyToQuote(PqrsTicket::COST_BEARER_TENANT);
        $this->submitQuote($ticket);

        $link = $ticket->fresh()->getWhatsAppLink('quote_to_payer');
        $this->assertStringStartsWith('https://wa.me/573000000401', $link);
        $this->assertStringContainsString(urlencode('Juan Castro'), $link);

        $this->actingAs($this->operator)
            ->get(route('pqrs.show-admin', $ticket))
            ->assertOk()
            ->assertSee('Enviar al arrendatario');
    }

    // -------------------------------------------------------------------------
    // Cambio de quién paga
    // -------------------------------------------------------------------------

    public function test_operator_changes_the_cost_bearer_and_it_is_logged(): void
    {
        $ticket = $this->ticketReadyToQuote();

        $this->actingAs($this->operator)
            ->patch(route('pqrs.cost-bearer', $ticket), ['cost_bearer' => PqrsTicket::COST_BEARER_TENANT])
            ->assertRedirect(route('pqrs.show-admin', $ticket))
            ->assertSessionHas('success');

        $this->assertSame(PqrsTicket::COST_BEARER_TENANT, $ticket->fresh()->cost_bearer);
        $this->assertDatabaseHas('pqrst_logs', [
            'ticket_id' => $ticket->id,
            'event_type' => 'cost_bearer_changed',
            'user_id' => $this->operator->id,
            'source' => PqrsWorkflow::ACTOR_OPERATOR,
        ]);
        Mail::assertNotSent(QuoteReadyForApproval::class);
    }

    public function test_changing_the_payer_of_a_pending_quote_sends_it_with_a_new_link(): void
    {
        $ticket = $this->ticketReadyToQuote();
        $quote = $this->submitQuote($ticket);
        $oldToken = $quote->access_token;

        $this->actingAs($this->operator)
            ->patch(route('pqrs.cost-bearer', $ticket), ['cost_bearer' => PqrsTicket::COST_BEARER_TENANT])
            ->assertRedirect();

        $newToken = $quote->fresh()->access_token;
        $this->assertNotSame($oldToken, $newToken);
        Mail::assertSent(QuoteReadyForApproval::class, fn ($mail) => $mail->hasTo('juan@cartagenanorte.test') && $mail->quote->is($quote));

        // El enlace que tenía el propietario ya no sirve; el nuevo sí.
        auth()->logout();
        $this->post(route('pqrs.public.quote.approve', $oldToken))->assertNotFound();
        $this->post(route('pqrs.public.quote.approve', $newToken))->assertRedirect();
        $this->assertSame(PqrsWorkflow::APPROVED, $ticket->fresh()->status);
    }

    public function test_cost_bearer_cannot_change_after_the_quote_is_approved(): void
    {
        $ticket = $this->ticketReadyToQuote();
        $quote = $this->submitQuote($ticket);
        $this->post(route('pqrs.public.quote.approve', $quote->access_token))->assertRedirect();

        $this->actingAs($this->operator)
            ->from(route('pqrs.show-admin', $ticket))
            ->patch(route('pqrs.cost-bearer', $ticket), ['cost_bearer' => PqrsTicket::COST_BEARER_TENANT])
            ->assertRedirect(route('pqrs.show-admin', $ticket))
            ->assertSessionHas('error');

        $this->assertSame(PqrsTicket::COST_BEARER_OWNER, $ticket->fresh()->cost_bearer);
        $this->assertDatabaseMissing('pqrst_logs', ['ticket_id' => $ticket->id, 'event_type' => 'cost_bearer_changed']);
    }

    public function test_cost_bearer_cannot_change_on_a_cancelled_ticket(): void
    {
        $ticket = $this->ticketReadyToQuote();
        app(PqrsService::class)->cancel($ticket, 'Duplicado', $this->operator);

        $this->actingAs($this->operator)
            ->from(route('pqrs.show-admin', $ticket))
            ->patch(route('pqrs.cost-bearer', $ticket), ['cost_bearer' => PqrsTicket::COST_BEARER_TENANT])
            ->assertSessionHas('error');

        $this->assertSame(PqrsTicket::COST_BEARER_OWNER, $ticket->fresh()->cost_bearer);
    }

    public function test_invalid_cost_bearer_is_rejected(): void
    {
        $ticket = $this->ticketReadyToQuote();

        $this->actingAs($this->operator)
            ->patch(route('pqrs.cost-bearer', $ticket), ['cost_bearer' => 'contractor'])
            ->assertSessionHasErrors('cost_bearer');

        $this->assertSame(PqrsTicket::COST_BEARER_OWNER, $ticket->fresh()->cost_bearer);
    }

    public function test_only_staff_who_manage_tickets_can_change_the_cost_bearer(): void
    {
        $ticket = $this->ticketReadyToQuote();

        $this->actingAs($this->contractorUser)
            ->patch(route('pqrs.cost-bearer', $ticket), ['cost_bearer' => PqrsTicket::COST_BEARER_TENANT])
            ->assertForbidden();

        $this->assertSame(PqrsTicket::COST_BEARER_OWNER, $ticket->fresh()->cost_bearer);
    }

    // -------------------------------------------------------------------------
    // Helpers
    // -------------------------------------------------------------------------

    /** Ticket validado y diagnosticado, listo para que el contratista cotice. */
    private function ticketReadyToQuote(string $costBearer = PqrsTicket::COST_BEARER_OWNER): PqrsTicket
    {
        $ticket = PqrsTicket::create([
            'category' => 'Plomeria',
            'issue_type' => 'Fuga de agua',
            'priority' => 'medium',
            'cost_bearer' => $costBearer,
            'apartment_id' => $this->apartment->id,
            'owner_id' => $this->owner->id,
            'tenant_id' => $this->tenant->id,
        ]);

        $workflow = app(PqrsWorkflow::class);
        foreach (['validate', 'assign', 'accept', 'propose_visit', 'choose_visit', 'report_diagnosis'] as $step) {
            $ticket = $workflow->apply($ticket, $step);
        }

        return $ticket->fresh();
    }

    private function submitQuote(PqrsTicket $ticket): TicketQuote
    {
        return app(PqrsService::class)->submitQuote($ticket, $this->contractor, [
            'labor_cost' => 80000,
            'material_cost' => 45000,
            'administrative_cost' => 0,
            'description' => 'Cambio de unión y sellado.',
        ], $this->contractorUser);
    }

    private function user(string $role): User
    {
        $user = User::create(['name' => $role, 'email' => uniqid('u') . '@cartagenanorte.test', 'password' => Hash::make('password')]);
        $user->assignRole($role);

        return $user;
    }
}
