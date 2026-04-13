<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Veiculo extends Model
{
    protected $table = 'veiculo';

    protected $fillable = [
        'cliente_id', 'placa', 'marca', 'modelo',
        'ano', 'cor', 'combustivel', 'km',
        'chassi', 'renavam', 'observacoes',
    ];

    // -------------------------------------------------------------------------
    // Relacionamentos
    // -------------------------------------------------------------------------

    public function cliente(): BelongsTo
    {
        return $this->belongsTo(Cliente::class, 'cliente_id');
    }

    public function ordensServico(): HasMany
    {
        return $this->hasMany(OrdemServico::class, 'veiculo_id');
    }

    public function agendamentos(): HasMany
    {
        return $this->hasMany(Agendamento::class, 'veiculo_id');
    }

    // -------------------------------------------------------------------------
    // Helpers
    // -------------------------------------------------------------------------

    public function getDescricaoAttribute(): string
    {
        return trim("{$this->marca} {$this->modelo} {$this->ano}");
    }

    public function getPlacaFormatadaAttribute(): string
    {
        $placa = strtoupper($this->placa ?? '');

        // Formato Mercosul: ABC1D23
        if (preg_match('/^([A-Z]{3})(\d[A-Z]\d{2})$/', $placa, $m)) {
            return "{$m[1]}-{$m[2]}";
        }

        // Formato antigo: ABC-1234
        if (preg_match('/^([A-Z]{3})(\d{4})$/', $placa, $m)) {
            return "{$m[1]}-{$m[2]}";
        }

        return $placa;
    }
}
