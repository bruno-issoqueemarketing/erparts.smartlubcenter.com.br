<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ClienteEndereco extends Model
{
    protected $table = 'cliente_endereco';

    protected $fillable = [
        'cliente_id', 'cep', 'endereco', 'numero',
        'bairro', 'cidade', 'estado', 'complemento',
        'ponto_referencia', 'codigo_municipio', 'principal',
    ];

    protected $casts = [
        'principal' => 'boolean',
    ];

    public function cliente(): BelongsTo
    {
        return $this->belongsTo(Cliente::class, 'cliente_id');
    }

    public function getEnderecoCompletoAttribute(): string
    {
        $partes = array_filter([
            $this->endereco,
            $this->numero   ? 'nº ' . $this->numero : null,
            $this->bairro,
            $this->cidade,
            $this->estado,
            $this->cep      ? 'CEP ' . $this->cep : null,
        ]);

        return implode(', ', $partes);
    }
}
