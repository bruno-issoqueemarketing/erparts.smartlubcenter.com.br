<?php

namespace App\Http\Controllers\Configuracoes;

use App\Http\Controllers\Controller;
use App\Models\IntegracaoWhatsapp;
use App\Models\Empresa;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Http;

class WhatsAppConfigController extends Controller
{
    public function show()
    {
        $empresas    = Empresa::where('status', 'ativo')->orderBy('razao_social')->get();
        $integracoes = IntegracaoWhatsapp::whereIn('empresa_id', $empresas->pluck('id'))
            ->get()
            ->keyBy('empresa_id');

        return view('configuracoes.whatsapp.index', compact('empresas', 'integracoes'));
    }

    public function update(Request $request)
    {
        $request->validate([
            'empresa_id' => ['required', 'exists:empresa,id'],
            'instancia'  => ['required', 'string', 'max:100'],
            'token'      => ['required', 'string'],
            'endpoint'   => ['required', 'url', 'max:500'],
            'ativo'      => ['nullable', 'boolean'],
        ]);

        $dados = [
            'instancia' => $request->instancia,
            'token'     => Crypt::encryptString($request->token),
            'endpoint'  => rtrim($request->endpoint, '/'),
            'ativo'     => $request->boolean('ativo'),
        ];

        IntegracaoWhatsapp::updateOrCreate(
            ['empresa_id' => $request->empresa_id],
            $dados
        );

        return $this->jsonSucesso('Configuração de WhatsApp salva com sucesso!');
    }

    public function testar(Request $request)
    {
        $request->validate([
            'empresa_id' => ['required', 'exists:empresa,id'],
            'numero'     => ['required', 'string'],
        ]);

        $integracao = IntegracaoWhatsapp::where('empresa_id', $request->empresa_id)->first();

        if (!$integracao || !$integracao->ativo) {
            return $this->jsonErro('Integração não configurada ou inativa para esta empresa.');
        }

        $numero = $this->formatarNumero($request->numero);

        try {
            $token    = Crypt::decryptString($integracao->token);
            $response = $this->enviarRequisicao(
                $integracao->endpoint,
                $integracao->instancia,
                $token,
                $numero,
                '✅ *ERParts* — Teste de conexão realizado com sucesso! Sua integração com WhatsApp está funcionando corretamente.'
            );

            if ($response->successful()) {
                return $this->jsonSucesso('Mensagem de teste enviada com sucesso!');
            }

            return $this->jsonErro('Falha ao enviar mensagem. Verifique as credenciais e tente novamente. Resposta: ' . $response->status());

        } catch (\Exception $e) {
            return $this->jsonErro('Erro ao conectar: ' . $e->getMessage());
        }
    }

    public function verificarStatus(Request $request)
    {
        $request->validate(['empresa_id' => ['required', 'exists:empresa,id']]);

        $integracao = IntegracaoWhatsapp::where('empresa_id', $request->empresa_id)->first();

        if (!$integracao) {
            return $this->jsonSucesso('Status verificado.', ['status' => 'nao_configurado', 'label' => 'Não configurado']);
        }

        if (!$integracao->ativo) {
            return $this->jsonSucesso('Status verificado.', ['status' => 'inativo', 'label' => 'Inativo']);
        }

        return $this->jsonSucesso('Status verificado.', [
            'status' => 'conectado',
            'label'  => 'Conectado',
            'cor'    => '#10b981',
        ]);
    }

    public function dadosEmpresa(Request $request)
    {
        $request->validate(['empresa_id' => ['required', 'exists:empresa,id']]);

        $integracao = IntegracaoWhatsapp::where('empresa_id', $request->empresa_id)->first();

        if (!$integracao) {
            return $this->jsonSucesso('Dados carregados.', [
                'instancia' => '',
                'token'     => '',
                'endpoint'  => '',
                'ativo'     => false,
            ]);
        }

        try {
            $tokenDecrypt = Crypt::decryptString($integracao->token);
        } catch (\Exception $e) {
            $tokenDecrypt = '';
        }

        return $this->jsonSucesso('Dados carregados.', [
            'instancia' => $integracao->instancia,
            'token'     => $tokenDecrypt,
            'endpoint'  => $integracao->endpoint,
            'ativo'     => (bool) $integracao->ativo,
        ]);
    }

