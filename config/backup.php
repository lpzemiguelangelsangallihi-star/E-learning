<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Zona horaria para la programación de respaldos automáticos
    |--------------------------------------------------------------------------
    |
    | Esta zona horaria se usa únicamente para programar cuándo se ejecutan
    | las tareas de respaldo y limpieza. No afecta la zona horaria de la
    | aplicación (config('app.timezone') = 'UTC').
    |
    | Ejemplos: 'America/Mexico_City', 'America/Bogota', 'UTC'
    |
    */

    'zona_horaria' => env('BACKUP_ZONA_HORARIA', 'America/La_Paz'),

    /*
    |--------------------------------------------------------------------------
    | Cantidad de respaldos a conservar
    |--------------------------------------------------------------------------
    |
    | Número máximo de archivos de respaldo que se mantienen en
    | storage/app/private/backups/. Los más antiguos se eliminan.
    |
    */

    'conservar' => (int) env('BACKUP_CONSERVAR', 8),

];
