@extends('layouts.app')
@section('title', 'Cotação Online — WhatsApp')

@pushOnce('styles')
<style>
/* ── Layout ──────────────────────────────────────────────────── */
.cq-grid {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 18px;
    align-items: start;
}
@media(max-width: 860px) { .cq-grid { grid-template-columns: 1fr; } }

/* ── Bloco (card) ────────────────────────────────────────────── */
.cq-bloco {
    background: #fff;
    border: 1px solid #e5e7eb;
    border-radius: 14px;
    /* sem overflow:hidden para não cortar o dropdown absolutamente posicionado */
}
.cq-bloco__head {
    display: flex;
    align-items: center;
    gap: 10px;
    padding: 14px 18px;
    border-bottom: 1px solid #f1f5f9;
    border-radius: 14px 14px 0 0; /* arredonda apenas o topo */
}
.cq-bloco__icon {
    width: 34px; height: 34px;
    border-radius: 8px;
    display: flex; align-items: center; justify-content: center;
    flex-shrink: 0;
}
.cq-bloco__icon--oleo   { background: #fef9c3; color: #a16207; }
.cq-bloco__icon--filtro { background: #eff6ff; color: #1d4ed8; }
.cq-bloco__titulo { font-size: .9rem; font-weight: 700; color: #111827; }
.cq-bloco__sub    { font-size: .74rem; color: #9ca3af; margin-top: 1px; }
.cq-bloco__body   { padding: 16px 18px; }

/* ── Busca de produto ────────────────────────────────────────── */
.cq-busca { position: relative; margin-bottom: 10px; }
.cq-busca input { width: 100%; box-sizing: border-box; }
.cq-dropdown {
    position: absolute; top: calc(100% + 4px); left: 0; right: 0;
    background: #fff; border: 1px solid #e5e7eb; border-radius: 10px;
    box-shadow: 0 8px 24px rgba(0,0,0,.12);
    max-height: 260px; overflow-y: auto; z-index: 9999;
    display: none;
}
.cq-dropdown__item {
    display: flex; align-items: center; justify-content: space-between;
    padding: 9px 14px; cursor: pointer; gap: 8px;
    font-size: .82rem; border-bottom: 1px solid #f9fafb;
    transition: background .1s;
}
.cq-dropdown__item:last-child { border-bottom: none; }
.cq-dropdown__item:hover { background: #f0fdf4; }
.cq-dropdown__nome  { font-weight: 500; color: #111827; }
.cq-dropdown__marca { font-size: .72rem; color: #9ca3af; }
.cq-dropdown__preco { font-weight: 700; color: #10b981; white-space: nowrap; }
.cq-dropdown__estoque { font-size: .7rem; color: #9ca3af; }

/* ── Lista de itens selecionados ─────────────────────────────── */
.cq-lista { display: flex; flex-direction: column; gap: 8px; }
.cq-item {
    display: grid;
    grid-template-columns: 1fr auto auto;
    align-items: center;
    gap: 8px;
    background: #f8fafc;
    border: 1px solid #e5e7eb;
    border-radius: 9px;
    padding: 9px 12px;
}
.cq-item--oleo   { border-left: 3px solid #fbbf24; }
.cq-item--filtro { border-left: 3px solid #3b82f6; }
.cq-item__nome  { font-size: .82rem; font-weight: 600; color: #111827; }
.cq-item__preco { font-size: .72rem; color: #9ca3af; margin-top: 1px; }
.cq-item__qty   { display: flex; align-items: center; gap: 5px; }
.cq-item__qty input {
    width: 60px; text-align: center;
    padding: 4px 6px; border: 1px solid #e5e7eb;
    border-radius: 6px; font-size: .82rem; font-weight: 600;
    color: #111827; background: #fff;
}
.cq-item__sub   { font-size: .8rem; font-weight: 700; color: #111827; min-width: 70px; text-align: right; }
.cq-item__rm    { background: none; border: none; cursor: pointer; color: #d1d5db; padding: 3px; border-radius: 5px; display: flex; transition: color .12s; }
.cq-item__rm:hover { color: #dc2626; }

.cq-vazio {
    text-align: center; padding: 24px 16px; color: #9ca3af; font-size: .8rem;
    border: 1px dashed #e5e7eb; border-radius: 8px;
}

/* ── Preview da mensagem ─────────────────────────────────────── */
.cq-preview {
    background: #f0fdf4;
    border: 1px solid #bbf7d0;
    border-radius: 12px;
    padding: 16px 18px;
    font-family: 'Segoe UI', sans-serif;
    font-size: .85rem;
    line-height: 1.7;
    color: #14532d;
    white-space: pre-wrap;
    word-break: break-word;
    min-height: 140px;
}
.cq-preview--vazio { color: #9ca3af; font-style: italic; }

/* ── WhatsApp input ──────────────────────────────────────────── */
.cq-wpp-wrap { position: relative; }
.cq-wpp-wrap input { padding-left: 42px; }
.cq-wpp-icon {
    position: absolute; left: 12px; top: 50%; transform: translateY(-50%);
    color: #25d366; pointer-events: none;
}

/* ── Botões de ação ──────────────────────────────────────────── */
.cq-actions { display: flex; gap: 10px; flex-wrap: wrap; margin-top: 16px; }
</style>
@endPushOnce

@section('content')

<div class="page-header">
    <div>
        <h1 class="page-title">Cotação Online</h1>
        <p class="page-subtitle">Monte a cotação e envie direto pelo WhatsApp</p>
    </div>
    <a href="{{ route('orcamentos.index') }}" class="btn btn--secondary btn--sm">
        ← Voltar para Orçamentos
    </a>
</div>

{{-- ── WhatsApp do cliente ── --}}
<div class="card" style="margin-bottom:18px;">
    <div class="card__body" style="padding:16px 20px;">
        <div style="display:grid;grid-template-columns:1fr 1fr;gap:14px;align-items:end;">

            <div class="form-group" style="margin:0;">
                <label class="form-label">
                    <svg width="13" height="13" viewBox="0 0 24 24" fill="#25d366" style="vertical-align:-2px;margin-right:4px;"><path d="M17.472 14.382c-.297-.149-1.758-.867-2.03-.967-.273-.099-.471-.148-.67.15-.197.297-.767.966-.94 1.164-.173.199-.347.223-.644.075-.297-.15-1.255-.463-2.39-1.475-.883-.788-1.48-1.761-1.653-2.059-.173-.297-.018-.458.13-.606.134-.133.298-.347.446-.52.149-.174.198-.298.298-.497.099-.198.05-.371-.025-.52-.075-.149-.669-1.612-.916-2.207-.242-.579-.487-.5-.669-.51-.173-.008-.371-.01-.57-.01-.198 0-.52.074-.792.372-.272.297-1.04 1.016-1.04 2.479 0 1.462 1.065 2.875 1.213 3.074.149.198 2.096 3.2 5.077 4.487.709.306 1.262.489 1.694.625.712.227 1.36.195 1.871.118.571-.085 1.758-.719 2.006-1.413.248-.694.248-1.289.173-1.413-.074-.124-.272-.198-.57-.347m-5.421 7.403h-.004a9.87 9.87 0 01-5.031-1.378l-.361-.214-3.741.982.998-3.648-.235-.374a9.86 9.86 0 01-1.51-5.26c.001-5.45 4.436-9.884 9.888-9.884 2.64 0 5.122 1.03 6.988 2.898a9.825 9.825 0 012.893 6.994c-.003 5.45-4.437 9.884-9.885 9.884m8.413-18.297A11.815 11.815 0 0012.05 0C5.495 0 .16 5.335.157 11.892c0 2.096.547 4.142 1.588 5.945L.057 24l6.305-1.654a11.882 11.882 0 005.683 1.448h.005c6.554 0 11.89-5.335 11.893-11.893a11.821 11.821 0 00-3.48-8.413z"/></svg>
                    WhatsApp do Cliente
                </label>
                <div class="cq-wpp-wrap">
                    <span class="cq-wpp-icon">
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="#25d366"><path d="M17.472 14.382c-.297-.149-1.758-.867-2.03-.967-.273-.099-.471-.148-.67.15-.197.297-.767.966-.94 1.164-.173.199-.347.223-.644.075-.297-.15-1.255-.463-2.39-1.475-.883-.788-1.48-1.761-1.653-2.059-.173-.297-.018-.458.13-.606.134-.133.298-.347.446-.52.149-.174.198-.298.298-.497.099-.198.05-.371-.025-.52-.075-.149-.669-1.612-.916-2.207-.242-.579-.487-.5-.669-.51-.173-.008-.371-.01-.57-.01-.198 0-.52.074-.792.372-.272.297-1.04 1.016-1.04 2.479 0 1.462 1.065 2.875 1.213 3.074.149.198 2.096 3.2 5.077 4.487.709.306 1.262.489 1.694.625.712.227 1.36.195 1.871.118.571-.085 1.758-.719 2.006-1.413.248-.694.248-1.289.173-1.413-.074-.124-.272-.198-.57-.347m-5.421 7.403h-.004a9.87 9.87 0 01-5.031-1.378l-.361-.214-3.741.982.998-3.648-.235-.374a9.86 9.86 0 01-1.51-5.26c.001-5.45 4.436-9.884 9.888-9.884 2.64 0 5.122 1.03 6.988 2.898a9.825 9.825 0 012.893 6.994c-.003 5.45-4.437 9.884-9.885 9.884m8.413-18.297A11.815 11.815 0 0012.05 0C5.495 0 .16 5.335.157 11.892c0 2.096.547 4.142 1.588 5.945L.057 24l6.305-1.654a11.882 11.882 0 005.683 1.448h.005c6.554 0 11.89-5.335 11.893-11.893a11.821 11.821 0 00-3.48-8.413z"/></svg>
                    </span>
                    <input type="tel" id="input-whatsapp" class="form-control"
                           placeholder="(11) 99999-9999"
                           oninput="atualizarPreview()">
                </div>
            </div>

            <div class="form-group" style="margin:0;">
                <label class="form-label">Observação (opcional)</label>
                <input type="text" id="input-obs" class="form-control"
                       placeholder="Ex: Agendamento disponível de seg. a sex."
                       oninput="atualizarPreview()">
            </div>
        </div>
    </div>
</div>

{{-- ── Blocos de seleção ── --}}
<div class="cq-grid" style="margin-bottom:18px;">

    {{-- ── Lubrificantes ── --}}
    <div class="cq-bloco">
        <div class="cq-bloco__head">
            <div class="cq-bloco__icon cq-bloco__icon--oleo">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M7 16.3c2.2 0 4-1.83 4-4.05 0-1.16-.57-2.26-1.71-3.19S7.29 6.75 7 5.3c-.29 1.45-1.14 2.84-2.29 3.76S3 11.1 3 12.25c0 2.22 1.8 4.05 4 4.05z"/><path d="M12.56 6.6A10.97 10.97 0 0014 3.02c.5 2.5 2 4.9 4 6.5s3 3.5 3 5.5a6.98 6.98 0 01-11.91 4.97"/></svg>
            </div>
            <div>
                <div class="cq-bloco__titulo">Lubrificantes</div>
                <div class="cq-bloco__sub">Selecione as marcas disponíveis em estoque</div>
            </div>
            <div style="margin-left:auto;">
                <span id="conta-lubrificantes" style="background:#fef9c3;color:#a16207;padding:2px 8px;border-radius:20px;font-size:.72rem;font-weight:700;">0 itens</span>
            </div>
        </div>
        <div class="cq-bloco__body">
            <div class="cq-busca">
                <input type="text" id="busca-lubrificante" class="form-control"
                       placeholder="Buscar lubrificante... (ex: 5W30, Shell, Motul)"
                       oninput="buscar('lubrificante', this.value)"
                       autocomplete="off">
                <div id="dropdown-lubrificante" class="cq-dropdown"></div>
            </div>
            <div id="lista-lubrificantes" class="cq-lista">
                <div class="cq-vazio" id="vazio-lubrificante">
                    <svg width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="#d1d5db" stroke-width="1.5" style="margin:0 auto 8px;display:block;"><path d="M7 16.3c2.2 0 4-1.83 4-4.05 0-1.16-.57-2.26-1.71-3.19S7.29 6.75 7 5.3c-.29 1.45-1.14 2.84-2.29 3.76S3 11.1 3 12.25c0 2.22 1.8 4.05 4 4.05z"/></svg>
                    Nenhum lubrificante selecionado
                </div>
            </div>
        </div>
    </div>

    {{-- ── Filtros e Outros ── --}}
    <div class="cq-bloco">
        <div class="cq-bloco__head">
            <div class="cq-bloco__icon cq-bloco__icon--filtro">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polygon points="22 3 2 3 10 12.46 10 19 14 21 14 12.46 22 3"/></svg>
            </div>
            <div>
                <div class="cq-bloco__titulo">Filtros e Outros Itens</div>
                <div class="cq-bloco__sub">Filtro óleo, ar, combustível, etc.</div>
            </div>
            <div style="margin-left:auto;">
                <span id="conta-filtros" style="background:#eff6ff;color:#1d4ed8;padding:2px 8px;border-radius:20px;font-size:.72rem;font-weight:700;">0 itens</span>
            </div>
        </div>
        <div class="cq-bloco__body">
            <div class="cq-busca">
                <input type="text" id="busca-filtro" class="form-control"
                       placeholder="Buscar filtro... (ex: Filtro óleo, Mann W712)"
                       oninput="buscar('filtro', this.value)"
                       autocomplete="off">
                <div id="dropdown-filtro" class="cq-dropdown"></div>
            </div>
            <div id="lista-filtros" class="cq-lista">
                <div class="cq-vazio" id="vazio-filtro">
                    <svg width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="#d1d5db" stroke-width="1.5" style="margin:0 auto 8px;display:block;"><polygon points="22 3 2 3 10 12.46 10 19 14 21 14 12.46 22 3"/></svg>
                    Nenhum filtro selecionado
                </div>
            </div>

            {{-- Total dos filtros --}}
            <div id="filtros-total-wrap" style="display:none;margin-top:12px;padding:10px 12px;background:#eff6ff;border-radius:8px;display:flex;justify-content:space-between;font-size:.82rem;">
                <span style="color:#1d4ed8;font-weight:600;">Total dos filtros:</span>
                <span id="filtros-total-valor" style="font-weight:800;color:#1d4ed8;">R$ 0,00</span>
            </div>
        </div>
    </div>

</div>

{{-- ── Preview da Mensagem ── --}}
<div class="card" style="margin-bottom:18px;">
    <div class="card__body" style="padding:16px 20px;">
        <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:12px;">
            <div style="font-size:.85rem;font-weight:700;color:#111827;display:flex;align-items:center;gap:6px;">
                <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="#25d366" stroke-width="2"><path d="M21 15a2 2 0 01-2 2H7l-4 4V5a2 2 0 012-2h14a2 2 0 012 2z"/></svg>
                Prévia da mensagem
            </div>
            <button onclick="copiarMensagem()" class="btn btn--secondary btn--sm" id="btn-copiar" style="display:none;">
                <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="9" y="9" width="13" height="13" rx="2"/><path d="M5 15H4a2 2 0 01-2-2V4a2 2 0 012-2h9a2 2 0 012 2v1"/></svg>
                Copiar
            </button>
        </div>
        <div id="preview-mensagem" class="cq-preview cq-preview--vazio">
            Adicione ao menos um lubrificante para ver a prévia...
        </div>
    </div>
</div>

{{-- ── Ações ── --}}
<div class="cq-actions">
    <button class="btn btn--secondary" onclick="limpar()">
        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M3 6h18M19 6l-1 14H6L5 6M8 6V4a2 2 0 012-2h4a2 2 0 012 2v2"/></svg>
        Limpar tudo
    </button>
    <button class="btn btn--primary" id="btn-enviar" onclick="enviar()" style="min-width:200px;">
        <svg width="14" height="14" viewBox="0 0 24 24" fill="currentColor"><path d="M17.472 14.382c-.297-.149-1.758-.867-2.03-.967-.273-.099-.471-.148-.67.15-.197.297-.767.966-.94 1.164-.173.199-.347.223-.644.075-.297-.15-1.255-.463-2.39-1.475-.883-.788-1.48-1.761-1.653-2.059-.173-.297-.018-.458.13-.606.134-.133.298-.347.446-.52.149-.174.198-.298.298-.497.099-.198.05-.371-.025-.52-.075-.149-.669-1.612-.916-2.207-.242-.579-.487-.5-.669-.51-.173-.008-.371-.01-.57-.01-.198 0-.52.074-.792.372-.272.297-1.04 1.016-1.04 2.479 0 1.462 1.065 2.875 1.213 3.074.149.198 2.096 3.2 5.077 4.487.709.306 1.262.489 1.694.625.712.227 1.36.195 1.871.118.571-.085 1.758-.719 2.006-1.413.248-.694.248-1.289.173-1.413-.074-.124-.272-.198-.57-.347m-5.421 7.403h-.004a9.87 9.87 0 01-5.031-1.378l-.361-.214-3.741.982.998-3.648-.235-.374a9.86 9.86 0 01-1.51-5.26c.001-5.45 4.436-9.884 9.888-9.884 2.64 0 5.122 1.03 6.988 2.898a9.825 9.825 0 012.893 6.994c-.003 5.45-4.437 9.884-9.885 9.884m8.413-18.297A11.815 11.815 0 0012.05 0C5.495 0 .16 5.335.157 11.892c0 2.096.547 4.142 1.588 5.945L.057 24l6.305-1.654a11.882 11.882 0 005.683 1.448h.005c6.554 0 11.89-5.335 11.893-11.893a11.821 11.821 0 00-3.48-8.413z"/></svg>
        Enviar pelo WhatsApp
    </button>
</div>

@endsection

@pushOnce('scripts')
<script>
// ── Estado ─────────────────────────────────────────────────────────────────────
const estado = {
    lubrificantes: [], // [{id, titulo, marca, preco, quantidade}]
    filtros: [],       // [{id, titulo, marca, preco, quantidade}]
};

const ROTA_PRODUTOS = '{{ route("orcamentos.cotacao-online.produtos") }}';
const ROTA_ENVIAR   = '{{ route("orcamentos.cotacao-online.enviar") }}';
const CQ_CSRF       = document.querySelector('meta[name="csrf-token"]')?.content ?? '';

let debounceTimer = null;

// Guarda o HTML dos placeholders vazios antes de qualquer manipulação
const VAZIO_HTML = {
    lubrificantes: document.getElementById('vazio-lubrificante')?.outerHTML ?? '',
    filtros:       document.getElementById('vazio-filtro')?.outerHTML ?? '',
};

// ── Busca de produto (autocomplete) ────────────────────────────────────────────
function buscar(tipo, q) {
    clearTimeout(debounceTimer);
    const dropdown = document.getElementById(`dropdown-${tipo}`);
    if (q.length < 2) { dropdown.style.display = 'none'; return; }
    debounceTimer = setTimeout(async () => {
        try {
            const r = await fetch(`${ROTA_PRODUTOS}?q=${encodeURIComponent(q)}`, {
                credentials: 'same-origin',
                headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
            });

            if (!r.ok) { dropdown.style.display = 'none'; return; }

            const json = await r.json();
            // suporta resposta como array direto OU {sucesso, dados:[]}
            const lista = Array.isArray(json) ? json : (json.dados ?? []);

            if (!lista.length) {
                dropdown.innerHTML = `<div style="padding:12px 14px;color:#9ca3af;font-size:.82rem;text-align:center;">Nenhum produto encontrado para "<b>${q}</b>"</div>`;
                dropdown.style.display = 'block';
                return;
            }

            dropdown.innerHTML = lista.map(p => {
                // serializa de forma segura para uso no onclick
                const dados = encodeURIComponent(JSON.stringify(p));
                return `<div class="cq-dropdown__item" onclick="adicionarItem('${tipo}', JSON.parse(decodeURIComponent('${dados}')))">
                    <div style="flex:1;min-width:0;">
                        <div class="cq-dropdown__nome" style="white-space:normal;">${p.titulo}</div>
                        ${p.marca ? `<div class="cq-dropdown__marca">${p.marca}</div>` : ''}
                        <div class="cq-dropdown__estoque">Estoque: ${p.estoque}</div>
                    </div>
                    <div class="cq-dropdown__preco" style="flex-shrink:0;">R$ ${formatarNum(p.preco_venda)}</div>
                </div>`;
            }).join('');

            dropdown.style.display = 'block';
        } catch(e) {
            console.error('[CotacaoOnline] Erro na busca:', e);
            dropdown.style.display = 'none';
        }
    }, 300);
}

// Fecha dropdown ao clicar fora
document.addEventListener('click', e => {
    if (!e.target.closest('.cq-busca')) {
        document.querySelectorAll('.cq-dropdown').forEach(d => d.style.display = 'none');
    }
});

// ── Adicionar item ──────────────────────────────────────────────────────────────
function adicionarItem(tipo, produto) {
    const lista = estado[tipo === 'lubrificante' ? 'lubrificantes' : 'filtros'];

    // Evita duplicata
    if (lista.find(i => i.id === produto.id)) {
        document.getElementById(`busca-${tipo}`).value = '';
        document.getElementById(`dropdown-${tipo}`).style.display = 'none';
        return;
    }

    lista.push({ id: produto.id, titulo: produto.titulo, marca: produto.marca, preco: produto.preco_venda, quantidade: 1 });
    document.getElementById(`busca-${tipo}`).value = '';
    document.getElementById(`dropdown-${tipo}`).style.display = 'none';
    renderizarLista(tipo === 'lubrificante' ? 'lubrificantes' : 'filtros');
    atualizarPreview();
}

// ── Remover item ────────────────────────────────────────────────────────────────
function removerItem(tipo, id) {
    estado[tipo] = estado[tipo].filter(i => i.id !== id);
    renderizarLista(tipo);
    atualizarPreview();
}

// ── Atualizar quantidade ────────────────────────────────────────────────────────
function atualizarQtd(tipo, id, novaQtd) {
    const item = estado[tipo].find(i => i.id === id);
    if (item) { item.quantidade = parseFloat(novaQtd) || 1; }
    atualizarSubtotal(tipo, id);
    atualizarPreview();
}

function atualizarSubtotal(tipo, id) {
    const item = estado[tipo].find(i => i.id === id);
    if (!item) return;
    const el = document.getElementById(`sub-${tipo}-${id}`);
    if (el) el.textContent = 'R$ ' + formatarNum(item.preco * item.quantidade);
}

// ── Renderizar lista ────────────────────────────────────────────────────────────
function renderizarLista(tipo) {
    const lista = estado[tipo];
    const container = document.getElementById(`lista-${tipo}`);
    const conta     = document.getElementById(`conta-${tipo}`);
    const classe = tipo === 'lubrificantes' ? 'oleo' : 'filtro';

    conta.textContent = lista.length + (lista.length === 1 ? ' item' : ' itens');

    if (!lista.length) {
        container.innerHTML = VAZIO_HTML[tipo] ?? '';
        if (tipo === 'filtros') {
            document.getElementById('filtros-total-wrap').style.display = 'none';
        }
        return;
    }

    container.innerHTML = lista.map(item => `
        <div class="cq-item cq-item--${classe}" id="item-${tipo}-${item.id}">
            <div>
                <div class="cq-item__nome">${item.titulo}</div>
                <div class="cq-item__preco">R$ ${formatarNum(item.preco)} / un</div>
            </div>
            <div class="cq-item__qty">
                <button type="button" onclick="stepQtd('${tipo}', ${item.id}, -1)"
                        style="width:24px;height:24px;border:1px solid #e5e7eb;border-radius:5px;background:#fff;cursor:pointer;font-size:.9rem;display:flex;align-items:center;justify-content:center;">−</button>
                <input type="number" id="qty-${tipo}-${item.id}" min="0.01" step="0.5"
                       value="${item.quantidade}"
                       onchange="atualizarQtd('${tipo}', ${item.id}, this.value)"
                       oninput="atualizarQtd('${tipo}', ${item.id}, this.value)">
                <button type="button" onclick="stepQtd('${tipo}', ${item.id}, 1)"
                        style="width:24px;height:24px;border:1px solid #e5e7eb;border-radius:5px;background:#fff;cursor:pointer;font-size:.9rem;display:flex;align-items:center;justify-content:center;">+</button>
            </div>
            <div style="display:flex;align-items:center;gap:6px;">
                <span class="cq-item__sub" id="sub-${tipo}-${item.id}">R$ ${formatarNum(item.preco * item.quantidade)}</span>
                <button class="cq-item__rm" onclick="removerItem('${tipo}', ${item.id})" title="Remover">
                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
                </button>
            </div>
        </div>`).join('');

    if (tipo === 'filtros') {
        const totalFiltros = lista.reduce((s, i) => s + i.preco * i.quantidade, 0);
        const wrap = document.getElementById('filtros-total-wrap');
        wrap.style.display = 'flex';
        document.getElementById('filtros-total-valor').textContent = 'R$ ' + formatarNum(totalFiltros);
    }
}

function stepQtd(tipo, id, delta) {
    const input = document.getElementById(`qty-${tipo}-${id}`);
    const novo = Math.max(0.5, (parseFloat(input.value) || 1) + delta * 0.5);
    input.value = novo % 1 === 0 ? novo : novo.toFixed(1);
    atualizarQtd(tipo, id, input.value);
}

// ── Preview da mensagem ─────────────────────────────────────────────────────────
function atualizarPreview() {
    const el = document.getElementById('preview-mensagem');
    const btnCopiar = document.getElementById('btn-copiar');

    if (!estado.lubrificantes.length) {
        el.textContent = 'Adicione ao menos um lubrificante para ver a prévia...';
        el.classList.add('cq-preview--vazio');
        btnCopiar.style.display = 'none';
        return;
    }

    const filtrosTotal = estado.filtros.reduce((s, i) => s + i.preco * i.quantidade, 0);
    const obs = document.getElementById('input-obs').value.trim();
    const linhas = [];

    linhas.push('🔧 *COTAÇÃO DE TROCA DE ÓLEO*');
    linhas.push('');

    if (estado.lubrificantes.length === 1) {
        const l = estado.lubrificantes[0];
        const total = l.preco * l.quantidade + filtrosTotal;
        linhas.push(`📦 *${l.titulo}*`);
        linhas.push(`💰 Valor total: *R$ ${formatarNum(total)}*`);
    } else {
        linhas.push('📦 *Opções disponíveis em estoque:*');
        linhas.push('');
        estado.lubrificantes.forEach((l, idx) => {
            if (idx > 0) linhas.push('');
            const total = l.preco * l.quantidade + filtrosTotal;
            linhas.push(`• ${l.titulo} — *R$ ${formatarNum(total)}*`);
        });
    }

    if (estado.filtros.length) {
        linhas.push('');
        const nomes = estado.filtros.map(f => f.titulo).join(', ');
        linhas.push(`_✅ Valores já incluem: ${nomes}._`);
    }

    if (obs) { linhas.push(''); linhas.push(`📝 ${obs}`); }

    linhas.push('');
    linhas.push('Essa compra acumula cashback 😊');

    el.textContent = linhas.join('\n');
    el.classList.remove('cq-preview--vazio');
    btnCopiar.style.display = 'inline-flex';
}

// ── Copiar mensagem ─────────────────────────────────────────────────────────────
function copiarMensagem() {
    const txt = document.getElementById('preview-mensagem').textContent;
    navigator.clipboard.writeText(txt).then(() => {
        const btn = document.getElementById('btn-copiar');
        const orig = btn.innerHTML;
        btn.innerHTML = '✅ Copiado!';
        setTimeout(() => btn.innerHTML = orig, 2000);
    });
}

// ── Enviar ──────────────────────────────────────────────────────────────────────
async function enviar() {
    if (!estado.lubrificantes.length) {
        toast('Adicione ao menos um lubrificante.', 'erro'); return;
    }
    const wpp = document.getElementById('input-whatsapp').value.trim();
    if (!wpp) {
        toast('Informe o WhatsApp do cliente.', 'erro'); return;
    }

    const btn = document.getElementById('btn-enviar');
    btn.disabled = true;
    btn.innerHTML = `<span style="display:inline-block;width:14px;height:14px;border:2px solid rgba(255,255,255,.4);border-top-color:#fff;border-radius:50%;animation:spin .7s linear infinite;vertical-align:-2px;"></span> Enviando...`;

    const payload = {
        whatsapp: wpp,
        observacao: document.getElementById('input-obs').value.trim(),
        lubrificantes: estado.lubrificantes.map(i => ({ produto_id: i.id, quantidade: i.quantidade })),
        filtros: estado.filtros.map(i => ({ produto_id: i.id, quantidade: i.quantidade })),
    };

    try {
        const r    = await fetch(ROTA_ENVIAR, {
            method: 'POST',
            headers: { 'X-CSRF-TOKEN': CQ_CSRF, 'Content-Type': 'application/json', Accept: 'application/json' },
            body: JSON.stringify(payload),
        });
        const json = await r.json();

        if (json.sucesso) {
            toast(json.mensagem, 'sucesso');
            if (json.dados?.fallback) {
                // WhatsApp não configurado — mostrar modal de cópia
                mostrarModalCopia(json.dados.mensagem);
            }
        } else {
            const erros = json.erros ? Object.values(json.erros).flat().join('\n') : json.mensagem;
            toast(erros, 'erro');
        }
    } catch (e) {
        toast('Erro de comunicação com o servidor.', 'erro');
    } finally {
        btn.disabled = false;
        btn.innerHTML = `<svg width="14" height="14" viewBox="0 0 24 24" fill="currentColor"><path d="M17.472 14.382c-.297-.149-1.758-.867-2.03-.967-.273-.099-.471-.148-.67.15-.197.297-.767.966-.94 1.164-.173.199-.347.223-.644.075-.297-.15-1.255-.463-2.39-1.475-.883-.788-1.48-1.761-1.653-2.059-.173-.297-.018-.458.13-.606.134-.133.298-.347.446-.52.149-.174.198-.298.298-.497.099-.198.05-.371-.025-.52-.075-.149-.669-1.612-.916-2.207-.242-.579-.487-.5-.669-.51-.173-.008-.371-.01-.57-.01-.198 0-.52.074-.792.372-.272.297-1.04 1.016-1.04 2.479 0 1.462 1.065 2.875 1.213 3.074.149.198 2.096 3.2 5.077 4.487.709.306 1.262.489 1.694.625.712.227 1.36.195 1.871.118.571-.085 1.758-.719 2.006-1.413.248-.694.248-1.289.173-1.413-.074-.124-.272-.198-.57-.347m-5.421 7.403h-.004a9.87 9.87 0 01-5.031-1.378l-.361-.214-3.741.982.998-3.648-.235-.374a9.86 9.86 0 01-1.51-5.26c.001-5.45 4.436-9.884 9.888-9.884 2.64 0 5.122 1.03 6.988 2.898a9.825 9.825 0 012.893 6.994c-.003 5.45-4.437 9.884-9.885 9.884m8.413-18.297A11.815 11.815 0 0012.05 0C5.495 0 .16 5.335.157 11.892c0 2.096.547 4.142 1.588 5.945L.057 24l6.305-1.654a11.882 11.882 0 005.683 1.448h.005c6.554 0 11.89-5.335 11.893-11.893a11.821 11.821 0 00-3.48-8.413z"/></svg> Enviar pelo WhatsApp`;
    }
}

function mostrarModalCopia(mensagem) {
    if (window.Swal) {
        Swal.fire({
            title: '📋 Copie a mensagem',
            html: `<textarea id="swal-msg" style="width:100%;height:180px;font-size:.82rem;border:1px solid #e5e7eb;border-radius:8px;padding:10px;resize:none;">${mensagem}</textarea>`,
            showCancelButton: true,
            confirmButtonText: 'Copiar mensagem',
            cancelButtonText: 'Fechar',
            confirmButtonColor: '#25d366',
        }).then(r => {
            if (r.isConfirmed) {
                navigator.clipboard.writeText(mensagem);
                Swal.fire({ icon: 'success', title: 'Copiado!', timer: 1500, showConfirmButton: false });
            }
        });
    } else {
        prompt('Copie a mensagem abaixo:', mensagem);
    }
}

// ── Limpar tudo ─────────────────────────────────────────────────────────────────
function limpar() {
    estado.lubrificantes = [];
    estado.filtros = [];
    renderizarLista('lubrificantes');
    renderizarLista('filtros');
    document.getElementById('input-whatsapp').value = '';
    document.getElementById('input-obs').value = '';
    document.getElementById('busca-lubrificante').value = '';
    document.getElementById('busca-filtro').value = '';
    atualizarPreview();
}

// ── Toast helper ────────────────────────────────────────────────────────────────
function toast(msg, tipo) {
    if (window.Swal) {
        Swal.fire({ icon: tipo === 'erro' ? 'error' : 'success', title: msg, timer: 3000, showConfirmButton: false, toast: true, position: 'top-end' });
    } else { alert(msg); }
}

// ── Formatação ──────────────────────────────────────────────────────────────────
function formatarNum(n) {
    return Number(n).toFixed(2).replace('.', ',').replace(/\B(?=(\d{3})+(?!\d))/g, '.');
}

// ── CSS da animação de loading ──────────────────────────────────────────────────
const style = document.createElement('style');
style.textContent = '@keyframes spin { to { transform: rotate(360deg); } }';
document.head.appendChild(style);
</script>
@endPushOnce
