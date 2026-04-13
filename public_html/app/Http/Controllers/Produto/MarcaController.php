<?php

namespace App\Http\Controllers\Produto;

use App\Http\Controllers\Controller;
use App\Models\Marca;
use Illuminate\Http\Request;

class MarcaController extends Controller
{
    public function index(Request $request)
    {
        $query = Marca::withCount('produtos')->orderBy('nome');

        if ($busca = $request->busca) {
            $query->where('nome', 'like', "%{$busca}%");
        }

        $marcas = $query->paginate(15)->withQueryString();

        return view('produtos.marcas.index', compact('marcas'));
    }

    public function store(Request $request)
    {
        $request->validate(['nome' => ['required', 'string', 'max:100', 'unique:marca,nome']]);

        $marca = Marca::create(['nome' => $request->nome]);

        return $this->jsonSucesso('Marca criada com sucesso!', ['id' => $marca->id, 'nome' => $marca->nome], 201);
    }

    public function update(Request $request, Marca $marca)
    {
        $request->validate(['nome' => ['required', 'string', 'max:100', 'unique:marca,nome,' . $marca->id]]);

        $marca->update(['nome' => $request->nome]);

        return $this->jsonSucesso('Marca atualizada com sucesso!');
    }

    public function destroy(Marca $marca)
    {
        if ($marca->produtos()->exists()) {
            return $this->jsonErro('Não é possível excluir esta marca, existem produtos vinculados a ela.');
        }

        $marca->delete();

        return $this->jsonSucesso('Marca excluída com sucesso!');
    }

    public function buscar(Request $request)
    {
        $marcas = Marca::where('nome', 'like', '%' . $request->q . '%')
            ->orderBy('nome')
            ->limit(20)
            ->get(['id', 'nome'])
            ->map(fn($m) => ['id' => $m->id, 'text' => $m->nome]);

        return response()->json(['results' => $marcas]);
    }
}
