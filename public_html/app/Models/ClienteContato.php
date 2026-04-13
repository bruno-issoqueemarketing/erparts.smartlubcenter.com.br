<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use App\Models\Casts\EncryptedString;

class ClienteContato extends Model
{
    protected $table = 'cliente_contato';

    protected $fillable = ['cliente_id', 'tipo', 'valor'];

    protected $casts = [
        // Telefones criptografados para proteção de dados (LGPD)
        'valor' => EncryptedString::class,
    ];

    public function cliente(): BelongsTo
    {
        return $this->belongsTo(Cliente::class, 'cliente_id');
    }

    // Retorna o número limpo (apenas dígitos) para uso no WhatsApp
    public function getNumeroLimpoAttribute(): string
    {
        return preg_replace('/\D/', '', $this->valor ?? '');
    }
}
