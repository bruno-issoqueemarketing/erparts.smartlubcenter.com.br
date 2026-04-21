<?php

namespace App\Http\Controllers\Financeiro;

use App\Http\Controllers\Controller;
use App\Models\Financeiro;
use App\Models\PlanoConta;
use App\Models\ContaBancaria;
use App\Models\FormaPagamento;
use App\Models\Fornecedor;
use App\Models\Compra;
use App\Models\Cliente;
use App\Models\Empresa;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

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

        $totais       = $this->calcularTotais(clone $query);
        $contas       = $query->paginate(25)->withQueryString();
        $fornecedores = Fornecedor::ativos()->orderBy('razao_social')->get();
        $empresas     = Empresa::orderBy('razao_social')->get();
        $planos       = PlanoConta::despesas()->ativos()->orderBy('nome')->get();
        $contasBanc   = ContaBancaria::ativas()->orderBy('titulo')->get();
        $formasPag    = FormaPagamento::ativas()->orderBy('nome')->get();

        return view('financeiro.contas-pagar.index', compact(
            'contas', 'totais', 'fornecedores', 'empresas', 'planos', 'contasBanc', 'formasPag'
        ));
    }

    public function store(Request $request)
    {
        $recorrente = (bool) $request->input('recorrente', false);

        $request->validate([
            'fornecedor_id'         => ['nullable', 'exists:fornecedor,id'],
            'empresa_vinculada_id'  => ['nullable', 'exists:empresa,id'],
            'plano_conta_id'     => ['nullable', 'exists:plano_conta,id'],
            'conta_bancaria_id'  => ['nullable', 'exists:conta_bancaria,id'],
            'forma_pagamento_id' => ['nullable', 'exists:forma_pagamento,id'],
            'descricao'          => ['required', 'string', 'max:200'],
            'valor'              => ['required', 'numeric', 'min:0.01'],
            'total_parcelas'     => ['required', 'integer', 'min:1', 'max:48'],
            'data_vencimento'    => ['required', 'date'],
            'numero_nota'        => ['nullable', 'string', 'max:100'],
            'observacoes'        => ['nullable', 'string', 'max:500'],
        ]);

        // Recorrente: always single parcel — generates a new entry each month via cron
        $totalParcelas = $recorrente ? 1 : (int) $request->total_parcelas;
        $valorParcela  = round($request->valor / $totalParcelas, 2);
        $grupo         = $recorrente ? Str::uuid()->toString() : null;

        for ($i = 1; $i <= $totalParcelas; $i++) {
            $valor = $i === $totalParcelas
                ? $request->valor - $valorParcela * ($totalParcelas - 1)
                : $valorParcela;

            Financeiro::create([
                'empresa_id'            => $this->empresaId(),
                'tipo'                  => 'pagar',
                'origem'                => 'manual',
                'fornecedor_id'         => $request->fornecedor_id ?: null,
                'empresa_vinculada_id'  => $request->empresa_vinculada_id ?: null,
                'plano_conta_id'     => $request->plano_conta_id ?: null,
                'conta_bancaria_id'  => $request->conta_bancaria_id ?: null,
                'forma_pagamento_id' => $request->forma_pagamento_id ?: null,
                'descricao'          => $request->descricao,
                'valor'              => $valor,
                'parcela_atual'      => $i,
                'total_parcelas'     => $totalParcelas,
                'data_emissao'       => today(),
                'data_vencimento'    => \Carbon\Carbon::parse($request->data_vencimento)->addMonths($i - 1),
                'status'             => 'aberto',
                'numero_nota'        => $request->numero_nota ?: null,
                'observacoes'        => $request->observacoes ?: null,
                'recorrente'         => $recorrente,
                'recorrente_grupo'   => $grupo,
            ]);
        }

        $msg = $recorrente
            ? 'Conta recorrente lançada! Será renovada automaticamente todo mês.'
            : ($totalParcelas > 1 ? "Conta lançada em {$totalParcelas}x." : 'Conta a pagar lançada com sucesso!');

        return $this->jsonSucesso($msg);
    }

    public function darBaixa(Request $request, Financeiro $financeiro)
    {
        $request->validate([
            'data_pagamento'    => ['required', 'date'],
            'conta_bancaria_id' => ['nullable', 'exists:conta_bancaria,id'],
            'forma_pagamento_id'=> ['nullable', 'exists:forma_pagamento,id'],
        ]);

        $financeiro->darBaixa($request->data_pagamento, $request->forma_pagamento_id);

        if ($request->conta_bancaria_id) {
            $financeiro->update(['conta_bancaria_id' => $request->conta_bancaria_id]);
        }

        return $this->jsonSucesso('Baixa realizada com sucesso!');
    }

    public function desfazerBaixa(Financeiro $financeiro)
    {
        if ($financeiro->status !== 'pago') {
            return $this->jsonErro('Esta conta não está paga.');
        }

        $financeiro->update([
            'status'             => 'aberto',
            'data_pagamento'     => null,
            'forma_pagamento_id' => null,
        ]);

        return $this->jsonSucesso('Baixa desfeita. Conta voltou para Em Aberto.');
    }

    public function verNota(Financeiro $financeiro)
    {
        if ($financeiro->origem !== 'compra' || ! $financeiro->origem_id) {
            return $this->jsonErro('Nenhuma nota fiscal vinculada a esta conta.');
        }

        $compra = Compra::with(['fornecedor', 'itens.produto', 'faturas'])
            ->find($financeiro->origem_id);

        if (! $compra) {
            return $this->jsonErro('Nota fiscal não encontrada.');
        }

        return $this->jsonSucesso('Nota carregada.', [
            'id'           => $compra->id,
            'numero_nf'    => $compra->numero_nf,
            'serie_nf'     => $compra->serie_nf,
            'chave_acesso' => $compra->chave_acesso,
            'data_emissao' => $compra->data_emissao?->format('d/m/Y'),
            'data_entrada' => $compra->data_entrada?->format('d/m/Y H:i'),
            'valor_total'  => number_format($compra->valor_total, 2, ',', '.'),
            'valor_frete'  => number_format($compra->valor_frete ?? 0, 2, ',', '.'),
            'valor_desconto'=> number_format($compra->valor_desconto ?? 0, 2, ',', '.'),
            'pdf_url'      => $compra->pdf_url,
            'fornecedor'   => $compra->fornecedor ? [
                'razao_social' => $compra->fornecedor->razao_social,
                'cnpj'         => $compra->fornecedor->cnpj,
            ] : null,
            'itens'        => $compra->itens->map(fn($i) => [
                'descricao'     => $i->descricao_xml,
                'quantidade'    => number_format($i->quantidade, 2, ',', '.'),
                'unidade'       => $i->unidade,
                'preco_unitario'=> number_format($i->preco_unitario, 2, ',', '.'),
                'subtotal'      => number_format($i->subtotal, 2, ',', '.'),
            ]),
            'faturas'      => $compra->faturas->map(fn($f) => [
                'numero'    => $f->numero,
                'vencimento'=> \Carbon\Carbon::parse($f->vencimento)->format('d/m/Y'),
                'valor'     => number_format($f->valor, 2, ',', '.'),
                'status'    => $f->status,
            ]),
        ]);
    }

    private function aplicarFiltros($query, Request $request): void
    {
        match ($request->filtro) {
            'hoje'    => $query->hoje(),
            'amanha'  => $query->amanha(),
            'semana'  => $query->semana(),
            'mes'     => $query->mes(),
            'ano'     => $query->ano(),
            'vencidas'=> $query->vencidos(),
            default   => null,
        };

        if ($request->filled('status') && $request->status !== 'todas') {
            $query->where('status', $request->status);
        }
        if ($request->filled('fornecedor_id')) {
            $query->where('fornecedor_id', $request->fornecedor_id);
        }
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
            ->with(['cliente.contatos', 'planoConta', 'contaBancaria', 'formaPagamento'])
            ->orderBy('data_vencimento');

        $this->aplicarFiltros($query, $request);

        $totais   = $this->calcularTotais(clone $query);
        $contas   = $query->paginate(25)->withQueryString();
        $clientes = \App\Models\Cliente::ativos()->orderBy('nome_completo')->orderBy('razao_social')->get();
        $contasBanc = ContaBancaria::ativas()->orderBy('titulo')->get();
        $formasPag  = FormaPagamento::ativas()->orderBy('nome')->get();

        return view('financeiro.contas-receber.index', compact(
            'contas', 'totais', 'clientes', 'contasBanc', 'formasPag'
        ));
    }

    public function darBaixa(Request $request, Financeiro $financeiro)
    {
        $request->validate([
            'data_pagamento'     => ['required', 'date'],
            'conta_bancaria_id'  => ['nullable', 'exists:conta_bancaria,id'],
            'forma_pagamento_id' => ['nullable', 'exists:forma_pagamento,id'],
        ]);

        $financeiro->darBaixa($request->data_pagamento, $request->forma_pagamento_id);

        if ($request->conta_bancaria_id) {
            $financeiro->update(['conta_bancaria_id' => $request->conta_bancaria_id]);
        }

        return $this->jsonSucesso('Baixa registrada com sucesso!');
    }

    public function desfazerBaixa(Financeiro $financeiro)
    {
        if ($financeiro->status !== 'pago') {
            return $this->jsonErro('Esta conta não está paga.');
        }

        $financeiro->update([
            'status'             => 'aberto',
            'data_pagamento'     => null,
            'forma_pagamento_id' => null,
        ]);

        return $this->jsonSucesso('Baixa desfeita. Conta voltou para Em Aberto.');
    }

    public function verOrigem(Financeiro $financeiro)
    {
        $dados = match ($financeiro->origem) {
            'os'  => $this->dadosOs($financeiro->origem_id),
            'pdv' => $this->dadosPdv($financeiro->origem_id),
            default => null,
        };

        if (! $dados) {
            return $this->jsonErro('Nenhuma venda vinculada a esta conta.');
        }

        return $this->jsonSucesso('Origem carregada.', $dados);
    }

    public function verNota(Financeiro $financeiro)
    {
        if (! $financeiro->origem_id || ! in_array($financeiro->origem, ['os', 'pdv'])) {
            return $this->jsonErro('Nenhuma nota fiscal vinculada.');
        }

        $nota = \App\Models\NotaFiscal::where('origem', $financeiro->origem)
            ->where('origem_id', $financeiro->origem_id)
            ->where('status', 'autorizada')
            ->orderBy('id', 'desc')
            ->first();

        if (! $nota) {
            return $this->jsonErro('Nenhuma nota fiscal emitida para esta venda.');
        }

        return $this->jsonSucesso('Nota carregada.', [
            'id'           => $nota->id,
            'tipo'         => strtoupper($nota->tipo),
            'numero'       => $nota->numero,
            'serie'        => $nota->serie,
            'chave_acesso' => $nota->chave_acesso,
            'data_emissao' => $nota->data_emissao?->format('d/m/Y H:i'),
            'valor_total'  => number_format($nota->valor_total, 2, ',', '.'),
            'status'       => $nota->status,
            'pdf_url'      => $nota->pdf_url,
            'tem_xml'      => ! empty($nota->xml_content),
            'xml_url'      => route('financeiro.receber.nota.xml', $financeiro->id),
        ]);
    }

    public function downloadXml(Financeiro $financeiro)
    {
        if (! $financeiro->origem_id || ! in_array($financeiro->origem, ['os', 'pdv'])) {
            abort(404);
        }

        $nota = \App\Models\NotaFiscal::where('origem', $financeiro->origem)
            ->where('origem_id', $financeiro->origem_id)
            ->where('status', 'autorizada')
            ->orderBy('id', 'desc')
            ->first();

        if (! $nota || empty($nota->xml_content)) {
            abort(404, 'XML não disponível.');
        }

        $nome = 'nfe_' . ($nota->numero ?? $nota->id) . '.xml';

        return response($nota->xml_content, 200, [
            'Content-Type'        => 'application/xml',
            'Content-Disposition' => "attachment; filename=\"{$nome}\"",
        ]);
    }

    public function enviarLembrete(Request $request, Financeiro $financeiro)
    {
        $request->validate(['canal' => ['required', 'in:email,whatsapp']]);

        if (! $financeiro->cliente_id) {
            return $this->jsonErro('Esta conta não possui cliente vinculado.');
        }

        $financeiro->load(['cliente.contatos', 'empresa']);
        $cliente = $financeiro->cliente;
        $empresa = $financeiro->empresa;

        // ── Carrega dados da origem (PDV ou OS) ───────────────────────────
        $itens    = collect();
        $origemId = $financeiro->origem_id;

        if ($financeiro->origem === 'pdv' && $origemId) {
            $pdv = \App\Models\Pdv::with(['produtos.produto', 'pagamentos', 'avulsos'])
                ->find($origemId);
            if ($pdv) {
                foreach ($pdv->produtos as $p) {
                    $itens->push("  • {$p->produto?->titulo} — {$p->quantidade}x R$ " . number_format($p->preco_unitario, 2, ',', '.'));
                }
                foreach ($pdv->avulsos as $a) {
                    $itens->push("  • {$a->descricao} — {$a->quantidade}x R$ " . number_format($a->preco_unitario, 2, ',', '.'));
                }
            }
        } elseif ($financeiro->origem === 'os' && $origemId) {
            $os = \App\Models\OrdemServico::with(['servicos.servico', 'produtos.produto'])
                ->find($origemId);
            if ($os) {
                foreach ($os->servicos as $s) {
                    $itens->push("  • Serviço: " . ($s->servico?->nome ?? $s->descricao));
                }
                foreach ($os->produtos as $p) {
                    $itens->push("  • {$p->produto?->titulo} — {$p->quantidade}x R$ " . number_format($p->preco_unitario, 2, ',', '.'));
                }
            }
        }

        // ── Monta mensagem detalhada ──────────────────────────────────────
        $nomeEmpresa = $empresa?->nome_fantasia ?? $empresa?->razao_social ?? 'Nossa Empresa';
        $vencimento  = $financeiro->data_vencimento?->format('d/m/Y') ?? '—';
        $valor       = 'R$ ' . number_format($financeiro->valor, 2, ',', '.');
        $descricao   = $financeiro->descricao ?? 'Conta em aberto';

        $mensagem  = "Olá, *{$cliente->nome_exibicao}*! 👋\n\n";
        $mensagem .= "A *{$nomeEmpresa}* gostaria de lembrá-lo(a) sobre uma conta em aberto:\n\n";
        $mensagem .= "📄 *{$descricao}*\n";

        if ($itens->isNotEmpty()) {
            $mensagem .= "\n🛒 *Itens:*\n" . $itens->join("\n") . "\n";
        }

        $mensagem .= "\n💰 *Valor:* {$valor}";
        $mensagem .= "\n📅 *Vencimento:* {$vencimento}";

        if ($financeiro->data_vencimento?->isPast()) {
            $diasAtraso = $financeiro->data_vencimento->diffInDays(today());
            $mensagem .= " _(vencida há {$diasAtraso} dia(s))_";
        }

        $mensagem .= "\n\nPor favor, entre em contato para regularizar. 🙏";

        // ── Envia pelo canal solicitado ───────────────────────────────────
        if ($request->canal === 'whatsapp') {
            $numero = $cliente->whatsapp_principal;
            if (! $numero) {
                return $this->jsonErro('Cliente não possui WhatsApp cadastrado.');
            }
            $enviado = \App\Http\Controllers\Configuracoes\WhatsAppConfigController::enviar(
                $financeiro->empresa_id, $numero, $mensagem
            );
            if (! $enviado) {
                return $this->jsonErro('Falha ao enviar WhatsApp. Verifique se a integração está configurada e ativa.');
            }
        } else {
            $email = $cliente->email_principal;
            if (! $email) {
                return $this->jsonErro('Cliente não possui e-mail cadastrado.');
            }
            $svc     = new \App\Services\EmailService();
            $enviado = $svc->enviarLembreteCobranca($financeiro, $cliente, $itens, $nomeEmpresa);
            if (! $enviado) {
                return $this->jsonErro('Falha ao enviar e-mail. Verifique se o SMTP está configurado em Configurações → E-mail SMTP.');
            }
        }

        return $this->jsonSucesso('Lembrete enviado com sucesso!');
    }

    // ── Privados ──────────────────────────────────────────────────────────────

    private function aplicarFiltros($query, Request $request): void
    {
        match ($request->filtro) {
            'hoje'    => $query->hoje(),
            'amanha'  => $query->amanha(),
            'semana'  => $query->semana(),
            'mes'     => $query->mes(),
            'ano'     => $query->ano(),
            'vencidas'=> $query->vencidos(),
            default   => null,
        };

        if ($request->filled('status') && $request->status !== 'todas') {
            $query->where('status', $request->status);
        }
        if ($request->filled('cliente_id')) {
            $query->where('cliente_id', $request->cliente_id);
        }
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

    private function dadosOs(int $id): ?array
    {
        $os = \App\Models\OrdemServico::with(['cliente.contatos', 'veiculo', 'statusOs', 'servicos.servico', 'produtos.produto'])
            ->find($id);

        if (! $os) return null;

        return [
            'tipo'    => 'OS',
            'numero'  => $os->numero,
            'cliente' => $os->cliente?->nome_exibicao,
            'veiculo' => $os->veiculo ? trim("{$os->veiculo->marca} {$os->veiculo->modelo} {$os->veiculo->ano_fab}/{$os->veiculo->ano_mod}") : null,
            'placa'   => $os->veiculo?->placa,
            'status'  => $os->statusOs?->nome,
            'valor_total' => number_format($os->valor_total, 2, ',', '.'),
            'criado_em'   => $os->created_at?->format('d/m/Y H:i'),
            'servicos' => $os->servicos->map(fn($s) => [
                'nome'  => $s->servico?->nome ?? $s->descricao,
                'valor' => number_format($s->valor_total ?? 0, 2, ',', '.'),
            ]),
            'produtos' => $os->produtos->map(fn($p) => [
                'nome'       => $p->produto?->nome ?? '—',
                'quantidade' => number_format($p->quantidade, 2, ',', '.'),
                'valor'      => number_format($p->subtotal ?? 0, 2, ',', '.'),
            ]),
        ];
    }

    private function dadosPdv(int $id): ?array
    {
        $pdv = \App\Models\Pdv::with(['cliente.contatos', 'produtos.produto'])
            ->find($id);

        if (! $pdv) return null;

        return [
            'tipo'    => 'PDV',
            'numero'  => $pdv->numero,
            'cliente' => $pdv->cliente?->nome_exibicao ?? 'Consumidor',
            'veiculo' => null,
            'placa'   => null,
            'status'  => $pdv->status,
            'valor_total' => number_format($pdv->valor_total, 2, ',', '.'),
            'criado_em'   => $pdv->created_at?->format('d/m/Y H:i'),
            'servicos' => collect(),
            'produtos' => $pdv->produtos->map(fn($p) => [
                'nome'       => $p->produto?->nome ?? '—',
                'quantidade' => number_format($p->quantidade, 2, ',', '.'),
                'valor'      => number_format($p->subtotal ?? 0, 2, ',', '.'),
            ]),
        ];
    }
}
