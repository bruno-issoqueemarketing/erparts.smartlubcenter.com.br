<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use App\Models\Traits\HasAuditLog;
use App\Models\Casts\EncryptedString;
use App\Models\Casts\MoneyCast;

/**
 * Model Cliente
 *
 * Dados compartilhados entre todas as empresas.
 * NÃO usa HasTenant — qualquer empresa pode acessar qualquer cliente.
 * O isolamento ocorre nos dados operacionais (OS, PDV, financeiro).
 *
 * CPF é criptografado no banco via EncryptedString cast.
 * Para busca por CPF, use o scope buscarPorCpf().
 */
class Cliente extends Model
{
    use HasAuditLog;

    protected $table = 'cliente';

    protected $auditExclude = ['updated_at'];

    protected $fillable = [
        'tipo_pessoa', 'status',
        'nome_completo', 'apelido', 'cpf', 'rg', 'sexo', 'data_nascimento',
        'cnpj', 'razao_social', 'nome_fantasia', 'inscricao_estadual', 'codigo_municipio',
        'tabela_preco_id',
        'restricao', 'emissao_nota_automatica', 'iss_retido',
        'consumidor_final', 'produtor_rural',
        'saldo_cashback', 'saldo_vale_credito',
        'observacoes',
    ];

    protected $casts = [
        'cpf' => 'string',
        'data_nascimento'         => 'date',
        'emissao_nota_automatica' => 'boolean',
        'iss_retido'              => 'boolean',
        'consumidor_final'        => 'boolean',
        'produtor_rural'          => 'boolean',
        'saldo_cashback'          => MoneyCast::class,
        'saldo_vale_credito'      => MoneyCast::class,
    ];

    // -------------------------------------------------------------------------
    // Relacionamentos
    // -------------------------------------------------------------------------

    public function contatos(): HasMany
    {
        return $this->hasMany(ClienteContato::class, 'cliente_id');
    }

    public function whatsapps()
    {
        return $this->hasMany(ClienteContato::class, 'cliente_id')
                    ->where('tipo', 'whatsapp');
    }

    public function emails()
    {
        return $this->hasMany(ClienteContato::class, 'cliente_id')
                    ->whereIn('tipo', ['email', 'email_fiscal']);
    }

    public function enderecos(): HasMany
    {
        return $this->hasMany(ClienteEndereco::class, 'cliente_id');
    }

    public function enderecoPrincipal()
    {
        return $this->hasOne(ClienteEndereco::class, 'cliente_id')
                    ->where('principal', true);
    }

    public function veiculos(): HasMany
    {
        return $this->hasMany(Veiculo::class, 'cliente_id');
    }

    public function tabelaPreco(): BelongsTo
    {
        return $this->belongsTo(TabelaPreco::class, 'tabela_preco_id');
    }

    public function ordensServico(): HasMany
    {
        return $this->hasMany(OrdemServico::class, 'cliente_id');
    }

    public function pdvs(): HasMany
    {
        return $this->hasMany(Pdv::class, 'cliente_id');
    }

    public function financeiros(): HasMany
    {
        return $this->hasMany(Financeiro::class, 'cliente_id');
    }

    public function cashbackMovimentacoes(): HasMany
    {
        return $this->hasMany(CashbackMovimentacao::class, 'cliente_id');
    }

    public function agendamentos(): HasMany
    {
        return $this->hasMany(Agendamento::class, 'cliente_id');
    }

    // -------------------------------------------------------------------------
    // Scopes
    // -------------------------------------------------------------------------

    public function scopeAtivos($query)
    {
        return $query->where('status', 'ativo');
    }

    public function scopePessoaFisica($query)
    {
        return $query->where('tipo_pessoa', 'fisica');
    }

    public function scopePessoaJuridica($query)
    {
        return $query->where('tipo_pessoa', 'juridica');
    }

    /**
     * Busca por CPF — necessário descriptografar na aplicação.
     * Evitar em grandes volumes; preferir busca por nome ou telefone.
     */
    public function scopeBuscarPorCpf($query, string $cpf)
    {
        $cpfLimpo     = preg_replace('/\D/', '', $cpf);
        $cpfCriptografado = encrypt($cpfLimpo);

        return $query->where('cpf', $cpfCriptografado);
    }

    public function scopeAniversariantes($query, string $periodo = 'hoje')
    {
        return match ($periodo) {
            'hoje'   => $query->whereRaw('DAY(data_nascimento) = DAY(NOW()) AND MONTH(data_nascimento) = MONTH(NOW())'),
            'semana' => $query->whereRaw('WEEK(data_nascimento) = WEEK(NOW())'),
            'mes'    => $query->whereRaw('MONTH(data_nascimento) = MONTH(NOW())'),
            default  => $query,
        };
    }

    // -------------------------------------------------------------------------
    // Helpers / Accessors
    // -------------------------------------------------------------------------

    public function getNomeExibicaoAttribute(): string
    {
        return $this->tipo_pessoa === 'juridica'
            ? ($this->nome_fantasia ?: $this->razao_social)
            : $this->nome_completo;
    }

    public function getDocumentoAttribute(): ?string
    {
        return $this->tipo_pessoa === 'juridica' ? $this->cnpj : $this->cpf;
    }

    public function getWhatsappPrincipalAttribute(): ?string
    {
        return $this->contatos
            ->where('tipo', 'whatsapp')
            ->first()
            ?->valor;
    }

    public function getEmailPrincipalAttribute(): ?string
    {
        return $this->contatos
            ->whereIn('tipo', ['email'])
            ->first()
            ?->valor;
    }

    public function possuiMovimentacao(): bool
    {
        return $this->ordensServico()->exists()
            || $this->pdvs()->exists()
            || $this->financeiros()->exists();
    }
}
