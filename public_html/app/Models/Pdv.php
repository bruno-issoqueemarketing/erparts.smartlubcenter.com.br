<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;
use App\Models\Traits\HasTenant;
use App\Models\Casts\MoneyCast;

// =============================================================================
// PDV
// =============================================================================

class Pdv extends Model
{
    use HasTenant;

    protected $table = 'pdv';

    protected $fillable = [
        'empresa_id', 'numero', 'usuario_id', 'cliente_id', 'tabela_preco_id',
        'desconto', 'desconto_tipo', 'desconto_percentual',
        'taxa_operadora', 'valor_total',
        'cashback_gerado', 'cashback_utilizado', 'vale_credito_utilizado',
        'status', 'numero_pedido_compra', 'observacoes',
        'token_romaneio', 'enviado_caixa_em',
    ];

    protected $casts = [
        'desconto'               => MoneyCast::class,
        'taxa_operadora'         => MoneyCast::class,
        'valor_total'            => MoneyCast::class,
        'cashback_gerado'        => MoneyCast::class,
        'cashback_utilizado'     => MoneyCast::class,
        'vale_credito_utilizado' => MoneyCast::class,
    ];

    protected static function booted(): void
    {
        static::creating(function (Pdv $pdv) {
            if (empty($pdv->numero)) {
                $pdv->numero = static::proximoNumero($pdv->empresa_id);
            }
        });
    }

    public static function proximoNumero(int $empresaId): string
    {
        $ultimo  = static::withoutTenantScope()->where('empresa_id', $empresaId)->max('numero');
        $proximo = $ultimo ? ((int) $ultimo + 1) : 1;
        return 'PDV' . str_pad($proximo, 5, '0', STR_PAD_LEFT);
    }

    public function empresa(): BelongsTo  { return $this->belongsTo(Empresa::class, 'empresa_id'); }
    public function usuario(): BelongsTo  { return $this->belongsTo(Usuario::class, 'usuario_id'); }
    public function cliente(): BelongsTo  { return $this->belongsTo(Cliente::class, 'cliente_id'); }

    public function produtos(): HasMany
    {
        return $this->hasMany(PdvProduto::class, 'pdv_id');
    }

    public function pagamentos(): HasMany
    {
        return $this->hasMany(PdvPagamento::class, 'pdv_id');
    }

    public function avulsos(): HasMany
    {
        return $this->hasMany(PdvItemAvulso::class, 'pdv_id');
    }

    public function financeiros(): HasMany
    {
        return $this->hasMany(Financeiro::class, 'origem_id')->where('origem', 'pdv');
    }
}


class PdvProduto extends Model
{
    use HasTenant;

    protected $table    = 'pdv_produto';
    protected $fillable = ['empresa_id', 'pdv_id', 'produto_id', 'quantidade', 'preco_unitario', 'desconto', 'subtotal'];
    protected $casts    = ['quantidade' => 'float', 'preco_unitario' => 'float', 'desconto' => 'float', 'subtotal' => 'float'];

    public function pdv(): BelongsTo     { return $this->belongsTo(Pdv::class, 'pdv_id'); }
    public function produto(): BelongsTo { return $this->belongsTo(Produto::class, 'produto_id'); }
}


class PdvPagamento extends Model
{
    use HasTenant;

    protected $table    = 'pdv_pagamento';
    protected $fillable = [
        'empresa_id', 'pdv_id', 'tipo', 'operadora_id', 'parcelas',
        'taxa_percentual', 'valor', 'taxa_valor', 'vencimento_fiado',
    ];
    protected $casts = [
        'parcelas'        => 'integer',
        'taxa_percentual' => 'float',
        'valor'           => 'float',
        'taxa_valor'      => 'float',
        'vencimento_fiado'=> 'date',
    ];

    public function pdv(): BelongsTo { return $this->belongsTo(Pdv::class, 'pdv_id'); }
}


class PdvItemAvulso extends Model
{
    use HasTenant;

