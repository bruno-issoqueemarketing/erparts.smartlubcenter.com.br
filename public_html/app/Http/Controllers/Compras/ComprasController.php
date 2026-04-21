<?php

namespace App\Http\Controllers\Compras;

use App\Http\Controllers\Controller;
use App\Models\Compra;
use App\Models\CompraXmlItem;
use App\Models\CompraFatura;
use App\Models\CompraProduto;
use App\Models\Fornecedor;
use App\Models\Produto;
use App\Models\Estoque;
use App\Models\Financeiro;
use App\Models\Empresa;
use App\Services\SefazDFeService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use SimpleXMLElement;

class ComprasController extends Controller
{
    // ── Lista de Compras ──────────────────────────────────────────────────────

    public function lista(Request $request)
    {
        $empresaId = $this->empresaId();

        $query = Compra::with(['fornecedor'])
            ->where('empresa_id', $empresaId)
            ->where('status', 'processada')
            ->orderBy('data_emissao', 'desc');

        if ($busca = $request->busca) {
            $query->where(function ($q) use ($busca) {
                $q->where('numero_nf', 'like', "%{$busca}%")
                  ->orWhere('chave_acesso', 'like', "%{$busca}%")
                  ->orWhereHas('fornecedor', fn($f) =>
                      $f->where('razao_social', 'like', "%{$busca}%")
                        ->orWhere('nome_fantasia', 'like', "%{$busca}%")
                  );
            });
        }

        if ($request->filled('periodo')) {
            match($request->periodo) {
                'hoje'  => $query->whereDate('data_emissao', today()),
                'mes'   => $query->whereMonth('data_emissao', now()->month),
                'ano'   => $query->whereYear('data_emissao', now()->year),
                default => null,
            };
        }

        $compras = $query->paginate(15)->withQueryString();

        return view('compras.lista.index', compact('compras'));
    }

    public function verCompra(Compra $compra)
    {
        $this->autorizarEmpresa($compra->empresa_id);
        $compra->load(['fornecedor', 'itens.produto', 'faturas', 'usuario']);

        return $this->jsonSucesso('Compra carregada.', [
            'id'                => $compra->id,
            'numero_nf'         => $compra->numero_nf,
            'serie_nf'          => $compra->serie_nf,
            'chave_acesso'      => $compra->chave_acesso,
            'data_emissao'      => $compra->data_emissao?->format('d/m/Y'),
            'data_entrada'      => $compra->data_entrada?->format('d/m/Y H:i'),
            'valor_total'       => $compra->valor_total,
            'valor_frete'       => $compra->valor_frete,
            'valor_desconto'    => $compra->valor_desconto,
            'valor_ipi'         => $compra->valor_ipi,
            'manifestacao'      => $compra->manifestacao,
            'status'            => $compra->status,
            'fornecedor'        => $compra->fornecedor ? [
                'id'            => $compra->fornecedor->id,
                'razao_social'  => $compra->fornecedor->razao_social,
                'cnpj'          => $compra->fornecedor->cnpj,
            ] : null,
            'itens'             => $compra->itens->map(fn($i) => [
                'id'             => $i->id,
                'descricao_xml'  => $i->descricao_xml,
                'codigo_xml'     => $i->codigo_xml,
                'ncm'            => $i->ncm,
                'quantidade'     => $i->quantidade,
                'preco_unitario' => $i->preco_unitario,
                'subtotal'       => $i->subtotal,
                'produto_id'     => $i->produto_id,
                'produto_nome'   => $i->produto?->titulo,
            ]),
            'faturas'           => $compra->faturas->map(fn($f) => [
                'numero'     => $f->numero,
                'vencimento' => $f->vencimento?->format('d/m/Y'),
                'valor'      => $f->valor,
                'status'     => $f->status,
            ]),
        ]);
    }

    // ── Radar de XML (NF-e emitidas para a empresa) ───────────────────────────

    public function radar(Request $request)
    {
        $empresaId = $this->empresaId();

        $query = Compra::with(['fornecedor'])
            ->where('empresa_id', $empresaId)
            ->whereNotNull('chave_acesso')
            ->orderBy('created_at', 'desc');

        if ($busca = $request->busca) {
            $query->where(function ($q) use ($busca) {
                $q->where('numero_nf', 'like', "%{$busca}%")
                  ->orWhere('chave_acesso', 'like', "%{$busca}%")
                  ->orWhereHas('fornecedor', fn($f) =>
                      $f->where('razao_social', 'like', "%{$busca}%")
                  );
            });
        }

        if ($request->filled('manifestacao')) {
            $query->where('manifestacao', $request->manifestacao);
        }

        $compras = $query->paginate(20)->withQueryString();

        return view('compras.radar.index', compact('compras'));
    }

