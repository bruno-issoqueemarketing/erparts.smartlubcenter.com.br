<?php

namespace App\Http\Controllers\Tecnico;

use App\Http\Controllers\Controller;
use App\Models\Tecnico;
use App\Models\Usuario;
use App\Models\Empresa;
use Illuminate\Http\Request;

class TecnicoController extends Controller
{
    public function index(Request $request)
    {
        $query = Tecnico::with(['usuario', 'empresa'])->orderBy('nome_completo');

        if ($busca = $request->busca) {
            $query->where(function ($q) use ($busca) {
                $q->where('nome_completo', 'like', "%{$busca}%")
                  ->orWhere('cpf',         'like', "%{$busca}%")
                  ->orWhere('whatsapp',    'like', "%{$busca}%");
            });
        }

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        if ($request->filled('empresa_id')) {
            $query->where('empresa_id', $request->empresa_id);
        }

        $tecnicos  = $query->paginate(15)->withQueryString();
        $empresas  = Empresa::where('status', 'ativo')->orderBy('nome_fantasia')->get();
        $usuarios  = Usuario::where('status', 'ativo')->orderBy('nome_completo')->get();

        return view('tecnicos.index', compact('tecnicos', 'empresas', 'usuarios'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'nome_completo' => ['required', 'string', 'max:200'],
            'cpf'           => ['nullable', 'string', 'max:20'],
            'whatsapp'      => ['nullable', 'string', 'max:20'],
            'empresa_id'    => ['required', 'exists:empresa,id'],
            'usuario_id'    => ['nullable', 'exists:usuario,id'],
            'status'        => ['required', 'in:ativo,inativo'],
        ]);

        $tecnico = Tecnico::create(array_merge(
            $request->only(['nome_completo', 'cpf', 'whatsapp', 'usuario_id', 'status']),
            ['empresa_id' => $this->empresaId()]
        ));

        if ($request->expectsJson()) {
            return $this->jsonSucesso('Técnico cadastrado com sucesso!', [
                'id'   => $tecnico->id,
                'text' => $tecnico->nome_completo,
            ], 201);
        }

        return $this->comSucesso('Técnico cadastrado com sucesso!', 'tecnicos.index');
    }

    public function update(Request $request, Tecnico $tecnico)
    {
        $request->validate([
            'nome_completo' => ['required', 'string', 'max:200'],
            'cpf'           => ['nullable', 'string', 'max:20'],
            'whatsapp'      => ['nullable', 'string', 'max:20'],
            'empresa_id'    => ['required', 'exists:empresa,id'],
            'usuario_id'    => ['nullable', 'exists:usuario,id'],
            'status'        => ['required', 'in:ativo,inativo'],
        ]);

        $tecnico->update($request->only([
            'nome_completo', 'cpf', 'whatsapp', 'empresa_id', 'usuario_id', 'status',
        ]));

        return $this->jsonSucesso('Técnico atualizado com sucesso!');
    }

    public function toggleStatus(Tecnico $tecnico)
    {
        $novoStatus = $tecnico->status === 'ativo' ? 'inativo' : 'ativo';
        $tecnico->update(['status' => $novoStatus]);

        return $this->jsonSucesso(
            $novoStatus === 'ativo' ? 'Técnico ativado.' : 'Técnico desativado.',
            ['status' => $novoStatus]
        );
    }

    public function destroy(Tecnico $tecnico)
    {
        // Só administradores podem excluir
        if (! auth()->user()->temAcesso('configuracao_erp')) {
            return $this->jsonErro('Apenas administradores podem excluir técnicos.');
        }

        if ($tecnico->ordensServico()->exists()) {
            return $this->jsonErro(
                'Não é possível excluir este técnico pois ele possui ordens de serviço vinculadas.'
            );
        }

        $tecnico->delete();

        return $this->jsonSucesso('Técnico excluído com sucesso!');
    }

    public function dados(Tecnico $tecnico)
    {
        return $this->jsonSucesso('Técnico carregado.', [
            'id'            => $tecnico->id,
            'nome_completo' => $tecnico->nome_completo,
            'cpf'           => $tecnico->cpf,
            'whatsapp'      => $tecnico->whatsapp,
            'empresa_id'    => $tecnico->empresa_id,
            'usuario_id'    => $tecnico->usuario_id,
            'status'        => $tecnico->status,
        ]);
    }

    public function buscar(Request $request)
    {
        $tecnicos = Tecnico::where('status', 'ativo')
            ->where('nome_completo', 'like', '%' . $request->q . '%')
            ->orderBy('nome_completo')
            ->limit(20)
            ->get()
            ->map(fn($t) => [
                'id'       => $t->id,
                'text'     => $t->nome_completo,
                'empresa'  => $t->empresa?->nome_fantasia,
                'whatsapp' => $t->whatsapp,
            ]);

        return response()->json(['results' => $tecnicos]);
    }
}
