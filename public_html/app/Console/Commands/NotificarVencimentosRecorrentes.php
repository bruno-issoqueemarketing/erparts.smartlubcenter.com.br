<?php

namespace App\Console\Commands;

use App\Models\Financeiro;
use App\Models\Notificacao;
use App\Models\Usuario;
use Carbon\Carbon;
use Illuminate\Console\Command;

class NotificarVencimentosRecorrentes extends Command
{
    protected $signature   = 'financeiro:notificar-vencimentos {--dias=3 : Dias de antecedência}';
    protected $description = 'Notifica administradores e financeiro sobre contas recorrentes próximas do vencimento';

    public function handle(): int
    {
        $dias  = (int) $this->option('dias');
        $alvo  = today()->addDays($dias);

        $this->info("Verificando contas recorrentes com vencimento em {$alvo->format('d/m/Y')} ({$dias} dias)...");

        $contas = Financeiro::where('recorrente', true)
            ->where('status', 'aberto')
            ->where('tipo', 'pagar')
            ->whereDate('data_vencimento', $alvo)
            ->with('fornecedor')
            ->get();

        if ($contas->isEmpty()) {
            $this->line('  Nenhuma conta recorrente vencendo nessa data.');
            return self::SUCCESS;
        }

        $criadas = 0;

        foreach ($contas as $conta) {
            $usuarios = $this->usuariosFinanceiroDaEmpresa($conta->empresa_id);

            if ($usuarios->isEmpty()) continue;

            $fornecedor = $conta->fornecedor?->razao_social ?? $conta->descricao;
            $vencimento = Carbon::parse($conta->data_vencimento)->format('d/m/Y');
            $valor      = 'R$ ' . number_format($conta->valor, 2, ',', '.');
            $chave      = "[fin:{$conta->id}:venc{$dias}d]";

            foreach ($usuarios as $usuario) {
                $jaExiste = Notificacao::where('usuario_id', $usuario->id)
                    ->where('tipo', 'vencimento_recorrente')
                    ->where('lida', false)
                    ->where('mensagem', 'like', "%{$chave}%")
                    ->exists();

                if ($jaExiste) continue;

                Notificacao::create([
                    'empresa_id' => $conta->empresa_id,
                    'usuario_id' => $usuario->id,
                    'tipo'       => 'vencimento_recorrente',
                    'titulo'     => "💰 Vence em {$dias} dias — {$conta->descricao}",
                    'mensagem'   => "{$fornecedor} · {$valor} · vence {$vencimento} {$chave}",
                    'link'       => route('financeiro.pagar'),
                ]);

                $criadas++;
            }

            $this->line("  ✅ {$conta->descricao} ({$valor}) → {$usuarios->count()} usuário(s) notificado(s)");
        }

        $this->info("Concluído: {$criadas} notificação(ões) criada(s).");

        return self::SUCCESS;
    }

    private function usuariosFinanceiroDaEmpresa(int $empresaId): \Illuminate\Support\Collection
    {
        return Usuario::where('status', 'ativo')
            ->whereHas('empresas', fn($q) => $q->where('empresa.id', $empresaId))
            ->whereHas('permissao', fn($q) => $q->whereJsonContains('modulos', 'financeiro'))
            ->get();
    }
}