    public function manifestar(Request $request, Compra $compra)
    {
        $this->autorizarEmpresa($compra->empresa_id);
        $request->validate([
            'tipo' => ['required', 'in:ciente,autorizado,desconhecido,nao_realizada'],
        ]);

        $compra->update(['manifestacao' => $request->tipo]);

        return $this->jsonSucesso('Manifestação registrada: ' . $request->tipo);
    }

    // ── XML Manual ────────────────────────────────────────────────────────────

    public function xmlManual()
    {
        return view('compras.xml-manual.index');
    }

    public function lerXml(Request $request)
    {
        $request->validate([
            'xml' => ['required', 'file', 'mimes:xml,txt', 'max:10240'],
        ]);

        try {
            $conteudo = file_get_contents($request->file('xml')->getRealPath());
            $dados    = $this->parsearNfe($conteudo);

            return $this->jsonSucesso('XML lido com sucesso!', $dados);

        } catch (\Exception $e) {
            return $this->jsonErro('Erro ao ler XML: ' . $e->getMessage());
        }
    }

    // ── Dar Entrada (processar NF) ────────────────────────────────────────────

    public function entradaForm(Request $request)
    {
        $empresaId = $this->empresaId();
        $empresas  = Empresa::where('status', 'ativo')->get();
        $compraId  = $request->compra_id;
        $compra    = $compraId ? Compra::with(['fornecedor','itens.produto','faturas'])->find($compraId) : null;

        return view('compras.entrada.index', compact('empresas', 'compra'));
    }

