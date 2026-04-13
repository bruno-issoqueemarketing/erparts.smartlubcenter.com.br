<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\Empresa;
use App\Models\LogAtividade;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class LogoutController extends Controller
{
    public function __invoke(Request $request)
    {
        LogAtividade::create([
            'usuario_id' => Auth::id(),
            'empresa_id' => Auth::user()?->empresa_ativa_id,
            'acao'       => 'Logout realizado',
            'modulo'     => 'auth',
            'ip'         => $request->ip(),
            'user_agent' => $request->userAgent(),
        ]);

        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }
}


// -----------------------------------------------------------------------------

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

class TrocarEmpresaController extends Controller
{
    public function __invoke(Request $request)
    {
        $request->validate([
            'empresa_id' => ['required', 'integer', 'exists:empresa,id'],
        ]);

        $user      = auth()->user();
        $empresaId = (int) $request->empresa_id;

        if (! $user->podeAcessarEmpresa($empresaId)) {
            return $this->jsonErro('Sem permissão para acessar esta empresa.', null, 403);
        }

        $user->update(['empresa_ativa_id' => $empresaId]);
        app()->instance('tenant.empresa_id', $empresaId);

        if ($request->expectsJson()) {
            return $this->jsonSucesso('Empresa alterada com sucesso.');
        }

        return redirect()->route('dashboard')
            ->with('sweetalert', ['tipo' => 'success', 'mensagem' => 'Empresa alterada com sucesso!']);
    }
}
