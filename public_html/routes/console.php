<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// ── Purga automática de logs antigos (> 120 dias) — diariamente às 02h ─────
Schedule::command('logs:purgar')->dailyAt('02:00')
    ->withoutOverlapping()
    ->runInBackground()
    ->description('Purga logs de usuários com mais de 120 dias');

// ── Lembretes de agendamento (a cada 30 minutos) ─────────────────────────────
Schedule::command('agendamentos:lembretes')->everyThirtyMinutes()
    ->withoutOverlapping()
    ->runInBackground()
    ->description('Dispara lembretes de agendamentos próximos');
