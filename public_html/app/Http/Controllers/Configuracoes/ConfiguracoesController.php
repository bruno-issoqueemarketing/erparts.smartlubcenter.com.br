<?php

namespace App\Http\Controllers\Configuracoes;

use App\Http\Controllers\Controller;
use App\Models\Empresa;
use App\Models\Usuario;
use App\Models\Permissao;
use App\Models\IntegracaoWhatsapp;
use App\Models\ConfigSmtp;
use App\Models\ConfigFiscal;
use App\Models\IntegracaoMarketplace;
use App\Models\BackupRegistro;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

// =============================================================================
// Empresa
// =============================================================================

class EmpresaController extends Controller
{
    public function index()
    {
        $empresas = auth()->user()->empresas()->with('logo')->get();
        return view('configuracoes.empresas.index', compact('empresas'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'razao_social' => ['required', 'string', 'max:200'],
            'cnpj'         => ['nullable', 'string', 'max:18', 'unique:empresa,cnpj'],
        ]);

        $empresa = Empresa::create($request->only([
            'razao_social', 'nome_fantasia', 'cnpj', 'inscricao_estadual',
            'inscricao_municipal', 'cep', 'rua', 'numero', 'bairro',
            'cidade', 'estado', 'complemento', 'telefone', 'whatsapp',
            'email', 'email_fiscal',
        ]));

        // Vincula ao usuário atual
        auth()->user()->empresas()->attach($empresa->id);

        return $this->jsonSucesso('Empresa cadastrada com sucesso!', ['id' => $empresa->id], 201);
    }

    public function update(Request $request, Empresa $empresa)
    {
        $request->validate([
            'razao_social' => ['required', 'string', 'max:200'],
            'cnpj' => ['nullable', 'string', 'max:18', Rule::unique('empresa', 'cnpj')->ignore($empresa->id)],
        ]);

        $empresa->update($request->only([
            'razao_social', 'nome_fantasia', 'cnpj', 'inscricao_estadual',
            'inscricao_municipal', 'codigo_municipio', 'cep', 'rua', 'numero',
            'bairro', 'cidade', 'estado', 'complemento', 'telefone', 'whatsapp',
            'email', 'email_fiscal', 'link_avaliacao_google',
            // Switchers
            'envio_email_abertura_os', 'envio_email_emissao_nfe', 'envio_email_emissao_nfse',
            'envio_email_emissao_boleto', 'envio_whatsapp_orcamento',
            'envio_whatsapp_veiculo_pronto', 'envio_whatsapp_nfe',
            'repasse_taxa_pdv', 'repasse_taxa_os',
            // Mensagens de rodapé
            'config_emailos_msgrodape', 'config_emailnfe_msgrodape',
            'config_emailnfse_msgrodape', 'config_emailboleto_msgrodape',
        ]));

        // Upload de logo
        if ($request->hasFile('logo')) {
            $path = $request->file('logo')->store('empresas/logos', 'public');
            $empresa->imagens()->where('tipo', 'logo')->delete();
            $empresa->imagens()->create(['url' => "storage/{$path}", 'tipo' => 'logo']);
        }

        return $this->jsonSucesso('Configurações da empresa salvas com sucesso!');
    }

    public function definirPadrao(Empresa $empresa)
    {
        Empresa::where('empresa_padrao', true)->update(['empresa_padrao' => false]);
        $empresa->update(['empresa_padrao' => true]);
        return $this->jsonSucesso("'{$empresa->nome_fantasia}' definida como empresa padrão.");
    }
}


// =============================================================================
// Usuários
// =============================================================================

class UsuarioController extends Controller
{
    public function index()
    {
        $usuarios = Usuario::with(['permissao', 'empresas'])
            ->orderBy('nome_completo')
            ->paginate(15);

        $permissoes = Permissao::orderBy('nome')->get();

        return view('configuracoes.usuarios.index', compact('usuarios', 'permissoes'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'nome_completo' => ['required', 'string', 'max:150'],
            'email'         => ['required', 'email', 'unique:usuario,email'],
            'senha'         => ['required', 'confirmed', Password::min(8)->letters()->mixedCase()->numbers()->symbols()],
            'permissao_id'  => ['required', 'exists:permissao,id'],
            'empresas'      => ['required', 'array', 'min:1'],
            'empresas.*'    => ['exists:empresa,id'],
            'status'        => ['required', Rule::in(['ativo', 'inativo'])],
        ]);

        $usuario = Usuario::create([
            'nome_completo'   => $request->nome_completo,
            'email'           => $request->email,
            'senha'           => Hash::make($request->senha),
            'permissao_id'    => $request->permissao_id,
            'empresa_ativa_id'=> $request->empresas[0],
            'status'          => $request->status,
        ]);

        $usuario->empresas()->sync($request->empresas);

        return $this->jsonSucesso('Usuário criado com sucesso!', ['id' => $usuario->id], 201);
    }

