@extends('layouts.app')
@section('title', 'Integração WhatsApp')

@pushOnce('styles')
<style>
.wpp-card{background:#fff;border:1px solid #e5e7eb;border-radius:14px;overflow:hidden;transition:box-shadow .15s;}
.wpp-card:hover{box-shadow:0 4px 16px rgba(0,0,0,.07);}
.wpp-card__header{padding:16px 20px;border-bottom:1px solid #f1f5f9;display:flex;align-items:center;gap:14px;}
.wpp-card__body{padding:20px;}
.wpp-card__footer{padding:12px 20px;border-top:1px solid #f9fafb;background:#fafafa;display:flex;align-items:center;justify-content:space-between;gap:8px;flex-wrap:wrap;}
.status-dot{width:10px;height:10px;border-radius:50%;flex-shrink:0;display:inline-block;}
.status-dot.conectado{background:#10b981;box-shadow:0 0 0 3px rgba(16,185,129,.2);}
.status-dot.desconectado{background:#ef4444;box-shadow:0 0 0 3px rgba(239,68,68,.2);}
.status-dot.conectando{background:#f59e0b;box-shadow:0 0 0 3px rgba(245,158,11,.2);animation:pulsar .9s infinite;}
.status-dot.nao_configurado,.status-dot.inativo{background:#d1d5db;}
.status-dot.erro{background:#ef4444;}
@keyframes pulsar{0%,100%{opacity:1;}50%{opacity:.4;}}
.toggle-sw{position:relative;width:44px;height:24px;flex-shrink:0;}
.toggle-sw input{opacity:0;width:0;height:0;}
.toggle-sw .slider{position:absolute;inset:0;background:#d1d5db;border-radius:24px;transition:.2s;cursor:pointer;}
.toggle-sw .slider::before{content:'';position:absolute;height:18px;width:18px;left:3px;bottom:3px;background:#fff;border-radius:50%;transition:.2s;box-shadow:0 1px 3px rgba(0,0,0,.2);}
.toggle-sw input:checked + .slider{background:#25d366;}
.toggle-sw input:checked + .slider::before{transform:translateX(20px);}
.info-box{background:rgba(37,211,102,.06);border:1px solid rgba(37,211,102,.2);border-radius:10px;padding:14px 16px;}
.warning-box{background:rgba(245,158,11,.06);border:1px solid rgba(245,158,11,.2);border-radius:10px;padding:14px 16px;}
.code-block{background:#1e2535;color:#e2e8f0;font-family:'DM Mono',monospace;font-size:.78rem;padding:12px 14px;border-radius:8px;line-height:1.7;overflow-x:auto;}
.code-block .hl{color:#f97316;}
.code-block .hl-green{color:#86efac;}
.code-block .hl-blue{color:#93c5fd;}
.step-num{width:26px;height:26px;border-radius:50%;background:#e63946;color:#fff;font-size:.72rem;font-weight:700;display:flex;align-items:center;justify-content:center;flex-shrink:0;}
</style>
@endPushOnce

@section('content')

<div class="page-header">
    <div>
        <h1 class="page-title">Integração WhatsApp</h1>
        <p class="page-subtitle">Configure a conexão com a ZPRO (Comunidade ZDG) para envio automático de mensagens</p>
    </div>
    <a href="https://comunidadezdg.com.br" target="_blank" class="btn btn--secondary btn--sm">
        <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M18 13v6a2 2 0 01-2 2H5a2 2 0 01-2-2V8a2 2 0 012-2h6"/><polyline points="15 3 21 3 21 9"/><line x1="10" y1="14" x2="21" y2="3"/></svg>
        Comunidade ZDG
    </a>
</div>

<div style="display:grid;grid-template-columns:1fr 380px;gap:24px;align-items:start;">

    {{-- Coluna principal: cards por empresa --}}
    <div style="display:flex;flex-direction:column;gap:18px;">

        @foreach($empresas as $empresa)
        @php $integracao = $integracoes[$empresa->id] ?? null; @endphp

        <div class="wpp-card">
            <div class="wpp-card__header">
                <div style="width:42px;height:42px;border-radius:10px;background:#f0fdf4;display:flex;align-items:center;justify-content:center;flex-shrink:0;">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="#25d366"><path d="M17.472 14.382c-.297-.149-1.758-.867-2.03-.967-.273-.099-.471-.148-.67.15-.197.297-.767.966-.94 1.164-.173.199-.347.223-.644.075-.297-.15-1.255-.463-2.39-1.475-.883-.788-1.48-1.761-1.653-2.059-.173-.297-.018-.458.13-.606.134-.133.298-.347.446-.52.149-.174.198-.298.298-.497.099-.198.05-.371-.025-.52-.075-.149-.669-1.612-.916-2.207-.242-.579-.487-.5-.669-.51-.173-.008-.371-.01-.57-.01-.198 0-.52.074-.792.372-.272.297-1.04 1.016-1.04 2.479 0 1.462 1.065 2.875 1.213 3.074.149.198 2.096 3.2 5.077 4.487.709.306 1.262.489 1.694.625.712.227 1.36.195 1.871.118.571-.085 1.758-.719 2.006-1.413.248-.694.248-1.289.173-1.413-.074-.124-.272-.198-.57-.347m-5.421 7.403h-.004a9.87 9.87 0 01-5.031-1.378l-.361-.214-3.741.982.998-3.648-.235-.374a9.86 9.86 0 01-1.51-5.26c.001-5.45 4.436-9.884 9.888-9.884 2.64 0 5.122 1.03 6.988 2.898a9.825 9.825 0 012.893 6.994c-.003 5.45-4.437 9.884-9.885 9.884m8.413-18.297A11.815 11.815 0 0012.05 0C5.495 0 .16 5.335.157 11.892c0 2.096.547 4.142 1.588 5.945L.057 24l6.305-1.654a11.882 11.882 0 005.683 1.448h.005c6.554 0 11.89-5.335 11.893-11.893a11.821 11.821 0 00-3.48-8.413z"/></svg>
                </div>
                <div style="flex:1;min-width:0;">
                    <div style="font-weight:600;font-size:.92rem;">
                        {{ $empresa->nome_fantasia ?? $empresa->razao_social }}
                    </div>
                    @if($empresa->cnpj)
                        <div style="font-size:.75rem;color:#9ca3af;font-family:'DM Mono',monospace;">{{ $empresa->cnpj }}</div>
                    @endif
                </div>
                {{-- Status badge --}}
                <div id="status-badge-{{ $empresa->id }}"
                     style="display:flex;align-items:center;gap:6px;padding:4px 12px;border-radius:20px;font-size:.75rem;font-weight:600;background:#f1f5f9;color:#6b7280;">
                    <span class="status-dot {{ $integracao?->ativo ? 'conectando' : 'nao_configurado' }}" id="status-dot-{{ $empresa->id }}"></span>
                    <span id="status-label-{{ $empresa->id }}">
                        {{ $integracao?->ativo ? 'Verificando...' : ($integracao ? 'Inativo' : 'Não configurado') }}
                    </span>
                </div>
                {{-- Toggle ativo/inativo --}}
                @if($integracao)
                <label class="toggle-sw" title="{{ $integracao->ativo ? 'Desativar' : 'Ativar' }} integração">
                    <input type="checkbox" {{ $integracao->ativo ? 'checked' : '' }}
                           onchange="toggleAtivo({{ $empresa->id }}, this.checked)">
                    <span class="slider"></span>
                </label>
                @endif
            </div>

            <div class="wpp-card__body">
                <form id="form-wpp-{{ $empresa->id }}" onsubmit="salvarConfig(event, {{ $empresa->id }})">
                    @csrf
                    <div style="display:grid;grid-template-columns:1fr 1fr;gap:14px;">

                        <div class="form-group">
                            <label class="form-label required">Instância ZPRO</label>
                            <input type="text" name="instancia" id="wpp-instancia-{{ $empresa->id }}"
                                   class="form-control" placeholder="Ex: minha-oficina"
                                   value="{{ $integracao?->instancia ?? '' }}" required>
                            <span style="font-size:.71rem;color:#9ca3af;">Identificador da conexão na ZPRO</span>
                        </div>

                        <div class="form-group">
                            <label class="form-label required">Token de Autenticação</label>
                            <div style="position:relative;">
                                <input type="password" name="token" id="wpp-token-{{ $empresa->id }}"
                                       class="form-control" placeholder="Chave secreta da instância"
                                       value="{{ $integracao ? '••••••••••••' : '' }}"
                                       data-preenchido="{{ $integracao ? '1' : '0' }}"
                                       onfocus="if(this.dataset.preenchido==='1'){this.value='';this.dataset.preenchido='0';}"
                                       style="padding-right:42px;" required>
                                <button type="button" onclick="toggleSenhaWpp('wpp-token-{{ $empresa->id }}')"
                                        style="position:absolute;right:10px;top:50%;transform:translateY(-50%);background:none;border:none;cursor:pointer;color:#9ca3af;">
                                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>
                                </button>
                            </div>
                        </div>

                        <div class="form-group" style="grid-column:1/-1;">
                            <label class="form-label required">Endpoint Base da API</label>
                            <input type="url" name="endpoint" id="wpp-endpoint-{{ $empresa->id }}"
                                   class="form-control"
                                   placeholder="https://api.seuservidor.com.br"
                                   value="{{ $integracao?->endpoint ?? '' }}" required>
                            <span style="font-size:.71rem;color:#9ca3af;">
                                URL base da sua instalação ZPRO. O sistema monta automaticamente:
                                <code style="background:#f1f5f9;padding:1px 4px;border-radius:3px;">{endpoint}/instances/{instancia}/token/{token}/send-text</code>
                            </span>
                        </div>

                        <div class="form-group" style="grid-column:1/-1;">
                            <label style="display:flex;align-items:center;gap:10px;cursor:pointer;padding:10px 12px;background:#f9fafb;border-radius:8px;border:1px solid #f1f5f9;">
                                <input type="checkbox" name="ativo" value="1"
                                       id="wpp-ativo-{{ $empresa->id }}"
                                       {{ $integracao?->ativo ? 'checked' : '' }}
                                       style="accent-color:#25d366;width:15px;height:15px;">
                                <div>
                                    <span style="font-size:.875rem;font-weight:500;color:#374151;display:block;">Integração ativa</span>
                                    <span style="font-size:.73rem;color:#9ca3af;">Desmarque para pausar envios sem perder as configurações</span>
                                </div>
                            </label>
                        </div>

                    </div>
                </form>
            </div>

            <div class="wpp-card__footer">
                <div style="display:flex;gap:8px;flex-wrap:wrap;">
                    <button class="btn btn--primary btn--sm" onclick="salvarConfig(event, {{ $empresa->id }})">
                        <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><polyline points="20 6 9 17 4 12"/></svg>
                        Salvar
                    </button>
                    <button class="btn btn--secondary btn--sm" onclick="abrirTesteModal({{ $empresa->id }})">
                        <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M22 16.92v3a2 2 0 01-2.18 2 19.79 19.79 0 01-8.63-3.07A19.5 19.5 0 013 9.81a19.79 19.79 0 01-3.07-8.67A2 2 0 011.92 1h3a2 2 0 012 1.72c.127.96.361 1.903.7 2.81a2 2 0 01-.45 2.11L6.09 8.91a16 16 0 006 6l1.27-1.27a2 2 0 012.11-.45c.907.339 1.85.573 2.81.7A2 2 0 0122 16.92z"/></svg>
                        Testar Envio
                    </button>
                    <button class="btn btn--secondary btn--sm" onclick="verificarStatus({{ $empresa->id }})">
                        <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="23 4 23 10 17 10"/><path d="M20.49 15a9 9 0 11-2.12-9.36L23 10"/></svg>
                        Verificar Status
                    </button>
                </div>

                @if($integracao)
                    <span style="font-size:.72rem;color:#9ca3af;">
                        Atualizado: {{ $integracao->updated_at?->format('d/m/Y H:i') }}
                    </span>
                @endif
            </div>
        </div>
        @endforeach

    </div>

    {{-- Coluna lateral: guia de configuração --}}
    <div style="display:flex;flex-direction:column;gap:16px;position:sticky;top:90px;">

        {{-- Info ZPRO --}}
        <div class="info-box">
            <div style="display:flex;align-items:center;gap:8px;margin-bottom:10px;">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="#25d366"><path d="M17.472 14.382c-.297-.149-1.758-.867-2.03-.967-.273-.099-.471-.148-.67.15-.197.297-.767.966-.94 1.164-.173.199-.347.223-.644.075-.297-.15-1.255-.463-2.39-1.475-.883-.788-1.48-1.761-1.653-2.059-.173-.297-.018-.458.13-.606.134-.133.298-.347.446-.52.149-.174.198-.298.298-.497.099-.198.05-.371-.025-.52-.075-.149-.669-1.612-.916-2.207-.242-.579-.487-.5-.669-.51-.173-.008-.371-.01-.57-.01-.198 0-.52.074-.792.372-.272.297-1.04 1.016-1.04 2.479 0 1.462 1.065 2.875 1.213 3.074.149.198 2.096 3.2 5.077 4.487.709.306 1.262.489 1.694.625.712.227 1.36.195 1.871.118.571-.085 1.758-.719 2.006-1.413.248-.694.248-1.289.173-1.413-.074-.124-.272-.198-.57-.347m-5.421 7.403h-.004a9.87 9.87 0 01-5.031-1.378l-.361-.214-3.741.982.998-3.648-.235-.374a9.86 9.86 0 01-1.51-5.26c.001-5.45 4.436-9.884 9.888-9.884 2.64 0 5.122 1.03 6.988 2.898a9.825 9.825 0 012.893 6.994c-.003 5.45-4.437 9.884-9.885 9.884m8.413-18.297A11.815 11.815 0 0012.05 0C5.495 0 .16 5.335.157 11.892c0 2.096.547 4.142 1.588 5.945L.057 24l6.305-1.654a11.882 11.882 0 005.683 1.448h.005c6.554 0 11.89-5.335 11.893-11.893a11.821 11.821 0 00-3.48-8.413z"/></svg>
                <strong style="font-size:.85rem;color:#065f46;">ZPRO — Comunidade ZDG</strong>
            </div>
            <p style="font-size:.78rem;color:#374151;line-height:1.6;">
                O ERParts integra com a <strong>ZPRO</strong> para envio automático de mensagens. Você precisa ter o ZPRO instalado em uma VPS própria.
            </p>
        </div>

        {{-- Passo a passo --}}
        <div class="card" style="padding:16px 18px;">
            <p style="font-size:.78rem;font-weight:700;color:#374151;margin-bottom:14px;">📋 Como configurar</p>

            <div style="display:flex;flex-direction:column;gap:12px;">
                <div style="display:flex;gap:10px;align-items:flex-start;">
                    <div class="step-num">1</div>
                    <div style="font-size:.78rem;color:#374151;line-height:1.5;">
                        Acesse o painel ZPRO e crie uma nova instância. Anote o <strong>nome da instância</strong>.
                    </div>
                </div>
                <div style="display:flex;gap:10px;align-items:flex-start;">
                    <div class="step-num">2</div>
                    <div style="font-size:.78rem;color:#374151;line-height:1.5;">
                        No painel ZPRO, gere o <strong>token de autenticação</strong> da instância.
                    </div>
                </div>
                <div style="display:flex;gap:10px;align-items:flex-start;">
                    <div class="step-num">3</div>
                    <div style="font-size:.78rem;color:#374151;line-height:1.5;">
                        Copie a <strong>URL base</strong> da sua instalação ZPRO (ex: <code style="background:#f1f5f9;padding:1px 4px;border-radius:3px;font-size:.7rem;">https://api.suavps.com.br</code>).
                    </div>
                </div>
                <div style="display:flex;gap:10px;align-items:flex-start;">
                    <div class="step-num">4</div>
                    <div style="font-size:.78rem;color:#374151;line-height:1.5;">
                        Preencha os campos, <strong>ative</strong> a integração e clique em <strong>Testar Envio</strong>.
                    </div>
                </div>
            </div>
        </div>

        {{-- Endpoint exemplo --}}
        <div class="card" style="padding:16px 18px;">
            <p style="font-size:.78rem;font-weight:700;color:#374151;margin-bottom:10px;">🔗 Endpoint montado automaticamente</p>
            <div class="code-block">
                <span class="hl-blue">POST</span> /instances/<span class="hl">{instancia}</span><br>
                &nbsp;&nbsp;&nbsp;&nbsp;/token/<span class="hl">{token}</span><br>
                &nbsp;&nbsp;&nbsp;&nbsp;/send-text<br><br>
                <span style="color:#64748b;">// Body JSON:</span><br>
                {<br>
                &nbsp;&nbsp;<span class="hl-green">"number"</span>: <span class="hl">"5516999999999"</span>,<br>
                &nbsp;&nbsp;<span class="hl-green">"message"</span>: <span class="hl">"Olá, cliente!"</span><br>
                }
            </div>
        </div>

        {{-- Mensagens automáticas --}}
        <div class="warning-box">
            <p style="font-size:.78rem;font-weight:600;color:#92400e;margin-bottom:6px;">💬 Mensagens automáticas</p>
            <ul style="font-size:.75rem;color:#78350f;line-height:2;padding-left:14px;">
                <li>Abertura de OS (assinatura digital)</li>
                <li>Orçamento enviado para aprovação</li>
                <li>Veículo pronto para retirada</li>
                <li>NF-e emitida para cliente</li>
                <li>Lembretes de agendamento</li>
                <li>Cobranças em aberto</li>
            </ul>
            <p style="font-size:.72rem;color:#92400e;margin-top:6px;">
                Configure os gatilhos em
                <a href="{{ route('config.empresas') }}" style="color:#e63946;">Configurações → Empresas</a>
            </p>
        </div>
    </div>
</div>

{{-- Modal Teste de Envio --}}
<div id="modal-teste-wpp"
     style="display:none;position:fixed;inset:0;background:rgba(0,0,0,.5);z-index:900;align-items:center;justify-content:center;">
    <div style="background:#fff;border-radius:16px;width:460px;max-width:96vw;box-shadow:0 24px 64px rgba(0,0,0,.2);">
        <div style="display:flex;align-items:center;justify-content:space-between;padding:18px 22px;border-bottom:1px solid #e5e7eb;">
            <h3 style="font-size:1rem;font-weight:600;">Testar Envio de WhatsApp</h3>
            <button onclick="fecharTesteModal()" style="padding:4px;border-radius:6px;color:#9ca3af;">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M18 6L6 18M6 6l12 12"/></svg>
            </button>
        </div>
        <div style="padding:22px;">
            <input type="hidden" id="teste-empresa-id">

            <div class="form-group" style="margin-bottom:16px;">
                <label class="form-label required">Número para Teste</label>
                <input type="text" id="teste-numero" class="form-control"
                       placeholder="(16) 99999-9999" data-mascara="telefone"
                       oninput="this.value=this.value.replace(/\D/g,'').replace(/^(\d{2})(\d)/,'($1) $2').replace(/(\d{5})(\d)/,'$1-$2')">
                <span style="font-size:.72rem;color:#9ca3af;">O sistema enviará uma mensagem de teste para este número</span>
            </div>

            <div id="resultado-teste" style="display:none;"></div>

            <div style="display:flex;gap:8px;justify-content:flex-end;margin-top:16px;">
                <button class="btn btn--secondary" onclick="fecharTesteModal()">Cancelar</button>
                <button class="btn btn--primary" id="btn-enviar-teste" onclick="enviarTeste()">
                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="22" y1="2" x2="11" y2="13"/><polygon points="22 2 15 22 11 13 2 9 22 2"/></svg>
                    Enviar Teste
                </button>
            </div>
        </div>
    </div>
</div>

@pushOnce('scripts')
<script>
// ── Salvar configuração ───────────────────────────────────────
async function salvarConfig(event, empresaId) {
    if (event) event.preventDefault();
    const form = document.getElementById(`form-wpp-${empresaId}`);
    const fd   = new FormData(form);

    const payload = {
        empresa_id: empresaId,
        instancia:  fd.get('instancia'),
        token:      fd.get('token'),
        endpoint:   fd.get('endpoint'),
        ativo:      fd.get('ativo') === '1' ? '1' : '0',
    };

    const { ok, data } = await ajax('/configuracoes/whatsapp', { method: 'POST', body: payload });
    if (ok) {
        alerta('success', data.mensagem ?? 'Configuração salva!');
        // Atualiza o toggle do header
        setTimeout(() => verificarStatus(empresaId), 1500);
    } else {
        const erros = data.erros ?? data.errors ?? {};
        alerta('error', Object.values(erros).flat().join('\n') || data.mensagem || 'Erro ao salvar.');
    }
}

// ── Toggle ativo ──────────────────────────────────────────────
function toggleAtivo(empresaId, ativo) {
    document.getElementById(`wpp-ativo-${empresaId}`).checked = ativo;
}

// ── Verificar status da instância ─────────────────────────────
async function verificarStatus(empresaId) {
    const badge = document.getElementById(`status-badge-${empresaId}`);
    const dot   = document.getElementById(`status-dot-${empresaId}`);
    const label = document.getElementById(`status-label-${empresaId}`);

    dot.className   = 'status-dot conectando';
    label.textContent = 'Verificando...';

    const { ok, data } = await ajax(`/configuracoes/whatsapp/status?empresa_id=${empresaId}`, { method: 'GET' });
    const info = data.dados ?? {};

    dot.className     = `status-dot ${info.status ?? 'erro'}`;
    label.textContent = info.label ?? 'Erro';

    if (info.cor) {
        badge.style.background = info.cor + '15';
        badge.style.color      = info.cor;
    } else {
        badge.style.background = '#f1f5f9';
        badge.style.color      = '#6b7280';
    }
}

// Verifica status de todas as integrações ativas ao carregar
document.addEventListener('DOMContentLoaded', () => {
    @foreach($integracoes->where('ativo', true) as $integracao)
        verificarStatus({{ $integracao->empresa_id }});
    @endforeach
});

// ── Modal Teste ───────────────────────────────────────────────
function abrirTesteModal(empresaId) {
    document.getElementById('teste-empresa-id').value = empresaId;
    document.getElementById('teste-numero').value     = '';
    document.getElementById('resultado-teste').style.display = 'none';
    document.getElementById('modal-teste-wpp').style.display = 'flex';
    setTimeout(() => document.getElementById('teste-numero').focus(), 100);
}

function fecharTesteModal() {
    document.getElementById('modal-teste-wpp').style.display = 'none';
}

async function enviarTeste() {
    const empresaId = document.getElementById('teste-empresa-id').value;
    const numero    = document.getElementById('teste-numero').value;
    const resultado = document.getElementById('resultado-teste');
    const btn       = document.getElementById('btn-enviar-teste');

    if (!numero) { alerta('warning', 'Informe o número para teste.'); return; }

    btn.disabled       = true;
    btn.textContent    = 'Enviando...';
    resultado.style.display = 'none';

    const { ok, data } = await ajax('/configuracoes/whatsapp/testar', {
        method: 'POST',
        body: { empresa_id: empresaId, numero: numero.replace(/\D/g, '') },
    });

    btn.disabled    = false;
    btn.innerHTML   = '<svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="22" y1="2" x2="11" y2="13"/><polygon points="22 2 15 22 11 13 2 9 22 2"/></svg> Enviar Teste';
    resultado.style.display = 'block';

    if (ok) {
        resultado.innerHTML = `<div style="background:#f0fdf4;border:1px solid #86efac;border-radius:8px;padding:12px 14px;font-size:.83rem;color:#166534;display:flex;align-items:center;gap:8px;">
            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="20 6 9 17 4 12"/></svg>
            ${data.mensagem ?? 'Mensagem enviada com sucesso!'}
        </div>`;
    } else {
        resultado.innerHTML = `<div style="background:#fef2f2;border:1px solid #fca5a5;border-radius:8px;padding:12px 14px;font-size:.83rem;color:#991b1b;display:flex;align-items:center;gap:8px;">
            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/></svg>
            ${data.mensagem ?? 'Falha ao enviar.'}
        </div>`;
    }
}

// ── Toggle visibilidade token ─────────────────────────────────
function toggleSenhaWpp(inputId) {
    const input = document.getElementById(inputId);
    input.type  = input.type === 'password' ? 'text' : 'password';
}
</script>
@endPushOnce

@endsection
