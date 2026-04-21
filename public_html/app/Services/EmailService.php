<?php

namespace App\Services;

use App\Models\ConfigSmtp;
use App\Models\Empresa;
use Barryvdh\DomPDF\Facade\Pdf;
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

    public function enviarLembreteCobranca($financeiro, $cliente, $itens = null, string $nomeEmpresa = ''): bool
    {
        try {
            $mailer = $this->mailer($financeiro->empresa_id);
            if (! $mailer) return false;

            $email = $cliente->email_principal;
            if (empty($email)) return false;

            $nome       = $cliente->nome_exibicao;
            $vencimento = $financeiro->data_vencimento?->format('d/m/Y') ?? '—';
            $valor      = 'R$ ' . number_format($financeiro->valor, 2, ',', '.');
            $descricao  = $financeiro->descricao ?? 'Conta em aberto';
            $empresa    = $nomeEmpresa ?: 'Nossa Empresa';
            $vencida    = $financeiro->data_vencimento?->isPast();
            $diasAtraso = $vencida ? $financeiro->data_vencimento->diffInDays(now()) : 0;

            // ── Linhas de itens ───────────────────────────────────────────
            $itensHtml = '';
            if ($itens && $itens->isNotEmpty()) {
                $linhas = $itens->map(fn($i) =>
                    "<tr><td style='padding:6px 12px;border-bottom:1px solid #f3f4f6;font-size:13px;color:#374151;'>"
                    . htmlspecialchars(ltrim($i, ' •')) . "</td></tr>"
                )->join('');
                $itensHtml = "
                    <p style='font-size:13px;font-weight:600;color:#111827;margin:20px 0 6px;'>Itens da venda:</p>
                    <table width='100%' cellpadding='0' cellspacing='0' style='border-collapse:collapse;border:1px solid #e5e7eb;border-radius:8px;overflow:hidden;margin-bottom:20px;'>
                        {$linhas}
                    </table>";
            }

            // ── Alerta de vencida ─────────────────────────────────────────
            $alertaHtml = '';
            if ($vencida) {
                $alertaHtml = "<div style='background:#fef2f2;border:1px solid #fecaca;border-radius:8px;padding:12px 16px;margin-bottom:16px;font-size:13px;color:#991b1b;'>
                    ⚠️ Esta conta está vencida há <strong>{$diasAtraso} dia(s)</strong>. Regularize o quanto antes para evitar juros.
                </div>";
            }

            $html = "<!DOCTYPE html><html lang='pt-BR'><head><meta charset='UTF-8'></head><body style='margin:0;padding:0;background:#f9fafb;font-family:Arial,sans-serif;'>
            <table width='100%' cellpadding='0' cellspacing='0'>
              <tr><td align='center' style='padding:32px 16px;'>
                <table width='560' cellpadding='0' cellspacing='0' style='background:#fff;border-radius:12px;overflow:hidden;box-shadow:0 2px 8px rgba(0,0,0,.07);'>

                  <tr><td style='background:#e63946;padding:24px 32px;'>
                    <h1 style='margin:0;font-size:20px;color:#fff;font-weight:700;'>{$empresa}</h1>
                    <p style='margin:4px 0 0;font-size:13px;color:rgba(255,255,255,.8);'>Lembrete de Cobrança</p>
                  </td></tr>

                  <tr><td style='padding:28px 32px;'>
                    <p style='font-size:15px;color:#111827;margin:0 0 16px;'>Olá, <strong>{$nome}</strong>!</p>
                    <p style='font-size:13px;color:#6b7280;margin:0 0 20px;line-height:1.6;'>
                      Gostaríamos de lembrá-lo(a) sobre uma conta em aberto em nosso sistema.
                    </p>

                    {$alertaHtml}

                    <div style='background:#f9fafb;border:1px solid #e5e7eb;border-radius:8px;padding:16px 20px;margin-bottom:20px;'>
                      <p style='margin:0 0 8px;font-size:12px;font-weight:700;text-transform:uppercase;letter-spacing:.05em;color:#9ca3af;'>Detalhes da cobrança</p>
                      <p style='margin:4px 0;font-size:13px;color:#374151;'><strong>Descrição:</strong> {$descricao}</p>
                      <p style='margin:4px 0;font-size:13px;color:#374151;'><strong>Vencimento:</strong> {$vencimento}</p>
                      <p style='margin:8px 0 0;font-size:18px;font-weight:800;color:#e63946;'>{$valor}</p>
                    </div>

                    {$itensHtml}

                    <p style='font-size:13px;color:#6b7280;line-height:1.6;margin:0;'>
                      Entre em contato conosco para regularizar sua situação. Estamos à disposição!
                    </p>
                  </td></tr>

                  <tr><td style='background:#f9fafb;padding:16px 32px;border-top:1px solid #e5e7eb;text-align:center;'>
                    <p style='margin:0;font-size:11px;color:#9ca3af;'>{$empresa} — Enviado pelo ERParts</p>
                  </td></tr>

                </table>
              </td></tr>
            </table>
            </body></html>";

            Mail::mailer($mailer)->send([], [], function ($m) use ($email, $nome, $financeiro, $vencimento, $html, $empresa) {
                $m->to($email, $nome)
                  ->subject("🔔 Lembrete: conta vence em {$vencimento} — {$empresa}")
                  ->html($html);
            });

            return true;
        } catch (\Throwable $e) {
            Log::error('EmailService::enviarLembreteCobranca', ['error' => $e->getMessage()]);
            return false;
        }
    }

    public function enviarComprovantePdv($pdv): bool
    {
        try {
            $mailer = $this->mailer($pdv->empresa_id);
            if (! $mailer) return false;

            $email = $pdv->cliente?->email_principal;
            if (empty($email)) return false;

            $nome    = $pdv->cliente->nome_exibicao;
            $empresa = $pdv->empresa?->nome_fantasia ?? $pdv->empresa?->razao_social ?? 'ERParts';

            $pdf     = Pdf::loadView('vendas.comprovante-pdv', compact('pdv'))->setPaper('a4');
            $pdfData = $pdf->output();

            Mail::mailer($mailer)->send([], [], function ($m) use ($email, $nome, $empresa, $pdv, $pdfData) {
                $m->to($email, $nome)
                  ->subject("Comprovante de Compra PDV #{$pdv->numero} — {$empresa}")
                  ->text("Olá {$nome},\n\nSegue em anexo o comprovante da sua compra #{$pdv->numero} em {$empresa}.\n\nTotal: R$ " . number_format((float) $pdv->valor_total, 2, ',', '.') . "\n\nObrigado pela preferência!")
                  ->attachData($pdfData, "comprovante_pdv_{$pdv->numero}.pdf", ['mime' => 'application/pdf']);
            });

            return true;
        } catch (\Throwable $e) {
            Log::error('EmailService::enviarComprovantePdv', ['error' => $e->getMessage(), 'pdv_id' => $pdv->id ?? null]);
            return false;
        }
    }

    public function enviarComprovanteOs($os): bool
    {
        try {
            $mailer = $this->mailer($os->empresa_id);
            if (! $mailer) return false;

            $email = $os->cliente?->email_principal;
            if (empty($email)) return false;

            $nome    = $os->cliente->nome_exibicao;
            $empresa = $os->empresa?->nome_fantasia ?? $os->empresa?->razao_social ?? 'ERParts';

            $pdf     = Pdf::loadView('vendas.comprovante-os', compact('os'))->setPaper('a4');
            $pdfData = $pdf->output();

            Mail::mailer($mailer)->send([], [], function ($m) use ($email, $nome, $empresa, $os, $pdfData) {
                $m->to($email, $nome)
                  ->subject("Comprovante OS #{$os->numero} — {$empresa}")
                  ->text("Olá {$nome},\n\nSegue em anexo o comprovante da OS #{$os->numero} em {$empresa}.\n\nTotal: R$ " . number_format((float) $os->valor_total, 2, ',', '.') . "\n\nObrigado pela preferência!")
                  ->attachData($pdfData, "comprovante_os_{$os->numero}.pdf", ['mime' => 'application/pdf']);
            });

            return true;
        } catch (\Throwable $e) {
            Log::error('EmailService::enviarComprovanteOs', ['error' => $e->getMessage(), 'os_id' => $os->id ?? null]);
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