    protected $table    = 'pdv_item_avulso';
    protected $fillable = [
        'empresa_id', 'pdv_id', 'descricao', 'quantidade',
        'preco_unitario', 'desconto', 'subtotal',
    ];
    protected $casts = [
        'quantidade'     => 'float',
        'preco_unitario' => 'float',
        'desconto'       => 'float',
        'subtotal'       => 'float',
    ];

    public function pdv(): BelongsTo { return $this->belongsTo(Pdv::class, 'pdv_id'); }
}


// =============================================================================
// Orçamento
// =============================================================================

class Orcamento extends Model
{
    use HasTenant;

    protected $table = 'orcamento';

    protected $fillable = [
        'empresa_id', 'numero', 'cliente_id', 'veiculo_id', 'tecnico_id',
        'status', 'validade',
        'frete', 'guincho', 'desconto_percentual', 'juros', 'valor_total',
        'detalhes', 'link_aprovacao', 'token_aprovacao',
        'assinatura', 'assinado_em',
    ];

    protected $casts = [
        'validade'            => 'date',
        'assinado_em'         => 'datetime',
        'valor_total'         => MoneyCast::class,
        'desconto_percentual' => 'float',
    ];

    protected static function booted(): void
    {
        static::creating(function (Orcamento $orc) {
            if (empty($orc->numero)) {
                $ultimo  = static::withoutTenantScope()->where('empresa_id', $orc->empresa_id)->max('numero');
                $proximo = $ultimo ? ((int) $ultimo + 1) : 1;
                $orc->numero = 'ORC' . str_pad($proximo, 5, '0', STR_PAD_LEFT);
            }
            if (empty($orc->token_aprovacao)) {
                $orc->token_aprovacao = Str::random(64);
            }
        });
    }

    public function empresa(): BelongsTo  { return $this->belongsTo(Empresa::class, 'empresa_id'); }
    public function cliente(): BelongsTo  { return $this->belongsTo(Cliente::class, 'cliente_id'); }
    public function veiculo(): BelongsTo  { return $this->belongsTo(Veiculo::class, 'veiculo_id'); }
    public function tecnico(): BelongsTo  { return $this->belongsTo(Tecnico::class, 'tecnico_id'); }

    public function produtos(): HasMany
    {
        return $this->hasMany(OrcamentoProduto::class, 'orcamento_id');
    }

    public function servicos(): HasMany
    {
        return $this->hasMany(OrcamentoServico::class, 'orcamento_id');
    }

    public function getLinkAprovacaoAttribute(): string
    {
        return route('orcamento.aprovar', ['token' => $this->token_aprovacao]);
    }
}


class OrcamentoProduto extends Model
{
    use HasTenant;
    protected $table    = 'orcamento_produto';
    protected $fillable = ['empresa_id', 'orcamento_id', 'produto_id', 'tecnico_id', 'quantidade', 'preco_unitario', 'desconto', 'subtotal'];
    protected $casts    = ['quantidade' => 'float', 'preco_unitario' => 'float', 'subtotal' => 'float'];

    public function orcamento(): BelongsTo { return $this->belongsTo(Orcamento::class, 'orcamento_id'); }
    public function produto(): BelongsTo   { return $this->belongsTo(Produto::class, 'produto_id'); }
}


class OrcamentoServico extends Model
{
    use HasTenant;
    protected $table    = 'orcamento_servico';
    protected $fillable = ['empresa_id', 'orcamento_id', 'servico_id', 'tecnico_id', 'quantidade', 'preco_unitario', 'desconto', 'subtotal'];
    protected $casts    = ['quantidade' => 'float', 'preco_unitario' => 'float', 'subtotal' => 'float'];

    public function orcamento(): BelongsTo { return $this->belongsTo(Orcamento::class, 'orcamento_id'); }
    public function servico(): BelongsTo   { return $this->belongsTo(Servico::class, 'servico_id'); }
}
