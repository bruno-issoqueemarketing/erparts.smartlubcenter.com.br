<?php

namespace App\Http\Controllers\FrenteCaixa;

use App\Http\Controllers\Controller;
use App\Models\Financeiro;
use App\Models\OrdemServico;
use App\Models\Pdv;
use App\Models\PdvPagamento;
use App\Models\FormasPagamento;
use App\Models\ContaBancaria;
use App\Models\Empresa;
use App\Models\StatusOs;
use App\Models\Notificacao;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;

class FrenteCaixaController extends Controller
{
    // ── Listagem principal ────────────────────────────────────────────────────

    public function index(Request $request)
    {
        $empresaId = $this->empresaId();

        // ── Vendas (PDV) com pagamento em aberto ──────────────────────────────
        $queryPdv = Pdv::with(['cliente', 'pagamentos', 'empresa'])
            ->where('empresa_id', $empresaId)
            ->where('status', '!=', 'cancelado')
            ->whereHas('financeiros', fn($q) => $q->where('status', 'aberto')->where('tipo', 'receber'))
            ->orderBy('created_at', 'desc');

        // ── OS enviadas ao caixa ──────────────────────────────────────────────
        $queryOs = OrdemServico::with(['cliente', 'veiculo', 'tecnico', 'statusOs', 'empresa'])
            ->where('empresa_id', $empresaId)
            ->where('no_caixa', true)
            ->orderBy('enviada_ao_caixa_em', 'desc');

        // Filtros
        if ($request->filled('busca')) {
            $busca = $request->busca;
            $queryPdv->where(function ($q) use ($busca) {
                $q->where('numero', 'like', "%{$busca}%")
                  ->orWhereHas('cliente', fn($c) => $c->where('nome_completo', 'like', "%{$busca}%")
                                                       ->orWhere('razao_social', 'like', "%{$busca}%"));
            });
            $queryOs->where(function ($q) use ($busca) {
                $q->where('numero', 'like', "%{$busca}%")
                  ->orWhereHas('cliente', fn($c) => $c->where('nome_completo', 'like', "%{$busca}%")
                                                       ->orWhere('razao_social', 'like', "%{$busca}%"))
                  ->orWhereHas('veiculo', fn($v) => $v->where('placa', 'like', "%{$busca}%"));
            });
        }

        if ($request->filled('tipo')) {
            if ($request->tipo === 'pdv') $queryOs = $queryOs->whereRaw('1=0');
            if ($request->tipo === 'os')  $queryPdv = $queryPdv->whereRaw('1=0');
        }

        if ($request->filled('periodo')) {
            match($request->periodo) {
                'hoje'   => [$queryPdv->whereDate('created_at', today()), $queryOs->whereDate('created_at', today())],
                'semana' => [$queryPdv->whereBetween('created_at', [now()->startOfWeek(), now()->endOfWeek()]),
                             $queryOs->whereBetween('created_at', [now()->startOfWeek(), now()->endOfWeek()])],
                'mes'    => [$queryPdv->whereMonth('created_at', now()->month), $queryOs->whereMonth('created_at', now()->month)],
                default  => null,
            };
        }

        $pdvs    = $queryPdv->get();
        $ordens  = $queryOs->get();

        // Une e ordena por data
        $itens = collect()
            ->merge($pdvs->map(fn($p) => $this->formatarPdv($p)))
            ->merge($ordens->map(fn($o) => $this->formatarOs($o)))
            ->sortByDesc('created_at')
            ->values();

        // Stats do caixa
        $stats = $this->calcularStats($empresaId);

        $formasPagamento = \App\Models\FormaPagamento::where('empresa_id', $empresaId)
            ->where('ativo', true)->get();
        $contasBancarias = ContaBancaria::where('empresa_id', $empresaId)
            ->where('ativo', true)->get();

        return view('frente-caixa.index', compact('itens', 'stats', 'formasPagamento', 'contasBancarias'));
    }

    // ── Dar baixa em pagamento ────────────────────────────────────────────────

