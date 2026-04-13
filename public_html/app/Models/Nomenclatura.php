<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Nomenclatura extends Model
{
    protected $table = 'nomenclatura';

    protected $fillable = [
        'codigo',
        'descricao',
        'unidade',
        'categoria',
        'ativo',
    ];

    protected $casts = [
        'ativo' => 'boolean',
    ];

    /**
     * Scope para registros ativos.
     */
    public function scopeAtivo($query)
    {
        return $query->where('ativo', true);
    }

    /**
     * Busca por código ou descrição (usado no autocomplete).
     */
    public function scopeBuscar($query, string $termo)
    {
        $t = '%' . $termo . '%';
        return $query->where(function ($q) use ($t) {
            $q->where('codigo', 'like', $t)
              ->orWhere('descricao', 'like', $t);
        });
    }

    /**
     * Retorna o código formatado (XXXX.XX.XX).
     */
    public function getCodigoFormatadoAttribute(): string
    {
        $c = preg_replace('/\D/', '', $this->codigo);
        if (strlen($c) === 8) {
            return substr($c, 0, 4) . '.' . substr($c, 4, 2) . '.' . substr($c, 6, 2);
        }
        return $this->codigo;
    }
}