    public function darEntrada(Request $request)
    {
        $request->validate([
            'empresa_id'     => ['required', 'exists:empresa,id'],
            'fornecedor_id'  => ['nullable', 'exists:fornecedor,id'],
            'numero_nf'      => ['nullable', 'string', 'max:30'],
            'serie_nf'       => ['nullable', 'string', 'max:10'],
            'chave_acesso'   => ['nullable', 'string', 'size:44'],
            'data_emissao'   => ['nullable', 'date'],
            'valor_total'    => ['required', 'numeric', 'min:0'],
            'valor_frete'    => ['nullable', 'numeric', 'min:0'],
            'valor_desconto' => ['nullable', 'numeric', 'min:0'],
            'valor_ipi'      => ['nullable', 'numeric', 'min:0'],
            'itens'          => ['required', 'array', 'min:1'],
            'itens.*.descricao_xml' => ['required', 'string'],
            'itens.*.quantidade'   => ['required', 'numeric', 'min:0.001'],
            'itens.*.preco_unitario'=> ['required', 'numeric', 'min:0'],
            'faturas'        => ['nullable', 'array'],
        ]);

        DB::beginTransaction();
        try {
            $empresaId = $this->empresaId();

            // Cria ou atualiza a compra
            $compra = Compra::updateOrCreate(
                ['chave_acesso' => $request->chave_acesso ?: null, 'empresa_id' => $empresaId],
                [
                    'empresa_id'          => $empresaId,
                    'fornecedor_id'       => $request->fornecedor_id,
                    'numero_nf'           => $request->numero_nf,
                    'serie_nf'            => $request->serie_nf,
                    'chave_acesso'        => $request->chave_acesso ?: null,
                    'data_emissao'        => $request->data_emissao,
                    'data_entrada'        => now(),
                    'valor_total'         => (float) $request->valor_total,
                    'valor_frete'         => (float) ($request->valor_frete ?? 0),
                    'valor_desconto'      => (float) ($request->valor_desconto ?? 0),
                    'valor_ipi'           => (float) ($request->valor_ipi ?? 0),
                    'deposito_empresa_id' => $request->empresa_id,
                    'status'              => 'processada',
                    'usuario_id'          => auth()->id(),
                    'manifestacao'        => 'autorizado',
                ]
            );

            // Remove itens anteriores e reinserir
            $compra->itens()->delete();
            $compra->produtos()->delete();

            foreach ($request->itens as $itemData) {
                $produtoId   = $itemData['produto_id']    ?? null;
                $precoUnit   = (float) ($itemData['preco_unitario'] ?? 0);
                $qtd         = (float) $itemData['quantidade'];

                // Fracionamento: 1 CX com fator=24 → 24 UN no estoque
                $fator       = max(1.0, (float) ($itemData['fator_conversao'] ?? 1));
                $qtdEstoque  = $qtd * $fator;

                // Preço de custo por unidade avulsa
                $precoCustoEmbalagem = (float) ($itemData['preco_custo_editado'] ?? $precoUnit);
                $precoCustoUnit      = $fator > 1
                    ? $precoCustoEmbalagem / $fator
                    : $precoCustoEmbalagem;

                // Cria item XML (registra a embalagem original + fator)
                CompraXmlItem::create([
                    'compra_id'           => $compra->id,
                    'empresa_id'          => $empresaId,
                    'codigo_xml'          => $itemData['codigo_xml'] ?? null,
                    'codigo_barras'       => $itemData['codigo_barras'] ?? null,
                    'descricao_xml'       => $itemData['descricao_xml'],
                    'ncm'                 => $itemData['ncm'] ?? null,
                    'cfop'                => $itemData['cfop'] ?? null,
                    'unidade'             => $itemData['unidade'] ?? 'un',
                    'fator_conversao'     => $fator,
                    'quantidade'          => $qtd,
                    'preco_unitario'      => $precoUnit,
                    'valor_ipi'           => (float) ($itemData['valor_ipi'] ?? 0),
                    'valor_icms'          => (float) ($itemData['valor_icms'] ?? 0),
                    'subtotal'            => $qtd * $precoUnit,
                    'produto_id'          => $produtoId,
                    'preco_custo_editado' => $precoCustoUnit,
                ]);

                if ($produtoId) {
                    // Cria vínculo na tabela compra_produto (em unidades fracionadas)
                    CompraProduto::create([
                        'empresa_id'    => $empresaId,
                        'compra_id'     => $compra->id,
                        'produto_id'    => $produtoId,
                        'quantidade'    => $qtdEstoque,
                        'preco_unitario'=> $precoCustoUnit,
                        'subtotal'      => $qtdEstoque * $precoCustoUnit,
                    ]);

                    // Dá entrada no estoque (quantidade já fracionada em unidades)
                    Estoque::firstOrCreate(
                        ['produto_id' => $produtoId, 'empresa_id' => $request->empresa_id],
                        ['quantidade' => 0]
                    )->increment('quantidade', $qtdEstoque);

                    // Atualiza preço de custo por unidade avulsa
                    Produto::where('id', $produtoId)->update(['preco_custo' => $precoCustoUnit]);
                }
            }

            // Processa faturas (contas a pagar)
            if (!empty($request->faturas)) {
                $compra->faturas()->delete();
                foreach ($request->faturas as $fatData) {
                    CompraFatura::create([
                        'compra_id'  => $compra->id,
                        'empresa_id' => $empresaId,
                        'numero'     => $fatData['numero'] ?? 1,
                        'vencimento' => $fatData['vencimento'],
                        'valor'      => (float) $fatData['valor'],
                        'status'     => 'aberto',
                    ]);

                    // Gera contas a pagar no financeiro
                    Financeiro::create([
                        'empresa_id'      => $empresaId,
                        'tipo'            => 'pagar',
                        'origem'          => 'compra',
                        'origem_id'       => $compra->id,
                        'fornecedor_id'   => $request->fornecedor_id,
                        'descricao'       => "NF #{$request->numero_nf} — {$compra->fornecedor?->razao_social}",
                        'valor'           => (float) $fatData['valor'],
                        'parcela_atual'   => $fatData['numero'] ?? 1,
                        'total_parcelas'  => count($request->faturas),
                        'data_emissao'    => $request->data_emissao ?? today(),
                        'data_vencimento' => $fatData['vencimento'],
                        'status'          => 'aberto',
                    ]);
                }
            }

            DB::commit();

            return $this->jsonSucesso('Entrada de estoque realizada com sucesso!', [
                'id'       => $compra->id,
                'numero_nf'=> $compra->numero_nf,
            ]);

        } catch (\Exception $e) {
            DB::rollBack();
            return $this->jsonErro('Erro ao dar entrada: ' . $e->getMessage());
        }
    }

    // ── Editar itens de uma compra já processada ─────────────────────────────

