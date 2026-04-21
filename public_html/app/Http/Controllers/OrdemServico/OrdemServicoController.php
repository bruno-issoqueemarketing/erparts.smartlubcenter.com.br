<?php

namespace App\Http\Controllers\OrdemServico;

use App\Http\Controllers\Controller;
use App\Models\OrdemServico;
use App\Models\OrdemServicoProduto;
use App\Models\OrdemServicoServico;
use App\Models\OrdemServicoItemAvulso;
use App\Models\OrdemServicoProcedencia;
use App\Models\RequisicaoAlmoxarifado;
use App\Models\RequisicaoItem;
use App\Models\StatusOs;
use App\Models\Cliente;
use App\Models\Veiculo;
use App\Models\Tecnico;
use App\Models\Empresa;
use App\Models\Notificacao;
use App\Models\Produto;
use App\Models\Servico;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class OrdemServicoController extends Controller
{
    public function index(Request $request)
    {
        $empresaId = $this->empresaId();

        $query = OrdemServico::with(['cliente', 'veiculo', 'tecnico', 'statusOs', 'empresa'])
            ->where('empresa_id', $empresaId)
            ->orderBy('created_at', 'desc');

        if ($busca = $request->busca) {
            $query->where(function ($q) use ($busca) {
                $q->where('numero', 'like', "%{$busca}%")
                  ->orWhereHas('cliente', fn($c) =>
                      $c->where('nome_completo', 'like', "%{$busca}%")
                        ->orWhere('razao_social', 'like', "%{$busca}%")
                  )
                  ->orWhereHas('veiculo', fn($v) =>
                      $v->where('placa', 'like', "%{$busca}%")
                  );
            });
        }

        if ($request->filled('status_os_id')) {
            $query->where('status_os_id', $request->status_os_id);
        }

        if ($request->filled('tecnico_id')) {
            $query->where('tecnico_id', $request->tecnico_id);
        }

        if ($request->filled('periodo')) {
            match($request->periodo) {
                'hoje'   => $query->whereDate('created_at', today()),
                'semana' => $query->whereBetween('created_at', [now()->startOfWeek(), now()->endOfWeek()]),
                'mes'    => $query->whereMonth('created_at', now()->month)->whereYear('created_at', now()->year),
                default  => null,
            };
        }

        if ($request->filled('data_inicio') && $request->filled('data_fim')) {
            $query->whereBetween('created_at', [
                $request->data_inicio . ' 00:00:00',
                $request->data_fim . ' 23:59:59',
            ]);
        }

        $ordens    = $query->paginate(15)->withQueryString();
        $statusList= StatusOs::orderBy('nome')->get();
        $tecnicos  = Tecnico::where('empresa_id', $empresaId)->where('status', 'ativo')->orderBy('nome_completo')->get();
        $empresas  = Empresa::where('status', 'ativo')->orderBy('razao_social')->get();

        $totaisPorStatus = OrdemServico::where('empresa_id', $empresaId)
            ->selectRaw('status_os_id, COUNT(*) as total')
            ->groupBy('status_os_id')
            ->with('statusOs')
            ->get();

        return view('ordens-servico.index', compact('ordens', 'statusList', 'tecnicos', 'empresas', 'totaisPorStatus'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'cliente_id'          => ['required', 'exists:cliente,id'],
            'veiculo_id'          => ['nullable', 'exists:veiculo,id'],
            'tecnico_id'          => ['nullable', 'exists:tecnico,id'],
            'km'                  => ['nullable', 'integer', 'min:0'],
            'previsao_entrega'    => ['nullable', 'date'],
            'frete'               => ['nullable', 'numeric', 'min:0'],
            'guincho'             => ['nullable', 'numeric', 'min:0'],
            'desconto_percentual' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'juros'               => ['nullable', 'numeric', 'min:0'],
            'detalhes'            => ['nullable', 'string'],
            'observacoes'         => ['nullable', 'string'],
            'produtos'            => ['nullable', 'array'],
            'servicos'            => ['nullable', 'array'],
            'avulsos'             => ['nullable', 'array'],
            'procedencias'        => ['nullable', 'array'],
            'tipos_servico'       => ['nullable', 'array'],
        ]);

        DB::beginTransaction();
        try {
            $empresaId = $this->empresaId();

            // Busca status inicial "Aguardando Autorização"
            $statusInicial = StatusOs::where('nome', 'like', '%Aguardando%')->first()
                ?? StatusOs::first();

            $os = OrdemServico::create([
                'empresa_id'          => $empresaId,
                'numero'              => $this->gerarNumeroOs($empresaId),
                'cliente_id'          => $request->cliente_id,
                'veiculo_id'          => $request->veiculo_id,
                'tecnico_id'          => $request->tecnico_id,
                'status_os_id'        => $statusInicial->id,
                'km'                  => $request->km,
                'previsao_entrega'    => $request->previsao_entrega,
                'frete'               => (float) ($request->frete ?? 0),
                'guincho'             => (float) ($request->guincho ?? 0),
                'desconto_percentual' => (float) ($request->desconto_percentual ?? 0),
                'juros'               => (float) ($request->juros ?? 0),
                'detalhes'            => $request->detalhes,
                'observacoes'         => $request->observacoes,
                'token_assinatura'    => Str::random(64),
                'valor_total'         => 0,
                // Tipo de serviço
                'tipos_servico'           => $request->tipos_servico ?? [],
                'troca_oleo_tipo'         => $request->troca_oleo_tipo,
                'troca_oleo_proxima_km'   => $request->troca_oleo_proxima_km,
                'troca_oleo_proxima_data' => $request->troca_oleo_proxima_data ?: null,
                'troca_oleo_qtd_carter'   => $request->troca_oleo_qtd_carter,
                'troca_oleo_sobra'        => $request->troca_oleo_sobra,
                'troca_oleo_obs'          => $request->troca_oleo_obs,
                'revisao_proxima_km'      => $request->revisao_proxima_km,
                'revisao_proxima_data'    => $request->revisao_proxima_data ?: null,
                'revisao_obs'             => $request->revisao_obs,
                'correia_proxima_km'      => $request->correia_proxima_km,
                'correia_proxima_data'    => $request->correia_proxima_data ?: null,
                'correia_obs'             => $request->correia_obs,
            ]);

            $this->sincronizarItens($os, $request);
            $this->sincronizarProcedencias($os, $request);
            $this->recalcularTotal($os);

            // Cria requisição de almoxarifado se houver produtos
            $this->criarRequisicao($os, $request);

            DB::commit();

            // Envia WhatsApp solicitando autorização
            $this->enviarWhatsAppAutorizacao($os);

            return $this->jsonSucesso('Ordem de serviço criada com sucesso!', [
                'id'     => $os->id,
                'numero' => $os->numero,
            ], 201);

        } catch (\Exception $e) {
            DB::rollBack();
            return $this->jsonErro('Erro ao criar OS: ' . $e->getMessage());
        }
    }

    public function show(OrdemServico $ordemServico)
    {
        $this->autorizarEmpresa($ordemServico->empresa_id);
        $ordemServico->load([
            'cliente', 'veiculo', 'tecnico', 'empresa', 'statusOs',
            'produtos.produto.marca', 'produtos.tecnico',
            'servicos.servico', 'servicos.tecnico',
            'avulsos', 'avulsos.tecnico',
            'procedencias.fornecedor',
            'anexos',
        ]);

        if (request()->expectsJson()) {
            return $this->jsonSucesso('OS carregada.', $this->formatarOs($ordemServico));
        }

        $statusList = StatusOs::orderBy('nome')->get();
        $tecnicos   = Tecnico::where('empresa_id', $ordemServico->empresa_id)->where('status', 'ativo')->get();
        $empresas   = Empresa::where('status', 'ativo')->get();

        return view('ordens-servico.show', compact('ordemServico', 'statusList', 'tecnicos', 'empresas'));
    }

    public function update(Request $request, OrdemServico $ordemServico)
    {
        $this->autorizarEmpresa($ordemServico->empresa_id);

        $request->validate([
            'cliente_id'          => ['required', 'exists:cliente,id'],
            'veiculo_id'          => ['nullable', 'exists:veiculo,id'],
            'tecnico_id'          => ['nullable', 'exists:tecnico,id'],
            'status_os_id'        => ['nullable', 'exists:status_os,id'],
            'km'                  => ['nullable', 'integer', 'min:0'],
            'previsao_entrega'    => ['nullable', 'date'],
            'frete'               => ['nullable', 'numeric', 'min:0'],
            'guincho'             => ['nullable', 'numeric', 'min:0'],
            'desconto_percentual' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'juros'               => ['nullable', 'numeric', 'min:0'],
            'detalhes'            => ['nullable', 'string'],
            'observacoes'         => ['nullable', 'string'],
        ]);

        DB::beginTransaction();
        try {
            $ordemServico->update([
                'cliente_id'          => $request->cliente_id,
                'veiculo_id'          => $request->veiculo_id,
                'tecnico_id'          => $request->tecnico_id,
                'status_os_id'        => $request->status_os_id ?? $ordemServico->status_os_id,
                'km'                  => $request->km,
                'previsao_entrega'    => $request->previsao_entrega,
                'frete'               => (float) ($request->frete ?? 0),
                'guincho'             => (float) ($request->guincho ?? 0),
                'desconto_percentual' => (float) ($request->desconto_percentual ?? 0),
                'juros'               => (float) ($request->juros ?? 0),
                'detalhes'            => $request->detalhes,
                'observacoes'         => $request->observacoes,
                // Tipo de serviço
                'tipos_servico'           => $request->tipos_servico ?? [],
                'troca_oleo_tipo'         => $request->troca_oleo_tipo,
                'troca_oleo_proxima_km'   => $request->troca_oleo_proxima_km,
                'troca_oleo_proxima_data' => $request->troca_oleo_proxima_data ?: null,
                'troca_oleo_qtd_carter'   => $request->troca_oleo_qtd_carter,
                'troca_oleo_sobra'        => $request->troca_oleo_sobra,
                'troca_oleo_obs'          => $request->troca_oleo_obs,
                'revisao_proxima_km'      => $request->revisao_proxima_km,
                'revisao_proxima_data'    => $request->revisao_proxima_data ?: null,
                'revisao_obs'             => $request->revisao_obs,
                'correia_proxima_km'      => $request->correia_proxima_km,
                'correia_proxima_data'    => $request->correia_proxima_data ?: null,
                'correia_obs'             => $request->correia_obs,
            ]);

            if ($request->has('produtos') || $request->has('servicos') || $request->has('avulsos')) {
                $this->sincronizarItens($ordemServico, $request);
                $this->atualizarRequisicao($ordemServico, $request);
            }

            $this->recalcularTotal($ordemServico);

            if ($request->has('procedencias')) {
                $this->sincronizarProcedencias($ordemServico, $request);
            }

            DB::commit();
            return $this->jsonSucesso('OS atualizada com sucesso!', ['id' => $ordemServico->id]);
        } catch (\Exception $e) {
            DB::rollBack();
            return $this->jsonErro('Erro: ' . $e->getMessage());
        }
    }

    public function alterarStatus(Request $request, OrdemServico $ordemServico)
    {
        $this->autorizarEmpresa($ordemServico->empresa_id);
        $request->validate(['status_os_id' => ['required', 'exists:status_os,id']]);

        $statusAntigo = $ordemServico->statusOs->nome ?? '';
        $ordemServico->update(['status_os_id' => $request->status_os_id]);
        $statusNovo   = StatusOs::find($request->status_os_id)->nome;

        // Se veículo pronto → envia WhatsApp
        if (str_contains(strtolower($statusNovo), 'pronto') || str_contains(strtolower($statusNovo), 'concluí')) {
            $this->enviarWhatsAppVeiculoPronto($ordemServico);
        }

        return $this->jsonSucesso("Status alterado para: {$statusNovo}", ['status' => $statusNovo]);
    }

    public function veiculoPronto(OrdemServico $ordemServico)
    {
        $this->autorizarEmpresa($ordemServico->empresa_id);
        $this->enviarWhatsAppVeiculoPronto($ordemServico);
        return $this->jsonSucesso('Mensagem de veículo pronto enviada!');
    }

    public function finalizar(Request $request, OrdemServico $ordemServico)
    {
        $this->autorizarEmpresa($ordemServico->empresa_id);

        $statusFinal = StatusOs::where('nome', 'like', '%Aguardando Pagamento%')->first()
            ?? StatusOs::where('nome', 'like', '%Concluída%')->first()
            ?? StatusOs::orderBy('id', 'desc')->first();

        $ordemServico->update(['status_os_id' => $statusFinal->id]);

        // Gera lançamento financeiro
        $this->gerarFinanceiro($ordemServico);

        return $this->jsonSucesso('OS finalizada com sucesso!');
    }

    // ── Enviar OS ao Frente de Caixa ─────────────────────────────────────────

    public function enviarCaixa(OrdemServico $ordemServico)
    {
        $this->autorizarEmpresa($ordemServico->empresa_id);

        if ($ordemServico->no_caixa) {
            return $this->jsonErro('Esta OS já está no Frente de Caixa.');
        }

        // Garante que existe financeiro em aberto (gera se não tiver)
        $this->gerarFinanceiro($ordemServico);

        // Status "Aguardando Caixa" — cria se não existir
        $status = StatusOs::where('nome', 'like', '%Aguardando Caixa%')->first();
        if (!$status) {
            $status = StatusOs::create(['nome' => 'Aguardando Caixa', 'cor' => '#f59e0b']);
        }

        $ordemServico->update([
            'no_caixa'           => true,
            'enviada_ao_caixa_em'=> now(),
            'status_os_id'       => $status->id,
        ]);

        return $this->jsonSucesso('OS enviada ao Frente de Caixa com sucesso!');
    }

    // ── Página pública: assinatura digital ───────────────────────────────────

    public function paginaAssinatura(string $token)
    {
        $os = OrdemServico::where('token_assinatura', $token)
            ->with(['cliente', 'veiculo', 'empresa', 'produtos.produto', 'servicos.servico', 'avulsos'])
            ->firstOrFail();

        return view('ordens-servico.assinatura', compact('os'));
    }

    public function receberAssinatura(Request $request, string $token)
    {
        $os = OrdemServico::where('token_assinatura', $token)->firstOrFail();

        $request->validate([
            'assinatura' => ['required', 'string'],
            'aprovado'   => ['required', 'boolean'],
        ]);

        $statusNovo = $request->aprovado ? 'Serviço Autorizado' : 'Serviço Não-Autorizado';
        $status     = StatusOs::where('nome', 'like', "%{$statusNovo}%")->first();

        $os->update([
            'assinatura_digital' => $request->assinatura,
            'assinado_em'        => now(),
            'autorizado_em'      => $request->aprovado ? now() : null,
            'status_os_id'       => $status?->id ?? $os->status_os_id,
        ]);

        if ($request->aprovado) {
            // Notifica no sistema (sino)
            $this->notificarAssinatura($os);
        }

        return response()->json([
            'mensagem' => $request->aprovado
                ? 'Serviço autorizado! Em breve iniciaremos o atendimento.'
                : 'Entendemos. Nossa equipe entrará em contato.',
        ]);
    }

    // ── Requisição de almoxarifado ────────────────────────────────────────────

    private function criarRequisicao(OrdemServico $os, Request $request): void
    {
        $itensProduto  = collect($request->produtos ?? [])
            ->filter(fn($p) => !empty($p['produto_id']) && !empty($p['quantidade']));
        $itensAvulsoP  = collect($request->avulsos ?? [])
            ->filter(fn($a) => ($a['tipo'] ?? 'produto') === 'produto' && !empty($a['descricao']));

        if ($itensProduto->isEmpty() && $itensAvulsoP->isEmpty()) return;

        $req = RequisicaoAlmoxarifado::create([
            'empresa_id' => $os->empresa_id,
            'os_id'      => $os->id,
            'tecnico_id' => $os->tecnico_id,
            'usuario_id' => auth()->id(),
            'numero'     => $this->gerarNumeroReq(),
            'status'     => 'aguardando',
        ]);

        foreach ($itensProduto as $item) {
            $produto = Produto::find($item['produto_id']);
            RequisicaoItem::create([
                'requisicao_id' => $req->id,
                'produto_id'    => $item['produto_id'],
                'descricao'     => $produto?->titulo ?? "Produto #{$item['produto_id']}",
                'quantidade'    => (float) $item['quantidade'],
                'unidade'       => 'un',
                'status_item'   => 'pendente',
            ]);
        }

        foreach ($itensAvulsoP as $item) {
            RequisicaoItem::create([
                'requisicao_id' => $req->id,
                'produto_id'    => null,
                'descricao'     => $item['descricao'] . ' (avulso)',
                'quantidade'    => (float) ($item['quantidade'] ?? 1),
                'unidade'       => 'un',
                'status_item'   => 'pendente',
            ]);
        }
    }

    private function atualizarRequisicao(OrdemServico $os, Request $request): void
    {
        // Remove requisições pendentes e recria
        $os->requisicoes()->where('status', 'aguardando')->delete();
        $this->criarRequisicao($os, $request);
    }

    // ── Helpers privados ──────────────────────────────────────────────────────

    private function sincronizarProcedencias(OrdemServico $os, Request $request): void
    {
        $os->procedencias()->delete();

        foreach ((array) ($request->input('procedencias') ?? []) as $item) {
            if (!is_array($item)) continue;
            // Ignora linhas completamente vazias
            if (empty($item['numero_nota_fiscal']) && empty($item['fornecedor_id'])) continue;

            OrdemServicoProcedencia::create([
                'os_id'              => $os->id,
                'numero_nota_fiscal' => $item['numero_nota_fiscal'] ?? null,
                'data_nota'          => !empty($item['data_nota']) ? $item['data_nota'] : null,
                'fornecedor_id'      => !empty($item['fornecedor_id']) ? (int) $item['fornecedor_id'] : null,
                'observacoes'        => $item['observacoes'] ?? null,
            ]);
        }
    }

    private function sincronizarItens(OrdemServico $os, Request $request): void
    {
        $os->produtos()->delete();
        $os->servicos()->delete();
        $os->avulsos()->delete();

        foreach (($request->produtos ?? []) as $item) {
            if (empty($item['produto_id']) || empty($item['quantidade'])) continue;
            $qtd      = (float) $item['quantidade'];
            $preco    = (float) str_replace(',', '.', $item['preco_unitario'] ?? 0);
            $desconto = (float) str_replace(',', '.', $item['desconto'] ?? 0);
            OrdemServicoProduto::create([
                'empresa_id'    => $os->empresa_id,
                'os_id'         => $os->id,
                'produto_id'    => $item['produto_id'],
                'tecnico_id'    => $item['tecnico_id'] ?? null,
                'quantidade'    => $qtd,
                'preco_unitario'=> $preco,
                'desconto'      => $desconto,
                'subtotal'      => ($qtd * $preco) - $desconto,
                'autorizado'    => false,
            ]);
        }

        foreach (($request->servicos ?? []) as $item) {
            if (empty($item['servico_id']) || empty($item['quantidade'])) continue;
            $qtd      = (float) $item['quantidade'];
            $preco    = (float) str_replace(',', '.', $item['preco_unitario'] ?? 0);
            $desconto = (float) str_replace(',', '.', $item['desconto'] ?? 0);
            OrdemServicoServico::create([
                'empresa_id'    => $os->empresa_id,
                'os_id'         => $os->id,
                'servico_id'    => $item['servico_id'],
                'tecnico_id'    => $item['tecnico_id'] ?? null,
                'quantidade'    => $qtd,
                'preco_unitario'=> $preco,
                'desconto'      => $desconto,
                'subtotal'      => ($qtd * $preco) - $desconto,
                'autorizado'    => false,
            ]);
        }

        foreach (($request->avulsos ?? []) as $item) {
            if (empty($item['descricao'])) continue;
            $qtd      = (float) ($item['quantidade'] ?? 1);
            $preco    = (float) str_replace(',', '.', $item['preco_unitario'] ?? 0);
            $desconto = (float) str_replace(',', '.', $item['desconto'] ?? 0);
            OrdemServicoItemAvulso::create([
                'empresa_id'    => $os->empresa_id,
                'os_id'         => $os->id,
                'tecnico_id'    => $item['tecnico_id'] ?? null,
                'tipo'          => $item['tipo'] ?? 'produto',
                'descricao'     => $item['descricao'],
                'quantidade'    => $qtd,
                'preco_unitario'=> $preco,
                'desconto'      => $desconto,
                'subtotal'      => ($qtd * $preco) - $desconto,
                'autorizado'    => false,
            ]);
        }
    }

    private function recalcularTotal(OrdemServico $os): void
    {
        $os->refresh();
        $sub = $os->produtos()->sum('subtotal')
             + $os->servicos()->sum('subtotal')
             + $os->avulsos()->sum('subtotal');

        $desc  = $sub * ($os->desconto_percentual / 100);
        $total = $sub - $desc + (float)$os->frete + (float)$os->guincho + (float)$os->juros;

        $os->update(['valor_total' => max(0, $total)]);
    }

    private function gerarNumeroOs(int $empresaId): string
    {
        $ultimo = OrdemServico::where('empresa_id', $empresaId)->max('id') ?? 0;
        return 'OS-' . str_pad($ultimo + 1, 5, '0', STR_PAD_LEFT);
    }

    private function gerarNumeroReq(): string
    {
        $ultimo = RequisicaoAlmoxarifado::max('id') ?? 0;
        return 'REQ-' . str_pad($ultimo + 1, 5, '0', STR_PAD_LEFT);
    }

    private function gerarFinanceiro(OrdemServico $os): void
    {
        try {
            \App\Models\Financeiro::create([
                'empresa_id'     => $os->empresa_id,
                'tipo'           => 'receita',
                'origem'         => 'os',
                'origem_id'      => $os->id,
                'cliente_id'     => $os->cliente_id,
                'descricao'      => "OS #{$os->numero}",
                'valor'          => $os->valor_total,
                'status'         => 'em_aberto',
                'data_vencimento'=> today(),
            ]);
        } catch (\Exception $e) {
            \Log::warning("Financeiro OS falhou: " . $e->getMessage());
        }
    }

    private function enviarWhatsAppAutorizacao(OrdemServico $os): void
    {
        try {
            $cliente = $os->cliente;
            $empresa = Empresa::find($os->empresa_id);
            if (!$cliente?->whatsapp) return;

            $link = route('os.assinar', $os->token_assinatura);
            $msg  = "Olá *{$cliente->nome_completo}*! 👋\n\n"
                . "Uma Ordem de Serviço foi aberta em *{$empresa->nome_fantasia}*.\n\n"
                . "🔧 *OS #{$os->numero}*\n"
                . ($os->veiculo ? "🚗 {$os->veiculo->marca} {$os->veiculo->modelo} - {$os->veiculo->placa}\n" : '')
                . "💰 Valor estimado: *R$ " . number_format($os->valor_total, 2, ',', '.') . "*\n\n"
                . "📋 Para autorizar o serviço, acesse o link abaixo e assine digitalmente:\n{$link}\n\n"
                . "_Você pode autorizar parcialmente selecionando os itens desejados._";

            \App\Http\Controllers\Configuracoes\WhatsAppConfigController::enviar(
                $os->empresa_id, $cliente->whatsapp, $msg
            );
        } catch (\Exception $e) {}
    }

    private function enviarWhatsAppVeiculoPronto(OrdemServico $os): void
    {
        try {
            $os->load(['cliente', 'veiculo', 'empresa']);
            $cliente = $os->cliente;
            $empresa = $os->empresa;
            if (!$cliente?->whatsapp) return;

            $msg = "Olá *{$cliente->nome_completo}*, boas notícias! 🎉\n\n"
                . "O veículo *{$os->veiculo?->marca} {$os->veiculo?->modelo}* "
                . "({$os->veiculo?->placa}) ficou pronto!\n\n"
                . "🔧 Ordem de Serviço: *#{$os->numero}*\n"
                . "💰 Valor: *R$ " . number_format($os->valor_total, 2, ',', '.') . "*\n\n"
                . "_Obrigado por confiar na {$empresa->nome_fantasia}! Em caso de dúvidas estamos à disposição._";

            \App\Http\Controllers\Configuracoes\WhatsAppConfigController::enviar(
                $os->empresa_id, $cliente->whatsapp, $msg
            );
        } catch (\Exception $e) {}
    }

    private function notificarAssinatura(OrdemServico $os): void
    {
        try {
            $nomeCliente = $os->cliente?->nome_completo ?? $os->cliente?->razao_social ?? 'Cliente';
            $titulo      = "OS #{$os->numero} autorizada";
            $mensagem    = "{$nomeCliente} autorizou a OS.";
            $link        = route('os.show', $os->id);

            // Notifica no sino (sistema)
            $usuarios = \App\Models\Usuario::whereHas('empresas', fn($q) => $q->where('empresa.id', $os->empresa_id))
                ->where('status', 'ativo')
                ->get();

            foreach ($usuarios as $usuario) {
                Notificacao::create([
                    'empresa_id' => $os->empresa_id,
                    'usuario_id' => $usuario->id,
                    'tipo'       => 'assinatura_os',
                    'titulo'     => $titulo,
                    'mensagem'   => $mensagem,
                    'link'       => $link,
                ]);
            }

            // Notificação push (browser)
            \App\Http\Controllers\PushSubscriptionController::enviarParaEmpresa(
                $os->empresa_id,
                $titulo,
                $mensagem,
                $link
            );
        } catch (\Exception $e) {}
    }

    private function formatarOs(OrdemServico $os): array
    {
        return [
            'id'                  => $os->id,
            'numero'              => $os->numero,
            'status_os_id'        => $os->status_os_id,
            'status'              => $os->statusOs?->nome,
            'status_cor'          => $os->statusOs?->cor,
            'cliente_id'          => $os->cliente_id,
            'veiculo_id'          => $os->veiculo_id,
            'tecnico_id'          => $os->tecnico_id,
            'km'                  => $os->km,
            'previsao_entrega'    => $os->previsao_entrega?->format('Y-m-d\TH:i'),
            'frete'               => $os->frete,
            'guincho'             => $os->guincho,
            'desconto_percentual' => $os->desconto_percentual,
            'juros'               => $os->juros,
            'valor_total'         => $os->valor_total,
            'detalhes'            => $os->detalhes,
            'observacoes'         => $os->observacoes,
            'assinado_em'         => $os->assinado_em?->format('d/m/Y H:i'),
            'cliente'             => $os->cliente ? ['id' => $os->cliente->id, 'nome' => $os->cliente->nome_completo ?? $os->cliente->razao_social] : null,
            'veiculo'             => $os->veiculo  ? ['id' => $os->veiculo->id, 'texto' => "{$os->veiculo->placa} — {$os->veiculo->marca} {$os->veiculo->modelo}"] : null,
            'produtos'            => $os->produtos->map(fn($p) => [
                'id' => $p->id, 'produto_id' => $p->produto_id, 'nome' => $p->produto?->titulo,
                'tecnico_id' => $p->tecnico_id, 'quantidade' => $p->quantidade,
                'preco_unitario' => $p->preco_unitario, 'desconto' => $p->desconto, 'subtotal' => $p->subtotal,
            ]),
            'servicos'            => $os->servicos->map(fn($s) => [
                'id' => $s->id, 'servico_id' => $s->servico_id, 'nome' => $s->servico?->titulo,
                'tecnico_id' => $s->tecnico_id, 'quantidade' => $s->quantidade,
                'preco_unitario' => $s->preco_unitario, 'desconto' => $s->desconto, 'subtotal' => $s->subtotal,
            ]),
            'avulsos'             => $os->avulsos->map(fn($a) => [
                'id' => $a->id, 'tipo' => $a->tipo, 'descricao' => $a->descricao,
                'tecnico_id' => $a->tecnico_id, 'quantidade' => $a->quantidade,
                'preco_unitario' => $a->preco_unitario, 'desconto' => $a->desconto, 'subtotal' => $a->subtotal,
            ]),
            'procedencias'        => $os->procedencias->map(fn($p) => [
                'id'               => $p->id,
                'numero_nota_fiscal'=> $p->numero_nota_fiscal,
                'data_nota'        => $p->data_nota?->format('Y-m-d'),
                'fornecedor_id'    => $p->fornecedor_id,
                'fornecedor_nome'  => $p->fornecedor?->nome_fantasia ?? $p->fornecedor?->razao_social ?? $p->fornecedor?->nome_completo,
                'observacoes'      => $p->observacoes,
            ]),
            // Tipo de serviço
            'tipos_servico'           => $os->tipos_servico ?? [],
            'troca_oleo_tipo'         => $os->troca_oleo_tipo,
            'troca_oleo_proxima_km'   => $os->troca_oleo_proxima_km,
            'troca_oleo_proxima_data' => $os->troca_oleo_proxima_data?->format('Y-m-d'),
            'troca_oleo_qtd_carter'   => $os->troca_oleo_qtd_carter,
            'troca_oleo_sobra'        => $os->troca_oleo_sobra,
            'troca_oleo_obs'          => $os->troca_oleo_obs,
            'revisao_proxima_km'      => $os->revisao_proxima_km,
            'revisao_proxima_data'    => $os->revisao_proxima_data?->format('Y-m-d'),
            'revisao_obs'             => $os->revisao_obs,
            'correia_proxima_km'      => $os->correia_proxima_km,
            'correia_proxima_data'    => $os->correia_proxima_data?->format('Y-m-d'),
            'correia_obs'             => $os->correia_obs,
        ];
    }

    private function autorizarEmpresa(int $empresaId): void
    {
        if ($empresaId !== $this->empresaId()) abort(403);
    }
}
