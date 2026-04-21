<?php

namespace App\Http\Controllers\Configuracoes;

use App\Http\Controllers\Controller;
use App\Models\Empresa;
use App\Models\Notificacao;
use App\Models\Usuario;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;

class EmpresaController extends Controller
{
    public function index()
    {
        $empresas = Empresa::orderBy('empresa_padrao', 'desc')
            ->orderBy('razao_social')
            ->get();

        return view('configuracoes.empresas.index', compact('empresas'));
    }

    public function store(Request $request)
    {
        $request->validate($this->regras());

        $dados = $this->prepararDados($request);

        // Primeira empresa criada vira padrão automaticamente
        if (Empresa::count() === 0) {
            $dados['empresa_padrao'] = true;
        }

        $empresa = Empresa::create($dados);

        // Processa logo se enviada
        if ($request->hasFile('logo')) {
            $this->processarLogo($empresa, $request->file('logo'));
        }

        // Vincula ao usuário logado
        auth()->user()->empresas()->syncWithoutDetaching([$empresa->id]);

        if ($request->expectsJson()) {
            return $this->jsonSucesso('Empresa cadastrada com sucesso!', [
                'id' => $empresa->id,
            ], 201);
        }

        return $this->comSucesso('Empresa cadastrada com sucesso!', 'config.empresas');
    }

    public function update(Request $request, Empresa $empresa)
    {
        $request->validate($this->regras($empresa->id));

        $dados = $this->prepararDados($request);
        $empresa->update($dados);

        if ($request->hasFile('logo')) {
            $this->processarLogo($empresa, $request->file('logo'));
        }

        if ($request->expectsJson()) {
            return $this->jsonSucesso('Empresa atualizada com sucesso!');
        }

        return $this->comSucesso('Empresa atualizada com sucesso!', 'config.empresas');
    }

    public function definirPadrao(Empresa $empresa)
    {
        // Remove padrão de todas
        Empresa::where('empresa_padrao', true)->update(['empresa_padrao' => false]);

        // Define nova padrão
        $empresa->update(['empresa_padrao' => true]);

        // Atualiza empresa ativa do usuário
        auth()->user()->update(['empresa_ativa_id' => $empresa->id]);

        $nomeEmpresa = $empresa->nome_fantasia ?? $empresa->razao_social;
        return $this->jsonSucesso("Empresa \"{$nomeEmpresa}\" definida como padrão!");
    }


    public function dados(Empresa $empresa)
    {
        $empresa->load('imagens');

        return $this->jsonSucesso('Empresa carregada.', [
            'id'                          => $empresa->id,
            'status'                      => $empresa->status,
            'razao_social'                => $empresa->razao_social,
            'nome_fantasia'               => $empresa->nome_fantasia,
            'cnpj'                        => $empresa->cnpj,
            'inscricao_estadual'          => $empresa->inscricao_estadual,
            'inscricao_municipal'         => $empresa->inscricao_municipal,
            'codigo_municipio'            => $empresa->codigo_municipio,
            'email'                       => $empresa->email,
            'email_fiscal'                => $empresa->email_fiscal,
            'telefone'                    => $empresa->telefone,
            'whatsapp'                    => $empresa->whatsapp,
            'cep'                         => $empresa->cep,
            'rua'                         => $empresa->rua,
            'numero'                      => $empresa->numero,
            'bairro'                      => $empresa->bairro,
            'cidade'                      => $empresa->cidade,
            'estado'                      => $empresa->estado,
            'complemento'                 => $empresa->complemento,
            'link_avaliacao_google'       => $empresa->link_avaliacao_google,
            'empresa_padrao'              => $empresa->empresa_padrao,
            'logo_url'                    => $empresa->imagens->first()?->url,
            // Configs
            'envio_email_abertura_os'     => $empresa->envio_email_abertura_os,
            'envio_email_emissao_nfe'     => $empresa->envio_email_emissao_nfe,
            'envio_email_emissao_nfse'    => $empresa->envio_email_emissao_nfse,
            'envio_email_emissao_boleto'  => $empresa->envio_email_emissao_boleto,
            'envio_whatsapp_orcamento'    => $empresa->envio_whatsapp_orcamento,
            'envio_whatsapp_veiculo_pronto' => $empresa->envio_whatsapp_veiculo_pronto,
            'envio_whatsapp_nfe'          => $empresa->envio_whatsapp_nfe,
            'repasse_taxa_pdv'            => $empresa->repasse_taxa_pdv,
            'repasse_taxa_os'             => $empresa->repasse_taxa_os,
            // Rodapés
            'config_emailos_msgrodape'      => $empresa->config_emailos_msgrodape,
            'config_emailnfe_msgrodape'     => $empresa->config_emailnfe_msgrodape,
            'config_emailnfse_msgrodape'    => $empresa->config_emailnfse_msgrodape,
            'config_emailboleto_msgrodape'  => $empresa->config_emailboleto_msgrodape,
            // Certificado digital
            'certificado_digital_tipo'      => $empresa->certificado_digital_tipo,
            'certificado_digital_nome'      => $empresa->certificado_digital_nome,
            'certificado_digital_validade'  => $empresa->certificado_digital_validade?->format('d/m/Y'),
            'certificado_digital_validade_raw' => $empresa->certificado_digital_validade?->format('Y-m-d'),
            'certificado_digital_tem'       => (bool) $empresa->certificado_digital_path,
        ]);
    }

