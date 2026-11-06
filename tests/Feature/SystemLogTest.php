<?php

namespace Tests\Feature;

use App\Http\Livewire\CreateUserForm;
use App\Models\Condominio;
use App\Models\RegistroSistema;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Livewire\Livewire;
use RuntimeException;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

/**
 * Super Administrador y registro del sistema (system_logs).
 */
class SystemLogTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RoleSeeder::class);
    }

    private function usuario(string $rol, string $password = 'x'): User
    {
        $user = User::create(['name' => $rol, 'email' => uniqid('u') . '@cartagenanorte.test', 'password' => Hash::make($password)]);
        $user->assignRole($rol);

        return $user;
    }

    // ---------------------------------------------------------------------
    // Super Administrador
    // ---------------------------------------------------------------------

    public function test_only_super_admin_opens_the_system_log(): void
    {
        $this->actingAs($this->usuario(RoleSeeder::SUPER_ADMIN))->get(route('registro-sistema.index'))->assertOk();

        foreach ([RoleSeeder::ADMIN, RoleSeeder::AGENT, RoleSeeder::ASSISTANT, RoleSeeder::CONTRACTOR] as $rol) {
            $this->actingAs($this->usuario($rol))->get(route('registro-sistema.index'))->assertForbidden();
        }
    }

    public function test_system_log_cannot_be_granted_to_another_role(): void
    {
        $admin = $this->usuario(RoleSeeder::ADMIN);

        $this->actingAs($this->usuario(RoleSeeder::SUPER_ADMIN))->put(route('roles.update', Role::findByName(RoleSeeder::ADMIN)), [
            'permisos' => ['roles.table', 'roles.edit', 'system.logs'],
        ])->assertSessionHasErrors('permisos.2');

        $this->actingAs($admin)->get(route('registro-sistema.index'))->assertForbidden();
    }

    public function test_super_admin_passes_every_screen_except_the_contractor_panel(): void
    {
        $super = $this->usuario(RoleSeeder::SUPER_ADMIN);

        foreach (['/', '/inventarios', '/inventory-templates', '/pqrs', '/usuarios', '/roles', '/contractors'] as $uri) {
            $this->actingAs($super)->get($uri)->assertOk();
        }
        $this->actingAs($super)->get('/contractors-admin')->assertForbidden();
    }

    public function test_admin_cannot_touch_a_super_admin_account(): void
    {
        $admin = $this->usuario(RoleSeeder::ADMIN);
        $super = $this->usuario(RoleSeeder::SUPER_ADMIN);

        $this->actingAs($admin)->put("/usuarios/{$super->id}", [
            'name' => 'Hackeado', 'email' => $super->email, 'password' => 'nueva-clave',
        ])->assertForbidden();

        $this->assertNotSame('Hackeado', $super->fresh()->name);
        $this->actingAs($admin)->get('/usuarios')->assertOk()->assertDontSee("editUser-{$super->id}", false);
    }

    public function test_admin_cannot_grant_super_admin(): void
    {
        $admin = $this->usuario(RoleSeeder::ADMIN);
        $agente = $this->usuario(RoleSeeder::AGENT);
        $superId = Role::findByName(RoleSeeder::SUPER_ADMIN)->id;

        $this->actingAs($admin)->put("/usuarios/{$agente->id}", [
            'name' => $agente->name, 'email' => $agente->email, 'rol' => $superId,
        ])->assertSessionHasErrors('rol');
        $this->assertFalse($agente->fresh()->isSuperAdmin());

        $this->actingAs($admin);
        Livewire::test(CreateUserForm::class)
            ->assertDontSee(RoleSeeder::SUPER_ADMIN)
            ->set('name', 'Intruso')->set('email', 'intruso@cartagenanorte.test')->set('identificacion', '1')
            ->set('telefono', '1')->set('password', 'x')->set('rol', (string) $superId)
            ->call('submit')
            ->assertHasErrors('rol');
        $this->assertDatabaseMissing('users', ['email' => 'intruso@cartagenanorte.test']);
    }

    public function test_creating_an_agent_creates_its_agent_record(): void
    {
        $this->actingAs($this->usuario(RoleSeeder::ADMIN));

        Livewire::test(CreateUserForm::class)
            ->set('name', 'Nuevo Agente')->set('email', 'nuevo@cartagenanorte.test')->set('identificacion', '999')
            ->set('telefono', '300')->set('password', 'x')->set('rol', (string) Role::findByName(RoleSeeder::AGENT)->id)
            ->call('submit')
            ->assertHasNoErrors();

        $this->assertNotNull(User::where('email', 'nuevo@cartagenanorte.test')->first()->agenteInmobiliario);
    }

    public function test_command_makes_a_user_super_admin(): void
    {
        $user = $this->usuario(RoleSeeder::ADMIN);

        $this->artisan('usuarios:super-admin', ['email' => $user->email])->assertSuccessful();
        $this->artisan('usuarios:super-admin', ['email' => 'nadie@cartagenanorte.test'])->assertFailed();

        $this->assertTrue($user->fresh()->isSuperAdmin());
    }

    // ---------------------------------------------------------------------
    // Registro
    // ---------------------------------------------------------------------

    public function test_reported_exceptions_are_stored_with_their_location(): void
    {
        // El mismo error (misma clase, archivo y línea) ocurriendo dos veces.
        foreach ([1, 2] as $vez) {
            report(new RuntimeException('La impresora explotó'));
        }

        $errores = RegistroSistema::where('tipo', 'error')->where('excepcion', RuntimeException::class)->get();
        $this->assertCount(2, $errores);
        $this->assertSame('La impresora explotó', $errores[0]->descripcion);
        $this->assertStringContainsString('SystemLogTest.php', $errores[0]->archivo);
        $this->assertNotEmpty($errores[0]->traza);
        $this->assertSame($errores[0]->huella, $errores[1]->huella, 'el mismo error se agrupa por huella');
    }

    public function test_warnings_are_stored_but_debug_messages_are_not(): void
    {
        Log::warning('Algo raro', ['ticket' => 5]);
        Log::info('Nada importante');

        $this->assertDatabaseHas('system_logs', ['tipo' => 'error', 'nivel' => 'warning', 'descripcion' => 'Algo raro']);
        $this->assertDatabaseMissing('system_logs', ['descripcion' => 'Nada importante']);
    }

    public function test_model_changes_are_logged_with_before_and_after(): void
    {
        $admin = $this->usuario(RoleSeeder::ADMIN);
        $this->actingAs($admin);

        $condominio = Condominio::create(['nombre' => 'Brisas']);
        $condominio->update(['nombre' => 'Brisas del Norte']);
        $condominio->delete();

        $eventos = RegistroSistema::where('subject_type', Condominio::class)->where('subject_id', $condominio->id)->orderBy('id')->get();
        $this->assertSame(['condominio.creado', 'condominio.actualizado', 'condominio.eliminado'], $eventos->pluck('evento')->all());
        $this->assertSame(['antes' => 'Brisas', 'despues' => 'Brisas del Norte'], $eventos[1]->propiedades['cambios']['nombre']);
        $this->assertSame($admin->id, $eventos[1]->user_id);
        $this->assertStringContainsString('Brisas del Norte', $eventos[1]->descripcion);
    }

    public function test_secrets_are_never_stored(): void
    {
        $this->actingAs($this->usuario(RoleSeeder::ADMIN));
        $user = $this->usuario(RoleSeeder::AGENT);

        $user->update(['password' => Hash::make('super-secreta')]);

        $registro = RegistroSistema::where('evento', 'user.actualizado')->where('subject_id', $user->id)->firstOrFail();
        $this->assertSame(['antes' => '[oculto]', 'despues' => '[oculto]'], $registro->propiedades['cambios']['password']);
        $this->assertDatabaseMissing('system_logs', ['propiedades' => null, 'evento' => 'user.creado', 'subject_id' => $user->id]);
        $this->assertStringNotContainsString('$2y$', RegistroSistema::pluck('propiedades')->toJson());
    }

    public function test_logins_and_failed_attempts_are_logged(): void
    {
        $user = $this->usuario(RoleSeeder::AGENT, 'password');

        $this->post('/login', ['email' => $user->email, 'password' => 'mala']);
        $this->post('/login', ['email' => $user->email, 'password' => 'password']);

        $this->assertDatabaseHas('system_logs', ['evento' => 'login.fallido', 'nivel' => 'warning', 'user_id' => null]);
        $this->assertDatabaseHas('system_logs', ['evento' => 'login', 'user_id' => $user->id]);
        $this->assertStringNotContainsString('mala', RegistroSistema::pluck('propiedades')->toJson());
    }

    public function test_forbidden_access_is_logged(): void
    {
        $agente = $this->usuario(RoleSeeder::AGENT);

        $this->actingAs($agente)->get('/roles')->assertForbidden();

        $this->assertDatabaseHas('system_logs', ['evento' => 'acceso.denegado', 'user_id' => $agente->id, 'descripcion' => 'Acceso denegado a GET /roles']);
    }

    public function test_public_tokens_are_masked_in_urls(): void
    {
        $token = str_repeat('a1B2', 16);

        $this->get("/pqrs/seguimiento/{$token}");

        $this->assertStringNotContainsString($token, RegistroSistema::pluck('url')->implode(' '));
    }

    public function test_screen_lists_and_filters_entries(): void
    {
        $super = $this->usuario(RoleSeeder::SUPER_ADMIN);
        report(new RuntimeException('Fallo visible en pantalla'));
        $this->actingAs($super);
        Condominio::create(['nombre' => 'Condominio Filtrado']);

        $this->get(route('registro-sistema.index'))
            ->assertOk()->assertSee('Fallo visible en pantalla')->assertSee('Condominio Filtrado');

        $this->get(route('registro-sistema.index', ['tipo' => 'error']))
            ->assertOk()->assertSee('Fallo visible en pantalla')->assertDontSee('Condominio Filtrado');
    }

    public function test_old_entries_are_pruned(): void
    {
        report(new RuntimeException('Viejo'));
        RegistroSistema::query()->update(['created_at' => now()->subDays(config('registros.dias') + 1)]);
        report(new RuntimeException('Nuevo'));

        $this->artisan('model:prune', ['--model' => [RegistroSistema::class]])->assertSuccessful();

        $this->assertSame(['Nuevo'], RegistroSistema::pluck('descripcion')->all());
    }
}