    public function darBaixa(Request $request)
    {
        $request->validate([
            'origem'            => ['required', 'in:os,pdv'],
            'origem_id'         => ['required', 'integer'],
            'forma_pagamento_id'=> ['nullable', 'exists:forma_pagamento,id'],
            'conta_bancaria_id' => ['nullable', 'exists:conta_bancaria,id'],
            'valor'             => ['nullable', 'numeric', 'min:0.01'],
            'data_pagamento'    => ['nullable', 'date'],
            'observacoes'       => ['nullable', 'string', 'max:300'],
        ]);

        $empresaId = $this->empresaId();
        $dataPgto  = $request->data_pagamento ?? today()->format('Y-m-d');

        DB::beginTransaction();
        try {
            $financeiros = Financeiro::where('empresa_id', $empresaId)
                ->where('origem', $request->origem)
                ->where('origem_id', $request->origem_id)
                ->where('status', 'aberto')
                ->where('tipo', 'receber')
                ->get();

            if ($financeiros->isEmpty()) {
                return $this->jsonErro('Nenhum título em aberto encontrado para esta venda.');
            }

            foreach ($financeiros as $fin) {
                $fin->update([
                    'status'             => 'pago',
                    'data_pagamento'     => $dataPgto,
                    'forma_pagamento_id' => $request->forma_pagamento_id,
                    'conta_bancaria_id'  => $request->conta_bancaria_id,
                    'observacoes'        => $request->observacoes,
                ]);
            }

            // Atualiza status da OS/PDV conforme o caso
            if ($request->origem === 'pdv') {
                Pdv::where('id', $request->origem_id)
                   ->where('empresa_id', $empresaId)
                   ->update(['status' => 'finalizado']);
            } elseif ($request->origem === 'os') {
                $statusPago = StatusOs::where('nome', 'like', '%Concluída%')
                    ->orWhere('nome', 'like', '%Pago%')
                    ->first();
                OrdemServico::where('id', $request->origem_id)
                    ->where('empresa_id', $empresaId)
                    ->update(array_filter([
                        'no_caixa'     => false,
                        'status_os_id' => $statusPago?->id,
                    ], fn($v) => $v !== null));
            }

            DB::commit();

            // WhatsApp: comprovante de pagamento
            $this->enviarComprovante($request->origem, $request->origem_id, $empresaId);

            $total = $financeiros->sum('valor');
            return $this->jsonSucesso(
                'Baixa realizada com sucesso! Total: R$ ' . number_format($total, 2, ',', '.'),
                ['total' => $total]
            );

        } catch (\Exception $e) {
            DB::rollBack();
            return $this->jsonErro('Erro ao dar baixa: ' . $e->getMessage());
        }
    }

    // ── Baixa parcial ─────────────────────────────────────────────────────────

    public function baixaParcial(Request $request)
    {
        $request->validate([
            'financeiro_id'      => ['required', 'exists:financeiro,id'],
            'valor'              => ['required', 'numeric', 'min:0.01'],
            'forma_pagamento_id' => ['nullable', 'exists:forma_pagamento,id'],
            'conta_bancaria_id'  => ['nullable', 'exists:conta_bancaria,id'],
        ]);

        $financeiro = Financeiro::where('id', $request->financeiro_id)
            ->where('empresa_id', $this->empresaId())
            ->where('status', 'aberto')
            ->firstOrFail();

        $valorPago  = (float) $request->valor;
        $restante   = $financeiro->valor - $valorPago;

        DB::beginTransaction();
        try {
            if ($restante <= 0.01) {
                // Quitação total
                $financeiro->update([
                    'status'             => 'pago',
                    'data_pagamento'     => today(),
                    'forma_pagamento_id' => $request->forma_pagamento_id,
                    'conta_bancaria_id'  => $request->conta_bancaria_id,
                ]);
            } else {
                // Quitação parcial: dá baixa no atual e cria novo para o restante
                $financeiro->update([
                    'status'             => 'pago',
                    'valor'              => $valorPago,
                    'data_pagamento'     => today(),
                    'forma_pagamento_id' => $request->forma_pagamento_id,
                    'conta_bancaria_id'  => $request->conta_bancaria_id,
                    'observacoes'        => 'Pagamento parcial — restante gerado em novo título.',
                ]);

                // Novo título para o restante
                Financeiro::create([
                    'empresa_id'      => $financeiro->empresa_id,
                    'tipo'            => 'receber',
                    'origem'          => $financeiro->origem,
                    'origem_id'       => $financeiro->origem_id,
                    'cliente_id'      => $financeiro->cliente_id,
                    'descricao'       => $financeiro->descricao . ' (restante)',
                    'valor'           => $restante,
                    'parcela_atual'   => $financeiro->parcela_atual + 1,
                    'total_parcelas'  => $financeiro->total_parcelas + 1,
                    'data_emissao'    => today(),
                    'data_vencimento' => today()->addDays(7),
                    'status'          => 'aberto',
                ]);
            }

            DB::commit();
            return $this->jsonSucesso(
                $restante <= 0.01
                    ? 'Título quitado com sucesso!'
                    : "Pagamento de R$ " . number_format($valorPago, 2, ',', '.') . " registrado. Restante: R$ " . number_format($restante, 2, ',', '.') . " gerado como novo título."
            );
        } catch (\Exception $e) {
            DB::rollBack();
            return $this->jsonErro('Erro: ' . $e->getMessage());
        }
    }

