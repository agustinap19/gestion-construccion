<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;
use App\Jobs\CheckActasVencidasJob;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Schedule::command('items:alertar-sin-reporte')->dailyAt('06:00');
Schedule::job(new CheckActasVencidasJob)->dailyAt('08:00');

// ── Backup automático: todos los domingos a medianoche ────────────────────
Schedule::command('backup:generar --tipo=automatico')->weeklyOn(0, '00:00')
    ->timezone('America/La_Paz')->withoutOverlapping(30)
    ->appendOutputTo(storage_path('logs/backups-schedule.log'));


// Recuperar la copia de esta semana si el servidor estaba apagado a medianoche.
Schedule::command('backup:generar --tipo=automatico --pendiente')
    ->everyFiveMinutes()->withoutOverlapping(30)
    ->appendOutputTo(storage_path('logs/backups-schedule.log'));
