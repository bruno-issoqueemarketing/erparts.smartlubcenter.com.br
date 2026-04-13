<?php

namespace App\Http\Controllers\Orcamento;

use App\Http\Controllers\Controller;
use App\Models\Orcamento;
use App\Models\OrcamentoProduto;
use App\Models\OrcamentoServico;
use App\Models\Cliente;
use App\Models\Veiculo;
use App\Models\Tecnico;
use App\Models\Empresa;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\DB;

class OrcamentoController extends Controller
{
    public function index(Request $request)
    {
        $empresaId = $this->empresaId();
        $query     = Orcamento::with(['cliente', 'veiculo', 'tecnico'])
            ->where('empresa_id', $empresaId)
            ->orderBy('created_at', 'desc');

        if ($busca = $request->busca) {
            $query->where(function ($q) use ($busca) {
                $q->where('numero', 'like', "%{$busca}%")
                  ->orWhereHas('cliente', fn($c) =>
                      $c->where('nome_completo', 'like', "%{$busca}%")
                        ->orWhere('razao_social', 'like', "%{$busca}%")
                  );
            });
        }

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        if ($request->filled('periodo')) {
            $query->when($request->periodo === 'hoje', fn($q) => $q->whereDate('created_at', today()))
                  ->when($request->periodo === 'semana', fn($q) => $q->whereBetween('created_at', [now()->startOfWeek(), now()->endOfWeek()]))
                  ->when($request->periodo === 'mes', fn($q) => $q->whereMonth('created_at', now()->month)->whereYear('created_at', now()->year));
        }

        $orcamentos = $query->paginate(15)->withQueryString();
        $totais     = Orcamento::where('empresa_id', $empresaId)
            ->selectRaw('status, COUNT(*) as total')
            ->groupBy('status')
            ->get()->keyBy('status');

        $tecnicos = Tecnico::where('empresa_id', $empresaId)->where('status', 'ativo')->orderBy('nome_completo')->get();
        $empresas = Empresa::where('status', 'ativo')->orderBy('razao_social')->get();

        return view('orcamentos.index', compact('orcamentos', 'totais', 'tecnicos', 'empresas'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'cliente_id'          => ['nullable', 'exists:cliente,id'],
            'veiculo_id'          => ['nullable', 'exists:veiculo,id'],
            'tecnico_id'          => ['nullable', 'exists:tecnico,id'],
            'validade'            => ['nullable', 'date'],
            'frete'               => ['nullable', 'numeric', 'min:0'],
            'guincho'             => ['nullable', 'numeric', 'min:0'],
            'desconto_percentual' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'juros'               => ['nullable', 'numeric', 'min:0'],
            'detalhes'            => ['nullable', 'string'],
            'produtos'            => ['nullable', 'array'],
            'servicos'            => ['nullable', 'array'],
        ]);

        DB::beginTransaction();
        try {
            $empresaId = $this->empresaId();

            $orcamento = Orcamento::create([
                'empresa_id'          => $empresaId,
                'numero'              => $this->gerarNumero($empresaId),
                'cliente_id'          => $request->cliente_id,
                'veiculo_id'          => $request->veiculo_id,
                'tecnico_id'          => $request->tecnico_id,
                'status'              => 'aguardando',
                'validade'            => $request->validade,
                'frete'               => (float) ($request->frete ?? 0),
                'guincho'             => (float) ($request->guincho ?? 0),
                'desconto_percentual' => (float) ($request->desconto_percentual ?? 0),
                'juros'               => (float) ($request->juros ?? 0),
                'detalhes'            => $request->detalhes,
                'token_aprovacao'     => Str::random(64),
                'valor_total'         => 0,
            ]);

            $this->sincronizarItens($orcamento, $request->produtos ?? [], $request->servicos ?? []);
            $this->recalcularTotal($orcamento);

            // Gera link de aprovação
            $orcamento->update([
                'link_aprovacao' => route('orcamento.aprovar', $orcamento->token_aprovacao),
            ]);

            DB::commit();

            // Envia WhatsApp ao cliente (se configurado)
            $this->enviarWhatsAppOrcamento($orcamento);

            return $this->jsonSucesso('Orçamento criado com sucesso!', [
                'id'     => $orcamento->id,
                'numero' => $orcamento->numero,
            ], 201);

        } catch (\Exception $e) {
            DB::rollBack();
            return $this->jsonErro('Erro ao criar orçamento: ' . $e->getMessage());
        }
    }

