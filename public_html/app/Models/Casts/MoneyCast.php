<?php

namespace App\Models\Casts;

use Illuminate\Contracts\Database\Eloquent\CastsAttributes;
use Illuminate\Database\Eloquent\Model;

/**
 * MoneyCast
 *
 * Garante que valores monetários sejam sempre retornados
 * como float com 2 casas decimais.
 *
 * Uso:
 *   'preco_venda' => MoneyCast::class,
 */
class MoneyCast implements CastsAttributes
{
    public function get(Model $model, string $key, mixed $value, array $attributes): ?float
    {
        return is_null($value) ? null : round((float) $value, 2);
    }

    public function set(Model $model, string $key, mixed $value, array $attributes): ?string
    {
        return is_null($value) ? null : number_format((float) $value, 2, '.', '');
    }
}
