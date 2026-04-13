@extends('layouts.app')
@section('title', 'Operadoras de Cartão')

@pushOnce('styles')
<style>
/* ── Cards de operadora ───────────────────────────────────────── */
.op-grid {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(480px, 1fr));
    gap: 18px;
}
.op-card {
    background: #fff;
    border: 1px solid #e5e7eb;
    border-radius: 14px;
    overflow: hidden;
    transition: box-shadow .15s;
}
.op-card:hover { box-shadow: 0 4px 20px rgba(0,0,0,.07); }

.op-card__head {
    display: flex;
    align-items: center;
    justify-content: space-between;
    padding: 16px 20px;
    background: #0f172a;
    gap: 12px;
}
.op-card__nome {
    font-size: .95rem;
    font-weight: 700;
    color: #fff;
    letter-spacing: .04em;
    text-transform: uppercase;
}
.op-card__actions { display: flex; align-items: center; gap: 8px; }

.op-badge {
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
.op-badge--ativo   { background: rgba(16,185,129,.15); color: #10b981; }
.op-badge--inativo { background: rgba(156,163,175,.15); color: #9ca3af; }
.op-badge:hover { opacity: .75; }

.op-btn {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    padding: 6px 14px;
    border-radius: 7px;
    font-size: .78rem;
    font-weight: 500;
    cursor: pointer;
    border: 1px solid rgba(255,255,255,.2);
    background: rgba(255,255,255,.08);
    color: #fff;
    transition: background .15s;
}
.op-btn:hover { background: rgba(255,255,255,.18); }
.op-btn--danger { border-color: rgba(239,68,68,.4); color: #fca5a5; }
.op-btn--danger:hover { background: rgba(239,68,68,.15); }

/* ── Grade de taxas ────────────────────────────────────────────── */
.op-taxas {
    display: grid;
    grid-template-columns: 1fr 1fr;
    padding: 0 4px 8px;
}
.op-taxa-row {
    display: flex;
    align-items: center;
    justify-content: space-between;
    padding: 7px 16px;
    border-bottom: 1px solid #f1f5f9;
    font-size: .82rem;
    gap: 8px;
}
.op-taxa-row:last-child { border-bottom: none; }
.op-taxa-label { color: #6b7280; }
.op-taxa-valor { font-weight: 600; font-family: 'DM Mono', monospace; font-size: .8rem; }
.op-taxa-valor--zero  { color: #10b981; }
.op-taxa-valor--pago  { color: #e63946; }

/* ── Modal ──────────────────────────────────────────────────────── */
.op-modal-wrap {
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
.op-modal-wrap.open { display: flex; }
.op-modal {
    background: #fff;
    border-radius: 14px;
    width: 100%;
    max-width: 700px;
    box-shadow: 0 20px 60px rgba(0,0,0,.2);
    overflow: hidden;
}
.op-modal__head {
    display: flex;
    align-items: center;
    justify-content: space-between;
    padding: 18px 24px;
    border-bottom: 1px solid #f1f5f9;
}
.op-modal__head h3 { font-size:.95rem; font-weight:600; color:#111827; }
.op-modal__body { padding: 24px; }

/* ── Inputs de taxa ─────────────────────────────────────────────── */
.taxa-section-title {
    font-size: .72rem;
    font-weight: 700;
    text-transform: uppercase;
    letter-spacing: .06em;
    color: #9ca3af;
    margin: 0 0 12px;
}
.taxa-grid {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(130px, 1fr));
    gap: 10px;
    margin-bottom: 20px;
}
.taxa-field label {
    display: block;
    font-size: .72rem;
    color: #6b7280;
    margin-bottom: 4px;
    font-weight: 500;
}
.taxa-field input {
    width: 100%;
    padding: 7px 10px;
    border: 1px solid #e5e7eb;
    border-radius: 7px;
    font-family: 'DM Mono', monospace;
    font-size: .82rem;
    color: #111827;
    background: #fff;
    transition: border-color .15s;
    text-align: right;
}
.taxa-field input:focus {
    outline: none;
    border-color: #e63946;
    box-shadow: 0 0 0 3px rgba(230,57,70,.08);
}
.taxa-field input::placeholder { color: #d1d5db; }

.op-empty {
    background: #fff;
    border: 1px dashed #e5e7eb;
    border-radius: 14px;
    padding: 64px 24px;
    text-align: center;
    color: #9ca3af;
}
.op-empty svg { display: block; margin: 0 auto 16px; }
.op-empty h3 { font-size: 1rem; font-weight: 600; color: #374151; margin-bottom: 6px; }
</style>
@endPushOnce

@section('content')

{{-- ── Cabeçalho ──────────────────────────────────────────────────────────── --}}
<div class="page-header">
    <div>
        <h1 class="page-title">Operadoras de Cartão</h1>
        <p class="page-subtitle">Gerencie as máquinas de cartão e suas taxas por modalidade e parcelamento</p>
    </div>
    <button class="btn btn--primary" onclick="abrirModalNova()">
        <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><path d="M12 5v14M5 12h14"/></svg>
        Nova Operadora
    </button>
</div>

{{-- ── Stats ──────────────────────────────────────────────────────────────── --}}
<div style="display:grid;grid-template-columns:repeat(auto-fill,minmax(160px,1fr));gap:14px;margin-bottom:24px;">

    <div style="background:#fff;border:1px solid #e5e7eb;border-radius:12px;padding:16px 20px;display:flex;align-items:center;gap:14px;">
        <div style="width:42px;height:42px;border-radius:10px;background:rgba(230,57,70,.08);display:flex;align-items:center;justify-content:center;flex-shrink:0;">
            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="#e63946" stroke-width="1.8">
                <rect x="1" y="4" width="22" height="16" rx="2"/><line x1="1" y1="10" x2="23" y2="10"/>
            </svg>
        </div>
        <div>
            <div style="font-size:1.6rem;font-weight:700;color:#111827;line-height:1;">{{ $operadoras->count() }}</div>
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
            <div style="font-size:1.6rem;font-weight:700;color:#111827;line-height:1;">{{ $operadoras->where('ativo', true)->count() }}</div>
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
            <div style="font-size:1.6rem;font-weight:700;color:#111827;line-height:1;">{{ $operadoras->where('ativo', false)->count() }}</div>
            <div style="font-size:.73rem;color:#9ca3af;margin-top:2px;">Inativas</div>
        </div>
    </div>

</div>

{{-- ── Cards de operadoras ─────────────────────────────────────────────────── --}}
@if($operadoras->isEmpty())
<div class="op-empty">
    <svg width="48" height="48" viewBox="0 0 24 24" fill="none" stroke="#d1d5db" stroke-width="1.3">
        <rect x="1" y="4" width="22" height="16" rx="2"/><line x1="1" y1="10" x2="23" y2="10"/>
    </svg>
    <h3>Nenhuma operadora cadastrada</h3>
    <p style="font-size:.85rem;margin-bottom:20px;">Cadastre a primeira máquina de cartão e suas taxas por modalidade.</p>
    <button class="btn btn--primary" onclick="abrirModalNova()">
        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><path d="M12 5v14M5 12h14"/></svg>
        Nova Operadora
    </button>
</div>
@else
<div class="op-grid">
@foreach($operadoras as $op)
    @php
        $taxIdx  = $op->taxas->keyBy(fn($t) => $t->tipo . '_' . $t->parcelas);
        $tDebito = (float) ($taxIdx->get('debito_1')?->taxa_percentual ?? 0);
        $tCv     = (float) ($taxIdx->get('credito_vista_1')?->taxa_percentual ?? 0);
        $tCp     = fn(int $p) => (float) ($taxIdx->get("credito_parcelado_{$p}")?->taxa_percentual ?? 0);

        $taxaFmt = fn(float $v) => number_format($v, 2, ',', '.') . '%';
        $taxaClass = fn(float $v) => $v > 0 ? 'op-taxa-valor--pago' : 'op-taxa-valor--zero';
    @endphp

    <div class="op-card" id="op-card-{{ $op->id }}">

        {{-- Cabeçalho do card --}}
        <div class="op-card__head">
            <span class="op-card__nome">{{ $op->nome }}</span>
            <div class="op-card__actions">
                {{-- Status toggle --}}
                <button class="op-badge {{ $op->ativo ? 'op-badge--ativo' : 'op-badge--inativo' }}"
                        onclick="toggleAtivo({{ $op->id }}, this)"
                        title="{{ $op->ativo ? 'Clique para desativar' : 'Clique para ativar' }}">
                    <svg width="8" height="8" viewBox="0 0 8 8" fill="currentColor"><circle cx="4" cy="4" r="4"/></svg>
                    {{ $op->ativo ? 'Ativa' : 'Inativa' }}
                </button>

                {{-- Editar --}}
                <button class="op-btn" onclick="abrirModalEditar({{ $op->id }})">
                    <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <path d="M11 4H4a2 2 0 00-2 2v14a2 2 0 002 2h14a2 2 0 002-2v-7"/>
                        <path d="M18.5 2.5a2.121 2.121 0 013 3L12 15l-4 1 1-4 9.5-9.5z"/>
                    </svg>
                    Editar
                </button>

                {{-- Excluir --}}
                <button class="op-btn op-btn--danger" onclick="excluirOperadora({{ $op->id }}, '{{ addslashes($op->nome) }}')">
                    <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <polyline points="3 6 5 6 21 6"/><path d="M19 6l-1 14a2 2 0 01-2 2H8a2 2 0 01-2-2L5 6"/>
                        <path d="M10 11v6M14 11v6"/><path d="M9 6V4a1 1 0 011-1h4a1 1 0 011 1v2"/>
                    </svg>
                </button>
            </div>
        </div>

        {{-- Grade de taxas --}}
        <div class="op-taxas">

            {{-- Coluna esquerda: PIX/Dinheiro, Débito, Crédito 1x-5x --}}
            <div>
                <div class="op-taxa-row">
                    <span class="op-taxa-label">PIX / Dinheiro</span>
                    <span class="op-taxa-valor op-taxa-valor--zero">0,00%</span>
                </div>
                <div class="op-taxa-row">
                    <span class="op-taxa-label">Débito</span>
                    <span class="op-taxa-valor {{ $taxaClass($tDebito) }}">{{ $taxaFmt($tDebito) }}</span>
                </div>
                <div class="op-taxa-row">
                    <span class="op-taxa-label">Crédito 1x</span>
                    <span class="op-taxa-valor {{ $taxaClass($tCv) }}">{{ $taxaFmt($tCv) }}</span>
                </div>
                @foreach([2,3,4,5,6] as $p)
                <div class="op-taxa-row">
                    <span class="op-taxa-label">Crédito {{ $p }}x</span>
                    <span class="op-taxa-valor {{ $taxaClass($tCp($p)) }}">{{ $taxaFmt($tCp($p)) }}</span>
                </div>
                @endforeach
            </div>

            {{-- Coluna direita: Crédito 7x-12x --}}
            <div>
                @foreach([7,8,9,10,11,12] as $p)
                <div class="op-taxa-row">
                    <span class="op-taxa-label">Crédito {{ $p }}x</span>
                    <span class="op-taxa-valor {{ $taxaClass($tCp($p)) }}">{{ $taxaFmt($tCp($p)) }}</span>
                </div>
                @endforeach
                {{-- Espaço extra para alinhar verticalmente --}}
                <div class="op-taxa-row" style="visibility:hidden;"><span>—</span></div>
                <div class="op-taxa-row" style="visibility:hidden;"><span>—</span></div>
            </div>

        </div>{{-- /.op-taxas --}}
    </div>{{-- /.op-card --}}
@endforeach
</div>
@endif

{{-- ── Modal: Nova / Editar Operadora ──────────────────────────────────────── --}}
<div id="modal-operadora" class="op-modal-wrap">
    <div class="op-modal">

        <div class="op-modal__head">
            <h3 id="modal-op-titulo">Nova Operadora de Cartão</h3>
            <button onclick="fecharModalOp()" style="padding:4px;border-radius:6px;color:#9ca3af;background:none;border:none;cursor:pointer;">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M18 6L6 18M6 6l12 12"/></svg>
            </button>
        </div>

        <div class="op-modal__body">
            <input type="hidden" id="op-id" value="">

            {{-- Nome --}}
            <div class="form-group" style="margin-bottom:20px;">
                <label class="form-label">Nome da operadora <span style="color:#e63946">*</span></label>
                <input type="text" id="op-nome" class="form-control" placeholder="Ex: InfinitePay, Stone, PagSeguro..." maxlength="80">
            </div>

            <p class="taxa-section-title">Taxas por modalidade (%)</p>

            {{-- Débito + Crédito 1x --}}
            <div class="taxa-grid" style="grid-template-columns:1fr 1fr;margin-bottom:20px;">
                <div class="taxa-field">
                    <label>Débito</label>
                    <input type="number" id="taxa-debito" min="0" max="100" step="0.01" placeholder="0,00">
                </div>
                <div class="taxa-field">
                    <label>Crédito 1x (à vista)</label>
                    <input type="number" id="taxa-credito-vista" min="0" max="100" step="0.01" placeholder="0,00">
                </div>
            </div>

            <p class="taxa-section-title">Crédito parcelado</p>

            {{-- Crédito 2x-12x --}}
            <div class="taxa-grid">
                @foreach(range(2, 12) as $p)
                <div class="taxa-field">
                    <label>Crédito {{ $p }}x</label>
                    <input type="number" id="taxa-credito-{{ $p }}" min="0" max="100" step="0.01" placeholder="0,00">
                </div>
                @endforeach
            </div>

            {{-- Ações --}}
            <div style="display:flex;gap:10px;margin-top:24px;padding-top:20px;border-top:1px solid #f1f5f9;">
                <button onclick="fecharModalOp()" class="btn btn--secondary" style="flex:1;">Cancelar</button>
                <button onclick="salvarOperadora()" class="btn btn--primary" style="flex:2;" id="btn-salvar-op">
                    <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M19 21H5a2 2 0 01-2-2V5a2 2 0 012-2h11l5 5v11a2 2 0 01-2 2z"/><polyline points="17 21 17 13 7 13 7 21"/><polyline points="7 3 7 8 15 8"/></svg>
                    Salvar Operadora
                </button>
            </div>
        </div>

    </div>
</div>

@endsection

@pushOnce('scripts')
<script>
const OP_ROUTES = {
    index   : '{{ route("operadoras-cartao.index") }}',
    store   : '{{ route("operadoras-cartao.store") }}',
    show    : (id) => `/operadoras-cartao/${id}`,
    update  : (id) => `/operadoras-cartao/${id}`,
    destroy : (id) => `/operadoras-cartao/${id}`,
    toggle  : (id) => `/operadoras-cartao/${id}/toggle`,
};

// ── Modal ──────────────────────────────────────────────────────────────────

function abrirModalNova() {
    document.getElementById('modal-op-titulo').textContent = 'Nova Operadora de Cartão';
    document.getElementById('op-id').value   = '';
    document.getElementById('op-nome').value = '';
    limparTaxas();
    document.getElementById('modal-operadora').classList.add('open');
    document.getElementById('op-nome').focus();
}

async function abrirModalEditar(id) {
    document.getElementById('modal-op-titulo').textContent = 'Editar Operadora';
    document.getElementById('modal-operadora').classList.add('open');

    const { ok, data } = await ajax(OP_ROUTES.show(id), { method: 'GET' });
    if (!ok) { fecharModalOp(); Swal.fire({ icon: 'error', title: 'Erro ao carregar operadora.' }); return; }

    const d = data.dados;
    document.getElementById('op-id').value            = d.id;
    document.getElementById('op-nome').value          = d.nome;
    document.getElementById('taxa-debito').value      = d.taxa_debito;
    document.getElementById('taxa-credito-vista').value = d.taxa_credito_vista;

    for (let p = 2; p <= 12; p++) {
        const el = document.getElementById(`taxa-credito-${p}`);
        if (el) el.value = d.taxa_credito[p] ?? 0;
    }
}

function fecharModalOp() {
    document.getElementById('modal-operadora').classList.remove('open');
}

function limparTaxas() {
    document.getElementById('taxa-debito').value       = '';
    document.getElementById('taxa-credito-vista').value = '';
    for (let p = 2; p <= 12; p++) {
        const el = document.getElementById(`taxa-credito-${p}`);
        if (el) el.value = '';
    }
}

// ── Salvar (criar / atualizar) ─────────────────────────────────────────────

async function salvarOperadora() {
    const id   = document.getElementById('op-id').value;
    const nome = document.getElementById('op-nome').value.trim();

    if (!nome) {
        Swal.fire({ icon: 'warning', title: 'Informe o nome da operadora.' });
        document.getElementById('op-nome').focus();
        return;
    }

    const taxaCredito = {};
    for (let p = 2; p <= 12; p++) {
        taxaCredito[p] = parseFloat(document.getElementById(`taxa-credito-${p}`)?.value ?? 0) || 0;
    }

    const body = {
        nome               : nome,
        taxa_debito        : parseFloat(document.getElementById('taxa-debito').value) || 0,
        taxa_credito_vista : parseFloat(document.getElementById('taxa-credito-vista').value) || 0,
        taxa_credito       : taxaCredito,
    };

    const btn = document.getElementById('btn-salvar-op');
    btn.disabled = true;
    btn.textContent = 'Salvando...';

    const url    = id ? OP_ROUTES.update(id) : OP_ROUTES.store;
    const method = id ? 'PUT' : 'POST';

    const { ok } = await ajax(url, { method, body });

    btn.disabled = false;
    btn.innerHTML = '<svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M19 21H5a2 2 0 01-2-2V5a2 2 0 012-2h11l5 5v11a2 2 0 01-2 2z"/><polyline points="17 21 17 13 7 13 7 21"/><polyline points="7 3 7 8 15 8"/></svg> Salvar Operadora';

    if (ok) {
        fecharModalOp();
        Swal.fire({ icon: 'success', title: id ? 'Operadora atualizada!' : 'Operadora cadastrada!', timer: 1800, showConfirmButton: false, toast: true, position: 'top-end' });
        setTimeout(() => location.reload(), 1800);
    }
}

// ── Excluir ────────────────────────────────────────────────────────────────

async function excluirOperadora(id, nome) {
    const result = await Swal.fire({
        icon              : 'warning',
        title             : 'Excluir operadora?',
        html              : `<span style="color:#374151">A operadora <strong>${nome}</strong> e todas as suas taxas serão removidas permanentemente.</span>`,
        showCancelButton  : true,
        confirmButtonText : 'Sim, excluir',
        cancelButtonText  : 'Cancelar',
        confirmButtonColor: '#ef4444',
    });

    if (!result.isConfirmed) return;

    const { ok } = await ajax(OP_ROUTES.destroy(id), { method: 'DELETE' });

    if (ok) {
        document.getElementById(`op-card-${id}`)?.remove();
        Swal.fire({ icon: 'success', title: 'Excluída com sucesso!', timer: 1800, showConfirmButton: false, toast: true, position: 'top-end' });
    }
}

// ── Toggle ativo ───────────────────────────────────────────────────────────

async function toggleAtivo(id, btn) {
    const { ok, data } = await ajax(OP_ROUTES.toggle(id), { method: 'PATCH' });
    if (!ok) return;

    const ativo = data.dados.ativo;
    btn.className = `op-badge ${ativo ? 'op-badge--ativo' : 'op-badge--inativo'}`;
    btn.innerHTML = `<svg width="8" height="8" viewBox="0 0 8 8" fill="currentColor"><circle cx="4" cy="4" r="4"/></svg> ${ativo ? 'Ativa' : 'Inativa'}`;
    btn.title = ativo ? 'Clique para desativar' : 'Clique para ativar';

    Swal.fire({ icon: 'success', title: ativo ? 'Operadora ativada' : 'Operadora desativada', timer: 1500, showConfirmButton: false, toast: true, position: 'top-end' });
}

// ── Fechar modal ao clicar no overlay ──────────────────────────────────────

document.getElementById('modal-operadora').addEventListener('click', function(e) {
    if (e.target === this) fecharModalOp();
});
</script>
@endPushOnce
