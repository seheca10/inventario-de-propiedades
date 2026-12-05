<?php

namespace Tests\Feature;

use App\Models\Contractor;
use App\Models\PqrsTicket;
use App\Models\TicketAssignment;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * Matriz de autorización por rol.
 *
 * Solo verifica la capa de permisos: una ruta permitida debe NO responder 403 ni
 * mandar al login (puede fallar por otros bugs de la pantalla, eso lo cubren
 * otros tests); una ruta denegada debe responder exactamente 403.
 */
class AuthorizationTest extends TestCase
{
    use RefreshDatabase;

    private const ROLES = [
        'admin' => RoleSeeder::ADMIN,
        'agent' => RoleSeeder::AGENT,
        'assistant' => RoleSeeder::ASSISTANT,
        'contractor' => RoleSeeder::CONTRACTOR,
    ];

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RoleSeeder::class);
    }

    private function userWithRole(string $roleKey): User
    {
        $user = User::create([
            'name' => "Usuario {$roleKey}",
            'email' => "{$roleKey}-" . uniqid() . '@cartagenanorte.test',
            'password' => Hash::make('password'),
        ]);
        $user->assignRole(self::ROLES[$roleKey]);

        if ($roleKey === 'contractor') {
            Contractor::create([
                'user_id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
            ]);
        }

        return $user;
    }

    /**
     * [ruta, roles con acceso]. Todo rol no listado debe recibir 403.
     */
    public static function screenAccessProvider(): array
    {
        return [
            'dashboard' => ['/', ['admin']],
            'inventarios' => ['/inventarios', ['admin', 'agent', 'assistant']],
            'nuevo inventario' => ['/diligenciar/nuevo/inventario', ['admin', 'agent']],
            'plantillas' => ['/inventory-templates', ['admin', 'agent']],
            'crear plantilla' => ['/inventory-templates/create', ['admin', 'agent']],
            'propietarios' => ['/propietarios/lista', ['admin', 'agent', 'assistant']],
            'arrendatarios' => ['/arrendatarios/lista', ['admin', 'agent', 'assistant']],
            'condominios' => ['/condominios', ['admin', 'agent', 'assistant']],
            'pqrs' => ['/pqrs', ['admin', 'agent', 'assistant']],
            'gestión contratistas' => ['/contractors', ['admin', 'agent', 'assistant']],
            'panel contratista' => ['/contractors-admin', ['contractor']],
            'usuarios' => ['/usuarios', ['admin', 'assistant']],
            'crear usuario' => ['/usuarios/create', ['admin', 'assistant']],
            'roles' => ['/roles', ['admin']],
            'nuevo rol' => ['/roles/create', ['admin']],
        ];
    }

    #[DataProvider('screenAccessProvider')]
    public function test_each_role_only_reaches_its_screens(string $uri, array $allowedRoles): void
    {
        foreach (array_keys(self::ROLES) as $roleKey) {
            $response = $this->actingAs($this->userWithRole($roleKey))->get($uri);

            if (in_array($roleKey, $allowedRoles, true)) {
                $this->assertNotSame(403, $response->status(), "{$roleKey} debería poder abrir {$uri}");
                $this->assertFalse($response->isRedirect(route('login')), "{$roleKey} fue enviado al login en {$uri}");
            } else {
                $this->assertSame(403, $response->status(), "{$roleKey} NO debería poder abrir {$uri}");
            }
        }
    }

    #[DataProvider('screenAccessProvider')]
    public function test_guests_are_sent_to_login(string $uri): void
    {
        $this->get($uri)->assertRedirect(route('login'));
    }

    public function test_public_registration_is_disabled(): void
    {
        $this->get('/register')->assertNotFound();
        $this->post('/register', [
            'name' => 'Intruso',
            'email' => 'intruso@cartagenanorte.test',
            'password' => 'password',
            'password_confirmation' => 'password',
        ])->assertNotFound();

        $this->assertDatabaseMissing('users', ['email' => 'intruso@cartagenanorte.test']);
    }

    public function test_only_admin_can_delete_users(): void
    {
        $target = $this->userWithRole('agent');

        $this->actingAs($this->userWithRole('assistant'))
            ->delete("/usuarios/{$target->id}")
            ->assertForbidden();

        $this->assertDatabaseHas('users', ['id' => $target->id]);
    }

    /**
     * [rol, ruta esperada después del login].
     */
    public static function loginRedirectProvider(): array
    {
        return [
            'admin' => ['admin', 'dashboard'],
            'agente' => ['agent', 'inventarios.index'],
            'asistente' => ['assistant', 'inventarios.index'],
            'contratista' => ['contractor', 'contractors.admin'],
        ];
    }

    #[DataProvider('loginRedirectProvider')]
    public function test_login_redirects_each_role_to_a_screen_it_can_open(string $roleKey, string $expectedRoute): void
    {
        $user = $this->userWithRole($roleKey);

        $this->post('/login', ['email' => $user->email, 'password' => 'password'])
            ->assertRedirect(route($expectedRoute));

        // Ya logueado, volver a /login lo lleva al mismo inicio (middleware guest).
        $this->get('/login')->assertRedirect(route($expectedRoute));
    }

    public function test_contractor_can_only_work_on_tickets_currently_assigned_to_them(): void
    {
        $assignedUser = $this->userWithRole('contractor');
        $otherUser = $this->userWithRole('contractor');
        $ticket = $this->ticketAssignedTo($assignedUser->contractor);

        $this->actingAs($otherUser)
            ->put(route('start.work-schedule', $ticket->id))
            ->assertForbidden();
        $this->assertSame('work_scheduled_confirmed', $ticket->fresh()->status);

        $this->actingAs($assignedUser)
            ->put(route('start.work-schedule', $ticket->id))
            ->assertRedirect(route('contractors.admin'));
        $this->assertSame('in_progress', $ticket->fresh()->status);
    }

    public function test_reassigned_ticket_is_no_longer_available_to_previous_contractor(): void
    {
        $previousUser = $this->userWithRole('contractor');
        $currentUser = $this->userWithRole('contractor');
        $ticket = $this->ticketAssignedTo($previousUser->contractor);

        $this->travel(1)->minutes();
        TicketAssignment::create([
            'ticket_id' => $ticket->id,
            'contractor_id' => $currentUser->contractor->id,
            'assigned_at' => now(),
            'status' => 'assigned',
        ]);

        $this->actingAs($previousUser)
            ->post(route('contractors.register-scheulde', $ticket->id), ['report' => 'Intento tras reasignación'])
            ->assertForbidden();
    }

    public function test_staff_cannot_use_contractor_actions(): void
    {
        $ticket = $this->ticketAssignedTo($this->userWithRole('contractor')->contractor);

        $this->actingAs($this->userWithRole('admin'))
            ->put(route('start.work-schedule', $ticket->id))
            ->assertForbidden();
    }

    private function ticketAssignedTo(Contractor $contractor): PqrsTicket
    {
        $ticket = PqrsTicket::forceCreate([
            'ticket_number' => 'PQRS-TEST-' . uniqid(),
            'category' => 'Plomeria',
            'issue_type' => 'Fuga',
            'status' => 'work_scheduled_confirmed',
        ]);

        TicketAssignment::create([
            'ticket_id' => $ticket->id,
            'contractor_id' => $contractor->id,
            'assigned_at' => now(),
            'status' => 'accepted',
        ]);

        return $ticket;
    }
}