    public function update(Request $request, Usuario $usuario)
    {
        $request->validate([
            'nome_completo' => ['required', 'string', 'max:150'],
            'email'         => ['required', 'email', Rule::unique('usuario', 'email')->ignore($usuario->id)],
            'permissao_id'  => ['required', 'exists:permissao,id'],
            'empresas'      => ['required', 'array', 'min:1'],
            'status'        => ['required', Rule::in(['ativo', 'inativo'])],
        ]);

        $usuario->update([
            'nome_completo' => $request->nome_completo,
            'email'         => $request->email,
            'permissao_id'  => $request->permissao_id,
            'status'        => $request->status,
        ]);

        if ($request->senha) {
            $request->validate(['senha' => [Password::min(8)->letters()->mixedCase()->numbers()->symbols()]]);
            $usuario->update(['senha' => Hash::make($request->senha)]);
        }

        $usuario->empresas()->sync($request->empresas);

        return $this->jsonSucesso('Usuário atualizado com sucesso!');
    }

    public function toggleStatus(Usuario $usuario)
    {
        if ($usuario->id === auth()->id()) {
            return $this->jsonErro('Você não pode desativar sua própria conta.');
        }

        $novo = $usuario->status === 'ativo' ? 'inativo' : 'ativo';
        $usuario->update(['status' => $novo]);

        return $this->jsonSucesso("Usuário " . ($novo === 'ativo' ? 'ativado' : 'desativado') . "!");
    }

    public function destroy(Usuario $usuario)
    {
        if ($usuario->id === auth()->id()) {
            return $this->jsonErro('Você não pode excluir sua própria conta.');
        }

        $usuario->delete();
        return $this->jsonSucesso('Usuário excluído com sucesso!');
    }

    public function perfil()
    {
        return view('configuracoes.perfil', ['usuario' => auth()->user()]);
    }

    public function atualizarPerfil(Request $request)
    {
        $request->validate([
            'nome_completo' => ['required', 'string', 'max:150'],
            'foto'          => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ]);

        $user = auth()->user();
        $user->update(['nome_completo' => $request->nome_completo]);

        if ($request->hasFile('foto')) {
            $path = $request->file('foto')->store('usuarios/fotos', 'public');
            $user->update(['foto' => "storage/{$path}"]);
        }

        return $this->jsonSucesso('Perfil atualizado com sucesso!');
    }

    public function alterarSenha(Request $request)
    {
        $request->validate([
            'senha_atual' => ['required', 'current_password:web'],
            'nova_senha'  => ['required', 'confirmed', Password::min(8)->letters()->mixedCase()->numbers()->symbols()],
        ]);

        auth()->user()->update(['senha' => Hash::make($request->nova_senha)]);

        return $this->jsonSucesso('Senha alterada com sucesso!');
    }
}


// =============================================================================
// Permissões
// =============================================================================

class PermissaoController extends Controller
{
    public function index()
    {
        $permissoes = Permissao::withCount('usuarios')->orderBy('nome')->get();
        return view('configuracoes.permissoes.index', compact('permissoes'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'nome'    => ['required', 'string', 'max:100'],
            'modulos' => ['required', 'array', 'min:1'],
        ]);

        $permissao = Permissao::create($request->only('nome', 'descricao', 'modulos'));
        return $this->jsonSucesso('Permissão criada com sucesso!', ['id' => $permissao->id], 201);
    }

    public function update(Request $request, Permissao $permissao)
    {
        $request->validate([
            'nome'    => ['required', 'string', 'max:100'],
            'modulos' => ['required', 'array', 'min:1'],
        ]);

        $permissao->update($request->only('nome', 'descricao', 'modulos'));
        return $this->jsonSucesso('Permissão atualizada com sucesso!');
    }

    public function destroy(Permissao $permissao)
    {
        if ($permissao->usuarios()->exists()) {
            return $this->jsonErro('Não é possível excluir uma permissão com usuários vinculados.');
        }

        $permissao->delete();
        return $this->jsonSucesso('Permissão excluída com sucesso!');
    }
}


