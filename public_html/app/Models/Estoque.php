<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use App\Models\Traits\HasTenant;

class Estoque extends Model
{
    use HasTenant;

    protected $table = 'estoque';

    protected $fillable = [
        'empresa_id', 'produto_id', 'quantidade', 'prateleira',
    ];

    protected $casts = [
        'quantidade' => 'float',
    ];

    // -------------------------------------------------------------------------
    // Relacionamentos
    // -------------------------------------------------------------------------

    public function empresa(): BelongsTo
    {
        return $this->belongsTo(Empresa::class, 'empresa_id');
    }

    public function produto(): BelongsTo
    {
        return $this->belongsTo(Produto::class, 'produto_id');
    }

    // -------------------------------------------------------------------------
    // Helpers
    // -------------------------------------------------------------------------

    /**
     * Adiciona quantidade ao estoque e registra a movimentação.
     */
    public function entrada(float $quantidade, float $precoUnitario, string $origem, int $origemId, ?int $usuarioId = null): void
    {
        $saldoAnterior = $this->quantidade;
        $this->increment('quantidade', $quantidade);

        MovimentacaoEstoque::create([
            'empresa_id'      => $this->empresa_id,
            'produto_id'      => $this->produto_id,
            'tipo'            => 'entrada',
            'origem'          => $origem,
            'origem_id'       => $origemId,
            'quantidade'      => $quantidade,
            'preco_unitario'  => $precoUnitario,
            'saldo_anterior'  => $saldoAnterior,
            'saldo_posterior' => $this->fresh()->quantidade,
            'usuario_id'      => $usuarioId ?? auth()->id(),
        ]);
    }

    /**
     * Remove quantidade do estoque e registra a movimentação.
     * Lança exceção se quantidade insuficiente.
     */
    public function saida(float $quantidade, float $precoUnitario, string $origem, int $origemId, ?int $usuarioId = null): void
    {
        if ($this->quantidade < $quantidade) {
            throw new \RuntimeException(
                "Estoque insuficiente para o produto #{$this->produto_id}. " .
                "Disponível: {$this->quantidade}, solicitado: {$quantidade}."
            );
        }

        $saldoAnterior = $this->quantidade;
        $this->decrement('quantidade', $quantidade);

        MovimentacaoEstoque::create([
            'empresa_id'      => $this->empresa_id,
            'produto_id'      => $this->produto_id,
            'tipo'            => 'saida',
            'origem'          => $origem,
            'origem_id'       => $origemId,
            'quantidade'      => $quantidade,
            'preco_unitario'  => $precoUnitario,
            'saldo_anterior'  => $saldoAnterior,
            'saldo_posterior' => $this->fresh()->quantidade,
            'usuario_id'      => $usuarioId ?? auth()->id(),
        ]);
    }
}


class MovimentacaoEstoque extends Model
{
    use HasTenant;

    protected $table = 'movimentacao_estoque';

    protected $fillable = [
        'empresa_id', 'produto_id',
        'tipo', 'origem', 'origem_id',
        'quantidade', 'preco_unitario',
        'saldo_anterior', 'saldo_posterior',
        'usuario_id', 'observacao', 'numero_referencia',
    ];

    protected $casts = [
        'quantidade'      => 'float',
        'preco_unitario'  => 'float',
        'saldo_anterior'  => 'float',
        'saldo_posterior' => 'float',
    ];

    public function produto(): BelongsTo { return $this->belongsTo(Produto::class, 'produto_id'); }
    public function empresa(): BelongsTo { return $this->belongsTo(Empresa::class, 'empresa_id'); }
    public function usuario(): BelongsTo { return $this->belongsTo(Usuario::class, 'usuario_id'); }
}
