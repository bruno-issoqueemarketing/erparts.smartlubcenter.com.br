<?php

namespace App\Http\Controllers\Relatorios;

use App\Http\Controllers\Controller;
use App\Models\Cliente;
use App\Models\Produto;
use App\Models\Fornecedor;
use App\Models\Veiculo;
use App\Models\Financeiro;
use App\Models\NotaFiscal;
use App\Models\OrdemServico;
use App\Models\Pdv;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Barryvdh\DomPDF\Facade\Pdf;
use Maatwebsite\Excel\Facades\Excel;

class RelatoriosController extends Controller
{
    // -------------------------------------------------------------------------
    // Clientes
    // -------------------------------------------------------------------------

    public function clientes(Request $request)
    {
        $query = Cliente::query();

        if ($request->filled('cidade'))  $query->whereHas('enderecos', fn($q) => $q->where('cidade', $request->cidade));
        if ($request->filled('estado'))  $query->whereHas('enderecos', fn($q) => $q->where('estado', $request->estado));
        if ($request->filled('status'))  $query->where('status', $request->status);
        if ($request->filled('sexo'))    $query->where('sexo', $request->sexo);
        if ($request->filled('aniversario')) $query->aniversariantes($request->aniversario);

        $clientes = $query->with('enderecos')->orderBy('nome_completo')->get();

        return $this->exportar($request, 'relatorios.clientes', compact('clientes'), 'relatorio-clientes');
    }

    // -------------------------------------------------------------------------
    // Produtos
    // -------------------------------------------------------------------------

    public function produtos(Request $request)
    {
        $empresaId = $this->empresaId();
        $query     = Produto::with(['marca', 'estoques' => fn($q) => $q->where('empresa_id', $empresaId)]);

        if ($request->filtro === 'mais_vendidos') {
            $query->withCount(['movimentacoes as total_vendido' => fn($q) => $q->where('tipo', 'saida')])->orderByDesc('total_vendido');
        }
        if ($request->filtro === 'estoque_baixo')  $query->estoqueBaixo($empresaId);
        if ($request->filtro === 'sem_estoque')    $query->semEstoque($empresaId);
        if ($request->filled('categoria_id'))      $query->whereHas('categorias', fn($q) => $q->where('categoria.id', $request->categoria_id));
        if ($request->filled('marca_id'))          $query->where('marca_id', $request->marca_id);

        $produtos = $query->get();

        return $this->exportar($request, 'relatorios.produtos', compact('produtos'), 'relatorio-produtos');
    }

    // -------------------------------------------------------------------------
    // Financeiro
    // -------------------------------------------------------------------------

    public function financeiro(Request $request)
    {
        $request->validate([
            'data_inicio' => ['required', 'date'],
            'data_fim'    => ['required', 'date', 'gte:data_inicio'],
        ]);

        $receitas = Financeiro::receber()
            ->periodo($request->data_inicio, $request->data_fim)
            ->with(['cliente', 'planoConta', 'formaPagamento'])
            ->get();

        $despesas = Financeiro::pagar()
            ->periodo($request->data_inicio, $request->data_fim)
            ->with(['fornecedor', 'planoConta'])
            ->get();

        $totalReceitas = $receitas->where('status', 'pago')->sum('valor');
        $totalDespesas = $despesas->where('status', 'pago')->sum('valor');
        $lucroBruto    = $totalReceitas - $totalDespesas;

        return $this->exportar($request, 'relatorios.financeiro', compact(
            'receitas', 'despesas', 'totalReceitas', 'totalDespesas', 'lucroBruto'
        ), 'relatorio-financeiro');
    }

    // -------------------------------------------------------------------------
    // Lucratividade
    // -------------------------------------------------------------------------

    public function lucratividade(Request $request)
    {
        $empresaId = $this->empresaId();

        $query = DB::table('ordem_servico as os')
            ->join('empresa', 'empresa.id', '=', 'os.empresa_id')
            ->join('ordem_servico_produto as osp', 'osp.os_id', '=', 'os.id')
            ->join('produto as p', 'p.id', '=', 'osp.produto_id')
            ->where('os.empresa_id', $empresaId)
            ->selectRaw('
                os.numero,
                os.created_at,
                SUM(osp.subtotal) as receita,
                SUM(osp.quantidade * p.preco_custo) as custo,
                SUM(osp.subtotal) - SUM(osp.quantidade * p.preco_custo) as lucro
            ')
            ->groupBy('os.id', 'os.numero', 'os.created_at');

        if ($request->filled('data_inicio') && $request->filled('data_fim')) {
            $query->whereBetween('os.created_at', [$request->data_inicio, $request->data_fim]);
        }

        $dados = $query->orderByDesc('os.created_at')->get();

        return $this->exportar($request, 'relatorios.lucratividade', compact('dados'), 'relatorio-lucratividade');
    }

    // -------------------------------------------------------------------------
    // Fiscal
    // -------------------------------------------------------------------------

    public function fiscal(Request $request)
    {
        $notas = NotaFiscal::with('destinatario')
            ->when($request->tipo, fn($q) => $q->where('tipo', $request->tipo))
            ->when($request->filled('data_inicio') && $request->filled('data_fim'),
                fn($q) => $q->porPeriodo($request->data_inicio, $request->data_fim)
            )
            ->latest()
            ->get();

        return $this->exportar($request, 'relatorios.fiscal', compact('notas'), 'relatorio-fiscal');
    }

    // -------------------------------------------------------------------------
    // Helper de exportação
    // -------------------------------------------------------------------------

    private function exportar(Request $request, string $view, array $dados, string $nomeArquivo): mixed
    {
        $formato = $request->formato ?? 'html';

        if ($formato === 'pdf') {
            $pdf = Pdf::loadView($view, $dados)->setPaper('a4', 'landscape');
            return $pdf->download("{$nomeArquivo}.pdf");
        }

        if ($formato === 'excel') {
            return Excel::download(new \App\Exports\GenericExport($dados, $view), "{$nomeArquivo}.xlsx");
        }

        return view($view, $dados);
    }
}
