<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seeders base: idempotentes y seguros para cualquier entorno, incluido producción.
     */
    private const BASE_SEEDERS = [
        RoleSeeder::class,
        SystemSettingsSeeder::class,
        InventoryTemplateSeeder::class,
    ];

    public function run(): void
    {
        $this->call(self::BASE_SEEDERS);

        // Los datos demo jamás deben llegar a producción.
        if (app()->environment('local', 'testing')) {
            $this->call(LocalDemoSeeder::class);
        }
    }
}
