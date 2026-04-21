<?php

namespace App\Http\Controllers\Produto;

use App\Http\Controllers\Controller;
use App\Http\Requests\Produto\ProdutoRequest;
use App\Models\Produto;
use App\Models\Marca;
use App\Models\Categoria;
use App\Models\Subcategoria;
use App\Models\TabelaPreco;
use App\Models\Embalagem;
use App\Models\Estoque;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class ProdutoController extends Controller
{
    public function index(Request $request)
    {
        $busca = $request->busca;

        $query = Produto::with(['marca', 'categorias', 'estoques', 'imagens'])
            ->orderBy('titulo');

        if ($busca) {
            $query->where(function ($q) use ($busca) {
                $q->where('titulo', 'like', "%{$busca}%")
                  ->orWhere('codigo_interno', 'like', "%{$busca}%")
                  ->orWhere('codigo_fabricante', 'like', "%{$busca}%")
                  ->orWhere('ean', 'like', "%{$busca}%")
                  ->orWhereHas('similares', fn($s) => $s->where('codigo_fabricante', 'like', "%{$busca}%"));
            });
        }

        if ($request->filled('veiculo_marca')) {
            $query->whereHas('aplicacoes', function ($q) use ($request) {
                $q->where('marca', 'like', "%{$request->veiculo_marca}%");
                if ($request->filled('veiculo_modelo')) $q->where('modelo', 'like', "%{$request->veiculo_modelo}%");
                if ($request->filled('veiculo_motor'))  $q->where('motor', 'like', "%{$request->veiculo_motor}%");
                if ($request->filled('ano_inicial'))    $q->where('ano_final', '>=', $request->ano_inicial);
                if ($request->filled('ano_final'))      $q->where('ano_inicial', '<=', $request->ano_final);
            });
        }

        if ($request->filled('marca_id'))    $query->where('marca_id', $request->marca_id);
        if ($request->filled('categoria_id')) {
            $query->whereHas('categorias', fn($q) => $q->where('categoria.id', $request->categoria_id));
        }
        if ($request->filled('status')) $query->where('status', $request->status);

        $produtos   = $query->paginate(15)->withQueryString();
        $marcas     = Marca::orderBy('nome')->get();
        $categorias = Categoria::orderBy('nome')->get();

        return view('produtos.index', compact('produtos', 'marcas', 'categorias'));
    }

    public function store(ProdutoRequest $request)
    {
        DB::beginTransaction();
        try {
            $dados = $this->prepararDados($request);
            $produto = Produto::create($dados);

            $this->sincronizarRelacionamentos($produto, $request);
            $this->criarEstoqueInicial($produto, $request->prateleira);

            if ($request->hasFile('imagens')) {
                $this->processarImagens($produto, $request->file('imagens'));
            }

            DB::commit();
        } catch (\Exception $e) {
            DB::rollBack();
            return $this->jsonErro('Erro ao cadastrar produto: ' . $e->getMessage());
        }

        if ($request->expectsJson()) {
            return $this->jsonSucesso('Produto cadastrado com sucesso!', [
                'id'     => $produto->id,
                'titulo' => $produto->titulo,
            ], 201);
        }

        return $this->comSucesso('Produto cadastrado com sucesso!', 'produtos.index');
    }

    /**
     * Retorna JSON com dados do produto para preenchimento do modal de edição.
     */
    public function show(Produto $produto)
    {
        if (request()->expectsJson()) {
            $produto->load(['marca', 'categorias', 'subcategorias', 'similares.marca',
                           'aplicacoes', 'imagens', 'estoques.empresa']);

            // Retorna estrutura explícita para garantir que aplicacoes chegue ao JS
            return $this->jsonSucesso('Produto carregado.', [
                'id'                 => $produto->id,
                'status'             => $produto->status,
                'titulo'             => $produto->titulo,
                'codigo_interno'     => $produto->codigo_interno,
                'codigo_fabricante'  => $produto->codigo_fabricante,
                'marca_id'           => $produto->marca_id,
                'tabela_preco_id'    => $produto->tabela_preco_id,
                'preco_custo'        => $produto->preco_custo,
                'preco_venda'        => $produto->preco_venda,
                'margem_lucro'       => $produto->margem_lucro,
                'cashback_percentual'=> $produto->cashback_percentual,
                'frete'              => $produto->frete,
                'acrescimos'         => $produto->acrescimos,
                'estoque_minimo'     => $produto->estoque_minimo,
                'estoque_ideal'      => $produto->estoque_ideal,
                'qtd_minima_venda'   => $produto->qtd_minima_venda,
                'garantia_dias'      => $produto->garantia_dias,
                'observacoes'         => $produto->observacoes,
                'curva_abc'           => $produto->curva_abc,
                'unidade_medida'      => $produto->unidade_medida,
                'ncm'                 => $produto->ncm,
                'ean'                 => $produto->ean,
                'cest'                => $produto->cest,
                'origem_mercadoria'   => $produto->origem_mercadoria,
                'situacao_tributaria' => $produto->situacao_tributaria,
                'cfop'                => $produto->cfop,
                'ipi'                 => $produto->ipi,
                'pis'                 => $produto->pis,
                'cofins'              => $produto->cofins,
                'cst_pis'             => $produto->cst_pis,
                'cst_cofins'          => $produto->cst_cofins,
                'info_adicionais_nfe' => $produto->info_adicionais_nfe,
                'embalagem_id'        => $produto->embalagem_id,
                'titulo_marketplace'  => $produto->titulo_marketplace,
                'preco_marketplace'   => $produto->preco_marketplace,
                'peso_bruto'          => $produto->peso_bruto,
                'peso_liquido'        => $produto->peso_liquido,
                // Relacionamentos explícitos
                'aplicacoes'   => DB::table('produto_aplicacao')
                    ->where('produto_id', $produto->id)
                    ->get(['marca', 'modelo', 'motor', 'ano_inicial', 'ano_final'])
                    ->map(fn($a) => [
                        'marca'       => $a->marca,
                        'modelo'      => $a->modelo,
                        'motor'       => $a->motor,
                        'ano_inicial' => $a->ano_inicial,
                        'ano_final'   => $a->ano_final,
                    ])->values()->toArray(),
                'similares'    => DB::table('produto_similar')
                    ->where('produto_id', $produto->id)
                    ->get(['codigo_fabricante', 'marca_id'])
                    ->map(fn($s) => [
                        'codigo_fabricante' => $s->codigo_fabricante,
                        'marca_id'          => $s->marca_id,
                    ])->values()->toArray(),
                'categorias'   => DB::table('produto_categoria_rel')
                    ->where('produto_id', $produto->id)->pluck('categoria_id')->toArray(),
                'subcategorias'=> DB::table('produto_subcategoria_rel')
                    ->where('produto_id', $produto->id)->pluck('subcategoria_id')->toArray(),
                'imagens'      => DB::table('produto_imagem')
                    ->where('produto_id', $produto->id)
                    ->get(['url'])->map(fn($i) => ['url' => $i->url])->toArray(),
                'estoques'     => DB::table('estoque')
                    ->where('produto_id', $produto->id)
                    ->get(['empresa_id', 'quantidade', 'prateleira'])
                    ->map(fn($e) => [
                        'empresa_id' => $e->empresa_id,
                        'quantidade' => $e->quantidade,
                        'prateleira' => $e->prateleira,
                    ])->toArray(),
            ]);
        }

        return redirect()->route('produtos.index', ['editar' => $produto->id]);
    }

    /**
     * Retorna dados do produto em JSON para o modal de edição.
     * Rota dedicada: GET /produtos/{produto}/dados-modal
     */
    public function dadosModal(Produto $produto)
    {
        $produto->load(['categorias', 'subcategorias', 'similares.marca',
                        'aplicacoes', 'imagens', 'estoques.empresa']);

        return response()->json([
            'sucesso'  => true,
            'mensagem' => 'Produto carregado.',
            'dados'    => [
                'id'                 => $produto->id,
                'status'             => $produto->status,
                'titulo'             => $produto->titulo,
                'codigo_interno'     => $produto->codigo_interno,
                'codigo_fabricante'  => $produto->codigo_fabricante,
                'marca_id'           => $produto->marca_id,
                'tabela_preco_id'    => $produto->tabela_preco_id,
                'preco_custo'        => $produto->preco_custo,
                'preco_venda'        => $produto->preco_venda,
                'margem_lucro'       => $produto->margem_lucro,
                'cashback_percentual'=> $produto->cashback_percentual,
                'frete'              => $produto->frete,
                'acrescimos'         => $produto->acrescimos,
                'estoque_minimo'     => $produto->estoque_minimo,
                'estoque_ideal'      => $produto->estoque_ideal,
                'qtd_minima_venda'   => $produto->qtd_minima_venda,
                'garantia_dias'      => $produto->garantia_dias,
                'observacoes'         => $produto->observacoes,
                'curva_abc'           => $produto->curva_abc,
                'unidade_medida'      => $produto->unidade_medida,
                'ncm'                 => $produto->ncm,
                'ean'                 => $produto->ean,
                'cest'                => $produto->cest,
                'origem_mercadoria'   => $produto->origem_mercadoria,
                'situacao_tributaria' => $produto->situacao_tributaria,
                'cfop'                => $produto->cfop,
                'ipi'                 => $produto->ipi,
                'pis'                 => $produto->pis,
                'cofins'              => $produto->cofins,
                'cst_pis'             => $produto->cst_pis,
                'cst_cofins'          => $produto->cst_cofins,
                'info_adicionais_nfe' => $produto->info_adicionais_nfe,
                'embalagem_id'        => $produto->embalagem_id,
                'titulo_marketplace'  => $produto->titulo_marketplace,
                'preco_marketplace'   => $produto->preco_marketplace,
                'peso_bruto'          => $produto->peso_bruto,
                'peso_liquido'        => $produto->peso_liquido,
                // Usa DB::table direto para garantir que o nome da tabela está correto
                'aplicacoes'   => DB::table('produto_aplicacao')
                    ->where('produto_id', $produto->id)
                    ->get(['marca', 'modelo', 'motor', 'ano_inicial', 'ano_final'])
                    ->map(fn($a) => [
                        'marca'       => $a->marca,
                        'modelo'      => $a->modelo,
                        'motor'       => $a->motor,
                        'ano_inicial' => $a->ano_inicial,
                        'ano_final'   => $a->ano_final,
                    ])->values()->toArray(),
                'similares'    => DB::table('produto_similar')
                    ->where('produto_id', $produto->id)
                    ->get(['codigo_fabricante', 'marca_id'])
                    ->map(fn($s) => [
                        'codigo_fabricante' => $s->codigo_fabricante,
                        'marca_id'          => $s->marca_id,
                    ])->values()->toArray(),
                'categorias'    => DB::table('produto_categoria_rel')
                    ->where('produto_id', $produto->id)
                    ->pluck('categoria_id')->toArray(),
                'subcategorias' => DB::table('produto_subcategoria_rel')
                    ->where('produto_id', $produto->id)
                    ->pluck('subcategoria_id')->toArray(),
                'imagens'       => DB::table('produto_imagem')
                    ->where('produto_id', $produto->id)
                    ->orderBy('ordem')
                    ->get(['id', 'url'])
                    ->map(fn($i) => ['id' => $i->id, 'url' => $i->url])->toArray(),
                'prateleira'    => DB::table('estoque')
                    ->where('produto_id', $produto->id)
                    ->value('prateleira'),
            ],
        ]);
    }

    public function update(ProdutoRequest $request, Produto $produto)
    {
        DB::beginTransaction();
        try {
            $dados = $this->prepararDados($request);
            $produto->update($dados);

            $this->sincronizarRelacionamentos($produto, $request);

            if ($request->hasFile('imagens')) {
                $this->processarImagens($produto, $request->file('imagens'));
            }

            DB::commit();
        } catch (\Exception $e) {
            DB::rollBack();
            return $this->jsonErro('Erro ao atualizar produto: ' . $e->getMessage());
        }

        if ($request->expectsJson()) {
            return $this->jsonSucesso('Produto atualizado com sucesso!');
        }

        return $this->comSucesso('Produto atualizado com sucesso!');
    }

    public function destroy(Produto $produto)
    {
        if ($produto->possuiMovimentacao()) {
            return $this->jsonErro(
                'Não é possível excluir este produto, pois ele possui vínculos financeiros.'
            );
        }

        foreach ($produto->imagens as $imagem) {
            Storage::delete(str_replace('storage/', 'public/', $imagem->url));
        }

        $produto->delete();

        return $this->jsonSucesso('Produto excluído com sucesso!');
    }

    // ── Endpoints auxiliares ─────────────────────────────────────────────────

    /**
     * Consulta rápida por EAN, código de barras ou código do fabricante.
     * GET /produtos/consultar?q=...
     */
    public function consultar(Request $request)
    {
        $q = trim($request->q ?? '');

        if ($q === '') {
            return response()->json(['sucesso' => false, 'mensagem' => 'Informe o código para consulta.']);
        }

        $empresaId = $this->empresaId();

        $produto = Produto::with(['marca', 'imagemPrincipal', 'estoques'])
            ->where(function ($query) use ($q) {
                $query->where('ean', $q)
                      ->orWhere('codigo_fabricante', $q)
                      ->orWhere('codigo_interno', $q);
            })
            ->first();

        if (! $produto) {
            return response()->json(['sucesso' => false, 'mensagem' => 'Produto não encontrado para o código informado.']);
        }

        $estoque = $produto->estoques->firstWhere('empresa_id', $empresaId)
                ?? $produto->estoques->first();

        return response()->json([
            'sucesso' => true,
            'dados'   => [
                'id'          => $produto->id,
                'titulo'      => $produto->titulo,
                'marca'       => $produto->marca?->nome ?? '—',
                'preco_venda' => $produto->preco_venda,
                'quantidade'  => (float) ($estoque?->quantidade ?? 0),
                'prateleira'  => $estoque?->prateleira ?? null,
                'imagem'      => $produto->imagemPrincipal?->url ?? null,
            ],
        ]);
    }

    public function buscar(Request $request)
    {
        $termo     = $request->q ?? '';
        $empresaId = $this->empresaId();

        $query = Produto::with([
                'marca',
                'estoques' => fn($q) => $q->where('empresa_id', $empresaId),
                'imagemPrincipal',
            ])
            ->ativos()
            ->where(function ($q) use ($termo) {
                $q->where('titulo', 'like', "%{$termo}%")
                  ->orWhere('codigo_interno', 'like', "%{$termo}%")
                  ->orWhere('codigo_fabricante', 'like', "%{$termo}%")
                  ->orWhere('ean', $termo);
            });

        $temFiltroApp = $request->filled('veiculo_marca') || $request->filled('veiculo_modelo')
                     || $request->filled('veiculo_motor')  || $request->filled('ano_inicial')
                     || $request->filled('ano_final');

        if ($temFiltroApp) {
            $query->whereHas('aplicacoes', function ($q) use ($request) {
                if ($request->filled('veiculo_marca'))  $q->where('marca',  'like', "%{$request->veiculo_marca}%");
                if ($request->filled('veiculo_modelo')) $q->where('modelo', 'like', "%{$request->veiculo_modelo}%");
                if ($request->filled('veiculo_motor'))  $q->where('motor',  'like', "%{$request->veiculo_motor}%");
                if ($request->filled('ano_inicial'))    $q->where('ano_final',   '>=', $request->ano_inicial);
                if ($request->filled('ano_final'))      $q->where('ano_inicial', '<=', $request->ano_final);
            });
        }

        $produtos = $query->limit(20)->get()
            ->map(fn($p) => [
                'id'             => $p->id,
                'text'           => $p->titulo,
                'codigo_interno' => $p->codigo_interno,
                'codigo_fab'     => $p->codigo_fabricante,
                'marca'          => $p->marca?->nome,
                'preco_venda'    => $p->preco_venda,
                'estoque'        => (float) ($p->estoques->first()?->quantidade ?? 0),
                'qtd_minima'     => $p->qtd_minima_venda,
                'imagem'         => $p->imagemPrincipal?->url,
            ]);

        return response()->json(['results' => $produtos]);
    }

    public function duplicar(Produto $produto)
    {
        $novo         = $produto->replicate(['codigo_interno', 'codigo_fabricante', 'ean']);
        $novo->codigo_interno = 'DUP-' . strtoupper(Str::random(6));
        $novo->titulo         = $produto->titulo . ' (Cópia)';
        $novo->save();

        $novo->categorias()->sync($produto->categorias->pluck('id'));

        $this->criarEstoqueInicial($novo, null);

        return $this->jsonSucesso('Produto duplicado com sucesso!', ['id' => $novo->id]);
    }

    public function enviarWhatsapp(Request $request, Produto $produto)
    {
        $request->validate([
            'tipo'    => ['required', 'in:cliente,avulso'],
            'destino' => ['required', 'string'],
        ]);

        $empresaId = $this->empresaId();

        // ── Número de destino ────────────────────────────────────────────────
        $numero = $request->destino;
        if ($request->tipo === 'cliente') {
            $cliente = \App\Models\Cliente::find($request->destino);
            $numero  = $cliente?->whatsapp_principal ?? '';
        }

        if (empty($numero)) {
            return $this->jsonErro('Número de WhatsApp não encontrado para este cliente.');
        }

        // ── Dados do produto ─────────────────────────────────────────────────
        $produto->load(['imagemPrincipal', 'estoques']);

        $estoque    = $produto->estoques->firstWhere('empresa_id', $empresaId);
        $qtdEstoque = $estoque ? number_format((float) $estoque->quantidade, 0, ',', '.') : '—';

        // ── Monta legenda (formato WhatsApp) ─────────────────────────────────
        $legenda = "*{$produto->titulo}*\n";
        if ($produto->codigo_fabricante) {
            $legenda .= "Cód. Fabricante: {$produto->codigo_fabricante}\n";
        }
        $legenda .= "Estoque: {$qtdEstoque} {$produto->unidade_medida}\n";
        $legenda .= "Valor Unitário: R\$ " . number_format((float) $produto->preco_venda, 2, ',', '.');

        // ── Envia via ZPRO ───────────────────────────────────────────────────
        $imagem  = $produto->imagemPrincipal;
        $enviado = false;

        if ($imagem) {
            // Caminho absoluto do arquivo de imagem no servidor
            $caminho = storage_path('app/public/' . ltrim(str_replace('storage/', '', $imagem->url), '/'));
            $nome    = basename($caminho);

            $enviado = \App\Http\Controllers\Configuracoes\WhatsAppConfigController::enviarMidia(
                $empresaId, $numero, $caminho, $nome, $legenda
            );
        } else {
            $enviado = \App\Http\Controllers\Configuracoes\WhatsAppConfigController::enviar(
                $empresaId, $numero, $legenda
            );
        }

        return $enviado
            ? $this->jsonSucesso('Mensagem enviada com sucesso!')
            : $this->jsonErro('Falha ao enviar. Verifique se a integração do WhatsApp está configurada e ativa em Configurações.');
    }

    public function destroyImagem(int $imagemId)
    {
        $imagem = DB::table('produto_imagem')->where('id', $imagemId)->first();

        if (! $imagem) {
            return $this->jsonErro('Foto não encontrada.');
        }

        Storage::delete(str_replace('storage/', 'public/', $imagem->url));
        DB::table('produto_imagem')->where('id', $imagemId)->delete();

        return $this->jsonSucesso('Foto excluída com sucesso!');
    }

    /**
     * Lista todas as movimentações de estoque do produto (entradas e saídas).
     * GET /produtos/{produto}/movimentacoes
     */
    public function movimentacoes(Produto $produto)
    {
        $empresaId = $this->empresaId();

        // Entradas — Compras (NF)
        $compras = DB::table('compra_produto as cp')
            ->join('compra as c', 'c.id', '=', 'cp.compra_id')
            ->leftJoin('fornecedor as f', 'f.id', '=', 'c.fornecedor_id')
            ->where('cp.produto_id', $produto->id)
            ->where('c.empresa_id', $empresaId)
            ->selectRaw("
                'entrada' as tipo,
                COALESCE(c.data_entrada, c.created_at) as data,
                CONCAT('NF ', COALESCE(c.numero_nf, '—')) as referencia,
                COALESCE(f.nome_fantasia, f.razao_social, '—') as pessoa,
                cp.quantidade,
                cp.preco_unitario as valor,
                'compra' as origem,
                c.id as origem_id
            ");

        // Saídas — PDV / Balcão
        $pdvs = DB::table('pdv_produto as pp')
            ->join('pdv as p', 'p.id', '=', 'pp.pdv_id')
            ->leftJoin('cliente as cl', 'cl.id', '=', 'p.cliente_id')
            ->where('pp.produto_id', $produto->id)
            ->where('p.empresa_id', $empresaId)
            ->selectRaw("
                'saida' as tipo,
                p.created_at as data,
                p.numero as referencia,
                COALESCE(cl.nome_fantasia, cl.razao_social, cl.nome_completo, 'Consumidor Final') as pessoa,
                pp.quantidade,
                pp.preco_unitario as valor,
                'pdv' as origem,
                p.id as origem_id
            ");

        // Saídas — Ordens de Serviço
        $oss = DB::table('ordem_servico_produto as osp')
            ->join('ordem_servico as os', 'os.id', '=', 'osp.os_id')
            ->leftJoin('cliente as cl', 'cl.id', '=', 'os.cliente_id')
            ->where('osp.produto_id', $produto->id)
            ->where('os.empresa_id', $empresaId)
            ->selectRaw("
                'saida' as tipo,
                os.created_at as data,
                CONCAT('OS #', os.numero) as referencia,
                COALESCE(cl.nome_fantasia, cl.razao_social, cl.nome_completo, '—') as pessoa,
                osp.quantidade,
                osp.preco_unitario as valor,
                'os' as origem,
                os.id as origem_id
            ");

        $movimentacoes = $compras
            ->unionAll($pdvs)
            ->unionAll($oss)
            ->orderByDesc('data')
            ->get();

        return response()->json([
            'sucesso' => true,
            'dados'   => $movimentacoes,
        ]);
    }

    /**
     * Detalhe de uma movimentação específica para o modal "Ver".
     * GET /produtos/{produto}/movimentacao-detalhe?origem=compra&origem_id=5
     */
    public function movimentacaoDetalhe(Request $request, Produto $produto)
    {
        $origem    = $request->input('origem');
        $origemId  = (int) $request->input('origem_id');
        $empresaId = $this->empresaId();

        $dados = match ($origem) {
            'compra' => $this->_detalheCompra($produto->id, $origemId, $empresaId),
            'pdv'    => $this->_detalhePdv($produto->id, $origemId, $empresaId),
            'os'     => $this->_detalheOs($produto->id, $origemId, $empresaId),
            default  => null,
        };

        if (! $dados) {
            return $this->jsonErro('Movimentação não encontrada.');
        }

        return response()->json(['sucesso' => true, 'dados' => $dados]);
    }

    private function _detalheCompra(int $produtoId, int $compraId, int $empresaId): ?array
    {
        $item = DB::table('compra_produto as cp')
            ->join('compra as c', 'c.id', '=', 'cp.compra_id')
            ->leftJoin('fornecedor as f', 'f.id', '=', 'c.fornecedor_id')
            ->where('cp.produto_id', $produtoId)
            ->where('c.id', $compraId)
            ->where('c.empresa_id', $empresaId)
            ->selectRaw("
                c.numero_nf, c.serie_nf, c.data_emissao, c.data_entrada, c.valor_total, c.status,
                COALESCE(f.nome_fantasia, f.razao_social, '—') as pessoa,
                cp.quantidade, cp.preco_unitario, cp.subtotal
            ")
            ->first();

        if (! $item) return null;

        $ref = 'NF ' . ($item->numero_nf ?? '—');
        if ($item->serie_nf) $ref .= ' / Série ' . $item->serie_nf;

        return [
            'tipo'         => 'compra',
            'titulo'       => 'Entrada — ' . $ref,
            'referencia'   => $ref,
            'pessoa_label' => 'Fornecedor',
            'pessoa'       => $item->pessoa,
            'data'         => $item->data_entrada ?? $item->data_emissao,
            'valor_total'  => $item->valor_total,
            'quantidade'   => $item->quantidade,
            'valor_unit'   => $item->preco_unitario,
            'subtotal'     => $item->subtotal,
            'status'       => ucfirst($item->status ?? '—'),
        ];
    }

    private function _detalhePdv(int $produtoId, int $pdvId, int $empresaId): ?array
    {
        $item = DB::table('pdv_produto as pp')
            ->join('pdv as p', 'p.id', '=', 'pp.pdv_id')
            ->leftJoin('cliente as cl', 'cl.id', '=', 'p.cliente_id')
            ->where('pp.produto_id', $produtoId)
            ->where('p.id', $pdvId)
            ->where('p.empresa_id', $empresaId)
            ->selectRaw("
                p.numero, p.created_at as data, p.valor_total, p.status,
                COALESCE(cl.nome_fantasia, cl.razao_social, cl.nome_completo, 'Consumidor Final') as pessoa,
                pp.quantidade, pp.preco_unitario, pp.subtotal
            ")
            ->first();

        if (! $item) return null;

        return [
            'tipo'         => 'pdv',
            'titulo'       => 'Saída — ' . $item->numero,
            'referencia'   => $item->numero,
            'pessoa_label' => 'Cliente',
            'pessoa'       => $item->pessoa,
            'data'         => $item->data,
            'valor_total'  => $item->valor_total,
            'quantidade'   => $item->quantidade,
            'valor_unit'   => $item->preco_unitario,
            'subtotal'     => $item->subtotal,
            'status'       => ucfirst($item->status ?? '—'),
        ];
    }

    private function _detalheOs(int $produtoId, int $osId, int $empresaId): ?array
    {
        $item = DB::table('ordem_servico_produto as osp')
            ->join('ordem_servico as os', 'os.id', '=', 'osp.os_id')
            ->leftJoin('cliente as cl', 'cl.id', '=', 'os.cliente_id')
            ->where('osp.produto_id', $produtoId)
            ->where('os.id', $osId)
            ->where('os.empresa_id', $empresaId)
            ->selectRaw("
                os.numero, os.created_at as data, os.valor_total,
                COALESCE(cl.nome_fantasia, cl.razao_social, cl.nome_completo, '—') as pessoa,
                osp.quantidade, osp.preco_unitario, osp.subtotal
            ")
            ->first();

        if (! $item) return null;

        return [
            'tipo'         => 'os',
            'titulo'       => 'OS — #' . $item->numero,
            'referencia'   => 'OS #' . $item->numero,
            'pessoa_label' => 'Cliente',
            'pessoa'       => $item->pessoa,
            'data'         => $item->data,
            'valor_total'  => $item->valor_total,
            'quantidade'   => $item->quantidade,
            'valor_unit'   => $item->preco_unitario,
            'subtotal'     => $item->subtotal,
            'status'       => '—',
        ];
    }

    public function copiarAplicacoes(Request $request, Produto $produto)
    {
        $request->validate(['produto_origem_id' => ['required', 'exists:produto,id']]);

        $origemId = $request->produto_origem_id;

        $aplicacoes = DB::table('produto_aplicacao')
            ->where('produto_id', $origemId)
            ->get(['marca', 'modelo', 'motor', 'ano_inicial', 'ano_final']);

        DB::table('produto_aplicacao')->where('produto_id', $produto->id)->delete();

        $inserir = $aplicacoes->map(fn($a) => [
            'produto_id'  => $produto->id,
            'marca'       => $a->marca,
            'modelo'      => $a->modelo,
            'motor'       => $a->motor,
            'ano_inicial' => $a->ano_inicial,
            'ano_final'   => $a->ano_final,
        ])->toArray();

        if (!empty($inserir)) {
            DB::table('produto_aplicacao')->insert($inserir);
        }

        return $this->jsonSucesso('Aplicações copiadas! Total: ' . count($inserir));
    }

    // ── Helpers privados ─────────────────────────────────────────────────────

    private function prepararDados(Request $request): array
    {
        $dados = $request->safe()->except([
            'categorias', 'subcategorias', 'similares', 'aplicacoes', 'imagens', 'prateleira'
        ]);

        // Converte vírgula para ponto nos campos monetários
        foreach (['preco_custo', 'preco_venda', 'frete', 'acrescimos', 'preco_marketplace'] as $campo) {
            if (isset($dados[$campo]) && $dados[$campo] !== null && $dados[$campo] !== '') {
                $dados[$campo] = str_replace(',', '.', $dados[$campo]);
            }
        }

        // Garante valores padrão para campos NOT NULL do banco
        // (campos que ficam em branco no form chegam como null ou '')
        $dados['frete']            = (float) str_replace(',', '.', $dados['frete']    ?? 0);
        $dados['acrescimos']       = (float) str_replace(',', '.', $dados['acrescimos'] ?? 0);
        $dados['preco_custo']      = (float) str_replace(',', '.', $dados['preco_custo'] ?? 0);
        $dados['preco_venda']      = (float) str_replace(',', '.', $dados['preco_venda'] ?? 0);
        $dados['margem_lucro']     = (float) ($dados['margem_lucro'] ?? 0);
        $dados['estoque_minimo']   = (float) ($dados['estoque_minimo'] ?? 0);
        $dados['estoque_ideal']    = (float) ($dados['estoque_ideal'] ?? 0);
        $dados['qtd_minima_venda'] = max(0.001, (float) ($dados['qtd_minima_venda'] ?? 1));
        $dados['garantia_dias']    = (int) ($dados['garantia_dias'] ?? 0);

        // Campos nullable — transforma string vazia em null
        foreach (['cashback_percentual', 'preco_marketplace', 'peso_bruto', 'peso_liquido',
                  'ncm', 'ean', 'cest', 'cfop', 'unidade_medida', 'titulo_marketplace'] as $campo) {
            if (isset($dados[$campo]) && $dados[$campo] === '') {
                $dados[$campo] = null;
            }
        }

        // Calcula margem automaticamente se não informada
        $custo = $dados['preco_custo'];
        $venda = $dados['preco_venda'];
        if ($custo > 0 && $venda > 0 && ($dados['margem_lucro'] ?? 0) == 0) {
            $dados['margem_lucro'] = round((($venda - $custo) / $custo) * 100, 2);
        }

        return $dados;
    }

    private function sincronizarRelacionamentos(Produto $produto, Request $request): void
    {
        // Atualiza prateleira no registro de estoque da empresa atual
        if ($request->has('prateleira')) {
            $empresaId = $this->empresaId();
            DB::table('estoque')
                ->where('produto_id', $produto->id)
                ->where('empresa_id', $empresaId)
                ->update(['prateleira' => $request->prateleira ?: null]);
        }

        if ($request->has('categorias')) {
            $produto->categorias()->sync($request->categorias ?? []);
        }
        if ($request->has('subcategorias')) {
            $produto->subcategorias()->sync($request->subcategorias ?? []);
        }
        if ($request->has('similares')) {
            $produto->similares()->delete();
            foreach ($request->similares ?? [] as $s) {
                if (!empty($s['codigo_fabricante'])) {
                    $produto->similares()->create([
                        'codigo_fabricante' => $s['codigo_fabricante'],
                        'marca_id'          => $s['marca_id'] ?? null,
                    ]);
                }
            }
        }
        // Aplicações: salva diretamente via DB::table para evitar qualquer problema
        // com o relacionamento Eloquent ou nome de método no model
        $aplicacoes = $request->input('aplicacoes', []);

        DB::table('produto_aplicacao')->where('produto_id', $produto->id)->delete();

        $inserir = [];
        foreach ($aplicacoes as $ap) {
            $temDados = !empty($ap['marca']) || !empty($ap['modelo']) || !empty($ap['motor']);
            if (!$temDados) continue;
            $inserir[] = [
                'produto_id'  => $produto->id,
                'marca'       => $ap['marca']        ?? null,
                'modelo'      => $ap['modelo']       ?? null,
                'motor'       => $ap['motor']         ?? null,
                'ano_inicial' => !empty($ap['ano_inicial']) ? (int) $ap['ano_inicial'] : null,
                'ano_final'   => !empty($ap['ano_final'])   ? (int) $ap['ano_final']   : null,
            ];
        }

        if (!empty($inserir)) {
            DB::table('produto_aplicacao')->insert($inserir);
        }
    }

    private function criarEstoqueInicial(Produto $produto, ?string $prateleira): void
    {
        $empresaId = $this->empresaId();
        if (!$empresaId) return;

        Estoque::firstOrCreate(
            ['empresa_id' => $empresaId, 'produto_id' => $produto->id],
            ['quantidade' => 0, 'prateleira' => $prateleira]
        );
    }

    private function processarImagens(Produto $produto, array $arquivos): void
    {
        $total = $produto->imagens()->count();

        foreach (array_slice($arquivos, 0, max(0, 5 - $total)) as $i => $arquivo) {
            // Tenta comprimir com GD (WebP), senão salva diretamente
            try {
                $imagemGd = @imagecreatefromstring(file_get_contents($arquivo->getRealPath()));
                if ($imagemGd) {
                    [$w, $h] = getimagesize($arquivo->getRealPath());
                    $maxDim  = 1200;

                    if ($w > $maxDim || $h > $maxDim) {
                        $ratio   = $w > $h ? $maxDim / $w : $maxDim / $h;
                        $newW    = (int) ($w * $ratio);
                        $newH    = (int) ($h * $ratio);
                        $resized = imagecreatetruecolor($newW, $newH);
                        imagecopyresampled($resized, $imagemGd, 0, 0, 0, 0, $newW, $newH, $w, $h);
                        $imagemGd = $resized;
                    }

                    $pasta  = "produtos/{$produto->id}";
                    Storage::makeDirectory("public/{$pasta}");
                    $nome   = Str::uuid() . '.webp';
                    $caminho = storage_path("app/public/{$pasta}/{$nome}");
                    imagewebp($imagemGd, $caminho, 80);
                    imagedestroy($imagemGd);
                    $url = "storage/{$pasta}/{$nome}";
                } else {
                    $url = 'storage/' . $arquivo->store("produtos/{$produto->id}", 'public');
                }
            } catch (\Exception) {
                $url = 'storage/' . $arquivo->store("produtos/{$produto->id}", 'public');
            }

            $produto->imagens()->create([
                'url'   => $url,
                'ordem' => $total + $i,
            ]);
        }
    }
}
