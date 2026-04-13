<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use App\Models\Traits\HasAuditLog;
use App\Models\Casts\EncryptedString;

class Fornecedor extends Model
{
    use HasAuditLog;

    protected $table = 'fornecedor';

    protected $fillable = [
        'tipo_pessoa', 'status',
        'nome_completo', 'apelido', 'cpf', 'rg', 'sexo',
        'cnpj', 'razao_social', 'nome_fantasia', 'inscricao_estadual',
        'telefone', 'celular', 'whatsapp', 'email', 'email_fiscal',
        'cep', 'endereco', 'numero', 'bairro', 'cidade', 'estado',
        'complemento', 'ponto_referencia', 'codigo_municipio',
        'observacoes',
    ];

    protected $casts = [
        'cpf' => EncryptedString::class,
    ];

    // -------------------------------------------------------------------------
    // Relacionamentos
    // -------------------------------------------------------------------------

    public function contatos(): HasMany
    {
        return $this->hasMany(FornecedorContato::class, 'fornecedor_id');
    }

    public function enderecos(): HasMany
    {
        return $this->hasMany(FornecedorEndereco::class, 'fornecedor_id');
    }

    public function compras(): HasMany
    {
        return $this->hasMany(Compra::class, 'fornecedor_id');
    }

    public function financeiros(): HasMany
    {
        return $this->hasMany(Financeiro::class, 'fornecedor_id');
    }

    // -------------------------------------------------------------------------
    // Scopes
    // -------------------------------------------------------------------------

    public function scopeAtivos($query)
    {
        return $query->where('status', 'ativo');
    }

    // -------------------------------------------------------------------------
    // Helpers
    // -------------------------------------------------------------------------

    public function getNomeExibicaoAttribute(): string
    {
        return $this->tipo_pessoa === 'juridica'
            ? ($this->nome_fantasia ?: $this->razao_social)
            : $this->nome_completo;
    }

    public function getWhatsappPrincipalAttribute(): ?string
    {
        return $this->contatos->where('tipo', 'whatsapp')->first()?->valor;
    }

    public function possuiMovimentacao(): bool
    {
        return $this->compras()->exists() || $this->financeiros()->exists();
    }
}


class FornecedorContato extends Model
{
    protected $table = 'fornecedor_contato';

    protected $fillable = ['fornecedor_id', 'tipo', 'valor'];

    protected $casts = [
        'valor' => EncryptedString::class,
    ];

    public function fornecedor()
    {
        return $this->belongsTo(Fornecedor::class, 'fornecedor_id');
    }
}


class FornecedorEndereco extends Model
{
    protected $table = 'fornecedor_endereco';

    protected $fillable = [
        'fornecedor_id', 'cep', 'endereco', 'numero',
        'bairro', 'cidade', 'estado', 'complemento', 'codigo_municipio',
    ];

    public function fornecedor()
    {
        return $this->belongsTo(Fornecedor::class, 'fornecedor_id');
    }
}
