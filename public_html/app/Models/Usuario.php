<?php

namespace App\Models;

use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use App\Models\Traits\HasAuditLog;

class Usuario extends Authenticatable
{
    use Notifiable, HasAuditLog;

    protected $table      = 'usuario';
    protected $primaryKey = 'id';

    protected $fillable = [
        'nome_completo',
        'email',
        'senha',
        'foto',
        'status',
        'empresa_ativa_id',
        'permissao_id',
    ];

    protected $hidden = ['senha', 'remember_token'];

    protected $auditExclude = ['senha', 'remember_token', 'updated_at'];

    protected $casts = [
        'email_verified_at' => 'datetime',
    ];

    // ─── CRÍTICO: Diz ao Laravel qual coluna usar como senha ──────────────────
    // O Laravel Auth espera getAuthPassword() retornando o VALOR da senha,
    // não o nome da coluna. O nome da coluna é definido por getAuthPasswordName().

    /**
     * Retorna o nome da coluna de senha (para o AuthManager do Laravel).
     * Sobrescreve o padrão 'password'.
     */
    public function getAuthPasswordName(): string
    {
        return 'senha';
    }

    /**
     * Retorna o valor da senha para verificação pelo Auth.
     */
    public function getAuthPassword(): string
    {
        return $this->senha;
    }

    // ── Relacionamentos ──────────────────────────────────────────────────────

    public function permissao(): BelongsTo
    {
        return $this->belongsTo(Permissao::class, 'permissao_id');
    }

    public function empresaAtiva(): BelongsTo
    {
        return $this->belongsTo(Empresa::class, 'empresa_ativa_id');
    }

    public function empresas(): BelongsToMany
    {
        return $this->belongsToMany(
            Empresa::class,
            'usuario_empresa',
            'usuario_id',
            'empresa_id'
        );
    }

    public function tecnico(): \Illuminate\Database\Eloquent\Relations\HasOne
    {
        return $this->hasOne(Tecnico::class, 'usuario_id');
    }

    public function notificacoes(): HasMany
    {
        return $this->hasMany(Notificacao::class, 'usuario_id');
    }

    public function notificacoesNaoLidas(): HasMany
    {
        return $this->hasMany(Notificacao::class, 'usuario_id')
                    ->where('lida', false);
    }

    public function logs(): HasMany
    {
        return $this->hasMany(LogAtividade::class, 'usuario_id');
    }

    // ── Scopes ───────────────────────────────────────────────────────────────

    public function scopeAtivos($query)
    {
        return $query->where('status', 'ativo');
    }

    // ── Helpers ──────────────────────────────────────────────────────────────

    public function isAtivo(): bool
    {
        return $this->status === 'ativo';
    }

    public function temAcesso(string $modulo): bool
    {
        return $this->permissao?->temAcesso($modulo) ?? false;
    }

    public function podeAcessarEmpresa(int $empresaId): bool
    {
        return $this->empresas->contains('id', $empresaId);
    }

    public function getFotoUrlAttribute(): string
    {
        return $this->foto
            ? asset('storage/' . ltrim($this->foto, 'storage/'))
            : asset('images/avatar-default.png');
    }

    public function getInicialNomeAttribute(): string
    {
        $partes  = explode(' ', trim($this->nome_completo));
        $inicial = strtoupper(substr($partes[0], 0, 1));
        if (count($partes) > 1) {
            $inicial .= strtoupper(substr(end($partes), 0, 1));
        }
        return $inicial;
    }
}
