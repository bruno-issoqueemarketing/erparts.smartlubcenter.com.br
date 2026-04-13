<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ConfigSmtp extends Model
{
    protected $table    = 'config_smtp';
    protected $fillable = [
        'empresa_id', 'host', 'porta', 'usuario',
        'senha', 'tipo_conexao', 'nome_remetente', 'ativo',
    ];

    protected $casts = [
        'ativo' => 'boolean',
        'porta' => 'integer',
    ];

    // Nunca expõe a senha criptografada em JSON
    protected $hidden = ['senha'];

    public function empresa(): BelongsTo
    {
        return $this->belongsTo(Empresa::class, 'empresa_id');
    }
}
