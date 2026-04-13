<?php

namespace App\Console\Commands;

use App\Models\LogAtividade;
use Illuminate\Console\Command;

class PurgarLogsAntigos extends Command
{
    protected $signature = 'logs:purgar
                            {--dias=120 : Número de dias de retenção (padrão: 120)}
                            {--empresa= : ID de empresa específica (opcional; omitir para todas)}';

    protected $description = 'Remove registros de log_atividade com mais de N dias (padrão: 120 dias)';

    public function handle(): int
    {
        $dias      = (int) $this->option('dias');
        $empresaId = $this->option('empresa');
        $limite    = now()->subDays($dias);

        $this->info("Purgando logs anteriores a {$limite->format('d/m/Y H:i')}...");

        $query = LogAtividade::where('created_at', '<', $limite);

        if ($empresaId) {
            $query->where('empresa_id', (int) $empresaId);
            $this->line("  → Filtrando pela empresa ID {$empresaId}");
        }

        $total = $query->count();

        if ($total === 0) {
            $this->info('Nenhum log antigo encontrado. Nada foi removido.');
            return Command::SUCCESS;
        }

        $deletados = $query->delete();

        $this->info("  ✅ {$deletados} registro(s) removido(s) com sucesso.");

        return Command::SUCCESS;
    }
}
