<?php

namespace Tests\Feature;

use App\Exceptions\InvalidPqrsTransition;
use App\Http\Livewire\Pqrs\AdminCreateForm;
use App\Http\Livewire\Pqrs\CreateForm;
use App\Models\Apartment;
use App\Models\Condominio;
use App\Models\Contractor;
use App\Models\Owner;
use App\Models\PqrsTicket;
use App\Models\PqrstLog;
use App\Models\Tenant;
use App\Models\TicketAttachment;
use App\Models\TicketQuote;
use App\Models\User;
use App\Services\Pqrs\PqrsWorkflow;
use App\Services\PqrsService;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * Gestión interna (spec sprint 7): la inmobiliaria hace en nombre del
 * arrendatario o del propietario los pasos que les tocan, con motivo (y con
 * soporte cuando decide una cotización). Todo queda en la bitácora.
 */
class PqrsInternalManagementTest extends TestCase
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
        Storage::fake('public');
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
        $this->apartment->tenants()->attach($this->tenant->id, ['active' => true, 'started_at' => now()->toDateString()]);
    }

    // -------------------------------------------------------------------------
    // Cuándo nace en gestión interna
    // -------------------------------------------------------------------------

    public function test_staff_ticket_for_a_vacant_property_has_no_tenant_and_is_managed_internally(): void
    {
        $this->staffRequestWithoutTenant(PqrsTicket::REPORTER_OWNER)->assertHasNoErrors();

        $ticket = PqrsTicket::latest('id')->firstOrFail();
        $this->assertNull($ticket->tenant_id);
        $this->assertTrue($ticket->managed_internally);
        $this->assertSame(PqrsWorkflow::VALIDATED, $ticket->status);
        $this->assertSame($this->owner->id, $ticket->owner_id);
        $this->assertSame('A', $ticket->reported_block);
        $this->assertSame(0, $this->apartment->tenants()->whereKeyNot($this->tenant->id)->count());
    }

    public function test_vacant_property_cannot_be_reported_by_the_tenant(): void
    {
        $this->staffRequestWithoutTenant(PqrsTicket::REPORTER_TENANT)->assertHasErrors('reporter_type');

        $this->assertSame(0, PqrsTicket::count());
    }

    public function test_tenant_reporting_through_staff_is_not_managed_internally(): void
    {
        $this->staffRequest(['reporter_type' => PqrsTicket::REPORTER_TENANT])->assertHasNoErrors();
        $this->assertFalse(PqrsTicket::latest('id')->firstOrFail()->managed_internally);
    }

    public function test_owner_reporting_through_staff_is_managed_internally(): void
    {
        $this->staffRequest(['reporter_type' => PqrsTicket::REPORTER_OWNER])->assertHasNoErrors();
        $this->assertTrue(PqrsTicket::latest('id')->firstOrFail()->managed_internally);
    }

    public function test_public_form_only_marks_internal_management_when_the_owner_reports(): void
    {
        $this->publicRequest('1143000001', null);
        $this->assertFalse(PqrsTicket::latest('id')->firstOrFail()->managed_internally);

        $this->publicRequest('77665544', PqrsTicket::REPORTER_OWNER);
        $this->assertTrue(PqrsTicket::latest('id')->firstOrFail()->managed_internally);
    }

    // -------------------------------------------------------------------------
    // Elegir fecha en nombre del arrendatario
    // -------------------------------------------------------------------------

    public function test_operator_chooses_the_visit_date_on_behalf_of_the_tenant(): void
    {
        $ticket = $this->ticketWithProposedVisit();
        $schedule = $ticket->schedules()->orderBy('scheduled_at')->first();

        $this->actingAs($this->operator)
            ->get(route('pqrs.show-admin', $ticket))
            ->assertOk()
            ->assertSee('Elegir en nombre del arrendatario');

        $this->post(route('pqrs.on-behalf.schedule', $ticket), [
            'schedule_id' => $schedule->id,
            'on_behalf_reason' => 'Acuerdo telefónico',
            'on_behalf_detail' => 'Llamó el 4 de diciembre',
        ])->assertRedirect(route('pqrs.show-admin', $ticket))->assertSessionHas('success');

        $this->assertSame(PqrsWorkflow::VISIT_CONFIRMED, $ticket->fresh()->status);
        $this->assertNotNull($schedule->fresh()->confirmed_at);

        $log = PqrstLog::where('ticket_id', $ticket->id)->where('event_type', 'choose_visit')->firstOrFail();
        $this->assertSame(PqrsWorkflow::ACTOR_OPERATOR, $log->source);
        $this->assertSame($this->operator->id, $log->user_id);
        $this->assertSame(PqrsWorkflow::ACTOR_TENANT, $log->on_behalf_of);
        $this->assertSame('Acuerdo telefónico (Llamó el 4 de diciembre)', $log->on_behalf_reason);
        $this->assertStringContainsString('en nombre del arrendatario', $log->description);

        // La página pública del arrendatario lo muestra como gestionado por la inmobiliaria.
        auth()->logout();
        $this->get(route('pqrs.public.schedule', $ticket->public_token))
            ->assertOk()
            ->assertSee('Gestionado por la inmobiliaria');
    }

    public function test_acting_on_behalf_requires_a_reason(): void
    {
        $ticket = $this->ticketWithProposedVisit();
        $schedule = $ticket->schedules()->first();

        $this->actingAs($this->operator)
            ->post(route('pqrs.on-behalf.schedule', $ticket), ['schedule_id' => $schedule->id])
            ->assertSessionHasErrors('on_behalf_reason');

        $this->post(route('pqrs.on-behalf.schedule', $ticket), ['schedule_id' => $schedule->id, 'on_behalf_reason' => 'Otro'])
            ->assertSessionHasErrors('on_behalf_detail');

        $this->assertSame(PqrsWorkflow::VISIT_SCHEDULED, $ticket->fresh()->status);
    }

    public function test_operator_cannot_choose_after_the_tenant_already_did(): void
    {
        $ticket = $this->ticketWithProposedVisit();
        $schedule = $ticket->schedules()->first();
        app(PqrsService::class)->chooseDate($ticket, $schedule->id);

        $this->actingAs($this->operator)
            ->from(route('pqrs.show-admin', $ticket))
            ->post(route('pqrs.on-behalf.schedule', $ticket), [
                'schedule_id' => $schedule->id,
                'on_behalf_reason' => 'Acuerdo telefónico',
            ])
            ->assertSessionHas('error');

        $this->assertSame(1, PqrstLog::where('ticket_id', $ticket->id)->where('event_type', 'choose_visit')->count());
    }

    public function test_steps_of_the_contractor_or_operator_cannot_be_done_on_behalf_of_a_party(): void
    {
        $ticket = $this->ticketWithProposedVisit();
        $workflow = app(PqrsWorkflow::class);

        $this->assertFalse($workflow->canActOnBehalf($ticket, 'propose_visit', PqrsWorkflow::ACTOR_TENANT));
        $this->assertFalse($workflow->canActOnBehalf($ticket, 'choose_visit', PqrsWorkflow::ACTOR_OWNER));
        $this->assertFalse($workflow->canActOnBehalf($ticket, 'choose_visit', PqrsWorkflow::ACTOR_CONTRACTOR));
        $this->assertTrue($workflow->canActOnBehalf($ticket, 'choose_visit', PqrsWorkflow::ACTOR_TENANT));

        $this->expectException(InvalidPqrsTransition::class);
        $workflow->apply($ticket, 'propose_visit', $this->operator, [], null, PqrsWorkflow::ACTOR_TENANT, 'Acuerdo telefónico');
    }

    // -------------------------------------------------------------------------
    // Decidir la cotización en nombre de quien paga
    // -------------------------------------------------------------------------

    public function test_approving_a_quote_on_behalf_requires_the_support(): void
    {
        $ticket = $this->quotedTicket();

        $this->actingAs($this->operator)
            ->post(route('pqrs.on-behalf.quote', $ticket), [
                'decision' => 'approve',
                'on_behalf_reason' => 'Acuerdo telefónico',
            ])
            ->assertSessionHasErrors('support');

        $this->assertSame(PqrsWorkflow::QUOTED, $ticket->fresh()->status);
    }

    public function test_operator_approves_the_quote_on_behalf_of_the_owner_with_support(): void
    {
        $ticket = $this->quotedTicket();
        $quote = $ticket->quotes()->latest('id')->firstOrFail();

        $this->actingAs($this->operator)
            ->post(route('pqrs.on-behalf.quote', $ticket), [
                'decision' => 'approve',
                'on_behalf_reason' => 'Acuerdo telefónico',
                'support' => UploadedFile::fake()->image('whatsapp.jpg'),
            ])
            ->assertRedirect(route('pqrs.show-admin', $ticket))
            ->assertSessionHas('success');

        $this->assertSame(PqrsWorkflow::APPROVED, $ticket->fresh()->status);
        $this->assertSame('approved', $quote->fresh()->status);
        $this->assertSame($this->operator->id, (int) $quote->fresh()->approved_by);

        $support = TicketAttachment::where('pqrs_ticket_id', $ticket->id)->where('stage', TicketAttachment::STAGE_AUTHORIZATION)->firstOrFail();
        Storage::disk('public')->assertExists($support->file_path);

        $log = PqrstLog::where('ticket_id', $ticket->id)->where('event_type', 'approve_quote')->firstOrFail();
        $this->assertSame(PqrsWorkflow::ACTOR_OPERATOR, $log->source);
        $this->assertSame(PqrsWorkflow::ACTOR_OWNER, $log->on_behalf_of);

        // El enlace del propietario lo muestra como gestionado por la inmobiliaria.
        auth()->logout();
        $this->get(route('pqrs.public.quote', $quote->access_token))->assertOk()->assertSee('Gestionado por la inmobiliaria');
    }

    public function test_rejecting_on_behalf_of_a_paying_tenant_records_the_tenant(): void
    {
        $ticket = $this->quotedTicket(PqrsTicket::COST_BEARER_TENANT);

        $this->actingAs($this->operator)
            ->post(route('pqrs.on-behalf.quote', $ticket), [
                'decision' => 'reject',
                'on_behalf_reason' => 'El arrendatario ya entregó el inmueble',
                'support' => UploadedFile::fake()->create('correo.pdf', 100, 'application/pdf'),
            ])
            ->assertSessionHasErrors('rejection_reason');

        $this->post(route('pqrs.on-behalf.quote', $ticket), [
            'decision' => 'reject',
            'rejection_reason' => 'Prefiere otro técnico',
            'on_behalf_reason' => 'El arrendatario ya entregó el inmueble',
            'support' => UploadedFile::fake()->create('correo.pdf', 100, 'application/pdf'),
        ])->assertRedirect(route('pqrs.show-admin', $ticket));

        $this->assertSame(PqrsWorkflow::REJECTED, $ticket->fresh()->status);
        $log = PqrstLog::where('ticket_id', $ticket->id)->where('event_type', 'reject_quote')->firstOrFail();
        $this->assertSame(PqrsWorkflow::ACTOR_TENANT, $log->on_behalf_of);
        $this->assertStringContainsString('El arrendatario rechazó la cotización.', $log->description);
    }

    // -------------------------------------------------------------------------
    // Interruptor y permisos
    // -------------------------------------------------------------------------

    public function test_operator_toggles_internal_management_and_it_is_logged(): void
    {
        $ticket = $this->ticketWithProposedVisit();

        $this->actingAs($this->operator)
            ->patch(route('pqrs.internal-management', $ticket), ['managed_internally' => 1])
            ->assertRedirect(route('pqrs.show-admin', $ticket));

        $this->assertTrue($ticket->fresh()->managed_internally);
        $this->assertDatabaseHas('pqrst_logs', ['ticket_id' => $ticket->id, 'event_type' => 'managed_internally_changed', 'user_id' => $this->operator->id]);

        $this->patch(route('pqrs.internal-management', $ticket), ['managed_internally' => 0]);
        $this->assertFalse($ticket->fresh()->managed_internally);
    }

    public function test_internal_management_cannot_change_on_a_closed_ticket(): void
    {
        $ticket = $this->ticketWithProposedVisit();
        app(PqrsService::class)->cancel($ticket, 'Duplicado', $this->operator);

        $this->actingAs($this->operator)
            ->from(route('pqrs.show-admin', $ticket))
            ->patch(route('pqrs.internal-management', $ticket), ['managed_internally' => 1])
            ->assertSessionHas('error');

        $this->assertFalse($ticket->fresh()->managed_internally);
    }

    public function test_only_staff_who_manage_tickets_can_act_on_behalf(): void
    {
        $ticket = $this->ticketWithProposedVisit();
        $schedule = $ticket->schedules()->first();

        $this->actingAs($this->contractorUser)
            ->post(route('pqrs.on-behalf.schedule', $ticket), ['schedule_id' => $schedule->id, 'on_behalf_reason' => 'Acuerdo telefónico'])
            ->assertForbidden();
        $this->patch(route('pqrs.internal-management', $ticket), ['managed_internally' => 1])->assertForbidden();

        $this->assertSame(PqrsWorkflow::VISIT_SCHEDULED, $ticket->fresh()->status);
    }

    // -------------------------------------------------------------------------
    // Helpers
    // -------------------------------------------------------------------------

    private function ticketWithProposedVisit(string $costBearer = PqrsTicket::COST_BEARER_OWNER): PqrsTicket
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
        foreach (['validate', 'assign', 'accept'] as $step) {
            $ticket = $workflow->apply($ticket, $step);
        }

        return app(PqrsService::class)->proposeDates($ticket, 'diagnostic', [
            now()->addDays(1)->setTime(9, 0)->toDateTimeString(),
            now()->addDays(2)->setTime(9, 0)->toDateTimeString(),
        ], $this->operator)->fresh();
    }

    private function quotedTicket(string $costBearer = PqrsTicket::COST_BEARER_OWNER): PqrsTicket
    {
        $ticket = $this->ticketWithProposedVisit($costBearer);
        $service = app(PqrsService::class);
        $service->chooseDate($ticket, $ticket->schedules()->first()->id);
        app(PqrsWorkflow::class)->apply($ticket->fresh(), 'report_diagnosis');

        $service->submitQuote($ticket->fresh(), $this->contractor, [
            'labor_cost' => 80000,
            'material_cost' => 45000,
            'administrative_cost' => 0,
            'description' => 'Cambio de unión y sellado.',
        ], $this->contractorUser);

        $this->assertInstanceOf(TicketQuote::class, $ticket->quotes()->first());

        return $ticket->fresh();
    }

    private function staffRequest(array $overrides = [])
    {
        $test = Livewire::actingAs($this->operator)
            ->test(AdminCreateForm::class)
            ->set('tenant_document_number', $this->tenant->document_number)
            ->call('buscarInquilino')
            ->set('category', 'Plomeria')
            ->set('issue_type', 'Fuga de agua')
            ->set('owner_id', $this->owner->id)
            ->set('issue_property', $this->apartment->id);

        foreach ($overrides as $property => $value) {
            $test->set($property, $value);
        }

        return $test->call('submit');
    }

    private function staffRequestWithoutTenant(string $reporterType)
    {
        return Livewire::actingAs($this->operator)
            ->test(AdminCreateForm::class)
            ->set('without_tenant', true)
            ->set('reporter_type', $reporterType)
            ->set('category', 'Plomeria')
            ->set('issue_type', 'Fuga de agua')
            ->set('owner_id', $this->owner->id)
            ->set('issue_property', $this->apartment->id)
            ->call('submit');
    }

    private function publicRequest(string $document, ?string $reporterType): void
    {
        $test = Livewire::test(CreateForm::class)
            ->set('reporter_document', $document)
            ->call('continuar');

        if ($reporterType !== null) {
            $test->set('reporter_name', 'Persona Nueva')->set('reporter_phone', '3000000999')->set('reporter_type', $reporterType);
        }

        $test->set('category', 'Plomeria')
            ->set('issue_type', 'Fuga de agua')
            ->set('accepted_terms', true)
            ->call('submit')
            ->assertHasNoErrors();
    }

    private function user(string $role): User
    {
        $user = User::create(['name' => $role, 'email' => uniqid('u') . '@cartagenanorte.test', 'password' => Hash::make('password')]);
        $user->assignRole($role);

        return $user;
    }
}
