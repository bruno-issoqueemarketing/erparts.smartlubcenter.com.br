<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use App\Models\Casts\MoneyCast;

class Servico extends Model
{
    protected $table = 'servico';

    protected $fillable = [
        'status', 'titulo', 'codigo_servico',
        'servico_terceiro', 'garantia_dias',
        'permite_comissao', 'comissao_percentual',
        'preco_custo', 'preco_venda', 'margem_lucro',
        'cashback_percentual', 'frete', 'acrescimos',
        'observacoes',
    ];

    protected $casts = [
        'preco_custo'         => MoneyCast::class,
        'preco_venda'         => MoneyCast::class,
        'margem_lucro'        => 'float',
        'cashback_percentual' => 'float',
        'servico_terceiro'    => 'boolean',
        'permite_comissao'    => 'boolean',
    ];

    // -------------------------------------------------------------------------
    // Relacionamentos
    // -------------------------------------------------------------------------

    public function itensOs(): HasMany
    {
        return $this->hasMany(OrdemServicoServico::class, 'servico_id');
    }

    // -------------------------------------------------------------------------
    // Scopes
    // -------------------------------------------------------------------------

    public function scopeAtivos($query)
    {
        return $query->where('status', 'ativo');
    }

    // -------------------------------------------------------------------------
    // Helpers
    // -------------------------------------------------------------------------

    public function possuiMovimentacao(): bool
    {
        return $this->itensOs()->exists();
    }

    public function calcularMargem(): float
    {
        if (!$this->preco_custo || $this->preco_custo == 0) return 0;
        return round((($this->preco_venda - $this->preco_custo) / $this->preco_custo) * 100, 2);
    }
}
