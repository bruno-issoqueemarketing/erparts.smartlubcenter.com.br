<?php

namespace App\Models;

use App\Models\Traits\HasTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PlanoConta extends Model
{
    use HasTenant;

    protected $table    = 'plano_conta';
    protected $fillable = ['empresa_id', 'nome', 'tipo', 'descricao', 'ativo'];

    protected $casts = ['ativo' => 'boolean'];

    public function financeiros(): HasMany
    {
        return $this->hasMany(Financeiro::class, 'plano_conta_id');
    }

    public function scopeAtivos($query)
    {
        return $query->where('ativo', true);
    }

    public function scopeReceitas($query)
    {
        return $query->where('tipo', 'receita');
    }

    public function scopeDespesas($query)
    {
        return $query->where('tipo', 'despesa');
    }
}
