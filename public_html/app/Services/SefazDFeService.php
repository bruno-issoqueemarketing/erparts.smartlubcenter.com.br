<?php

namespace App\Services;

use App\Models\Empresa;
use Carbon\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;

/**
 * Serviço de consulta ao webservice NFeDistribuicaoDFe da SEFAZ.
 * Implementa a consulta de documentos fiscais emitidos para o CNPJ da empresa.
 */
class SefazDFeService
{
    // ── Endpoints ─────────────────────────────────────────────────────────────

    private const URL_PRODUCAO    = 'https://www1.nfe.fazenda.gov.br/NFeDistribuicaoDFe/NFeDistribuicaoDFe.asmx';
    private const URL_HOMOLOGACAO = 'https://hom1.nfe.fazenda.gov.br/NFeDistribuicaoDFe/NFeDistribuicaoDFe.asmx';

    private const SOAP_ACTION = 'http://www.portalfiscal.inf.br/nfe/wsdl/NFeDistribuicaoDFe/nfeDistDFeInteresse';

    private const UF_CODES = [
        'AC' => 12, 'AL' => 27, 'AP' => 16, 'AM' => 13,
        'BA' => 29, 'CE' => 23, 'DF' => 53, 'ES' => 32,
        'GO' => 52, 'MA' => 21, 'MT' => 51, 'MS' => 50,
        'MG' => 31, 'PA' => 15, 'PB' => 25, 'PR' => 41,
        'PE' => 26, 'PI' => 22, 'RJ' => 33, 'RN' => 24,
        'RS' => 43, 'RO' => 11, 'RR' => 14, 'SC' => 42,
        'SP' => 35, 'SE' => 28, 'TO' => 17,
    ];

    // ── Propriedades de instância ──────────────────────────────────────────────

    private Empresa $empresa;
    private string  $cnpj;
    private int     $cUF;
    private int     $tpAmb;   // 1=producao 2=homologacao
    private string  $url;
    private ?string $certPemPath = null;
    private ?string $keyPemPath  = null;

    // ── Construtor ────────────────────────────────────────────────────────────

    public function __construct(Empresa $empresa)
    {
        $this->empresa = $empresa;
        $this->cnpj    = preg_replace('/\D/', '', $empresa->cnpj ?? '');
        $this->cUF     = self::UF_CODES[$empresa->estado ?? ''] ?? 35;

        // Determina ambiente via config_fiscal; padrão: homologação
        $configFiscal  = $empresa->configFiscal;
        $this->tpAmb   = ($configFiscal?->ambiente === 'producao') ? 1 : 2;
        $this->url     = $this->tpAmb === 1 ? self::URL_PRODUCAO : self::URL_HOMOLOGACAO;
    }

    // ── API Pública ───────────────────────────────────────────────────────────

    /**
     * Consulta documentos a partir do último NSU conhecido (busca paginada).
     * Retorna até 50 documentos por chamada.
     */
    public function consultarUltimosNsu(int $ultNsu = 0): array
    {
        $distDFeInt = $this->buildDistNsu(str_pad($ultNsu, 15, '0', STR_PAD_LEFT));
        return $this->executar($distDFeInt);
    }

    /**
     * Consulta um NSU específico.
     */
    public function consultarNsu(string $nsu): array
    {
        $nsuFmt     = str_pad(preg_replace('/\D/', '', $nsu), 15, '0', STR_PAD_LEFT);
        $distDFeInt = $this->buildConsNsu($nsuFmt);
        return $this->executar($distDFeInt);
    }

    /**
     * Consulta pelo chave de acesso de uma NF-e específica.
     */
    public function consultarPorChave(string $chave): array
    {
        $chave      = preg_replace('/\D/', '', $chave);
        $distDFeInt = $this->buildConsChave($chave);
        return $this->executar($distDFeInt);
    }

