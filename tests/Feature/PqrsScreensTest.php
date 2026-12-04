<?php

namespace Tests\Feature;

use App\Models\Apartment;
use App\Models\Condominio;
use App\Models\Contractor;
use App\Models\Owner;
use App\Models\PqrsTicket;
use App\Models\Tenant;
use App\Models\TicketAssignment;
use App\Models\TicketQuote;
use App\Models\TicketSchedule;
use App\Models\User;
use App\Models\VisitScheuldeReport;
use App\Services\Pqrs\PqrsWorkflow;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * Cada pantalla del PQRS debe renderizar en cada estado del flujo. Un error de
 * Blade en el panel de un estado poco frecuente solo aparecería en producción.
 */
class PqrsScreensTest extends TestCase
{
    use RefreshDatabase;

    private const ALL_STATUSES = [
        PqrsWorkflow::CREATED, PqrsWorkflow::VALIDATED, PqrsWorkflow::ASSIGNED_PENDING_ACCEPT,
        PqrsWorkflow::ASSIGNED, PqrsWorkflow::VISIT_SCHEDULED, PqrsWorkflow::VISIT_CONFIRMED,
        PqrsWorkflow::DIAGNOSED, PqrsWorkflow::QUOTED, PqrsWorkflow::APPROVED, PqrsWorkflow::REJECTED,
        PqrsWorkflow::WORK_SCHEDULED, PqrsWorkflow::WORK_CONFIRMED, PqrsWorkflow::IN_PROGRESS,
        PqrsWorkflow::FINISHED, PqrsWorkflow::CLOSED, PqrsWorkflow::CANCELLED,
    ];

    /** Radicados de arrendatarios registrados y de personas que aún no existen en la BD. */
    public static function quienRadica(): array
    {
        return [
            'arrendatario registrado' => [true],
            'persona no registrada (sin tenant, apartamento ni propietario)' => [false],
        ];
    }

    #[DataProvider('quienRadica')]
    public function test_every_screen_renders_in_every_status(bool $registrado): void
    {
        // Este test visita las páginas públicas ~50 veces; el límite por IP no aplica aquí.
        $this->withoutMiddleware(\Illuminate\Routing\Middleware\ThrottleRequests::class);
        $this->seed(RoleSeeder::class);

        $operator = $this->user(RoleSeeder::ASSISTANT);
        $contractorUser = $this->user(RoleSeeder::CONTRACTOR);
        $contractor = Contractor::create(['user_id' => $contractorUser->id, 'name' => 'Técnico', 'email' => 't@cartagenanorte.test', 'phone' => '3000000201']);

        $ticket = $this->ticketWithFullHistory($contractor);
        if (! $registrado) {
            $ticket->forceFill(['tenant_id' => null, 'apartment_id' => null, 'owner_id' => null, 'condominio_id' => null])->save();
        }
        $quote = $ticket->quotes()->first();

        foreach (self::ALL_STATUSES as $status) {
            $ticket->forceFill(['status' => $status])->save();
            $quote->update(['status' => match ($status) {
                PqrsWorkflow::QUOTED => 'pending',
                PqrsWorkflow::REJECTED => 'rejected',
                default => 'approved',
            }]);

            $context = "pantalla con estado '{$status}'";

            $this->actingAs($operator)->get(route('pqrs.show-admin', $ticket))->assertOk();
            $this->actingAs($operator)->get(route('pqrs.index'))->assertOk()->assertSee('Arrendatario')->assertSee('3000000401');
            $this->actingAs($contractorUser)->get(route('contractors.admin'))->assertOk();

            auth()->logout();
            $this->get(route('pqrs.public.show', $ticket->public_token))->assertOk()->assertSee($ticket->ticket_number);
            $this->get(route('pqrs.public.schedule', $ticket->public_token))->assertOk();
            $this->get(route('pqrs.public.quote', $quote->access_token))->assertOk();

            // El WhatsApp de cada acción se puede generar en cualquier estado.
            foreach (['default', 'validated', 'assigned_pending_accept', 'visitScheduled', 'scheduledContractor',
                'quote_to_payer', 'quote_to_payer_reminder', 'workScheduled', 'work_scheduled_confirmed', 'contractor_contact', 'completed', 'closed'] as $action) {
                $this->assertStringStartsWith('https://wa.me/57', $ticket->fresh()->getWhatsAppLink($action), "{$context}, acción {$action}");
            }
        }
    }

