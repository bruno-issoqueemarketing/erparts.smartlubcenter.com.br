<?php

namespace App\Models\Traits;

use App\Models\LogAtividade;

/**
 * Trait HasAuditLog
 *
 * Registra automaticamente criações, atualizações e exclusões
 * na tabela log_atividade.
 *
 * Uso: adicionar o trait ao Model desejado.
 * Para excluir campos do log: protected $auditExclude = ['updated_at'];
 */
trait HasAuditLog
{
    public static function bootHasAuditLog(): void
    {
        static::created(function ($model) {
            static::registrarLog($model, 'criou', null, $model->getAuditableAttributes());
        });

        static::updated(function ($model) {
            $antes  = collect($model->getOriginal())
                ->only(array_keys($model->getDirty()))
                ->except($model->auditExclude ?? [])
                ->toArray();

            $depois = collect($model->getDirty())
                ->except($model->auditExclude ?? [])
                ->toArray();

            if (!empty($depois)) {
                static::registrarLog($model, 'atualizou', $antes, $depois);
            }
        });

        static::deleted(function ($model) {
            static::registrarLog($model, 'excluiu', $model->getAuditableAttributes(), null);
        });
    }

    protected static function registrarLog($model, string $verbo, ?array $antes, ?array $depois): void
    {
        try {
            $nomeTabela = $model->getTable();
            $userId     = auth()->id();
            $empresaId  = $model->empresa_id ?? app('tenant.empresa_id');

            LogAtividade::withoutTenantScope()->create([
                'usuario_id'   => $userId,
                'empresa_id'   => $empresaId,
                'acao'         => ucfirst($verbo) . ' registro em ' . $nomeTabela . ' #' . $model->getKey(),
                'modulo'       => $model->auditModulo ?? $nomeTabela,
                'tabela'       => $nomeTabela,
                'registro_id'  => $model->getKey(),
                'dados_antes'  => $antes,
                'dados_depois' => $depois,
                'ip'           => request()->ip(),
                'user_agent'   => request()->userAgent(),
            ]);
        } catch (\Exception) {
            // Nunca deixar o log quebrar a operação principal
        }
    }

    protected function getAuditableAttributes(): array
    {
        return collect($this->getAttributes())
            ->except($this->auditExclude ?? ['senha', 'remember_token', 'password'])
            ->toArray();
    }
}
