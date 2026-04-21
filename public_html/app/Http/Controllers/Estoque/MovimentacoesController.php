<?php

namespace App\Http\Controllers\Estoque;

use App\Http\Controllers\Controller;
use App\Models\Estoque;
use App\Models\MovimentacaoEstoque;
use App\Models\Empresa;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class MovimentacoesController extends Controller
{
    public function index(Request $request)
    {
        $empresaId = $this->empresaId();

        // ── Monta a query UNION das 4 fontes ──────────────────────────────────

        // 1) Entradas via Compra (NF-e / XML)
        $compras = DB::table('compra_produto as cp')
            ->join('compra as c',      'c.id',  '=', 'cp.compra_id')
            ->join('produto as p',     'p.id',  '=', 'cp.produto_id')
            ->leftJoin('fornecedor as f', 'f.id', '=', 'c.fornecedor_id')
            ->leftJoin('empresa as e',    'e.id', '=', 'c.empresa_id')
            ->where('c.empresa_id', $empresaId)
            ->selectRaw("
                COALESCE(c.data_entrada, c.created_at) as data,
                CONCAT('NF ', COALESCE(c.numero_nf, '—')) as referencia,
                COALESCE(f.nome_fantasia, f.razao_social, '—') as pessoa,
                COALESCE(p.codigo_fabricante, '—') as codigo_fabricante,
                p.titulo as titulo_produto,
                cp.quantidade,
                cp.preco_unitario as valor,
                'entrada' as tipo,
                COALESCE(e.nome_fantasia, e.razao_social, '—') as empresa_nome,
                NULL as observacao,
                'compra' as origem,
                c.id as origem_id
            ");

        // 2) Saídas via PDV / Balcão
        $pdvs = DB::table('pdv_produto as pp')
            ->join('pdv as pd',        'pd.id', '=', 'pp.pdv_id')
            ->join('produto as p',     'p.id',  '=', 'pp.produto_id')
            ->leftJoin('cliente as cl',   'cl.id', '=', 'pd.cliente_id')
            ->leftJoin('empresa as e',    'e.id',  '=', 'pd.empresa_id')
            ->where('pd.empresa_id', $empresaId)
            ->selectRaw("
                pd.created_at as data,
                pd.numero as referencia,
                COALESCE(cl.nome_fantasia, cl.razao_social, cl.nome_completo, 'Consumidor Final') as pessoa,
                COALESCE(p.codigo_fabricante, '—') as codigo_fabricante,
                p.titulo as titulo_produto,
                pp.quantidade,
                pp.preco_unitario as valor,
                'saida' as tipo,
                COALESCE(e.nome_fantasia, e.razao_social, '—') as empresa_nome,
                NULL as observacao,
                'pdv' as origem,
                pd.id as origem_id
            ");

        // 3) Saídas via Ordem de Serviço
        $oss = DB::table('ordem_servico_produto as osp')
            ->join('ordem_servico as os', 'os.id', '=', 'osp.os_id')
            ->join('produto as p',        'p.id',  '=', 'osp.produto_id')
            ->leftJoin('cliente as cl',   'cl.id', '=', 'os.cliente_id')
            ->leftJoin('empresa as e',    'e.id',  '=', 'os.empresa_id')
            ->where('os.empresa_id', $empresaId)
            ->selectRaw("
                os.created_at as data,
                CONCAT('OS #', os.numero) as referencia,
                COALESCE(cl.nome_fantasia, cl.razao_social, cl.nome_completo, '—') as pessoa,
                COALESCE(p.codigo_fabricante, '—') as codigo_fabricante,
                p.titulo as titulo_produto,
                osp.quantidade,
                osp.preco_unitario as valor,
                'saida' as tipo,
                COALESCE(e.nome_fantasia, e.razao_social, '—') as empresa_nome,
                NULL as observacao,
                'os' as origem,
                os.id as origem_id
            ");

        // 4) Ajustes manuais (registrados direto em movimentacao_estoque)
        $ajustes = DB::table('movimentacao_estoque as me')
            ->join('produto as p',  'p.id', '=', 'me.produto_id')
            ->leftJoin('empresa as e', 'e.id', '=', 'me.empresa_id')
            ->where('me.empresa_id', $empresaId)
            ->where('me.origem', 'ajuste_manual')
            ->selectRaw("
                me.created_at as data,
                COALESCE(me.numero_referencia, 'Ajuste Manual') as referencia,
                '—' as pessoa,
                COALESCE(p.codigo_fabricante, '—') as codigo_fabricante,
                p.titulo as titulo_produto,
                me.quantidade,
                me.preco_unitario as valor,
                me.tipo as tipo,
                COALESCE(e.nome_fantasia, e.razao_social, '—') as empresa_nome,
                me.observacao as observacao,
                'ajuste_manual' as origem,
                me.id as origem_id
            ");

        // ── Aplica filtros ────────────────────────────────────────────────────

        $tipo    = $request->tipo;
        $busca   = $request->busca;
        $dataIni = $request->data_ini;
        $dataFim = $request->data_fim;

        // Monta union base e aplica filtros de data em cada fonte individualmente
        // (filtros de texto e tipo aplicados no wrapper)

        $union = $compras->unionAll($pdvs)->unionAll($oss)->unionAll($ajustes);

        // Wrapper para filtros e ordenação
        $query = DB::table(DB::raw("({$union->toSql()}) as m"))
            ->mergeBindings($union)
            ->orderByDesc('m.data');

        if ($tipo) {
            $query->where('m.tipo', $tipo);
        }

        if ($busca) {
            $query->where(function ($q) use ($busca) {
                $q->where('m.titulo_produto',    'like', "%{$busca}%")
                  ->orWhere('m.codigo_fabricante', 'like', "%{$busca}%")
                  ->orWhere('m.referencia',         'like', "%{$busca}%")
                  ->orWhere('m.pessoa',             'like', "%{$busca}%");
            });
        }

        if ($dataIni) {
            $query->where('m.data', '>=', $dataIni . ' 00:00:00');
        }

        if ($dataFim) {
            $query->where('m.data', '<=', $dataFim . ' 23:59:59');
        }

        $movimentacoes = $query->paginate(30)->withQueryString();

        // Totalizadores (sem paginação, aplicando os mesmos filtros)
        $totais = DB::table(DB::raw("({$union->toSql()}) as m"))
            ->mergeBindings($union)
            ->selectRaw("
                COUNT(*) as total,
                SUM(CASE WHEN tipo = 'entrada' THEN quantidade ELSE 0 END) as qtd_entradas,
                SUM(CASE WHEN tipo = 'saida'   THEN quantidade ELSE 0 END) as qtd_saidas
            ")->first();

        return view('movimentacoes.index', compact('movimentacoes', 'totais'));
    }

    /**
     * Registra um ajuste manual de estoque (entrada ou saída).
     */
    public function store(Request $request)
    {
        $request->validate([
            'tipo'       => ['required', 'in:entrada,saida'],
            'produto_id' => ['required', 'exists:produto,id'],
            'quantidade' => ['required', 'numeric', 'min:0.001'],
            'empresa_id' => ['required', 'exists:empresa,id'],
        ]);

        $empresaId  = (int) $request->empresa_id;
        $produtoId  = (int) $request->produto_id;
        $quantidade = (float) $request->quantidade;
        $valor      = (float) str_replace(',', '.', $request->preco_unitario ?? 0);
        $referencia = trim($request->numero_referencia ?? '');
        $observacao = trim($request->observacao ?? '');

        // Garante que o registro de estoque existe
        $estoque = Estoque::firstOrCreate(
            ['empresa_id' => $empresaId, 'produto_id' => $produtoId],
            ['quantidade' => 0]
        );

        DB::beginTransaction();
        try {
            if ($request->tipo === 'entrada') {
                $saldoAnterior = $estoque->quantidade;
                $estoque->increment('quantidade', $quantidade);

                MovimentacaoEstoque::create([
                    'empresa_id'       => $empresaId,
                    'produto_id'       => $produtoId,
                    'tipo'             => 'entrada',
                    'origem'           => 'ajuste_manual',
                    'origem_id'        => null,
                    'quantidade'       => $quantidade,
                    'preco_unitario'   => $valor,
                    'saldo_anterior'   => $saldoAnterior,
                    'saldo_posterior'  => $estoque->fresh()->quantidade,
                    'usuario_id'       => auth()->id(),
                    'numero_referencia'=> $referencia ?: null,
                    'observacao'       => $observacao ?: null,
                ]);
            } else {
                if ($estoque->quantidade < $quantidade) {
                    return $this->jsonErro(
                        "Estoque insuficiente. Disponível: " .
                        number_format($estoque->quantidade, 3, ',', '.') . " unidades."
                    );
                }

                $saldoAnterior = $estoque->quantidade;
                $estoque->decrement('quantidade', $quantidade);

                MovimentacaoEstoque::create([
                    'empresa_id'       => $empresaId,
                    'produto_id'       => $produtoId,
                    'tipo'             => 'saida',
                    'origem'           => 'ajuste_manual',
                    'origem_id'        => null,
                    'quantidade'       => $quantidade,
                    'preco_unitario'   => $valor,
                    'saldo_anterior'   => $saldoAnterior,
                    'saldo_posterior'  => $estoque->fresh()->quantidade,
                    'usuario_id'       => auth()->id(),
                    'numero_referencia'=> $referencia ?: null,
                    'observacao'       => $observacao ?: null,
                ]);
            }

            DB::commit();
        } catch (\Exception $e) {
            DB::rollBack();
            return $this->jsonErro('Erro ao registrar movimentação: ' . $e->getMessage());
        }

        return $this->jsonSucesso('Movimentação registrada com sucesso!');
    }
}
