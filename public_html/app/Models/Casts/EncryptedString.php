<?php

namespace App\Models\Casts;

use Illuminate\Contracts\Database\Eloquent\CastsAttributes;
use Illuminate\Database\Eloquent\Model;

/**
 * EncryptedString Cast
 *
 * Criptografa automaticamente ao salvar e descriptografa ao ler.
 * Usa o encryption key da aplicação Laravel (APP_KEY).
 *
 * Uso no Model:
 *   protected $casts = [
 *       'cpf'      => EncryptedString::class,
 *       'telefone' => EncryptedString::class,
 *   ];
 *
 * IMPORTANTE: campos criptografados não podem ser usados em WHERE
 * diretamente no banco. Para busca por CPF, use o método
 * buscarPorCpf() que descriptografa na aplicação.
 */
class EncryptedString implements CastsAttributes
{
    public function get(Model $model, string $key, mixed $value, array $attributes): ?string
    {
        if (is_null($value)) {
            return null;
        }

        try {
            return decrypt($value);
        } catch (\Exception) {
            // Valor ainda não criptografado (migração de dados antigos)
            return $value;
        }
    }

    public function set(Model $model, string $key, mixed $value, array $attributes): ?string
    {
        if (is_null($value)) {
            return null;
        }

        return encrypt($value);
    }
}
