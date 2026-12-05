<?php

return [
    /*
    | Días que se conservan las entradas del registro del sistema (system_logs).
    | Las más antiguas las borra `php artisan model:prune` (scheduler diario).
    */
    'dias' => (int) env('REGISTROS_DIAS', 180),

    /*
    | Nivel mínimo de Log::* que se guarda en la BD (además del archivo).
    | Las excepciones no controladas se registran como "error".
    */
    'nivel_minimo' => env('REGISTROS_NIVEL', 'warning'),
];
