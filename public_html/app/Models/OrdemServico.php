<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;
use App\Models\Traits\HasTenant;
use App\Models\Traits\HasAuditLog;
use App\Models\Casts\MoneyCast;

class OrdemServico extends Model
{
    use HasTenant, HasAuditLog;

    protected $table = 'ordem_servico';

    protected $auditExclude = ['assinatura_digital', 'updated_at'];

    protected $fillable = [
        'empresa_id', 'numero', 'cliente_id', 'veiculo_id',
        'tecnico_id', 'status_os_id', 'km',
        'previsao_entrega', 'frete', 'guincho',
        'desconto_percentual', 'juros', 'taxa_operadora', 'valor_total',
        'detalhes', 'observacoes',
        'assinatura_digital', 'assinado_em', 'autorizado_em',
        'token_assinatura', 'no_caixa', 'enviada_ao_caixa_em',
        // Tipo de serviço
        'tipos_servico',
        'troca_oleo_tipo', 'troca_oleo_proxima_km', 'troca_oleo_proxima_data',
        'troca_oleo_qtd_carter', 'troca_oleo_sobra', 'troca_oleo_obs',
        'revisao_proxima_km', 'revisao_proxima_data', 'revisao_obs',
        'correia_proxima_km', 'correia_proxima_data', 'correia_obs',
    ];

    protected $casts = [
        'previsao_entrega'       => 'datetime',
        'assinado_em'            => 'datetime',
        'autorizado_em'          => 'datetime',
        'enviada_ao_caixa_em'    => 'datetime',
        'no_caixa'               => 'boolean',
        'frete'                  => MoneyCast::class,
        'guincho'                => MoneyCast::class,
        'juros'                  => MoneyCast::class,
        'taxa_operadora'         => MoneyCast::class,
        'valor_total'            => MoneyCast::class,
        'desconto_percentual'    => 'float',
        'tipos_servico'          => 'array',
        'troca_oleo_proxima_data'=> 'date',
        'troca_oleo_qtd_carter'  => 'float',
        'revisao_proxima_data'   => 'date',
        'correia_proxima_data'   => 'date',
    ];

    // -------------------------------------------------------------------------
    // Boot: gerar número e token de assinatura automaticamente
    // -------------------------------------------------------------------------

    protected static function booted(): void
    {
        static::creating(function (OrdemServico $os) {
            if (empty($os->numero)) {
                $os->numero = static::proximoNumero($os->empresa_id);
            }
            if (empty($os->token_assinatura)) {
                $os->token_assinatura = Str::random(64);
            }
        });
    }

    public static function proximoNumero(int $empresaId): string
    {
        $ultimo = static::withoutTenantScope()
            ->where('empresa_id', $empresaId)
            ->max('numero');

        $proximo = $ultimo ? ((int) $ultimo + 1) : 1;
        return str_pad($proximo, 6, '0', STR_PAD_LEFT);
    }

    // -------------------------------------------------------------------------
    // Relacionamentos
    // -------------------------------------------------------------------------

    public function empresa(): BelongsTo   { return $this->belongsTo(Empresa::class, 'empresa_id'); }
    public function cliente(): BelongsTo   { return $this->belongsTo(Cliente::class, 'cliente_id'); }
    public function veiculo(): BelongsTo   { return $this->belongsTo(Veiculo::class, 'veiculo_id'); }
    public function tecnico(): BelongsTo   { return $this->belongsTo(Tecnico::class, 'tecnico_id'); }
    public function statusOs(): BelongsTo  { return $this->belongsTo(StatusOs::class, 'status_os_id'); }

    public function produtos(): HasMany
    {
        return $this->hasMany(OrdemServicoProduto::class, 'os_id');
    }

    public function servicos(): HasMany
    {
        return $this->hasMany(OrdemServicoServico::class, 'os_id');
    }

    public function avulsos(): HasMany
    {
        return $this->hasMany(OrdemServicoItemAvulso::class, 'os_id');
    }