    public function editarItensForm(Compra $compra)
    {
        $this->autorizarEmpresa($compra->empresa_id);
        $compra->load(['fornecedor', 'itens.produto']);

        return $this->jsonSucesso('Itens carregados.', [
            'id'        => $compra->id,
            'numero_nf' => $compra->numero_nf,
            'fornecedor'=> $compra->fornecedor?->razao_social,
            'itens'     => $compra->itens->map(fn($i) => [
                'id'                 => $i->id,
                'descricao_xml'      => $i->descricao_xml,
                'codigo_xml'         => $i->codigo_xml,
                'quantidade'         => $i->quantidade,
                'fator_conversao'    => $i->fator_conversao,
                'preco_unitario'     => $i->preco_unitario,
                'preco_custo_editado'=> $i->preco_custo_editado,
                'produto_id'         => $i->produto_id,
                'produto_nome'       => $i->produto?->titulo,
            ]),
        ]);
    }

    public function salvarEdicaoItens(Request $request, Compra $compra)
    {
        $this->autorizarEmpresa($compra->empresa_id);

        $request->validate([
            'itens'                       => ['required', 'array', 'min:1'],
            'itens.*.id'                  => ['required', 'exists:compra_xml_item,id'],
            'itens.*.produto_id'          => ['nullable', 'exists:produto,id'],
            'itens.*.preco_custo_editado' => ['nullable', 'numeric', 'min:0'],
        ]);

        DB::beginTransaction();
        try {
            $empresaId = $compra->empresa_id;

            foreach ($request->itens as $itemData) {
                $xmlItem = CompraXmlItem::where('id', $itemData['id'])
                    ->where('compra_id', $compra->id)
                    ->firstOrFail();

                $novoProdutoId  = $itemData['produto_id'] ?? null;
                $velhosProdutoId = $xmlItem->produto_id;

                // Nada mudou — pula
                if ($novoProdutoId == $velhosProdutoId) {
                    // Atualiza só o preço de custo se informado
                    if (isset($itemData['preco_custo_editado'])) {
                        $xmlItem->update(['preco_custo_editado' => (float) $itemData['preco_custo_editado']]);
                    }
                    continue;
                }

                $qtdEstoque = $xmlItem->quantidade * max(1.0, (float) $xmlItem->fator_conversao);
                $novoCusto  = isset($itemData['preco_custo_editado'])
                    ? (float) $itemData['preco_custo_editado']
                    : $xmlItem->preco_custo_editado;

                // 1. Reverte estoque do produto anterior
                if ($velhosProdutoId) {
                    $estoqueAntigo = Estoque::where('produto_id', $velhosProdutoId)
                        ->where('empresa_id', $empresaId)
                        ->first();
                    if ($estoqueAntigo) {
                        $estoqueAntigo->decrement('quantidade', $qtdEstoque);
                    }
                    // Remove vínculo compra_produto do produto antigo
                    CompraProduto::where('compra_id', $compra->id)
                        ->where('produto_id', $velhosProdutoId)
                        ->delete();
                }

                // 2. Aplica estoque no novo produto
                if ($novoProdutoId) {
                    Estoque::firstOrCreate(
                        ['produto_id' => $novoProdutoId, 'empresa_id' => $empresaId],
                        ['quantidade' => 0]
                    )->increment('quantidade', $qtdEstoque);

                    CompraProduto::create([
                        'empresa_id'     => $empresaId,
                        'compra_id'      => $compra->id,
                        'produto_id'     => $novoProdutoId,
                        'quantidade'     => $qtdEstoque,
                        'preco_unitario' => $novoCusto,
                        'subtotal'       => $qtdEstoque * $novoCusto,
                    ]);

                    Produto::where('id', $novoProdutoId)->update(['preco_custo' => $novoCusto]);
                }

                // 3. Atualiza item XML
                $xmlItem->update([
                    'produto_id'          => $novoProdutoId,
                    'preco_custo_editado' => $novoCusto,
                ]);
            }

            DB::commit();
            return $this->jsonSucesso('Itens da compra atualizados com sucesso!');

        } catch (\Exception $e) {
            DB::rollBack();
            return $this->jsonErro('Erro ao salvar: ' . $e->getMessage());
        }
    }

    // ── Buscar NF por Chave de Acesso ────────────────────────────────────────

