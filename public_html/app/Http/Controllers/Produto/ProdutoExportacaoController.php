<?php

namespace App\Http\Controllers\Produto;

use App\Exports\ProdutosExport;
use App\Http\Controllers\Controller;
use App\Models\Marca;
use App\Models\Produto;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Maatwebsite\Excel\Facades\Excel;

class ProdutoExportacaoController extends Controller
{
    public function index(Request $request)
    {
        $query  = $this->buildQuery($request);
        $total  = $query->count();
        $marcas = Marca::orderBy('nome')->get();

        $stats = [
            'total'      => Produto::count(),
            'ativos'     => Produto::where('status', 'ativo')->count(),
            'sem_estoque'=> Produto::whereDoesntHave('estoques', fn($q) => $q->where('quantidade', '>', 0))->count(),
            'com_foto'   => Produto::has('imagens')->count(),
        ];

        return view('produtos.exportar', compact('total', 'marcas', 'stats'));
    }

    // ── Exportar Excel ────────────────────────────────────────────────────────

    public function excel(Request $request)
    {
        $filename = 'produtos-erparts-' . now()->format('Y-m-d') . '.xlsx';
        return Excel::download(new ProdutosExport($request->all()), $filename);
    }

    // ── Exportar PDF ──────────────────────────────────────────────────────────

    public function pdf(Request $request)
    {
        $modo = $request->get('modo', 'lista');

        $query = $this->buildQuery($request)->with(['marca', 'estoques', 'imagens', 'similares']);

        if ($modo === 'etiquetas') {
            $produtos = $query->orderBy('titulo')->get();
            $pdf = Pdf::loadView('produtos.exportar-pdf-etiquetas', compact('produtos'))
                ->setPaper('a4', 'portrait');
        } elseif ($modo === 'fichas') {
            $produtos = $query->with(['aplicacoes', 'categorias'])->orderBy('titulo')->get();
            $pdf = Pdf::loadView('produtos.exportar-pdf-fichas', compact('produtos'))
                ->setPaper('a4', 'portrait');
        } else {
            // lista (padrão)
            $produtos = $query->orderBy('titulo')->get();
            $pdf = Pdf::loadView('produtos.exportar-pdf-lista', compact('produtos'))
                ->setPaper('a4', 'landscape');
        }

        $filename = "produtos-{$modo}-" . now()->format('Y-m-d') . '.pdf';
        return $pdf->download($filename);
    }

    // ── Contar com filtros (AJAX) ─────────────────────────────────────────────

    public function contar(Request $request)
    {
        $total = $this->buildQuery($request)->count();
        return $this->jsonSucesso('ok', ['total' => $total]);
    }

    // ── Query com filtros ─────────────────────────────────────────────────────

    private function buildQuery(Request $request)
    {
        $query = Produto::query();

        if ($request->filled('marca_id')) {
            $query->where('marca_id', $request->marca_id);
        }
        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }
        if ($request->boolean('sem_estoque')) {
            $query->whereDoesntHave('estoques', fn($q) => $q->where('quantidade', '>', 0));
        }
        if ($request->filled('similaridade')) {
            $query->whereHas('similares', fn($q) =>
                $q->where('codigo_fabricante', 'like', '%' . $request->similaridade . '%')
            );
        }
        if ($request->filled('busca')) {
            $busca = $request->busca;
            $query->where(fn($q) => $q
                ->where('titulo', 'like', "%{$busca}%")
                ->orWhere('codigo_interno', 'like', "%{$busca}%")
                ->orWhere('codigo_fabricante', 'like', "%{$busca}%")
                ->orWhere('ean', 'like', "%{$busca}%")
            );
        }

        return $query;
    }
}