    public function show(Orcamento $orcamento)
    {
        $this->autorizarEmpresa($orcamento->empresa_id);
        $orcamento->load([
            'cliente', 'veiculo', 'tecnico', 'empresa',
            'produtos.produto.marca',
            'servicos.servico',
        ]);

        if (request()->expectsJson()) {
            return $this->jsonSucesso('Orçamento carregado.', $this->formatarOrcamento($orcamento));
        }

        $tecnicos = Tecnico::where('empresa_id', $orcamento->empresa_id)
            ->where('status', 'ativo')
            ->orderBy('nome_completo')
            ->get();
        $empresas = Empresa::where('status', 'ativo')->orderBy('razao_social')->get();

        return view('orcamentos.show', compact('orcamento', 'tecnicos', 'empresas'));
    }

    public function update(Request $request, Orcamento $orcamento)
    {
        $this->autorizarEmpresa($orcamento->empresa_id);

        if ($orcamento->status === 'aprovado') {
            return $this->jsonErro('Não é possível editar um orçamento já aprovado.');
        }

        $request->validate([
            'cliente_id'          => ['nullable', 'exists:cliente,id'],
            'veiculo_id'          => ['nullable', 'exists:veiculo,id'],
            'tecnico_id'          => ['nullable', 'exists:tecnico,id'],
            'validade'            => ['nullable', 'date'],
            'frete'               => ['nullable', 'numeric', 'min:0'],
            'guincho'             => ['nullable', 'numeric', 'min:0'],
            'desconto_percentual' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'juros'               => ['nullable', 'numeric', 'min:0'],
            'detalhes'            => ['nullable', 'string'],
            'produtos'            => ['nullable', 'array'],
            'servicos'            => ['nullable', 'array'],
        ]);

        DB::beginTransaction();
        try {
            $orcamento->update([
                'cliente_id'          => $request->cliente_id,
                'veiculo_id'          => $request->veiculo_id,
                'tecnico_id'          => $request->tecnico_id,
                'validade'            => $request->validade,
                'frete'               => (float) ($request->frete ?? 0),
                'guincho'             => (float) ($request->guincho ?? 0),
                'desconto_percentual' => (float) ($request->desconto_percentual ?? 0),
                'juros'               => (float) ($request->juros ?? 0),
                'detalhes'            => $request->detalhes,
            ]);

            $this->sincronizarItens($orcamento, $request->produtos ?? [], $request->servicos ?? []);
            $this->recalcularTotal($orcamento);

            DB::commit();
            return $this->jsonSucesso('Orçamento atualizado com sucesso!');
        } catch (\Exception $e) {
            DB::rollBack();
            return $this->jsonErro('Erro ao atualizar: ' . $e->getMessage());
        }
    }

    public function destroy(Orcamento $orcamento)
    {
        $this->autorizarEmpresa($orcamento->empresa_id);

        if ($orcamento->status === 'aprovado') {
            return $this->jsonErro('Não é possível excluir um orçamento aprovado.');
        }

        $orcamento->produtos()->delete();
        $orcamento->servicos()->delete();
        $orcamento->delete();

        return $this->jsonSucesso('Orçamento excluído com sucesso!');
    }

    public function converterEmOs(Orcamento $orcamento)
    {
        $this->autorizarEmpresa($orcamento->empresa_id);

        if ($orcamento->status !== 'aprovado') {
            return $this->jsonErro('Apenas orçamentos aprovados podem ser convertidos em OS.');
        }

        // Redireciona para criação de OS com dados do orçamento pré-carregados
        return $this->jsonSucesso('Redirecionando para nova OS.', [
            'redirect' => route('os.index', ['from_orcamento' => $orcamento->id]),
        ]);
    }

    public function cancelar(Orcamento $orcamento)
    {
        $this->autorizarEmpresa($orcamento->empresa_id);

        $orcamento->update(['status' => 'reprovado']);

        return $this->jsonSucesso('Orçamento cancelado.');
    }

