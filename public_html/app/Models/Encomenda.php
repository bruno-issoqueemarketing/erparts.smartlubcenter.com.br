<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use App\Models\Traits\HasTenant;

class Encomenda extends Model
{
    use HasTenant;

    protected $table = 'encomenda';

    protected $fillable = [
        'empresa_id', 'produto_id', 'cliente_id', 'usuario_id',
        'quantidade', 'observacao', 'status', 'prioridade',
        'comprado_em', 'comprado_por',
        'cancelado_em', 'cancelado_por', 'cancelado_motivo',
        'notificado_whatsapp_em',
    ];

    protected $casts = [
        'prioridade'             => 'boolean',
        'comprado_em'            => 'datetime',
        'cancelado_em'           => 'datetime',
        'notificado_whatsapp_em' => 'datetime',
        'quantidade'             => 'float',
    ];

    // -------------------------------------------------------------------------
    // Relacionamentos
    // -------------------------------------------------------------------------

    public function produto(): BelongsTo
    {
        return $this->belongsTo(Produto::class, 'produto_id');
    }

    public function cliente(): BelongsTo
    {
        return $this->belongsTo(Cliente::class, 'cliente_id');
    }

    public function usuario(): BelongsTo
    {
        return $this->belongsTo(Usuario::class, 'usuario_id');
    }

    public function compradoPor(): BelongsTo
    {
        return $this->belongsTo(Usuario::class, 'comprado_por');
    }

    public function canceladoPor(): BelongsTo
    {
        return $this->belongsTo(Usuario::class, 'cancelado_por');
    }

    // -------------------------------------------------------------------------
    // Scopes
    // -------------------------------------------------------------------------

    public function scopeAguardando($query)
    {
        return $query->where('status', 'aguardando');
    }

    public function scopeComprado($query)
    {
        return $query->where('status', 'comprado');
    }

    public function scopeCancelado($query)
    {
        return $query->where('status', 'cancelado');
    }

    // -------------------------------------------------------------------------
    // Helpers
    // -------------------------------------------------------------------------

    public function statusLabel(): string
    {
        return match($this->status) {
            'aguardando' => 'Aguardando',
            'comprado'   => 'Comprado',
            'cancelado'  => 'Cancelado',
            default      => $this->status,
        };
    }

    public function statusClasse(): string
    {
        return match($this->status) {
            'aguardando' => 'enc-status--aguardando',
            'comprado'   => 'enc-status--comprado',
            'cancelado'  => 'enc-status--cancelado',
            default      => '',
        };
    }

    /** Dias de espera desde o registro */
    public function diasEspera(): int
    {
        return (int) $this->created_at->diffInDays(now());
    }
}