    // ── Detalhes financeiros de uma venda ─────────────────────────────────────

    public function detalhesFinanceiro(Request $request)
    {
        $request->validate([
            'origem'    => ['required', 'in:os,pdv'],
            'origem_id' => ['required', 'integer'],
        ]);

        $empresaId  = $this->empresaId();
        $financeiros = Financeiro::where('empresa_id', $empresaId)
            ->where('origem', $request->origem)
            ->where('origem_id', $request->origem_id)
            ->where('tipo', 'receber')
            ->with(['formaPagamento', 'contaBancaria'])
            ->orderBy('parcela_atual')
            ->get();

        return $this->jsonSucesso('Financeiro carregado.', [
            'titulos' => $financeiros->map(fn($f) => [
                'id'               => $f->id,
                'descricao'        => $f->descricao,
                'valor'            => $f->valor,
                'parcela'          => "{$f->parcela_atual}/{$f->total_parcelas}",
                'vencimento'       => $f->data_vencimento->format('d/m/Y'),
                'pagamento'        => $f->data_pagamento?->format('d/m/Y'),
                'status'           => $f->status,
                'forma_pagamento'  => $f->formaPagamento?->nome,
                'conta_bancaria'   => $f->contaBancaria?->descricao,
                'vencido'          => $f->data_vencimento->isPast() && $f->status === 'aberto',
            ]),
            'total_aberto' => $financeiros->where('status', 'aberto')->sum('valor'),
            'total_pago'   => $financeiros->where('status', 'pago')->sum('valor'),
        ]);
    }

    // ── Gerar recibo (HTML para impressão) ────────────────────────────────────

    public function recibo(Request $request)
    {
        $request->validate([
            'origem'    => ['required', 'in:os,pdv'],
            'origem_id' => ['required', 'integer'],
        ]);

        $empresaId = $this->empresaId();

        if ($request->origem === 'pdv') {
            $venda = Pdv::with(['cliente', 'empresa', 'produtos.produto', 'avulsos', 'pagamentos'])
                ->where('empresa_id', $empresaId)->findOrFail($request->origem_id);
            return view('frente-caixa.recibo-pdv', compact('venda'));
        } else {
            $os = OrdemServico::with(['cliente', 'veiculo', 'tecnico', 'empresa', 'statusOs',
                'produtos.produto', 'servicos.servico', 'avulsos'])
                ->where('empresa_id', $empresaId)->findOrFail($request->origem_id);
            return view('frente-caixa.recibo-os', compact('os'));
        }
    }

    // ── Resumo do caixa do dia ────────────────────────────────────────────────

    public function resumoCaixa(Request $request)
    {
        $empresaId = $this->empresaId();
        $data      = $request->data ?? today()->format('Y-m-d');

        $recebimentos = Financeiro::where('empresa_id', $empresaId)
            ->where('tipo', 'receber')
            ->whereDate('data_pagamento', $data)
            ->where('status', 'pago')
            ->with(['formaPagamento'])
            ->get();

        $porForma = $recebimentos->groupBy('forma_pagamento_id')
            ->map(fn($grupo) => [
                'nome'  => $grupo->first()->formaPagamento?->nome ?? 'Sem forma',
                'total' => $grupo->sum('valor'),
                'qtd'   => $grupo->count(),
            ])
            ->values();

        return $this->jsonSucesso('Resumo carregado.', [
            'data'         => Carbon::parse($data)->format('d/m/Y'),
            'total'        => $recebimentos->sum('valor'),
            'total_itens'  => $recebimentos->count(),
            'por_forma'    => $porForma,
        ]);
    }

    // ── Enviar cobrança via WhatsApp ──────────────────────────────────────────