    /**
     * Consulta documentos dos últimos N dias, paginando até maxIteracoes.
     *
     * Estratégia: usa radar_ultimo_nsu da empresa como âncora e varre
     * retroativamente a partir de (ultimo_nsu - janela), sem chamada de sondagem extra.
     *
     * IMPORTANTE: limita iterações a 2 para não disparar cStat 656 (consumo indevido).
     * A SEFAZ bloqueia CNPJs que fazem muitas requisições seguidas.
     */
    public function consultarPeriodo(string $periodo, int $maxIteracoes = 2): array
    {
        // Verifica bloqueio antes de qualquer requisição
        if ($bloqueio = $this->verificarBloqueio()) {
            return $bloqueio;
        }

        $dataLimite = match ($periodo) {
            'hoje'   => Carbon::today(),
            '7dias'  => Carbon::today()->subDays(7),
            '3meses' => Carbon::today()->subDays(90),
            default  => Carbon::today()->subDays(7),
        };

        // Janela estimada de NSUs a varrer retroativamente
        $janela = match ($periodo) {
            'hoje'   => 150,
            '7dias'  => 600,
            '3meses' => 3000,
            default  => 600,
        };

        // Limita iterações no máximo a 2 para não acionar rate limit da SEFAZ
        $maxIteracoes = min($maxIteracoes, 2);

        // Determina ponto de partida:
        // - Se já há um NSU registrado na empresa, usa como âncora (sem request extra)
        // - Se for a primeira consulta (NSU=0), faz probe para obter o maxNSU atual
        $ultimoNsuEmpresa = (int) ($this->empresa->radar_ultimo_nsu ?? 0);

        if ($ultimoNsuEmpresa > 0) {
            $nsuInicial = max(0, $ultimoNsuEmpresa - $janela);
        } else {
            $probe = $this->executar($this->buildDistNsu(str_pad(0, 15, '0', STR_PAD_LEFT)));
            if (!$probe['sucesso']) {
                return $probe;
            }
            $maxNsu = (int) ($probe['max_nsu'] ?? 0);
            if ($maxNsu === 0) {
                return ['sucesso' => true, 'documentos' => [], 'total' => 0, 'ultimo_nsu' => 0];
            }
            $nsuInicial = max(0, $maxNsu - $janela);
        }

        $documentos = [];
        $totalIter  = 0;

        while ($totalIter < $maxIteracoes) {
            // Pausa entre iterações para respeitar o rate limit da SEFAZ
            if ($totalIter > 0) {
                sleep(2);
            }

            $distDFeInt = $this->buildDistNsu(str_pad($nsuInicial, 15, '0', STR_PAD_LEFT));
            $resultado  = $this->executar($distDFeInt);

            if (!$resultado['sucesso']) {
                if (empty($documentos)) {
                    return $resultado;
                }
                break;
            }

            foreach ($resultado['documentos'] as $doc) {
                if (empty($doc['data_emissao'])) {
                    continue;
                }
                if (Carbon::parse($doc['data_emissao'])->gte($dataLimite)) {
                    $documentos[] = $doc;
                }
            }

            $nsuProximo = (int) ($resultado['ultimo_nsu'] ?? 0);
            if ($nsuProximo <= $nsuInicial) break;
            $nsuInicial = $nsuProximo;

            if (count($resultado['documentos']) < 50) break;

            $totalIter++;
        }

        return [
            'sucesso'    => true,
            'documentos' => $documentos,
            'total'      => count($documentos),
            'ultimo_nsu' => $nsuInicial,
        ];
    }

    // ── Builders de envelopes ─────────────────────────────────────────────────

    private function buildDistNsu(string $ultNsu): string
    {
        return $this->buildDistDFeInt(<<<XML
            <distNSU>
                <ultNSU>{$ultNsu}</ultNSU>
            </distNSU>
            XML);
    }

    private function buildConsNsu(string $nsu): string
    {
        return $this->buildDistDFeInt(<<<XML
            <consNSU>
                <NSU>{$nsu}</NSU>
            </consNSU>
            XML);
    }

    private function buildConsChave(string $chave): string
    {
        return $this->buildDistDFeInt(<<<XML
            <consChNFe>
                <chNFe>{$chave}</chNFe>
            </consChNFe>
            XML);
    }

