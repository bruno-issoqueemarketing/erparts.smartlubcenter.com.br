<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use App\Models\Traits\HasTenant;

class GarantiaImagem extends Model
{
    use HasTenant;

    protected $table = 'garantia_imagem';

    protected $fillable = ['garantia_id', 'empresa_id', 'caminho', 'nome_original', 'tamanho'];

    public function garantia(): BelongsTo
    {
        return $this->belongsTo(Garantia::class, 'garantia_id');
    }

    public function getUrlAttribute(): string
    {
        return asset('storage/' . $this->caminho);
    }
}
