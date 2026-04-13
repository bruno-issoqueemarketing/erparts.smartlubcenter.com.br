<?php

namespace App\Http\Controllers\Financeiro;

use App\Http\Controllers\Controller;
use App\Models\Financeiro;
use App\Models\PlanoConta;
use App\Models\ContaBancaria;
use App\Models\FormaPagamento;
use App\Models\Fornecedor;
use Illuminate\Http\Request;

// =============================================================================
// Contas a Pagar
// =============================================================================

class ContasPagarController extends Controller
{
    public function index(Request $request)
    {
        $query = Financeiro::pagar()
            ->with(['fornecedor', 'planoConta', 'contaBancaria'])
            ->orderBy('data_vencimento');

        $this->aplicarFiltros($query, $request);

        $contas    = $query->paginate(15)->withQueryString();
        $totais    = $this->calcularTotais(clone $query);
        $fornecedores = Fornecedor::ativos()->orderBy('razao_social')->get();
        $planos    = PlanoConta::despesas()->ativos()->orderBy('nome')->get();

        return view('financeiro.contas-pagar.index', compact('contas', 'totais', 'fornecedores', 'planos'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'fornecedor_id'     => ['nullable', 'exists:fornecedor,id'],
            'plano_conta_id'    => ['nullable', 'exists:plano_conta,id'],
            'conta_bancaria_id' => ['nullable', 'exists:conta_bancaria,id'],
            'descricao'         => ['required', 'string', 'max:200'],
            'valor'             => ['required', 'numeric', 'min:0.01'],
            'total_parcelas'    => ['required', 'integer', 'min:1', 'max:48'],
            'data_vencimento'   => ['required', 'date'],
        ]);

        $valorParcela = round($request->valor / $request->total_parcelas, 2);

        for ($i = 1; $i <= $request->total_parcelas; $i++) {
            $valor = $i === $request->total_parcelas
                ? $request->valor - $valorParcela * ($request->total_parcelas - 1)
                : $valorParcela;

            Financeiro::create([
                'empresa_id'        => $this->empresaId(),
                'tipo'              => 'pagar',
                'origem'            => 'manual',
                'fornecedor_id'     => $request->fornecedor_id,
                'plano_conta_id'    => $request->plano_conta_id,
                'conta_bancaria_id' => $request->conta_bancaria_id,
                'descricao'         => $request->descricao,
                'valor'             => $valor,
                'parcela_atual'     => $i,
                'total_parcelas'    => $request->total_parcelas,
                'data_emissao'      => today(),
                'data_vencimento'   => \Carbon\Carbon::parse($request->data_vencimento)->addMonths($i - 1),
                'status'            => 'aberto',
            ]);
        }

        return $this->jsonSucesso('Conta a pagar lançada com sucesso!');
    }

    public function darBaixa(Request $request, Financeiro $financeiro)
    {
        $request->validate([
            'data_pagamento'    => ['required', 'date'],
            'conta_bancaria_id' => ['nullable', 'exists:conta_bancaria,id'],
        ]);

        $financeiro->darBaixa($request->data_pagamento, $request->forma_pagamento_id);

        if ($request->conta_bancaria_id) {
            $financeiro->update(['conta_bancaria_id' => $request->conta_bancaria_id]);
        }

        return $this->jsonSucesso('Baixa realizada com sucesso!');
    }

    private function aplicarFiltros($query, Request $request): void
    {
        match ($request->filtro) {
            'hoje'    => $query->hoje(),
            'amanha'  => $query->amanha(),
            'semana'  => $query->semana(),
            'mes'     => $query->mes(),
            'vencidos'=> $query->vencidos(),
            default   => null,
        };

        if ($request->filled('status'))       $query->where('status', $request->status);
        if ($request->filled('fornecedor_id'))$query->where('fornecedor_id', $request->fornecedor_id);
        if ($request->filled('data_inicio') && $request->filled('data_fim')) {
            $query->periodo($request->data_inicio, $request->data_fim);
        }
    }

    private function calcularTotais($query): array
    {
        return [
            'aberto' => (clone $query)->abertos()->sum('valor'),
            'pago'   => (clone $query)->pagos()->sum('valor'),
            'total'  => $query->sum('valor'),
        ];
    }
}


// =============================================================================
// Contas a Receber
// =============================================================================

class ContasReceberController extends Controller
{
    public function index(Request $request)
    {
        $query = Financeiro::receber()
            ->with(['cliente', 'planoConta'])
            ->orderBy('data_vencimento');

        if ($request->filtro === 'hoje')    $query->hoje();
        if ($request->filtro === 'semana')  $query->semana();
        if ($request->filtro === 'mes')     $query->mes();
        if ($request->filtro === 'vencidos')$query->vencidos();
        if ($request->filled('status'))     $query->where('status', $request->status);
        if ($request->filled('cliente_id')) $query->where('cliente_id', $request->cliente_id);

        $contas = $query->paginate(15)->withQueryString();

        return view('financeiro.contas-receber.index', compact('contas'));
    }

    public function darBaixa(Request $request, Financeiro $financeiro)
    {
        $request->validate(['data_pagamento' => ['required', 'date']]);
        $financeiro->darBaixa($request->data_pagamento);
        return $this->jsonSucesso('Baixa registrada com sucesso!');
    }

    public function enviarLembrete(Request $request, Financeiro $financeiro)
    {
        $request->validate(['canal' => ['required', 'in:email,whatsapp']]);

        if (! $financeiro->cliente_id) {
            return $this->jsonErro('Esta conta não possui cliente vinculado.');
        }

        $cliente  = $financeiro->cliente;
        $mensagem = "Olá {$cliente->nome_exibicao}!\n\n";
        $mensagem .= "Lembramos que você possui uma conta em aberto:\n";
        $mensagem .= "Valor: R$ " . number_format($financeiro->valor, 2, ',', '.') . "\n";
        $mensagem .= "Vencimento: " . $financeiro->data_vencimento->format('d/m/Y') . "\n\n";
        $mensagem .= "Entre em contato para regularizar.";

        if ($request->canal === 'whatsapp') {
            $ws = new \App\Services\WhatsAppService();
            $ws->enviar($financeiro->empresa_id, $cliente->whatsapp_principal, $mensagem);
        } else {
            $email = new \App\Services\EmailService();
            $email->enviarLembreteCobranca($financeiro, $cliente);
        }

        return $this->jsonSucesso('Lembrete enviado com sucesso!');
    }
}
