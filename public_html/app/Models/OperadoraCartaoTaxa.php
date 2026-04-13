<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class OperadoraCartaoTaxa extends Model
{
    protected $table = 'operadora_cartao_taxa';

    protected $fillable = ['operadora_id', 'tipo', 'parcelas', 'taxa_percentual'];

    protected $casts = ['taxa_percentual' => 'float'];

    public function operadora(): BelongsTo
    {
        return $this->belongsTo(OperadoraCartao::class, 'operadora_id');
    }
}