    public function uploadCertificado(Request $request, Empresa $empresa)
    {
        $request->validate([
            'certificado_tipo'    => ['required', 'in:A1,A3'],
            'certificado_arquivo' => ['nullable', 'file', 'max:5120'],
            'certificado_senha'   => ['required', 'string', 'max:200'],
        ]);

        $tipo  = $request->certificado_tipo;
        $senha = $request->certificado_senha;

        $validade = null;
        $nome     = null;
        $path     = $empresa->certificado_digital_path;

        if ($tipo === 'A1') {
            if (!$request->hasFile('certificado_arquivo')) {
                return $this->jsonErro('Selecione o arquivo do certificado (.pfx ou .p12) para o modelo A1.');
            }

            $arquivo = $request->file('certificado_arquivo');
            $ext     = strtolower($arquivo->getClientOriginalExtension());

            if (!in_array($ext, ['pfx', 'p12'])) {
                return $this->jsonErro('O arquivo deve ser um certificado digital nos formatos .pfx ou .p12');
            }

            $conteudo = file_get_contents($arquivo->getRealPath());
            $certs    = [];

            if (!openssl_pkcs12_read($conteudo, $certs, $senha)) {
                return $this->jsonErro('Senha incorreta ou arquivo de certificado inválido.');
            }

            $certInfo = openssl_x509_parse($certs['cert']);

            if ($certInfo) {
                $validade = date('Y-m-d', $certInfo['validTo_time_t']);
                $nome     = $certInfo['subject']['CN']
                    ?? $certInfo['subject']['O']
                    ?? null;
            }

            // Remove arquivo antigo
            if ($empresa->certificado_digital_path) {
                Storage::disk('local')->delete($empresa->certificado_digital_path);
            }

            // Armazena fora do diretório público (sem acesso via URL)
            $path = $arquivo->storeAs(
                "empresas/{$empresa->id}/certificado",
                'certificado.' . $ext,
                'local'
            );
        }

        $empresa->update([
            'certificado_digital_tipo'          => $tipo,
            'certificado_digital_path'          => $path,
            'certificado_digital_senha'         => Crypt::encryptString($senha),
            'certificado_digital_nome'          => $nome,
            'certificado_digital_validade'      => $validade,
            'certificado_digital_notificado_30' => false,
        ]);

        return $this->jsonSucesso('Certificado digital importado com sucesso!', [
            'tipo'     => $tipo,
            'nome'     => $nome,
            'validade' => $validade ? Carbon::parse($validade)->format('d/m/Y') : null,
        ]);
    }

    public function removerCertificado(Empresa $empresa)
    {
        if ($empresa->certificado_digital_path) {
            Storage::disk('local')->delete($empresa->certificado_digital_path);
        }

        $empresa->update([
            'certificado_digital_tipo'          => null,
            'certificado_digital_path'          => null,
            'certificado_digital_senha'         => null,
            'certificado_digital_nome'          => null,
            'certificado_digital_validade'      => null,
            'certificado_digital_notificado_30' => false,
        ]);

        return $this->jsonSucesso('Certificado digital removido com sucesso!');
    }

    public function consultarCnpj(Request $request)
    {
        $cnpj = preg_replace('/\D/', '', $request->cnpj ?? '');

        if (strlen($cnpj) !== 14) {
            return $this->jsonErro('CNPJ inválido.');
        }

        try {
            $res = Http::timeout(8)->get("https://brasilapi.com.br/api/cnpj/v1/{$cnpj}");

            if ($res->successful()) {
                $d = $res->json();
                return $this->jsonSucesso('CNPJ consultado.', [
                    'razao_social'        => $d['razao_social']     ?? '',
                    'nome_fantasia'       => $d['nome_fantasia']     ?? '',
                    'email'               => $d['email']             ?? '',
                    'telefone'            => $d['ddd_telefone_1']    ?? '',
                    'cep'                 => preg_replace('/\D/', '', $d['cep'] ?? ''),
                    'rua'                 => $d['logradouro']        ?? '',
                    'numero'              => $d['numero']            ?? '',
                    'bairro'              => $d['bairro']            ?? '',
                    'cidade'              => $d['municipio']         ?? '',
                    'estado'              => $d['uf']                ?? '',
                    'inscricao_estadual'  => '',
                    'codigo_municipio'    => $d['codigo_municipio']  ?? '',
                ]);
            }
        } catch (\Exception $e) {}

        return $this->jsonErro('Não foi possível consultar o CNPJ. Preencha manualmente.');
    }

