<?php

namespace App\Logging;

use App\Support\Registro;
use Monolog\Handler\AbstractProcessingHandler;
use Monolog\LogRecord;

/**
 * Canal de log "base_de_datos" (config/logging.php, dentro del stack): guarda en
 * system_logs las excepciones no controladas y los Log::warning/error/critical,
 * además del archivo laravel.log de siempre.
 */
class ManejadorBaseDeDatos extends AbstractProcessingHandler
{
    protected function write(LogRecord $record): void
    {
        Registro::error($record);
    }
}
