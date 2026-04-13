<?php

namespace App\Http\Controllers\Produto;

use App\Http\Controllers\Controller;
use App\Models\TabelaPreco;
use Illuminate\Http\Request;

class TabelaPrecoController extends Controller
{
    public function index()
    {
        $tabelas = TabelaPreco::orderBy('titulo')->paginate(15);

        return view('produtos.tabelas-preco.index', compact('tabelas'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'titulo' => ['required', 'string', 'max:100'],
            'margem' => ['nullable', 'numeric', 'min:0'],
        ]);

        $tabela = TabelaPreco::create([
            'titulo' => $request->titulo,
            'margem' => $request->margem ?? 0,
        ]);

        return $this->jsonSucesso('Tabela de preço criada com sucesso!', ['id' => $tabela->id], 201);
    }

    public function update(Request $request, TabelaPreco $tabelaPreco)
    {
        $request->validate([
            'titulo' => ['required', 'string', 'max:100'],
            'margem' => ['nullable', 'numeric', 'min:0'],
        ]);

        $tabelaPreco->update([
            'titulo' => $request->titulo,
            'margem' => $request->margem ?? 0,
        ]);

        return $this->jsonSucesso('Tabela de preço atualizada com sucesso!');
    }

    public function destroy(TabelaPreco $tabelaPreco)
    {
        $tabelaPreco->delete();

        return $this->jsonSucesso('Tabela de preço excluída com sucesso!');
    }
}