    public function anexos(): HasMany
    {
        return $this->hasMany(OrdemServicoAnexo::class, 'os_id');
    }

    public function procedencias(): HasMany
    {
        return $this->hasMany(OrdemServicoProcedencia::class, 'os_id');
    }

    public function checklist(): HasMany
    {
        return $this->hasMany(Checklist::class, 'os_id');
    }

    public function requisicoes(): HasMany
    {
        return $this->hasMany(RequisicaoAlmoxarifado::class, 'os_id');
    }

    public function financeiros(): HasMany
    {
        return $this->hasMany(Financeiro::class, 'origem_id')
                    ->where('origem', 'os');
    }

    public function notasFiscais(): HasMany
    {
        return $this->hasMany(NotaFiscal::class, 'origem_id')
                    ->where('origem', 'os');
    }

    // -------------------------------------------------------------------------
    // Scopes
    // -------------------------------------------------------------------------

    public function scopePorStatus($query, string $status)
    {
        return $query->whereHas('statusOs', fn($q) => $q->where('nome', $status));
    }

    public function scopeHoje($query)
    {
        return $query->whereDate('created_at', today());
    }

    public function scopeSemana($query)
    {
        return $query->whereBetween('created_at', [now()->startOfWeek(), now()->endOfWeek()]);
    }

    public function scopePeriodo($query, string $inicio, string $fim)
    {
        return $query->whereBetween('created_at', [$inicio . ' 00:00:00', $fim . ' 23:59:59']);
    }

    // -------------------------------------------------------------------------
    // Helpers
    // -------------------------------------------------------------------------

    public function calcularTotal(): float
    {
        $totalProdutos = $this->produtos->sum('subtotal');
        $totalServicos = $this->servicos->sum('subtotal');
        $subtotal      = $totalProdutos + $totalServicos;

        $desconto = $subtotal * ($this->desconto_percentual / 100);
        $total    = $subtotal - $desconto + $this->frete + $this->guincho + $this->juros;

        return round($total, 2);
    }

    public function estaAssinada(): bool
    {
        return !is_null($this->assinado_em);
    }

    public function estaAutorizada(): bool
    {
        return !is_null($this->autorizado_em);
    }

    public function getLinkAssinaturaAttribute(): string
    {
        return route('os.assinar', ['token' => $this->token_assinatura]);
    }
}


// =============================================================================
// Models de itens da OS
// =============================================================================

class OrdemServicoProduto extends Model
{
    use HasTenant;

    protected $table    = 'ordem_servico_produto';
    protected $fillable = [
        'empresa_id', 'os_id', 'produto_id', 'tecnico_id',
        'quantidade', 'preco_unitario', 'desconto', 'subtotal', 'autorizado',
    ];
    protected $casts = [
        'quantidade'     => 'float',
        'preco_unitario' => 'float',
        'desconto'       => 'float',
        'subtotal'       => 'float',
        'autorizado'     => 'boolean',
    ];

    public function os(): BelongsTo      { return $this->belongsTo(OrdemServico::class, 'os_id'); }
    public function produto(): BelongsTo { return $this->belongsTo(Produto::class, 'produto_id'); }
    public function tecnico(): BelongsTo { return $this->belongsTo(Tecnico::class, 'tecnico_id'); }
}


class OrdemServicoServico extends Model
{
    use HasTenant;

    protected $table    = 'ordem_servico_servico';
    protected $fillable = [
        'empresa_id', 'os_id', 'servico_id', 'tecnico_id',
        'quantidade', 'preco_unitario', 'desconto', 'subtotal', 'autorizado',
    ];
    protected $casts = [
        'quantidade'     => 'float',
        'preco_unitario' => 'float',
        'desconto'       => 'float',
        'subtotal'       => 'float',
        'autorizado'     => 'boolean',
    ];

