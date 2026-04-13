<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use App\Models\Traits\HasTenant;
use App\Models\Casts\EncryptedString;
use App\Models\Casts\MoneyCast;

// =============================================================================
// Integração Marketplace
// =============================================================================

class IntegracaoMarketplace extends Model
{
    use HasTenant;

    protected $table = 'integracao_marketplace';

    protected $fillable = [
        'empresa_id', 'plataforma', 'url_loja',
        'consumer_key', 'consumer_secret',
        'access_token', 'refresh_token',
        'token_expira_em', 'ativo', 'ultimo_sync',
    ];

    protected $casts = [
        'consumer_key'    => EncryptedString::class,
        'consumer_secret' => EncryptedString::class,
        'access_token'    => EncryptedString::class,
        'refresh_token'   => EncryptedString::class,
        'token_expira_em' => 'datetime',
        'ultimo_sync'     => 'datetime',
        'ativo'           => 'boolean',
    ];

    // -------------------------------------------------------------------------
    // Relacionamentos
    // -------------------------------------------------------------------------

    public function empresa(): BelongsTo
    {
        return $this->belongsTo(Empresa::class, 'empresa_id');
    }

    public function produtos(): HasMany
    {
        return $this->hasMany(ProdutoMarketplace::class, 'integracao_id');
    }

    // -------------------------------------------------------------------------
    // Scopes
    // -------------------------------------------------------------------------

    public function scopeAtivas($query) { return $query->where('ativo', true); }

    public function scopePlataforma($query, string $plataforma)
    {
        return $query->where('plataforma', $plataforma);
    }

    // -------------------------------------------------------------------------
    // Helpers
    // -------------------------------------------------------------------------

    public function tokenExpirado(): bool
    {
        return $this->token_expira_em && $this->token_expira_em->isPast();
    }

    public function getNomePlataformaAttribute(): string
    {
        return match ($this->plataforma) {
            'woocommerce'  => 'WooCommerce',
            'mercadolivre' => 'Mercado Livre',
            'shopee'       => 'Shopee',
            'magalu'       => 'Magalu',
            default        => ucfirst($this->plataforma),
        };
    }
}


// =============================================================================
// Produto × Marketplace (vínculo com ID externo do anúncio)
// =============================================================================

class ProdutoMarketplace extends Model
{
    protected $table = 'produto_marketplace';

    protected $fillable = [
        'produto_id', 'integracao_id',
        'id_externo', 'url_anuncio',
        'preco_publicado', 'sincronizado', 'sincronizado_em',
    ];

    protected $casts = [
        'preco_publicado'  => MoneyCast::class,
        'sincronizado'     => 'boolean',
        'sincronizado_em'  => 'datetime',
    ];

    public function produto(): BelongsTo
    {
        return $this->belongsTo(Produto::class, 'produto_id');
    }

    public function integracao(): BelongsTo
    {
        return $this->belongsTo(IntegracaoMarketplace::class, 'integracao_id');
    }

    public function marcarSincronizado(): void
    {
        $this->update([
            'sincronizado'    => true,
            'sincronizado_em' => now(),
        ]);
    }
}