    public function cobrarWhatsapp(Request $request)
    {
        $request->validate([
            'origem'    => ['required', 'in:os,pdv'],
            'origem_id' => ['required', 'integer'],
        ]);

        $empresaId = $this->empresaId();
        $total = Financeiro::where('empresa_id', $empresaId)
            ->where('origem', $request->origem)
            ->where('origem_id', $request->origem_id)
            ->where('status', 'aberto')
            ->sum('valor');

        if (!$total) return $this->jsonErro('Sem títulos em aberto para esta venda.');

        // Busca cliente e empresa
        $origem  = $request->origem === 'pdv'
            ? Pdv::with(['cliente','empresa'])->find($request->origem_id)
            : OrdemServico::with(['cliente','empresa'])->find($request->origem_id);

        $cliente = $origem?->cliente;
        $empresa = $origem?->empresa;

        if (!$cliente?->whatsapp) return $this->jsonErro('Cliente sem WhatsApp cadastrado.');

        $numero  = $request->origem === 'pdv' ? $origem->numero : $origem->numero;
        $tipo    = $request->origem === 'pdv' ? 'Venda PDV' : 'Ordem de Serviço';

        $msg = "Olá *{$cliente->nome_completo}*! 😊\n\n"
             . "Lembramos que você possui um título em aberto com *{$empresa->nome_fantasia}*:\n\n"
             . "📋 *{$tipo}:* #{$numero}\n"
             . "💰 *Valor em aberto: R$ " . number_format($total, 2, ',', '.') . "*\n\n"
             . "Por favor, entre em contato conosco para regularização. 🙏\n"
             . "_Obrigado pela preferência!_";

        $enviado = \App\Http\Controllers\Configuracoes\WhatsAppConfigController::enviar(
            $empresaId, $cliente->whatsapp, $msg
        );

        return $enviado
            ? $this->jsonSucesso('Mensagem de cobrança enviada via WhatsApp!')
            : $this->jsonErro('Falha ao enviar WhatsApp. Verifique as configurações.');
    }

    // ── Cancelar venda ────────────────────────────────────────────────────────

    public function cancelar(Request $request)
    {
        $request->validate([
            'origem'    => ['required', 'in:os,pdv'],
            'origem_id' => ['required', 'integer'],
            'motivo'    => ['required', 'string', 'max:300'],
        ]);

        $empresaId = $this->empresaId();

        DB::beginTransaction();
        try {
            // Cancela títulos financeiros
            Financeiro::where('empresa_id', $empresaId)
                ->where('origem', $request->origem)
                ->where('origem_id', $request->origem_id)
                ->where('status', 'aberto')
                ->update(['status' => 'cancelado', 'observacoes' => 'Cancelado: ' . $request->motivo]);

            if ($request->origem === 'pdv') {
                Pdv::where('id', $request->origem_id)->where('empresa_id', $empresaId)
                   ->update(['status' => 'cancelado']);
            } else {
                $statusCancel = StatusOs::where('nome', 'like', '%Cancelad%')->first();
                if ($statusCancel) {
                    OrdemServico::where('id', $request->origem_id)->where('empresa_id', $empresaId)
                        ->update(['status_os_id' => $statusCancel->id]);
                }
            }

            DB::commit();
            return $this->jsonSucesso('Venda cancelada com sucesso.');
        } catch (\Exception $e) {
            DB::rollBack();
            return $this->jsonErro('Erro ao cancelar: ' . $e->getMessage());
        }
    }

    // ── Devolver OS ao técnico ────────────────────────────────────────────────

    public function devolverAoTecnico(Request $request)
    {
        $request->validate([
            'os_id'  => ['required', 'exists:ordem_servico,id'],
            'motivo' => ['nullable', 'string', 'max:300'],
        ]);

        $empresaId = $this->empresaId();

        $os = OrdemServico::where('id', $request->os_id)
            ->where('empresa_id', $empresaId)
            ->firstOrFail();

        // Status "Em Andamento" — fallback para o primeiro status disponível
        $status = StatusOs::where('nome', 'like', '%Em Andamento%')
            ->orWhere('nome', 'like', '%Andamento%')
            ->first()
            ?? StatusOs::first();

        $obs = $request->motivo
            ? ('Devolvida ao técnico: ' . $request->motivo)
            : 'Devolvida ao técnico pelo caixa.';

        $os->update([
            'no_caixa'     => false,
            'observacoes'  => trim(($os->observacoes ? $os->observacoes . "\n" : '') . $obs),
            'status_os_id' => $status?->id ?? $os->status_os_id,
        ]);

        return $this->jsonSucesso('OS devolvida ao técnico com sucesso.');
    }