    public function os(): BelongsTo      { return $this->belongsTo(OrdemServico::class, 'os_id'); }
    public function servico(): BelongsTo { return $this->belongsTo(Servico::class, 'servico_id'); }
    public function tecnico(): BelongsTo { return $this->belongsTo(Tecnico::class, 'tecnico_id'); }
}


class OrdemServicoItemAvulso extends Model
{
    use HasTenant;

    protected $table    = 'ordem_servico_item_avulso';
    protected $fillable = [
        'empresa_id', 'os_id', 'tecnico_id',
        'tipo', 'descricao', 'quantidade', 'preco_unitario', 'desconto', 'subtotal', 'autorizado',
    ];
    protected $casts = [
        'quantidade'     => 'float',
        'preco_unitario' => 'float',
        'desconto'       => 'float',
        'subtotal'       => 'float',
        'autorizado'     => 'boolean',
    ];

    public function os(): BelongsTo      { return $this->belongsTo(OrdemServico::class, 'os_id'); }
    public function tecnico(): BelongsTo { return $this->belongsTo(Tecnico::class, 'tecnico_id'); }
}


class OrdemServicoAnexo extends Model
{
    protected $table    = 'ordem_servico_anexo';
    protected $fillable = ['os_id', 'url', 'tipo', 'nome_arquivo'];

    public function os(): BelongsTo { return $this->belongsTo(OrdemServico::class, 'os_id'); }
}


class OrdemServicoProcedencia extends Model
{
    protected $table    = 'ordem_servico_procedencia';
    protected $fillable = [
        'os_id', 'numero_nota_fiscal', 'data_nota',
        'fornecedor_id', 'produto_descricao', 'observacoes',
    ];

    protected $casts = [
        'data_nota' => 'date',
    ];

    public function os(): BelongsTo         { return $this->belongsTo(OrdemServico::class, 'os_id'); }
    public function fornecedor(): BelongsTo { return $this->belongsTo(Fornecedor::class, 'fornecedor_id'); }
}


class Checklist extends Model
{
    use HasTenant;

    protected $table    = 'checklist';
    protected $fillable = ['empresa_id', 'os_id', 'item', 'conferido'];
    protected $casts    = ['conferido' => 'boolean'];

    public function os(): BelongsTo { return $this->belongsTo(OrdemServico::class, 'os_id'); }
}


class StatusOs extends Model
{
    protected $table    = 'status_os';
    protected $fillable = ['nome', 'cor'];

    public function ordensServico(): HasMany
    {
        return $this->hasMany(OrdemServico::class, 'status_os_id');
    }
}


class RequisicaoAlmoxarifado extends Model
{
    use HasTenant;

    protected $table    = 'requisicao_almoxarifado';
    protected $fillable = [
        'empresa_id', 'os_id', 'tecnico_id', 'usuario_id',
        'numero', 'status', 'observacoes', 'entregue_em', 'devolvida_em', 'motivo_devolucao',
    ];
    protected $casts = [
        'entregue_em'  => 'datetime',
        'devolvida_em' => 'datetime',
    ];

    public function os(): BelongsTo      { return $this->belongsTo(OrdemServico::class, 'os_id'); }
    public function tecnico(): BelongsTo { return $this->belongsTo(Tecnico::class, 'tecnico_id'); }
    public function usuario(): BelongsTo { return $this->belongsTo(Usuario::class, 'usuario_id'); }
    public function itens(): HasMany     { return $this->hasMany(RequisicaoItem::class, 'requisicao_id'); }
}


class RequisicaoItem extends Model
{
    protected $table    = 'requisicao_item';
    protected $fillable = [
        'requisicao_id', 'produto_id', 'descricao', 'quantidade', 'unidade', 'status_item',
    ];
    protected $casts = [
        'quantidade' => 'float',
    ];

    public function requisicao(): BelongsTo { return $this->belongsTo(RequisicaoAlmoxarifado::class, 'requisicao_id'); }
    public function produto(): BelongsTo    { return $this->belongsTo(Produto::class, 'produto_id'); }
}
