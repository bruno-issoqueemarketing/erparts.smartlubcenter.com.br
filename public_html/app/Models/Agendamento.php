<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use App\Models\Traits\HasTenant;

class Agendamento extends Model
{
    use HasTenant;

    protected $table = 'agendamento';

    protected $fillable = [
        'empresa_id', 'cliente_id', 'veiculo_id', 'tecnico_id',
        'data_agendada', 'horario', 'detalhes',
        'status', 'motivo_cancelamento',
    ];

    protected $casts = [
        'data_agendada' => 'date',
    ];

    public function empresa(): BelongsTo { return $this->belongsTo(Empresa::class, 'empresa_id'); }
    public function cliente(): BelongsTo { return $this->belongsTo(Cliente::class, 'cliente_id'); }
    public function veiculo(): BelongsTo { return $this->belongsTo(Veiculo::class, 'veiculo_id'); }
    public function tecnico(): BelongsTo { return $this->belongsTo(Tecnico::class, 'tecnico_id'); }

    public function scopeHoje($query)
    {
        return $query->whereDate('data_agendada', today());
    }

    public function scopeAtivos($query)
    {
        return $query->where('status', 'agendado');
    }
}
