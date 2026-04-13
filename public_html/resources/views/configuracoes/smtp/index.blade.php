@extends('layouts.app')
@section('title', 'Configuração de E-mail SMTP')

@pushOnce('styles')
<style>
.smtp-card{background:#fff;border:1px solid #e5e7eb;border-radius:14px;overflow:hidden;transition:box-shadow .15s;}
.smtp-card:hover{box-shadow:0 4px 16px rgba(0,0,0,.07);}
.smtp-card__header{padding:16px 20px;border-bottom:1px solid #f1f5f9;display:flex;align-items:center;gap:14px;}
.smtp-card__body{padding:20px;}
.smtp-card__footer{padding:12px 20px;border-top:1px solid #f9fafb;background:#fafafa;display:flex;align-items:center;justify-content:space-between;gap:8px;flex-wrap:wrap;}
.toggle-sw{position:relative;width:44px;height:24px;flex-shrink:0;}
.toggle-sw input{opacity:0;width:0;height:0;}
.toggle-sw .slider{position:absolute;inset:0;background:#d1d5db;border-radius:24px;transition:.2s;cursor:pointer;}
.toggle-sw .slider::before{content:'';position:absolute;height:18px;width:18px;left:3px;bottom:3px;background:#fff;border-radius:50%;transition:.2s;box-shadow:0 1px 3px rgba(0,0,0,.2);}
.toggle-sw input:checked + .slider{background:#e63946;}
.toggle-sw input:checked + .slider::before{transform:translateX(20px);}
.preset-btn{padding:6px 12px;border-radius:8px;border:1px solid #e5e7eb;background:#fff;font-size:.75rem;cursor:pointer;transition:all .12s;display:flex;align-items:center;gap:6px;color:#374151;}
.preset-btn:hover{border-color:#e63946;color:#e63946;background:#fff5f5;}
.preset-btn img{width:16px;height:16px;object-fit:contain;}
.info-row{display:flex;gap:8px;align-items:center;font-size:.8rem;color:#374151;padding:6px 0;border-bottom:1px solid #f9fafb;}
.info-row:last-child{border-bottom:none;}
.info-row .label{color:#9ca3af;min-width:110px;}
.port-badge{display:inline-block;padding:1px 8px;border-radius:6px;font-size:.72rem;font-family:'DM Mono',monospace;font-weight:600;}
.port-ssl{background:#fef3c7;color:#92400e;}
.port-tls{background:#dbeafe;color:#1e3a8a;}
.port-plain{background:#f1f5f9;color:#6b7280;}
.step-num{width:22px;height:22px;border-radius:50%;background:#e63946;color:#fff;font-size:.65rem;font-weight:700;display:flex;align-items:center;justify-content:center;flex-shrink:0;}
.code-inline{background:#f1f5f9;padding:1px 5px;border-radius:4px;font-family:'DM Mono',monospace;font-size:.73rem;}
</style>
@endPushOnce

@section('content')

<div class="page-header">
    <div>
        <h1 class="page-title">Configuração de E-mail SMTP</h1>
        <p class="page-subtitle">Configure o servidor de e-mail de cada empresa para envio automático de notas fiscais, cobranças e notificações</p>
    </div>
</div>

<div style="display:grid;grid-template-columns:1fr 360px;gap:24px;align-items:start;">

    {{-- Coluna principal: cards por empresa --}}
    <div style="display:flex;flex-direction:column;gap:20px;">

        @foreach($empresas as $empresa)
        @php $config = $configs[$empresa->id] ?? null; @endphp

        <div class="smtp-card">
            <div class="smtp-card__header">
                <div style="width:42px;height:42px;border-radius:10px;background:#fff0f0;display:flex;align-items:center;justify-content:center;flex-shrink:0;">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="#e63946" stroke-width="2">
                        <path d="M4 4h16c1.1 0 2 .9 2 2v12c0 1.1-.9 2-2 2H4c-1.1 0-2-.9-2-2V6c0-1.1.9-2 2-2z"/>
                        <polyline points="22,6 12,13 2,6"/>
                    </svg>
                </div>
                <div style="flex:1;min-width:0;">
                    <div style="font-weight:600;font-size:.92rem;">{{ $empresa->nome_fantasia ?? $empresa->razao_social }}</div>
                    @if($empresa->cnpj)
                        <div style="font-size:.75rem;color:#9ca3af;font-family:'DM Mono',monospace;">{{ $empresa->cnpj }}</div>
                    @endif
                </div>

                {{-- Status --}}
                @if($config?->ativo)
                    <span style="display:flex;align-items:center;gap:5px;font-size:.73rem;font-weight:600;color:#059669;background:#f0fdf4;padding:3px 10px;border-radius:20px;">
                        <span style="width:7px;height:7px;border-radius:50%;background:#10b981;"></span>
                        Ativo
                    </span>
                @elseif($config)
                    <span style="display:flex;align-items:center;gap:5px;font-size:.73rem;font-weight:600;color:#6b7280;background:#f1f5f9;padding:3px 10px;border-radius:20px;">
                        <span style="width:7px;height:7px;border-radius:50%;background:#d1d5db;"></span>
                        Inativo
                    </span>
                @else
                    <span style="font-size:.73rem;color:#d1d5db;font-style:italic;">Não configurado</span>
                @endif

                {{-- Toggle ativo --}}
                <label class="toggle-sw" title="{{ $config?->ativo ? 'Desativar' : 'Ativar' }}">
                    <input type="checkbox" id="smtp-ativo-toggle-{{ $empresa->id }}"
                           {{ $config?->ativo ? 'checked' : '' }}>
                    <span class="slider"></span>
                </label>
            </div>

            <div class="smtp-card__body">

                {{-- Presets de provedores --}}
                <div style="margin-bottom:18px;">
                    <p style="font-size:.72rem;font-weight:600;color:#9ca3af;text-transform:uppercase;letter-spacing:.06em;margin-bottom:8px;">Presets de provedores</p>
                    <div style="display:flex;gap:8px;flex-wrap:wrap;">
                        <button class="preset-btn" onclick="aplicarPreset({{ $empresa->id }}, 'gmail')">
                            <svg width="14" height="14" viewBox="0 0 24 24" fill="#EA4335"><path d="M20 4H4c-1.1 0-2 .9-2 2v12c0 1.1.9 2 2 2h16c1.1 0 2-.9 2-2V6c0-1.1-.9-2-2-2zm0 4l-8 5-8-5V6l8 5 8-5v2z"/></svg>
                            Gmail
                        </button>
                        <button class="preset-btn" onclick="aplicarPreset({{ $empresa->id }}, 'outlook')">
                            <svg width="14" height="14" viewBox="0 0 24 24" fill="#0078D4"><path d="M7 4h10a3 3 0 013 3v10a3 3 0 01-3 3H7a3 3 0 01-3-3V7a3 3 0 013-3z"/><path fill="#fff" d="M5 8l7 4.5L19 8v1.5L12 14 5 9.5V8z"/></svg>
                            Outlook/Hotmail
                        </button>
                        <button class="preset-btn" onclick="aplicarPreset({{ $empresa->id }}, 'yahoo')">
                            <svg width="14" height="14" viewBox="0 0 24 24" fill="#720E9E"><path d="M12 12L4 4h4l4 5 4-5h4l-8 8v8h-2v-8z"/></svg>
                            Yahoo
                        </button>
                        <button class="preset-btn" onclick="aplicarPreset({{ $empresa->id }}, 'zoho')">
                            <svg width="14" height="14" viewBox="0 0 24 24" fill="#E42527"><rect x="2" y="6" width="20" height="12" rx="2"/></svg>
                            Zoho Mail
                        </button>
                        <button class="preset-btn" onclick="aplicarPreset({{ $empresa->id }}, 'sendgrid')">
                            <svg width="14" height="14" viewBox="0 0 24 24" fill="#1A82E2"><circle cx="12" cy="12" r="10"/></svg>
                            SendGrid
                        </button>
                        <button class="preset-btn" onclick="aplicarPreset({{ $empresa->id }}, 'hostinger')">
                            <svg width="14" height="14" viewBox="0 0 24 24" fill="#673DE6"><path d="M12 2L2 7l10 5 10-5-10-5zM2 17l10 5 10-5M2 12l10 5 10-5"/></svg>
                            Hostinger/cPanel
                        </button>
                    </div>
                </div>

                <form id="form-smtp-{{ $empresa->id }}" onsubmit="salvarSmtp(event, {{ $empresa->id }})">
                    @csrf
                    <div style="display:grid;grid-template-columns:1fr 1fr 140px;gap:14px;">

                        <div class="form-group" style="grid-column:1/3;">
                            <label class="form-label required">Servidor SMTP (Host)</label>
                            <input type="text" name="host" id="smtp-host-{{ $empresa->id }}" class="form-control"
                                   placeholder="smtp.gmail.com"
                                   value="{{ $config?->host ?? '' }}" required>
                        </div>

                        <div class="form-group">
                            <label class="form-label required">Porta</label>
                            <input type="number" name="porta" id="smtp-porta-{{ $empresa->id }}" class="form-control"
                                   placeholder="587" min="1" max="65535"
                                   value="{{ $config?->porta ?? 587 }}" required
                                   onchange="sugerirConexao({{ $empresa->id }}, this.value)">
                        </div>

                        <div class="form-group" style="grid-column:1/3;">
                            <label class="form-label required">Usuário (E-mail remetente)</label>
                            <input type="email" name="usuario" id="smtp-usuario-{{ $empresa->id }}" class="form-control"
                                   placeholder="noreply@suaempresa.com.br"
                                   value="{{ $config?->usuario ?? '' }}" required>
                        </div>

                        <div class="form-group">
                            <label class="form-label required">Tipo de Conexão</label>
                            <select name="tipo_conexao" id="smtp-tipo-{{ $empresa->id }}" class="form-control">
                                <option value="tls" {{ ($config?->tipo_conexao ?? 'tls') === 'tls' ? 'selected' : '' }}>TLS</option>
                                <option value="ssl" {{ ($config?->tipo_conexao) === 'ssl' ? 'selected' : '' }}>SSL</option>
                                <option value="sem_autenticacao" {{ ($config?->tipo_conexao) === 'sem_autenticacao' ? 'selected' : '' }}>Sem autenticação</option>
                            </select>
                        </div>

                        <div class="form-group" style="grid-column:1/-1;">
                            <label class="form-label required">Senha</label>
                            <div style="position:relative;">
                                <input type="password" name="senha" id="smtp-senha-{{ $empresa->id }}" class="form-control"
                                       placeholder="{{ $config?->senha ? 'Deixe em branco para manter a senha atual' : 'Senha do e-mail ou senha de app' }}"
                                       data-preenchido="{{ $config?->senha ? '1' : '0' }}"
                                       value="{{ $config?->senha ? '••••••••' : '' }}"
                                       onfocus="if(this.dataset.preenchido==='1'){this.value='';this.dataset.preenchido='0';}"
                                       style="padding-right:42px;">
                                <button type="button" onclick="toggleSenhaSmtp('smtp-senha-{{ $empresa->id }}')"
                                        style="position:absolute;right:10px;top:50%;transform:translateY(-50%);background:none;border:none;cursor:pointer;color:#9ca3af;padding:2px;">
                                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>
                                </button>
                            </div>
                            @if($config?->senha)
                                <span style="font-size:.71rem;color:#9ca3af;">Senha salva. Clique no campo para alterar.</span>
                            @else
                                <span style="font-size:.71rem;color:#9ca3af;">Para Gmail: use uma <strong>senha de app</strong> de 16 caracteres (não a senha normal da conta).</span>
                            @endif
                        </div>

                        <div class="form-group" style="grid-column:1/-1;">
                            <label class="form-label required">Nome do Remetente</label>
                            <input type="text" name="nome_remetente" id="smtp-nome-{{ $empresa->id }}" class="form-control"
                                   placeholder="{{ $empresa->nome_fantasia ?? $empresa->razao_social }}"
                                   value="{{ $config?->nome_remetente ?? ($empresa->nome_fantasia ?? $empresa->razao_social) }}" required>
                            <span style="font-size:.71rem;color:#9ca3af;">Este nome aparecerá como remetente nos e-mails enviados</span>
                        </div>

                        {{-- Resumo da configuração atual --}}
                        @if($config)
                        <div style="grid-column:1/-1;background:#f9fafb;border-radius:10px;padding:12px 14px;">
                            <p style="font-size:.72rem;font-weight:700;text-transform:uppercase;letter-spacing:.05em;color:#9ca3af;margin-bottom:8px;">Configuração atual</p>
                            <div class="info-row">
                                <span class="label">Servidor:</span>
                                <span style="font-family:'DM Mono',monospace;">{{ $config->host ?? '—' }}</span>
                            </div>
                            <div class="info-row">
                                <span class="label">Porta:</span>
                                @php
                                    $portaClass = match($config->tipo_conexao) {
                                        'ssl' => 'port-ssl',
                                        'tls' => 'port-tls',
                                        default => 'port-plain'
                                    };
                                @endphp
                                <span class="port-badge {{ $portaClass }}">
                                    {{ $config->porta }} {{ strtoupper($config->tipo_conexao) }}
                                </span>
                            </div>
                            <div class="info-row">
                                <span class="label">Remetente:</span>
                                <span>{{ $config->nome_remetente }} &lt;{{ $config->usuario }}&gt;</span>
                            </div>
                            <div class="info-row">
                                <span class="label">Status:</span>
                                <span style="color:{{ $config->ativo ? '#10b981' : '#ef4444' }};font-weight:500;">
                                    {{ $config->ativo ? '✅ Ativo' : '⏸ Inativo' }}
                                </span>
                            </div>
                        </div>
                        @endif

                    </div>
                </form>
            </div>

            <div class="smtp-card__footer">
                <div style="display:flex;gap:8px;flex-wrap:wrap;">
                    <button class="btn btn--primary btn--sm" onclick="salvarSmtp(event, {{ $empresa->id }})">
                        <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><polyline points="20 6 9 17 4 12"/></svg>
                        Salvar
                    </button>
                    <button class="btn btn--secondary btn--sm" onclick="abrirTesteSmtp({{ $empresa->id }}, '{{ addslashes($empresa->nome_fantasia ?? $empresa->razao_social) }}')">
                        <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="22" y1="2" x2="11" y2="13"/><polygon points="22 2 15 22 11 13 2 9 22 2"/></svg>
                        Testar Envio
                    </button>
                </div>
                @if($config)
                    <span style="font-size:.72rem;color:#9ca3af;">
                        Atualizado: {{ $config->updated_at?->format('d/m/Y H:i') }}
                    </span>
                @endif
            </div>
        </div>
        @endforeach

    </div>

    {{-- Coluna lateral: guia e dicas --}}
    <div style="display:flex;flex-direction:column;gap:16px;position:sticky;top:90px;">

        {{-- Portas mais comuns --}}
        <div class="card" style="padding:16px 18px;">
            <p style="font-size:.78rem;font-weight:700;color:#374151;margin-bottom:12px;">🔌 Portas SMTP comuns</p>
            <div style="display:flex;flex-direction:column;gap:8px;">
                @foreach([
                    ['porta' => '587', 'tipo' => 'TLS', 'desc' => 'Recomendado para a maioria', 'class' => 'port-tls'],
                    ['porta' => '465', 'tipo' => 'SSL', 'desc' => 'SSL implícito (legado)', 'class' => 'port-ssl'],
                    ['porta' => '25',  'tipo' => 'Sem auth', 'desc' => 'Servidores locais/VPS', 'class' => 'port-plain'],
                    ['porta' => '2525','tipo' => 'TLS', 'desc' => 'Alternativo (Mailgun, etc)', 'class' => 'port-tls'],
                ] as $p)
                <div style="display:flex;align-items:center;gap:8px;">
                    <span class="port-badge {{ $p['class'] }}" style="min-width:36px;text-align:center;">{{ $p['porta'] }}</span>
                    <div>
                        <span style="font-size:.78rem;font-weight:500;color:#374151;">{{ $p['tipo'] }}</span>
                        <span style="font-size:.72rem;color:#9ca3af;display:block;">{{ $p['desc'] }}</span>
                    </div>
                </div>
                @endforeach
            </div>
        </div>

        {{-- Gmail: senha de app --}}
        <div style="background:rgba(234,67,53,.06);border:1px solid rgba(234,67,53,.2);border-radius:10px;padding:14px 16px;">
            <p style="font-size:.78rem;font-weight:600;color:#c0392b;margin-bottom:8px;">
                <svg width="14" height="14" viewBox="0 0 24 24" fill="#EA4335" style="vertical-align:middle;margin-right:4px;"><path d="M20 4H4c-1.1 0-2 .9-2 2v12c0 1.1.9 2 2 2h16c1.1 0 2-.9 2-2V6c0-1.1-.9-2-2-2zm0 4l-8 5-8-5V6l8 5 8-5v2z"/></svg>
                Gmail: Senha de App obrigatória
            </p>
            <ol style="font-size:.75rem;color:#374151;line-height:2;padding-left:14px;margin:0;">
                <li>Acesse <strong>myaccount.google.com</strong></li>
                <li>Segurança → Verificação em 2 etapas (ativar)</li>
                <li>Segurança → <strong>Senhas de app</strong></li>
                <li>Crie uma senha para "ERParts"</li>
                <li>Use a senha de 16 caracteres gerada</li>
            </ol>
        </div>

        {{-- Configurações de envio --}}
        <div style="background:rgba(59,130,246,.05);border:1px solid rgba(59,130,246,.15);border-radius:10px;padding:14px 16px;">
            <p style="font-size:.78rem;font-weight:600;color:#1e3a8a;margin-bottom:8px;">📧 O que é enviado por e-mail</p>
            <ul style="font-size:.75rem;color:#374151;line-height:2;padding-left:14px;margin:0;">
                <li>Abertura de Ordem de Serviço</li>
                <li>NF-e (PDF + XML em anexo)</li>
                <li>NFS-e (PDF + XML em anexo)</li>
                <li>Boletos (PDF em anexo)</li>
                <li>Cobranças em aberto</li>
                <li>Orçamentos para aprovação</li>
            </ul>
            <p style="font-size:.72rem;color:#6b7280;margin-top:8px;">
                Ative/desative em
                <a href="{{ route('config.empresas') }}" style="color:#e63946;">Configurações → Empresas</a>
            </p>
        </div>

        {{-- Passo a passo --}}
        <div class="card" style="padding:16px 18px;">
            <p style="font-size:.78rem;font-weight:700;color:#374151;margin-bottom:12px;">📋 Como configurar</p>
            <div style="display:flex;flex-direction:column;gap:10px;">
                @foreach([
                    'Escolha um preset de provedor ou preencha manualmente',
                    'Informe o usuário (e-mail) e a senha do remetente',
                    'Clique em <strong>Salvar</strong>',
                    'Clique em <strong>Testar Envio</strong> para confirmar',
                    'Ative o toggle no canto superior do card',
                ] as $i => $passo)
                <div style="display:flex;gap:8px;align-items:flex-start;">
                    <div class="step-num">{{ $i + 1 }}</div>
                    <div style="font-size:.78rem;color:#374151;line-height:1.5;">{!! $passo !!}</div>
                </div>
                @endforeach
            </div>
        </div>

    </div>
</div>

{{-- Modal Teste de Envio --}}
<div id="modal-teste-smtp"
     style="display:none;position:fixed;inset:0;background:rgba(0,0,0,.5);z-index:900;align-items:center;justify-content:center;">
    <div style="background:#fff;border-radius:16px;width:480px;max-width:96vw;box-shadow:0 24px 64px rgba(0,0,0,.2);">
        <div style="display:flex;align-items:center;justify-content:space-between;padding:18px 22px;border-bottom:1px solid #e5e7eb;">
            <div>
                <h3 style="font-size:1rem;font-weight:600;">Testar Envio de E-mail</h3>
                <p id="teste-smtp-empresa-nome" style="font-size:.78rem;color:#9ca3af;"></p>
            </div>
            <button onclick="fecharTesteSmtp()" style="padding:4px;border-radius:6px;color:#9ca3af;">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M18 6L6 18M6 6l12 12"/></svg>
            </button>
        </div>
        <div style="padding:22px;">
            <input type="hidden" id="teste-smtp-empresa-id">

            <div class="form-group" style="margin-bottom:16px;">
                <label class="form-label required">E-mail de destino</label>
                <input type="email" id="teste-smtp-email" class="form-control"
                       placeholder="seuemail@exemplo.com">
                <span style="font-size:.72rem;color:#9ca3af;">O ERParts enviará um e-mail de teste para este endereço</span>
            </div>

            <div id="resultado-smtp" style="display:none;margin-bottom:16px;"></div>

            <div style="display:flex;gap:8px;justify-content:flex-end;">
                <button class="btn btn--secondary" onclick="fecharTesteSmtp()">Cancelar</button>
                <button class="btn btn--primary" id="btn-enviar-smtp" onclick="enviarTesteSmtp()">
                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="22" y1="2" x2="11" y2="13"/><polygon points="22 2 15 22 11 13 2 9 22 2"/></svg>
                    Enviar Teste
                </button>
            </div>
        </div>
    </div>
</div>

@pushOnce('scripts')
<script>
// ── Presets de provedores ─────────────────────────────────────
const _SMTP_PRESETS = {
    gmail:      { host: 'smtp.gmail.com',       porta: 587, tipo: 'tls' },
    outlook:    { host: 'smtp.office365.com',   porta: 587, tipo: 'tls' },
    yahoo:      { host: 'smtp.mail.yahoo.com',  porta: 587, tipo: 'tls' },
    zoho:       { host: 'smtp.zoho.com',         porta: 587, tipo: 'tls' },
    sendgrid:   { host: 'smtp.sendgrid.net',    porta: 587, tipo: 'tls' },
    hostinger:  { host: 'smtp.hostinger.com',   porta: 465, tipo: 'ssl' },
};

function aplicarPreset(empresaId, provedor) {
    const p = _SMTP_PRESETS[provedor];
    if (!p) return;
    document.getElementById(`smtp-host-${empresaId}`).value  = p.host;
    document.getElementById(`smtp-porta-${empresaId}`).value = p.porta;
    document.getElementById(`smtp-tipo-${empresaId}`).value  = p.tipo;

    // Feedback visual
    const host = document.getElementById(`smtp-host-${empresaId}`);
    host.style.borderColor = '#e63946';
    setTimeout(() => host.style.borderColor = '', 1200);
}

// ── Sugestão automática de tipo por porta ─────────────────────
function sugerirConexao(empresaId, porta) {
    const tipo = document.getElementById(`smtp-tipo-${empresaId}`);
    if (porta == 465) tipo.value = 'ssl';
    else if (porta == 25) tipo.value = 'sem_autenticacao';
    else tipo.value = 'tls';
}

// ── Toggle visibilidade senha ─────────────────────────────────
function toggleSenhaSmtp(inputId) {
    const input = document.getElementById(inputId);
    input.type  = input.type === 'password' ? 'text' : 'password';
}

// ── Salvar SMTP ───────────────────────────────────────────────
async function salvarSmtp(event, empresaId) {
    if (event) event.preventDefault();

    const form  = document.getElementById(`form-smtp-${empresaId}`);
    const fd    = new FormData(form);
    const ativo = document.getElementById(`smtp-ativo-toggle-${empresaId}`).checked;

    const payload = {
        empresa_id:     empresaId,
        host:           fd.get('host'),
        porta:          fd.get('porta'),
        usuario:        fd.get('usuario'),
        senha:          fd.get('senha'),
        tipo_conexao:   fd.get('tipo_conexao'),
        nome_remetente: fd.get('nome_remetente'),
        ativo:          ativo ? '1' : '0',
    };

    const { ok, data } = await ajax('/configuracoes/smtp', {
        method: 'POST',
        body: payload,
    });

    if (ok) {
        alerta('success', data.mensagem ?? 'Configuração SMTP salva!');
        setTimeout(() => location.reload(), 1800);
    } else {
        const erros = data.erros ?? data.errors ?? {};
        alerta('error', Object.values(erros).flat().join('\n') || data.mensagem || 'Erro ao salvar.');
    }
}

// ── Modal Teste ───────────────────────────────────────────────
function abrirTesteSmtp(empresaId, nomeEmpresa) {
    document.getElementById('teste-smtp-empresa-id').value      = empresaId;
    document.getElementById('teste-smtp-empresa-nome').textContent = nomeEmpresa;
    document.getElementById('teste-smtp-email').value           = '';
    document.getElementById('resultado-smtp').style.display     = 'none';
    document.getElementById('modal-teste-smtp').style.display   = 'flex';
    setTimeout(() => document.getElementById('teste-smtp-email').focus(), 100);
}

function fecharTesteSmtp() {
    document.getElementById('modal-teste-smtp').style.display = 'none';
}

async function enviarTesteSmtp() {
    const empresaId = document.getElementById('teste-smtp-empresa-id').value;
    const email     = document.getElementById('teste-smtp-email').value;
    const resultado = document.getElementById('resultado-smtp');
    const btn       = document.getElementById('btn-enviar-smtp');

    if (!email) { alerta('warning', 'Informe o e-mail de destino.'); return; }

    btn.disabled    = true;
    btn.textContent = 'Enviando...';

    const { ok, data } = await ajax('/configuracoes/smtp/testar', {
        method: 'POST',
        body: { empresa_id: empresaId, email_destino: email },
    });

    btn.disabled  = false;
    btn.innerHTML = '<svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="22" y1="2" x2="11" y2="13"/><polygon points="22 2 15 22 11 13 2 9 22 2"/></svg> Enviar Teste';

    resultado.style.display = 'block';
    if (ok) {
        resultado.innerHTML = `<div style="background:#f0fdf4;border:1px solid #86efac;border-radius:8px;padding:12px 14px;font-size:.83rem;color:#166534;display:flex;align-items:flex-start;gap:8px;">
            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" style="flex-shrink:0;margin-top:1px;"><polyline points="20 6 9 17 4 12"/></svg>
            <div>
                <strong>E-mail enviado!</strong><br>
                <span style="font-size:.78rem;opacity:.8;">${data.mensagem ?? 'Verifique sua caixa de entrada (e spam).'}</span>
            </div>
        </div>`;
    } else {
        resultado.innerHTML = `<div style="background:#fef2f2;border:1px solid #fca5a5;border-radius:8px;padding:12px 14px;font-size:.83rem;color:#991b1b;display:flex;align-items:flex-start;gap:8px;">
            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" style="flex-shrink:0;margin-top:1px;"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/></svg>
            <div>
                <strong>Falha ao enviar</strong><br>
                <span style="font-size:.78rem;opacity:.8;">${data.mensagem ?? 'Verifique as credenciais e tente novamente.'}</span>
            </div>
        </div>`;
    }
}
</script>
@endPushOnce

@endsection
