<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use App\Models\Traits\HasAuditLog;
use App\Models\Casts\MoneyCast;

class Produto extends Model
{
    use HasAuditLog;

    protected $table = 'produto';

    protected $auditExclude = ['updated_at'];

    protected $fillable = [
        'status', 'titulo', 'codigo_interno', 'codigo_fabricante',
        'marca_id', 'tabela_preco_id', 'embalagem_id',
        'preco_custo', 'preco_venda', 'margem_lucro',
        'cashback_percentual', 'frete', 'acrescimos',
        'estoque_minimo', 'estoque_ideal', 'qtd_minima_venda',
        'garantia_dias', 'curva_abc',
        'unidade_medida', 'ncm', 'ean', 'cest', 'origem_mercadoria',
        'situacao_tributaria', 'ibs_st', 'ibs_ct', 'cfop',
        'ipi', 'pis', 'cofins', 'cst_cofins', 'cst_pis', 'cst_ipi',
        'possui_combustivel', 'codigo_anp', 'descricao_anp', 'info_adicionais_nfe',
        'titulo_marketplace', 'preco_marketplace',
        'peso_bruto', 'peso_liquido',
        'observacoes',
    ];

    protected $casts = [
        'preco_custo'         => MoneyCast::class,
        'preco_venda'         => MoneyCast::class,
        'preco_marketplace'   => MoneyCast::class,
        'margem_lucro'        => 'float',
        'cashback_percentual' => 'float',
        'estoque_minimo'      => 'float',
        'estoque_ideal'       => 'float',
        'qtd_minima_venda'    => 'float',
        'possui_combustivel'  => 'boolean',
    ];

    // -------------------------------------------------------------------------
    // Relacionamentos
    // -------------------------------------------------------------------------

    public function marca(): BelongsTo
    {
        return $this->belongsTo(Marca::class, 'marca_id');
    }

    public function tabelaPreco(): BelongsTo
    {
        return $this->belongsTo(TabelaPreco::class, 'tabela_preco_id');
    }

    public function embalagem(): BelongsTo
    {
        return $this->belongsTo(Embalagem::class, 'embalagem_id');
    }

    public function imagens(): HasMany
    {
        return $this->hasMany(ProdutoImagem::class, 'produto_id')->orderBy('ordem');
    }

    public function imagemPrincipal()
    {
        return $this->hasOne(ProdutoImagem::class, 'produto_id')->orderBy('ordem');
    }

    public function similares(): HasMany
    {
        return $this->hasMany(ProdutoSimilar::class, 'produto_id');
    }

    public function aplicacoes(): HasMany
    {
        return $this->hasMany(ProdutoAplicacao::class, 'produto_id');
    }

    public function categorias(): BelongsToMany
    {
        return $this->belongsToMany(Categoria::class, 'produto_categoria_rel', 'produto_id', 'categoria_id');
    }

    public function subcategorias(): BelongsToMany
    {
        return $this->belongsToMany(Subcategoria::class, 'produto_subcategoria_rel', 'produto_id', 'subcategoria_id');
    }

    public function estoques(): HasMany
    {
        return $this->hasMany(Estoque::class, 'produto_id');
    }

    public function movimentacoes(): HasMany
    {
        return $this->hasMany(MovimentacaoEstoque::class, 'produto_id');
    }

    public function marketplaces(): HasMany
    {
        return $this->hasMany(ProdutoMarketplace::class, 'produto_id');
    }

    // -------------------------------------------------------------------------
    // Scopes
    // -------------------------------------------------------------------------

    public function scopeAtivos($query)
    {
        return $query->where('status', 'ativo');
    }

    public function scopeEstoqueBaixo($query, int $empresaId)
    {
        return $query->whereHas('estoques', function ($q) use ($empresaId) {
            $q->where('empresa_id', $empresaId)
              ->whereColumn('quantidade', '<=', 'produto.estoque_minimo')
              ->where('quantidade', '>', 0);
        });
    }

    public function scopeSemEstoque($query, int $empresaId)
    {
        return $query->whereHas('estoques', function ($q) use ($empresaId) {
            $q->where('empresa_id', $empresaId)->where('quantidade', '<=', 0);
        });
    }

