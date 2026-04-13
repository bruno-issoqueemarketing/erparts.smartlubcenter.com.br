<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use App\Models\Casts\EncryptedString;

class IntegracaoWoocommerce extends Model
{
    protected $table = 'integracao_woocommerce';

    protected $fillable = [
        'empresa_id',
        'tabela_preco_id',
        'url',
        'consumer_key',
        'consumer_secret',
        'ativo',
        'ultimo_sync',
        // Opções de sincronização
        'sync_produtos',
        'sync_precos',
        'sync_peso',
        'sync_embalagem',
        'sync_descricao',
        'sync_fotos',
        'sync_sku',
        'sync_estoque',
        'sync_similares',
        'sync_categorias',
        'sync_codigo_barras',
        'sync_auto_alteracoes',
        'sync_tempo_real',
        'importar_pedidos',
        'importar_clientes',
    ];

    protected $casts = [
        'consumer_key'        => EncryptedString::class,
        'consumer_secret'     => EncryptedString::class,
        'ativo'               => 'boolean',
        'ultimo_sync'         => 'datetime',
        'sync_produtos'       => 'boolean',
        'sync_precos'         => 'boolean',
        'sync_peso'           => 'boolean',
        'sync_embalagem'      => 'boolean',
        'sync_descricao'      => 'boolean',
        'sync_fotos'          => 'boolean',
        'sync_sku'            => 'boolean',
        'sync_estoque'        => 'boolean',
        'sync_similares'      => 'boolean',
        'sync_categorias'     => 'boolean',
        'sync_codigo_barras'  => 'boolean',
        'sync_auto_alteracoes'=> 'boolean',
        'sync_tempo_real'     => 'boolean',
        'importar_pedidos'    => 'boolean',
        'importar_clientes'   => 'boolean',
    ];

    protected $hidden = ['consumer_key', 'consumer_secret'];

    // ── Relacionamentos ───────────────────────────────────────────────────────

    public function empresa(): BelongsTo
    {
        return $this->belongsTo(Empresa::class, 'empresa_id');
    }

    public function tabelaPreco(): BelongsTo
    {
        return $this->belongsTo(TabelaPreco::class, 'tabela_preco_id');
    }

    // ── Scopes ────────────────────────────────────────────────────────────────

    public function scopeAtivas($query)
    {
        return $query->where('ativo', true);
    }

    // ── Helpers ───────────────────────────────────────────────────────────────

    /**
     * Retorna a URL base da API REST do WooCommerce.
     */
    public function urlApi(): string
    {
        return rtrim($this->url, '/') . '/wp-json/wc/v3';
    }

    /**
     * Calcula o preço de venda de um produto a partir do custo + margem da tabela.
     */
    public function calcularPreco(float $custoProduto): float
    {
        if (!$this->tabelaPreco || $this->tabelaPreco->margem <= 0) {
            return $custoProduto;
        }

        return round($custoProduto * (1 + $this->tabelaPreco->margem / 100), 2);
    }
}
