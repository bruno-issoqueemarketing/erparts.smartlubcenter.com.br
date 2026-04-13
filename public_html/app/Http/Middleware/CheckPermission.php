<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * CheckPermission
 *
 * Verifica se o usuário autenticado tem acesso ao módulo da rota.
 *
 * Uso nas rotas (após registrar o alias 'permissao' no bootstrap/app.php):
 *   Route::get('/produtos', ...)->middleware('permissao:produto');
 */
class CheckPermission
{
    public function handle(Request $request, Closure $next, string $modulo): Response
    {
        $user = auth()->user();

        if (! $user) {
            return redirect()->route('login');
        }

        if (! $user->temAcesso($modulo)) {
            if ($request->expectsJson()) {
                return response()->json([
                    'message' => 'Acesso não autorizado a este módulo.',
                ], 403);
            }

            abort(403, 'Você não tem permissão para acessar este módulo.');
        }

        return $next($request);
    }
}