    public function buscarPorChave(Request $request)
    {
        $chave = preg_replace('/\D/', '', $request->chave ?? '');

        if (strlen($chave) !== 44) {
            return $this->jsonErro('Chave de acesso inválida. Deve ter 44 dígitos.');
        }

        $empresaId = $this->empresaId();

        $compra = Compra::where('empresa_id', $empresaId)
            ->where('chave_acesso', $chave)
            ->first();

        if ($compra) {
            return $this->jsonSucesso('Nota já cadastrada no sistema.', [
                'existe'     => true,
                'compra_id'  => $compra->id,
                'numero_nf'  => $compra->numero_nf,
                'status'     => $compra->status,
                'entrada_url'=> route('compras.entrada', ['compra_id' => $compra->id]),
                'ver_url'    => null,
            ]);
        }

        // Não existe ainda — cria rascunho com a chave para pré-preencher a entrada
        $rascunho = Compra::create([
            'empresa_id'   => $empresaId,
            'chave_acesso' => $chave,
            'status'       => 'rascunho',
            'manifestacao' => 'nao_realizada',
            'valor_total'  => 0,
        ]);

        return $this->jsonSucesso('Chave válida. Preencha os dados da nota.', [
            'existe'     => false,
            'compra_id'  => $rascunho->id,
            'entrada_url'=> route('compras.entrada', ['compra_id' => $rascunho->id]),
        ]);
    }

    // ── Consultar SEFAZ (DFe) ─────────────────────────────────────────────────

    public function consultarSefaz(Request $request)
    {
        $request->validate([
            'tipo'  => ['required', 'in:chave,nsu,hoje,7dias,3meses'],
            'chave' => ['nullable', 'string', 'size:44'],
            'nsu'   => ['nullable', 'string', 'max:15'],
        ]);

        $empresaId = $this->empresaId();
        $empresa   = Empresa::findOrFail($empresaId);

        if (empty($empresa->cnpj)) {
            return $this->jsonErro('CNPJ da empresa não cadastrado. Configure em Configurações > Empresa.');
        }

        $sefaz = new SefazDFeService($empresa);

        $resultado = match ($request->tipo) {
            'chave'  => $sefaz->consultarPorChave(preg_replace('/\D/', '', $request->chave ?? '')),
            'nsu'    => $sefaz->consultarNsu($request->nsu ?? '0'),
            'hoje'   => $sefaz->consultarPeriodo('hoje',   3),
            '7dias'  => $sefaz->consultarPeriodo('7dias',  4),
            '3meses' => $sefaz->consultarPeriodo('3meses', 5),
        };

        if (!$resultado['sucesso']) {
            return $this->jsonErro($resultado['mensagem'] ?? 'Erro ao consultar SEFAZ.');
        }

        // Atualiza o último NSU consultado da empresa
        if (!empty($resultado['ultimo_nsu']) && $resultado['ultimo_nsu'] > $empresa->radar_ultimo_nsu) {
            $empresa->update(['radar_ultimo_nsu' => $resultado['ultimo_nsu']]);
        }

        // Enriquece cada documento com status de importação no sistema
        $documentos = [];
        foreach ($resultado['documentos'] as $doc) {
            if (empty($doc['chave_acesso']) || $doc['tipo'] === 'evento') {
                continue;
            }

            $chave  = $doc['chave_acesso'];
            $compra = Compra::where('empresa_id', $empresaId)
                ->where('chave_acesso', $chave)
                ->first();

            $doc['compra_id']   = $compra?->id;
            $doc['importada']   = $compra !== null;
            $doc['status']      = $compra?->status;
            $doc['entrada_url'] = $compra
                ? route('compras.entrada', ['compra_id' => $compra->id])
                : null;

            // Cria rascunho se não existir e temos o XML completo (procNFe)
            if (!$compra && $doc['schema'] === 'procNFe') {
                try {
                    $rascunho = $this->criarRascunhoDfe($doc, $empresaId);
                    $doc['compra_id']   = $rascunho->id;
                    $doc['entrada_url'] = route('compras.entrada', ['compra_id' => $rascunho->id]);
                } catch (\Exception $e) {
                    // silencioso — mostra sem link de entrada
                }
            } elseif (!$compra && $doc['schema'] === 'resNFe') {
                // Resumo: cria rascunho mínimo para manter o registro
                try {
                    $rascunho = Compra::create([
                        'empresa_id'   => $empresaId,
                        'chave_acesso' => $chave,
                        'numero_nf'    => $doc['numero_nf'] ?? null,
                        'serie_nf'     => $doc['serie_nf']  ?? null,
                        'data_emissao' => $doc['data_emissao'] ?? null,
                        'valor_total'  => $doc['valor_total']  ?? 0,
                        'status'       => 'rascunho',
                        'manifestacao' => 'nao_realizada',
                    ]);
                    $doc['compra_id']   = $rascunho->id;
                    $doc['entrada_url'] = route('compras.entrada', ['compra_id' => $rascunho->id]);
                } catch (\Exception $e) {
                    // silencioso
                }
            }

            $documentos[] = $doc;
        }

        return $this->jsonSucesso('Consulta SEFAZ realizada com sucesso!', [
            'documentos' => $documentos,
            'total'      => count($documentos),
            'ultimo_nsu' => $resultado['ultimo_nsu'] ?? 0,
        ]);
    }

