<?php

namespace App\Models\Scopes;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Scope;

/**
 * TenantScope
 *
 * Filtra automaticamente todas as queries pelo empresa_id
 * do tenant atualmente autenticado.
 *
 * É registrado via HasTenant trait nos Models operacionais.
 */
class TenantScope implements Scope
{
    public function apply(Builder $builder, Model $model): void
    {
        if (!app()->bound('tenant.empresa_id')) {
            return;
        }

        $empresaId = app('tenant.empresa_id');

        if ($empresaId) {
            $builder->where($model->getTable() . '.empresa_id', $empresaId);
        }
    }
}
