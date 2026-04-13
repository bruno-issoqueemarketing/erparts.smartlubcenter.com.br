<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use App\Models\Empresa;

/**
 * TrocarEmpresa
 *
 * Permite que o usuário troque a empresa ativa durante a sessão.
 * Chamado via rota POST /empresa/trocar com { empresa_id: X }.
 *
 * Rota sugerida em routes/web.php:
 *   Route::post('/empresa/trocar', TrocarEmpresaController::class)
 *        ->name('empresa.trocar')
 *        ->middleware(['auth']);
 */
class TrocarEmpresa
{
    public function handle(Request $request, Closure $next): Response
    {
        $empresaId = $request->input('empresa_id');
        $user      = auth()->user();

        if ($empresaId && $user) {
            // Valida que a empresa existe e que o usuário tem acesso
            $empresa = Empresa::find($empresaId);

            if (!$empresa || !$user->podeAcessarEmpresa($empresaId)) {
                return back()->withErrors(['empresa' => 'Empresa não encontrada ou sem permissão de acesso.']);
            }

            // Persiste a empresa ativa no banco (mantém entre sessões)
            $user->update(['empresa_ativa_id' => $empresaId]);

            // Atualiza no container para o restante desta requisição
            app()->instance('tenant.empresa_id', $empresaId);
        }

        return $next($request);
    }
}