    private function criarRascunhoDfe(array $doc, int $empresaId): Compra
    {
        // Verifica/cria fornecedor pelo CNPJ do emitente
        $cnpjEmit  = $doc['emitente_cnpj'] ?? null;
        $fornId    = null;

        if ($cnpjEmit) {
            $forn = Fornecedor::where('cnpj', 'like', "%{$cnpjEmit}%")
                ->where(function ($q) use ($empresaId) {
                    $q->whereNull('empresa_id')->orWhere('empresa_id', $empresaId);
                })
                ->first();
            $fornId = $forn?->id;
        }

        return Compra::updateOrCreate(
            ['chave_acesso' => $doc['chave_acesso'], 'empresa_id' => $empresaId],
            [
                'empresa_id'   => $empresaId,
                'fornecedor_id'=> $fornId,
                'numero_nf'    => $doc['numero_nf']   ?? null,
                'serie_nf'     => $doc['serie_nf']    ?? null,
                'data_emissao' => $doc['data_emissao'] ?? null,
                'valor_total'  => $doc['valor_total']  ?? 0,
                'xml_content'  => $doc['xml_content']  ?? null,
                'status'       => 'rascunho',
                'manifestacao' => 'nao_realizada',
            ]
        );
    }

    // ── Buscar produto para vínculo ───────────────────────────────────────────

    public function buscarProduto(Request $request)
    {
        $q = $request->q;
        $produtos = Produto::where('status', 'ativo')
            ->where(function ($query) use ($q) {
                $query->where('titulo', 'like', "%{$q}%")
                      ->orWhere('codigo_interno', 'like', "%{$q}%")
                      ->orWhere('codigo_fabricante', 'like', "%{$q}%");
            })
            ->limit(15)
            ->get(['id','titulo','codigo_fabricante','preco_custo'])
            ->map(fn($p) => [
                'id'               => $p->id,
                'text'             => $p->titulo,
                'codigo_fabricante'=> $p->codigo_fabricante,
                'preco_custo'      => $p->preco_custo,
            ]);

        return response()->json(['results' => $produtos]);
    }

    // ── Parser de XML NFe ─────────────────────────────────────────────────────

