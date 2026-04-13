<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use App\Models\Traits\HasTenant;

// =============================================================================
// Configuração de Cashback
// =============================================================================

/**
 * Regras de cashback por empresa.
 *
 * Prioridade de aplicação:
 *   1. Produto      (cashback_percentual direto no cadastro do produto)
 *   2. Categoria    (tipo = 'categoria', referencia_id = categoria_id)
 *   3. Geral        (tipo = 'geral', referencia_id = null)
 */
class CashbackConfig extends Model
{
    use HasTenant;

    protected $table = 'cashback_config';

    protected $fillable = [
        'empresa_id', 'tipo', 'referencia_id', 'percentual', 'ativo',
    ];

    protected $casts = [
        'percentual' => 'float',
        'ativo'      => 'boolean',
    ];

    public function empresa(): BelongsTo
    {
        return $this->belongsTo(Empresa::class, 'empresa_id');
    }

    public function scopeAtivos($query) { return $query->where('ativo', true); }

    /**
     * Resolve o percentual de cashback para um produto em uma empresa.
     * Segue a ordem de prioridade: produto > categoria > geral.
     */
    public static function resolverPercentual(int $empresaId, Produto $produto): float
    {
        // 1. Percentual direto no produto
        if ($produto->cashback_percentual > 0) {
            return $produto->cashback_percentual;
        }

        $configs = static::withoutTenantScope()
            ->where('empresa_id', $empresaId)
            ->where('ativo', true)
            ->get();

        // 2. Por categoria do produto
        $categoriasIds = $produto->categorias->pluck('id');
        $porCategoria  = $configs
            ->where('tipo', 'categoria')
            ->whereIn('referencia_id', $categoriasIds)
            ->first();

        if ($porCategoria) {
            return $porCategoria->percentual;
        }

        // 3. Regra geral da empresa
        $geral = $configs->where('tipo', 'geral')->first();

        return $geral?->percentual ?? 0.00;
    }
}


// =============================================================================
// Movimentação de Cashback
// =============================================================================

class CashbackMovimentacao extends Model
{
    use HasTenant;

    protected $table = 'cashback_movimentacao';

    protected $fillable = [
        'empresa_id', 'cliente_id',
        'origem', 'origem_id',
        'tipo', 'valor', 'saldo_apos',
    ];

    protected $casts = [
        'valor'      => 'float',
        'saldo_apos' => 'float',
    ];

    public function empresa(): BelongsTo
    {
        return $this->belongsTo(Empresa::class, 'empresa_id');
    }

    public function cliente(): BelongsTo
    {
        return $this->belongsTo(Cliente::class, 'cliente_id');
    }

    public function scopeCreditos($query) { return $query->where('tipo', 'credito'); }
    public function scopeDebitos($query)  { return $query->where('tipo', 'debito'); }

    // -------------------------------------------------------------------------
    // Helpers estáticos
    // -------------------------------------------------------------------------

    /**
     * Credita cashback ao cliente e atualiza seu saldo.
     */
    public static function creditar(
        int    $empresaId,
        int    $clienteId,
        string $origem,
        int    $origemId,
        float  $valor
    ): self {
        $cliente        = Cliente::find($clienteId);
        $novoSaldo      = round($cliente->saldo_cashback + $valor, 2);

        $cliente->update(['saldo_cashback' => $novoSaldo]);

        return static::create([
            'empresa_id' => $empresaId,
            'cliente_id' => $clienteId,
            'origem'     => $origem,
            'origem_id'  => $origemId,
            'tipo'       => 'credito',
            'valor'      => $valor,
            'saldo_apos' => $novoSaldo,
        ]);
    }

    /**
     * Debita cashback do cliente (uso em pagamento) e atualiza seu saldo.
     * Lança exceção se saldo insuficiente.
     */
    public static function debitar(
        int    $empresaId,
        int    $clienteId,
        string $origem,
        int    $origemId,
        float  $valor
    ): self {
        $cliente = Cliente::find($clienteId);

        if ($cliente->saldo_cashback < $valor) {
            throw new \RuntimeException(
                "Saldo de cashback insuficiente. Disponível: R$ {$cliente->saldo_cashback}"
            );
        }

        $novoSaldo = round($cliente->saldo_cashback - $valor, 2);
        $cliente->update(['saldo_cashback' => $novoSaldo]);

        return static::create([
            'empresa_id' => $empresaId,
            'cliente_id' => $clienteId,
            'origem'     => $origem,
            'origem_id'  => $origemId,
            'tipo'       => 'debito',
            'valor'      => $valor,
            'saldo_apos' => $novoSaldo,
        ]);
    }
}
