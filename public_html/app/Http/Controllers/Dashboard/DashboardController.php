<?php

namespace App\Http\Controllers\Dashboard;

use App\Http\Controllers\Controller;
use App\Models\OrdemServico;
use App\Models\Financeiro;
use App\Models\Produto;
use App\Models\Agendamento;
use App\Models\Pdv;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;

class DashboardController extends Controller
{
    public function __invoke()
    {
        $empresaId = $this->empresaId();

        // ── OS em aberto ───────────────────────────────────────────────────
        $osEmAberto = OrdemServico::where('empresa_id', $empresaId)
            ->whereHas('statusOs', fn($q) =>
                $q->whereNotIn('nome', ['Concluída', 'Cancelada'])
            )->count();

        // ── Financeiro do mês atual ────────────────────────────────────────
        $receitaMes = Financeiro::where('empresa_id', $empresaId)
            ->where('tipo', 'receber')
            ->where('status', 'pago')
            ->whereMonth('data_vencimento', now()->month)
            ->whereYear('data_vencimento', now()->year)
            ->sum('valor');

        $despesaMes = Financeiro::where('empresa_id', $empresaId)
            ->where('tipo', 'pagar')
            ->where('status', 'pago')
            ->whereMonth('data_vencimento', now()->month)
            ->whereYear('data_vencimento', now()->year)
            ->sum('valor');

        $lucroBruto = $receitaMes - $despesaMes;

        // ── Contas a receber vencidas ──────────────────────────────────────
        $contasVencidas = Financeiro::where('empresa_id', $empresaId)
            ->where('tipo', 'receber')
            ->where('status', 'aberto')
            ->whereDate('data_vencimento', '<', today())
            ->count();

        // ── Agendamentos de hoje ───────────────────────────────────────────
        $agendamentosHoje = Agendamento::where('empresa_id', $empresaId)
            ->whereDate('data_agendada', today())
            ->where('status', 'agendado')
            ->count();

        // ── Estoque baixo (KPI) ────────────────────────────────────────────
        $estoqueBaixo = $empresaId
            ? $this->queryEstoqueBaixo($empresaId)->count()
            : 0;

        // ── Preview: 10 itens estoque baixo ───────────────────────────────
        $estoqueBaixoItens = $empresaId
            ? $this->queryEstoqueBaixo($empresaId)->limit(10)->get()
            : collect();

        // ── Preview: 10 itens sem estoque ─────────────────────────────────
        $semEstoqueItens = $empresaId
            ? $this->querySemEstoque($empresaId)->limit(10)->get()
            : collect();

        $semEstoqueTotal = $empresaId
            ? $this->querySemEstoque($empresaId)->count()
            : 0;

        // ── Contas a pagar hoje ────────────────────────────────────────────
        $contasPagarHoje = $empresaId
            ? Financeiro::where('empresa_id', $empresaId)
                ->where('tipo', 'pagar')
                ->where('status', 'aberto')
                ->whereDate('data_vencimento', today())
                ->sum('valor')
            : 0;

        // ── Vendas hoje (PDV + OS pagas) ───────────────────────────────────
        [$vendasHojeTotal, $vendasHojeTicket, $vendasHojeQtd] = $empresaId
            ? $this->calcularVendas($empresaId, today(), today())
            : [0, 0, 0];

        // ── Gráfico: entradas x saídas dos últimos 6 meses ────────────────
        $graficoMeses = collect();
        if ($empresaId) {
            $graficoMeses = Financeiro::selectRaw("
                    DATE_FORMAT(data_vencimento, '%Y-%m') as mes,
                    tipo,
                    SUM(valor) as total
                ")
                ->where('status', 'pago')
                ->where('empresa_id', $empresaId)
                ->where('data_vencimento', '>=', now()->subMonths(5)->startOfMonth())
                ->groupBy('mes', 'tipo')
                ->orderBy('mes')
                ->get()
                ->groupBy('mes');
        }

        // ── Produtos mais vendidos (mês atual) ────────────────────────────
        $maisProdutosVendidos = collect();
        if ($empresaId) {
            $maisProdutosVendidos = DB::table('ordem_servico_produto as osp')
                ->join('produto as p', 'p.id', '=', 'osp.produto_id')
                ->join('ordem_servico as os', 'os.id', '=', 'osp.os_id')
                ->where('os.empresa_id', $empresaId)
                ->whereMonth('os.created_at', now()->month)
                ->whereYear('os.created_at', now()->year)
                ->selectRaw('p.id, p.titulo, p.codigo_interno, SUM(osp.quantidade) as total_vendido, SUM(osp.subtotal) as total_valor')
                ->groupBy('p.id', 'p.titulo', 'p.codigo_interno')
                ->orderByDesc('total_vendido')
                ->limit(10)
                ->get();
        }

        // ── OS por status ──────────────────────────────────────────────────
        $osporStatus = collect();
        if ($empresaId) {
            $osporStatus = OrdemServico::join('status_os', 'status_os.id', '=', 'ordem_servico.status_os_id')
                ->where('ordem_servico.empresa_id', $empresaId)
                ->selectRaw('status_os.nome, status_os.cor, COUNT(*) as total')
                ->groupBy('status_os.id', 'status_os.nome', 'status_os.cor')
                ->get();
        }

        return view('dashboard.index', compact(
            'osEmAberto', 'receitaMes', 'despesaMes', 'lucroBruto',
            'contasVencidas', 'agendamentosHoje', 'estoqueBaixo',
            'estoqueBaixoItens', 'semEstoqueItens', 'semEstoqueTotal',
            'contasPagarHoje', 'vendasHojeTotal', 'vendasHojeTicket', 'vendasHojeQtd',
            'graficoMeses', 'maisProdutosVendidos', 'osporStatus'
        ));
    }

    // ── AJAX: lista paginada estoque baixo ────────────────────────────────────

    public function estoqueBaixo(Request $request)
    {
        $empresaId = $this->empresaId();
        $page      = max(1, (int) $request->input('page', 1));
        $perPage   = 20;

        $query = $this->queryEstoqueBaixo($empresaId);
        $total = $query->count();
        $itens = $query->forPage($page, $perPage)->get();

        return response()->json([
            'itens'   => $itens,
            'total'   => $total,
            'pagina'  => $page,
            'paginas' => (int) ceil($total / $perPage),
        ]);
    }

    // ── AJAX: lista paginada sem estoque ─────────────────────────────────────

    public function semEstoque(Request $request)
    {
        $empresaId = $this->empresaId();
        $page      = max(1, (int) $request->input('page', 1));
        $perPage   = 20;

        $query = $this->querySemEstoque($empresaId);
        $total = $query->count();
        $itens = $query->forPage($page, $perPage)->get();

        return response()->json([
            'itens'   => $itens,
            'total'   => $total,
            'pagina'  => $page,
            'paginas' => (int) ceil($total / $perPage),
        ]);
    }

    // ── AJAX: contas a pagar por período ─────────────────────────────────────

    public function contasPagar(Request $request)
    {
        $empresaId = $this->empresaId();
        [$inicio, $fim] = $this->resolverPeriodo($request);

        $query = Financeiro::where('empresa_id', $empresaId)
            ->where('tipo', 'pagar')
            ->where('status', 'aberto')
            ->whereBetween('data_vencimento', [$inicio, $fim]);

        $total    = (float) $query->sum('valor');
        $qtd      = $query->count();
        $vencidas = Financeiro::where('empresa_id', $empresaId)
            ->where('tipo', 'pagar')
            ->where('status', 'aberto')
            ->whereBetween('data_vencimento', [$inicio, $fim])
            ->whereDate('data_vencimento', '<', today())
            ->count();

        return response()->json([
            'total'    => $total,
            'qtd'      => $qtd,
            'vencidas' => $vencidas,
            'periodo'  => Carbon::parse($inicio)->format('d/m/Y') . ' — ' . Carbon::parse($fim)->format('d/m/Y'),
        ]);
    }

    // ── AJAX: resumo de vendas por período ────────────────────────────────────

    public function vendas(Request $request)
    {
        $empresaId = $this->empresaId();
        [$inicio, $fim] = $this->resolverPeriodo($request);

        [$total, $ticket, $qtd] = $this->calcularVendas($empresaId, $inicio, $fim);

        return response()->json([
            'total'   => $total,
            'ticket'  => $ticket,
            'qtd'     => $qtd,
            'periodo' => Carbon::parse($inicio)->format('d/m/Y') . ' — ' . Carbon::parse($fim)->format('d/m/Y'),
        ]);
    }

    // ── Helpers privados ──────────────────────────────────────────────────────

    private function queryEstoqueBaixo(int $empresaId)
    {
        return DB::table('estoque as e')
            ->join('produto as p', 'p.id', '=', 'e.produto_id')
            ->where('e.empresa_id', $empresaId)
            ->where('p.estoque_minimo', '>', 0)
            ->where('e.quantidade', '>', 0)
            ->whereColumn('e.quantidade', '<=', 'p.estoque_minimo')
            ->orderBy('e.quantidade')
            ->select([
                'p.id', 'p.titulo', 'p.codigo_interno',
                'e.quantidade', 'p.estoque_minimo', 'p.estoque_ideal',
                'p.unidade_medida',
            ]);
    }

    private function querySemEstoque(int $empresaId)
    {
        return DB::table('estoque as e')
            ->join('produto as p', 'p.id', '=', 'e.produto_id')
            ->where('e.empresa_id', $empresaId)
            ->where('e.quantidade', '<=', 0)
            ->orderBy('p.titulo')
            ->select([
                'p.id', 'p.titulo', 'p.codigo_interno',
                'e.quantidade', 'p.estoque_minimo', 'p.estoque_ideal',
                'p.unidade_medida',
            ]);
    }

    private function calcularVendas(int $empresaId, $inicio, $fim): array
    {
        // PDV finalizados
        $pdvTotal = (float) Pdv::where('empresa_id', $empresaId)
            ->where('status', 'finalizado')
            ->whereBetween('created_at', [
                Carbon::parse($inicio)->startOfDay(),
                Carbon::parse($fim)->endOfDay(),
            ])
            ->sum('valor_total');

        $pdvQtd = Pdv::where('empresa_id', $empresaId)
            ->where('status', 'finalizado')
            ->whereBetween('created_at', [
                Carbon::parse($inicio)->startOfDay(),
                Carbon::parse($fim)->endOfDay(),
            ])
            ->count();

        // OS com pagamento recebido no período
        $osTotal = (float) Financeiro::where('empresa_id', $empresaId)
            ->where('tipo', 'receber')
            ->where('status', 'pago')
            ->where('origem', 'os')
            ->whereBetween('data_pagamento', [$inicio, $fim])
            ->sum('valor');

        $osQtd = Financeiro::where('empresa_id', $empresaId)
            ->where('tipo', 'receber')
            ->where('status', 'pago')
            ->where('origem', 'os')
            ->whereBetween('data_pagamento', [$inicio, $fim])
            ->distinct('origem_id')
            ->count('origem_id');

        $total = $pdvTotal + $osTotal;
        $qtd   = $pdvQtd + $osQtd;
        $ticket = $qtd > 0 ? round($total / $qtd, 2) : 0;

        return [$total, $ticket, $qtd];
    }

    private function resolverPeriodo(Request $request): array
    {
        $periodo = $request->input('periodo', 'hoje');

        if ($periodo === 'periodo') {
            $inicio = $request->input('inicio', today()->format('Y-m-d'));
            $fim    = $request->input('fim', today()->format('Y-m-d'));
        } else {
            [$inicio, $fim] = match($periodo) {
                'semana' => [now()->startOfWeek()->format('Y-m-d'), now()->endOfWeek()->format('Y-m-d')],
                'mes'    => [now()->startOfMonth()->format('Y-m-d'), now()->endOfMonth()->format('Y-m-d')],
                default  => [today()->format('Y-m-d'), today()->format('Y-m-d')], // hoje
            };
        }

        return [$inicio, $fim];
    }
}
