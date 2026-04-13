<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use App\Models\Traits\HasTenant;
use App\Models\Casts\EncryptedString;
use App\Models\Casts\MoneyCast;

// =============================================================================
// Boleto Config (um por empresa)
// =============================================================================

class BoletoConfig extends Model
{
    use HasTenant;

    protected $table = 'boleto_config';

    protected $fillable = [
        'empresa_id', 'banco', 'convenio', 'cedente', 'cnpj',
        'agencia', 'conta', 'carteira', 'variacao',
        'token_api', 'ativo',
    ];

    protected $casts = [
        'token_api' => EncryptedString::class,
        'ativo'     => 'boolean',
    ];

    public function empresa(): BelongsTo
    {
        return $this->belongsTo(Empresa::class, 'empresa_id');
    }

    public function scopeAtiva($query) { return $query->where('ativo', true); }
}


// =============================================================================
// Boleto
// =============================================================================

class Boleto extends Model
{
    use HasTenant;

    protected $table = 'boleto';

    protected $fillable = [
        'empresa_id', 'financeiro_id',
        'nosso_numero', 'linha_digitavel', 'codigo_barras',
        'pdf_url', 'status',
        'remessa_gerada', 'retorno_lido',
    ];

    protected $casts = [
        'remessa_gerada' => 'boolean',
        'retorno_lido'   => 'boolean',
    ];

    // -------------------------------------------------------------------------
    // Relacionamentos
    // -------------------------------------------------------------------------

    public function empresa(): BelongsTo
    {
        return $this->belongsTo(Empresa::class, 'empresa_id');
    }

    public function financeiro(): BelongsTo
    {
        return $this->belongsTo(Financeiro::class, 'financeiro_id');
    }

    // -------------------------------------------------------------------------
    // Scopes
    // -------------------------------------------------------------------------

    public function scopeEmitidos($query)        { return $query->where('status', 'emitido'); }
    public function scopePagos($query)           { return $query->where('status', 'pago'); }
    public function scopeSemRemessa($query)      { return $query->where('remessa_gerada', false); }
    public function scopeSemRetorno($query)      { return $query->where('retorno_lido', false); }

    // -------------------------------------------------------------------------
    // Helpers
    // -------------------------------------------------------------------------

    public function marcarComoPago(): void
    {
        $this->update(['status' => 'pago', 'retorno_lido' => true]);
        $this->financeiro->darBaixa(today());
    }
}


// =============================================================================
// Remessa de Boletos
// =============================================================================

class BoletoRemessa extends Model
{
    use HasTenant;

    protected $table = 'boleto_remessa';

    protected $fillable = [
        'empresa_id', 'arquivo_url',
        'total_titulos', 'valor_total', 'status',
    ];

    protected $casts = [
        'valor_total' => MoneyCast::class,
    ];

    public function empresa(): BelongsTo
    {
        return $this->belongsTo(Empresa::class, 'empresa_id');
    }
}


// =============================================================================
// Retorno de Boletos
// =============================================================================

class BoletoRetorno extends Model
{
    use HasTenant;

    protected $table = 'boleto_retorno';

    protected $fillable = [
        'empresa_id', 'arquivo_url',
        'total_processados', 'total_pagos', 'relatorio_url',
    ];

    public function empresa(): BelongsTo
    {
        return $this->belongsTo(Empresa::class, 'empresa_id');
    }
}
