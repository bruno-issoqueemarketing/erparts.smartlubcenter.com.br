<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * LoginThrottle
 *
 * Bloqueio progressivo por e-mail + IP.
 * Usa DB::table diretamente para evitar dependência do model TentativaLogin.
 */
class LoginThrottle
{
    protected array $tempos     = [4 => 5, 5 => 15, 6 => 30];
    protected int   $tempoMaximo = 60;

    public function handle(Request $request, Closure $next): Response
    {
        $email = strtolower(trim($request->input('email', '')));
        $ip    = $request->ip();

        if (empty($email)) {
            return $next($request);
        }

        // Usa DB::table para não depender do autoload do model
        $registro = DB::table('tentativa_login')
            ->where('email', $email)
            ->where('ip', $ip)
            ->first();

        // Verifica bloqueio ativo
        if ($registro && $registro->bloqueado_ate && Carbon::parse($registro->bloqueado_ate)->isFuture()) {
            $minutos = max(1, (int) now()->diffInMinutes($registro->bloqueado_ate, false));

            return back()->withErrors([
                'email' => "Muitas tentativas. Tente novamente em {$minutos} minuto(s).",
            ])->withInput($request->only('email'));
        }

        $response = $next($request);

        // Detecta falha: redirecionamento com erros de sessão
        $falhou = $response->isRedirect() && session()->has('errors');

        if ($falhou) {
            $tentativas   = ($registro?->tentativas ?? 0) + 1;
            $bloqueadoAte = $this->calcularBloqueio($tentativas);

            DB::table('tentativa_login')->updateOrInsert(
                ['email' => $email, 'ip' => $ip],
                [
                    'tentativas'   => $tentativas,
                    'bloqueado_ate'=> $bloqueadoAte,
                    'updated_at'   => now(),
                    'created_at'   => now(),
                ]
            );
        } else {
            // Login bem-sucedido: limpa tentativas
            DB::table('tentativa_login')
                ->where('email', $email)
                ->where('ip', $ip)
                ->delete();
        }

        return $response;
    }

    protected function calcularBloqueio(int $tentativas): ?Carbon
    {
        if ($tentativas < 4) return null;
        $minutos = $this->tempos[$tentativas] ?? $this->tempoMaximo;
        return now()->addMinutes($minutos);
    }
}
