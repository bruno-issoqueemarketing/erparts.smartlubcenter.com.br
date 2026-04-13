<?php

namespace App\Http\Controllers\Financeiro;

use App\Http\Controllers\Controller;
use App\Models\PlanoConta;
use Illuminate\Http\Request;

class PlanoContaController extends Controller
{
    public function index(Request $request)
    {
        $tipo  = $request->tipo; // 'receita' | 'despesa' | null
        $busca = $request->busca;

        $query = PlanoConta::orderByRaw("tipo = 'receita' DESC")
            ->orderBy('nome');

        if ($tipo) {
            $query->where('tipo', $tipo);
        }

        if ($busca) {
            $query->where(function ($q) use ($busca) {
                $q->where('nome',      'like', "%{$busca}%")
                  ->orWhere('descricao','like', "%{$busca}%");
            });
        }

        $planos    = $query->withCount('financeiros')->paginate(20)->withQueryString();
        $totais    = PlanoConta::selectRaw("tipo, COUNT(*) as total, SUM(ativo) as ativos")
            ->groupBy('tipo')
            ->get()
            ->keyBy('tipo');

        return view('financeiro.plano-contas.index', compact('planos', 'totais'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'nome'      => ['required', 'string', 'max:100', 'unique:plano_conta,nome'],
            'tipo'      => ['required', 'in:receita,despesa'],
            'descricao' => ['nullable', 'string', 'max:300'],
            'ativo'     => ['nullable', 'boolean'],
        ]);

        $plano = PlanoConta::create([
            'nome'      => $request->nome,
            'tipo'      => $request->tipo,
            'descricao' => $request->descricao,
            'ativo'     => $request->boolean('ativo', true),
        ]);

        return $this->jsonSucesso('Plano de conta criado com sucesso!', [
            'id'   => $plano->id,
            'nome' => $plano->nome,
            'tipo' => $plano->tipo,
        ], 201);
    }

    public function show(PlanoConta $planoConta)
    {
        return $this->jsonSucesso('Plano carregado.', [
            'id'        => $planoConta->id,
            'nome'      => $planoConta->nome,
            'tipo'      => $planoConta->tipo,
            'descricao' => $planoConta->descricao,
            'ativo'     => $planoConta->ativo,
        ]);
    }

    public function update(Request $request, PlanoConta $planoConta)
    {
        $request->validate([
            'nome'      => ['required', 'string', 'max:100', "unique:plano_conta,nome,{$planoConta->id}"],
            'tipo'      => ['required', 'in:receita,despesa'],
            'descricao' => ['nullable', 'string', 'max:300'],
            'ativo'     => ['nullable', 'boolean'],
        ]);

        $planoConta->update([
            'nome'      => $request->nome,
            'tipo'      => $request->tipo,
            'descricao' => $request->descricao,
            'ativo'     => $request->boolean('ativo', true),
        ]);

        return $this->jsonSucesso('Plano de conta atualizado com sucesso!');
    }

    public function destroy(PlanoConta $planoConta)
    {
        if ($planoConta->financeiros()->exists()) {
            $qtd = $planoConta->financeiros()->count();
            return $this->jsonErro(
                "Não é possível excluir. Este plano está vinculado a {$qtd} lançamento(s) financeiro(s)."
            );
        }

        $planoConta->delete();

        return $this->jsonSucesso('Plano de conta excluído com sucesso!');
    }

    public function toggleAtivo(PlanoConta $planoConta)
    {
        $planoConta->update(['ativo' => !$planoConta->ativo]);

        return $this->jsonSucesso(
            $planoConta->ativo ? 'Plano ativado.' : 'Plano desativado.',
            ['ativo' => $planoConta->ativo]
        );
    }

    public function buscar(Request $request)
    {
        $planos = PlanoConta::where('ativo', true)
            ->where(function ($q) use ($request) {
                $q->where('nome', 'like', '%' . $request->q . '%');
            })
            ->when($request->tipo, fn($q) => $q->where('tipo', $request->tipo))
            ->orderBy('tipo')
            ->orderBy('nome')
            ->limit(30)
            ->get()
            ->map(fn($p) => [
                'id'   => $p->id,
                'text' => "[{$p->tipo}] {$p->nome}",
                'tipo' => $p->tipo,
                'nome' => $p->nome,
            ]);

        return response()->json(['results' => $planos]);
    }

    /**
     * Retorna planos agrupados por tipo para uso em selects de formulários
     */
    public function listar()
    {
        $planos = PlanoConta::where('ativo', true)
            ->orderBy('tipo')
            ->orderBy('nome')
            ->get(['id', 'nome', 'tipo']);

        return $this->jsonSucesso('Planos carregados.', [
            'receitas' => $planos->where('tipo', 'receita')->values(),
            'despesas' => $planos->where('tipo', 'despesa')->values(),
        ]);
    }
}