    // ── Helpers ───────────────────────────────────────────────────────────────

    /**
     * Envia mensagem via ZPRO.
     * Formato: GET {base}/v2/api/external/{instancia}/params/?body=...&number=...&externalKey=...&bearertoken=...&isClosed=false
     */
    private function enviarRequisicao(string $base, string $instancia, string $token, string $numero, string $mensagem): \Illuminate\Http\Client\Response
    {
        $url = rtrim($base, '/') . '/v2/api/external/' . $instancia . '/params/';

        return Http::timeout(15)
            ->withToken($token)
            ->get($url, [
                'body'        => $mensagem,
                'number'      => $numero,
                'externalKey' => uniqid('erparts_'),
                'bearertoken' => $token,
                'isClosed'    => 'false',
            ]);
    }

    /**
     * Formata número para padrão E.164 (55DDNNNNNNNNN).
     */
    public static function formatarNumero(string $numero): string
    {
        $n = preg_replace('/\D/', '', $numero);

        // Adiciona DDI 55 se não tiver
        if (strlen($n) === 11 || strlen($n) === 10) {
            $n = '55' . $n;
        }

        return $n;
    }

    /**
     * Envia mensagem de texto via ZPRO.
     * Usado pelos demais controllers do sistema (OS, PDV, Orçamento...).
     */
    public static function enviar(int $empresaId, string $numero, string $mensagem): bool
    {
        $integracao = IntegracaoWhatsapp::where('empresa_id', $empresaId)
            ->where('ativo', true)
            ->first();

        if (!$integracao) return false;

        try {
            $token    = Crypt::decryptString($integracao->token);
            $numero   = self::formatarNumero($numero);

            $response = (new self)->enviarRequisicao(
                $integracao->endpoint,
                $integracao->instancia,
                $token,
                $numero,
                $mensagem
            );

            return $response->successful();
        } catch (\Exception $e) {
            \Log::warning("WhatsApp envio falhou para empresa {$empresaId}: " . $e->getMessage());
            return false;
        }
    }

    /**
     * Envia imagem + legenda via ZPRO (multipart POST).
     * Se falhar, tenta enviar só o texto.
     *
     * @param  string $caminhoLocal  Caminho absoluto no servidor (storage_path)
     * @param  string $nomeArquivo   Nome do arquivo (ex: produto.webp)
     */
    public static function enviarMidia(
        int    $empresaId,
        string $numero,
        string $caminhoLocal,
        string $nomeArquivo,
        string $legenda
    ): bool {
        $integracao = IntegracaoWhatsapp::where('empresa_id', $empresaId)
            ->where('ativo', true)
            ->first();

        if (!$integracao) return false;

        try {
            $token  = Crypt::decryptString($integracao->token);
            $numero = self::formatarNumero($numero);
            $url    = rtrim($integracao->endpoint, '/') . '/v2/api/external/' . $integracao->instancia;

            if (!file_exists($caminhoLocal)) {
                // Sem arquivo local — envia só texto
                return self::enviar($empresaId, $numero, $legenda);
            }

            $mime = mime_content_type($caminhoLocal) ?: 'image/jpeg';

            $response = Http::withToken($token)
                ->timeout(20)
                ->attach('media', file_get_contents($caminhoLocal), $nomeArquivo, ['Content-Type' => $mime])
                ->post($url, [
                    'body'        => $legenda,
                    'number'      => $numero,
                    'externalKey' => uniqid('erparts_'),
                    'isClosed'    => 'false',
                ]);

            if ($response->successful()) return true;

            \Log::warning('WhatsApp enviarMidia falhou, tentando texto', [
                'empresa_id' => $empresaId,
                'status'     => $response->status(),
                'body'       => $response->body(),
            ]);

            // Fallback: texto puro
            return self::enviar($empresaId, $numero, $legenda);

        } catch (\Exception $e) {
            \Log::warning("WhatsApp enviarMidia exceção para empresa {$empresaId}: " . $e->getMessage());
            return self::enviar($empresaId, $numero, $legenda);
        }
    }
}
