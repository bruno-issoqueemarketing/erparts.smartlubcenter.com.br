<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use App\Models\Traits\HasTenant;
use App\Models\Casts\MoneyCast;

class NotaFiscal extends Model
{
    use HasTenant;

    protected $table = 'nota_fiscal';

    protected $fillable = [
        'empresa_id', 'tipo', 'numero', 'serie', 'chave_acesso',
        'emitente_cnpj', 'destinatario_id',
        'data_emissao', 'valor_total', 'status',
        'xml_content', 'pdf_url',
        'origem', 'origem_id',
    ];

    protected $casts = [
        'data_emissao' => 'datetime',
        'valor_total'  => MoneyCast::class,
    ];

    // -------------------------------------------------------------------------
    // Relacionamentos
    // -------------------------------------------------------------------------

    public function empresa(): BelongsTo
    {
        return $this->belongsTo(Empresa::class, 'empresa_id');
    }

    public function destinatario(): BelongsTo
    {
        return $this->belongsTo(Cliente::class, 'destinatario_id');
    }

    public function cartasCorrecao(): HasMany
    {
        return $this->hasMany(CartaCorrecao::class, 'nota_fiscal_id');
    }

    // -------------------------------------------------------------------------
    // Scopes
    // -------------------------------------------------------------------------

    public function scopeNfe($query)  { return $query->where('tipo', 'nfe'); }
    public function scopeNfse($query) { return $query->where('tipo', 'nfse'); }

    public function scopeAutorizadas($query)
    {
        return $query->where('status', 'autorizada');
    }

    public function scopePorPeriodo($query, string $inicio, string $fim)
    {
        return $query->whereBetween('data_emissao', [
            $inicio . ' 00:00:00',
            $fim    . ' 23:59:59',
        ]);
    }

    // -------------------------------------------------------------------------
    // Helpers
    // -------------------------------------------------------------------------

    /**
     * Retorna a origem tipada (OrdemServico, Pdv, etc.) dinamicamente.
     */
    public function origemModel(): ?Model
    {
        return match ($this->origem) {
            'os'     => OrdemServico::withoutTenantScope()->find($this->origem_id),
            'pdv'    => Pdv::withoutTenantScope()->find($this->origem_id),
            default  => null,
        };
    }

    public function getChaveResumidaAttribute(): string
    {
        if (!$this->chave_acesso) return '—';
        return substr($this->chave_acesso, 0, 4) . '...' . substr($this->chave_acesso, -4);
    }

    public function isNfe(): bool  { return $this->tipo === 'nfe'; }
    public function isNfse(): bool { return $this->tipo === 'nfse'; }
}


// =============================================================================
// Carta de Correção
// =============================================================================

class CartaCorrecao extends Model
{
    use HasTenant;

    protected $table = 'carta_correcao';

    protected $fillable = [
        'empresa_id', 'nota_fiscal_id',
        'codigo', 'descricao_correcao',
        'xml_content', 'pdf_url',
    ];

    public function empresa(): BelongsTo
    {
        return $this->belongsTo(Empresa::class, 'empresa_id');
    }

    public function notaFiscal(): BelongsTo
    {
        return $this->belongsTo(NotaFiscal::class, 'nota_fiscal_id');
    }
}
