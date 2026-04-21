<?php

namespace App\Console\Commands;

use App\Models\Empresa;
use App\Models\Notificacao;
use App\Models\Usuario;
use Carbon\Carbon;
use Illuminate\Console\Command;

class VerificarCertificadoDigital extends Command
{
    protected $signature   = 'certificado:verificar-vencimento';
    protected $description = 'Notifica usuários Administrador e Financeiro 30 dias antes do vencimento do certificado digital';

    public function handle(): int
    {
        $this->info('Verificando vencimentos de certificados digitais...');

        $hoje        = Carbon::today();
        $limite30    = Carbon::today()->addDays(30);
        $notificados = 0;

        $empresas = Empresa::whereNotNull('certificado_digital_validade')
            ->whereNotNull('certificado_digital_path')
            ->where('certificado_digital_notificado_30', false)
            ->whereDate('certificado_digital_validade', '<=', $limite30)
            ->whereDate('certificado_digital_validade', '>=', $hoje)
            ->get();

        foreach ($empresas as $empresa) {
            $diasRestantes = $hoje->diffInDays($empresa->certificado_digital_validade);
            $validade      = $empresa->certificado_digital_validade->format('d/m/Y');
            $nomeEmp       = $empresa->nome_fantasia ?? $empresa->razao_social;

            $titulo   = "⚠️ Certificado Digital vence em {$diasRestantes} dia(s)";
            $mensagem = "O certificado digital da empresa \"{$nomeEmp}\" vence em {$validade}. Renove para evitar interrupção na emissão de notas fiscais.";
            $link     = route('config.empresas');

            $usuarios = $this->usuariosAdminFinanceiro($empresa->id);

            foreach ($usuarios as $usuario) {
                $jaNotificado = Notificacao::where('usuario_id', $usuario->id)
                    ->where('empresa_id', $empresa->id)
                    ->where('tipo', 'certificado_digital')
                    ->where('lida', false)
                    ->where('mensagem', 'like', "%cert:{$empresa->id}:30d%")
                    ->exists();

                if ($jaNotificado) continue;

                Notificacao::create([
                    'empresa_id' => $empresa->id,
                    'usuario_id' => $usuario->id,
                    'tipo'       => 'certificado_digital',
                    'titulo'     => $titulo,
                    'mensagem'   => $mensagem . " [cert:{$empresa->id}:30d]",
                    'link'       => $link,
                    'lida'       => false,
                ]);

                $notificados++;
                $this->line("  🔔 {$nomeEmp} → {$usuario->nome_completo} (vence {$validade})");
            }

            $empresa->update(['certificado_digital_notificado_30' => true]);
        }

        // Também notifica empresas cujo certificado já venceu (alerta de urgência)
        $vencidos = Empresa::whereNotNull('certificado_digital_validade')
            ->whereNotNull('certificado_digital_path')
            ->whereDate('certificado_digital_validade', '<', $hoje)
            ->get();

        foreach ($vencidos as $empresa) {
            $validade = $empresa->certificado_digital_validade->format('d/m/Y');
            $nomeEmp  = $empresa->nome_fantasia ?? $empresa->razao_social;

            $titulo   = "🚨 Certificado Digital VENCIDO desde {$validade}";
            $mensagem = "O certificado digital da empresa \"{$nomeEmp}\" está vencido desde {$validade}. A emissão de notas fiscais pode estar indisponível.";
            $link     = route('config.empresas');

            $usuarios = $this->usuariosAdminFinanceiro($empresa->id);

            foreach ($usuarios as $usuario) {
                $jaNotificado = Notificacao::where('usuario_id', $usuario->id)
                    ->where('empresa_id', $empresa->id)
                    ->where('tipo', 'certificado_digital')
                    ->where('lida', false)
                    ->where('mensagem', 'like', "%cert:{$empresa->id}:vencido:{$validade}%")
                    ->exists();

                if ($jaNotificado) continue;

                Notificacao::create([
                    'empresa_id' => $empresa->id,
                    'usuario_id' => $usuario->id,
                    'tipo'       => 'certificado_digital',
                    'titulo'     => $titulo,
                    'mensagem'   => $mensagem . " [cert:{$empresa->id}:vencido:{$validade}]",
                    'link'       => $link,
                    'lida'       => false,
                ]);

                $notificados++;
                $this->line("  🚨 {$nomeEmp} → {$usuario->nome_completo} (vencido em {$validade})");
            }
        }

        $this->info("Total de notificações criadas: {$notificados}");

        return Command::SUCCESS;
    }

    private function usuariosAdminFinanceiro(int $empresaId): \Illuminate\Support\Collection
    {
        return Usuario::where('status', 'ativo')
            ->whereHas('empresas', fn($q) => $q->where('empresa.id', $empresaId))
            ->whereHas('permissao', fn($q) => $q->whereIn('nome', ['Administrador', 'Financeiro']))
            ->get();
    }
}
