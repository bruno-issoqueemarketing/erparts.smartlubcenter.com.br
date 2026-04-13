<?php

namespace App\Models\Traits;

use App\Models\Scopes\TenantScope;

/**
 * Trait HasTenant
 *
 * Aplica automaticamente o filtro por empresa_id em todas as queries
 * dos Models que utilizam este trait.
 *
 * Para consultas sem filtro de tenant (ex: relatórios cross-empresa)
 * use: Model::withoutTenantScope()->get()
 */
trait HasTenant
{
    public static function bootHasTenant(): void
    {
        static::addGlobalScope(new TenantScope());

        // Preenche empresa_id automaticamente ao criar
        static::creating(function ($model) {
            if (empty($model->empresa_id) && app()->bound('tenant.empresa_id')) {
                $model->empresa_id = app('tenant.empresa_id');
            }
        });
    }

    /**
     * Remove o scope de tenant para a query atual.
     * Útil para relatórios consolidados ou consultas administrativas.
     */
    public static function withoutTenantScope(): \Illuminate\Database\Eloquent\Builder
    {
        return static::withoutGlobalScope(TenantScope::class);
    }

    /**
     * Retorna o empresa_id ativo do tenant atual.
     */
    public static function currentEmpresaId(): ?int
    {
        return app()->bound('tenant.empresa_id') ? app('tenant.empresa_id') : null;
    }
}
