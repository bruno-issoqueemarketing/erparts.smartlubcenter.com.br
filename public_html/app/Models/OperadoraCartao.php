<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use App\Models\Traits\HasTenant;

class OperadoraCartao extends Model
{
    use HasTenant;

    protected $table = 'operadora_cartao';

    protected $fillable = ['empresa_id', 'nome', 'ativo'];

    protected $casts = ['ativo' => 'boolean'];

    public function empresa(): BelongsTo
    {
        return $this->belongsTo(Empresa::class, 'empresa_id');
    }

    public function taxas(): HasMany
    {
        return $this->hasMany(OperadoraCartaoTaxa::class, 'operadora_id');
    }

    public function formasPagamento(): HasMany
    {
        return $this->hasMany(FormaPagamento::class, 'operadora_id');
    }

    public function getTaxa(string $tipo, int $parcelas = 1): float
    {
        return $this->taxas
            ->where('tipo', $tipo)
            ->where('parcelas', $parcelas)
            ->first()
            ?->taxa_percentual ?? 0.00;
    }
}