    public function reenviarWhatsApp(Orcamento $orcamento)
    {
        $this->autorizarEmpresa($orcamento->empresa_id);
        $this->enviarWhatsAppOrcamento($orcamento);
        return $this->jsonSucesso('Mensagem de WhatsApp reenviada!');
    }

    // ── Página pública de aprovação ───────────────────────────────────────────

    public function paginaAprovacao(string $token)
    {
        $orcamento = Orcamento::where('token_aprovacao', $token)
            ->with(['cliente', 'veiculo', 'empresa', 'produtos.produto', 'servicos.servico'])
            ->firstOrFail();

        return view('orcamentos.aprovacao', compact('orcamento'));
    }

    public function receberAprovacao(Request $request, string $token)
    {
        $orcamento = Orcamento::where('token_aprovacao', $token)->firstOrFail();

        if ($orcamento->status !== 'aguardando') {
            return response()->json(['mensagem' => 'Este orçamento já foi processado.'], 422);
        }

        $request->validate([
            'assinatura' => ['required', 'string'], // base64 da imagem
            'aprovado'   => ['required', 'boolean'],
        ]);

        $orcamento->update([
            'status'      => $request->aprovado ? 'aprovado' : 'reprovado',
            'assinatura'  => $request->assinatura,
            'assinado_em' => now(),
        ]);

        // Notifica o sistema via notificação
        if ($request->aprovado) {
            \App\Models\Notificacao::create([
                'usuario_id'  => null, // para todos
                'tipo'        => 'orcamento_assinado',
                'titulo'      => "Orçamento #{$orcamento->numero} aprovado",
                'mensagem'    => "O cliente " . ($orcamento->cliente?->nome_completo ?? 'sem nome') . " aprovou o orçamento.",
                'link'        => route('orcamentos.show', $orcamento->id),
                'empresa_id'  => $orcamento->empresa_id,
            ]);
        }

        return response()->json([
            'mensagem' => $request->aprovado
                ? 'Orçamento aprovado com sucesso! Em breve entraremos em contato.'
                : 'Orçamento recusado.',
        ]);
    }

    // ── Helpers ───────────────────────────────────────────────────────────────

    private function gerarNumero(int $empresaId): string
    {
        $ultimo = Orcamento::where('empresa_id', $empresaId)->max('id') ?? 0;
        return 'ORC-' . str_pad($ultimo + 1, 5, '0', STR_PAD_LEFT);
    }

    private function sincronizarItens(Orcamento $orcamento, array $produtos, array $servicos): void
    {
        // Remove itens antigos
        $orcamento->produtos()->delete();
        $orcamento->servicos()->delete();

        // Insere produtos
        foreach ($produtos as $item) {
            if (empty($item['produto_id']) || empty($item['quantidade'])) continue;
            $qtd      = (float) $item['quantidade'];
            $preco    = (float) $item['preco_unitario'];
            $desconto = (float) ($item['desconto'] ?? 0);
            OrcamentoProduto::create([
                'empresa_id'    => $orcamento->empresa_id,
                'orcamento_id'  => $orcamento->id,
                'produto_id'    => $item['produto_id'],
                'tecnico_id'    => $item['tecnico_id'] ?? null,
                'quantidade'    => $qtd,
                'preco_unitario'=> $preco,
                'desconto'      => $desconto,
                'subtotal'      => ($qtd * $preco) - $desconto,
            ]);
        }

        // Insere serviços
        foreach ($servicos as $item) {
            if (empty($item['servico_id']) || empty($item['quantidade'])) continue;
            $qtd      = (float) $item['quantidade'];
            $preco    = (float) $item['preco_unitario'];
            $desconto = (float) ($item['desconto'] ?? 0);
            OrcamentoServico::create([
                'empresa_id'    => $orcamento->empresa_id,
                'orcamento_id'  => $orcamento->id,
                'servico_id'    => $item['servico_id'],
                'tecnico_id'    => $item['tecnico_id'] ?? null,
                'quantidade'    => $qtd,
                'preco_unitario'=> $preco,
                'desconto'      => $desconto,
                'subtotal'      => ($qtd * $preco) - $desconto,
            ]);
        }
    }