    // ── Helpers privados ──────────────────────────────────────────────────────

    private function calcularStats(int $empresaId): array
    {
        $base = Financeiro::where('empresa_id', $empresaId)->where('tipo', 'receber');

        return [
            'total_aberto'    => (clone $base)->where('status', 'aberto')->sum('valor'),
            'total_recebido_hoje' => (clone $base)->where('status', 'pago')->whereDate('data_pagamento', today())->sum('valor'),
            'vencidos'        => (clone $base)->where('status', 'aberto')->where('data_vencimento', '<', today())->count(),
            'a_vencer_hoje'   => (clone $base)->where('status', 'aberto')->whereDate('data_vencimento', today())->sum('valor'),
            'qtd_aberto'      => (clone $base)->where('status', 'aberto')->count(),
        ];
    }

    private function formatarPdv(Pdv $pdv): array
    {
        $financeiros = $pdv->financeiros->where('status', 'aberto')->where('tipo', 'receber');
        return [
            'tipo'          => 'pdv',
            'id'            => $pdv->id,
            'numero'        => $pdv->numero,
            'created_at'    => $pdv->created_at,
            'cliente_nome'  => $pdv->cliente?->nome_completo ?? $pdv->cliente?->razao_social ?? 'Balcão',
            'cliente_wpp'   => $pdv->cliente?->whatsapp,
            'valor_total'   => $pdv->valor_total,
            'valor_aberto'  => $financeiros->sum('valor'),
            'vencimento'    => $financeiros->min('data_vencimento'),
            'vencido'       => $financeiros->filter(fn($f) => Carbon::parse($f->data_vencimento)->isPast())->isNotEmpty(),
            'status'        => $pdv->status,
            'placa'         => null,
            'veiculo'       => null,
        ];
    }

    private function formatarOs(OrdemServico $os): array
    {
        $financeiros = $os->financeiros->where('status', 'aberto')->where('tipo', 'receber');
        return [
            'tipo'          => 'os',
            'id'            => $os->id,
            'numero'        => $os->numero,
            'created_at'    => $os->created_at,
            'cliente_nome'  => $os->cliente?->nome_completo ?? $os->cliente?->razao_social ?? '—',
            'cliente_wpp'   => $os->cliente?->whatsapp,
            'valor_total'   => $os->valor_total,
            'valor_aberto'  => $financeiros->sum('valor'),
            'vencimento'    => $financeiros->min('data_vencimento'),
            'vencido'       => $financeiros->filter(fn($f) => Carbon::parse($f->data_vencimento)->isPast())->isNotEmpty(),
            'status'        => $os->statusOs?->nome,
            'status_cor'    => $os->statusOs?->cor ?? '#9ca3af',
            'placa'         => $os->veiculo?->placa,
            'veiculo'       => $os->veiculo ? "{$os->veiculo->marca} {$os->veiculo->modelo}" : null,
            'tecnico'       => $os->tecnico?->nome_completo,
        ];
    }

    private function enviarComprovante(string $origem, int $origemId, int $empresaId): void
    {
        try {
            $model   = $origem === 'pdv'
                ? Pdv::with(['cliente','empresa'])->find($origemId)
                : OrdemServico::with(['cliente','empresa'])->find($origemId);

            $cliente = $model?->cliente;
            $empresa = $model?->empresa;
            if (!$cliente?->whatsapp || !$empresa) return;

            $numero = $model->numero;
            $total  = $model->valor_total;
            $tipo   = $origem === 'pdv' ? 'Venda' : 'Serviço';

            $msg = "Olá *{$cliente->nome_completo}*! ✅\n\n"
                 . "O pagamento da sua {$tipo} *#{$numero}* foi registrado com sucesso!\n\n"
                 . "💰 *Total: R$ " . number_format($total, 2, ',', '.') . "*\n"
                 . "📅 *Data: " . now()->format('d/m/Y H:i') . "*\n\n"
                 . "_Obrigado por escolher {$empresa->nome_fantasia}! 😊_";

            \App\Http\Controllers\Configuracoes\WhatsAppConfigController::enviar(
                $empresaId, $cliente->whatsapp, $msg
            );
        } catch (\Exception $e) {}
    }
}
