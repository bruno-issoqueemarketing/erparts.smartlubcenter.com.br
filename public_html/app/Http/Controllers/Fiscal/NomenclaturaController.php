<?php

namespace App\Http\Controllers\Fiscal;

use App\Http\Controllers\Controller;
use App\Models\Nomenclatura;
use Illuminate\Http\Request;

class NomenclaturaController extends Controller
{
    public function index(Request $request)
    {
        $busca      = $request->input('busca');
        $categoria  = $request->input('categoria');
        $soAtivos   = $request->boolean('soAtivos', false);

        $query = Nomenclatura::query()->orderBy('codigo');

        if ($busca) {
            $query->buscar($busca);
        }
        if ($categoria) {
            $query->where('categoria', $categoria);
        }
        if ($soAtivos) {
            $query->ativo();
        }

        $nomenclaturas = $query->paginate(50)->withQueryString();
        $categorias    = Nomenclatura::select('categoria')->distinct()->whereNotNull('categoria')->orderBy('categoria')->pluck('categoria');

        $totais = [
            'total'   => Nomenclatura::count(),
            'ativos'  => Nomenclatura::where('ativo', true)->count(),
            'inativos'=> Nomenclatura::where('ativo', false)->count(),
        ];

        return view('fiscal.nomenclaturas.index', compact('nomenclaturas', 'categorias', 'totais', 'busca', 'categoria', 'soAtivos'));
    }

    public function store(Request $request)
    {
        $dados = $request->validate([
            'codigo'    => ['required', 'string', 'max:15', 'unique:nomenclatura,codigo'],
            'descricao' => ['required', 'string', 'max:500'],
            'unidade'   => ['nullable', 'string', 'max:10'],
            'categoria' => ['nullable', 'string', 'max:100'],
            'ativo'     => ['nullable', 'boolean'],
        ]);

        $dados['codigo'] = strtoupper(trim($dados['codigo']));
        $dados['ativo']  = $request->boolean('ativo', true);

        $nom = Nomenclatura::create($dados);

        return $this->jsonSucesso('Nomenclatura cadastrada com sucesso!', $nom);
    }

    public function update(Request $request, Nomenclatura $nomenclatura)
    {
        $dados = $request->validate([
            'codigo'    => ['required', 'string', 'max:15', 'unique:nomenclatura,codigo,' . $nomenclatura->id],
            'descricao' => ['required', 'string', 'max:500'],
            'unidade'   => ['nullable', 'string', 'max:10'],
            'categoria' => ['nullable', 'string', 'max:100'],
            'ativo'     => ['nullable', 'boolean'],
        ]);

        $dados['codigo'] = strtoupper(trim($dados['codigo']));
        $dados['ativo']  = $request->boolean('ativo', true);

        $nomenclatura->update($dados);

        return $this->jsonSucesso('Nomenclatura atualizada com sucesso!', $nomenclatura->fresh());
    }

    public function destroy(Nomenclatura $nomenclatura)
    {
        $nomenclatura->delete();
        return $this->jsonSucesso('Nomenclatura excluída com sucesso!');
    }

    public function toggleAtivo(Nomenclatura $nomenclatura)
    {
        $nomenclatura->update(['ativo' => ! $nomenclatura->ativo]);
        $label = $nomenclatura->ativo ? 'ativada' : 'desativada';
        return $this->jsonSucesso("Nomenclatura {$label} com sucesso!", $nomenclatura->fresh());
    }

    /**
     * Endpoint de autocomplete — usado no campo NCM do produto.
     * GET /fiscal/nomenclaturas/buscar?q=termo&limit=15
     */
    public function buscar(Request $request)
    {
        $q     = $request->input('q', '');
        $limit = min((int) $request->input('limit', 15), 50);

        if (strlen($q) < 2) {
            return response()->json([]);
        }

        $resultados = Nomenclatura::ativo()
            ->buscar($q)
            ->orderByRaw("CASE WHEN codigo LIKE ? THEN 0 ELSE 1 END", [$q . '%'])
            ->orderBy('codigo')
            ->limit($limit)
            ->get(['id', 'codigo', 'descricao', 'unidade', 'categoria']);

        return response()->json($resultados);
    }
}
