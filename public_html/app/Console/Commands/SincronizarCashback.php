<?php

namespace App\Console\Commands;

use App\Models\CashbackConfig;
use App\Models\CashbackMovimentacao;
use App\Models\Cliente;
use App\Models\Pdv;
use App\Models\PdvProduto;
use App\Models\Produto;
use App\Models\Scopes\TenantScope;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

/**
 * Sincroniza o campo `cliente.saldo_cashback` com o histórico real
 * de movimentações, e retroativamente credita cashback de vendas PDV
 * que não foram processadas por causa do bug no gravarCashback.
 *
 * Uso:
 *   php artisan cashback:sincronizar              → processa todas as empresas
 *   php artisan cashback:sincronizar --empresa=1  → processa só empresa ID 1
 *   php artisan cashback:sincronizar --dry-run    → simula sem salvar nada
 */
class SincronizarCashback extends Command
{
    protected $signature = 'cashback:sincronizar
                            {--empresa= : ID de empresa específica (opcional)}
                            {--dry-run  : Simula sem salvar alterações}';

    protected $description = 'Sincroniza saldo_cashback dos clientes e credita cashback de vendas antigas não processadas';

    private bool $dryRun = false;

    public function handle(): int
    {
        $this->dryRun = (bool) $this->option('dry-run');

        if ($this->dryRun) {
            $this->warn('⚠️  MODO SIMULAÇÃO — nenhuma alteração será salva.');
        }

        $empresaId = $this->option('empresa') ? (int) $this->option('empresa') : null;

        // ── Fase 1: Sincronizar saldo_cashback a partir das movimentações ─────
        $this->info('');
        $this->info('━━━ Fase 1: Sincronizar saldo_cashback dos clientes ━━━');
        $this->sincronizarSaldos($empresaId);

        // ── Fase 2: Creditar cashback de PDVs não processados ─────────────────
        $this->info('');
        $this->info('━━━ Fase 2: Creditar cashback de vendas não processadas ━━━');
        $this->creditarRetroativo($empresaId);

        $this->info('');
        $this->info('✅ Sincronização concluída.');

        return Command::SUCCESS;
    }

    // =========================================================================
    // FASE 1 — Sincronizar saldo_cashback ← cashback_movimentacao
    // =========================================================================

    private function sincronizarSaldos(?int $empresaId): void
    {
        // Busca o último saldo_apos por cliente (a partir das movimentações)
        $q = DB::table('cashback_movimentacao as cm')
            ->select('cm.cliente_id', DB::raw('MAX(cm.id) as ultimo_id'))
            ->groupBy('cm.cliente_id');

        if ($empresaId) {
            $q->where('cm.empresa_id', $empresaId);
        }

        $ultimos = $q->get()->keyBy('cliente_id');

        if ($ultimos->isEmpty()) {
            $this->line('  Nenhuma movimentação encontrada. Nada a sincronizar.');
            return;
        }

        $this->line("  Clientes com movimentações: {$ultimos->count()}");

        $atualizados = 0;
        $semDiferenca = 0;

        foreach ($ultimos as $clienteId => $row) {
            $saldoMovimentacao = (float) DB::table('cashback_movimentacao')
                ->where('id', $row->ultimo_id)
                ->value('saldo_apos');

            $saldoAtual = (float) DB::table('cliente')
                ->where('id', $clienteId)
                ->value('saldo_cashback');

            if (abs($saldoMovimentacao - $saldoAtual) < 0.001) {
                $semDiferenca++;
                continue;
            }

            $this->line(sprintf(
                '  Cliente #%d: saldo atual R$ %.2f → corrigido para R$ %.2f',
                $clienteId,
                $saldoAtual,
                $saldoMovimentacao
            ));

            if (!$this->dryRun) {
                DB::table('cliente')
                    ->where('id', $clienteId)
                    ->update(['saldo_cashback' => $saldoMovimentacao]);
            }

            $atualizados++;
        }

        $this->line("  → {$atualizados} cliente(s) corrigido(s), {$semDiferenca} já estavam corretos.");
    }

    // =========================================================================
    // FASE 2 — Creditar cashback retroativo de PDVs sem movimentação
    // =========================================================================