    private function parsearNfe(string $xml): array
    {
        // Remove namespace para facilitar a leitura
        $xml = preg_replace('/xmlns[^=]*="[^"]*"/', '', $xml);
        $xml = preg_replace('/[a-zA-Z]+:([a-zA-Z]+[>=\s])/', '$1', $xml);

        libxml_use_internal_errors(true);
        $nfe = new SimpleXMLElement($xml);

        $infNfe = $nfe->NFe->infNFe ?? $nfe->infNFe ?? null;
        if (!$infNfe) {
            throw new \Exception('Estrutura da NF-e não reconhecida.');
        }

        $emit  = $infNfe->emit;
        $dest  = $infNfe->dest;
        $total = $infNfe->total->ICMSTot ?? null;
        $ide   = $infNfe->ide;

        // Dados do emitente (fornecedor)
        $emitente = [
            'cnpj'            => (string) ($emit->CNPJ ?? ''),
            'razao_social'    => (string) ($emit->xNome ?? ''),
            'nome_fantasia'   => (string) ($emit->xFant ?? ''),
            'ie'              => (string) ($emit->IE ?? ''),
            'endereco'        => (string) ($emit->enderEmit->xLgr ?? ''),
            'numero'          => (string) ($emit->enderEmit->nro ?? ''),
            'bairro'          => (string) ($emit->enderEmit->xBairro ?? ''),
            'cep'             => (string) ($emit->enderEmit->CEP ?? ''),
            'municipio'       => (string) ($emit->enderEmit->xMun ?? ''),
            'uf'              => (string) ($emit->enderEmit->UF ?? ''),
            'telefone'        => (string) ($emit->enderEmit->fone ?? ''),
        ];

        // Dados da NF
        $chaveAcesso = (string) ($nfe->protNFe->infProt->chNFe ?? $nfe->NFe->infNFe['Id'] ?? '');
        $chaveAcesso = preg_replace('/[^0-9]/', '', $chaveAcesso);
        if (strlen($chaveAcesso) > 44) $chaveAcesso = substr($chaveAcesso, 0, 44);

        $nfDados = [
            'numero_nf'    => (string) ($ide->nNF ?? ''),
            'serie_nf'     => (string) ($ide->serie ?? ''),
            'chave_acesso' => $chaveAcesso ?: null,
            'data_emissao' => $this->parsearData((string) ($ide->dhEmi ?? $ide->dEmi ?? '')),
            'natureza_op'  => (string) ($ide->natOp ?? ''),
            'valor_total'  => (float) ($total->vNF ?? 0),
            'valor_frete'  => (float) ($total->vFrete ?? 0),
            'valor_desconto'=> (float) ($total->vDesc ?? 0),
            'valor_ipi'    => (float) ($total->vIPI ?? 0),
            'valor_icms'   => (float) ($total->vICMS ?? 0),
        ];

        // Itens
        $itens = [];
        foreach ($infNfe->det as $det) {
            $prod  = $det->prod;
            $imposto = $det->imposto;

            $vIPI  = (float) ($imposto->IPI->IPITrib->vIPI ?? 0);
            $vICMS = 0;
            foreach (['ICMS00','ICMS10','ICMS20','ICMS30','ICMS40','ICMS51','ICMS60','ICMS70','ICMS90','ICMSSN101','ICMSSN102','ICMSSN900'] as $grupo) {
                if (isset($imposto->ICMS->$grupo->vICMS)) {
                    $vICMS = (float) $imposto->ICMS->$grupo->vICMS;
                    break;
                }
            }

            $qtd      = (float) ($prod->qCom ?? 1);
            $precoUnit= (float) ($prod->vUnCom ?? 0);

            $itens[] = [
                'codigo_xml'     => (string) ($prod->cProd ?? ''),
                'codigo_barras'  => (string) ($prod->cEAN ?? ''),
                'descricao_xml'  => (string) ($prod->xProd ?? ''),
                'ncm'            => (string) ($prod->NCM ?? ''),
                'cfop'           => (string) ($prod->CFOP ?? ''),
                'unidade'        => (string) ($prod->uCom ?? 'un'),
                'quantidade'     => $qtd,
                'preco_unitario' => $precoUnit,
                'valor_ipi'      => $vIPI,
                'valor_icms'     => $vICMS,
                'subtotal'       => (float) ($prod->vProd ?? $qtd * $precoUnit),
                'produto_id'     => null, // usuário vincula manualmente
            ];
        }

        // Faturas (duplicatas)
        $faturas = [];
        $dup = $infNfe->cobr->dup ?? [];
        $faturaNro = 1;
        foreach ($dup as $d) {
            $faturas[] = [
                'numero'     => (string) ($d->nDup ?? $faturaNro),
                'vencimento' => $this->parsearData((string) ($d->dVenc ?? '')),
                'valor'      => (float) ($d->vDup ?? 0),
            ];
            $faturaNro++;
        }

        // Se não tiver duplicatas, cria uma fatura com o total
        if (empty($faturas) && $nfDados['valor_total'] > 0) {
            $faturas[] = [
                'numero'     => 1,
                'vencimento' => $nfDados['data_emissao'],
                'valor'      => $nfDados['valor_total'],
            ];
        }

        return [
            'emitente' => $emitente,
            'nf'       => $nfDados,
            'itens'    => $itens,
            'faturas'  => $faturas,
        ];
    }

    private function parsearData(string $data): ?string
    {
        if (!$data) return null;
        // Formato: 2024-01-15T00:00:00-03:00 ou 2024-01-15
        try {
            return \Carbon\Carbon::parse($data)->format('Y-m-d');
        } catch (\Exception $e) {
            return null;
        }
    }

    private function autorizarEmpresa(int $empresaId): void
    {
        if ($empresaId !== $this->empresaId()) abort(403);
    }
}
