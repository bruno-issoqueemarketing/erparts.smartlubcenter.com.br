@extends('layouts.app')
@section('title', 'Contas Bancárias')

@pushOnce('styles')
<style>
/* ── Grid de cards ───────────────────────────────────────────── */
.cb-grid {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(420px, 1fr));
    gap: 18px;
}
.cb-card {
    background: #fff;
    border: 1px solid #e5e7eb;
    border-radius: 14px;
    overflow: hidden;
    transition: box-shadow .15s;
}
.cb-card:hover { box-shadow: 0 4px 20px rgba(0,0,0,.07); }

.cb-card__head {
    display: flex;
    align-items: center;
    justify-content: space-between;
    padding: 14px 18px;
    background: #0f172a;
    gap: 10px;
}
.cb-card__titulo {
    font-size: .92rem;
    font-weight: 700;
    color: #fff;
    letter-spacing: .04em;
    text-transform: uppercase;
}
.cb-card__empresa {
    font-size: .7rem;
    color: #94a3b8;
    margin-top: 2px;
}
.cb-card__actions { display: flex; align-items: center; gap: 6px; flex-shrink: 0; }

.cb-badge {
    display: inline-flex;
    align-items: center;
    gap: 4px;
    padding: 3px 10px;
    border-radius: 20px;
    font-size: .7rem;
    font-weight: 600;
    letter-spacing: .02em;
    cursor: pointer;
    border: none;
    transition: opacity .15s;
}
.cb-badge--ativo   { background: rgba(16,185,129,.15); color: #10b981; }
.cb-badge--inativo { background: rgba(156,163,175,.15); color: #9ca3af; }
.cb-badge:hover { opacity: .75; }

.cb-btn {
    display: inline-flex;
    align-items: center;
    gap: 5px;
    padding: 5px 12px;
    border-radius: 7px;
    font-size: .75rem;
    font-weight: 500;
    cursor: pointer;
    border: 1px solid rgba(255,255,255,.2);
    background: rgba(255,255,255,.08);
    color: #fff;
    transition: background .15s;
}
.cb-btn:hover { background: rgba(255,255,255,.18); }
.cb-btn--danger { border-color: rgba(239,68,68,.4); color: #fca5a5; }
.cb-btn--danger:hover { background: rgba(239,68,68,.15); }

/* ── Corpo do card ───────────────────────────────────────────── */
.cb-card__body { padding: 16px 18px; }

.cb-row {
    display: flex;
    align-items: center;
    gap: 8px;
    padding: 6px 0;
    border-bottom: 1px solid #f1f5f9;
    font-size: .82rem;
}
.cb-row:last-child { border-bottom: none; }
.cb-row__label { color: #6b7280; min-width: 130px; flex-shrink: 0; }
.cb-row__value { font-weight: 500; color: #111827; }
.cb-row__value--mono { font-family: 'DM Mono', monospace; font-size: .8rem; }

/* ── Switches no rodapé ──────────────────────────────────────── */
.cb-card__footer {
    display: flex;
    gap: 6px;
    flex-wrap: wrap;
    padding: 10px 18px;
    background: #f8fafc;
    border-top: 1px solid #f1f5f9;
}
.cb-chip {
    display: inline-flex;
    align-items: center;
    gap: 5px;
    padding: 4px 10px;
    border-radius: 20px;
    font-size: .72rem;
    font-weight: 600;
}
.cb-chip--on  { background: rgba(16,185,129,.1);  color: #059669; }
.cb-chip--off { background: rgba(100,116,139,.08); color: #94a3b8; }

/* ── Modal ───────────────────────────────────────────────────── */
.cb-modal-wrap {
    display: none;
    position: fixed;
    inset: 0;
    background: rgba(0,0,0,.45);
    z-index: 1050;
    align-items: flex-start;
    justify-content: center;
    padding: 40px 16px;
    overflow-y: auto;
}
.cb-modal-wrap.open { display: flex; }
.cb-modal {
    background: #fff;
    border-radius: 14px;
    width: 100%;
    max-width: 640px;
    box-shadow: 0 20px 60px rgba(0,0,0,.2);
    overflow: hidden;
}
.cb-modal__head {
    display: flex;
    align-items: center;
    justify-content: space-between;
    padding: 18px 24px;
    border-bottom: 1px solid #f1f5f9;
}
.cb-modal__head h3 { font-size: .95rem; font-weight: 600; color: #111827; }
.cb-modal__body { padding: 24px; }

/* ── Switchers do formulário ─────────────────────────────────── */
.toggle-sw {
    position: relative;
    width: 44px;
    height: 24px;
    flex-shrink: 0;
}
.toggle-sw input { opacity: 0; width: 0; height: 0; }
.toggle-sw .slider {
    position: absolute;
    inset: 0;
    background: #d1d5db;
    border-radius: 24px;
    transition: .2s;
    cursor: pointer;
}
.toggle-sw .slider::before {
    content: '';
    position: absolute;
    height: 18px;
    width: 18px;
    left: 3px;
    bottom: 3px;
    background: #fff;
    border-radius: 50%;
    transition: .2s;
    box-shadow: 0 1px 3px rgba(0,0,0,.2);
}
.toggle-sw input:checked + .slider { background: #10b981; }
.toggle-sw input:checked + .slider::before { transform: translateX(20px); }

.sw-row {
    display: flex;
    align-items: center;
    justify-content: space-between;
    padding: 10px 0;
    border-bottom: 1px solid #f1f5f9;
}
.sw-row:last-child { border-bottom: none; }
.sw-row__info {}
.sw-row__label { font-size: .85rem; font-weight: 500; color: #111827; }
.sw-row__desc  { font-size: .75rem; color: #9ca3af; margin-top: 2px; }

/* ── Estado vazio ────────────────────────────────────────────── */
.cb-empty {
    background: #fff;
    border: 1px dashed #e5e7eb;
    border-radius: 14px;
    padding: 64px 24px;
    text-align: center;
    color: #9ca3af;
}
.cb-empty h3 { font-size: 1rem; font-weight: 600; color: #374151; margin-bottom: 6px; }

/* ── Select2 dentro do modal ─────────────────────────────────── */
.cb-modal .select2-container { width: 100% !important; }
.cb-modal .select2-selection--single {
    height: 38px !important;
    border: 1px solid #e5e7eb !important;
    border-radius: 8px !important;
    display: flex !important;
    align-items: center !important;
}
.cb-modal .select2-selection__rendered { line-height: 36px !important; padding-left: 10px !important; font-size: .85rem !important; }
.cb-modal .select2-selection__arrow { height: 36px !important; }
</style>
@endPushOnce

@section('content')

{{-- ── Cabeçalho ──────────────────────────────────────────────────────────── --}}
<div class="page-header">
    <div>
        <h1 class="page-title">Contas Bancárias</h1>
        <p class="page-subtitle">Gerencie as contas bancárias vinculadas a cada empresa</p>
    </div>
    <button class="btn btn--primary" onclick="abrirModalNova()">
        <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><path d="M12 5v14M5 12h14"/></svg>
        Nova Conta
    </button>
</div>

{{-- ── Stats ──────────────────────────────────────────────────────────────── --}}
<div style="display:grid;grid-template-columns:repeat(auto-fill,minmax(160px,1fr));gap:14px;margin-bottom:24px;">

    <div style="background:#fff;border:1px solid #e5e7eb;border-radius:12px;padding:16px 20px;display:flex;align-items:center;gap:14px;">
        <div style="width:42px;height:42px;border-radius:10px;background:rgba(230,57,70,.08);display:flex;align-items:center;justify-content:center;flex-shrink:0;">
            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="#e63946" stroke-width="1.8">
                <rect x="3" y="3" width="18" height="18" rx="2"/><path d="M3 9h18M9 21V9"/>
            </svg>
        </div>
        <div>
            <div style="font-size:1.6rem;font-weight:700;color:#111827;line-height:1;">{{ $contas->count() }}</div>
            <div style="font-size:.73rem;color:#9ca3af;margin-top:2px;">Total</div>
        </div>
    </div>

    <div style="background:#fff;border:1px solid #e5e7eb;border-radius:12px;padding:16px 20px;display:flex;align-items:center;gap:14px;">
        <div style="width:42px;height:42px;border-radius:10px;background:rgba(16,185,129,.08);display:flex;align-items:center;justify-content:center;flex-shrink:0;">
            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="#10b981" stroke-width="1.8">
                <path d="M22 11.08V12a10 10 0 11-5.93-9.14"/><polyline points="22 4 12 14.01 9 11.01"/>
            </svg>
        </div>
        <div>
            <div style="font-size:1.6rem;font-weight:700;color:#111827;line-height:1;">{{ $contas->where('ativo', true)->count() }}</div>
            <div style="font-size:.73rem;color:#9ca3af;margin-top:2px;">Ativas</div>
        </div>
    </div>

    <div style="background:#fff;border:1px solid #e5e7eb;border-radius:12px;padding:16px 20px;display:flex;align-items:center;gap:14px;">
        <div style="width:42px;height:42px;border-radius:10px;background:rgba(100,116,139,.08);display:flex;align-items:center;justify-content:center;flex-shrink:0;">
            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="#64748b" stroke-width="1.8">
                <circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/>
            </svg>
        </div>
        <div>
            <div style="font-size:1.6rem;font-weight:700;color:#111827;line-height:1;">{{ $contas->where('ativo', false)->count() }}</div>
            <div style="font-size:.73rem;color:#9ca3af;margin-top:2px;">Inativas</div>
        </div>
    </div>

    <div style="background:#fff;border:1px solid #e5e7eb;border-radius:12px;padding:16px 20px;display:flex;align-items:center;gap:14px;">
        <div style="width:42px;height:42px;border-radius:10px;background:rgba(99,102,241,.08);display:flex;align-items:center;justify-content:center;flex-shrink:0;">
            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="#6366f1" stroke-width="1.8">
                <path d="M12 22C6.477 22 2 17.523 2 12S6.477 2 12 2s10 4.477 10 10"/><path d="M15 9H9v6h6V9z"/>
            </svg>
        </div>
        <div>
            <div style="font-size:1.6rem;font-weight:700;color:#111827;line-height:1;">{{ $contas->where('habilitar_pix_vendas', true)->count() }}</div>
            <div style="font-size:.73rem;color:#9ca3af;margin-top:2px;">Com Pix</div>
        </div>
    </div>

</div>

{{-- ── Cards ───────────────────────────────────────────────────────────────── --}}
@if($contas->isEmpty())
<div class="cb-empty">
    <svg width="48" height="48" viewBox="0 0 24 24" fill="none" stroke="#d1d5db" stroke-width="1.3" style="display:block;margin:0 auto 16px;">
        <rect x="3" y="3" width="18" height="18" rx="2"/><path d="M3 9h18M9 21V9"/>
    </svg>
    <h3>Nenhuma conta bancária cadastrada</h3>
    <p style="font-size:.85rem;margin-bottom:20px;">Cadastre a primeira conta para vincular às transações da empresa.</p>
    <button class="btn btn--primary" onclick="abrirModalNova()">
        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><path d="M12 5v14M5 12h14"/></svg>
        Nova Conta
    </button>
</div>
@else
<div class="cb-grid">
@foreach($contas as $cb)
@php
    $pixLabels = ['cnpj'=>'CNPJ','cpf'=>'CPF','telefone'=>'Telefone','email'=>'E-mail','aleatoria'=>'Chave Aleatória'];
@endphp
<div class="cb-card" id="cb-card-{{ $cb->id }}">

    {{-- Cabeçalho --}}
    <div class="cb-card__head">
        <div>
            <div class="cb-card__titulo">{{ $cb->titulo }}</div>
            <div class="cb-card__empresa">{{ $cb->empresa?->nome_fantasia ?? $cb->empresa?->razao_social }}</div>
        </div>
        <div class="cb-card__actions">
            <button class="cb-badge {{ $cb->ativo ? 'cb-badge--ativo' : 'cb-badge--inativo' }}"
                    onclick="toggleAtivo({{ $cb->id }}, this)"
                    title="{{ $cb->ativo ? 'Clique para desativar' : 'Clique para ativar' }}">
                <svg width="8" height="8" viewBox="0 0 8 8" fill="currentColor"><circle cx="4" cy="4" r="4"/></svg>
                {{ $cb->ativo ? 'Ativa' : 'Inativa' }}
            </button>
            <button class="cb-btn" onclick="abrirModalEditar({{ $cb->id }})">
                <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <path d="M11 4H4a2 2 0 00-2 2v14a2 2 0 002 2h14a2 2 0 002-2v-7"/>
                    <path d="M18.5 2.5a2.121 2.121 0 013 3L12 15l-4 1 1-4 9.5-9.5z"/>
                </svg>
                Editar
            </button>
            <button class="cb-btn cb-btn--danger" onclick="excluirConta({{ $cb->id }}, '{{ addslashes($cb->titulo) }}')">
                <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <polyline points="3 6 5 6 21 6"/><path d="M19 6l-1 14a2 2 0 01-2 2H8a2 2 0 01-2-2L5 6"/>
                    <path d="M10 11v6M14 11v6"/><path d="M9 6V4a1 1 0 011-1h4a1 1 0 011 1v2"/>
                </svg>
            </button>
        </div>
    </div>

    {{-- Detalhes --}}
    <div class="cb-card__body">
        @if($cb->banco)
        <div class="cb-row">
            <span class="cb-row__label">Banco</span>
            <span class="cb-row__value cb-row__value--mono">{{ $cb->banco }}</span>
        </div>
        @endif
        @if($cb->agencia)
        <div class="cb-row">
            <span class="cb-row__label">Agência / Dígito</span>
            <span class="cb-row__value cb-row__value--mono">{{ $cb->agencia }}</span>
        </div>
        @endif
        @if($cb->conta)
        <div class="cb-row">
            <span class="cb-row__label">Conta / Dígito</span>
            <span class="cb-row__value cb-row__value--mono">{{ $cb->conta }}</span>
        </div>
        @endif
        @if($cb->nome_titular)
        <div class="cb-row">
            <span class="cb-row__label">Titular</span>
            <span class="cb-row__value">{{ $cb->nome_titular }}</span>
        </div>
        @endif
        @if($cb->pix_chave)
        <div class="cb-row">
            <span class="cb-row__label">Pix ({{ $pixLabels[$cb->pix_tipo] ?? $cb->pix_tipo }})</span>
            <span class="cb-row__value cb-row__value--mono">{{ $cb->pix_chave }}</span>
        </div>
        @endif
    </div>

    {{-- Chips de status --}}
    <div class="cb-card__footer">
        <span class="cb-chip {{ $cb->permite_boleto ? 'cb-chip--on' : 'cb-chip--off' }}">
            <svg width="11" height="11" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5">
                @if($cb->permite_boleto)
                    <polyline points="20 6 9 17 4 12"/>
                @else
                    <line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/>
                @endif
            </svg>
            Boletos
        </span>
        <span class="cb-chip {{ $cb->habilitar_pix_vendas ? 'cb-chip--on' : 'cb-chip--off' }}">
            <svg width="11" height="11" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5">
                @if($cb->habilitar_pix_vendas)
                    <polyline points="20 6 9 17 4 12"/>
                @else
                    <line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/>
                @endif
            </svg>
            Pix nas Vendas
        </span>
    </div>

</div>
@endforeach
</div>
@endif

{{-- ── Modal: Nova / Editar Conta ──────────────────────────────────────────── --}}
<div id="modal-conta" class="cb-modal-wrap">
    <div class="cb-modal">

        <div class="cb-modal__head">
            <h3 id="modal-cb-titulo">Nova Conta Bancária</h3>
            <button onclick="fecharModal()" style="padding:4px;border-radius:6px;color:#9ca3af;background:none;border:none;cursor:pointer;">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M18 6L6 18M6 6l12 12"/></svg>
            </button>
        </div>

        <div class="cb-modal__body">
            <input type="hidden" id="cb-id">

            {{-- Título + Empresa (2 colunas) --}}
            <div style="display:grid;grid-template-columns:1fr 1fr;gap:14px;margin-bottom:16px;">
                <div class="form-group">
                    <label class="form-label">Título da conta <span style="color:#e63946">*</span></label>
                    <input type="text" id="cb-titulo" class="form-control" placeholder="Ex: Sicoob Principal" maxlength="100">
                </div>
                <div class="form-group">
                    <label class="form-label">Empresa <span style="color:#e63946">*</span></label>
                    <select id="cb-empresa" class="form-control">
                        <option value="">Selecione...</option>
                        @foreach($empresas as $emp)
                        <option value="{{ $emp->id }}">{{ $emp->nome_fantasia ?? $emp->razao_social }}</option>
                        @endforeach
                    </select>
                </div>
            </div>

            {{-- Banco --}}
            <div class="form-group" style="margin-bottom:16px;">
                <label class="form-label">Banco</label>
                <select id="cb-banco" class="form-control">
                    <option value="">Selecione o banco...</option>
                    @foreach($bancos as $cod => $nome)
                    <option value="{{ $nome }}">{{ $nome }}</option>
                    @endforeach
                </select>
            </div>

            {{-- Agência + Conta (2 colunas) --}}
            <div style="display:grid;grid-template-columns:1fr 1fr;gap:14px;margin-bottom:16px;">
                <div class="form-group">
                    <label class="form-label">Agência / Dígito</label>
                    <input type="text" id="cb-agencia" class="form-control" placeholder="Ex: 0001-5" maxlength="20">
                </div>
                <div class="form-group">
                    <label class="form-label">Conta Corrente / Dígito</label>
                    <input type="text" id="cb-conta" class="form-control" placeholder="Ex: 12345-6" maxlength="30">
                </div>
            </div>

            {{-- Nome Titular --}}
            <div class="form-group" style="margin-bottom:16px;">
                <label class="form-label">Nome do Titular</label>
                <input type="text" id="cb-titular" class="form-control" placeholder="Nome completo ou razão social" maxlength="100">
            </div>

            {{-- Pix (tipo + chave) --}}
            <div style="display:grid;grid-template-columns:1fr 1fr;gap:14px;margin-bottom:20px;">
                <div class="form-group">
                    <label class="form-label">Tipo de Chave Pix</label>
                    <select id="cb-pix-tipo" class="form-control" onchange="atualizarPlaceholderPix()">
                        <option value="">Sem Pix</option>
                        <option value="cnpj">CNPJ</option>
                        <option value="cpf">CPF</option>
                        <option value="telefone">Telefone</option>
                        <option value="email">E-mail</option>
                        <option value="aleatoria">Chave Aleatória</option>
                    </select>
                </div>
                <div class="form-group">
                    <label class="form-label">Chave Pix</label>
                    <input type="text" id="cb-pix-chave" class="form-control" placeholder="Informe a chave" maxlength="150">
                </div>
            </div>

            {{-- Switchers --}}
            <div style="border:1px solid #f1f5f9;border-radius:10px;padding:4px 16px;margin-bottom:20px;">
                <div class="sw-row">
                    <div class="sw-row__info">
                        <div class="sw-row__label">Ativar Conta</div>
                        <div class="sw-row__desc">Conta disponível para uso nas transações</div>
                    </div>
                    <label class="toggle-sw">
                        <input type="checkbox" id="cb-ativo" checked>
                        <span class="slider"></span>
                    </label>
                </div>
                <div class="sw-row">
                    <div class="sw-row__info">
                        <div class="sw-row__label">Permitir Emissão de Boletos</div>
                        <div class="sw-row__desc">Habilita geração de boletos vinculados a esta conta</div>
                    </div>
                    <label class="toggle-sw">
                        <input type="checkbox" id="cb-boleto">
                        <span class="slider"></span>
                    </label>
                </div>
                <div class="sw-row">
                    <div class="sw-row__info">
                        <div class="sw-row__label">Habilitar Pix nas Vendas</div>
                        <div class="sw-row__desc">Exibe QR Code Pix no checkout de vendas</div>
                    </div>
                    <label class="toggle-sw">
                        <input type="checkbox" id="cb-pix-vendas">
                        <span class="slider"></span>
                    </label>
                </div>
            </div>

            {{-- Ações --}}
            <div style="display:flex;gap:10px;padding-top:4px;">
                <button onclick="fecharModal()" class="btn btn--secondary" style="flex:1;">Cancelar</button>
                <button onclick="salvarConta()" class="btn btn--primary" style="flex:2;" id="btn-salvar-cb">
                    <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <path d="M19 21H5a2 2 0 01-2-2V5a2 2 0 012-2h11l5 5v11a2 2 0 01-2 2z"/>
                        <polyline points="17 21 17 13 7 13 7 21"/><polyline points="7 3 7 8 15 8"/>
                    </svg>
                    Salvar Conta
                </button>
            </div>
        </div>

    </div>
</div>

@endsection

@pushOnce('scripts')
<script>
const CB_ROUTES = {
    store  : '{{ route("contas-bancarias.store") }}',
    show   : (id) => `/contas-bancarias/${id}`,
    update : (id) => `/contas-bancarias/${id}`,
    destroy: (id) => `/contas-bancarias/${id}`,
    toggle : (id) => `/contas-bancarias/${id}/toggle`,
};

// ── Inicializar Select2 para Empresa ───────────────────────────────────────

document.addEventListener('DOMContentLoaded', () => {
    if (typeof $.fn.select2 !== 'undefined') {
        $('#cb-empresa').select2({
            dropdownParent: $('#modal-conta'),
            placeholder: 'Selecione a empresa...',
            allowClear: true,
        });
        $('#cb-banco').select2({
            dropdownParent: $('#modal-conta'),
            placeholder: 'Selecione o banco...',
            allowClear: true,
        });
    }
});

// ── Modal ──────────────────────────────────────────────────────────────────

function abrirModalNova() {
    document.getElementById('modal-cb-titulo').textContent = 'Nova Conta Bancária';
    document.getElementById('cb-id').value = '';
    limparForm();
    document.getElementById('modal-conta').classList.add('open');
    setTimeout(() => document.getElementById('cb-titulo').focus(), 100);
}

async function abrirModalEditar(id) {
    document.getElementById('modal-cb-titulo').textContent = 'Editar Conta Bancária';
    document.getElementById('modal-conta').classList.add('open');

    const { ok, data } = await ajax(CB_ROUTES.show(id), { method: 'GET' });
    if (!ok) { fecharModal(); Swal.fire({ icon: 'error', title: 'Erro ao carregar conta.' }); return; }

    const d = data.dados;
    document.getElementById('cb-id').value       = d.id;
    document.getElementById('cb-titulo').value   = d.titulo ?? '';
    document.getElementById('cb-agencia').value  = d.agencia ?? '';
    document.getElementById('cb-conta').value    = d.conta ?? '';
    document.getElementById('cb-titular').value  = d.nome_titular ?? '';
    document.getElementById('cb-pix-chave').value= d.pix_chave ?? '';
    document.getElementById('cb-ativo').checked          = !!d.ativo;
    document.getElementById('cb-boleto').checked         = !!d.permite_boleto;
    document.getElementById('cb-pix-vendas').checked     = !!d.habilitar_pix_vendas;

    // Select2 empresa
    if (typeof $.fn.select2 !== 'undefined') {
        $('#cb-empresa').val(d.empresa_id).trigger('change');
        $('#cb-banco').val(d.banco).trigger('change');
    } else {
        document.getElementById('cb-empresa').value = d.empresa_id ?? '';
        document.getElementById('cb-banco').value   = d.banco ?? '';
    }

    document.getElementById('cb-pix-tipo').value = d.pix_tipo ?? '';
    atualizarPlaceholderPix();
}

function fecharModal() {
    document.getElementById('modal-conta').classList.remove('open');
}

function limparForm() {
    ['cb-titulo','cb-agencia','cb-conta','cb-titular','cb-pix-chave'].forEach(id => {
        document.getElementById(id).value = '';
    });
    document.getElementById('cb-pix-tipo').value = '';
    document.getElementById('cb-ativo').checked      = true;
    document.getElementById('cb-boleto').checked     = false;
    document.getElementById('cb-pix-vendas').checked = false;
    atualizarPlaceholderPix();
    if (typeof $.fn.select2 !== 'undefined') {
        $('#cb-empresa').val('').trigger('change');
        $('#cb-banco').val('').trigger('change');
    } else {
        document.getElementById('cb-empresa').value = '';
        document.getElementById('cb-banco').value   = '';
    }
}

function atualizarPlaceholderPix() {
    const tipo = document.getElementById('cb-pix-tipo').value;
    const placeholders = {
        cnpj     : 'Ex: 12.345.678/0001-99',
        cpf      : 'Ex: 123.456.789-00',
        telefone : 'Ex: +5511999999999',
        email    : 'Ex: financeiro@empresa.com.br',
        aleatoria: 'Chave aleatória gerada pelo banco',
    };
    document.getElementById('cb-pix-chave').placeholder = placeholders[tipo] ?? 'Informe a chave';
}

// ── Salvar (criar / atualizar) ─────────────────────────────────────────────

async function salvarConta() {
    const id = document.getElementById('cb-id').value;

    const empresaEl = document.getElementById('cb-empresa');
    const empresaId = typeof $.fn.select2 !== 'undefined'
        ? $('#cb-empresa').val()
        : empresaEl.value;

    const bancoEl = document.getElementById('cb-banco');
    const banco = typeof $.fn.select2 !== 'undefined'
        ? $('#cb-banco').val()
        : bancoEl.value;

    const titulo = document.getElementById('cb-titulo').value.trim();

    if (!titulo) {
        Swal.fire({ icon: 'warning', title: 'Informe o título da conta.' });
        document.getElementById('cb-titulo').focus();
        return;
    }
    if (!empresaId) {
        Swal.fire({ icon: 'warning', title: 'Selecione a empresa.' });
        return;
    }

    const body = {
        empresa_id           : empresaId,
        titulo               : titulo,
        banco                : banco || null,
        agencia              : document.getElementById('cb-agencia').value.trim() || null,
        conta                : document.getElementById('cb-conta').value.trim() || null,
        nome_titular         : document.getElementById('cb-titular').value.trim() || null,
        pix_tipo             : document.getElementById('cb-pix-tipo').value || null,
        pix_chave            : document.getElementById('cb-pix-chave').value.trim() || null,
        ativo                : document.getElementById('cb-ativo').checked,
        permite_boleto       : document.getElementById('cb-boleto').checked,
        habilitar_pix_vendas : document.getElementById('cb-pix-vendas').checked,
    };

    const btn = document.getElementById('btn-salvar-cb');
    btn.disabled = true;
    btn.textContent = 'Salvando...';

    const url    = id ? CB_ROUTES.update(id) : CB_ROUTES.store;
    const method = id ? 'PUT' : 'POST';

    const { ok } = await ajax(url, { method, body });

    btn.disabled = false;
    btn.innerHTML = '<svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M19 21H5a2 2 0 01-2-2V5a2 2 0 012-2h11l5 5v11a2 2 0 01-2 2z"/><polyline points="17 21 17 13 7 13 7 21"/><polyline points="7 3 7 8 15 8"/></svg> Salvar Conta';

    if (ok) {
        fecharModal();
        Swal.fire({ icon: 'success', title: id ? 'Conta atualizada!' : 'Conta cadastrada!', timer: 1800, showConfirmButton: false, toast: true, position: 'top-end' });
        setTimeout(() => location.reload(), 1800);
    }
}

// ── Excluir ────────────────────────────────────────────────────────────────

async function excluirConta(id, titulo) {
    const result = await Swal.fire({
        icon              : 'warning',
        title             : 'Excluir conta bancária?',
        html              : `<span style="color:#374151">A conta <strong>${titulo}</strong> será removida permanentemente.</span>`,
        showCancelButton  : true,
        confirmButtonText : 'Sim, excluir',
        cancelButtonText  : 'Cancelar',
        confirmButtonColor: '#ef4444',
    });

    if (!result.isConfirmed) return;

    const { ok } = await ajax(CB_ROUTES.destroy(id), { method: 'DELETE' });

    if (ok) {
        document.getElementById(`cb-card-${id}`)?.remove();
        Swal.fire({ icon: 'success', title: 'Excluída com sucesso!', timer: 1800, showConfirmButton: false, toast: true, position: 'top-end' });
    }
}

// ── Toggle ativo ───────────────────────────────────────────────────────────

async function toggleAtivo(id, btn) {
    const { ok, data } = await ajax(CB_ROUTES.toggle(id), { method: 'PATCH' });
    if (!ok) return;

    const ativo = data.dados.ativo;
    btn.className = `cb-badge ${ativo ? 'cb-badge--ativo' : 'cb-badge--inativo'}`;
    btn.innerHTML = `<svg width="8" height="8" viewBox="0 0 8 8" fill="currentColor"><circle cx="4" cy="4" r="4"/></svg> ${ativo ? 'Ativa' : 'Inativa'}`;
    btn.title = ativo ? 'Clique para desativar' : 'Clique para ativar';

    Swal.fire({ icon: 'success', title: ativo ? 'Conta ativada' : 'Conta desativada', timer: 1500, showConfirmButton: false, toast: true, position: 'top-end' });
}

// ── Fechar modal ao clicar no overlay ──────────────────────────────────────

document.getElementById('modal-conta').addEventListener('click', function(e) {
    if (e.target === this) fecharModal();
});
</script>
@endPushOnce
