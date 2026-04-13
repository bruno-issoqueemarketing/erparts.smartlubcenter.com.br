<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\Agendamento;
use App\Models\Notificacao;
use App\Models\Usuario;
use Carbon\Carbon;

class ProcessarLembretesAgendamento extends Command
{
    protected $signature   = 'agendamentos:lembretes';
    protected $description = 'Dispara lembretes de agendamentos próximos no sino de notificações';

    public function handle(): int
    {
        $this->info('Processando lembretes de agendamentos...');

        $criados = 0;

        // ── 1. Agendamentos de amanhã → lembrete às 18h do dia anterior ─────
        $amanha = Agendamento::where('status', 'agendado')
            ->whereDate('data_agendada', Carbon::tomorrow())
            ->with(['cliente', 'veiculo', 'tecnico'])
            ->get();

        foreach ($amanha as $ag) {
            if ($this->notificarUsuarios($ag, 'amanha')) {
                $criados++;
                $this->line("  ✅ Amanhã: {$ag->cliente?->nome_completo} — {$ag->data_agendada->format('d/m')} {$ag->horario}");
            }
        }

        // ── 2. Agendamentos em 1 hora ─────────────────────────────────────
        $agora     = Carbon::now();
        $em1Hora   = Carbon::now()->addHour();

        $proximosUmaHora = Agendamento::where('status', 'agendado')
            ->whereDate('data_agendada', today())
            ->whereTime('horario', '>=', $agora->format('H:i'))
            ->whereTime('horario', '<=', $em1Hora->format('H:i'))
            ->with(['cliente', 'veiculo', 'tecnico'])
            ->get();

        foreach ($proximosUmaHora as $ag) {
            if ($this->notificarUsuarios($ag, '1hora')) {
                $criados++;
                $this->line("  🔔 Em 1h: {$ag->cliente?->nome_completo} — {$ag->horario}");
            }
        }

        // ── 3. Agendamentos que começaram há 5 min (notificar técnico) ────
        $haCincoMin = Agendamento::where('status', 'agendado')
            ->whereDate('data_agendada', today())
            ->whereTime('horario', '>=', $agora->subMinutes(5)->format('H:i'))
            ->whereTime('horario', '<=', $agora->format('H:i'))
            ->with(['cliente', 'veiculo', 'tecnico'])
            ->get();

        foreach ($haCincoMin as $ag) {
            if ($this->notificarTecnico($ag)) {
                $criados++;
                $this->line("  ⏰ Iniciado: {$ag->cliente?->nome_completo} — {$ag->horario}");
            }
        }

        $this->info("Total de notificações criadas: {$criados}");

        return Command::SUCCESS;
    }

    /**
     * Cria notificações para todos os usuários da empresa.
     * Evita duplicar notificações já criadas para o mesmo agendamento e tipo.
     */
    private function notificarUsuarios(Agendamento $ag, string $tipo): bool
    {
        $chave    = "ag:{$ag->id}:lembrete:{$tipo}";
        $data     = Carbon::parse($ag->data_agendada)->format('d/m/Y');
        $horario  = substr($ag->horario, 0, 5);
        $cliente  = $ag->cliente?->nome_completo ?? 'Sem cliente';
        $veiculo  = $ag->veiculo ? " — {$ag->veiculo->placa}" : '';

        $titulo = match($tipo) {
            'amanha' => "⏰ Amanhã {$horario} — {$cliente}",
            '1hora'  => "🔔 Em 1 hora ({$horario}) — {$cliente}",
            default  => "📅 Agendamento — {$data} {$horario}",
        };

        $mensagem = "{$cliente}{$veiculo}"
            . ($ag->detalhes ? " · {$ag->detalhes}" : '');

        $usuarios = $this->usuariosDaEmpresa($ag->empresa_id);
        $criou    = false;

        foreach ($usuarios as $usuario) {
            // Verifica se já existe notificação não lida para esse agendamento/tipo
            $jaExiste = Notificacao::where('usuario_id', $usuario->id)
                ->where('tipo', 'agendamento')
                ->where('lida', false)
                ->where('mensagem', 'like', "%ag:{$ag->id}:{$tipo}%")
                ->exists();

            if ($jaExiste) continue;

            Notificacao::create([
                'empresa_id' => $ag->empresa_id,
                'usuario_id' => $usuario->id,
                'tipo'       => 'agendamento',
                'titulo'     => $titulo,
                'mensagem'   => $mensagem . " [ag:{$ag->id}:{$tipo}]", // chave oculta anti-duplicata
                'link'       => route('agendamentos.index') . '#ag-' . $ag->id,
            ]);

            $criou = true;
        }

        return $criou;
    }

    /**
     * Notifica especificamente o técnico quando o horário do agendamento chegou.
     */
    private function notificarTecnico(Agendamento $ag): bool
    {
        if (!$ag->tecnico_id) return false;

        $usuario = Usuario::where('status', 'ativo')
            ->whereHas('tecnico', fn($q) => $q->where('id', $ag->tecnico_id))
            ->first();

        if (!$usuario) return false;

        $horario = substr($ag->horario, 0, 5);
        $cliente = $ag->cliente?->nome_completo ?? 'Sem cliente';

        // Evita duplicar
        $jaExiste = Notificacao::where('usuario_id', $usuario->id)
            ->where('tipo', 'agendamento')
            ->where('lida', false)
            ->where('mensagem', 'like', "%ag:{$ag->id}:inicio%")
            ->exists();

        if ($jaExiste) return false;

        Notificacao::create([
            'empresa_id' => $ag->empresa_id,
            'usuario_id' => $usuario->id,
            'tipo'       => 'agendamento',
            'titulo'     => "🔧 Agendamento agora ({$horario}) — {$cliente}",
            'mensagem'   => ($ag->detalhes ?? 'Serviço agendado') . " [ag:{$ag->id}:inicio]",
            'link'       => route('agendamentos.index') . '#ag-' . $ag->id,
        ]);

        return true;
    }

    private function usuariosDaEmpresa(int $empresaId): \Illuminate\Support\Collection
    {
        return Usuario::where('status', 'ativo')
            ->whereHas('empresas', fn($q) => $q->where('empresa.id', $empresaId))
            ->get();
    }
}
