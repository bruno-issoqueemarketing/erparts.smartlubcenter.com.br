<?php

namespace App\Http\Controllers\Configuracoes;

use App\Http\Controllers\Controller;
use App\Models\ConfigFiscal;
use App\Models\Empresa;
use Carbon\Carbon;
use Illuminate\Http\Request;

class FiscalController extends Controller
{
    public function show()
    {
        $empresas = Empresa::where('status', 'ativo')
            ->orderBy('empresa_padrao', 'desc')
            ->orderBy('razao_social')
            ->get();

        $configs = ConfigFiscal::whereIn('empresa_id', $empresas->pluck('id'))
            ->get()
            ->keyBy('empresa_id');

        return view('configuracoes.fiscal.index', compact('empresas', 'configs'));
    }

    public function update(Request $request)
    {
        $request->validate([
            'empresa_id'               => ['required', 'exists:empresa,id'],
            'ambiente'                 => ['required', 'in:producao,homologacao'],
            'regime_tributario'        => ['nullable', 'in:1,2,3'],
            'cnae'                     => ['nullable', 'string', 'max:10'],
            'cfop_padrao_saida'        => ['nullable', 'string', 'max:5'],
            'cfop_padrao_entrada'      => ['nullable', 'string', 'max:5'],
            'aliquota_iss_padrao'      => ['nullable', 'numeric', 'min:0', 'max:100'],
            'info_adicionais_padrao_nfe' => ['nullable', 'string'],
        ]);

        ConfigFiscal::updateOrCreate(
            ['empresa_id' => $request->empresa_id],
            $request->only([
                'ambiente', 'regime_tributario', 'cnae',
                'cfop_padrao_saida', 'cfop_padrao_entrada',
                'aliquota_iss_padrao', 'info_adicionais_padrao_nfe',
            ])
        );

        return $this->jsonSucesso('Configuração fiscal salva com sucesso!');
    }

    public function uploadCertificado(Request $request)
    {
        $request->validate([
            'empresa_id'         => ['required', 'exists:empresa,id'],
            'certificado_arquivo'=> ['required', 'file', 'max:5120'],
            'certificado_senha'  => ['required', 'string', 'max:200'],
        ]);

        $arquivo = $request->file('certificado_arquivo');
        $ext     = strtolower($arquivo->getClientOriginalExtension());

        if (!in_array($ext, ['pfx', 'p12'])) {
            return $this->jsonErro('O arquivo deve ser um certificado digital .pfx ou .p12');
        }

        $pfxContent = file_get_contents($arquivo->getRealPath());
        $senha      = $request->certificado_senha;
        $certs      = [];

        if (!openssl_pkcs12_read($pfxContent, $certs, $senha)) {
            return $this->jsonErro('Senha incorreta ou arquivo de certificado inválido.');
        }

        $certInfo = openssl_x509_parse($certs['cert']);
        $validade = date('Y-m-d', $certInfo['validTo_time_t']);
        $nome     = $certInfo['subject']['CN'] ?? $certInfo['subject']['O'] ?? null;

        $config = ConfigFiscal::firstOrCreate(
            ['empresa_id' => $request->empresa_id],
            ['ambiente' => 'homologacao']
        );

        // Atribui direto — o cast EncryptedString cuida da criptografia
        $config->certificado_pfx      = $pfxContent;
        $config->certificado_senha    = $senha;
        $config->certificado_validade = $validade;
        $config->save();

        return $this->jsonSucesso('Certificado digital importado com sucesso!', [
            'nome'     => $nome,
            'validade' => Carbon::parse($validade)->format('d/m/Y'),
            'vencido'  => Carbon::parse($validade)->isPast(),
        ]);
    }

    public function removerCertificado(Request $request)
    {
        $request->validate([
            'empresa_id' => ['required', 'exists:empresa,id'],
        ]);

        $config = ConfigFiscal::where('empresa_id', $request->empresa_id)->first();

        if ($config) {
            $config->certificado_pfx      = null;
            $config->certificado_senha    = null;
            $config->certificado_validade = null;
            $config->save();
        }

        return $this->jsonSucesso('Certificado removido com sucesso!');
    }

    public function dados(Request $request)
    {
        $request->validate([
            'empresa_id' => ['required', 'exists:empresa,id'],
        ]);

        $config = ConfigFiscal::where('empresa_id', $request->empresa_id)->first();

        if (!$config) {
            return $this->jsonSucesso('Dados carregados.', [
                'ambiente'                  => 'homologacao',
                'regime_tributario'         => null,
                'cnae'                      => null,
                'cfop_padrao_saida'         => null,
                'cfop_padrao_entrada'       => null,
                'aliquota_iss_padrao'       => null,
                'info_adicionais_padrao_nfe'=> null,
                'tem_certificado'           => false,
                'certificado_validade'      => null,
                'certificado_vencido'       => false,
            ]);
        }

        return $this->jsonSucesso('Dados carregados.', [
            'ambiente'                  => $config->ambiente,
            'regime_tributario'         => $config->regime_tributario,
            'cnae'                      => $config->cnae,
            'cfop_padrao_saida'         => $config->cfop_padrao_saida,
            'cfop_padrao_entrada'       => $config->cfop_padrao_entrada,
            'aliquota_iss_padrao'       => $config->aliquota_iss_padrao,
            'info_adicionais_padrao_nfe'=> $config->info_adicionais_padrao_nfe,
            'tem_certificado'           => !empty($config->certificado_pfx),
            'certificado_validade'      => $config->certificado_validade?->format('d/m/Y'),
            'certificado_vencido'       => $config->certificadoVencido(),
        ]);
    }
}