// =============================================================================
// WhatsApp / ZPRO
// =============================================================================

class WhatsAppConfigController extends Controller
{
    public function show()
    {
        $config = IntegracaoWhatsapp::firstOrNew(['empresa_id' => $this->empresaId()]);
        return view('configuracoes.whatsapp', compact('config'));
    }

    public function update(Request $request)
    {
        $request->validate([
            'instancia' => ['required', 'string', 'max:100'],
            'token'     => ['required', 'string'],
            'endpoint'  => ['required', 'url', 'max:500'],
            'ativo'     => ['boolean'],
        ]);

        IntegracaoWhatsapp::updateOrCreate(
            ['empresa_id' => $this->empresaId()],
            $request->only('instancia', 'token', 'endpoint', 'ativo')
        );

        return $this->jsonSucesso('Configuração do WhatsApp salva com sucesso!');
    }

    public function testar(Request $request)
    {
        $request->validate(['numero' => ['required', 'string', 'max:20']]);

        $ws     = new \App\Services\WhatsAppService();
        $ok     = $ws->enviar($this->empresaId(), $request->numero, '✅ Teste de conexão ERParts — tudo funcionando!');

        return $ok
            ? $this->jsonSucesso('Mensagem de teste enviada com sucesso!')
            : $this->jsonErro('Falha ao enviar. Verifique instância, token e endpoint.');
    }
}


// =============================================================================
// SMTP
// =============================================================================

class SmtpController extends Controller
{
    public function show()
    {
        $config = ConfigSmtp::firstOrNew(['empresa_id' => $this->empresaId()]);
        return view('configuracoes.smtp', compact('config'));
    }

    public function update(Request $request)
    {
        $request->validate([
            'host'           => ['required', 'string', 'max:200'],
            'porta'          => ['required', 'integer', 'min:1', 'max:65535'],
            'usuario'        => ['required', 'string', 'max:200'],
            'senha'          => ['nullable', 'string'],
            'tipo_conexao'   => ['required', Rule::in(['ssl', 'tls', 'sem_autenticacao'])],
            'nome_remetente' => ['required', 'string', 'max:200'],
        ]);

        $config = ConfigSmtp::updateOrCreate(
            ['empresa_id' => $this->empresaId()],
            array_filter($request->only('host', 'porta', 'usuario', 'senha', 'tipo_conexao', 'nome_remetente', 'ativo'),
                fn($v) => $v !== null)
        );

        return $this->jsonSucesso('Configurações de e-mail salvas com sucesso!');
    }

    public function testar(Request $request)
    {
        $request->validate(['email_destino' => ['required', 'email']]);

        $config = ConfigSmtp::where('empresa_id', $this->empresaId())->firstOrFail();

        try {
            // Configura mailer dinâmico com as configurações da empresa
            config(['mail.mailers.smtp_erparts' => array_merge($config->toMailerConfig(), [
                'from' => ['address' => $config->usuario, 'name' => $config->nome_remetente],
            ])]);

            Mail::mailer('smtp_erparts')->raw(
                'Este é um e-mail de teste enviado pelo ERParts. Configuração funcionando corretamente! ✅',
                fn($m) => $m->to($request->email_destino)->subject('Teste de E-mail — ERParts')
            );

            return $this->jsonSucesso('E-mail de teste enviado com sucesso!');
        } catch (\Exception $e) {
            return $this->jsonErro('Falha ao enviar: ' . $e->getMessage());
        }
    }
}


// =============================================================================
// Backup
// =============================================================================

class BackupController extends Controller
{
    public function index()
    {
        $backups = BackupRegistro::orderByDesc('created_at')->limit(10)->get();
        return view('configuracoes.backups', compact('backups'));
    }

    public function gerar()
    {
        try {
            \Illuminate\Support\Facades\Artisan::call('backup:run');

            $registro = BackupRegistro::create([
                'empresa_id' => $this->empresaId(),
                'arquivo'    => 'backup-' . now()->format('Y-m-d-H-i-s') . '.zip',
                'status'     => 'concluido',
            ]);

            return $this->jsonSucesso('Backup gerado com sucesso!', ['id' => $registro->id]);
        } catch (\Exception $e) {
            BackupRegistro::create([
                'empresa_id'    => $this->empresaId(),
                'status'        => 'erro',
                'mensagem_erro' => $e->getMessage(),
            ]);

            return $this->jsonErro('Erro ao gerar backup: ' . $e->getMessage());
        }
    }
}
