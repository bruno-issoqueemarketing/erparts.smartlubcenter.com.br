<?php

namespace App\Http\Controllers;

use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Foundation\Validation\ValidatesRequests;
use Illuminate\Routing\Controller as BaseController;

abstract class Controller extends BaseController
{
    use AuthorizesRequests, ValidatesRequests;

    // -------------------------------------------------------------------------
    // Helpers de resposta padronizados
    // -------------------------------------------------------------------------

    /**
     * Resposta de sucesso para requisições AJAX/JSON.
     */
    protected function jsonSucesso(string $mensagem, mixed $dados = null, int $status = 200): \Illuminate\Http\JsonResponse
    {
        return response()->json([
            'sucesso'   => true,
            'mensagem'  => $mensagem,
            'dados'     => $dados,
        ], $status);
    }

    /**
     * Resposta de erro para requisições AJAX/JSON.
     */
    protected function jsonErro(string $mensagem, mixed $erros = null, int $status = 422): \Illuminate\Http\JsonResponse
    {
        return response()->json([
            'sucesso'  => false,
            'mensagem' => $mensagem,
            'erros'    => $erros,
        ], $status);
    }

    /**
     * Redireciona com mensagem de sucesso (SweetAlert2 via flash).
     */
    protected function comSucesso(string $mensagem, string $rota = null, array $params = []): \Illuminate\Http\RedirectResponse
    {
        $redirect = $rota
            ? redirect()->route($rota, $params)
            : back();

        return $redirect->with('sweetalert', [
            'tipo'     => 'success',
            'mensagem' => $mensagem,
        ]);
    }

    /**
     * Redireciona com mensagem de erro (SweetAlert2 via flash).
     */
    protected function comErro(string $mensagem): \Illuminate\Http\RedirectResponse
    {
        return back()->with('sweetalert', [
            'tipo'     => 'error',
            'mensagem' => $mensagem,
        ]);
    }

    /**
     * Retorna o empresa_id do tenant ativo.
     */
    protected function empresaId(): int
    {
        return app('tenant.empresa_id');
    }
}