    private function buildDistDFeInt(string $query): string
    {
        $cnpj  = $this->cnpj;
        $tpAmb = $this->tpAmb;
        $cUF   = $this->cUF;

        return <<<XML
            <distDFeInt xmlns="http://www.portalfiscal.inf.br/nfe" versao="1.01">
                <tpAmb>{$tpAmb}</tpAmb>
                <cUFAutor>{$cUF}</cUFAutor>
                <CNPJ>{$cnpj}</CNPJ>
                {$query}
            </distDFeInt>
            XML;
    }

    private function buildSoapEnvelope(string $distDFeInt): string
    {
        $cUF = $this->cUF;

        return <<<XML
            <?xml version="1.0" encoding="UTF-8"?>
            <soap12:Envelope
                xmlns:xsi="http://www.w3.org/2001/XMLSchema-instance"
                xmlns:xsd="http://www.w3.org/2001/XMLSchema"
                xmlns:soap12="http://www.w3.org/2003/05/soap-envelope">
                <soap12:Header>
                    <nfeCabecMsg xmlns="http://www.portalfiscal.inf.br/nfe/wsdl/NFeDistribuicaoDFe">
                        <cUF>{$cUF}</cUF>
                        <versaoDados>1.01</versaoDados>
                    </nfeCabecMsg>
                </soap12:Header>
                <soap12:Body>
                    <nfeDistDFeInteresse xmlns="http://www.portalfiscal.inf.br/nfe/wsdl/NFeDistribuicaoDFe">
                        <nfeDadosMsg>
                            {$distDFeInt}
                        </nfeDadosMsg>
                    </nfeDistDFeInteresse>
                </soap12:Body>
            </soap12:Envelope>
            XML;
    }

    // ── Execução da requisição ────────────────────────────────────────────────

    private function executar(string $distDFeInt): array
    {
        if (empty($this->cnpj) || strlen($this->cnpj) !== 14) {
            return $this->erro('CNPJ da empresa não configurado ou inválido.');
        }

        // Verifica se há bloqueio ativo (cStat 656 anterior)
        if ($bloqueio = $this->verificarBloqueio()) {
            return $bloqueio;
        }

        try {
            $this->prepararCertificado();
        } catch (\Exception $e) {
            return $this->erro('Certificado digital não configurado: ' . $e->getMessage());
        }

        $envelope = $this->buildSoapEnvelope($distDFeInt);

        try {
            $resposta = $this->enviarSoap($envelope);
        } catch (\Exception $e) {
            $this->limparCertificados();
            Log::error('SefazDFe: Erro na requisição SOAP', ['erro' => $e->getMessage()]);
            return $this->erro('Erro de comunicação com a SEFAZ: ' . $e->getMessage());
        }

        $this->limparCertificados();

        $resultado = $this->parsearResposta($resposta);

        // Registra o horário da última requisição bem-sucedida para throttle
        if ($resultado['sucesso']) {
            Cache::put($this->cacheKeyUltimaRequisicao(), now(), 3600);
        }

        return $resultado;
    }

    private function enviarSoap(string $envelope): string
    {
        $ch = curl_init();

        curl_setopt_array($ch, [
            CURLOPT_URL            => $this->url,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_POST           => true,
            CURLOPT_POSTFIELDS     => $envelope,
            CURLOPT_TIMEOUT        => 30,
            CURLOPT_CONNECTTIMEOUT => 10,
            CURLOPT_HTTPHEADER     => [
                'Content-Type: application/soap+xml;charset=UTF-8;action="' . self::SOAP_ACTION . '"',
                'Content-Length: ' . strlen($envelope),
            ],
            CURLOPT_SSL_VERIFYPEER => true,
            CURLOPT_SSL_VERIFYHOST => 2,
            CURLOPT_SSLCERT        => $this->certPemPath,
            CURLOPT_SSLKEY         => $this->keyPemPath,
        ]);

        $resposta = curl_exec($ch);
        $erro     = curl_error($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);

        curl_close($ch);

        if ($resposta === false || $erro) {
            throw new \RuntimeException("cURL: {$erro}");
        }

        if ($httpCode >= 500) {
            throw new \RuntimeException("HTTP {$httpCode}: Serviço SEFAZ indisponível.");
        }

        return $resposta;
    }

    // ── Parsing da resposta ───────────────────────────────────────────────────

