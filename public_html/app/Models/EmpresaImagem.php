<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class EmpresaImagem extends Model
{
    protected $table = 'empresa_imagem';

    protected $fillable = [
        'empresa_id',
        'url',
        'tipo',
    ];

    public function empresa(): BelongsTo
    {
        return $this->belongsTo(Empresa::class, 'empresa_id');
    }
}
