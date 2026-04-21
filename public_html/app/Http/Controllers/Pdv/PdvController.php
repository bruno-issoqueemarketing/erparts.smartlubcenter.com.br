<?php

namespace App\Http\Controllers\Pdv;

use App\Http\Controllers\Controller;
use App\Models\Pdv;
use App\Models\PdvProduto;
use App\Models\PdvPagamento;
use App\Models\PdvItemAvulso;
use App\Models\Produto;
use App\Models\Cliente;
use App\Models\Empresa;
use App\Models\TabelaPreco;
use App\Models\OperadoraCartao;
use App\Models\Financeiro;
use App\Models\CashbackMovimentacao;
use App\Models\Notificacao;
use App\Models\Estoque;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class PdvController extends Controller
{
    public function index()
    {
        $empresaId   = $this->empresaId();
        $tabelasPreco= TabelaPreco::orderBy('titulo')->get();
        $operadoras  = OperadoraCartao::with('taxas')
            ->where('empresa_id', $empresaId)
            ->where('ativo', true)
            ->get();
        $empresa     = Empresa::find($empresaId);
        $configuracoes = [
            'repasse_taxa_pdv' => (bool) ($empresa->repasse_taxa_pdv ?? false),
        ];

        return view('pdv.index', compact('tabelasPreco', 'operadoras', 'configuracoes'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'cliente_id'           => ['nullable', 'exists:cliente,id'],
            'tabela_preco_id'      => ['nullable', 'exists:tabela_preco,id'],
            'desconto'             => ['nullable', 'numeric', 'min:0'],
            'desconto_tipo'        => ['nullable', 'in:reais,percentual'],
            'numero_pedido_compra' => ['nullable', 'string', 'max:100'],
            'observacoes'          => ['nullable', 'string'],
            'produtos'             => ['nullable', 'array'],
            'avulsos'              => ['nullable', 'array'],
            'pagamentos'           => ['required', 'array', 'min:1'],
        ]);

        DB::beginTransaction();
        try {
            $empresaId = $this->empresaId();
            $subtotal  = $this->calcularSubtotal($request->produtos ?? [], $request->avulsos ?? []);

            // Calcula desconto
            $desconto = 0;
            if ($request->desconto_tipo === 'percentual') {
                $desconto = $subtotal * ((float)$request->desconto / 100);
            } else {
                $desconto = (float) $request->desconto;
            }

            // Calcula taxa de operadora
            $taxaTotal = collect($request->pagamentos)->sum(fn($p) => (float)($p['taxa_valor'] ?? 0));

            $total = max(0, $subtotal - $desconto + $taxaTotal);

            $pdv = Pdv::create([
                'empresa_id'           => $empresaId,
                'numero'               => $this->gerarNumero($empresaId),
                'usuario_id'           => auth()->id(),
                'cliente_id'           => $request->cliente_id,
                'tabela_preco_id'      => $request->tabela_preco_id,
                'desconto'             => $desconto,
                'desconto_tipo'        => $request->desconto_tipo ?? 'reais',
                'desconto_percentual'  => $request->desconto_tipo === 'percentual' ? (float)$request->desconto : 0,
                'taxa_operadora'       => $taxaTotal,
                'valor_total'          => $total,
                'status'               => 'finalizado',
                'numero_pedido_compra' => $request->numero_pedido_compra,
                'observacoes'          => $request->observacoes,
                'token_romaneio'       => Str::random(32),
                'enviado_caixa_em'     => now(),
            ]);

            // Insere produtos cadastrados
            foreach (($request->produtos ?? []) as $item) {
                if (empty($item['produto_id'])) continue;
                $qtd   = (float) $item['quantidade'];
                $preco = (float) str_replace(',', '.', $item['preco_unitario'] ?? 0);
                $desc  = (float) str_replace(',', '.', $item['desconto'] ?? 0);
                PdvProduto::create([
                    'empresa_id'     => $empresaId,
                    'pdv_id'         => $pdv->id,
                    'produto_id'     => $item['produto_id'],
                    'quantidade'     => $qtd,
                    'preco_unitario' => $preco,
                    'desconto'       => $desc,
                    'subtotal'       => ($qtd * $preco) - $desc,
                ]);
                // Baixa estoque
                $this->baixarEstoque($item['produto_id'], $empresaId, $qtd);
            }

            // Insere itens avulsos
            foreach (($request->avulsos ?? []) as $item) {
                if (empty($item['descricao'])) continue;
                $qtd   = (float) ($item['quantidade'] ?? 1);
                $preco = (float) str_replace(',', '.', $item['preco_unitario'] ?? 0);
                PdvItemAvulso::create([
                    'empresa_id'     => $empresaId,
                    'pdv_id'         => $pdv->id,
                    'descricao'      => $item['descricao'],
                    'quantidade'     => $qtd,
                    'preco_unitario' => $preco,
                    'desconto'       => 0,
                    'subtotal'       => $qtd * $preco,
                ]);
            }

            // Processa pagamentos
            $cashbackGerado    = 0;
            $cashbackUtilizado = 0;
            foreach ($request->pagamentos as $pag) {
                $tipoPag = $pag['tipo'];
                PdvPagamento::create([
                    'empresa_id'    => $empresaId,
                    'pdv_id'        => $pdv->id,
                    'tipo'          => $tipoPag,
                    'operadora_id'  => $pag['operadora_id'] ?? null,
                    'parcelas'      => $pag['parcelas'] ?? 1,
                    'taxa_percentual'=> $pag['taxa_percentual'] ?? 0,
                    'valor'         => (float) $pag['valor'],
                    'taxa_valor'    => (float) ($pag['taxa_valor'] ?? 0),
                    'vencimento_fiado'=> $tipoPag === 'fiado' ? ($pag['vencimento'] ?? null) : null,
                ]);

                // Gera contas a receber para fiado
                if ($tipoPag === 'fiado' && !empty($pag['vencimento'])) {
                    $this->gerarContaFiado($pdv, (float)$pag['valor'], $pag['vencimento']);
                }

                // Cashback utilizado
                if ($tipoPag === 'cashback') {
                    $cashbackUtilizado += (float) $pag['valor'];
                }
            }

            // Gera cashback para o cliente
            if ($request->cliente_id) {
                $cashbackGerado = $this->calcularCashback($empresaId, $request->produtos ?? [], $total);
                if ($cashbackGerado > 0 || $cashbackUtilizado > 0) {
                    $this->gravarCashback($pdv, $cashbackGerado, $cashbackUtilizado);
                }
            }

            $pdv->update([
                'cashback_gerado'    => $cashbackGerado,
                'cashback_utilizado' => $cashbackUtilizado,
            ]);

            // Gera financeiro (contas a receber) para formas que não são fiado
            $this->gerarFinanceiro($pdv);

            // Gera romaneio de separação se tiver produtos cadastrados
            $temProdutos = !empty($request->produtos);

            DB::commit();

            // Envia WhatsApp/email ao cliente
            $this->notificarCliente($pdv);

            return $this->jsonSucesso('Venda realizada com sucesso!', [
                'id'           => $pdv->id,
                'numero'       => $pdv->numero,
                'valor_total'  => $pdv->valor_total,
                'romaneio_url' => route('pdv.romaneio', $pdv->token_romaneio),
                'tem_produtos' => $temProdutos,
            ], 201);

        } catch (\Exception $e) {
            DB::rollBack();
            return $this->jsonErro('Erro ao finalizar venda: ' . $e->getMessage());
        }
    }

    public function romaneio(string $token)
    {
        $pdv = Pdv::where('token_romaneio', $token)
            ->with(['cliente', 'empresa', 'produtos.produto', 'avulsos', 'pagamentos', 'usuario'])
            ->firstOrFail();

        return view('pdv.romaneio', compact('pdv'));
    }

    public function buscarProduto(Request $request)
    {
        $empresaId = $this->empresaId();
        $q = trim($request->q ?? '');

        if (strlen($q) < 2) {
            return response()->json(['results' => []]);
        }

        $produtos = Produto::where('status', 'ativo')
            ->where(function ($query) use ($q) {
                $query->where('titulo', 'like', "%{$q}%")
                      ->orWhere('codigo_interno', 'like', "%{$q}%")
                      ->orWhere('codigo_fabricante', 'like', "%{$q}%")
                      ->orWhere('ean', 'like', "%{$q}%")
                      ->orWhereHas('similares', fn($s) =>
                          $s->where('codigo_fabricante', 'like', "%{$q}%")
                      )
                      ->orWhereHas('aplicacoes', fn($a) =>
                          $a->where('marca', 'like', "%{$q}%")
                            ->orWhere('modelo', 'like', "%{$q}%")
                      );
            })
            ->with(['marca', 'estoques' => fn($e) => $e->where('empresa_id', $empresaId)])
            ->limit(20)
            ->get()
            ->map(fn($p) => [
                'id'               => $p->id,
                'titulo'           => $p->titulo,
                'codigo_fabricante'=> $p->codigo_fabricante,
                'codigo_interno'   => $p->codigo_interno,
                'marca'            => $p->marca?->nome,
                'preco_venda'      => $p->preco_venda,
                'preco_custo'      => $p->preco_custo,
                'estoque'          => $p->estoques->sum('quantidade'),
                'text'             => $p->titulo . ($p->codigo_fabricante ? " ({$p->codigo_fabricante})" : ''),
            ]);

        return $this->jsonSucesso('OK', $produtos->values()->all());
    }

    public function buscarPorEan(Request $request)
    {
        $ean       = $request->ean;
        $empresaId = $this->empresaId();

        $produto = Produto::where('status', 'ativo')
            ->where(function ($q) use ($ean) {
                $q->where('ean', $ean)
                  ->orWhere('codigo_interno', $ean)
                  ->orWhere('codigo_fabricante', $ean);
            })
            ->with(['estoques' => fn($e) => $e->where('empresa_id', $empresaId)])
            ->first();

        if (!$produto) {
            return $this->jsonErro('Produto não encontrado para o código: ' . $ean);
        }

        return $this->jsonSucesso('Produto encontrado.', [
            'id'               => $produto->id,
            'titulo'           => $produto->titulo,
            'codigo_fabricante'=> $produto->codigo_fabricante,
            'preco_venda'      => $produto->preco_venda,
            'preco_custo'      => $produto->preco_custo,
            'estoque'          => $produto->estoques->sum('quantidade'),
        ]);
    }

    public function saldoCashback(Request $request)
    {
        $request->validate(['cliente_id' => ['required', 'exists:cliente,id']]);

        $saldo = (float) (Cliente::find($request->cliente_id)?->saldo_cashback ?? 0);

        return $this->jsonSucesso('Saldo cashback carregado.', ['saldo' => $saldo]);
    }

    public function taxasOperadora(Request $request)
    {
        $request->validate(['operadora_id' => ['required', 'exists:operadora_cartao,id']]);

        $taxas = OperadoraCartao::with('taxas')
            ->find($request->operadora_id);

        return $this->jsonSucesso('Taxas carregadas.', [
            'taxas' => $taxas?->taxas ?? [],
        ]);
    }

    // ── Helpers ───────────────────────────────────────────────────────────────

    private function gerarNumero(int $empresaId): string
    {
        $ultimo = Pdv::where('empresa_id', $empresaId)->max('id') ?? 0;
        return 'PDV-' . str_pad($ultimo + 1, 5, '0', STR_PAD_LEFT);
    }

    private function calcularSubtotal(array $produtos, array $avulsos): float
    {
        $s = 0;
        foreach ($produtos as $p) {
            $qtd   = (float) ($p['quantidade'] ?? 1);
            $preco = (float) str_replace(',', '.', $p['preco_unitario'] ?? 0);
            $desc  = (float) str_replace(',', '.', $p['desconto'] ?? 0);
            $s    += ($qtd * $preco) - $desc;
        }
        foreach ($avulsos as $a) {
            $s += (float)($a['quantidade'] ?? 1) * (float) str_replace(',', '.', $a['preco_unitario'] ?? 0);
        }
        return $s;
    }

    private function baixarEstoque(int $produtoId, int $empresaId, float $qtd): void
    {
        try {
            Estoque::where('produto_id', $produtoId)
                ->where('empresa_id', $empresaId)
                ->decrement('quantidade', $qtd);
        } catch (\Exception $e) {}
    }

    private function calcularCashback(int $empresaId, array $produtos, float $totalVenda): float
    {
        // Sem produtos cadastrados: aplica regra geral sobre o total (itens avulsos)
        if (empty($produtos)) {
            $geral = \App\Models\CashbackConfig::withoutTenantScope()
                ->where('empresa_id', $empresaId)
                ->where('tipo', 'geral')
                ->where('ativo', true)
                ->first();
            return $geral ? round($totalVenda * ($geral->percentual / 100), 2) : 0;
        }

        // Carrega os produtos em batch para evitar N+1
        $ids     = collect($produtos)->pluck('produto_id')->filter()->unique()->values()->all();
        $modelos = \App\Models\Produto::withoutGlobalScope(\App\Models\Scopes\TenantScope::class)
            ->with('categorias')
            ->whereIn('id', $ids)
            ->get()
            ->keyBy('id');

        $totalCashback = 0;
        foreach ($produtos as $item) {
            $produtoId = $item['produto_id'] ?? null;
            if (!$produtoId) continue;

            $produto = $modelos->get($produtoId);
            if (!$produto) continue;

            // Prioridade: produto → categoria → geral (via CashbackConfig::resolverPercentual)
            $percentual = \App\Models\CashbackConfig::resolverPercentual($empresaId, $produto);
            if ($percentual <= 0) continue;

            $qtd   = (float) ($item['quantidade'] ?? 1);
            $preco = (float) str_replace(',', '.', $item['preco_unitario'] ?? 0);
            $desc  = (float) str_replace(',', '.', $item['desconto'] ?? 0);
            $base  = max(0, ($qtd * $preco) - $desc);

            $totalCashback += $base * ($percentual / 100);
        }

        return round($totalCashback, 2);
    }

    private function gravarCashback(Pdv $pdv, float $gerado, float $utilizado): void
    {
        if (!$pdv->cliente_id) return;
        try {
            // Debita primeiro (cashback usado como forma de pagamento)
            if ($utilizado > 0) {
                CashbackMovimentacao::debitar(
                    $pdv->empresa_id,
                    $pdv->cliente_id,
                    'pdv',
                    $pdv->id,
                    $utilizado
                );
            }

            // Credita o cashback gerado pela venda
            if ($gerado > 0) {
                CashbackMovimentacao::creditar(
                    $pdv->empresa_id,
                    $pdv->cliente_id,
                    'pdv',
                    $pdv->id,
                    $gerado
                );
            }
        } catch (\Exception $e) {
            \Illuminate\Support\Facades\Log::error(
                "Erro ao gravar cashback PDV #{$pdv->numero}: " . $e->getMessage()
            );
        }
    }

    private function gerarContaFiado(Pdv $pdv, float $valor, string $vencimento): void
    {
        $financeiro = Financeiro::create([
            'empresa_id'      => $pdv->empresa_id,
            'tipo'            => 'receber',
            'origem'          => 'pdv',
            'origem_id'       => $pdv->id,
            'cliente_id'      => $pdv->cliente_id,
            'descricao'       => "PDV #{$pdv->numero} — Fiado",
            'valor'           => $valor,
            'total_parcelas'  => 1,
            'parcela_atual'   => 1,
            'data_emissao'    => today(),
            'data_vencimento' => $vencimento,
            'status'          => 'aberto',
        ]);

        // Agendamento de lembrete de cobrança (notificação no sistema)
        $this->agendarLembreteCobranca($pdv, $financeiro, $vencimento);
    }

    private function agendarLembreteCobranca(Pdv $pdv, Financeiro $financeiro, string $vencimento): void
    {
        try {
            $usuarios = \App\Models\Usuario::where('status', 'ativo')
                ->whereHas('empresas', fn($q) => $q->where('empresa.id', $pdv->empresa_id))
                ->get();

            $dataVenc = \Carbon\Carbon::parse($vencimento)->format('d/m/Y');
            $cliente  = \App\Models\Cliente::find($pdv->cliente_id);
            $nomeCliente = $cliente?->nome_completo ?? "Cliente #{$pdv->cliente_id}";

            foreach ($usuarios as $usuario) {
                Notificacao::create([
                    'empresa_id' => $pdv->empresa_id,
                    'usuario_id' => $usuario->id,
                    'tipo'       => 'assinatura_os',
                    'titulo'     => "💰 Fiado vence em {$dataVenc} — {$nomeCliente}",
                    'mensagem'   => "PDV #{$pdv->numero} · Valor: R$ " . number_format($financeiro->valor, 2, ',', '.'),
                    'link'       => route('financeiro.contas-receber'),
                ]);
            }
        } catch (\Exception $e) {}
    }

    private function gerarFinanceiro(Pdv $pdv): void
    {
        try {
            $pdv->load('pagamentos');
            foreach ($pdv->pagamentos as $pag) {
                if ($pag->tipo === 'fiado') continue; // já criado em gerarContaFiado

                Financeiro::create([
                    'empresa_id'       => $pdv->empresa_id,
                    'tipo'             => 'receber',
                    'origem'           => 'pdv',
                    'origem_id'        => $pdv->id,
                    'cliente_id'       => $pdv->cliente_id,
                    'forma_pagamento_id'=> null,
                    'descricao'        => "PDV #{$pdv->numero} — {$pag->tipo}",
                    'valor'            => $pag->valor,
                    'total_parcelas'   => $pag->parcelas,
                    'parcela_atual'    => 1,
                    'data_emissao'     => today(),
                    'data_vencimento'  => today(),
                    'taxa_operadora'   => $pag->taxa_valor,
                    'status'           => 'pago', // PDV = pagamento imediato (exceto fiado)
                ]);
            }
        } catch (\Exception $e) {}
    }

    private function notificarCliente(Pdv $pdv): void
    {
        try {
            $pdv->load(['cliente', 'empresa', 'produtos.produto', 'avulsos']);
            $cliente = $pdv->cliente;
            if (!$cliente?->whatsapp) return;

            $empresa = $pdv->empresa;
            $itens   = $pdv->produtos->map(fn($p) => "  • {$p->produto?->titulo} x{$p->quantidade}")->join("\n");
            $avulsos = $pdv->avulsos->map(fn($a) => "  • {$a->descricao} x{$a->quantidade}")->join("\n");
            $lista   = trim($itens . "\n" . $avulsos);

            $msg = "Olá *{$cliente->nome_completo}*! 😊\n\n"
                . "Obrigado pela sua compra em *{$empresa->nome_fantasia}*!\n\n"
                . "🧾 *PDV #{$pdv->numero}*\n"
                . ($lista ? "📦 Itens:\n{$lista}\n\n" : '')
                . "💰 *Total: R$ " . number_format($pdv->valor_total, 2, ',', '.') . "*\n\n"
                . "Qualquer dúvida estamos à disposição. 🙏";

            \App\Http\Controllers\Configuracoes\WhatsAppConfigController::enviar(
                $pdv->empresa_id, $cliente->whatsapp, $msg
            );
        } catch (\Exception $e) {}
    }
}