    private function parsearResposta(string $xml): array
    {
        libxml_use_internal_errors(true);

        try {
            $soap = new \SimpleXMLElement($xml);

            // Busca retDistDFeInt em qualquer profundidade (independente de namespace)
            $retNodes = $soap->xpath('//*[local-name()="retDistDFeInt"]');

            if (empty($retNodes)) {
                // Verifica se é uma falha SOAP
                $faultNodes = $soap->xpath('//*[local-name()="Fault"]');
                if (!empty($faultNodes)) {
                    $reason = (string) ($faultNodes[0]->xpath('.//*[local-name()="Text"]')[0] ?? 'Erro desconhecido');
                    return $this->erro("SEFAZ retornou falha SOAP: {$reason}");
                }
                Log::warning('SefazDFe: retDistDFeInt não encontrado', ['xml' => substr($xml, 0, 1000)]);
                return $this->erro('Resposta SEFAZ inválida: retDistDFeInt não encontrado.');
            }

            $ret = $retNodes[0];

        } catch (\Exception $e) {
            return $this->erro('Erro ao parsear resposta SEFAZ: ' . $e->getMessage());
        }

        // Usa xpath local-name() para evitar problemas de namespace
        $xVal = fn(string $tag) => (string) ($ret->xpath('.//*[local-name()="'.$tag.'"]')[0] ?? '');

        $cStat   = (int) $xVal('cStat');
        $xMotivo = $xVal('xMotivo');
        $ultNsu  = $xVal('ultNSU') ?: '0';
        $maxNsu  = $xVal('maxNSU') ?: '0';

        // 137 = Nenhum documento localizado
        if ($cStat === 137) {
            return [
                'sucesso'    => true,
                'documentos' => [],
                'total'      => 0,
                'ultimo_nsu' => (int) $ultNsu,
                'max_nsu'    => (int) $maxNsu,
                'cStat'      => $cStat,
                'xMotivo'    => $xMotivo,
            ];
        }

        // 656 = Consumo indevido (rate limit)
        if ($cStat === 656) {
            $this->registrarBloqueio(30);
            return $this->erro('Consulta bloqueada temporariamente pela SEFAZ (consumo indevido). Aguarde 30 minutos antes de tentar novamente.');
        }

        // Outros erros
        if ($cStat !== 138) {
            return $this->erro("SEFAZ retornou cStat={$cStat}: {$xMotivo}");
        }

        // 138 = Documentos encontrados
        $documentos = [];
        $docZips    = $ret->xpath('.//*[local-name()="docZip"]');

        foreach ($docZips as $docZip) {
            $attrs    = $docZip->attributes();
            $nsu      = (string) ($attrs['NSU']    ?? '');
            $schema   = (string) ($attrs['schema'] ?? '');
            $conteudo = base64_decode((string) $docZip);
            $xmlDoc   = gzdecode($conteudo);

            if ($xmlDoc === false) {
                continue;
            }

            $parsed = $this->parsearDocumento($xmlDoc, $schema, $nsu);
            if ($parsed) {
                $documentos[] = $parsed;
            }
        }

        return [
            'sucesso'    => true,
            'documentos' => $documentos,
            'total'      => count($documentos),
            'ultimo_nsu' => (int) $ultNsu,
            'max_nsu'    => (int) $maxNsu,
            'cStat'      => $cStat,
            'xMotivo'    => $xMotivo,
        ];
    }

    private function parsearDocumento(string $xml, string $schema, string $nsu): ?array
    {
        try {
            $doc = new \SimpleXMLElement($xml);
        } catch (\Exception $e) {
            return null;
        }

        // NF-e autorizada completa
        if (str_starts_with($schema, 'procNFe')) {
            return $this->parsearProcNFe($doc, $nsu, $xml);
        }

        // Resumo de NF-e
        if (str_starts_with($schema, 'resNFe')) {
            return $this->parsearResNFe($doc, $nsu);
        }

        // Evento de cancelamento — sinaliza se a NF-e foi cancelada
        if (str_starts_with($schema, 'procEvento') || str_starts_with($schema, 'resEvento')) {
            return $this->parsearEvento($doc, $nsu, $schema);
        }

        return null;
    }

