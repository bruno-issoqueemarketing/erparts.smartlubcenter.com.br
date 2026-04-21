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

// ── Contas a pagar recorrentes — todo dia 1º às 06h ──────────────────────────
Schedule::command('financeiro:recorrentes')->monthlyOn(1, '06:00')
    ->withoutOverlapping()
    ->runInBackground()
    ->description('Gera contas a pagar recorrentes do mês corrente');

// ── Notificações de vencimento recorrente — diariamente às 08h ───────────────
Schedule::command('financeiro:notificar-vencimentos')->dailyAt('08:00')
    ->withoutOverlapping()
    ->runInBackground()
    ->description('Notifica administradores e financeiro 3 dias antes do vencimento de contas recorrentes');

// ── Verificação de vencimento de certificado digital — diariamente às 08h ────
Schedule::command('certificado:verificar-vencimento')->dailyAt('08:00')
    ->withoutOverlapping()
    ->runInBackground()
    ->description('Notifica Administrador e Financeiro 30 dias antes do vencimento do certificado digital');
