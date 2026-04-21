<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use App\Models\Traits\HasTenant;
use App\Models\Casts\EncryptedString;

// =============================================================================
// Integração WhatsApp / ZPRO
// =============================================================================

class IntegracaoWhatsapp extends Model
{
    use HasTenant;

    protected $table = 'integracao_whatsapp';

    protected $fillable = [
        'empresa_id', 'instancia', 'token', 'endpoint', 'ativo',
    ];

    protected $casts = [
        'token' => EncryptedString::class,
        'ativo' => 'boolean',
    ];

    public function empresa(): BelongsTo
    {
        return $this->belongsTo(Empresa::class, 'empresa_id');
    }

    public function scopeAtiva($query) { return $query->where('ativo', true); }
}


// =============================================================================
// Configuração SMTP
// =============================================================================

class ConfigSmtp extends Model
{
    use HasTenant;

    protected $table = 'config_smtp';

    protected $fillable = [
        'empresa_id', 'host', 'porta', 'usuario',
        'senha', 'tipo_conexao', 'nome_remetente', 'ativo',
    ];

    protected $casts = [
        'senha' => EncryptedString::class,
        'ativo' => 'boolean',
    ];

    public function empresa(): BelongsTo
    {
        return $this->belongsTo(Empresa::class, 'empresa_id');
    }

    public function scopeAtiva($query) { return $query->where('ativo', true); }

    /**
     * Retorna array de configuração pronto para uso no Mailer do Laravel.
     *
     * A senha é armazenada duplamente criptografada (encryptString pelo controller +
     * encrypt pelo cast EncryptedString). $this->senha já remove a camada externa
     * (cast decrypt), então basta um Crypt::decryptString para obter a senha bruta.
     */
    public function toMailerConfig(): array
    {
        try {
            $senha = $this->senha ? \Illuminate\Support\Facades\Crypt::decryptString($this->senha) : '';
        } catch (\Exception) {
            $senha = $this->senha ?? '';
        }

        return [
            'transport'  => 'smtp',
            'host'       => $this->host,
            'port'       => $this->porta,
            'encryption' => match ($this->tipo_conexao) {
                'ssl'               => 'ssl',
                'tls'               => 'tls',
                'sem_autenticacao'  => null,
            },
            'username'   => $this->usuario,
            'password'   => $senha,
        ];
    }
}


// =============================================================================
// Configuração Fiscal
// =============================================================================

class ConfigFiscal extends Model
{
    use HasTenant;

    protected $table = 'config_fiscal';

    protected $fillable = [
        'empresa_id',
        'certificado_pfx', 'certificado_senha', 'certificado_validade',
        'ambiente', 'regime_tributario', 'cnae',
        'codigo_municipio_nfse', 'login_prefeitura',
        'senha_prefeitura', 'token_prefeitura',
        'cfop_padrao_saida', 'cfop_padrao_entrada',
        'aliquota_iss_padrao', 'info_adicionais_padrao_nfe',
    ];

    protected $casts = [
        'certificado_pfx'    => EncryptedString::class,
        'certificado_senha'  => EncryptedString::class,
        'senha_prefeitura'   => EncryptedString::class,
        'token_prefeitura'   => EncryptedString::class,
        'certificado_validade' => 'date',
        'aliquota_iss_padrao'  => 'float',
    ];

    public function empresa(): BelongsTo
    {
        return $this->belongsTo(Empresa::class, 'empresa_id');
    }

    public function isProducao(): bool    { return $this->ambiente === 'producao'; }
    public function isHomologacao(): bool { return $this->ambiente === 'homologacao'; }

    public function certificadoVencido(): bool
    {
        return $this->certificado_validade && $this->certificado_validade->isPast();
    }

    public function certificadoVenceEm(int $dias = 30): bool
    {
        return $this->certificado_validade
            && $this->certificado_validade->diffInDays(now()) <= $dias;
    }
}


// =============================================================================
// Backup
// =============================================================================

class BackupRegistro extends Model
{
    // Sem HasTenant — backups podem ser globais
    protected $table = 'backup_registro';

    // Imutável após criação
    const UPDATED_AT = null;

    protected $fillable = [
        'empresa_id', 'arquivo', 'tamanho', 'status', 'mensagem_erro',
    ];

    public function empresa(): BelongsTo
    {
        return $this->belongsTo(Empresa::class, 'empresa_id');
    }

    public function getTamanhoFormatadoAttribute(): string
    {
        $bytes = $this->tamanho ?? 0;

        if ($bytes >= 1_073_741_824) return round($bytes / 1_073_741_824, 2) . ' GB';
        if ($bytes >= 1_048_576)     return round($bytes / 1_048_576, 2) . ' MB';
        if ($bytes >= 1_024)         return round($bytes / 1_024, 2) . ' KB';

        return $bytes . ' B';
    }
}
