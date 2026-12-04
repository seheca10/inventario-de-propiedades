<?php

namespace Tests\Feature;

use App\Http\Livewire\Pqrs\AdminCreateForm;
use App\Http\Livewire\Pqrs\CreateForm;
use App\Models\Apartment;
use App\Models\Condominio;
use App\Models\Owner;
use App\Models\PqrsTicket;
use App\Models\PqrstLog;
use App\Models\Tenant;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * Origen del ticket (spec sprint 7): quién reporta (`reporter_type`), por dónde
 * llegó (`channel`) y quién asume el costo (`cost_bearer`).
 */
class PqrsTicketOriginTest extends TestCase
{
    use RefreshDatabase;

    private User $operator;
    private Owner $owner;
    private Apartment $apartment;
    private Tenant $tenant;

    protected function setUp(): void
    {
        parent::setUp();

        Mail::fake();
        $this->seed(RoleSeeder::class);

        $this->operator = User::create(['name' => 'Operador', 'email' => 'operador@cartagenanorte.test', 'password' => Hash::make('password')]);
        $this->operator->assignRole(RoleSeeder::ASSISTANT);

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
    // Formulario público
    // -------------------------------------------------------------------------

    public function test_registered_tenant_is_not_asked_who_they_are_and_is_recorded_as_tenant(): void
    {
        Livewire::test(CreateForm::class)
            ->set('reporter_document', $this->tenant->document_number)
            ->call('continuar')
            ->assertDontSee('Usted es')
            ->set('category', 'Plomeria')
            ->set('issue_type', 'Fuga de agua')
            ->set('accepted_terms', true)
            ->call('submit')
            ->assertHasNoErrors();

        $ticket = PqrsTicket::latest('id')->firstOrFail();
        $this->assertSame(PqrsTicket::REPORTER_TENANT, $ticket->reporter_type);
        $this->assertSame(PqrsTicket::CHANNEL_PUBLIC_FORM, $ticket->channel);
        $this->assertSame(PqrsTicket::COST_BEARER_OWNER, $ticket->cost_bearer);
        $this->assertSame(PqrsTicket::SOURCE_TENANT, $ticket->source);
    }

    public function test_registered_tenant_answer_cannot_override_tenant_reporter_type(): void
    {
        Livewire::test(CreateForm::class)
            ->set('reporter_document', $this->tenant->document_number)
            ->call('continuar')
            ->set('reporter_type', PqrsTicket::REPORTER_OWNER)
            ->set('category', 'Plomeria')
            ->set('issue_type', 'Fuga de agua')
            ->set('accepted_terms', true)
            ->call('submit')
            ->assertHasNoErrors();

        $this->assertSame(PqrsTicket::REPORTER_TENANT, PqrsTicket::latest('id')->value('reporter_type'));
    }

    public function test_unregistered_person_can_say_they_are_the_owner(): void
    {
        $this->publicRequestFromUnregistered(PqrsTicket::REPORTER_OWNER)->assertHasNoErrors();

        $ticket = PqrsTicket::latest('id')->firstOrFail();
        $this->assertSame(PqrsTicket::REPORTER_OWNER, $ticket->reporter_type);
        $this->assertSame(PqrsTicket::CHANNEL_PUBLIC_FORM, $ticket->channel);
    }

    public function test_unregistered_person_answer_is_optional(): void
    {
        $this->publicRequestFromUnregistered(null)->assertHasNoErrors();

        $ticket = PqrsTicket::latest('id')->firstOrFail();
        $this->assertNull($ticket->reporter_type);
        $this->assertSame('No registrado', $ticket->reporter_type_label);
    }

    public function test_public_form_only_accepts_tenants_or_owners(): void
    {
        // Terceros e inmobiliaria radican desde la intranet, no por el formulario público.
        $this->publicRequestFromUnregistered(PqrsTicket::REPORTER_THIRD_PARTY)->assertHasErrors('reporter_type');
        $this->publicRequestFromUnregistered(PqrsTicket::REPORTER_AGENCY)->assertHasErrors('reporter_type');
        $this->publicRequestFromUnregistered('hacker')->assertHasErrors('reporter_type');

        $this->assertSame(0, PqrsTicket::count());
    }

    // -------------------------------------------------------------------------
    // Radicación desde la intranet
    // -------------------------------------------------------------------------

    public function test_staff_records_who_reported_and_the_channel(): void
    {
        $this->staffRequest(['reporter_type' => PqrsTicket::REPORTER_OWNER, 'channel' => PqrsTicket::CHANNEL_PHONE])
            ->assertHasNoErrors();

        $ticket = PqrsTicket::latest('id')->firstOrFail();
        $this->assertSame(PqrsTicket::REPORTER_OWNER, $ticket->reporter_type);
        $this->assertSame(PqrsTicket::CHANNEL_PHONE, $ticket->channel);
        $this->assertNull($ticket->reporter_relationship);
        $this->assertSame(PqrsTicket::SOURCE_STAFF, $ticket->source);

        $log = PqrstLog::where('ticket_id', $ticket->id)->where('event_type', 'created')->firstOrFail();
        $this->assertSame(PqrsTicket::CHANNEL_PHONE, $log->new_values['channel']);
        $this->assertSame(PqrsTicket::REPORTER_OWNER, $log->new_values['reporter_type']);
    }

    public function test_staff_defaults_to_tenant_reporting_through_the_intranet(): void
    {
        $this->staffRequest()->assertHasNoErrors();

        $ticket = PqrsTicket::latest('id')->firstOrFail();
        $this->assertSame(PqrsTicket::REPORTER_TENANT, $ticket->reporter_type);
        $this->assertSame(PqrsTicket::CHANNEL_INTRANET, $ticket->channel);
    }

    public function test_third_party_requires_saying_who_they_are(): void
    {
        $this->staffRequest(['reporter_type' => PqrsTicket::REPORTER_THIRD_PARTY])
            ->assertHasErrors(['reporter_relationship' => 'required_if']);
        $this->assertSame(0, PqrsTicket::count());

        $this->staffRequest([
            'reporter_type' => PqrsTicket::REPORTER_THIRD_PARTY,
            'reporter_relationship' => 'Administración del conjunto',
        ])->assertHasNoErrors();

        $this->assertSame('Administración del conjunto', PqrsTicket::latest('id')->value('reporter_relationship'));
    }

    public function test_relationship_is_discarded_when_the_reporter_is_not_a_third_party(): void
    {
        $this->staffRequest([
            'reporter_type' => PqrsTicket::REPORTER_AGENCY,
            'reporter_relationship' => 'Texto que no aplica',
        ])->assertHasNoErrors();

        $this->assertNull(PqrsTicket::latest('id')->value('reporter_relationship'));
    }

    public function test_staff_cannot_pick_the_inventory_or_public_form_channels(): void
    {
        $this->staffRequest(['channel' => PqrsTicket::CHANNEL_INVENTORY])->assertHasErrors('channel');
        $this->staffRequest(['channel' => PqrsTicket::CHANNEL_PUBLIC_FORM])->assertHasErrors('channel');

        $this->assertSame(0, PqrsTicket::count());
    }

    // -------------------------------------------------------------------------
    // Pantallas
    // -------------------------------------------------------------------------

    public function test_ticket_detail_shows_the_origin_and_cost_bearer(): void
    {
        $this->staffRequest([
            'reporter_type' => PqrsTicket::REPORTER_THIRD_PARTY,
            'reporter_relationship' => 'Vecino del 502',
            'channel' => PqrsTicket::CHANNEL_WHATSAPP,
        ])->assertHasNoErrors();

        $ticket = PqrsTicket::latest('id')->firstOrFail();

        $this->actingAs($this->operator)
            ->get(route('pqrs.show-admin', $ticket))
            ->assertOk()
            ->assertSee('Reportado por')
            ->assertSee('Tercero')
            ->assertSee('Vecino del 502')
            ->assertSee('WhatsApp')
            ->assertSee('Costo a cargo de')
            ->assertSee('Propietario');
    }

    // -------------------------------------------------------------------------
    // Migración de datos existentes
    // -------------------------------------------------------------------------

    public function test_backfill_maps_legacy_source_and_is_idempotent(): void
    {
        $fromTenant = PqrsTicket::create(['source' => PqrsTicket::SOURCE_TENANT, 'category' => 'Plomeria', 'issue_type' => 'Fuga de agua']);
        $fromStaff = PqrsTicket::create(['source' => PqrsTicket::SOURCE_STAFF, 'category' => 'Plomeria', 'issue_type' => 'Fuga de agua']);
        $alreadyMapped = PqrsTicket::create([
            'source' => PqrsTicket::SOURCE_STAFF,
            'channel' => PqrsTicket::CHANNEL_WHATSAPP,
            'reporter_type' => PqrsTicket::REPORTER_OWNER,
            'category' => 'Plomeria',
            'issue_type' => 'Fuga de agua',
        ]);

        // Como estaban antes de la migración: sin canal ni quién reporta.
        DB::table('pqrs_tickets')->whereIn('id', [$fromTenant->id, $fromStaff->id])->update(['channel' => null, 'reporter_type' => null]);

        // Sin DDL (en MySQL cerraría la transacción de RefreshDatabase): solo el backfill, dos veces.
        $migration = require database_path('migrations/2026_12_04_100000_add_origin_and_cost_bearer_to_pqrs_tickets_table.php');
        $migration->backfill();
        $migration->backfill();

        $this->assertDatabaseHas('pqrs_tickets', ['id' => $fromTenant->id, 'channel' => 'public_form', 'reporter_type' => 'tenant', 'cost_bearer' => 'owner']);
        $this->assertDatabaseHas('pqrs_tickets', ['id' => $fromStaff->id, 'channel' => 'intranet', 'reporter_type' => null, 'cost_bearer' => 'owner']);
        $this->assertDatabaseHas('pqrs_tickets', ['id' => $alreadyMapped->id, 'channel' => 'whatsapp', 'reporter_type' => 'owner']);
    }

    // -------------------------------------------------------------------------
    // Helpers
    // -------------------------------------------------------------------------

    private function publicRequestFromUnregistered(?string $reporterType)
    {
        return Livewire::test(CreateForm::class)
            ->set('reporter_document', '99887766')
            ->call('continuar')
            ->assertSee('Usted es')
            ->set('reporter_name', 'Persona Nueva')
            ->set('reporter_phone', '3000000999')
            ->set('reporter_type', $reporterType ?? '')
            ->set('category', 'Plomeria')
            ->set('issue_type', 'Fuga de agua')
            ->set('accepted_terms', true)
            ->call('submit');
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
}
