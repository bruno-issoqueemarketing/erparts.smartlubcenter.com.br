@extends('layouts.app')
@section('title', 'Configuração Fiscal / NF-e')

@pushOnce('styles')
<style>
.fiscal-card{background:#fff;border:1px solid #e5e7eb;border-radius:14px;overflow:hidden;transition:box-shadow .15s;}
.fiscal-card:hover{box-shadow:0 4px 16px rgba(0,0,0,.07);}
.fiscal-card__header{padding:16px 20px;border-bottom:1px solid #f1f5f9;display:flex;align-items:center;gap:14px;}
.fiscal-card__body{padding:20px;display:flex;flex-direction:column;gap:20px;}
.fiscal-section{border:1px solid #e5e7eb;border-radius:10px;overflow:hidden;}
.fiscal-section__title{padding:10px 14px;background:#f9fafb;border-bottom:1px solid #e5e7eb;font-size:.75rem;font-weight:700;text-transform:uppercase;letter-spacing:.06em;color:#6b7280;display:flex;align-items:center;gap:8px;}
.fiscal-section__body{padding:16px;}
.env-btn{padding:8px 16px;border-radius:8px;border:1.5px solid #e5e7eb;background:#fff;font-size:.8rem;font-weight:500;cursor:pointer;transition:all .15s;color:#374151;}
.env-btn--ativo.producao{border-color:#16a34a;background:#f0fdf4;color:#166534;}
.env-btn--ativo.homologacao{border-color:#3b82f6;background:#eff6ff;color:#1e3a8a;}
.regime-btn{padding:7px 14px;border-radius:8px;border:1.5px solid #e5e7eb;background:#fff;font-size:.8rem;cursor:pointer;transition:all .15s;color:#374151;}
.regime-btn--ativo{border-color:#e63946;background:rgba(230,57,70,.05);color:#e63946;}
.cert-status-ok{background:#f0fdf4;border:1px solid #bbf7d0;border-radius:10px;padding:14px;display:flex;align-items:center;gap:12px;}
.cert-status-vazio{background:#f9fafb;border:2px dashed #e5e7eb;border-radius:10px;padding:20px;text-align:center;}
.cert-status-vencido{background:#fef2f2;border:1px solid #fecaca;border-radius:10px;padding:14px;display:flex;align-items:center;gap:12px;}
</style>
@endPushOnce

@section('content')

<div class="page-header">
    <div>
        <h1 class="page-title">Configuração Fiscal / NF-e</h1>
        <p class="page-subtitle">Configure o certificado digital e parâmetros fiscais de cada empresa para emissão de NF-e, NFS-e e consulta ao Radar XML</p>
    </div>
</div>

<div style="display:grid;grid-template-columns:1fr 320px;gap:24px;align-items:start;">

    {{-- Cards por empresa --}}
    <div style="display:flex;flex-direction:column;gap:20px;">

        @forelse($empresas as $empresa)
        @php $config = $configs[$empresa->id] ?? null; @endphp

        <div class="fiscal-card" id="card-empresa-{{ $empresa->id }}">

            {{-- Header --}}
            <div class="fiscal-card__header">
                <div style="width:42px;height:42px;border-radius:10px;background:rgba(230,57,70,.08);display:flex;align-items:center;justify-content:center;flex-shrink:0;">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="#e63946" stroke-width="1.8">
                        <rect x="14" y="2" width="4" height="7"/><path d="M20 9H4a2 2 0 00-2 2v9a2 2 0 002 2h16a2 2 0 002-2v-9a2 2 0 00-2-2z"/><path d="M12 12v5M9 12v5M15 12v5"/>
                    </svg>
                </div>
                <div style="flex:1;min-width:0;">
                    <div style="font-weight:600;font-size:.92rem;">{{ $empresa->nome_fantasia ?? $empresa->razao_social }}</div>
                    @if($empresa->cnpj)
                        <div style="font-size:.75rem;color:#9ca3af;font-family:'DM Mono',monospace;">{{ $empresa->cnpj }}</div>
                    @endif
                </div>
                <div>
                    @if($config)
                        @if($config->ambiente === 'producao')
                            <span style="background:#dcfce7;color:#166534;font-size:.72rem;font-weight:700;padding:3px 10px;border-radius:20px;">PRODUÇÃO</span>
                        @else
                            <span style="background:#dbeafe;color:#1e3a8a;font-size:.72rem;font-weight:700;padding:3px 10px;border-radius:20px;">HOMOLOGAÇÃO</span>
                        @endif
                    @else
                        <span style="background:#f1f5f9;color:#9ca3af;font-size:.72rem;font-weight:700;padding:3px 10px;border-radius:20px;">Não configurado</span>
                    @endif
                </div>
            </div>

            <div class="fiscal-card__body">

                {{-- SEÇÃO: Certificado Digital --}}
                <div class="fiscal-section">
                    <div class="fiscal-section__title">
                        <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="11" width="18" height="11" rx="2"/><path d="M7 11V7a5 5 0 0110 0v4"/></svg>
                        Certificado Digital
                    </div>
                    <div class="fiscal-section__body">

                        {{-- Status do certificado --}}
                        @if($config && $config->certificado_pfx)
                            @php
                                $vencido  = $config->certificadoVencido();
                                $validade = $config->certificado_validade;
                                $diasRest = $validade ? now()->diffInDays($validade, false) : null;
                            @endphp
                            <div class="{{ $vencido ? 'cert-status-vencido' : 'cert-status-ok' }}" id="cert-status-{{ $empresa->id }}">
                                <div style="width:36px;height:36px;border-radius:8px;background:{{ $vencido ? '#fee2e2' : '#dcfce7' }};display:flex;align-items:center;justify-content:center;flex-shrink:0;">
                                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="{{ $vencido ? '#b91c1c' : '#16a34a' }}" stroke-width="2"><rect x="3" y="11" width="18" height="11" rx="2"/><path d="M7 11V7a5 5 0 0110 0v4"/></svg>
                                </div>
                                <div style="flex:1;">
                                    <div style="font-size:.82rem;font-weight:600;color:{{ $vencido ? '#b91c1c' : '#166534' }};">
                                        {{ $vencido ? '⚠️ Certificado Vencido' : '✅ Certificado Ativo' }}
                                    </div>
                                    <div style="font-size:.75rem;color:{{ $vencido ? '#991b1b' : '#15803d' }};margin-top:2px;">
                                        Validade: <strong>{{ $validade?->format('d/m/Y') ?? '—' }}</strong>
                                        @if(!$vencido && $diasRest !== null && $diasRest <= 30)
                                            &nbsp;·&nbsp; <span style="color:#d97706;font-weight:600;">Vence em {{ $diasRest }} dia(s)</span>
                                        @endif
                                    </div>
                                </div>
                                <button type="button" class="btn btn--secondary btn--sm"
                                        onclick="abrirUploadCert({{ $empresa->id }})">Substituir</button>
                                <button type="button" class="btn btn--danger btn--sm"
                                        onclick="removerCertFiscal({{ $empresa->id }})">Remover</button>
                            </div>
                        @else
                            <div class="cert-status-vazio" id="cert-status-{{ $empresa->id }}">
                                <svg width="30" height="30" viewBox="0 0 24 24" fill="none" stroke="#d1d5db" stroke-width="1.5" style="margin:0 auto 8px;display:block;">
                                    <rect x="3" y="11" width="18" height="11" rx="2"/><path d="M7 11V7a5 5 0 0110 0v4"/>
                                </svg>
                                <p style="font-size:.82rem;color:#9ca3af;margin-bottom:12px;">Nenhum certificado digital configurado para esta empresa</p>
                                <button type="button" class="btn btn--primary btn--sm" onclick="abrirUploadCert({{ $empresa->id }})">
                                    Importar Certificado
                                </button>
                            </div>
                        @endif

                        {{-- Formulário de upload (oculto) --}}
                        <div id="form-cert-{{ $empresa->id }}" style="display:none;margin-top:14px;background:#f9fafb;border:1px solid #e5e7eb;border-radius:10px;padding:16px;">
                            <p style="font-size:.8rem;font-weight:600;color:#374151;margin-bottom:12px;">Importar Certificado Digital (A1)</p>
                            <div style="display:grid;grid-template-columns:1fr 1fr;gap:12px;">
                                <div class="form-group" style="grid-column:1/-1;">
                                    <label class="form-label required">Arquivo .pfx ou .p12</label>
                                    <input type="file" id="cert-arquivo-{{ $empresa->id }}" accept=".pfx,.p12" class="form-control" style="padding:8px;">
                                </div>
                                <div class="form-group" style="grid-column:1/-1;">
                                    <label class="form-label required">Senha do Certificado</label>
                                    <div style="position:relative;">
                                        <input type="password" id="cert-senha-{{ $empresa->id }}" class="form-control"
                                               placeholder="Senha do certificado" autocomplete="off">
                                        <button type="button"
                                                onclick="toggleSenhaFiscal({{ $empresa->id }})"
                                                style="position:absolute;right:10px;top:50%;transform:translateY(-50%);background:none;color:#9ca3af;padding:4px;">
                                            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>
                                        </button>
                                    </div>
                                </div>
                            </div>
                            <div style="display:flex;gap:8px;margin-top:4px;">
                                <button type="button" class="btn btn--primary btn--sm"
                                        id="btn-import-cert-{{ $empresa->id }}"
                                        onclick="importarCertFiscal({{ $empresa->id }})">
                                    <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="20 6 9 17 4 12"/></svg>
                                    Importar
                                </button>
                                <button type="button" class="btn btn--secondary btn--sm"
                                        onclick="fecharUploadCert({{ $empresa->id }})">Cancelar</button>
                            </div>
                        </div>
                    </div>
                </div>

                {{-- SEÇÃO: Ambiente e Regime --}}
                <div class="fiscal-section">
                    <div class="fiscal-section__title">
                        <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/></svg>
                        Ambiente e Regime Tributário
                    </div>
                    <div class="fiscal-section__body">
                        <form id="form-fiscal-{{ $empresa->id }}" onsubmit="salvarFiscal(event, {{ $empresa->id }})">

                            <div class="form-group" style="margin-bottom:14px;">
                                <label class="form-label">Ambiente SEFAZ</label>
                                <div style="display:flex;gap:8px;">
                                    <button type="button"
                                            class="env-btn {{ ($config?->ambiente ?? 'homologacao') === 'homologacao' ? 'env-btn--ativo homologacao' : '' }}"
                                            id="btn-amb-hom-{{ $empresa->id }}"
                                            onclick="selecionarAmbiente({{ $empresa->id }}, 'homologacao')">
                                        🧪 Homologação
                                    </button>
                                    <button type="button"
                                            class="env-btn {{ ($config?->ambiente ?? '') === 'producao' ? 'env-btn--ativo producao' : '' }}"
                                            id="btn-amb-prod-{{ $empresa->id }}"
                                            onclick="selecionarAmbiente({{ $empresa->id }}, 'producao')">
                                        🚀 Produção
                                    </button>
                                </div>
                                <input type="hidden" name="ambiente" id="amb-{{ $empresa->id }}"
                                       value="{{ $config?->ambiente ?? 'homologacao' }}">
                                <input type="hidden" name="empresa_id" value="{{ $empresa->id }}">
                                <p style="font-size:.72rem;color:#f59e0b;margin-top:6px;">
                                    ⚠️ Só mude para Produção quando estiver com o certificado válido e habilitado na SEFAZ.
                                </p>
                            </div>

                            <div class="form-group" style="margin-bottom:14px;">
                                <label class="form-label">Regime Tributário</label>
                                <div style="display:flex;gap:8px;flex-wrap:wrap;">
                                    @foreach(['1' => 'Simples Nacional', '2' => 'Normal (Lucro Presumido)', '3' => 'MEI'] as $val => $label)
                                    <button type="button"
                                            class="regime-btn {{ ($config?->regime_tributario ?? '') === $val ? 'regime-btn--ativo' : '' }}"
                                            id="btn-reg-{{ $empresa->id }}-{{ $val }}"
                                            onclick="selecionarRegime({{ $empresa->id }}, '{{ $val }}')">
                                        {{ $label }}
                                    </button>
                                    @endforeach
                                </div>
                                <input type="hidden" name="regime_tributario" id="reg-{{ $empresa->id }}"
                                       value="{{ $config?->regime_tributario ?? '' }}">
                            </div>

                            <div style="display:grid;grid-template-columns:1fr 1fr;gap:12px;margin-bottom:14px;">
                                <div class="form-group" style="margin:0;">
                                    <label class="form-label">CNAE Principal</label>
                                    <input type="text" name="cnae" class="form-control"
                                           value="{{ $config?->cnae ?? '' }}"
                                           placeholder="Ex: 4520001" maxlength="10">
                                </div>
                                <div class="form-group" style="margin:0;">
                                    <label class="form-label">Alíquota ISS Padrão (%)</label>
                                    <input type="number" name="aliquota_iss_padrao" class="form-control"
                                           value="{{ $config?->aliquota_iss_padrao ?? '' }}"
                                           placeholder="Ex: 5.00" min="0" max="100" step="0.01">
                                </div>
                                <div class="form-group" style="margin:0;">
                                    <label class="form-label">CFOP Padrão Entrada</label>
                                    <input type="text" name="cfop_padrao_entrada" class="form-control"
                                           value="{{ $config?->cfop_padrao_entrada ?? '' }}"
                                           placeholder="Ex: 1102" maxlength="5">
                                </div>
                                <div class="form-group" style="margin:0;">
                                    <label class="form-label">CFOP Padrão Saída</label>
                                    <input type="text" name="cfop_padrao_saida" class="form-control"
                                           value="{{ $config?->cfop_padrao_saida ?? '' }}"
                                           placeholder="Ex: 5102" maxlength="5">
                                </div>
                            </div>

                            <div class="form-group" style="margin-bottom:14px;">
                                <label class="form-label">Informações Adicionais Padrão (NF-e)</label>
                                <textarea name="info_adicionais_padrao_nfe" class="form-control" rows="2"
                                          placeholder="Texto que aparece no campo de informações adicionais de toda NF-e emitida">{{ $config?->info_adicionais_padrao_nfe ?? '' }}</textarea>
                            </div>

                            <button type="submit" class="btn btn--primary btn--sm">
                                <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><polyline points="20 6 9 17 4 12"/></svg>
                                Salvar Configuração
                            </button>
                        </form>
                    </div>
                </div>

            </div>
        </div>

        @empty
        <div style="text-align:center;padding:60px;color:#9ca3af;">
            <p>Nenhuma empresa ativa encontrada.</p>
            <a href="{{ route('config.empresas') }}" class="btn btn--primary btn--sm" style="margin-top:12px;">Cadastrar Empresa</a>
        </div>
        @endforelse

    </div>

    {{-- Sidebar informativa --}}
    <div style="position:sticky;top:80px;display:flex;flex-direction:column;gap:16px;">

        <div style="background:#fff;border:1px solid #e5e7eb;border-radius:12px;padding:18px;">
            <p style="font-size:.75rem;font-weight:700;text-transform:uppercase;letter-spacing:.06em;color:#9ca3af;margin-bottom:12px;">O que é Homologação?</p>
            <p style="font-size:.8rem;color:#374151;line-height:1.6;">
                O ambiente de <strong>homologação</strong> é usado para testes. As notas emitidas não têm valor fiscal.
                Troque para <strong>produção</strong> apenas quando estiver pronto para emitir notas reais com validade jurídica.
            </p>
        </div>

        <div style="background:#fff;border:1px solid #e5e7eb;border-radius:12px;padding:18px;">
            <p style="font-size:.75rem;font-weight:700;text-transform:uppercase;letter-spacing:.06em;color:#9ca3af;margin-bottom:12px;">Certificado Digital</p>
            <p style="font-size:.8rem;color:#374151;line-height:1.6;">
                O certificado A1 é um arquivo <code style="background:#f1f5f9;padding:1px 4px;border-radius:3px;font-size:.75rem;">.pfx</code>
                ou <code style="background:#f1f5f9;padding:1px 4px;border-radius:3px;font-size:.75rem;">.p12</code> emitido por uma AC (Autoridade Certificadora). Ele é necessário para:
            </p>
            <ul style="font-size:.78rem;color:#6b7280;margin:8px 0 0 14px;line-height:1.8;">
                <li>Emissão de NF-e e NFS-e</li>
                <li>Consulta ao Radar XML da SEFAZ</li>
                <li>Manifestação de NF-e de fornecedores</li>
            </ul>
        </div>

        <div style="background:rgba(230,57,70,.04);border:1px solid rgba(230,57,70,.15);border-radius:12px;padding:16px;">
            <p style="font-size:.75rem;font-weight:700;color:#e63946;margin-bottom:6px;">🔒 Segurança</p>
            <p style="font-size:.78rem;color:#374151;line-height:1.5;">
                O certificado é armazenado criptografado no banco de dados. Nunca fica exposto via URL.
            </p>
        </div>

    </div>

</div>

@pushOnce('scripts')
<script>
// ── Ambiente ──────────────────────────────────────────────────
function selecionarAmbiente(id, amb) {
    document.getElementById('amb-' + id).value = amb;
    const btnHom  = document.getElementById('btn-amb-hom-' + id);
    const btnProd = document.getElementById('btn-amb-prod-' + id);
    btnHom.className  = 'env-btn' + (amb === 'homologacao' ? ' env-btn--ativo homologacao' : '');
    btnProd.className = 'env-btn' + (amb === 'producao'    ? ' env-btn--ativo producao'    : '');
}

// ── Regime ────────────────────────────────────────────────────
function selecionarRegime(id, val) {
    document.getElementById('reg-' + id).value = val;
    document.querySelectorAll(`[id^="btn-reg-${id}-"]`).forEach(btn => {
        btn.className = 'regime-btn' + (btn.id.endsWith('-' + val) ? ' regime-btn--ativo' : '');
    });
}

// ── Salvar configuração fiscal ────────────────────────────────
async function salvarFiscal(event, id) {
    event.preventDefault();
    const form = event.target;
    const data = Object.fromEntries(new FormData(form));

    const { ok, data: resp } = await ajax('{{ route("config.fiscal.update") }}', { method: 'POST', body: data });
    if (ok) {
        alerta('success', resp.mensagem);
        // Atualiza badge de ambiente no header do card
        const badge = document.querySelector('#card-empresa-' + id + ' .fiscal-card__header span');
        if (badge) {
            const isProducao = data.ambiente === 'producao';
            badge.textContent = isProducao ? 'PRODUÇÃO' : 'HOMOLOGAÇÃO';
            badge.style.background = isProducao ? '#dcfce7' : '#dbeafe';
            badge.style.color      = isProducao ? '#166534' : '#1e3a8a';
        }
    } else {
        alerta('error', resp.mensagem || 'Erro ao salvar configuração.');
    }
}

// ── Certificado: abrir/fechar formulário ──────────────────────
function abrirUploadCert(id) {
    document.getElementById('form-cert-' + id).style.display = 'block';
    document.getElementById('cert-senha-' + id).value        = '';
    document.getElementById('cert-arquivo-' + id).value      = '';
}

function fecharUploadCert(id) {
    document.getElementById('form-cert-' + id).style.display = 'none';
}

function toggleSenhaFiscal(id) {
    const input = document.getElementById('cert-senha-' + id);
    input.type  = input.type === 'password' ? 'text' : 'password';
}

// ── Importar certificado ──────────────────────────────────────
async function importarCertFiscal(id) {
    const arquivo = document.getElementById('cert-arquivo-' + id).files[0];
    const senha   = document.getElementById('cert-senha-' + id).value.trim();

    if (!arquivo) { alerta('error', 'Selecione o arquivo do certificado.'); return; }
    if (!senha)   { alerta('error', 'Informe a senha do certificado.');     return; }

    const btn = document.getElementById('btn-import-cert-' + id);
    btn.disabled    = true;
    btn.textContent = 'Importando...';

    const formData = new FormData();
    formData.append('empresa_id',          id);
    formData.append('certificado_arquivo', arquivo);
    formData.append('certificado_senha',   senha);

    try {
        const res  = await fetch('{{ route("config.fiscal.certificado.upload") }}', {
            method:  'POST',
            headers: { 'X-CSRF-TOKEN': CSRF, 'Accept': 'application/json' },
            body:    formData,
        });
        const data = await res.json();

        if (res.ok) {
            alerta('success', data.mensagem);
            fecharUploadCert(id);
            // Atualiza o status do certificado no card
            const statusDiv = document.getElementById('cert-status-' + id);
            const vencido   = data.dados?.vencido ?? false;
            statusDiv.className = vencido ? 'cert-status-vencido' : 'cert-status-ok';
            statusDiv.innerHTML = `
                <div style="width:36px;height:36px;border-radius:8px;background:${vencido?'#fee2e2':'#dcfce7'};display:flex;align-items:center;justify-content:center;flex-shrink:0;">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="${vencido?'#b91c1c':'#16a34a'}" stroke-width="2"><rect x="3" y="11" width="18" height="11" rx="2"/><path d="M7 11V7a5 5 0 0110 0v4"/></svg>
                </div>
                <div style="flex:1;">
                    <div style="font-size:.82rem;font-weight:600;color:${vencido?'#b91c1c':'#166534'};">
                        ${vencido ? '⚠️ Certificado Vencido' : '✅ Certificado Ativo'}
                    </div>
                    <div style="font-size:.75rem;color:${vencido?'#991b1b':'#15803d'};margin-top:2px;">
                        Validade: <strong>${data.dados?.validade ?? '—'}</strong>
                    </div>
                </div>
                <button type="button" class="btn btn--secondary btn--sm" onclick="abrirUploadCert(${id})">Substituir</button>
                <button type="button" class="btn btn--danger btn--sm" onclick="removerCertFiscal(${id})">Remover</button>
            `;
        } else {
            alerta('error', data.mensagem || 'Erro ao importar certificado.');
        }
    } catch(e) { alerta('error', 'Erro de conexão.'); }
    finally {
        btn.disabled    = false;
        btn.textContent = 'Importar';
    }
}

// ── Remover certificado ───────────────────────────────────────
async function removerCertFiscal(id) {
    const { isConfirmed } = await Swal.fire({
        icon: 'warning',
        title: 'Remover certificado?',
        text: 'O certificado digital desta empresa será removido permanentemente.',
        showCancelButton:   true,
        confirmButtonText:  'Sim, remover',
        cancelButtonText:   'Cancelar',
        confirmButtonColor: '#e63946',
    });
    if (!isConfirmed) return;

    const { ok, data } = await ajax('{{ route("config.fiscal.certificado.remover") }}', {
        method: 'DELETE',
        body:   { empresa_id: id },
    });

    if (ok) {
        alerta('success', data.mensagem);
        const statusDiv = document.getElementById('cert-status-' + id);
        statusDiv.className = 'cert-status-vazio';
        statusDiv.innerHTML = `
            <svg width="30" height="30" viewBox="0 0 24 24" fill="none" stroke="#d1d5db" stroke-width="1.5" style="margin:0 auto 8px;display:block;">
                <rect x="3" y="11" width="18" height="11" rx="2"/><path d="M7 11V7a5 5 0 0110 0v4"/>
            </svg>
            <p style="font-size:.82rem;color:#9ca3af;margin-bottom:12px;">Nenhum certificado digital configurado para esta empresa</p>
            <button type="button" class="btn btn--primary btn--sm" onclick="abrirUploadCert(${id})">Importar Certificado</button>
        `;
    } else {
        alerta('error', data.mensagem);
    }
}
</script>
@endPushOnce

@endsection