    private function parsearProcNFe(\SimpleXMLElement $doc, string $nsu, string $xmlOriginal): ?array
    {
        // Remove namespaces para facilitar o acesso
        $xml = preg_replace('/\s+xmlns[^=]*="[^"]*"/', '', $xmlOriginal);
        try {
            $nfe = new \SimpleXMLElement($xml);
        } catch (\Exception $e) {
            return null;
        }

        $infNFe = $nfe->NFe->infNFe ?? $nfe->infNFe ?? null;
        if (!$infNFe) return null;

        $emit     = $infNFe->emit ?? null;
        $ide      = $infNFe->ide  ?? null;
        $total    = $infNFe->total->ICMSTot ?? null;
        $chave    = preg_replace('/\D/', '', (string) ($infNFe->attributes()['Id'] ?? ''));
        $chave    = ltrim($chave, 'NFe');

        $dhEmi = (string) ($ide->dhEmi ?? $ide->dEmi ?? '');

        return [
            'nsu'          => $nsu,
            'schema'       => 'procNFe',
            'chave_acesso' => $chave,
            'numero_nf'    => (string) ($ide->nNF ?? ''),
            'serie_nf'     => (string) ($ide->serie ?? ''),
            'emitente_nome'=> (string) ($emit->xFant ?? $emit->xNome ?? ''),
            'emitente_cnpj'=> preg_replace('/\D/', '', (string) ($emit->CNPJ ?? '')),
            'data_emissao' => $dhEmi ? Carbon::parse($dhEmi)->format('Y-m-d') : null,
            'data_emissao_fmt' => $dhEmi ? Carbon::parse($dhEmi)->format('d/m/Y') : '—',
            'valor_total'  => (float) ($total->vNF ?? 0),
            'xml_content'  => $xmlOriginal,
            'tipo'         => 'nfe',
            'cancelada'    => false,
        ];
    }

    private function parsearResNFe(\SimpleXMLElement $doc, string $nsu): ?array
    {
        $ns  = 'http://www.portalfiscal.inf.br/nfe';
        $res = $doc->children($ns);

        $chave   = (string) ($res->chNFe ?? $doc->chNFe ?? '');
        $cnpj    = preg_replace('/\D/', '', (string) ($res->CNPJ ?? $doc->CNPJ ?? ''));
        $xNome   = (string) ($res->xNome ?? $doc->xNome ?? '');
        $dhEmi   = (string) ($res->dhEmi ?? $doc->dhEmi ?? '');
        $vNF     = (float)  ($res->vNF   ?? $doc->vNF   ?? 0);
        $cSitNFe = (string) ($res->cSitNFe ?? $doc->cSitNFe ?? '');
        $nProt   = (string) ($res->nProt  ?? $doc->nProt  ?? '');

        if (empty($chave)) {
            // Tenta sem namespace
            $chave = preg_replace('/\D/', '', (string) ($doc->chNFe ?? ''));
        }

        return [
            'nsu'              => $nsu,
            'schema'           => 'resNFe',
            'chave_acesso'     => $chave,
            'numero_nf'        => null,
            'serie_nf'         => null,
            'emitente_nome'    => $xNome,
            'emitente_cnpj'    => $cnpj,
            'data_emissao'     => $dhEmi ? Carbon::parse($dhEmi)->format('Y-m-d') : null,
            'data_emissao_fmt' => $dhEmi ? Carbon::parse($dhEmi)->format('d/m/Y') : '—',
            'valor_total'      => $vNF,
            'xml_content'      => null,
            'tipo'             => 'nfe',
            'cancelada'        => $cSitNFe === '101' || $cSitNFe === '102',
            'n_prot'           => $nProt,
        ];
    }

    private function parsearEvento(\SimpleXMLElement $doc, string $nsu, string $schema): ?array
    {
        // Retorna apenas a chave para marcar cancelamento
        $chave = (string) ($doc->evento->infEvento->chNFe
                ?? $doc->chNFe
                ?? '');

        if (empty($chave)) return null;

        return [
            'nsu'          => $nsu,
            'schema'       => 'evento',
            'chave_acesso' => preg_replace('/\D/', '', $chave),
            'tipo'         => 'evento',
            'cancelada'    => str_contains($schema, 'Cancel') || str_contains($schema, 'cancel'),
            'data_emissao' => null,
            'data_emissao_fmt' => '—',
            'valor_total'  => 0,
            'emitente_nome'=> '',
            'emitente_cnpj'=> '',
            'numero_nf'    => null,
            'serie_nf'     => null,
        ];
    }

