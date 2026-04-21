@extends('layouts.app')
@section('title', 'Compras')

@pushOnce('styles')
<style>
.status-nf{display:inline-flex;align-items:center;gap:4px;padding:3px 9px;border-radius:20px;font-size:.72rem;font-weight:700;}
.manifesto-ciente{background:rgba(59,130,246,.1);color:#1e3a8a;}
.manifesto-autorizado{background:rgba(16,185,129,.1);color:#065f46;}
.manifesto-desconhecido{background:rgba(239,68,68,.1);color:#991b1b;}
.manifesto-nao_realizada{background:#f1f5f9;color:#9ca3af;}
.btn-ac{padding:4px 8px;border-radius:6px;border:1px solid #e5e7eb;background:#fff;cursor:pointer;color:#6b7280;font-size:.75rem;display:inline-flex;align-items:center;gap:4px;transition:all .12s;}
.btn-ac:hover{border-color:#e63946;color:#e63946;}
.filtro-btn{padding:6px 12px;border-radius:8px;border:1px solid #e5e7eb;background:#fff;font-size:.78rem;cursor:pointer;color:#374151;text-decoration:none;display:inline-flex;align-items:center;transition:all .12s;}
.filtro-btn:hover,.filtro-btn.ativo{border-color:#e63946;color:#e63946;background:#fff5f5;}
</style>
@endPushOnce

@section('content')

<div class="page-header">
    <div>
        <h1 class="page-title">Notas Fiscais de Entrada</h1>
        <p class="page-subtitle">{{ $compras->total() }} nota(s) processada(s)</p>
    </div>
    <div style="display:flex;gap:8px;">
        <a href="{{ route('compras.xml-manual') }}" class="btn btn--secondary btn--sm">
            <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="21 15 21 19 3 19 3 15"/><polyline points="7 10 12 15 17 10"/><line x1="12" y1="15" x2="12" y2="3"/></svg>
            Importar XML
        </a>
        <a href="{{ route('compras.radar') }}" class="btn btn--secondary btn--sm">
            <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="2"/><path d="M16.24 7.76a6 6 0 010 8.49m-8.48-.01a6 6 0 010-8.49m11.31-2.82a10 10 0 010 14.14m-14.14 0a10 10 0 010-14.14"/></svg>
            Radar XML
        </a>
        <a href="{{ route('compras.entrada') }}" class="btn btn--primary btn--sm">
            <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 5v14M5 12h14"/></svg>
            Nova Entrada
        </a>
    </div>
</div>

{{-- Filtros --}}
<div class="card" style="margin-bottom:18px;">
    <div class="card__body" style="padding:13px 18px;">
        <form method="GET" style="display:flex;gap:8px;flex-wrap:wrap;align-items:center;">
            <div style="display:flex;gap:5px;">
                <a href="{{ route('compras.index') }}" class="filtro-btn {{ !request('periodo') ? 'ativo' : '' }}">Todas</a>
                <a href="{{ route('compras.index', ['periodo' => 'hoje']) }}" class="filtro-btn {{ request('periodo') === 'hoje' ? 'ativo' : '' }}">Hoje</a>
                <a href="{{ route('compras.index', ['periodo' => 'mes']) }}" class="filtro-btn {{ request('periodo') === 'mes' ? 'ativo' : '' }}">Este mês</a>
                <a href="{{ route('compras.index', ['periodo' => 'ano']) }}" class="filtro-btn {{ request('periodo') === 'ano' ? 'ativo' : '' }}">Este ano</a>
            </div>
            <div style="width:1px;height:22px;background:#e5e7eb;"></div>
            <input type="text" name="busca" class="form-control" placeholder="Nº NF, chave acesso, fornecedor..."
                   value="{{ request('busca') }}" style="height:34px;flex:2;min-width:180px;">
            @if(request('periodo'))<input type="hidden" name="periodo" value="{{ request('periodo') }}">@endif
            <button type="submit" class="btn btn--primary btn--sm">Filtrar</button>
            <a href="{{ route('compras.index') }}" class="btn btn--secondary btn--sm">Limpar</a>
        </form>
    </div>
</div>

<div class="card">
    <div style="overflow-x:auto;">
        <table class="erp-table">
            <thead>
                <tr>
                    <th>NF / Série</th>
                    <th>Fornecedor</th>
                    <th>Chave de Acesso</th>
                    <th>Data Emissão</th>
                    <th>Entrada</th>
                    <th>Valor</th>
                    <th>Manifestação</th>
                    <th>Ações</th>
                </tr>
            </thead>
            <tbody>
                @forelse($compras as $compra)
                <tr>
                    <td>
                        <div style="font-family:'DM Mono',monospace;font-weight:700;font-size:.85rem;">{{ $compra->numero_nf ?? '—' }}</div>
                        @if($compra->serie_nf)<div style="font-size:.72rem;color:#9ca3af;">Série {{ $compra->serie_nf }}</div>@endif
                    </td>
                    <td>
                        <div style="font-weight:500;font-size:.85rem;">{{ $compra->fornecedor?->razao_social ?? '—' }}</div>
                        @if($compra->fornecedor?->cnpj)
                            <div style="font-size:.72rem;color:#9ca3af;font-family:'DM Mono',monospace;">{{ $compra->fornecedor->cnpj }}</div>
                        @endif
                    </td>
                    <td>
                        @if($compra->chave_acesso)
                            <div style="font-family:'DM Mono',monospace;font-size:.68rem;color:#374151;max-width:200px;word-break:break-all;">
                                {{ $compra->chave_acesso }}
                            </div>
                        @else
                            <span style="color:#d1d5db;">—</span>
                        @endif
                    </td>
                    <td style="font-size:.83rem;">{{ $compra->data_emissao?->format('d/m/Y') ?? '—' }}</td>
                    <td style="font-size:.83rem;color:#10b981;">{{ $compra->data_entrada?->format('d/m/Y H:i') ?? '—' }}</td>
                    <td>
                        <span style="font-weight:700;color:#111827;">R$ {{ number_format($compra->valor_total, 2, ',', '.') }}</span>
                    </td>
                    <td>
                        @php
                            $mClasses = ['ciente'=>'manifesto-ciente','autorizado'=>'manifesto-autorizado','desconhecido'=>'manifesto-desconhecido','nao_realizada'=>'manifesto-nao_realizada'];
                            $mLabels  = ['ciente'=>'Ciente','autorizado'=>'Autorizado','desconhecido'=>'Desconhecido','nao_realizada'=>'Não realizada'];
                        @endphp
                        <span class="status-nf {{ $mClasses[$compra->manifestacao] ?? '' }}">
                            {{ $mLabels[$compra->manifestacao] ?? $compra->manifestacao }}
                        </span>
                    </td>
                    <td>
                        <div style="display:flex;gap:4px;">
                            <button class="btn-ac" onclick="verCompra({{ $compra->id }})" title="Ver detalhes">
                                <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>
                                Ver
                            </button>
                            <button class="btn-ac" onclick="editarItensCompra({{ $compra->id }})" title="Editar itens / vincular produtos">
                                <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M11 4H4a2 2 0 00-2 2v14a2 2 0 002 2h14a2 2 0 002-2v-7"/><path d="M18.5 2.5a2.121 2.121 0 013 3L12 15l-4 1 1-4 9.5-9.5z"/></svg>
                                Editar
                            </button>
                            @if($compra->pdf_url)
                            <a href="{{ $compra->pdf_url }}" target="_blank" class="btn-ac" title="PDF">
                                <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M14 2H6a2 2 0 00-2 2v16a2 2 0 002 2h12a2 2 0 002-2V8z"/><polyline points="14 2 14 8 20 8"/></svg>
                            </a>
                            @endif
                        </div>
                    </td>
                </tr>
                @empty
                <tr>
                    <td colspan="8" style="text-align:center;padding:48px;color:#9ca3af;">
                        <svg width="40" height="40" viewBox="0 0 24 24" fill="none" stroke="#d1d5db" stroke-width="1.5" style="margin:0 auto 12px;display:block;">
                            <path d="M14 2H6a2 2 0 00-2 2v16a2 2 0 002 2h12a2 2 0 002-2V8z"/><polyline points="14 2 14 8 20 8"/>
                        </svg>
                        Nenhuma nota fiscal de entrada encontrada.
                        <div style="margin-top:10px;display:flex;gap:8px;justify-content:center;">
                            <a href="{{ route('compras.xml-manual') }}" class="btn btn--secondary btn--sm">Importar XML</a>
                            <a href="{{ route('compras.entrada') }}" class="btn btn--primary btn--sm">Entrada Manual</a>
                        </div>
                    </td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @if($compras->hasPages())
    <div style="padding:13px 18px;border-top:1px solid #f1f5f9;display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:10px;">
        <span style="font-size:.82rem;color:#9ca3af;">{{ $compras->firstItem() }}–{{ $compras->lastItem() }} de {{ $compras->total() }}</span>
        <div style="display:flex;gap:4px;">
            @if($compras->onFirstPage())<span class="btn btn--secondary btn--sm" style="opacity:.4;cursor:default;">‹</span>
            @else <a href="{{ $compras->previousPageUrl() }}" class="btn btn--secondary btn--sm">‹</a>@endif
            @foreach($compras->getUrlRange(max(1,$compras->currentPage()-2),min($compras->lastPage(),$compras->currentPage()+2)) as $page => $url)
                @if($page==$compras->currentPage())<span class="btn btn--primary btn--sm">{{ $page }}</span>
                @else <a href="{{ $url }}" class="btn btn--secondary btn--sm">{{ $page }}</a>@endif
            @endforeach
            @if($compras->hasMorePages())<a href="{{ $compras->nextPageUrl() }}" class="btn btn--secondary btn--sm">›</a>
            @else <span class="btn btn--secondary btn--sm" style="opacity:.4;cursor:default;">›</span>@endif
        </div>
    </div>
    @endif
</div>

{{-- Modal detalhes --}}
<div id="modal-compra-det" style="display:none;position:fixed;inset:0;background:rgba(0,0,0,.5);z-index:900;align-items:center;justify-content:center;">
    <div style="background:#fff;border-radius:16px;width:700px;max-width:96vw;max-height:88vh;overflow-y:auto;box-shadow:0 24px 64px rgba(0,0,0,.2);">
        <div style="display:flex;align-items:center;justify-content:space-between;padding:18px 22px;border-bottom:1px solid #e5e7eb;position:sticky;top:0;background:#fff;">
            <h3 id="compra-det-titulo" style="font-size:1rem;font-weight:600;">Detalhes da NF</h3>
            <button onclick="document.getElementById('modal-compra-det').style.display='none'" style="padding:4px;border-radius:6px;color:#9ca3af;">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M18 6L6 18M6 6l12 12"/></svg>
            </button>
        </div>
        <div id="compra-det-conteudo" style="padding:20px;"></div>
    </div>
</div>

{{-- Modal editar itens --}}
<div id="modal-editar-itens" style="display:none;position:fixed;inset:0;background:rgba(0,0,0,.5);z-index:901;align-items:center;justify-content:center;">
    <div style="background:#fff;border-radius:16px;width:820px;max-width:97vw;max-height:90vh;overflow-y:auto;box-shadow:0 24px 64px rgba(0,0,0,.2);">
        <div style="display:flex;align-items:center;justify-content:space-between;padding:18px 22px;border-bottom:1px solid #e5e7eb;position:sticky;top:0;background:#fff;z-index:1;">
            <div>
                <h3 id="edit-itens-titulo" style="font-size:1rem;font-weight:600;">Editar Itens da Compra</h3>
                <p style="font-size:.75rem;color:#9ca3af;margin-top:2px;">Corrija o vínculo dos produtos e os preços de custo</p>
            </div>
            <button onclick="fecharEditarItens()" style="padding:4px;border-radius:6px;color:#9ca3af;">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M18 6L6 18M6 6l12 12"/></svg>
            </button>
        </div>
        <div id="edit-itens-corpo" style="padding:20px 22px;"></div>
        <div style="padding:14px 22px;border-top:1px solid #e5e7eb;display:flex;justify-content:flex-end;gap:8px;position:sticky;bottom:0;background:#fff;">
            <button onclick="fecharEditarItens()" class="btn btn--secondary btn--sm">Cancelar</button>
            <button onclick="salvarEdicaoItens()" id="btn-salvar-itens" class="btn btn--primary btn--sm">Salvar alterações</button>
        </div>
    </div>
</div>

@pushOnce('scripts')
<script>
let _editCompraId = null;
let _editItensData = [];

async function editarItensCompra(id) {
    _editCompraId = id;
    _editItensData = [];
    document.getElementById('modal-editar-itens').style.display = 'flex';
    document.getElementById('edit-itens-corpo').innerHTML = '<div style="text-align:center;padding:40px;color:#9ca3af;">Carregando...</div>';

    const { ok, data } = await ajax(`/compras/${id}/editar-itens`, { method: 'GET' });
    if (!ok) {
        document.getElementById('edit-itens-corpo').innerHTML = '<div style="color:#ef4444;padding:20px;">Erro ao carregar.</div>';
        return;
    }

    const d = data.dados ?? {};
    document.getElementById('edit-itens-titulo').textContent = `Editar Itens — NF ${d.numero_nf ?? '?'} (${d.fornecedor ?? ''})`;
    _editItensData = d.itens ?? [];

    renderEditItens();
}

function renderEditItens() {
    if (!_editItensData.length) {
        document.getElementById('edit-itens-corpo').innerHTML = '<p style="color:#9ca3af;text-align:center;padding:24px;">Nenhum item encontrado.</p>';
        return;
    }

    const rows = _editItensData.map((it, idx) => `
        <tr>
            <td style="font-size:.82rem;">
                <div style="font-weight:500;">${it.descricao_xml}</div>
                ${it.codigo_xml ? `<div style="font-size:.68rem;color:#9ca3af;font-family:'DM Mono',monospace;">${it.codigo_xml}</div>` : ''}
            </td>
            <td style="text-align:center;font-size:.82rem;">${parseFloat(it.quantidade)} ${it.fator_conversao > 1 ? `<div style="font-size:.68rem;color:#9ca3af;">×${it.fator_conversao} = ${parseFloat(it.quantidade)*parseFloat(it.fator_conversao)} un</div>` : ''}</td>
            <td>
                <div style="display:flex;gap:6px;align-items:center;">
                    <input type="text" id="produto-busca-${idx}"
                        value="${it.produto_nome ?? ''}"
                        placeholder="Buscar produto..."
                        autocomplete="off"
                        oninput="buscarProdutoEdit(${idx}, this.value)"
                        style="height:30px;font-size:.78rem;padding:0 8px;border:1px solid #e5e7eb;border-radius:6px;width:100%;min-width:200px;">
                    <input type="hidden" id="produto-id-${idx}" value="${it.produto_id ?? ''}">
                    <div id="produto-sugestoes-${idx}" style="position:absolute;z-index:999;background:#fff;border:1px solid #e5e7eb;border-radius:8px;box-shadow:0 8px 24px rgba(0,0,0,.12);display:none;min-width:280px;max-height:200px;overflow-y:auto;"></div>
                </div>
            </td>
            <td>
                <input type="number" id="custo-${idx}" value="${parseFloat(it.preco_custo_editado ?? it.preco_unitario).toFixed(4)}"
                    step="0.0001" min="0"
                    style="height:30px;font-size:.78rem;padding:0 8px;border:1px solid #e5e7eb;border-radius:6px;width:90px;text-align:right;">
            </td>
        </tr>`).join('');

    document.getElementById('edit-itens-corpo').innerHTML = `
        <div style="background:#fef3c7;border:1px solid #fcd34d;border-radius:8px;padding:10px 14px;margin-bottom:16px;font-size:.78rem;color:#92400e;">
            ⚠️ Alterar o produto de um item <strong>reverte o estoque do produto anterior</strong> e <strong>incrementa o novo produto</strong>. Use com cuidado.
        </div>
        <div style="overflow-x:auto;">
        <table class="erp-table">
            <thead>
                <tr>
                    <th>Item da NF</th>
                    <th style="text-align:center;width:90px;">Qtd</th>
                    <th>Produto vinculado</th>
                    <th style="width:100px;">Custo unit.</th>
                </tr>
            </thead>
            <tbody>${rows}</tbody>
        </table></div>`;
}

let _buscaTimers = {};
async function buscarProdutoEdit(idx, q) {
    clearTimeout(_buscaTimers[idx]);
    const sugestoesEl = document.getElementById(`produto-sugestoes-${idx}`);

    if (q.length < 2) { sugestoesEl.style.display = 'none'; return; }

    _buscaTimers[idx] = setTimeout(async () => {
        const res = await fetch(`/compras/buscar-produto?q=${encodeURIComponent(q)}`);
        const json = await res.json();
        const results = json.results ?? [];

        if (!results.length) { sugestoesEl.style.display = 'none'; return; }

        sugestoesEl.innerHTML = results.map(p => `
            <div onclick="selecionarProdutoEdit(${idx}, ${p.id}, '${p.text.replace(/'/g, "\\'")}')"
                style="padding:8px 12px;cursor:pointer;font-size:.8rem;border-bottom:1px solid #f1f5f9;"
                onmouseover="this.style.background='#f9fafb'" onmouseout="this.style.background=''">
                <div style="font-weight:500;">${p.text}</div>
                ${p.codigo_fabricante ? `<div style="font-size:.68rem;color:#9ca3af;">${p.codigo_fabricante}</div>` : ''}
            </div>`).join('');

        sugestoesEl.style.display = 'block';

        // Posiciona abaixo do input
        const inputEl = document.getElementById(`produto-busca-${idx}`);
        const rect = inputEl.getBoundingClientRect();
        sugestoesEl.style.top = (rect.bottom + window.scrollY + 2) + 'px';
        sugestoesEl.style.left = rect.left + 'px';
        sugestoesEl.style.position = 'fixed';
        sugestoesEl.style.top = '';
        sugestoesEl.style.left = '';
    }, 300);
}

function selecionarProdutoEdit(idx, produtoId, produtoNome) {
    document.getElementById(`produto-id-${idx}`).value = produtoId;
    document.getElementById(`produto-busca-${idx}`).value = produtoNome;
    document.getElementById(`produto-sugestoes-${idx}`).style.display = 'none';
}

// Fecha sugestões ao clicar fora
document.addEventListener('click', e => {
    if (!e.target.closest('[id^="produto-busca-"]') && !e.target.closest('[id^="produto-sugestoes-"]')) {
        document.querySelectorAll('[id^="produto-sugestoes-"]').forEach(el => el.style.display = 'none');
    }
});

async function salvarEdicaoItens() {
    const btn = document.getElementById('btn-salvar-itens');
    btn.disabled = true;
    btn.textContent = 'Salvando...';

    const itens = _editItensData.map((it, idx) => ({
        id:                   it.id,
        produto_id:           document.getElementById(`produto-id-${idx}`).value || null,
        preco_custo_editado:  parseFloat(document.getElementById(`custo-${idx}`).value) || 0,
    }));

    const { ok, data } = await ajax(`/compras/${_editCompraId}/editar-itens`, {
        method: 'PATCH',
        body: JSON.stringify({ itens }),
    });

    btn.disabled = false;
    btn.textContent = 'Salvar alterações';

    if (ok) {
        fecharEditarItens();
        window.toast?.('Itens atualizados com sucesso!', 'success');
        setTimeout(() => location.reload(), 800);
    } else {
        window.toast?.(data?.mensagem ?? 'Erro ao salvar.', 'error');
    }
}

function fecharEditarItens() {
    document.getElementById('modal-editar-itens').style.display = 'none';
    _editCompraId = null;
    _editItensData = [];
}

async function verCompra(id) {
    document.getElementById('modal-compra-det').style.display = 'flex';
    document.getElementById('compra-det-conteudo').innerHTML = '<div style="text-align:center;padding:40px;color:#9ca3af;">Carregando...</div>';

    const { ok, data } = await ajax(`/compras/${id}/ver`, { method: 'GET' });
    if (!ok) { document.getElementById('compra-det-conteudo').innerHTML = '<div style="color:#ef4444;padding:20px;">Erro ao carregar.</div>'; return; }

    const d = data.dados ?? {};
    document.getElementById('compra-det-titulo').textContent = `NF ${d.numero_nf ?? '—'} — ${d.fornecedor?.razao_social ?? 'Sem fornecedor'}`;

    let itensHtml = (d.itens ?? []).map(i => `
        <tr>
            <td style="font-size:.82rem;">${i.descricao_xml}</td>
            <td style="font-size:.78rem;color:#9ca3af;font-family:'DM Mono',monospace;">${i.codigo_xml ?? '—'}</td>
            <td style="text-align:center;">${i.quantidade}</td>
            <td style="text-align:right;">R$ ${parseFloat(i.preco_unitario).toFixed(2).replace('.',',')}</td>
            <td style="text-align:right;font-weight:600;">R$ ${parseFloat(i.subtotal).toFixed(2).replace('.',',')}</td>
            <td style="font-size:.75rem;color:${i.produto_id ? '#10b981' : '#ef4444'};">
                ${i.produto_id ? '✅ ' + (i.produto_nome ?? 'Vinculado') : '⚠️ Sem vínculo'}
            </td>
        </tr>`).join('');

    let faturasHtml = (d.faturas ?? []).map(f => `
        <tr>
            <td>${f.numero}</td>
            <td>${f.vencimento}</td>
            <td style="font-weight:600;">R$ ${parseFloat(f.valor).toFixed(2).replace('.',',')}</td>
            <td><span style="font-size:.72rem;font-weight:700;padding:2px 8px;border-radius:10px;background:${f.status==='pago'?'#d1fae5':'#fef3c7'};color:${f.status==='pago'?'#065f46':'#92400e'};">${f.status}</span></td>
        </tr>`).join('');

    document.getElementById('compra-det-conteudo').innerHTML = `
        <div style="display:grid;grid-template-columns:repeat(3,1fr);gap:10px;background:#f9fafb;border-radius:10px;padding:12px;margin-bottom:16px;">
            <div><span style="font-size:.68rem;color:#9ca3af;display:block;font-weight:600;text-transform:uppercase;">Fornecedor</span><strong>${d.fornecedor?.razao_social ?? '—'}</strong></div>
            <div><span style="font-size:.68rem;color:#9ca3af;display:block;font-weight:600;text-transform:uppercase;">CNPJ</span>${d.fornecedor?.cnpj ?? '—'}</div>
            <div><span style="font-size:.68rem;color:#9ca3af;display:block;font-weight:600;text-transform:uppercase;">Data Emissão</span>${d.data_emissao ?? '—'}</div>
            <div><span style="font-size:.68rem;color:#9ca3af;display:block;font-weight:600;text-transform:uppercase;">Data Entrada</span>${d.data_entrada ?? '—'}</div>
            <div><span style="font-size:.68rem;color:#9ca3af;display:block;font-weight:600;text-transform:uppercase;">Valor Total</span><strong style="color:#e63946;">R$ ${parseFloat(d.valor_total ?? 0).toFixed(2).replace('.',',')}</strong></div>
            ${d.chave_acesso ? `<div style="grid-column:1/-1;"><span style="font-size:.68rem;color:#9ca3af;display:block;font-weight:600;text-transform:uppercase;">Chave de Acesso</span><code style="font-size:.7rem;font-family:'DM Mono',monospace;">${d.chave_acesso}</code></div>` : ''}
        </div>
        <p style="font-size:.78rem;font-weight:700;color:#374151;margin-bottom:8px;">Itens (${d.itens?.length ?? 0})</p>
        <div style="overflow-x:auto;margin-bottom:16px;">
        <table class="erp-table">
            <thead><tr><th>Descrição</th><th>Código</th><th style="text-align:center;">Qtd</th><th style="text-align:right;">Unit.</th><th style="text-align:right;">Subtotal</th><th>Produto</th></tr></thead>
            <tbody>${itensHtml || '<tr><td colspan="6" style="text-align:center;color:#d1d5db;padding:16px;">Sem itens</td></tr>'}</tbody>
        </table></div>
        ${faturasHtml ? `
        <p style="font-size:.78rem;font-weight:700;color:#374151;margin-bottom:8px;">Faturas</p>
        <table class="erp-table">
            <thead><tr><th>Nº</th><th>Vencimento</th><th>Valor</th><th>Status</th></tr></thead>
            <tbody>${faturasHtml}</tbody>
        </table>` : ''}`;
}
</script>
@endPushOnce

@endsection
