<?php

namespace Database\Seeders;

use App\Models\AgenteInmobiliario;
use App\Models\Apartment;
use App\Models\Condominio;
use App\Models\Contractor;
use App\Models\Owner;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use RuntimeException;

/**
 * Datos de demostración para desarrollo local.
 *
 * - Nunca corre fuera de local/testing (se valida aquí y en DatabaseSeeder).
 * - Correos con dominio .test (reservado, nunca se entrega) y teléfonos ficticios,
 *   para que ningún correo o enlace de WhatsApp le llegue a una persona real.
 * - Idempotente: usa llaves naturales (email, documento, nombre), se puede repetir.
 *
 * Todos los usuarios tienen la contraseña definida en DEMO_PASSWORD.
 */
class LocalDemoSeeder extends Seeder
{
    public const DEMO_PASSWORD = 'password';

    private const USERS = [
        ['name' => 'Super Administrador Demo', 'email' => 'superadmin@cartagenanorte.test', 'role' => RoleSeeder::SUPER_ADMIN],
        ['name' => 'Administrador Demo', 'email' => 'admin@cartagenanorte.test', 'role' => RoleSeeder::ADMIN],
        ['name' => 'Laura Gómez', 'email' => 'agente1@cartagenanorte.test', 'role' => RoleSeeder::AGENT, 'document' => '1047000001', 'phone' => '3000000101'],
        ['name' => 'Andrés Pérez', 'email' => 'agente2@cartagenanorte.test', 'role' => RoleSeeder::AGENT, 'document' => '1047000002', 'phone' => '3000000102'],
        ['name' => 'Camila Rojas', 'email' => 'asistente@cartagenanorte.test', 'role' => RoleSeeder::ASSISTANT],
        ['name' => 'Jorge Herrera', 'email' => 'contratista1@cartagenanorte.test', 'role' => RoleSeeder::CONTRACTOR, 'phone' => '3000000201'],
        ['name' => 'Servicios Técnicos del Caribe', 'email' => 'contratista2@cartagenanorte.test', 'role' => RoleSeeder::CONTRACTOR, 'phone' => '3000000202'],
    ];

    private const CONDOMINIOS = [
        'Condominio Brisas del Norte',
        'Edificio Mirador de Crespo',
        'Conjunto Residencial Altos de Marbella',
    ];

    private const OWNERS = [
        ['name' => 'María Fernanda Ortiz', 'email' => 'propietario1@cartagenanorte.test', 'phone' => '3000000301'],
        ['name' => 'Carlos Alberto Méndez', 'email' => 'propietario2@cartagenanorte.test', 'phone' => '3000000302'],
        ['name' => 'Inversiones Bahía S.A.S.', 'email' => 'propietario3@cartagenanorte.test', 'phone' => '3000000303'],
        ['name' => 'Patricia Ruiz Salgado', 'email' => 'propietario4@cartagenanorte.test', 'phone' => '3000000304'],
    ];

    /**
     * [índice condominio, índice propietario, bloque, número].
     */
    private const APARTMENTS = [
        [0, 0, 'A', '101'],
        [0, 0, 'A', '302'],
        [0, 1, 'B', '204'],
        [1, 2, '1', '801'],
        [1, 2, '1', '1002'],
        [1, 3, '2', '503'],
        [2, 1, 'C', '110'],
        [2, 3, 'C', '415'],
    ];

    /**
     * Arrendatarios con apartamento asignado (índice en APARTMENTS) o null si aún no tiene.
     */
    private const TENANTS = [
        ['name' => 'Juan David Castro', 'document_number' => '1143000001', 'apartment' => 0],
        ['name' => 'Valentina Morales', 'document_number' => '1143000002', 'apartment' => 2],
        ['name' => 'Ricardo Barrios', 'document_number' => '1143000003', 'apartment' => 3],
        ['name' => 'Sofía Arrieta', 'document_number' => '1143000004', 'apartment' => 5],
        ['name' => 'Daniel Torres', 'document_number' => '1143000005', 'apartment' => 6],
        ['name' => 'Natalia Pacheco', 'document_number' => '1143000006', 'apartment' => null],
    ];

    public function run(): void
    {
        if (! app()->environment('local', 'testing')) {
            throw new RuntimeException('LocalDemoSeeder solo puede ejecutarse en entornos local o testing.');
        }

        DB::transaction(function () {
            $this->seedUsers();
            $condominios = $this->seedCondominios();
            $owners = $this->seedOwners();
            $apartments = $this->seedApartments($condominios, $owners);
            $this->seedTenants($apartments);
        });

        $this->command->info('Usuarios demo creados. Contraseña para todos: ' . self::DEMO_PASSWORD);
    }

    private function seedUsers(): void
    {
        foreach (self::USERS as $data) {
            $user = User::updateOrCreate(
                ['email' => $data['email']],
                ['name' => $data['name'], 'password' => Hash::make(self::DEMO_PASSWORD)]
            );
            $user->syncRoles([$data['role']]);

            if ($data['role'] === RoleSeeder::AGENT) {
                AgenteInmobiliario::updateOrCreate(
                    ['identificacion' => $data['document']],
                    ['user_id' => $user->id, 'nombre' => $data['name'], 'telefono' => $data['phone']]
                );
            }

            if ($data['role'] === RoleSeeder::CONTRACTOR) {
                Contractor::updateOrCreate(
                    ['email' => $data['email']],
                    ['user_id' => $user->id, 'name' => $data['name'], 'phone' => $data['phone']]
                );
            }
        }
    }

    /**
     * @return array<int, Condominio>
     */
    private function seedCondominios(): array
    {
        return array_map(
            fn (string $name) => Condominio::firstOrCreate(['nombre' => $name]),
            self::CONDOMINIOS
        );
    }

    /**
     * @return array<int, Owner>
     */
    private function seedOwners(): array
    {
        return array_map(
            fn (array $data) => Owner::updateOrCreate(['email' => $data['email']], $data),
            self::OWNERS
        );
    }

    /**
     * @param  array<int, Condominio>  $condominios
     * @param  array<int, Owner>  $owners
     * @return array<int, Apartment>
     */
    private function seedApartments(array $condominios, array $owners): array
    {
        return array_map(function (array $row) use ($condominios, $owners) {
            [$condominioIndex, $ownerIndex, $block, $number] = $row;

            return Apartment::updateOrCreate(
                [
                    'condominio_id' => $condominios[$condominioIndex]->id,
                    'bloque' => $block,
                    'numero_apartamento' => $number,
                ],
                ['owner_id' => $owners[$ownerIndex]->id, 'grouping_type' => 'tower', 'unit_type' => 'apartment']
            );
        }, self::APARTMENTS);
    }

    /**
     * @param  array<int, Apartment>  $apartments
     */
    private function seedTenants(array $apartments): void
    {
        foreach (self::TENANTS as $index => $data) {
            $tenant = Tenant::updateOrCreate(
                ['document_number' => $data['document_number']],
                [
                    'name' => $data['name'],
                    'document_type' => 'CC',
                    'email' => 'arrendatario' . ($index + 1) . '@cartagenanorte.test',
                    'phone' => '30000004' . str_pad((string) ($index + 1), 2, '0', STR_PAD_LEFT),
                ]
            );

            if ($data['apartment'] === null) {
                continue;
            }

            // Se escribe la columna real del pivot (started_at/active); el modelo
            // ApartmentTenant declara start_date/end_date, que no existen en la tabla.
            $apartments[$data['apartment']]->tenants()->syncWithoutDetaching([
                $tenant->id => ['started_at' => now()->subMonths(6)->toDateString(), 'active' => true],
            ]);
        }
    }
}
