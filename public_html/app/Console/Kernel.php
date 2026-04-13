use App\Console\Commands\ProcessarLembretesAgendamento;

protected function schedule(Schedule $schedule): void
{
    $schedule->command('agendamentos:lembretes')->everyThirtyMinutes();
}