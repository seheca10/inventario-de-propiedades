<?php

namespace Tests\Feature;

use App\Http\Livewire\Pqrs\CreateForm;
use App\Http\Livewire\Pqrs\Modals\ValidateTicketModal;
use App\Mail\PqrsTicketCreated;
use App\Mail\QuoteReadyForApproval;
use App\Models\Apartment;
use App\Models\Condominio;
use App\Models\Contractor;
use App\Models\Owner;
use App\Models\PqrsTicket;
use App\Models\Tenant;
use App\Models\User;
use App\Services\Pqrs\PqrsWorkflow;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * Ciclo completo de un PQRS por HTTP, con los cuatro actores:
 * arrendatario (público, token), operador, contratista y propietario (token).
 */
class PqrsLifecycleTest extends TestCase
{
    use RefreshDatabase;

    private User $operator;
    private User $contractorUser;
    private Contractor $contractor;
    private Condominio $condominio;
    private Apartment $apartment;
    private Owner $owner;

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

        $this->condominio = Condominio::create(['nombre' => 'Brisas del Norte']);
        $this->owner = Owner::create(['name' => 'María Ortiz', 'email' => 'owner@cartagenanorte.test', 'phone' => '3000000301']);
        $this->apartment = Apartment::create([
            'owner_id' => $this->owner->id,
            'condominio_id' => $this->condominio->id,
            'bloque' => 'A',
            'numero_apartamento' => '302',
        ]);
    }

    public function test_full_lifecycle_from_public_request_to_closure(): void
    {
        // 1. El arrendatario radica desde el formulario público.
        $ticket = $this->tenantFilesRequest();
        $this->assertSame(PqrsWorkflow::CREATED, $ticket->status);
        Mail::assertSent(PqrsTicketCreated::class, fn ($mail) => $mail->hasTo('juan@cartagenanorte.test'));

        // 2. El operador valida: registra al arrendatario y vincula el apartamento.
        $this->actingAs($this->operator);
        Livewire::test(ValidateTicketModal::class, ['ticketId' => $ticket->id])
            ->set('apartment_id', $this->apartment->id)
            ->set('owner_id', $this->owner->id)
            ->set('priority', 'high')
            ->call('saveTicket')
            ->assertHasNoErrors()
            ->assertRedirect(route('pqrs.show-admin', $ticket->id));

        $ticket->refresh();
        $this->assertSame(PqrsWorkflow::VALIDATED, $ticket->status);
        $this->assertSame('1143000001', $ticket->tenant->document_number);
        $this->assertTrue($this->apartment->tenants()->whereKey($ticket->tenant_id)->exists());

        // 3. Asigna contratista y 4. el contratista acepta.
        $this->post(route('pqrs.assignments', $ticket), ['contractor_id' => $this->contractor->id])->assertRedirect();
        $this->actingAs($this->contractorUser)->post(route('contractors.accept-ticket', $ticket))->assertRedirect(route('contractors.admin'));
        $this->assertStatus($ticket, PqrsWorkflow::ASSIGNED);

        // 5. El operador propone fechas y 6. el arrendatario elige una con su token.
        $this->actingAs($this->operator);
        $this->proposeDates($ticket, 'diagnostic');
        $this->tenantChoosesFirstDate($ticket);
        $this->assertStatus($ticket, PqrsWorkflow::VISIT_CONFIRMED);

        // 7. El contratista reporta el diagnóstico y 8. cotiza.
        $this->actingAs($this->contractorUser)
            ->post(route('contractors.register-scheulde', $ticket), ['report' => 'Fuga en la unión del lavamanos.'])
            ->assertRedirect(route('contractors.admin'));
        $this->assertStatus($ticket, PqrsWorkflow::DIAGNOSED);

        $this->post(route('contractors.quote-ticket', $ticket), [
            'labor_cost' => 80000,
            'material_cost' => 45000,
            'administrative_cost' => 1, // se ignora: la tarifa la fija la inmobiliaria
            'total_amount' => 1,        // se ignora: el total lo calcula el servidor
            'description' => 'Cambio de unión y sellado.',
        ])->assertRedirect(route('contractors.admin'));

        $quote = $ticket->quotes()->latest('id')->first();
        $this->assertSame(PqrsWorkflow::QUOTED, $ticket->fresh()->status);
        $this->assertEquals(125000 + (float) \App\Models\SystemSetting::get('quote_administrative_fee', 0), (float) $quote->total_amount);
        Mail::assertSent(QuoteReadyForApproval::class, fn ($mail) => $mail->hasTo('owner@cartagenanorte.test'));

        // 9. El propietario aprueba con el token de la cotización (sin login).
        auth()->logout();
        $this->get(route('pqrs.public.quote', $quote->access_token))->assertOk()->assertSee('Aprobar');
        $this->post(route('pqrs.public.quote.approve', $quote->access_token))->assertRedirect();
        $this->assertStatus($ticket, PqrsWorkflow::APPROVED);

        // 10. Agenda del trabajo, 11. inicio y 12. reporte final del contratista.
        $this->actingAs($this->operator);
        $this->proposeDates($ticket, 'work');
        $this->tenantChoosesFirstDate($ticket);
        $this->assertStatus($ticket, PqrsWorkflow::WORK_CONFIRMED);

        $this->actingAs($this->contractorUser)->put(route('start.work-schedule', $ticket))->assertRedirect();
        $this->post(route('contractors.register-scheulde', $ticket), ['report' => 'Trabajo terminado.'])->assertRedirect();
        $this->assertStatus($ticket, PqrsWorkflow::FINISHED);

        // 13. El operador cierra con costo final y calificación.
        $this->actingAs($this->operator)
            ->post(route('pqrs.close', $ticket), ['rating' => 5, 'final_cost' => 145000])
            ->assertRedirect(route('pqrs.show-admin', $ticket));

        $ticket->refresh();
        $this->assertSame(PqrsWorkflow::CLOSED, $ticket->status);
        $this->assertSame(5, (int) $ticket->rating->rating);

        // La bitácora tiene la creación y cada paso, en orden.
        $this->assertSame([
            'created', 'validate', 'assign', 'accept', 'propose_visit', 'choose_visit',
            'report_diagnosis', 'submit_quote', 'approve_quote', 'propose_work',
            'choose_work', 'start_work', 'finish_work', 'close',
        ], $ticket->logs()->orderBy('id')->pluck('event_type')->all());
    }

    public function test_public_form_never_reveals_stored_tenant_data(): void
    {
        Tenant::create(['name' => 'Persona Registrada', 'document_number' => '999', 'email' => 'secreto@cartagenanorte.test', 'phone' => '3009999999']);

        Livewire::test(CreateForm::class)
            ->set('reporter_document', '999')
            ->call('continuar')
            ->assertSee('Hola, Persona')
            ->assertSee('9999')
            ->assertDontSee('Persona Registrada')
            ->assertDontSee('secreto@cartagenanorte.test')
            ->assertDontSee('3009999999');
    }

    public function test_matching_tenant_and_apartment_are_linked_automatically(): void
    {
        $tenant = Tenant::create(['name' => 'Juan Castro', 'document_number' => '1143000001', 'email' => 'j@cartagenanorte.test', 'phone' => '3000000401']);
        $this->apartment->tenants()->attach($tenant->id, ['active' => true]);

        $ticket = $this->tenantFilesRequest();

        $this->assertSame($tenant->id, $ticket->tenant_id);
        $this->assertSame($this->apartment->id, $ticket->apartment_id);
        $this->assertSame($this->owner->id, $ticket->owner_id);
    }

    public function test_registered_tenant_only_picks_what_happened(): void
    {
        $tenant = Tenant::create(['name' => 'Juan Castro', 'document_number' => '1143000001', 'email' => 'j@cartagenanorte.test', 'phone' => '300 000 0401']);
        $this->apartment->tenants()->attach($tenant->id, ['active' => true]);

        Livewire::test(CreateForm::class)
            ->set('reporter_document', '1.143.000.001')
            ->call('continuar')
            ->assertHasNoErrors()
            ->assertSee('Hola, Juan')
            ->assertDontSee('Nombre completo')
            ->assertDontSee('Condominio')
            ->assertDontSee('Brisas del Norte')
            ->set('category', 'Plomeria')
            ->set('issue_type', 'Fuga de agua')
            ->set('accepted_terms', true)
            ->call('submit')
            ->assertHasNoErrors()
            ->assertSee('Recibimos tu solicitud');

        $ticket = PqrsTicket::latest('id')->firstOrFail();
        $this->assertSame($tenant->id, $ticket->tenant_id);
        $this->assertSame($this->apartment->id, $ticket->apartment_id);
        $this->assertSame('Juan Castro', $ticket->reporter_name);
        Mail::assertSent(PqrsTicketCreated::class, fn ($mail) => $mail->hasTo('j@cartagenanorte.test'));
    }

    public function test_tenant_with_several_units_is_linked_and_operator_assigns_the_unit(): void
    {
        $tenant = Tenant::create(['name' => 'Ana Ruiz', 'document_number' => '555', 'email' => 'ana@cartagenanorte.test', 'phone' => '3005550000']);
        $otro = Apartment::create(['owner_id' => $this->owner->id, 'condominio_id' => $this->condominio->id, 'bloque' => 'B', 'numero_apartamento' => '101']);
        $this->apartment->tenants()->attach($tenant->id, ['active' => true]);
        $otro->tenants()->attach($tenant->id, ['active' => true]);

        Livewire::test(CreateForm::class)
            ->set('reporter_document', '555')
            ->call('continuar')
            ->set('category', 'Plomeria')
            ->set('issue_type', 'Fuga de agua')
            ->set('accepted_terms', true)
            ->call('submit')
            ->assertHasNoErrors();

        $ticket = PqrsTicket::latest('id')->firstOrFail();
        $this->assertSame($tenant->id, $ticket->tenant_id);
        $this->assertNull($ticket->apartment_id);
        $this->assertSame(PqrsWorkflow::CREATED, $ticket->status);
    }

    public function test_unregistered_person_can_file_without_email(): void
    {
        Livewire::test(CreateForm::class)
            ->set('reporter_document', '777')
            ->call('continuar')
            ->assertSee('No la encontramos registrada')
            ->set('reporter_name', 'Pedro Gil')
            ->set('reporter_phone', '3007770000')
            ->set('category', 'Plomeria')
            ->set('issue_type', 'Fuga de agua')
            ->set('accepted_terms', true)
            ->call('submit')
            ->assertHasNoErrors()
            ->assertSee('Recibimos tu solicitud');

        $ticket = PqrsTicket::latest('id')->firstOrFail();
        $this->assertNull($ticket->tenant_id);
        $this->assertNull($ticket->reporter_email);
        Mail::assertNothingSent();

        // El operador lo ve y lo encuentra por lo que digitó quien radicó.
        $this->actingAs($this->operator)->get(route('pqrs.index'))->assertOk()->assertSee('Pedro Gil')->assertSee('No registrado');
        Livewire::test(\App\Http\Livewire\Pqrs\Table::class)->set('search', 'Pedro')->assertSee($ticket->ticket_number);
        Livewire::test(\App\Http\Livewire\Pqrs\Table::class)->set('search', '777')->assertSee($ticket->ticket_number);
    }

    public function test_recognized_identity_cannot_be_tampered_from_the_browser(): void
    {
        $this->expectException(\Livewire\Features\SupportLockedProperties\CannotUpdateLockedPropertyException::class);

        Livewire::test(CreateForm::class)
            ->set('reporter_document', '777')
            ->call('continuar')
            ->set('tenantId', 1);
    }

    public function test_public_pages_require_the_secret_token_not_the_id(): void
    {
        $ticket = $this->tenantFilesRequest();

        $this->get(route('pqrs.public.show', $ticket->public_token))->assertOk()->assertSee($ticket->ticket_number);
        $this->get(route('pqrs.public.show', 'token-inventado'))->assertNotFound();
        $this->get('/pqrs/seguimiento/' . $ticket->id)->assertNotFound();

        // Las rutas antiguas por id ya no existen.
        $this->get('/ticket-status/' . $ticket->id)->assertNotFound();
        $this->get('/pqrs/show-schedule/' . $ticket->id)->assertNotFound();
    }

    public function test_tenant_cannot_choose_a_date_from_another_ticket(): void
    {
        $mine = $this->ticketWithProposedVisit();
        $other = $this->ticketWithProposedVisit();
        $foreignOption = $other->schedules()->first();

        $this->post(route('pqrs.public.schedule.confirm', $mine->public_token), ['selected_option' => $foreignOption->id])
            ->assertRedirect()
            ->assertSessionHas('error');

        $this->assertNull($foreignOption->fresh()->confirmed_at);
        $this->assertStatus($mine, PqrsWorkflow::VISIT_SCHEDULED);
    }

    public function test_quote_cannot_be_approved_twice_or_after_rejection(): void
    {
        $ticket = $this->ticketWithProposedVisit();
        $this->tenantChoosesFirstDate($ticket);
        $this->actingAs($this->contractorUser);
        $this->post(route('contractors.register-scheulde', $ticket), ['report' => 'Diagnóstico.']);
        $this->post(route('contractors.quote-ticket', $ticket), ['labor_cost' => 1000, 'material_cost' => 0, 'description' => 'X']);
        auth()->logout();

        $quote = $ticket->quotes()->latest('id')->first();

        $this->post(route('pqrs.public.quote.reject', $quote->access_token), ['rejection_reason' => 'Muy costoso']);
        $this->assertStatus($ticket, PqrsWorkflow::REJECTED);

        $this->post(route('pqrs.public.quote.approve', $quote->access_token))->assertSessionHas('error');
        $this->assertStatus($ticket, PqrsWorkflow::REJECTED);
    }

    public function test_out_of_order_operator_action_shows_an_error_instead_of_breaking(): void
    {
        $ticket = $this->tenantFilesRequest();

        $this->actingAs($this->operator)
            ->from(route('pqrs.show-admin', $ticket))
            ->post(route('pqrs.close', $ticket), ['rating' => 5, 'final_cost' => 0])
            ->assertRedirect(route('pqrs.show-admin', $ticket))
            ->assertSessionHas('error');

        $this->assertStatus($ticket, PqrsWorkflow::CREATED);
    }

    public function test_operator_can_cancel_an_open_ticket_with_a_reason(): void
    {
        $ticket = $this->tenantFilesRequest();

        $this->actingAs($this->operator)
            ->post(route('pqrs.cancel', $ticket), ['reason' => 'Reporte duplicado'])
            ->assertRedirect(route('pqrs.show-admin', $ticket));

        $ticket->refresh();
        $this->assertSame(PqrsWorkflow::CANCELLED, $ticket->status);
        $this->assertSame('Reporte duplicado', $ticket->cancellation_reason);
    }

    // =====================================================================

    private function user(string $role): User
    {
        $user = User::create(['name' => $role, 'email' => uniqid('u') . '@cartagenanorte.test', 'password' => Hash::make('password')]);
        $user->assignRole($role);

        return $user;
    }

    private function tenantFilesRequest(): PqrsTicket
    {
        Livewire::test(CreateForm::class)
            ->set('reporter_document', '1143000001')
            ->call('continuar')
            ->set('reporter_name', 'Juan Castro')
            ->set('reporter_phone', '3000000401')
            ->set('reporter_email', 'juan@cartagenanorte.test')
            ->set('category', 'Plomeria')
            ->set('issue_type', 'Fuga de agua')
            ->set('accepted_terms', true)
            ->call('submit')
            ->assertHasNoErrors()
            ->assertSee('Recibimos tu solicitud');

        return PqrsTicket::latest('id')->firstOrFail();
    }

    private function ticketWithProposedVisit(): PqrsTicket
    {
        $ticket = PqrsTicket::create(['category' => 'Plomeria', 'issue_type' => 'Fuga de agua', 'apartment_id' => $this->apartment->id]);
        $workflow = new PqrsWorkflow();
        $workflow->apply($ticket, 'validate');

        $this->actingAs($this->operator)->post(route('pqrs.assignments', $ticket), ['contractor_id' => $this->contractor->id]);
        $this->actingAs($this->contractorUser)->post(route('contractors.accept-ticket', $ticket));
        $this->actingAs($this->operator);
        $this->proposeDates($ticket, 'diagnostic');
        auth()->logout();

        return $ticket->fresh();
    }

    private function proposeDates(PqrsTicket $ticket, string $type): void
    {
        $this->post(route('pqrs.schedule.store', $ticket), [
            'type' => $type,
            'option_1' => now()->addDays(1)->setTime(9, 0)->toDateTimeString(),
            'option_2' => now()->addDays(2)->setTime(9, 0)->toDateTimeString(),
            'option_3' => now()->addDays(3)->setTime(9, 0)->toDateTimeString(),
        ])->assertSessionHasNoErrors()->assertRedirect();
    }

    private function tenantChoosesFirstDate(PqrsTicket $ticket): void
    {
        $ticket->refresh();
        $page = $this->get(route('pqrs.public.schedule', $ticket->public_token))->assertOk();
        $type = $ticket->status === PqrsWorkflow::WORK_SCHEDULED ? 'work' : 'diagnostic';
        $option = $ticket->schedules()->where('type', $type)->whereNull('confirmed_at')->orderBy('scheduled_at')->firstOrFail();
        $page->assertSee('schedule_' . $option->id, false);

        $this->post(route('pqrs.public.schedule.confirm', $ticket->public_token), ['selected_option' => $option->id])
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('pqrs.public.schedule', $ticket->public_token));

        // Llega el día de la visita: el contratista solo puede reportar/iniciar desde ese día.
        $this->travelTo($option->scheduled_at);
    }

    private function assertStatus(PqrsTicket $ticket, string $expected): void
    {
        $this->assertSame($expected, $ticket->fresh()->status);
    }
}
