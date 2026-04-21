<?php

namespace App\Console\Commands;

use App\Models\Financeiro;
use Carbon\Carbon;
use Illuminate\Console\Command;

class GerarContasRecorrentes extends Command
{
    protected $signature   = 'financeiro:recorrentes {--mes= : Mês alvo (Y-m), padrão = mês atual}';
    protected $description = 'Gera as contas a pagar recorrentes para o mês alvo quando ainda não existem.';

    public function handle(): int
    {
        $alvo = $this->option('mes')
            ? Carbon::createFromFormat('Y-m', $this->option('mes'))->startOfMonth()
            : now()->startOfMonth();

        $this->info("Gerando contas recorrentes para {$alvo->format('m/Y')}...");

        $grupos = Financeiro::where('recorrente', true)
            ->whereNotNull('recorrente_grupo')
            ->where('tipo', 'pagar')
            ->select('recorrente_grupo')
            ->distinct()
            ->pluck('recorrente_grupo');

        $criadas = 0;

        foreach ($grupos as $grupo) {
            $jaExiste = Financeiro::where('recorrente_grupo', $grupo)
                ->whereMonth('data_vencimento', $alvo->month)
                ->whereYear('data_vencimento',  $alvo->year)
                ->exists();

            if ($jaExiste) continue;

            $template = Financeiro::where('recorrente_grupo', $grupo)
                ->orderBy('data_vencimento', 'desc')
                ->first();

            if (! $template) continue;

            // Preserve the day-of-month from the original due date
            $dia          = Carbon::parse($template->data_vencimento)->day;
            $novaVenc     = $alvo->copy()->day(min($dia, $alvo->daysInMonth));

            Financeiro::create([
                'empresa_id'         => $template->empresa_id,
                'tipo'               => 'pagar',
                'origem'             => 'manual',
                'fornecedor_id'      => $template->fornecedor_id,
                'cliente_id'         => $template->cliente_id,
                'plano_conta_id'     => $template->plano_conta_id,
                'conta_bancaria_id'  => $template->conta_bancaria_id,
                'forma_pagamento_id' => $template->forma_pagamento_id,
                'descricao'          => $template->descricao,
                'valor'              => $template->valor,
                'parcela_atual'      => 1,
                'total_parcelas'     => 1,
                'data_emissao'       => today(),
                'data_vencimento'    => $novaVenc,
                'status'             => 'aberto',
                'numero_nota'        => $template->numero_nota,
                'observacoes'        => $template->observacoes,
                'recorrente'         => true,
                'recorrente_grupo'   => $grupo,
            ]);

            $criadas++;
            $this->line("  ✓ {$template->descricao} → vence {$novaVenc->format('d/m/Y')}");
        }

        $this->info("Concluído: {$criadas} conta(s) criada(s).");

        return self::SUCCESS;
    }
}
