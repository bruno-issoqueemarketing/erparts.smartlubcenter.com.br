<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Permissao extends Model
{
    protected $table = 'permissao';

    protected $fillable = [
        'nome',
        'descricao',
        'modulos',
    ];

    protected $casts = [
        'modulos' => 'array',
    ];

    // -------------------------------------------------------------------------
    // Relacionamentos
    // -------------------------------------------------------------------------

    public function usuarios(): HasMany
    {
        return $this->hasMany(Usuario::class, 'permissao_id');
    }

    // -------------------------------------------------------------------------
    // Helpers
    // -------------------------------------------------------------------------

    /**
     * Verifica se esta permissão tem acesso a um módulo específico.
     */
    public function temAcesso(string $modulo): bool
    {
        return in_array($modulo, $this->modulos ?? []);
    }
}
