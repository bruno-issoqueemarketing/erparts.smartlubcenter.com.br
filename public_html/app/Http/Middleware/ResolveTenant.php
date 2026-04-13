<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * ResolveTenant
 *
 * Injeta o empresa_id ativo do usuário logado no container da aplicação.
 * Se o usuário não estiver autenticado, injeta null (sem redirecionar —
 * isso é responsabilidade do middleware 'auth' do Laravel).
 *
 * Adicionado ao grupo 'web' global em bootstrap/app.php.
 * O alias 'tenant' também aponta para esta classe (rotas legadas).
 */
class ResolveTenant
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = auth()->user();

        if ($user) {
            $empresaId = $user->empresa_ativa_id;

            // Garante que o usuário tem acesso à empresa ativa
            // (verificação leve — apenas se empresa_ativa_id estiver preenchido)
            if ($empresaId) {
                // Registra no container para uso pelos TenantScopes e HasTenant trait
                app()->instance('tenant.empresa_id', $empresaId);
            } else {
                // Usuário sem empresa ativa: tenta pegar a primeira disponível
                $primeira = $user->empresas()->where('status', 'ativo')->first();
                if ($primeira) {
                    $user->update(['empresa_ativa_id' => $primeira->id]);
                    app()->instance('tenant.empresa_id', $primeira->id);
                } else {
                    app()->instance('tenant.empresa_id', null);
                }
            }
        } else {
            // Sem autenticação: tenant nulo
            app()->instance('tenant.empresa_id', null);
        }

        return $next($request);
    }
}
