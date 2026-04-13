<?php

namespace App\Http\Controllers\Configuracoes;

use App\Http\Controllers\Controller;
use App\Models\ConfigSmtp;
use App\Models\Empresa;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Mail;
use Illuminate\Mail\Message;
use Symfony\Component\Mailer\Transport\Smtp\EsmtpTransport;
use Symfony\Component\Mailer\Mailer as SymfonyMailer;

class SmtpController extends Controller
{
    public function show()
    {
        $empresas  = Empresa::where('status', 'ativo')->orderBy('razao_social')->get();
        $configs   = ConfigSmtp::whereIn('empresa_id', $empresas->pluck('id'))
            ->get()
            ->keyBy('empresa_id');

        return view('configuracoes.smtp.index', compact('empresas', 'configs'));
    }

    public function update(Request $request)
    {
        $request->validate([
            'empresa_id'     => ['required', 'exists:empresa,id'],
            'host'           => ['required', 'string', 'max:200'],
            'porta'          => ['required', 'integer', 'min:1', 'max:65535'],
            'usuario'        => ['required', 'email', 'max:200'],
            'senha'          => ['nullable', 'string'],
            'tipo_conexao'   => ['required', 'in:ssl,tls,sem_autenticacao'],
            'nome_remetente' => ['required', 'string', 'max:200'],
            'ativo'          => ['nullable', 'boolean'],
        ]);

        $existente = ConfigSmtp::where('empresa_id', $request->empresa_id)->first();

        $dados = [
            'host'           => $request->host,
            'porta'          => (int) $request->porta,
            'usuario'        => $request->usuario,
            'tipo_conexao'   => $request->tipo_conexao,
            'nome_remetente' => $request->nome_remetente,
            'ativo'          => $request->boolean('ativo'),
        ];

        // Só atualiza a senha se foi informada (campo não vazio)
        if ($request->filled('senha') && $request->senha !== '••••••••') {
            $dados['senha'] = Crypt::encryptString($request->senha);
        } elseif ($existente && !$request->filled('senha')) {
            // Mantém a senha existente
            $dados['senha'] = $existente->senha;
        } else {
            $dados['senha'] = $request->filled('senha')
                ? Crypt::encryptString($request->senha)
                : null;
        }

        ConfigSmtp::updateOrCreate(
            ['empresa_id' => $request->empresa_id],
            $dados
        );

        return $this->jsonSucesso('Configuração de e-mail salva com sucesso!');
    }

    public function testar(Request $request)
    {
        $request->validate([
            'empresa_id'   => ['required', 'exists:empresa,id'],
            'email_destino'=> ['required', 'email'],
        ]);

        $config = ConfigSmtp::where('empresa_id', $request->empresa_id)->first();

        if (!$config || !$config->ativo) {
            return $this->jsonErro('SMTP não configurado ou inativo para esta empresa.');
        }

        try {
            $senha = $config->senha ? Crypt::decryptString($config->senha) : '';

            // Configura mailer dinamicamente
            $transport = $this->criarTransport($config, $senha);
            $mailer    = new \Illuminate\Mail\Mailer(
                'smtp',
                app('view'),
                new \Illuminate\Mail\Transport\LogTransport(app('log')),
                app('events')
            );

            // Usa Mail facade com config dinâmica
            config([
                'mail.mailers.smtp_teste.transport'  => 'smtp',
                'mail.mailers.smtp_teste.host'       => $config->host,
                'mail.mailers.smtp_teste.port'       => $config->porta,
                'mail.mailers.smtp_teste.username'   => $config->usuario,
                'mail.mailers.smtp_teste.password'   => $senha,
                'mail.mailers.smtp_teste.encryption' => $config->tipo_conexao === 'sem_autenticacao' ? null : $config->tipo_conexao,
                'mail.mailers.smtp_teste.timeout'    => 15,
                'mail.from.address'                  => $config->usuario,
                'mail.from.name'                     => $config->nome_remetente,
            ]);

            Mail::mailer('smtp_teste')
                ->raw(
                    "✅ Teste de e-mail ERParts\n\nEste e-mail confirma que suas configurações SMTP estão funcionando corretamente!\n\nEmpresa: {$this->nomeEmpresa($request->empresa_id)}\nServidor: {$config->host}:{$config->porta}\nConexão: {$config->tipo_conexao}\n\n— ERParts",
                    function (Message $msg) use ($request, $config) {
                        $msg->to($request->email_destino)
                            ->subject("✅ ERParts — Teste de E-mail SMTP");
                    }
                );

            return $this->jsonSucesso('E-mail de teste enviado com sucesso! Verifique sua caixa de entrada.');

        } catch (\Exception $e) {
            $mensagem = $this->traduzirErroSmtp($e->getMessage());
            return $this->jsonErro("Falha ao enviar: {$mensagem}");
        }
    }

    public function dadosEmpresa(Request $request)
    {
        $request->validate(['empresa_id' => ['required', 'exists:empresa,id']]);

        $config = ConfigSmtp::where('empresa_id', $request->empresa_id)->first();

        if (!$config) {
            return $this->jsonSucesso('Dados carregados.', [
                'host'           => '',
                'porta'          => 587,
                'usuario'        => '',
                'senha'          => '',
                'tipo_conexao'   => 'tls',
                'nome_remetente' => '',
                'ativo'          => false,
            ]);
        }

        return $this->jsonSucesso('Dados carregados.', [
            'host'           => $config->host,
            'porta'          => $config->porta,
            'usuario'        => $config->usuario,
            'senha'          => $config->senha ? '••••••••' : '',
            'tipo_conexao'   => $config->tipo_conexao,
            'nome_remetente' => $config->nome_remetente,
            'ativo'          => (bool) $config->ativo,
        ]);
    }

    // ── Helpers ───────────────────────────────────────────────────────────────

    private function nomeEmpresa(int $empresaId): string
    {
        return Empresa::find($empresaId)?->nome_fantasia
            ?? Empresa::find($empresaId)?->razao_social
            ?? "Empresa #{$empresaId}";
    }

    private function traduzirErroSmtp(string $erro): string
    {
        $traducoes = [
            'Connection refused'          => 'Conexão recusada. Verifique o host e porta.',
            'Authentication failed'       => 'Autenticação falhou. Verifique usuário e senha.',
            'Connection timed out'        => 'Tempo de conexão esgotado. Verifique o host.',
            'Could not connect'           => 'Não foi possível conectar ao servidor.',
            'SSL operation failed'        => 'Erro SSL. Tente mudar o tipo de conexão para TLS.',
            'Certificate verify failed'   => 'Certificado SSL inválido.',
            'STARTTLS'                    => 'Erro TLS. Verifique a porta e tipo de conexão.',
        ];

        foreach ($traducoes as $en => $pt) {
            if (str_contains($erro, $en)) return $pt;
        }

        // Retorna o erro original se não encontrar tradução
        return strlen($erro) > 120 ? substr($erro, 0, 120) . '...' : $erro;
    }

    private function criarTransport(ConfigSmtp $config, string $senha): EsmtpTransport
    {
        $transport = new EsmtpTransport(
            $config->host,
            $config->porta,
            $config->tipo_conexao === 'ssl'
        );
        $transport->setUsername($config->usuario);
        $transport->setPassword($senha);
        return $transport;
    }
}