    public function scopePorVeiculo($query, string $marca, string $modelo, ?string $motor = null, ?int $anoInicial = null, ?int $anoFinal = null)
    {
        return $query->whereHas('aplicacoes', function ($q) use ($marca, $modelo, $motor, $anoInicial, $anoFinal) {
            $q->where('marca', $marca)->where('modelo', $modelo);
            if ($motor)      $q->where('motor', $motor);
            if ($anoInicial) $q->where('ano_final', '>=', $anoInicial);
            if ($anoFinal)   $q->where('ano_inicial', '<=', $anoFinal);
        });
    }

    // -------------------------------------------------------------------------
    // Helpers
    // -------------------------------------------------------------------------

    public function getEstoqueEmpresaAttribute(): float
    {
        $empresaId = app('tenant.empresa_id');
        return (float) $this->estoques
            ->where('empresa_id', $empresaId)
            ->first()
            ?->quantidade ?? 0;
    }

    public function calcularMargem(): float
    {
        if (!$this->preco_custo || $this->preco_custo == 0) return 0;
        return round((($this->preco_venda - $this->preco_custo) / $this->preco_custo) * 100, 2);
    }

    public function calcularPrecoComMargem(float $margemPercent): float
    {
        return round($this->preco_custo * (1 + $margemPercent / 100), 2);
    }

    public function possuiMovimentacao(): bool
    {
        return $this->movimentacoes()->exists();
    }
}


// =============================================================================
// Models auxiliares de Produto (podem ficar em arquivos separados)
// =============================================================================

class ProdutoImagem extends Model
{
    protected $table    = 'produto_imagem';
    protected $fillable = ['produto_id', 'url', 'ordem'];

    public function produto(): BelongsTo
    {
        return $this->belongsTo(Produto::class, 'produto_id');
    }
}

class ProdutoSimilar extends Model
{
    protected $table    = 'produto_similar';
    protected $fillable = ['produto_id', 'codigo_fabricante', 'marca_id'];

    public function produto(): BelongsTo  { return $this->belongsTo(Produto::class, 'produto_id'); }
    public function marca(): BelongsTo    { return $this->belongsTo(Marca::class, 'marca_id'); }
}

class ProdutoAplicacao extends Model
{
    protected $table    = 'produto_aplicacao';
    protected $fillable = ['produto_id', 'marca', 'modelo', 'motor', 'ano_inicial', 'ano_final'];

    public function produto(): BelongsTo { return $this->belongsTo(Produto::class, 'produto_id'); }
}

class Marca extends Model
{
    protected $table    = 'marca';
    protected $fillable = ['nome'];

    public function produtos(): HasMany { return $this->hasMany(Produto::class, 'marca_id'); }

    public function possuiProdutos(): bool { return $this->produtos()->exists(); }
}

class Categoria extends Model
{
    protected $table    = 'categoria';
    protected $fillable = ['nome'];

    public function subcategorias(): HasMany
    {
        return $this->hasMany(Subcategoria::class, 'categoria_id');
    }

    public function produtos(): BelongsToMany
    {
        return $this->belongsToMany(Produto::class, 'produto_categoria_rel', 'categoria_id', 'produto_id');
    }
}

class Subcategoria extends Model
{
    protected $table    = 'subcategoria';
    protected $fillable = ['categoria_id', 'nome'];

    public function categoria(): BelongsTo   { return $this->belongsTo(Categoria::class, 'categoria_id'); }
    public function produtos(): BelongsToMany
    {
        return $this->belongsToMany(Produto::class, 'produto_subcategoria_rel', 'subcategoria_id', 'produto_id');
    }
}

class TabelaPreco extends Model
{
    protected $table    = 'tabela_preco';
    protected $fillable = ['titulo', 'margem'];
    protected $casts    = ['margem' => 'float'];
}

class Embalagem extends Model
{
    protected $table    = 'embalagem';
    protected $fillable = ['titulo', 'altura', 'largura', 'comprimento', 'profundidade'];
}