    // ── Certificado ───────────────────────────────────────────────────────────

    private function prepararCertificado(): void
    {
        $pfxContent = null;
        $senha      = null;

        // 1. Tenta usar o certificado da config_fiscal (armazenado como conteúdo binário)
        $configFiscal = $this->empresa->configFiscal;
        if ($configFiscal?->certificado_pfx && $configFiscal?->certificado_senha) {
            $pfxContent = $configFiscal->certificado_pfx;
            $senha      = $configFiscal->certificado_senha;
        }

        // 2. Fallback: usa o certificado digital armazenado no disco (empresa)
        if (!$pfxContent && $this->empresa->certificado_digital_path) {
            $pfxContent = Storage::disk('local')->get($this->empresa->certificado_digital_path);
            $senha      = Crypt::decryptString($this->empresa->certificado_digital_senha ?? '');
        }

        if (!$pfxContent || !$senha) {
            throw new \RuntimeException(
                'Nenhum certificado digital encontrado. Configure o certificado em Configurações > Empresa > Certificado Digital.'
            );
        }

        // Extrai cert e chave privada do PFX
        $certs = [];
        if (!openssl_pkcs12_read($pfxContent, $certs, $senha)) {
            throw new \RuntimeException('Não foi possível abrir o certificado digital. Verifique a senha.');
        }

        // Grava PEM temporários
        $tmpDir           = sys_get_temp_dir();
        $this->certPemPath = $tmpDir . '/sefaz_cert_' . uniqid() . '.pem';
        $this->keyPemPath  = $tmpDir . '/sefaz_key_'  . uniqid() . '.pem';

        file_put_contents($this->certPemPath, $certs['cert']);
        file_put_contents($this->keyPemPath,  $certs['pkey']);

        chmod($this->certPemPath, 0600);
        chmod($this->keyPemPath,  0600);
    }

    private function limparCertificados(): void
    {
        if ($this->certPemPath && file_exists($this->certPemPath)) {
            unlink($this->certPemPath);
        }
        if ($this->keyPemPath && file_exists($this->keyPemPath)) {
            unlink($this->keyPemPath);
        }
        $this->certPemPath = null;
        $this->keyPemPath  = null;
    }

    // ── Rate limiting / cooldown ──────────────────────────────────────────────

    private function cacheKeyBloqueio(): string
    {
        return 'sefaz_bloqueado_' . $this->empresa->id;
    }

    private function cacheKeyUltimaRequisicao(): string
    {
        return 'sefaz_ultima_req_' . $this->empresa->id;
    }

    private function registrarBloqueio(int $minutos): void
    {
        Cache::put($this->cacheKeyBloqueio(), now()->addMinutes($minutos), $minutos * 60);
        Log::warning('SefazDFe: cStat 656 — bloqueio registrado por ' . $minutos . ' minutos', [
            'empresa_id' => $this->empresa->id,
            'cnpj'       => $this->cnpj,
        ]);
    }

    private function verificarBloqueio(): ?array
    {
        $bloqueadoAte = Cache::get($this->cacheKeyBloqueio());

        if ($bloqueadoAte && now()->lt($bloqueadoAte)) {
            $minutos = (int) now()->diffInMinutes($bloqueadoAte) + 1;
            return $this->erro(
                "Consulta bloqueada pela SEFAZ (consumo indevido). " .
                "Tente novamente em {$minutos} minuto(s). " .
                "Evite realizar consultas repetidas para não prolongar o bloqueio."
            );
        }

        return null;
    }

    // ── Helpers ───────────────────────────────────────────────────────────────

    private function erro(string $mensagem): array
    {
        return [
            'sucesso'    => false,
            'mensagem'   => $mensagem,
            'documentos' => [],
            'total'      => 0,
        ];
    }
}
