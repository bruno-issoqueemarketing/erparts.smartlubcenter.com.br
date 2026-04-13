<?php

namespace App\Http\Controllers\Configuracoes;

use App\Http\Controllers\Controller;
use App\Models\Usuario;
use App\Models\Permissao;
use App\Models\Empresa;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rules\Password;

class UsuarioController extends Controller
{
    public function index(Request $request)
    {
        $query = Usuario::with(['permissao', 'empresaAtiva', 'empresas'])
            ->orderBy('nome_completo');

        if ($busca = $request->busca) {
            $query->where(function ($q) use ($busca) {
                $q->where('nome_completo', 'like', "%{$busca}%")
                  ->orWhere('email',       'like', "%{$busca}%");
            });
        }

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        if ($request->filled('permissao_id')) {
            $query->where('permissao_id', $request->permissao_id);
        }

        $usuarios   = $query->paginate(15)->withQueryString();
        $permissoes = Permissao::orderBy('nome')->get();
        $empresas   = Empresa::where('status', 'ativo')->orderBy('razao_social')->get();

        return view('configuracoes.usuarios.index', compact('usuarios', 'permissoes', 'empresas'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'nome_completo'    => ['required', 'string', 'max:150'],
            'email'            => ['required', 'email', 'max:150', 'unique:usuario,email'],
            'senha'            => ['required', 'string', 'min:8', 'confirmed'],
            'status'           => ['required', 'in:ativo,inativo'],
            'permissao_id'     => ['nullable', 'exists:permissao,id'],
            'empresa_ativa_id' => ['required', 'exists:empresa,id'],
            'empresas'         => ['nullable', 'array'],
            'empresas.*'       => ['exists:empresa,id'],
            'foto'             => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ]);

        $usuario = Usuario::create([
            'nome_completo'    => $request->nome_completo,
            'email'            => $request->email,
            'senha'            => Hash::make($request->senha),
            'status'           => $request->status,
            'permissao_id'     => $request->permissao_id,
            'empresa_ativa_id' => $request->empresa_ativa_id,
        ]);

        if ($request->hasFile('foto')) {
            $path = $request->file('foto')->store("usuarios/{$usuario->id}", 'public');
            $usuario->update(['foto' => '/storage/' . $path]);
        }

        $empresas = $request->empresas ?? [$request->empresa_ativa_id];
        if (!in_array($request->empresa_ativa_id, $empresas)) {
            $empresas[] = $request->empresa_ativa_id;
        }
        $usuario->empresas()->sync($empresas);

        return $this->jsonSucesso('Usuário cadastrado com sucesso!', ['id' => $usuario->id], 201);
    }

    public function dados(Usuario $usuario)
    {
        $usuario->load(['permissao', 'empresas', 'empresaAtiva']);

        return $this->jsonSucesso('Usuário carregado.', [
            'id'               => $usuario->id,
            'nome_completo'    => $usuario->nome_completo,
            'email'            => $usuario->email,
            'status'           => $usuario->status,
            'permissao_id'     => $usuario->permissao_id,
            'empresa_ativa_id' => $usuario->empresa_ativa_id,
            'foto'             => $usuario->foto,
            'empresas'         => $usuario->empresas->pluck('id')->toArray(),
        ]);
    }

    public function update(Request $request, Usuario $usuario)
    {
        $request->validate([
            'nome_completo'    => ['required', 'string', 'max:150'],
            'email'            => ['required', 'email', 'max:150', "unique:usuario,email,{$usuario->id}"],
            'senha'            => ['nullable', 'string', 'min:8', 'confirmed'],
            'status'           => ['required', 'in:ativo,inativo'],
            'permissao_id'     => ['nullable', 'exists:permissao,id'],
            'empresa_ativa_id' => ['required', 'exists:empresa,id'],
            'empresas'         => ['nullable', 'array'],
            'empresas.*'       => ['exists:empresa,id'],
            'foto'             => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ]);

        $dados = [
            'nome_completo'    => $request->nome_completo,
            'email'            => $request->email,
            'status'           => $request->status,
            'permissao_id'     => $request->permissao_id,
            'empresa_ativa_id' => $request->empresa_ativa_id,
        ];

        if ($request->filled('senha')) {
            $dados['senha'] = Hash::make($request->senha);
        }

        $usuario->update($dados);

        if ($request->hasFile('foto')) {
            if ($usuario->foto) {
                Storage::delete(str_replace('/storage/', 'public/', $usuario->foto));
            }
            $path = $request->file('foto')->store("usuarios/{$usuario->id}", 'public');
            $usuario->update(['foto' => '/storage/' . $path]);
        }

        $empresas = $request->empresas ?? [$request->empresa_ativa_id];
        if (!in_array($request->empresa_ativa_id, $empresas)) {
            $empresas[] = $request->empresa_ativa_id;
        }
        $usuario->empresas()->sync($empresas);

        return $this->jsonSucesso('Usuário atualizado com sucesso!');
    }

    public function toggleStatus(Usuario $usuario)
    {
        if ($usuario->id === auth()->id()) {
            return $this->jsonErro('Você não pode desativar sua própria conta.');
        }

        $novoStatus = $usuario->status === 'ativo' ? 'inativo' : 'ativo';
        $usuario->update(['status' => $novoStatus]);

        return $this->jsonSucesso(
            $novoStatus === 'ativo' ? 'Usuário ativado com sucesso!' : 'Usuário desativado com sucesso!',
            ['status' => $novoStatus]
        );
    }

    public function destroy(Usuario $usuario)
    {
        if ($usuario->id === auth()->id()) {
            return $this->jsonErro('Você não pode excluir sua própria conta.');
        }

        if ($usuario->foto) {
            Storage::delete(str_replace('/storage/', 'public/', $usuario->foto));
        }

        $usuario->empresas()->detach();
        $usuario->delete();

        return $this->jsonSucesso('Usuário excluído com sucesso!');
    }

    // ── Perfil ────────────────────────────────────────────────────────────────

    public function perfil()
    {
        $usuario = auth()->user()->load(['permissao', 'empresas', 'empresaAtiva']);
        return view('configuracoes.usuarios.perfil', compact('usuario'));
    }

    public function atualizarPerfil(Request $request)
    {
        $usuario = auth()->user();

        $request->validate([
            'nome_completo' => ['required', 'string', 'max:150'],
            'foto'          => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ]);

        $usuario->update(['nome_completo' => $request->nome_completo]);

        if ($request->hasFile('foto')) {
            if ($usuario->foto) {
                Storage::delete(str_replace('/storage/', 'public/', $usuario->foto));
            }
            $path = $request->file('foto')->store("usuarios/{$usuario->id}", 'public');
            $usuario->update(['foto' => '/storage/' . $path]);
        }

        return $this->jsonSucesso('Perfil atualizado com sucesso!');
    }

    public function alterarSenha(Request $request)
    {
        $usuario = auth()->user();

        $request->validate([
            'senha_atual'       => ['required', 'string'],
            'senha'             => ['required', 'string', 'min:8', 'confirmed'],
            'senha_confirmation'=> ['required', 'string'],
        ]);

        if (!Hash::check($request->senha_atual, $usuario->senha)) {
            return $this->jsonErro('A senha atual está incorreta.');
        }

        if (strlen($request->senha) < 8) {
            return $this->jsonErro('A nova senha deve ter pelo menos 8 caracteres.');
        }

        $usuario->update(['senha' => Hash::make($request->senha)]);

        return $this->jsonSucesso('Senha alterada com sucesso!');
    }
}
