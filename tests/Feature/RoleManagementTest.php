<?php

namespace Tests\Feature;

use App\Models\User;
use App\Support\CatalogoPermisos;
use Database\Seeders\RestablecerPermisosSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class RoleManagementTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RoleSeeder::class);
        $this->admin = $this->usuario(RoleSeeder::ADMIN);
    }

    private function usuario(string $rol): User
    {
        $user = User::create(['name' => $rol, 'email' => uniqid('u') . '@cartagenanorte.test', 'password' => Hash::make('x')]);
        $user->assignRole($rol);

        return $user;
    }

    public function test_seeder_creates_every_catalog_permission_and_super_admin_gets_all(): void
    {
        $this->assertEqualsCanonicalizing(CatalogoPermisos::nombres(), Permission::pluck('name')->all());
        $this->assertEqualsCanonicalizing(
            CatalogoPermisos::permisosSuperAdministrador(),
            Role::findByName(RoleSeeder::SUPER_ADMIN)->permissions->pluck('name')->all()
        );
        $this->assertNotContains('contractor.admin', Role::findByName(RoleSeeder::ADMIN)->permissions->pluck('name'));
    }

    public function test_reseeding_keeps_permissions_removed_from_the_admin_role(): void
    {
        Role::findByName(RoleSeeder::ADMIN)->revokePermissionTo('templates.delete');

        $this->seed(RoleSeeder::class);

        $this->assertFalse(Role::findByName(RoleSeeder::ADMIN)->fresh()->hasPermissionTo('templates.delete'));
    }

    public function test_reseeding_keeps_assignments_made_from_the_screen(): void
    {
        Role::findByName(RoleSeeder::AGENT)->revokePermissionTo('templates.edit');

        $this->seed(RoleSeeder::class);
        $this->assertFalse(Role::findByName(RoleSeeder::AGENT)->hasPermissionTo('templates.edit'));

        $this->seed(RestablecerPermisosSeeder::class);
        $this->assertTrue(Role::findByName(RoleSeeder::AGENT)->fresh()->hasPermissionTo('templates.edit'));
    }

    public function test_screens_render(): void
    {
        $agente = Role::findByName(RoleSeeder::AGENT);

        $this->actingAs($this->admin)->get(route('roles.index'))
            ->assertOk()->assertSee('Plantillas de inventario')->assertSee('Editar plantillas');
        $this->actingAs($this->admin)->get(route('roles.create'))->assertOk()->assertSee('templates.delete');
        $this->actingAs($this->admin)->get(route('roles.edit', $agente))->assertOk();
        $this->actingAs($this->admin)->get(route('roles.show', $agente))->assertOk();
    }

    public function test_admin_creates_a_role_with_permissions(): void
    {
        $this->actingAs($this->admin)->post(route('roles.store'), [
            'name' => 'Coordinador',
            'permisos' => ['templates.list', 'templates.edit'],
        ])->assertRedirect(route('roles.index'));

        $role = Role::findByName('Coordinador');
        $this->assertEqualsCanonicalizing(['templates.list', 'templates.edit'], $role->permissions->pluck('name')->all());
    }

    public function test_role_names_are_unique_and_permissions_must_exist(): void
    {
        $this->actingAs($this->admin)->post(route('roles.store'), ['name' => RoleSeeder::AGENT])
            ->assertSessionHasErrors('name');
        $this->actingAs($this->admin)->post(route('roles.store'), ['name' => 'Nuevo', 'permisos' => ['inventado.permiso']])
            ->assertSessionHasErrors('permisos.0');

        $this->assertDatabaseMissing('roles', ['name' => 'Nuevo']);
    }

    public function test_admin_updates_name_and_permissions_of_a_custom_role(): void
    {
        $role = Role::create(['name' => 'Temporal', 'guard_name' => 'web']);
        $role->givePermissionTo('tickets.list');

        $this->actingAs($this->admin)->put(route('roles.update', $role), [
            'name' => 'Practicante',
            'permisos' => ['inventories.list'],
        ])->assertRedirect(route('roles.index'));

        $role->refresh();
        $this->assertSame('Practicante', $role->name);
        $this->assertSame(['inventories.list'], $role->permissions->pluck('name')->all());
    }

    public function test_system_role_keeps_its_name_but_permissions_change(): void
    {
        $agente = Role::findByName(RoleSeeder::AGENT);

        $this->actingAs($this->admin)->put(route('roles.update', $agente), [
            'name' => 'Otro nombre',
            'permisos' => ['inventories.list', 'templates.list'],
        ])->assertRedirect(route('roles.index'));

        $agente->refresh();
        $this->assertSame(RoleSeeder::AGENT, $agente->name);
        $this->assertEqualsCanonicalizing(['inventories.list', 'templates.list'], $agente->permissions->pluck('name')->all());

        // Y tiene efecto real: el agente ya no puede crear plantillas.
        $this->actingAs($this->usuario(RoleSeeder::AGENT))->get(route('inventory-templates.create'))->assertForbidden();
    }

    public function test_super_admin_role_cannot_be_edited(): void
    {
        $super = Role::findByName(RoleSeeder::SUPER_ADMIN);

        $this->actingAs($this->usuario(RoleSeeder::SUPER_ADMIN))->put(route('roles.update', $super), ['permisos' => []])
            ->assertSessionHas('warning');

        $this->assertCount(count(CatalogoPermisos::permisosSuperAdministrador()), $super->fresh()->permissions);
    }

    public function test_admin_role_is_editable_by_super_admin(): void
    {
        $admin = Role::findByName(RoleSeeder::ADMIN);

        $this->actingAs($this->usuario(RoleSeeder::SUPER_ADMIN))->put(route('roles.update', $admin), [
            'permisos' => ['panel.admin', 'roles.table', 'roles.edit'],
        ])->assertRedirect(route('roles.index'));

        $this->assertEqualsCanonicalizing(['panel.admin', 'roles.table', 'roles.edit'], $admin->fresh()->permissions->pluck('name')->all());
        $this->actingAs($this->admin)->get('/usuarios')->assertForbidden();
    }

    public function test_admin_cannot_lock_themselves_out_of_roles(): void
    {
        $admin = Role::findByName(RoleSeeder::ADMIN);

        $this->actingAs($this->admin)->put(route('roles.update', $admin), ['permisos' => ['panel.admin']])
            ->assertSessionHasErrors('permisos');

        $this->assertTrue($admin->fresh()->hasPermissionTo('roles.edit'));
    }

    public function test_role_changes_are_logged(): void
    {
        $agente = Role::findByName(RoleSeeder::AGENT);

        $this->actingAs($this->admin)->put(route('roles.update', $agente), ['permisos' => ['inventories.list']]);

        $registro = \App\Models\RegistroSistema::where('evento', 'rol.actualizado')->firstOrFail();
        $this->assertSame($this->admin->id, $registro->user_id);
        $this->assertContains('templates.create', $registro->propiedades['permisos_quitados']);
    }

    public function test_delete_rules(): void
    {
        $vacio = Role::create(['name' => 'Vacío', 'guard_name' => 'web']);
        $enUso = Role::create(['name' => 'En uso', 'guard_name' => 'web']);
        $this->usuario('En uso');

        $this->actingAs($this->admin)->delete(route('roles.destroy', $vacio))->assertSessionHas('success');
        $this->assertDatabaseMissing('roles', ['name' => 'Vacío']);

        $this->actingAs($this->admin)->delete(route('roles.destroy', $enUso))->assertSessionHas('danger');
        $this->assertDatabaseHas('roles', ['name' => 'En uso']);

        foreach ([RoleSeeder::CONTRACTOR, RoleSeeder::SUPER_ADMIN] as $sistema) {
            $this->actingAs($this->admin)->delete(route('roles.destroy', Role::findByName($sistema)))->assertSessionHas('danger');
            $this->assertDatabaseHas('roles', ['name' => $sistema]);
        }
    }

    public function test_non_admins_cannot_manage_roles(): void
    {
        $asistente = $this->usuario(RoleSeeder::ASSISTANT);
        $role = Role::findByName(RoleSeeder::AGENT);

        $this->actingAs($asistente)->post(route('roles.store'), ['name' => 'X'])->assertForbidden();
        $this->actingAs($asistente)->put(route('roles.update', $role), ['permisos' => []])->assertForbidden();
        $this->actingAs($asistente)->delete(route('roles.destroy', $role))->assertForbidden();
    }

    public function test_migration_splits_old_templates_permission(): void
    {
        // Estado previo a la migración: templates.manage en Agente, sin los permisos nuevos.
        Permission::whereIn('name', ['templates.list', 'templates.create', 'templates.edit', 'templates.delete', 'roles.edit'])->delete();
        Permission::create(['name' => 'templates.manage', 'guard_name' => 'web'])->syncRoles([RoleSeeder::ADMIN, RoleSeeder::AGENT]);
        app(\Spatie\Permission\PermissionRegistrar::class)->forgetCachedPermissions();

        $migration = require database_path('migrations/2026_11_06_100000_split_templates_and_roles_permissions.php');
        $migration->up();

        $agente = Role::findByName(RoleSeeder::AGENT);
        $this->assertTrue($agente->hasPermissionTo('templates.edit'));
        $this->assertFalse($agente->hasPermissionTo('templates.delete'));
        $this->assertFalse($agente->hasPermissionTo('roles.edit'));
        $this->assertTrue(Role::findByName(RoleSeeder::ADMIN)->hasPermissionTo('templates.delete'));
        $this->assertTrue(Role::findByName(RoleSeeder::ADMIN)->hasPermissionTo('roles.edit'));
        $this->assertDatabaseMissing('permissions', ['name' => 'templates.manage']);
    }
}
