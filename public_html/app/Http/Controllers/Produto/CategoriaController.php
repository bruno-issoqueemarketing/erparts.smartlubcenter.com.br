<?php

namespace App\Http\Controllers\Produto;

use App\Http\Controllers\Controller;
use App\Models\Categoria;
use App\Models\Subcategoria;
use Illuminate\Http\Request;

class CategoriaController extends Controller
{
    public function index()
    {
        $categorias = Categoria::with('subcategorias')
            ->withCount('produtos')
            ->orderBy('nome')
            ->get();

        return view('produtos.categorias.index', compact('categorias'));
    }

    public function store(Request $request)
    {
        $request->validate(['nome' => ['required', 'string', 'max:100', 'unique:categoria,nome']]);

        $categoria = Categoria::create(['nome' => $request->nome]);

        return $this->jsonSucesso('Categoria criada com sucesso!', ['id' => $categoria->id], 201);
    }

    public function update(Request $request, Categoria $categoria)
    {
        $request->validate(['nome' => ['required', 'string', 'max:100', 'unique:categoria,nome,' . $categoria->id]]);

        $categoria->update(['nome' => $request->nome]);

        return $this->jsonSucesso('Categoria atualizada com sucesso!');
    }

    public function destroy(Categoria $categoria)
    {
        if ($categoria->produtos()->exists()) {
            return $this->jsonErro('Não é possível excluir esta categoria, existem produtos vinculados.');
        }

        $categoria->subcategorias()->delete();
        $categoria->delete();

        return $this->jsonSucesso('Categoria excluída com sucesso!');
    }

    // ── Subcategorias ─────────────────────────────────────────────────────────

    public function storeSubcategoria(Request $request, Categoria $categoria)
    {
        $request->validate(['nome' => ['required', 'string', 'max:100']]);

        $sub = $categoria->subcategorias()->create(['nome' => $request->nome]);

        return $this->jsonSucesso('Subcategoria criada com sucesso!', ['id' => $sub->id], 201);
    }

    public function updateSubcategoria(Request $request, Subcategoria $subcategoria)
    {
        $request->validate(['nome' => ['required', 'string', 'max:100']]);

        $subcategoria->update(['nome' => $request->nome]);

        return $this->jsonSucesso('Subcategoria atualizada com sucesso!');
    }

    public function destroySubcategoria(Subcategoria $subcategoria)
    {
        $subcategoria->delete();

        return $this->jsonSucesso('Subcategoria excluída com sucesso!');
    }
}
