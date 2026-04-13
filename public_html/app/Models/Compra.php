<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use App\Models\Traits\HasTenant;
use App\Models\Traits\HasAuditLog;
use App\Models\Casts\MoneyCast;

class Compra extends Model
{
    use HasTenant, HasAuditLog;

    protected $table = 'compra';

    protected $auditExclude = ['xml_content', 'updated_at'];

    protected $fillable = [
        'empresa_id', 'fornecedor_id', 'usuario_id',
        'numero_nf', 'serie_nf', 'natureza_operacao',
        'chave_acesso', 'data_emissao', 'data_entrada',
        'valor_total', 'valor_frete', 'valor_desconto', 'valor_ipi', 'valor_icms',
        'xml_content', 'pdf_url', 'manifestacao', 'status',
        'deposito_empresa_id',
    ];

    protected $casts = [
        'data_emissao'   => 'date',
        'data_entrada'   => 'datetime',
        'valor_total'    => MoneyCast::class,
        'valor_frete'    => MoneyCast::class,
        'valor_desconto' => MoneyCast::class,
        'valor_ipi'      => MoneyCast::class,
        'valor_icms'     => MoneyCast::class,
    ];

    // -------------------------------------------------------------------------
    // Relacionamentos
    // -------------------------------------------------------------------------

    public function empresa(): BelongsTo
    {
        return $this->belongsTo(Empresa::class, 'empresa_id');
    }

    public function fornecedor(): BelongsTo
    {
        return $this->belongsTo(Fornecedor::class, 'fornecedor_id');
    }

    public function usuario(): BelongsTo
    {
        return $this->belongsTo(Usuario::class, 'usuario_id');
    }

    /** Itens lidos do XML (com dados de fracionamento). */
    public function itens(): HasMany
    {
        return $this->hasMany(CompraXmlItem::class, 'compra_id');
    }

    /** Produtos vinculados (tabela resumo para relatórios/estoque). */
    public function produtos(): HasMany
    {
        return $this->hasMany(CompraProduto::class, 'compra_id');
    }

    /** Faturas / parcelas de pagamento. */
    public function faturas(): HasMany
    {
        return $this->hasMany(CompraFatura::class, 'compra_id');
    }

    public function financeiros(): HasMany
    {
        return $this->hasMany(Financeiro::class, 'origem_id')
                    ->where('origem', 'compra');
    }

    // -------------------------------------------------------------------------
    // Scopes
    // -------------------------------------------------------------------------

    public function scopeNaoManifestadas($query)
    {
        return $query->where('manifestacao', 'nao_realizada');
    }

    public function scopePorPeriodo($query, string $inicio, string $fim)
    {
        return $query->whereBetween('data_emissao', [$inicio, $fim]);
    }

    // -------------------------------------------------------------------------
    // Helpers
    // -------------------------------------------------------------------------

    /**
     * Processa a entrada de estoque de todos os produtos desta compra.
     * Considera o fator de conversão (fracionamento de embalagens).
     */
    public function darEntradaEstoque(): void
    {
        foreach ($this->itens->filter(fn($i) => $i->produto_id) as $item) {
            $fator     = max(1, (float) ($item->fator_conversao ?? 1));
            $qtdUnit   = $item->quantidade * $fator;
            $custoUnit = $fator > 1
                ? ($item->preco_custo_editado ?? $item->preco_unitario) / $fator
                : ($item->preco_custo_editado ?? $item->preco_unitario);

            $estoque = Estoque::firstOrCreate(
                ['empresa_id' => $this->empresa_id, 'produto_id' => $item->produto_id],
                ['quantidade' => 0]
            );

            $estoque->increment('quantidade', $qtdUnit);

            $item->produto->update(['preco_custo' => $custoUnit]);
        }
    }
}


// =============================================================================

class CompraXmlItem extends Model
{
    use HasTenant;

    protected $table = 'compra_xml_item';

    protected $fillable = [
        'compra_id', 'empresa_id',
        'codigo_xml', 'codigo_barras', 'descricao_xml',
        'ncm', 'cfop', 'unidade',
        'quantidade', 'preco_unitario', 'valor_ipi', 'valor_icms', 'subtotal',
        'produto_id', 'produto_novo', 'preco_custo_editado',
        'fator_conversao',
    ];

    protected $casts = [
        'quantidade'          => 'float',
        'preco_unitario'      => 'float',
        'valor_ipi'           => 'float',
        'valor_icms'          => 'float',
        'subtotal'            => 'float',
        'preco_custo_editado' => 'float',
        'fator_conversao'     => 'float',
        'produto_novo'        => 'boolean',
    ];

    public function compra(): BelongsTo  { return $this->belongsTo(Compra::class, 'compra_id'); }
    public function produto(): BelongsTo { return $this->belongsTo(Produto::class, 'produto_id'); }
}


// =============================================================================

class CompraFatura extends Model
{
    use HasTenant;

    protected $table = 'compra_fatura';

    protected $fillable = [
        'compra_id', 'empresa_id',
        'numero', 'vencimento', 'valor', 'status',
    ];

    protected $casts = [
        'vencimento' => 'date',
        'valor'      => 'float',
        'numero'     => 'integer',
    ];

    public function compra(): BelongsTo { return $this->belongsTo(Compra::class, 'compra_id'); }
}


// =============================================================================

class CompraProduto extends Model
{
    use HasTenant;

    protected $table = 'compra_produto';

    protected $fillable = [
        'empresa_id', 'compra_id', 'produto_id',
        'quantidade', 'preco_unitario', 'subtotal',
    ];

    protected $casts = [
        'quantidade'     => 'float',
        'preco_unitario' => MoneyCast::class,
        'subtotal'       => MoneyCast::class,
    ];

    public function compra(): BelongsTo   { return $this->belongsTo(Compra::class, 'compra_id'); }
    public function produto(): BelongsTo  { return $this->belongsTo(Produto::class, 'produto_id'); }
}
