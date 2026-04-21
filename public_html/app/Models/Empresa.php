<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use App\Models\Traits\HasAuditLog;

class Empresa extends Model
{
    protected $table = 'empresa';

    use HasAuditLog;

    protected $fillable = [
        'razao_social', 'nome_fantasia', 'cnpj',
        'inscricao_estadual', 'inscricao_municipal', 'codigo_municipio',
        'cep', 'rua', 'numero', 'bairro', 'cidade', 'estado', 'complemento',
        'telefone', 'whatsapp', 'email', 'email_fiscal',
        'status', 'empresa_padrao', 'link_avaliacao_google',
        'config_emailos_msgrodape', 'config_emailnfe_msgrodape',
        'config_emailnfse_msgrodape', 'config_emailboleto_msgrodape',
        'envio_email_abertura_os', 'envio_email_emissao_nfe',
        'envio_email_emissao_nfse', 'envio_email_emissao_boleto',
        'envio_whatsapp_orcamento', 'envio_whatsapp_veiculo_pronto',
        'envio_whatsapp_nfe', 'repasse_taxa_pdv', 'repasse_taxa_os',
        'certificado_digital_tipo', 'certificado_digital_path',
        'certificado_digital_senha', 'certificado_digital_nome',
        'certificado_digital_validade', 'certificado_digital_notificado_30',
        'radar_ultimo_nsu',
    ];

    protected $hidden = [
        'certificado_digital_senha',
    ];

    protected $casts = [
        'empresa_padrao'                    => 'boolean',
        'envio_email_abertura_os'           => 'boolean',
        'envio_email_emissao_nfe'           => 'boolean',
        'envio_email_emissao_nfse'          => 'boolean',
        'envio_email_emissao_boleto'        => 'boolean',
        'envio_whatsapp_orcamento'          => 'boolean',
        'envio_whatsapp_veiculo_pronto'     => 'boolean',
        'envio_whatsapp_nfe'                => 'boolean',
        'repasse_taxa_pdv'                  => 'boolean',
        'repasse_taxa_os'                   => 'boolean',
        'certificado_digital_validade'      => 'date',
        'certificado_digital_notificado_30' => 'boolean',
    ];

    // -------------------------------------------------------------------------
    // Relacionamentos
    // -------------------------------------------------------------------------

    public function imagens(): HasMany
    {
        return $this->hasMany(EmpresaImagem::class, 'empresa_id');
    }

    public function logo()
    {
        return $this->hasOne(EmpresaImagem::class, 'empresa_id')
                    ->where('tipo', 'logo');
    }

    public function usuarios(): BelongsToMany
    {
        return $this->belongsToMany(Usuario::class, 'usuario_empresa', 'empresa_id', 'usuario_id');
    }

    public function tecnicos(): HasMany
    {
        return $this->hasMany(Tecnico::class, 'empresa_id');
    }

    public function estoques(): HasMany
    {
        return $this->hasMany(Estoque::class, 'empresa_id');
    }

    public function ordensServico(): HasMany
    {
        return $this->hasMany(OrdemServico::class, 'empresa_id');
    }

    public function pdvs(): HasMany
    {
        return $this->hasMany(Pdv::class, 'empresa_id');
    }

    public function financeiros(): HasMany
    {
        return $this->hasMany(Financeiro::class, 'empresa_id');
    }

    public function integracaoWhatsapp(): \Illuminate\Database\Eloquent\Relations\HasOne
    {
        return $this->hasOne(IntegracaoWhatsapp::class, 'empresa_id');
    }

    public function configSmtp(): \Illuminate\Database\Eloquent\Relations\HasOne
    {
        return $this->hasOne(ConfigSmtp::class, 'empresa_id');
    }

    public function configFiscal(): \Illuminate\Database\Eloquent\Relations\HasOne
    {
        return $this->hasOne(ConfigFiscal::class, 'empresa_id');
    }

    // -------------------------------------------------------------------------
    // Scopes
    // -------------------------------------------------------------------------

    public function scopeAtivas($query)
    {
        return $query->where('status', 'ativo');
    }

    // -------------------------------------------------------------------------
    // Helpers
    // -------------------------------------------------------------------------

    public function getLogoUrlAttribute(): ?string
    {
        return $this->logo?->url;
    }
}
