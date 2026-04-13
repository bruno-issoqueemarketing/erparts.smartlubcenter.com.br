<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use App\Models\Traits\HasTenant;
use App\Models\Traits\HasAuditLog;
use App\Models\Casts\MoneyCast;

class Garantia extends Model
{
    use HasTenant, HasAuditLog;

    protected $table = 'garantia';

    protected $fillable = [
        'empresa_id', 'numero', 'tipo', 'origem', 'origem_id',
        'cliente_id', 'fornecedor_id', 'produto_id',
        'usuario_id', 'usuario_resolucao_id',
        'quantidade', 'valor_produto',
        'motivo', 'observacoes',
        'status', 'resolucao',
        'credito_gerado', 'valor_credito',
        'data_abertura', 'data_resolucao', 'observacoes_resolucao',
    ];

    protected $casts = [
        'data_abertura'    => 'date',
        'data_resolucao'   => 'datetime',
        'valor_produto'    => MoneyCast::class,
        'valor_credito'    => MoneyCast::class,
        'quantidade'       => 'float',
        'credito_gerado'   => 'boolean',
    ];

    // ── Labels ──────────────────────────────────────────────────────────────

    public const STATUS_LABELS = [
        'aberta'      => 'Aberta',
        'em_analise'  => 'Em Análise',
        'aprovada'    => 'Aprovada',
        'reprovada'   => 'Reprovada',
        'resolvida'   => 'Resolvida',
        'cancelada'   => 'Cancelada',
    ];

    public const STATUS_CORES = [
        'aberta'      => '#f59e0b',
        'em_analise'  => '#3b82f6',
        'aprovada'    => '#10b981',
        'reprovada'   => '#ef4444',
        'resolvida'   => '#6b7280',
        'cancelada'   => '#d1d5db',
    ];

    public const RESOLUCAO_LABELS = [
        'credito_cliente'     => 'Crédito ao Cliente',
        'troca_produto'       => 'Troca de Produto',
        'reparo'              => 'Reparo',
        'devolucao_fornecedor'=> 'Devolução ao Fornecedor',
        'sem_cobertura'       => 'Sem Cobertura',
    ];

    // ── Relacionamentos ──────────────────────────────────────────────────────

    public function empresa(): BelongsTo   { return $this->belongsTo(Empresa::class,  'empresa_id'); }
    public function cliente(): BelongsTo   { return $this->belongsTo(Cliente::class,  'cliente_id'); }
    public function fornecedor(): BelongsTo{ return $this->belongsTo(Fornecedor::class,'fornecedor_id'); }
    public function produto(): BelongsTo   { return $this->belongsTo(Produto::class,  'produto_id'); }
    public function usuario(): BelongsTo   { return $this->belongsTo(Usuario::class,  'usuario_id'); }

    public function usuarioResolucao(): BelongsTo
    {
        return $this->belongsTo(Usuario::class, 'usuario_resolucao_id');
    }

    public function imagens(): HasMany
    {
        return $this->hasMany(GarantiaImagem::class, 'garantia_id');
    }

    // ── Origem polimórfica ───────────────────────────────────────────────────

    public function getOrigemModelAttribute(): ?Model
    {
        return match($this->origem) {
            'pdv'    => Pdv::find($this->origem_id),
            'os'     => OrdemServico::find($this->origem_id),
            'compra' => Compra::find($this->origem_id),
            default  => null,
        };
    }

    // ── Helpers ──────────────────────────────────────────────────────────────

    public static function proximoNumero(int $empresaId): string
    {
        $ultimo = static::withoutGlobalScopes()
            ->where('empresa_id', $empresaId)
            ->max('numero');

        $seq = $ultimo ? ((int) ltrim(str_replace('GAR', '', $ultimo), '0') + 1) : 1;
        return 'GAR' . str_pad($seq, 5, '0', STR_PAD_LEFT);
    }

    public function getStatusLabelAttribute(): string
    {
        return self::STATUS_LABELS[$this->status] ?? $this->status;
    }

    public function getStatusCorAttribute(): string
    {
        return self::STATUS_CORES[$this->status] ?? '#9ca3af';
    }

    public function getResolucaoLabelAttribute(): ?string
    {
        return $this->resolucao ? (self::RESOLUCAO_LABELS[$this->resolucao] ?? $this->resolucao) : null;
    }

    public function podeResolver(): bool
    {
        return in_array($this->status, ['aprovada']);
    }

    public function podeAprovar(): bool
    {
        return in_array($this->status, ['aberta', 'em_analise']);
    }
}