    private function recalcularTotal(Orcamento $orcamento): void
    {
        $orcamento->refresh();
        $subtotalProdutos = $orcamento->produtos()->sum('subtotal');
        $subtotalServicos = $orcamento->servicos()->sum('subtotal');
        $subtotal         = $subtotalProdutos + $subtotalServicos;

        $desconto = $subtotal * ($orcamento->desconto_percentual / 100);
        $total    = $subtotal
            - $desconto
            + (float) $orcamento->frete
            + (float) $orcamento->guincho
            + (float) $orcamento->juros;

        $orcamento->update(['valor_total' => max(0, $total)]);
    }

    private function enviarWhatsAppOrcamento(Orcamento $orcamento): void
    {
        try {
            $empresa  = Empresa::find($orcamento->empresa_id);
            $cliente  = $orcamento->cliente;
            if (!$cliente || !$cliente->whatsapp) return;

            $mensagem = "Olá {$cliente->nome_completo}, como vai?\n\n"
                . "Você está recebendo um orçamento referente aos produtos e serviços solicitados em *{$empresa->nome_fantasia}*.\n\n"
                . "📋 Orçamento: *#{$orcamento->numero}*\n"
                . "💰 Valor: *R$ " . number_format($orcamento->valor_total, 2, ',', '.') . "*\n"
                . ($orcamento->validade ? "📅 Válido até: *" . \Carbon\Carbon::parse($orcamento->validade)->format('d/m/Y') . "*\n" : '')
                . "\n🔗 Link + Detalhes: {$orcamento->link_aprovacao}\n\n"
                . "_Estamos aguardando sua aprovação. Abra o link acima e, se estiver de acordo, assine e clique em APROVAR._";

            \App\Http\Controllers\Configuracoes\WhatsAppConfigController::enviar(
                $orcamento->empresa_id,
                $cliente->whatsapp,
                $mensagem
            );
        } catch (\Exception $e) {
            \Log::warning("WhatsApp orçamento falhou: " . $e->getMessage());
        }
    }

    private function formatarOrcamento(Orcamento $orcamento): array
    {
        return [
            'id'                  => $orcamento->id,
            'numero'              => $orcamento->numero,
            'status'              => $orcamento->status,
            'validade'            => $orcamento->validade?->format('Y-m-d'),
            'frete'               => $orcamento->frete,
            'guincho'             => $orcamento->guincho,
            'desconto_percentual' => $orcamento->desconto_percentual,
            'juros'               => $orcamento->juros,
            'valor_total'         => $orcamento->valor_total,
            'detalhes'            => $orcamento->detalhes,
            'link_aprovacao'      => $orcamento->link_aprovacao,
            'assinado_em'         => $orcamento->assinado_em?->format('d/m/Y H:i'),
            'cliente_id'          => $orcamento->cliente_id,
            'veiculo_id'          => $orcamento->veiculo_id,
            'tecnico_id'          => $orcamento->tecnico_id,
            'cliente'             => $orcamento->cliente ? [
                'id'   => $orcamento->cliente->id,
                'nome' => $orcamento->cliente->nome_completo ?? $orcamento->cliente->razao_social,
            ] : null,
            'veiculo'             => $orcamento->veiculo ? [
                'id'    => $orcamento->veiculo->id,
                'texto' => "{$orcamento->veiculo->placa} — {$orcamento->veiculo->marca} {$orcamento->veiculo->modelo}",
            ] : null,
            'produtos'            => $orcamento->produtos->map(fn($p) => [
                'id'             => $p->id,
                'produto_id'     => $p->produto_id,
                'nome'           => $p->produto?->titulo,
                'tecnico_id'     => $p->tecnico_id,
                'quantidade'     => $p->quantidade,
                'preco_unitario' => $p->preco_unitario,
                'desconto'       => $p->desconto,
                'subtotal'       => $p->subtotal,
            ]),
            'servicos'            => $orcamento->servicos->map(fn($s) => [
                'id'             => $s->id,
                'servico_id'     => $s->servico_id,
                'nome'           => $s->servico?->titulo,
                'tecnico_id'     => $s->tecnico_id,
                'quantidade'     => $s->quantidade,
                'preco_unitario' => $s->preco_unitario,
                'desconto'       => $s->desconto,
                'subtotal'       => $s->subtotal,
            ]),
        ];
    }

    private function autorizarEmpresa(int $empresaId): void
    {
        if ($empresaId !== $this->empresaId()) {
            abort(403, 'Acesso negado.');
        }
    }
}
