<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use App\Models\Usuario;
use App\Models\LogAtividade;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;

class LoginController extends Controller
{
    public function index()
    {
        if (Auth::check()) {
            return redirect()->route('dashboard');
        }

        return view('auth.login');
    }

    public function store(LoginRequest $request)
    {
        // Busca o usuário pelo email
        $user = Usuario::where('email', $request->email)->first();

        // Verifica se existe e se a senha está correta
        // Usa Hash::check direto na coluna 'senha', sem depender do Auth::attempt
        if (! $user || ! Hash::check($request->senha, $user->senha)) {
            return back()
                ->withErrors(['email' => 'E-mail ou senha inválidos.'])
                ->withInput($request->only('email'));
        }

        // Bloqueia usuário inativo
        if ($user->status !== 'ativo') {
            return back()
                ->withErrors(['email' => 'Usuário inativo. Contate o administrador.'])
                ->withInput($request->only('email'));
        }

        // Faz o login manualmente via Auth::login
        Auth::login($user, $request->boolean('lembrar'));

        // Se não tiver empresa ativa, usa a primeira disponível
        if (! $user->empresa_ativa_id) {
            $primeiraEmpresa = $user->empresas()
                ->where('empresa.status', 'ativo')
                ->first();

            if ($primeiraEmpresa) {
                $user->update(['empresa_ativa_id' => $primeiraEmpresa->id]);
            }
        }

        // Log de acesso
        try {
            LogAtividade::create([
                'usuario_id' => $user->id,
                'empresa_id' => $user->empresa_ativa_id,
                'acao'       => 'Login realizado',
                'modulo'     => 'auth',
                'ip'         => $request->ip(),
                'user_agent' => $request->userAgent(),
            ]);
        } catch (\Exception $e) {
            // Não bloqueia o login se o log falhar
        }

        $request->session()->regenerate();

        return redirect()->intended(route('dashboard'));
    }
}
