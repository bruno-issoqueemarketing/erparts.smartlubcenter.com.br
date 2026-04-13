<?php

namespace App\Services;

use App\Models\ConfigSmtp;
use App\Models\Empresa;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

class EmailService
{
    /**
     * Configura e retorna o mailer dinâmico da empresa, ou null se SMTP não configurado.
     */
    private function mailer(int $empresaId): ?string
    {
        $config = ConfigSmtp::where('empresa_id', $empresaId)->where('ativo', true)->first();

        if (! $config) {
            return null;
        }

        $mailerKey = "smtp_empresa_{$empresaId}";

        config(["mail.mailers.{$mailerKey}" => array_merge($config->toMailerConfig(), [
            'from' => [
                'address' => $config->usuario,
                'name'    => $config->nome_remetente ?? config('app.name'),
            ],
        ])]);

        return $mailerKey;
    }

    public function enviarAberturaOs($os): bool
    {
        try {
            $empresa = $os->empresa;
            if (! $empresa?->envio_email_abertura_os) return false;

            $mailer = $this->mailer($os->empresa_id);
            if (! $mailer) return false;

            $cliente = $os->cliente;
            if (empty($cliente?->email)) return false;

            Mail::mailer($mailer)->send([], [], function ($m) use ($os, $cliente, $empresa) {
                $m->to($cliente->email, $cliente->nome)
                  ->subject("OS #{$os->numero} aberta — {$empresa->nome_fantasia}")
                  ->text("Olá {$cliente->nome},\n\nSua ordem de serviço #{$os->numero} foi aberta.\n\n{$empresa->config_emailos_msgrodape}");
            });

            return true;
        } catch (\Throwable $e) {
            Log::error('EmailService::enviarAberturaOs', ['error' => $e->getMessage(), 'os_id' => $os->id ?? null]);
            return false;
        }
    }

    public function enviarAniversario($cliente, $empresa): bool
    {
        try {
            $mailer = $this->mailer($empresa->id);
            if (! $mailer || empty($cliente->email)) return false;

            Mail::mailer($mailer)->send([], [], function ($m) use ($cliente, $empresa) {
                $m->to($cliente->email, $cliente->nome)
                  ->subject("Feliz Aniversário, {$cliente->nome}! 🎂")
                  ->text("Olá {$cliente->nome},\n\nA equipe da {$empresa->nome_fantasia} deseja um Feliz Aniversário!\n\nAproveite nossas condições especiais para você.");
            });

            return true;
        } catch (\Throwable $e) {
            Log::error('EmailService::enviarAniversario', ['error' => $e->getMessage()]);
            return false;
        }
    }

    public function enviarCampanha($cliente, $empresa, string $mensagem): bool
    {
        try {
            $mailer = $this->mailer($empresa->id);
            if (! $mailer || empty($cliente->email)) return false;

            Mail::mailer($mailer)->send([], [], function ($m) use ($cliente, $empresa, $mensagem) {
                $m->to($cliente->email, $cliente->nome)
                  ->subject("Novidades da {$empresa->nome_fantasia}")
                  ->text($mensagem);
            });

            return true;
        } catch (\Throwable $e) {
            Log::error('EmailService::enviarCampanha', ['error' => $e->getMessage()]);
            return false;
        }
    }

    public function enviarLembreteCobranca($financeiro, $cliente): bool
    {
        try {
            $mailer = $this->mailer($financeiro->empresa_id);
            if (! $mailer || empty($cliente->email)) return false;

            Mail::mailer($mailer)->send([], [], function ($m) use ($financeiro, $cliente) {
                $m->to($cliente->email, $cliente->nome)
                  ->subject("Lembrete de cobrança — Vencimento {$financeiro->data_vencimento?->format('d/m/Y')}")
                  ->text("Olá {$cliente->nome},\n\nLembramos que você possui uma parcela de R$ " . number_format($financeiro->valor, 2, ',', '.') . " com vencimento em {$financeiro->data_vencimento?->format('d/m/Y')}.\n\nEntre em contato para regularizar.");
            });

            return true;
        } catch (\Throwable $e) {
            Log::error('EmailService::enviarLembreteCobranca', ['error' => $e->getMessage()]);
            return false;
        }
    }

    public function enviarResumoPdv($pdv): bool
    {
        try {
            $mailer = $this->mailer($pdv->empresa_id);
            if (! $mailer) return false;

            $cliente = $pdv->cliente;
            if (empty($cliente?->email)) return false;

            Mail::mailer($mailer)->send([], [], function ($m) use ($pdv, $cliente) {
                $m->to($cliente->email, $cliente->nome)
                  ->subject("Resumo da sua compra — PDV #{$pdv->numero}")
                  ->text("Olá {$cliente->nome},\n\nObrigado pela sua compra!\n\nTotal: R$ " . number_format($pdv->valor_total, 2, ',', '.'));
            });

            return true;
        } catch (\Throwable $e) {
            Log::error('EmailService::enviarResumoPdv', ['error' => $e->getMessage()]);
            return false;
        }
    }
}
