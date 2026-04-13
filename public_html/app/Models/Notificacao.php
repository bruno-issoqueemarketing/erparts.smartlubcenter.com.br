<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use App\Models\Traits\HasTenant;

// =============================================================================
// Notificação (painel do sino no top-header)
// =============================================================================

class Notificacao extends Model
{
    use HasTenant;

    protected $table = 'notificacao';

    protected $fillable = [
        'empresa_id', 'usuario_id',
        'tipo', 'titulo', 'mensagem', 'link',
        'lida', 'lida_em',
    ];

    protected $casts = [
        'lida'    => 'boolean',
        'lida_em' => 'datetime',
    ];

    // -------------------------------------------------------------------------
    // Relacionamentos
    // -------------------------------------------------------------------------

    public function empresa(): BelongsTo
    {
        return $this->belongsTo(Empresa::class, 'empresa_id');
    }

    public function usuario(): BelongsTo
    {
        return $this->belongsTo(Usuario::class, 'usuario_id');
    }

    // -------------------------------------------------------------------------
    // Scopes
    // -------------------------------------------------------------------------

    public function scopeNaoLidas($query)
    {
        return $query->where('lida', false);
    }

    public function scopeLidas($query)
    {
        return $query->where('lida', true);
    }

    // -------------------------------------------------------------------------
    // Helpers
    // -------------------------------------------------------------------------

    public function marcarComoLida(): void
    {
        $this->update(['lida' => true, 'lida_em' => now()]);
    }

    /**
     * Cria e despacha uma notificação para um usuário.
     */
    public static function disparar(
        int    $empresaId,
        int    $usuarioId,
        string $tipo,
        string $titulo,
        string $mensagem = '',
        string $link      = ''
    ): self {
        return static::create([
            'empresa_id' => $empresaId,
            'usuario_id' => $usuarioId,
            'tipo'       => $tipo,
            'titulo'     => $titulo,
            'mensagem'   => $mensagem,
            'link'       => $link,
            'lida'       => false,
        ]);
    }

    /**
     * Notifica todos os usuários de uma empresa que têm acesso ao módulo relevante.
     */
    public static function dispararParaEmpresa(
        int    $empresaId,
        string $tipo,
        string $titulo,
        string $mensagem = '',
        string $link      = ''
    ): void {
        $usuarios = Usuario::whereHas('empresas', fn($q) => $q->where('empresa.id', $empresaId))
            ->where('status', 'ativo')
            ->pluck('id');

        foreach ($usuarios as $usuarioId) {
            static::disparar($empresaId, $usuarioId, $tipo, $titulo, $mensagem, $link);
        }
    }
}


// =============================================================================
// Log de Atividade (auditoria)
// =============================================================================

class LogAtividade extends Model
{
    // Sem HasTenant — logs são globais e nunca filtrados por empresa
    protected $table = 'log_atividade';

    // Apenas created_at; sem updated_at no log (imutável)
    const UPDATED_AT = null;

    protected $fillable = [
        'usuario_id', 'empresa_id',
        'acao', 'modulo', 'tabela', 'registro_id',
        'dados_antes', 'dados_depois',
        'ip', 'user_agent',
    ];

    protected $casts = [
        'dados_antes'  => 'array',
        'dados_depois' => 'array',
    ];

    public function usuario(): BelongsTo
    {
        return $this->belongsTo(Usuario::class, 'usuario_id');
    }

    public function empresa(): BelongsTo
    {
        return $this->belongsTo(Empresa::class, 'empresa_id');
    }

    // Convenience: remove TenantScope se herdado indiretamente
    public static function withoutTenantScope(): \Illuminate\Database\Eloquent\Builder
    {
        return static::query();
    }

    // -------------------------------------------------------------------------
    // Scopes
    // -------------------------------------------------------------------------

    public function scopePorUsuario($query, int $usuarioId)
    {
        return $query->where('usuario_id', $usuarioId);
    }

    public function scopePorEmpresa($query, int $empresaId)
    {
        return $query->where('empresa_id', $empresaId);
    }

    public function scopePorTabela($query, string $tabela)
    {
        return $query->where('tabela', $tabela);
    }

    public function scopePorPeriodo($query, string $inicio, string $fim)
    {
        return $query->whereBetween('created_at', [
            $inicio . ' 00:00:00',
            $fim    . ' 23:59:59',
        ]);
    }
}
