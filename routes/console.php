<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Schedule::command('tareas:notificar-por-vencer')->hourly();

Schedule::command('backup:run')
    ->weeklyOn(0, '02:00')
    ->timezone(config('backup.zona_horaria'))
    ->withoutOverlapping()
    ->appendOutputTo(storage_path('logs/backups.log'));

Schedule::command('backup:clean')
    ->weeklyOn(0, '02:30')
    ->timezone(config('backup.zona_horaria'))
    ->withoutOverlapping()
    ->appendOutputTo(storage_path('logs/backups.log'));
