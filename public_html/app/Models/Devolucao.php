<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use App\Models\Traits\HasTenant;
use App\Models\Casts\MoneyCast;

class Devolucao extends Model
{
    use HasTenant;

    protected $table = 'devolucao';

    protected $fillable = [
        'empresa_id', 'tipo',
        'os_id', 'pdv_id', 'compra_id', 'nota_fiscal_id',
        'cliente_id', 'fornecedor_id',
        'valor_devolvido', 'motivo',
        'codigo_autorizacao', 'recibo_url',
    ];

    protected $casts = [
        'valor_devolvido' => MoneyCast::class,
    ];

    // -------------------------------------------------------------------------
    // Relacionamentos
    // -------------------------------------------------------------------------

    public function empresa(): BelongsTo
    {
        return $this->belongsTo(Empresa::class, 'empresa_id');
    }

    public function ordemServico(): BelongsTo
    {
        return $this->belongsTo(OrdemServico::class, 'os_id');
    }

    public function pdv(): BelongsTo
    {
        return $this->belongsTo(Pdv::class, 'pdv_id');
    }

    public function compra(): BelongsTo
    {
        return $this->belongsTo(Compra::class, 'compra_id');
    }

    public function notaFiscal(): BelongsTo
    {
        return $this->belongsTo(NotaFiscal::class, 'nota_fiscal_id');
    }

    public function cliente(): BelongsTo
    {
        return $this->belongsTo(Cliente::class, 'cliente_id');
    }

    public function fornecedor(): BelongsTo
    {
        return $this->belongsTo(Fornecedor::class, 'fornecedor_id');
    }

    public function produtos(): HasMany
    {
        return $this->hasMany(DevolucaoProduto::class, 'devolucao_id');
    }

    // -------------------------------------------------------------------------
    // Scopes
    // -------------------------------------------------------------------------

    public function scopeDeCompra($query) { return $query->where('tipo', 'compra'); }
    public function scopeDeVenda($query)  { return $query->where('tipo', 'venda'); }

    // -------------------------------------------------------------------------
    // Helpers
    // -------------------------------------------------------------------------

    /**
     * Estorna o estoque de todos os produtos devolvidos.
     * Para devolução de venda: entrada no estoque.
     * Para devolução de compra: saída do estoque.
     */
    public function estornarEstoque(): void
    {
        foreach ($this->produtos as $item) {
            $estoque = Estoque::firstOrCreate(
                ['empresa_id' => $this->empresa_id, 'produto_id' => $item->produto_id],
                ['quantidade' => 0]
            );

            if ($this->tipo === 'venda') {
                // Devolução de venda → produto volta ao estoque
                $estoque->entrada(
                    quantidade:    $item->quantidade,
                    precoUnitario: $item->preco_unitario,
                    origem:        'devolucao',
                    origemId:      $this->id,
                );
            } else {
                // Devolução de compra → produto sai do estoque
                $estoque->saida(
                    quantidade:    $item->quantidade,
                    precoUnitario: $item->preco_unitario,
                    origem:        'devolucao',
                    origemId:      $this->id,
                );
            }
        }
    }
}


class DevolucaoProduto extends Model
{
    protected $table = 'devolucao_produto';

    protected $fillable = [
        'devolucao_id', 'produto_id',
        'quantidade', 'preco_unitario', 'subtotal',
    ];

    protected $casts = [
        'quantidade'     => 'float',
        'preco_unitario' => MoneyCast::class,
        'subtotal'       => MoneyCast::class,
    ];

    public function devolucao(): BelongsTo { return $this->belongsTo(Devolucao::class, 'devolucao_id'); }
    public function produto(): BelongsTo   { return $this->belongsTo(Produto::class, 'produto_id'); }
}