    private function creditarRetroativo(?int $empresaId): void
    {
        // Busca PDVs com cliente vinculado que não têm movimentação de cashback
        $q = DB::table('pdv as p')
            ->select('p.id', 'p.numero', 'p.empresa_id', 'p.cliente_id', 'p.valor_total', 'p.cashback_gerado')
            ->where('p.status', 'finalizado')
            ->whereNotNull('p.cliente_id')
            ->whereNotExists(function ($sub) {
                $sub->from('cashback_movimentacao as cm')
                    ->whereColumn('cm.origem_id', 'p.id')
                    ->where('cm.origem', 'pdv')
                    ->where('cm.tipo', 'credito');
            })
            ->orderBy('p.id');

        if ($empresaId) {
            $q->where('p.empresa_id', $empresaId);
        }

        $pdvs = $q->get();

        if ($pdvs->isEmpty()) {
            $this->line('  Nenhuma venda PDV pendente de cashback.');
            return;
        }

        $this->line("  PDVs sem cashback creditado: {$pdvs->count()}");

        $creditados    = 0;
        $semConfig     = 0;
        $valorTotal    = 0;

        foreach ($pdvs as $pdvRow) {
            // Calcula cashback usando a regra "geral" da empresa para o total da venda
            // (retroativo simplificado — produtos podem não existir mais no histórico exato)
            $percentual = $this->resolverPercentualGeral((int) $pdvRow->empresa_id);

            if ($percentual <= 0) {
                $semConfig++;
                continue;
            }

            // Tenta usar os produtos reais do PDV para maior precisão
            $cashback = $this->calcularCashbackPdv((int) $pdvRow->id, (int) $pdvRow->empresa_id, (float) $pdvRow->valor_total);

            if ($cashback <= 0) {
                $semConfig++;
                continue;
            }

            $this->line(sprintf(
                '  PDV #%s (empresa %d, cliente %d): creditando R$ %.2f',
                $pdvRow->numero,
                $pdvRow->empresa_id,
                $pdvRow->cliente_id,
                $cashback
            ));

            if (!$this->dryRun) {
                try {
                    DB::beginTransaction();

                    // Credita o cashback
                    CashbackMovimentacao::creditar(
                        (int) $pdvRow->empresa_id,
                        (int) $pdvRow->cliente_id,
                        'pdv',
                        (int) $pdvRow->id,
                        $cashback
                    );

                    // Atualiza o campo cashback_gerado no PDV
                    DB::table('pdv')
                        ->where('id', $pdvRow->id)
                        ->update(['cashback_gerado' => $cashback]);

                    DB::commit();
                    $creditados++;
                    $valorTotal += $cashback;

                } catch (\Exception $e) {
                    DB::rollBack();
                    $this->error("  ERRO ao processar PDV #{$pdvRow->numero}: " . $e->getMessage());
                }
            } else {
                $creditados++;
                $valorTotal += $cashback;
            }
        }

        $this->line(sprintf(
            '  → %d venda(s) creditada(s) | Total: R$ %.2f | %d sem configuração de cashback',
            $creditados,
            $valorTotal,
            $semConfig
        ));
    }

    // =========================================================================
    // HELPERS
    // =========================================================================

    private function resolverPercentualGeral(int $empresaId): float
    {
        $config = DB::table('cashback_config')
            ->where('empresa_id', $empresaId)
            ->where('tipo', 'geral')
            ->where('ativo', 1)
            ->first();

        return $config ? (float) $config->percentual : 0;
    }

    private function calcularCashbackPdv(int $pdvId, int $empresaId, float $totalVenda): float
    {
        // Tenta calcular produto a produto (mais preciso)
        $itens = DB::table('pdv_produto as pp')
            ->join('produto as p', 'pp.produto_id', '=', 'p.id')
            ->select('pp.quantidade', 'pp.preco_unitario', 'pp.desconto', 'pp.produto_id', 'p.cashback_percentual')
            ->where('pp.pdv_id', $pdvId)
            ->get();

        if ($itens->isEmpty()) {
            // PDV só com itens avulsos: usa regra geral sobre o total
            $percentual = $this->resolverPercentualGeral($empresaId);
            return $percentual > 0 ? round($totalVenda * ($percentual / 100), 2) : 0;
        }

        // Carrega todas as configs da empresa para evitar N+1
        $configs = DB::table('cashback_config')
            ->where('empresa_id', $empresaId)
            ->where('ativo', 1)
            ->get();

        $geralPercentual    = (float) ($configs->where('tipo', 'geral')->first()?->percentual ?? 0);
        $categoriaConfigs   = $configs->where('tipo', 'categoria')->keyBy('referencia_id');

        $totalCashback = 0;

        foreach ($itens as $item) {
            $percentual = 0;

            // 1. Percentual direto no produto
            if ($item->cashback_percentual > 0) {
                $percentual = (float) $item->cashback_percentual;
            } else {
                // 2. Por categoria
                $categoriaIds = DB::table('produto_categoria_rel')
                    ->where('produto_id', $item->produto_id)
                    ->pluck('categoria_id');

                foreach ($categoriaIds as $catId) {
                    if ($categoriaConfigs->has($catId)) {
                        $percentual = (float) $categoriaConfigs->get($catId)->percentual;
                        break;
                    }
                }

                // 3. Geral
                if ($percentual <= 0) {
                    $percentual = $geralPercentual;
                }
            }

            if ($percentual <= 0) continue;

            $base          = max(0, ((float)$item->quantidade * (float)$item->preco_unitario) - (float)$item->desconto);
            $totalCashback += $base * ($percentual / 100);
        }

        return round($totalCashback, 2);
    }
}