    public function test_operator_only_sees_buttons_for_allowed_steps(): void
    {
        $this->seed(RoleSeeder::class);
        $operator = $this->user(RoleSeeder::ASSISTANT);
        $contractor = Contractor::create(['name' => 'Técnico', 'email' => 't2@cartagenanorte.test']);
        $ticket = $this->ticketWithFullHistory($contractor);

        $ticket->forceFill(['status' => PqrsWorkflow::CLOSED])->save();
        $this->actingAs($operator)->get(route('pqrs.show-admin', $ticket))
            ->assertDontSee('Cancelar ticket')
            ->assertDontSee('Proponer fechas')
            ->assertSee('no hay acciones pendientes');

        $ticket->forceFill(['status' => PqrsWorkflow::REJECTED])->save();
        $this->actingAs($operator)->get(route('pqrs.show-admin', $ticket))
            ->assertSee('Pedir nueva cotización')
            ->assertSee('Reasignar técnico')
            ->assertSee('Cancelar ticket');
    }

    private function user(string $role): User
    {
        $user = User::create(['name' => $role, 'email' => uniqid('u') . '@cartagenanorte.test', 'password' => Hash::make('password')]);
        $user->assignRole($role);

        return $user;
    }

    /**
     * Ticket con todos los datos relacionados que las pantallas pueden mostrar.
     */
    private function ticketWithFullHistory(Contractor $contractor): PqrsTicket
    {
        $condominio = Condominio::create(['nombre' => 'Brisas del Norte']);
        $owner = Owner::create(['name' => 'Propietario', 'email' => 'o@cartagenanorte.test', 'phone' => '3000000301']);
        $apartment = Apartment::create(['owner_id' => $owner->id, 'condominio_id' => $condominio->id, 'bloque' => 'A', 'numero_apartamento' => '101']);
        $tenant = Tenant::create(['name' => 'Arrendatario', 'document_number' => '1143', 'email' => 'a@cartagenanorte.test', 'phone' => '3000000401']);

        $ticket = PqrsTicket::create([
            'source' => PqrsTicket::SOURCE_TENANT,
            'category' => 'Plomeria',
            'issue_type' => 'Fuga de agua',
            'description' => 'Gotea el lavamanos',
            'tenant_id' => $tenant->id,
            'apartment_id' => $apartment->id,
            'owner_id' => $owner->id,
            'condominio_id' => $condominio->id,
            'reporter_name' => 'Arrendatario',
            'reporter_document' => '1143',
            'reporter_phone' => '3000000401',
            'reporter_email' => 'a@cartagenanorte.test',
        ]);

        TicketAssignment::create(['ticket_id' => $ticket->id, 'contractor_id' => $contractor->id, 'assigned_at' => now(), 'status' => 'accepted']);

        foreach (['diagnostic', 'work'] as $type) {
            $confirmed = TicketSchedule::create(['ticket_id' => $ticket->id, 'type' => $type, 'scheduled_at' => now()->addDay(), 'confirmed_at' => now()]);
            TicketSchedule::create(['ticket_id' => $ticket->id, 'type' => $type, 'scheduled_at' => now()->addDays(2)]);
            VisitScheuldeReport::create(['schedule_id' => $confirmed->id, 'report' => 'Reporte', 'reported_by' => 'Técnico']);
        }

        TicketQuote::create([
            'ticket_id' => $ticket->id,
            'contractor_id' => $contractor->id,
            'labor_cost' => 1000,
            'material_cost' => 1000,
            'administrative_cost' => 1000,
            'total_amount' => 3000,
            'description' => 'Cotización',
            'rejection_reason' => 'Muy costoso',
        ]);

        return $ticket->fresh();
    }
}
