<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Revisa cada hora las tareas pendientes que vencerán dentro de 48 horas.
Schedule::command('tareas:notificar-por-vencer')->hourly();

// Respaldo automático semanal: domingo a las 02:00 (hora de Bolivia).
Schedule::command('backup:run')
    ->weeklyOn(0, '02:00')
    ->timezone(config('backup.zona_horaria'))
    ->withoutOverlapping()
    ->appendOutputTo(storage_path('logs/backups.log'));

// Limpieza de respaldos antiguos: domingo a las 02:30 (hora de Bolivia).
// Conserva las últimas N copias configuradas en config('backup.conservar').
Schedule::command('backup:clean')
    ->weeklyOn(0, '02:30')
    ->timezone(config('backup.zona_horaria'))
    ->withoutOverlapping()
    ->appendOutputTo(storage_path('logs/backups.log'));
