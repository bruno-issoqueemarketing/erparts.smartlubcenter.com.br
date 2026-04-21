<?php

namespace App\Services;

use App\Models\IntegracaoWhatsapp;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class WhatsAppService
{
    /**
     * Envia uma mensagem de texto via WhatsApp.
     */
    public function enviar(int $empresaId, ?string $numero, string $mensagem): bool
    {
        $config = $this->config($empresaId);
        if (! $config || empty($numero)) return false;

        $numero = preg_replace('/\D/', '', $numero);

        try {
            $response = Http::withHeaders(['apikey' => $config->token])
                ->post(rtrim($config->endpoint, '/') . '/message/sendText/' . $config->instancia, [
                    'number' => $numero,
                    'text'   => $mensagem,
                ]);

            if ($response->successful()) return true;

            Log::warning('WhatsApp: falha no envio de texto', [
                'url'    => rtrim($config->endpoint, '/') . '/message/sendText/' . $config->instancia,
                'status' => $response->status(),
                'body'   => substr($response->body(), 0, 300),
            ]);
            return false;

        } catch (\Throwable $e) {
            Log::error('WhatsApp: exceção', ['error' => $e->getMessage()]);
            return false;
        }
    }

    /**
     * Envia uma imagem com legenda via WhatsApp.
     * Se falhar (formato não suportado, etc.), tenta enviar só o texto.
     */
    public function enviarMidia(int $empresaId, ?string $numero, string $urlMidia, string $legenda): bool
    {
        $config = $this->config($empresaId);
        if (! $config || empty($numero)) return false;

        $numero = preg_replace('/\D/', '', $numero);

        try {
            $response = Http::withHeaders(['apikey' => $config->token])
                ->post(rtrim($config->endpoint, '/') . '/message/sendMedia/' . $config->instancia, [
                    'number'    => $numero,
                    'mediatype' => 'image',
                    'media'     => $urlMidia,
                    'caption'   => $legenda,
                ]);

            if ($response->successful()) return true;

            Log::warning('WhatsApp: falha no envio de mídia, tentando texto', [
                'status' => $response->status(),
                'body'   => $response->body(),
            ]);

            // Fallback: envia só o texto
            return $this->enviar($empresaId, $numero, $legenda);

        } catch (\Throwable $e) {
            Log::error('WhatsApp: exceção no envio de mídia', ['error' => $e->getMessage()]);
            return $this->enviar($empresaId, $numero, $legenda);
        }
    }

    private function config(int $empresaId): ?IntegracaoWhatsapp
    {
        $config = IntegracaoWhatsapp::where('empresa_id', $empresaId)
            ->where('ativo', true)
            ->first();

        if (! $config) {
            Log::warning("WhatsApp: nenhuma integração ativa para empresa {$empresaId}");
        }

        return $config;
    }
}
