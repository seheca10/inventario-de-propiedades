<?php

namespace Tests;

use Illuminate\Contracts\Console\Kernel;

trait CreatesApplication
{
    /**
     * Creates the application.
     *
     * @return \Illuminate\Foundation\Application
     */
    public function createApplication()
    {
        $app = require __DIR__.'/../bootstrap/app.php';

        $app->make(Kernel::class)->bootstrap();

        $this->guardAgainstNonTestingDatabase($app);

        return $app;
    }

    /**
     * Aborta la corrida si la BD activa no es de pruebas.
     *
     * Los tests usan RefreshDatabase (migrate:fresh), así que apuntar a la BD de
     * desarrollo la vacía por completo. Esto ya pasó cuando la configuración estaba
     * cacheada (bootstrap/cache/config.php) e ignoraba las variables de phpunit.xml.
     *
     * @param  \Illuminate\Foundation\Application  $app
     * @return void
     */
    protected function guardAgainstNonTestingDatabase($app): void
    {
        $connection = $app['config']->get('database.default');
        $database = (string) $app['config']->get("database.connections.{$connection}.database");

        $isSqliteMemory = $connection === 'sqlite' && $database === ':memory:';
        $isTestingDatabase = substr($database, -strlen('_testing')) === '_testing';

        if ($isSqliteMemory || $isTestingDatabase) {
            return;
        }

        fwrite(STDERR, PHP_EOL . "ABORTADO: los tests apuntan a la BD '{$database}' ({$connection}), que no es de pruebas." . PHP_EOL
            . "Si la configuración está cacheada, ejecuta: php artisan config:clear" . PHP_EOL);

        exit(1);
    }
}
