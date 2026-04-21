<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use App\Models\Traits\HasTenant;
use App\Models\Traits\HasAuditLog;
use App\Models\Casts\MoneyCast;

// =============================================================================
// Financeiro
// =============================================================================

class Financeiro extends Model
{
    use HasTenant, HasAuditLog;

    protected $table = 'financeiro';

    protected $auditExclude = ['updated_at'];

    protected $fillable = [
        'empresa_id', 'tipo', 'origem', 'origem_id',
        'cliente_id', 'fornecedor_id', 'empresa_vinculada_id',
        'plano_conta_id', 'conta_bancaria_id', 'forma_pagamento_id',
        'descricao', 'valor',
        'parcela_atual', 'total_parcelas',
        'data_emissao', 'data_vencimento', 'data_pagamento',
        'taxa_operadora', 'status', 'observacoes',
        'numero_nota', 'recorrente', 'recorrente_grupo',
    ];

    protected $casts = [
        'valor'          => MoneyCast::class,
        'taxa_operadora' => MoneyCast::class,
        'data_emissao'   => 'date',
        'data_vencimento'=> 'date',
        'data_pagamento' => 'date',
        'recorrente'     => 'boolean',
    ];

    // -------------------------------------------------------------------------
    // Relacionamentos
    // -------------------------------------------------------------------------

    public function empresa(): BelongsTo
    {
        return $this->belongsTo(Empresa::class, 'empresa_id');
    }

    public function cliente(): BelongsTo
    {
        return $this->belongsTo(Cliente::class, 'cliente_id');
    }

    public function fornecedor(): BelongsTo
    {
        return $this->belongsTo(Fornecedor::class, 'fornecedor_id');
    }

    public function empresaVinculada(): BelongsTo
    {
        return $this->belongsTo(Empresa::class, 'empresa_vinculada_id');
    }

    public function planoConta(): BelongsTo
    {
        return $this->belongsTo(PlanoConta::class, 'plano_conta_id');
    }

    public function contaBancaria(): BelongsTo
    {
        return $this->belongsTo(ContaBancaria::class, 'conta_bancaria_id');
    }

    public function formaPagamento(): BelongsTo
    {
        return $this->belongsTo(FormaPagamento::class, 'forma_pagamento_id');
    }

    public function boleto(): \Illuminate\Database\Eloquent\Relations\HasOne
    {
        return $this->hasOne(Boleto::class, 'financeiro_id');
    }

    // -------------------------------------------------------------------------
    // Scopes
    // -------------------------------------------------------------------------

    public function scopeAbertos($query)
    {
        return $query->where('status', 'aberto');
    }

    public function scopePagos($query)
    {
        return $query->where('status', 'pago');
    }

    public function scopeReceber($query)
    {
        return $query->where('tipo', 'receber');
    }

    public function scopePagar($query)
    {
        return $query->where('tipo', 'pagar');
    }

    public function scopeHoje($query)
    {
        return $query->whereDate('data_vencimento', today());
    }

    public function scopeAmanha($query)
    {
        return $query->whereDate('data_vencimento', today()->addDay());
    }

    public function scopeSemana($query)
    {
        return $query->whereBetween('data_vencimento', [
            now()->startOfWeek(), now()->endOfWeek(),
        ]);
    }

    public function scopeMes($query)
    {
        return $query->whereMonth('data_vencimento', now()->month)
                     ->whereYear('data_vencimento', now()->year);
    }

    public function scopePeriodo($query, string $inicio, string $fim)
    {
        return $query->whereBetween('data_vencimento', [$inicio, $fim]);
    }

    public function scopeAno($query)
    {
        return $query->whereYear('data_vencimento', now()->year);
    }

    public function scopeVencidos($query)
    {
        return $query->where('status', 'aberto')
                     ->whereDate('data_vencimento', '<', today());
    }

    // -------------------------------------------------------------------------
    // Helpers
    // -------------------------------------------------------------------------

    public function darBaixa(\DateTime|string $dataPagamento = null, ?int $formaPagamentoId = null): void
    {
        $this->update([
            'status'              => 'pago',
            'data_pagamento'      => $dataPagamento ?? today(),
            'forma_pagamento_id'  => $formaPagamentoId ?? $this->forma_pagamento_id,
        ]);
    }

    public function estaVencido(): bool
    {
        return $this->status === 'aberto' && $this->data_vencimento->isPast();
    }

    public function getParcelaExibicaoAttribute(): string
    {
        return "{$this->parcela_atual}/{$this->total_parcelas}";
    }
}


// =============================================================================
// Conta Bancária
// =============================================================================

class ContaBancaria extends Model
{
    use HasTenant;

    protected $table = 'conta_bancaria';

    protected $fillable = [
        'empresa_id', 'titulo', 'banco', 'agencia', 'conta',
        'tipo', 'descricao', 'nome_titular',
        'pix_tipo', 'pix_chave',
        'ativo', 'permite_boleto', 'habilitar_pix_vendas',
    ];

    protected $casts = [
        'ativo'               => 'boolean',
        'permite_boleto'      => 'boolean',
        'habilitar_pix_vendas'=> 'boolean',
    ];

    public function empresa(): BelongsTo
    {
        return $this->belongsTo(Empresa::class, 'empresa_id');
    }

    public function financeiros(): HasMany
    {
        return $this->hasMany(Financeiro::class, 'conta_bancaria_id');
    }

    public function scopeAtivas($query) { return $query->where('ativo', true); }

    public function getDescricaoCompletaAttribute(): string
    {
        return trim("{$this->banco} Ag.{$this->agencia} C.{$this->conta}");
    }
}


// =============================================================================
// Forma de Pagamento
// =============================================================================

class FormaPagamento extends Model
{
    use HasTenant;

    protected $table = 'forma_pagamento';

    protected $fillable = [
        'empresa_id', 'nome', 'tipo', 'operadora_id',
        'parcelas', 'taxa_percentual', 'ativo',
    ];

    protected $casts = [
        'taxa_percentual' => 'float',
        'ativo'           => 'boolean',
    ];

    public function empresa(): BelongsTo
    {
        return $this->belongsTo(Empresa::class, 'empresa_id');
    }

    public function operadora(): BelongsTo
    {
        return $this->belongsTo(OperadoraCartao::class, 'operadora_id');
    }

    public function scopeAtivas($query) { return $query->where('ativo', true); }

    /**
     * Calcula o valor acrescido com a taxa da operadora.
     */
    public function calcularValorComTaxa(float $valor): float
    {
        if ($this->taxa_percentual <= 0) return $valor;
        return round($valor * (1 + $this->taxa_percentual / 100), 2);
    }

    public function getTaxaExibicaoAttribute(): string
    {
        return $this->taxa_percentual > 0
            ? number_format($this->taxa_percentual, 2) . '%'
            : 'Sem taxa';
    }
}
