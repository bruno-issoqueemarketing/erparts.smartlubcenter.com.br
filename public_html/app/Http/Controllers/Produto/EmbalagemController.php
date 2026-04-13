<?php

namespace App\Http\Controllers\Produto;

use App\Http\Controllers\Controller;
use App\Models\Embalagem;
use Illuminate\Http\Request;

class EmbalagemController extends Controller
{
    public function index()
    {
        $embalagens = Embalagem::orderBy('titulo')->paginate(15);

        return view('produtos.embalagens.index', compact('embalagens'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'titulo'      => ['required', 'string', 'max:100'],
            'altura'      => ['nullable', 'numeric', 'min:0'],
            'largura'     => ['nullable', 'numeric', 'min:0'],
            'comprimento' => ['nullable', 'numeric', 'min:0'],
            'profundidade'=> ['nullable', 'numeric', 'min:0'],
        ]);

        $embalagem = Embalagem::create($request->only(['titulo', 'altura', 'largura', 'comprimento', 'profundidade']));

        return $this->jsonSucesso('Embalagem criada com sucesso!', ['id' => $embalagem->id], 201);
    }

    public function update(Request $request, Embalagem $embalagem)
    {
        $request->validate([
            'titulo'      => ['required', 'string', 'max:100'],
            'altura'      => ['nullable', 'numeric', 'min:0'],
            'largura'     => ['nullable', 'numeric', 'min:0'],
            'comprimento' => ['nullable', 'numeric', 'min:0'],
            'profundidade'=> ['nullable', 'numeric', 'min:0'],
        ]);

        $embalagem->update($request->only(['titulo', 'altura', 'largura', 'comprimento', 'profundidade']));

        return $this->jsonSucesso('Embalagem atualizada com sucesso!');
    }

    public function destroy(Embalagem $embalagem)
    {
        $embalagem->delete();

        return $this->jsonSucesso('Embalagem excluída com sucesso!');
    }
}
