<?php

namespace App\Http\Controllers\Agendamento;

use App\Http\Controllers\Controller;
use App\Models\Agendamento;
use App\Models\Cliente;
use App\Models\Veiculo;
use App\Models\Tecnico;
use App\Models\Empresa;
use App\Models\Notificacao;
use App\Models\Usuario;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

class AgendamentoController extends Controller
{
    public function index(Request $request)
    {
        $empresaId = $this->empresaId();

        $query = Agendamento::with(['cliente', 'veiculo', 'tecnico'])
            ->where('empresa_id', $empresaId)
            ->orderBy('data_agendada')
            ->orderBy('horario');

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        if ($busca = $request->busca) {
            $query->where(function ($q) use ($busca) {
                $q->whereHas('cliente', fn($c) =>
                    $c->where('nome_completo', 'like', "%{$busca}%")
                      ->orWhere('razao_social', 'like', "%{$busca}%")
                )
                ->orWhereHas('veiculo', fn($v) =>
                    $v->where('placa', 'like', "%{$busca}%")
                );
            });
        }

        if ($request->filled('tecnico_id')) {
            $query->where('tecnico_id', $request->tecnico_id);
        }

        // Filtros de período
        match($request->periodo) {
            'hoje'   => $query->whereDate('data_agendada', today()),
            'semana' => $query->whereBetween('data_agendada', [now()->startOfWeek(), now()->endOfWeek()]),
            'mes'    => $query->whereMonth('data_agendada', now()->month)->whereYear('data_agendada', now()->year),
            default  => null,
        };

        $agendamentos = $query->paginate(15)->withQueryString();
        $tecnicos     = Tecnico::where('empresa_id', $empresaId)->where('status', 'ativo')->orderBy('nome_completo')->get();
        $empresas     = Empresa::where('status', 'ativo')->orderBy('razao_social')->get();

        // Totais
        $totais = Agendamento::where('empresa_id', $empresaId)
            ->selectRaw('status, COUNT(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        // Próximos 3 dias (para alertas)
        $proximosDias = Agendamento::where('empresa_id', $empresaId)
            ->where('status', 'agendado')
            ->whereBetween('data_agendada', [today(), today()->addDays(3)])
            ->with(['cliente', 'veiculo', 'tecnico'])
            ->orderBy('data_agendada')->orderBy('horario')
            ->get();

        return view('agendamentos.index', compact(
            'agendamentos', 'tecnicos', 'empresas', 'totais', 'proximosDias'
        ));
    }

    public function store(Request $request)
    {
        $request->validate([
            'cliente_id'    => ['required', 'exists:cliente,id'],
            'veiculo_id'    => ['nullable', 'exists:veiculo,id'],
            'tecnico_id'    => ['nullable', 'exists:tecnico,id'],
            'data_agendada' => ['required', 'date'],
            'horario'       => ['required', 'date_format:H:i'],
            'detalhes'      => ['nullable', 'string', 'max:1000'],
        ]);

        $empresaId   = $this->empresaId();
        $agendamento = Agendamento::create([
            'empresa_id'    => $empresaId,
            'cliente_id'    => $request->cliente_id,
            'veiculo_id'    => $request->veiculo_id,
            'tecnico_id'    => $request->tecnico_id,
            'data_agendada' => $request->data_agendada,
            'horario'       => $request->horario,
            'detalhes'      => $request->detalhes,
            'status'        => 'agendado',
        ]);

        // Cria notificação para todos os usuários da empresa
        $this->notificarCriacao($agendamento);

        return $this->jsonSucesso('Agendamento criado com sucesso!', [
            'id' => $agendamento->id,
        ], 201);
    }

    public function show(Agendamento $agendamento)
    {
        $this->autorizarEmpresa($agendamento->empresa_id);
        $agendamento->load(['cliente', 'veiculo', 'tecnico', 'empresa']);

        return $this->jsonSucesso('Agendamento carregado.', [
            'id'            => $agendamento->id,
            'cliente_id'    => $agendamento->cliente_id,
            'veiculo_id'    => $agendamento->veiculo_id,
            'tecnico_id'    => $agendamento->tecnico_id,
            'data_agendada' => $agendamento->data_agendada->format('Y-m-d'),
            'horario'       => substr($agendamento->horario, 0, 5),
            'detalhes'      => $agendamento->detalhes,
            'status'        => $agendamento->status,
            'cliente'       => $agendamento->cliente ? [
                'id'       => $agendamento->cliente->id,
                'nome'     => $agendamento->cliente->nome_completo ?? $agendamento->cliente->razao_social,
                'whatsapp' => $agendamento->cliente->whatsapp,
            ] : null,
            'veiculo'       => $agendamento->veiculo ? [
                'id'    => $agendamento->veiculo->id,
                'texto' => "{$agendamento->veiculo->placa} — {$agendamento->veiculo->marca} {$agendamento->veiculo->modelo}",
            ] : null,
        ]);
    }

    public function update(Request $request, Agendamento $agendamento)
    {
        $this->autorizarEmpresa($agendamento->empresa_id);

        $request->validate([
            'cliente_id'    => ['required', 'exists:cliente,id'],
            'veiculo_id'    => ['nullable', 'exists:veiculo,id'],
            'tecnico_id'    => ['nullable', 'exists:tecnico,id'],
            'data_agendada' => ['required', 'date'],
            'horario'       => ['required', 'date_format:H:i'],
            'detalhes'      => ['nullable', 'string', 'max:1000'],
        ]);

        $agendamento->update([
            'cliente_id'    => $request->cliente_id,
            'veiculo_id'    => $request->veiculo_id,
            'tecnico_id'    => $request->tecnico_id,
            'data_agendada' => $request->data_agendada,
            'horario'       => $request->horario,
            'detalhes'      => $request->detalhes,
        ]);

        return $this->jsonSucesso('Agendamento atualizado com sucesso!');
    }

    public function concluir(Agendamento $agendamento)
    {
        $this->autorizarEmpresa($agendamento->empresa_id);

        $agendamento->update(['status' => 'concluido']);

        // Limpa notificações pendentes desse agendamento
        Notificacao::where('link', 'like', "%agendamentos%{$agendamento->id}%")
            ->where('lida', false)
            ->update(['lida' => true, 'lida_em' => now()]);

        return $this->jsonSucesso('Agendamento marcado como concluído!');
    }

    public function cancelar(Request $request, Agendamento $agendamento)
    {
        $this->autorizarEmpresa($agendamento->empresa_id);

        $request->validate([
            'motivo' => ['nullable', 'string', 'max:300'],
        ]);

        $agendamento->update([
            'status'              => 'cancelado',
            'motivo_cancelamento' => $request->motivo,
        ]);

        return $this->jsonSucesso('Agendamento cancelado.');
    }

    public function lembreteCliente(Agendamento $agendamento)
    {
        $this->autorizarEmpresa($agendamento->empresa_id);

        $agendamento->load(['cliente', 'veiculo', 'empresa']);

        $cliente = $agendamento->cliente;
        $empresa = $agendamento->empresa;

        if (!$cliente?->whatsapp) {
            return $this->jsonErro('Cliente não possui WhatsApp cadastrado.');
        }

        $data    = Carbon::parse($agendamento->data_agendada)->format('d/m/Y');
        $horario = substr($agendamento->horario, 0, 5);

        $mensagem = "Olá *{$cliente->nome_completo}*! 👋\n\n"
            . "Este é um lembrete do seu agendamento em *{$empresa->nome_fantasia}*:\n\n"
            . "📅 *Data:* {$data}\n"
            . "🕐 *Horário:* {$horario}\n"
            . ($agendamento->veiculo ? "🚗 *Veículo:* {$agendamento->veiculo->marca} {$agendamento->veiculo->modelo} ({$agendamento->veiculo->placa})\n" : '')
            . ($agendamento->detalhes ? "\n📋 *Serviço:* {$agendamento->detalhes}\n" : '')
            . "\n_Qualquer dúvida, estamos à disposição. Até lá! 😊_";

        $enviado = \App\Http\Controllers\Configuracoes\WhatsAppConfigController::enviar(
            $agendamento->empresa_id,
            $cliente->whatsapp,
            $mensagem
        );

        return $enviado
            ? $this->jsonSucesso('Lembrete enviado ao cliente!')
            : $this->jsonErro('Falha ao enviar WhatsApp. Verifique a configuração.');
    }

    public function lembreteTecnico(Agendamento $agendamento)
    {
        $this->autorizarEmpresa($agendamento->empresa_id);

        $agendamento->load(['cliente', 'veiculo', 'tecnico', 'empresa']);

        $tecnico = $agendamento->tecnico;
        $cliente = $agendamento->cliente;

        if (!$tecnico?->whatsapp) {
            return $this->jsonErro('Técnico não possui WhatsApp cadastrado.');
        }

        $data    = Carbon::parse($agendamento->data_agendada)->format('d/m/Y');
        $horario = substr($agendamento->horario, 0, 5);

        $mensagem = "Olá *{$tecnico->nome_completo}*! 🔧\n\n"
            . "Lembrete de agendamento:\n\n"
            . "📅 *Data:* {$data} às {$horario}\n"
            . "👤 *Cliente:* " . ($cliente?->nome_completo ?? 'Sem cliente') . "\n"
            . ($agendamento->veiculo ? "🚗 *Veículo:* {$agendamento->veiculo->marca} {$agendamento->veiculo->modelo} ({$agendamento->veiculo->placa})\n" : '')
            . ($agendamento->detalhes ? "\n📋 *Serviço:* {$agendamento->detalhes}" : '');

        $enviado = \App\Http\Controllers\Configuracoes\WhatsAppConfigController::enviar(
            $agendamento->empresa_id,
            $tecnico->whatsapp,
            $mensagem
        );

        // Também notifica no sino do técnico
        $this->notificarTecnicoSino($agendamento);

        return $enviado
            ? $this->jsonSucesso('Lembrete enviado ao técnico!')
            : $this->jsonSucesso('Notificação enviada ao técnico no sistema.');
    }

    // ── Processamento de lembretes automáticos (chamado via scheduler) ────────

    public function processarLembretesAutomaticos(): void
    {
        // Agendamentos de amanhã → notifica hoje às 18h
        $amanha = Agendamento::where('status', 'agendado')
            ->whereDate('data_agendada', tomorrow())
            ->with(['cliente', 'veiculo', 'tecnico', 'empresa'])
            ->get();

        foreach ($amanha as $ag) {
            $this->notificarLembrete($ag, 'amanha');
        }

        // Agendamentos daqui a 1 hora → notifica
        $em1hora = Agendamento::where('status', 'agendado')
            ->whereDate('data_agendada', today())
            ->whereTime('horario', '>=', now()->format('H:i'))
            ->whereTime('horario', '<=', now()->addHour()->format('H:i'))
            ->with(['cliente', 'veiculo', 'tecnico'])
            ->get();

        foreach ($em1hora as $ag) {
            $this->notificarLembrete($ag, '1hora');
        }
    }

    // ── Helpers privados ──────────────────────────────────────────────────────

    private function notificarCriacao(Agendamento $agendamento): void
    {
        try {
            $agendamento->load(['cliente', 'veiculo', 'tecnico']);
            $data    = Carbon::parse($agendamento->data_agendada)->format('d/m/Y');
            $horario = substr($agendamento->horario, 0, 5);
            $cliente = $agendamento->cliente?->nome_completo ?? 'Sem cliente';
            $veiculo = $agendamento->veiculo ? " — {$agendamento->veiculo->placa}" : '';

            $usuarios = $this->usuariosDaEmpresa($agendamento->empresa_id);

            foreach ($usuarios as $usuario) {
                Notificacao::create([
                    'empresa_id' => $agendamento->empresa_id,
                    'usuario_id' => $usuario->id,
                    'tipo'       => 'agendamento',
                    'titulo'     => "Novo agendamento — {$data} {$horario}",
                    'mensagem'   => "{$cliente}{$veiculo}" . ($agendamento->detalhes ? " — {$agendamento->detalhes}" : ''),
                    'link'       => route('agendamentos.index', ['data' => $agendamento->data_agendada]),
                ]);
            }
        } catch (\Exception $e) {}
    }

    private function notificarLembrete(Agendamento $agendamento, string $tipo): void
    {
        try {
            $data    = Carbon::parse($agendamento->data_agendada)->format('d/m/Y');
            $horario = substr($agendamento->horario, 0, 5);
            $cliente = $agendamento->cliente?->nome_completo ?? 'Sem cliente';

            $titulo = match($tipo) {
                'amanha' => "⏰ Amanhã {$horario} — {$cliente}",
                '1hora'  => "🔔 Em 1h ({$horario}) — {$cliente}",
                default  => "📅 Lembrete — {$data} {$horario}",
            };

            $usuarios = $this->usuariosDaEmpresa($agendamento->empresa_id);

            foreach ($usuarios as $usuario) {
                // Evita duplicar notificações
                $jaExiste = Notificacao::where('usuario_id', $usuario->id)
                    ->where('tipo', 'agendamento')
                    ->where('lida', false)
                    ->where('link', 'like', "%{$agendamento->id}%")
                    ->exists();

                if ($jaExiste) continue;

                Notificacao::create([
                    'empresa_id' => $agendamento->empresa_id,
                    'usuario_id' => $usuario->id,
                    'tipo'       => 'agendamento',
                    'titulo'     => $titulo,
                    'mensagem'   => $agendamento->detalhes ?? 'Agendamento próximo.',
                    'link'       => route('agendamentos.index', ['data' => $agendamento->data_agendada]) . "#{$agendamento->id}",
                ]);
            }
        } catch (\Exception $e) {}
    }

    private function notificarTecnicoSino(Agendamento $agendamento): void
    {
        try {
            if (!$agendamento->tecnico_id) return;

            $usuario = Usuario::where('status', 'ativo')
                ->whereHas('tecnico', fn($q) => $q->where('id', $agendamento->tecnico_id))
                ->first();

            if (!$usuario) return;

            $data    = Carbon::parse($agendamento->data_agendada)->format('d/m/Y');
            $horario = substr($agendamento->horario, 0, 5);

            Notificacao::create([
                'empresa_id' => $agendamento->empresa_id,
                'usuario_id' => $usuario->id,
                'tipo'       => 'agendamento',
                'titulo'     => "⏰ Lembrete de agendamento — {$data} às {$horario}",
                'mensagem'   => ($agendamento->cliente?->nome_completo ?? '') . ($agendamento->detalhes ? " — {$agendamento->detalhes}" : ''),
                'link'       => route('agendamentos.index'),
            ]);
        } catch (\Exception $e) {}
    }

    private function usuariosDaEmpresa(int $empresaId): \Illuminate\Support\Collection
    {
        return Usuario::where('status', 'ativo')
            ->whereHas('empresas', fn($q) => $q->where('empresa.id', $empresaId))
            ->get();
    }

    private function autorizarEmpresa(int $empresaId): void
    {
        if ($empresaId !== $this->empresaId()) abort(403);
    }
}
