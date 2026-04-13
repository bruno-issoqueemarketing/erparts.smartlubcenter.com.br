<?php

namespace App\Http\Controllers\Configuracoes;

use App\Http\Controllers\Controller;
use App\Models\Empresa;
use App\Models\IntegracaoWoocommerce;
use App\Models\TabelaPreco;
use App\Models\Produto;
use App\Models\ProdutoMarketplace;
use App\Models\IntegracaoMarketplace;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class WoocommerceConfigController extends Controller
{
    // ── Listagem / Tela principal ─────────────────────────────────────────────

    public function show()
    {
        $empresas   = Empresa::where('status', 'ativo')->orderBy('razao_social')->get();
        $tabelas    = TabelaPreco::orderBy('titulo')->get();
        $integracoes = IntegracaoWoocommerce::whereIn('empresa_id', $empresas->pluck('id'))
            ->with('tabelaPreco')
            ->get()
            ->keyBy('empresa_id');

        return view('configuracoes.woocommerce.index', compact('empresas', 'tabelas', 'integracoes'));
    }

    // ── Salvar configuração ───────────────────────────────────────────────────

    public function update(Request $request)
    {
        $request->validate([
            'empresa_id'          => ['required', 'exists:empresa,id'],
            'url'                 => ['nullable', 'url', 'max:500'],
            'tabela_preco_id'     => ['nullable', 'exists:tabela_preco,id'],
            'consumer_key'        => ['nullable', 'string'],
            'consumer_secret'     => ['nullable', 'string'],
            'ativo'               => ['nullable', 'boolean'],
            'sync_produtos'       => ['nullable', 'boolean'],
            'sync_precos'         => ['nullable', 'boolean'],
            'sync_peso'           => ['nullable', 'boolean'],
            'sync_embalagem'      => ['nullable', 'boolean'],
            'sync_descricao'      => ['nullable', 'boolean'],
            'sync_fotos'          => ['nullable', 'boolean'],
            'sync_sku'            => ['nullable', 'boolean'],
            'sync_estoque'        => ['nullable', 'boolean'],
            'sync_similares'      => ['nullable', 'boolean'],
            'sync_categorias'     => ['nullable', 'boolean'],
            'sync_codigo_barras'  => ['nullable', 'boolean'],
            'sync_auto_alteracoes'=> ['nullable', 'boolean'],
            'sync_tempo_real'     => ['nullable', 'boolean'],
            'importar_pedidos'    => ['nullable', 'boolean'],
            'importar_clientes'   => ['nullable', 'boolean'],
        ]);

        $existente = IntegracaoWoocommerce::where('empresa_id', $request->empresa_id)->first();

        // Criptografa chaves apenas se foram fornecidas (não sobrescreve com vazio)
        $consumerKey    = $request->filled('consumer_key')
            ? Crypt::encryptString($request->consumer_key)
            : ($existente?->getRawOriginal('consumer_key') ?? null);

        $consumerSecret = $request->filled('consumer_secret')
            ? Crypt::encryptString($request->consumer_secret)
            : ($existente?->getRawOriginal('consumer_secret') ?? null);

        IntegracaoWoocommerce::updateOrCreate(
            ['empresa_id' => $request->empresa_id],
            [
                'tabela_preco_id'     => $request->tabela_preco_id,
                'url'                 => $request->url ? rtrim($request->url, '/') : null,
                'consumer_key'        => $consumerKey,
                'consumer_secret'     => $consumerSecret,
                'ativo'               => $request->boolean('ativo'),
                'sync_produtos'       => $request->boolean('sync_produtos'),
                'sync_precos'         => $request->boolean('sync_precos'),
                'sync_peso'           => $request->boolean('sync_peso'),
                'sync_embalagem'      => $request->boolean('sync_embalagem'),
                'sync_descricao'      => $request->boolean('sync_descricao'),
                'sync_fotos'          => $request->boolean('sync_fotos'),
                'sync_sku'            => $request->boolean('sync_sku'),
                'sync_estoque'        => $request->boolean('sync_estoque'),
                'sync_similares'      => $request->boolean('sync_similares'),
                'sync_categorias'     => $request->boolean('sync_categorias'),
                'sync_codigo_barras'  => $request->boolean('sync_codigo_barras'),
                'sync_auto_alteracoes'=> $request->boolean('sync_auto_alteracoes'),
                'sync_tempo_real'     => $request->boolean('sync_tempo_real'),
                'importar_pedidos'    => $request->boolean('importar_pedidos'),
                'importar_clientes'   => $request->boolean('importar_clientes'),
            ]
        );

        return $this->jsonSucesso('Configuração WooCommerce salva com sucesso!');
    }

    // ── Carregar dados de uma empresa (AJAX) ──────────────────────────────────

    public function dadosEmpresa(Request $request)
    {
        $request->validate(['empresa_id' => ['required', 'exists:empresa,id']]);

        $i = IntegracaoWoocommerce::where('empresa_id', $request->empresa_id)
            ->with('tabelaPreco')
            ->first();

        if (!$i) {
            return $this->jsonSucesso('Dados carregados.', $this->dadosPadrao());
        }

        try {
            $ck = $i->getRawOriginal('consumer_key')
                ? Crypt::decryptString($i->getRawOriginal('consumer_key'))
                : '';
            $cs = $i->getRawOriginal('consumer_secret')
                ? Crypt::decryptString($i->getRawOriginal('consumer_secret'))
                : '';
        } catch (\Exception $e) {
            $ck = '';
            $cs = '';
        }

        return $this->jsonSucesso('Dados carregados.', [
            'tabela_preco_id'     => $i->tabela_preco_id,
            'tabela_preco_titulo' => $i->tabelaPreco?->titulo,
            'url'                 => $i->url ?? '',
            'consumer_key'        => $ck,
            'consumer_secret'     => $cs,
            'ativo'               => (bool) $i->ativo,
            'sync_produtos'       => (bool) $i->sync_produtos,
            'sync_precos'         => (bool) $i->sync_precos,
            'sync_peso'           => (bool) $i->sync_peso,
            'sync_embalagem'      => (bool) $i->sync_embalagem,
            'sync_descricao'      => (bool) $i->sync_descricao,
            'sync_fotos'          => (bool) $i->sync_fotos,
            'sync_sku'            => (bool) $i->sync_sku,
            'sync_estoque'        => (bool) $i->sync_estoque,
            'sync_similares'      => (bool) $i->sync_similares,
            'sync_categorias'     => (bool) $i->sync_categorias,
            'sync_codigo_barras'  => (bool) $i->sync_codigo_barras,
            'sync_auto_alteracoes'=> (bool) $i->sync_auto_alteracoes,
            'sync_tempo_real'     => (bool) $i->sync_tempo_real,
            'importar_pedidos'    => (bool) $i->importar_pedidos,
            'importar_clientes'   => (bool) $i->importar_clientes,
            'ultimo_sync'         => $i->ultimo_sync?->format('d/m/Y H:i'),
        ]);
    }

    // ── Testar conexão ────────────────────────────────────────────────────────

    public function testar(Request $request)
    {
        $request->validate([
            'empresa_id'     => ['required', 'exists:empresa,id'],
            'url'            => ['required', 'url'],
            'consumer_key'   => ['required', 'string'],
            'consumer_secret'=> ['required', 'string'],
        ]);

        $baseUrl = rtrim($request->url, '/') . '/wp-json/wc/v3';

        try {
            $response = Http::timeout(15)
                ->withBasicAuth($request->consumer_key, $request->consumer_secret)
                ->get("{$baseUrl}/system_status");

            if ($response->successful()) {
                $data = $response->json();
                $versao = $data['environment']['wp_version'] ?? null;
                $wc     = $data['environment']['version'] ?? null;

                $detalhes = $versao
                    ? "WordPress {$versao} / WooCommerce {$wc}"
                    : 'Conexão estabelecida.';

                return $this->jsonSucesso("✅ Conexão bem-sucedida! {$detalhes}");
            }

            if ($response->status() === 401) {
                return $this->jsonErro('Credenciais inválidas. Verifique a Consumer Key e Secret.');
            }

            if ($response->status() === 404) {
                return $this->jsonErro('URL não encontrada. Verifique o domínio da loja e se a REST API do WooCommerce está ativada.');
            }

            return $this->jsonErro("Erro HTTP {$response->status()} ao conectar com a loja.");

        } catch (\Illuminate\Http\Client\ConnectionException $e) {
            return $this->jsonErro('Não foi possível conectar à loja. Verifique a URL e tente novamente.');
        } catch (\Exception $e) {
            Log::warning("WooCommerce teste falhou para empresa {$request->empresa_id}: " . $e->getMessage());
            return $this->jsonErro('Erro inesperado: ' . $e->getMessage());
        }
    }

    // ── Sincronizar produtos (manual) ─────────────────────────────────────────

    public function sincronizar(Request $request)
    {
        $request->validate(['empresa_id' => ['required', 'exists:empresa,id']]);

        $integracao = IntegracaoWoocommerce::where('empresa_id', $request->empresa_id)
            ->where('ativo', true)
            ->first();

        if (!$integracao) {
            return $this->jsonErro('Integração não configurada ou inativa para esta empresa.');
        }

        try {
            $ck = Crypt::decryptString($integracao->getRawOriginal('consumer_key'));
            $cs = Crypt::decryptString($integracao->getRawOriginal('consumer_secret'));
        } catch (\Exception $e) {
            return $this->jsonErro('Credenciais inválidas ou corrompidas. Reconfigure a integração.');
        }

        $baseUrl = $integracao->urlApi();
        $stats   = ['enviados' => 0, 'atualizados' => 0, 'erros' => 0];

        // ── Busca produtos ativos com estoque da empresa ─────────────────────
        $produtos = Produto::with([
            'imagens', 'similares', 'categorias', 'subcategorias', 'embalagem',
            'estoques' => fn($q) => $q->where('empresa_id', $request->empresa_id),
        ])->where('status', 'ativo')->get();

        foreach ($produtos as $produto) {
            try {
                $dados = $this->montarPayload($produto, $integracao);

                // Verifica se já existe no WooCommerce via SKU
                $existente = ProdutoMarketplace::join('integracao_marketplace', 'integracao_marketplace.id', '=', 'produto_marketplace.integracao_id')
                    ->where('produto_marketplace.produto_id', $produto->id)
                    ->where('integracao_marketplace.empresa_id', $request->empresa_id)
                    ->where('integracao_marketplace.plataforma', 'woocommerce')
                    ->first();

                if ($existente) {
                    // Atualiza produto existente
                    $response = Http::timeout(30)
                        ->withBasicAuth($ck, $cs)
                        ->put("{$baseUrl}/products/{$existente->id_externo}", $dados);

                    if ($response->successful()) {
                        $stats['atualizados']++;
                        $existente->marcarSincronizado();
                    } else {
                        $stats['erros']++;
                        Log::warning("WooCommerce update falhou para produto {$produto->id}", ['status' => $response->status()]);
                    }
                } else {
                    // Cria produto novo
                    $response = Http::timeout(30)
                        ->withBasicAuth($ck, $cs)
                        ->post("{$baseUrl}/products", $dados);

                    if ($response->successful()) {
                        $stats['enviados']++;
                        $wcProduct = $response->json();

                        // Vincula com integracao_marketplace
                        $integracaoMp = IntegracaoMarketplace::firstOrCreate(
                            ['empresa_id' => $request->empresa_id, 'plataforma' => 'woocommerce'],
                            ['url_loja' => $integracao->url, 'ativo' => true]
                        );

                        ProdutoMarketplace::updateOrCreate(
                            ['produto_id' => $produto->id, 'integracao_id' => $integracaoMp->id],
                            [
                                'id_externo'       => $wcProduct['id'],
                                'url_anuncio'      => $wcProduct['permalink'] ?? null,
                                'preco_publicado'  => $wcProduct['price'] ?? 0,
                                'sincronizado'     => true,
                                'sincronizado_em'  => now(),
                            ]
                        );
                    } else {
                        $stats['erros']++;
                        Log::warning("WooCommerce create falhou para produto {$produto->id}", ['status' => $response->status()]);
                    }
                }
            } catch (\Exception $e) {
                $stats['erros']++;
                Log::warning("WooCommerce sync erro produto {$produto->id}: " . $e->getMessage());
            }
        }

        $integracao->update(['ultimo_sync' => now()]);

        $msg = "Sincronização concluída: {$stats['enviados']} enviados, {$stats['atualizados']} atualizados";
        if ($stats['erros'] > 0) {
            $msg .= ", {$stats['erros']} com erro";
        }

        return $this->jsonSucesso($msg, $stats);
    }

    // ── Helpers privados ──────────────────────────────────────────────────────

    private function dadosPadrao(): array
    {
        return [
            'tabela_preco_id'     => null,
            'tabela_preco_titulo' => null,
            'url'                 => '',
            'consumer_key'        => '',
            'consumer_secret'     => '',
            'ativo'               => false,
            'sync_produtos'       => true,
            'sync_precos'         => true,
            'sync_peso'           => false,
            'sync_embalagem'      => false,
            'sync_descricao'      => false,
            'sync_fotos'          => false,
            'sync_sku'            => true,
            'sync_estoque'        => true,
            'sync_similares'      => false,
            'sync_categorias'     => false,
            'sync_codigo_barras'  => false,
            'sync_auto_alteracoes'=> false,
            'sync_tempo_real'     => false,
            'importar_pedidos'    => false,
            'importar_clientes'   => false,
            'ultimo_sync'         => null,
        ];
    }

    /**
     * Monta o payload de produto para a API REST do WooCommerce.
     */
    private function montarPayload(Produto $produto, IntegracaoWoocommerce $integracao): array
    {
        $dados = ['status' => 'publish'];

        if ($integracao->sync_produtos) {
            $dados['name'] = $produto->titulo;
        }

        if ($integracao->sync_sku) {
            $dados['sku'] = $produto->codigo_fabricante ?? $produto->codigo_interno ?? (string) $produto->id;
        }

        if ($integracao->sync_precos) {
            // Usa preco_marketplace se preenchido, senão calcula custo + tabela
            if ($produto->preco_marketplace && $produto->preco_marketplace > 0) {
                $dados['regular_price'] = (string) number_format($produto->preco_marketplace, 2, '.', '');
            } else {
                $preco = $integracao->calcularPreco((float) $produto->preco_custo);
                $dados['regular_price'] = (string) number_format($preco, 2, '.', '');
            }
        }

        if ($integracao->sync_estoque) {
            $estoque    = $produto->estoques->first();
            $quantidade = $estoque ? (int) $estoque->quantidade : 0;
            $dados['manage_stock']  = true;
            $dados['stock_quantity']= $quantidade;
            $dados['stock_status']  = $quantidade > 0 ? 'instock' : 'outofstock';
        }

        if ($integracao->sync_descricao && $produto->observacoes) {
            $dados['description'] = $produto->observacoes;
        }

        if ($integracao->sync_similares && $produto->similares->isNotEmpty()) {
            $dados['short_description'] = $produto->similares
                ->pluck('similar')
                ->join(', ');
        }

        if ($integracao->sync_peso) {
            if ($produto->peso_liquido) {
                $dados['weight'] = (string) $produto->peso_liquido;
            }
        }

        if ($integracao->sync_embalagem && $produto->embalagem) {
            $dados['dimensions'] = [
                'length' => (string) ($produto->embalagem->comprimento ?? ''),
                'width'  => (string) ($produto->embalagem->largura ?? ''),
                'height' => (string) ($produto->embalagem->altura ?? ''),
            ];
        }

        if ($integracao->sync_codigo_barras && $produto->ean) {
            $dados['meta_data'][] = [
                'key'   => '_ean',
                'value' => $produto->ean,
            ];
            $dados['meta_data'][] = [
                'key'   => 'barcode',
                'value' => $produto->ean,
            ];
        }

        if ($integracao->sync_categorias) {
            $cats = [];
            foreach ($produto->categorias as $cat) {
                $cats[] = ['name' => $cat->nome];
            }
            if ($cats) {
                $dados['categories'] = $cats;
            }
        }

        if ($integracao->sync_fotos && $produto->imagens->isNotEmpty()) {
            $dados['images'] = $produto->imagens->map(fn($img) => [
                'src' => asset($img->caminho),
                'alt' => $produto->titulo,
            ])->toArray();
        }

        return $dados;
    }
}