    public function consultarCep(Request $request)
    {
        $cep = preg_replace('/\D/', '', $request->cep ?? '');

        if (strlen($cep) !== 8) {
            return $this->jsonErro('CEP inválido.');
        }

        try {
            $res = Http::timeout(6)->get("https://viacep.com.br/ws/{$cep}/json/");

            if ($res->successful() && !isset($res->json()['erro'])) {
                $d = $res->json();
                return $this->jsonSucesso('CEP consultado.', [
                    'rua'             => $d['logradouro'] ?? '',
                    'bairro'          => $d['bairro']     ?? '',
                    'cidade'          => $d['localidade'] ?? '',
                    'estado'          => $d['uf']         ?? '',
                    'codigo_municipio'=> $d['ibge']       ?? '',
                ]);
            }
        } catch (\Exception $e) {}

        return $this->jsonErro('CEP não encontrado.');
    }

    private function regras(?int $ignorarId = null): array
    {
        return [
            'razao_social'             => ['required', 'string', 'max:200'],
            'cnpj'                     => ['nullable', 'string', 'max:20'],
            'inscricao_estadual'       => ['nullable', 'string', 'max:30'],
            'inscricao_municipal'      => ['nullable', 'string', 'max:30'],
            'codigo_municipio'         => ['nullable', 'string', 'max:10'],
            'email'                    => ['nullable', 'email',  'max:200'],
            'email_fiscal'             => ['nullable', 'email',  'max:200'],
            'telefone'                 => ['nullable', 'string', 'max:20'],
            'whatsapp'                 => ['nullable', 'string', 'max:20'],
            'cep'                      => ['nullable', 'string', 'max:10'],
            'rua'                      => ['nullable', 'string', 'max:200'],
            'numero'                   => ['nullable', 'string', 'max:10'],
            'bairro'                   => ['nullable', 'string', 'max:100'],
            'cidade'                   => ['nullable', 'string', 'max:100'],
            'estado'                   => ['nullable', 'string', 'max:2'],
            'complemento'              => ['nullable', 'string', 'max:100'],
            'logo'                     => ['nullable', 'image',  'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'link_avaliacao_google'    => ['nullable', 'url',    'max:500'],
            'status'                   => ['required', 'in:ativo,inativo'],

            // Configurações de envio
            'envio_email_abertura_os'  => ['nullable', 'boolean'],
            'envio_email_emissao_nfe'  => ['nullable', 'boolean'],
            'envio_email_emissao_nfse' => ['nullable', 'boolean'],
            'envio_email_emissao_boleto' => ['nullable', 'boolean'],
            'envio_whatsapp_orcamento' => ['nullable', 'boolean'],
            'envio_whatsapp_veiculo_pronto' => ['nullable', 'boolean'],
            'envio_whatsapp_nfe'       => ['nullable', 'boolean'],
            'repasse_taxa_pdv'         => ['nullable', 'boolean'],
            'repasse_taxa_os'          => ['nullable', 'boolean'],

            // Rodapés
            'config_emailos_msgrodape'       => ['nullable', 'string'],
            'config_emailnfe_msgrodape'      => ['nullable', 'string'],
            'config_emailnfse_msgrodape'     => ['nullable', 'string'],
            'config_emailboleto_msgrodape'   => ['nullable', 'string'],
        ];
    }

    private function prepararDados(Request $request): array
    {
        $dados = $request->only([
            'razao_social', 'nome_fantasia', 'cnpj', 'inscricao_estadual',
            'inscricao_municipal', 'codigo_municipio', 'email', 'email_fiscal',
            'telefone', 'whatsapp', 'cep', 'rua', 'numero', 'bairro',
            'cidade', 'estado', 'complemento', 'status',
            'link_avaliacao_google',
            'config_emailos_msgrodape', 'config_emailnfe_msgrodape',
            'config_emailnfse_msgrodape', 'config_emailboleto_msgrodape',
        ]);

        // Checkboxes (0 ou 1)
        $checkboxes = [
            'envio_email_abertura_os', 'envio_email_emissao_nfe',
            'envio_email_emissao_nfse', 'envio_email_emissao_boleto',
            'envio_whatsapp_orcamento', 'envio_whatsapp_veiculo_pronto',
            'envio_whatsapp_nfe', 'repasse_taxa_pdv', 'repasse_taxa_os',
        ];

        foreach ($checkboxes as $field) {
            $dados[$field] = $request->boolean($field) ? 1 : 0;
        }

        return $dados;
    }

    private function processarLogo(Empresa $empresa, $arquivo): void
    {
        // Remove logo antiga
        if ($empresa->logo_url) {
            Storage::delete(str_replace('/storage/', 'public/', $empresa->logo_url));
        }

        $path = $arquivo->store("empresas/{$empresa->id}/logo", 'public');
        $empresa->imagens()->updateOrCreate(
            ['empresa_id' => $empresa->id],
            ['url' => '/storage/' . $path]
        );
    }
}
