<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class IntegracaoWhatsapp extends Model
{
    protected $table    = 'integracao_whatsapp';
    protected $fillable = ['empresa_id', 'instancia', 'token', 'endpoint', 'ativo'];

    protected $casts = [
        'ativo' => 'boolean',
    ];

    public function empresa(): BelongsTo
    {
        return $this->belongsTo(Empresa::class, 'empresa_id');
    }
}
