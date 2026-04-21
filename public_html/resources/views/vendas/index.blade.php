@extends('layouts.app')
@section('title', 'Vendas')

@pushOnce('styles')
<style>
/* ── Layout geral ─────────────────────────────────────────────────────────── */
.vd-totais {
    display: grid;
    grid-template-columns: repeat(3, 1fr);
    gap: 14px;
    margin-bottom: 18px;
}
@media(max-width:640px){ .vd-totais { grid-template-columns: 1fr; } }

.vd-card {
    background: #fff;
    border: 1px solid #e5e7eb;
    border-radius: 12px;
    padding: 16px 20px;
}
.vd-card__label {
    font-size: .72rem;
    color: #9ca3af;
    font-weight: 700;
    text-transform: uppercase;
    letter-spacing: .05em;
    margin-bottom: 4px;
}
.vd-card__valor {
    font-size: 1.5rem;
    font-weight: 800;
}
.vd-card--total  .vd-card__valor { color: #111827; }
.vd-card--pdv    .vd-card__valor { color: #2563eb; }
.vd-card--os     .vd-card__valor { color: #7c3aed; }
.vd-card__sub { font-size: .72rem; color: #9ca3af; margin-top: 2px; }

/* ── Filtros ──────────────────────────────────────────────────────────────── */
.filtro-bar {
    background: #fff;
    border: 1px solid #e5e7eb;
    border-radius: 12px;
    padding: 14px 18px;
    margin-bottom: 16px;
}
.filtro-grupo { display: flex; gap: 6px; flex-wrap: wrap; align-items: center; margin-bottom: 10px; }
.filtro-grupo:last-child { margin-bottom: 0; }

.fp-btn {
    padding: 6px 13px;
    border-radius: 8px;
    border: 1px solid #e5e7eb;
    background: #fff;
    font-size: .78rem;
    font-weight: 500;
    cursor: pointer;
    color: #374151;
    text-decoration: none;
    display: inline-flex;
    align-items: center;
    gap: 4px;
    transition: all .12s;
    white-space: nowrap;
}
.fp-btn:hover, .fp-btn.ativo {
    border-color: #e63946;
    color: #e63946;
    background: #fff5f5;
    font-weight: 600;
}

/* ── Badges tipo ─────────────────────────────────────────────────────────── */
.badge-tipo-pdv {
    background: #eff6ff;
    color: #1d4ed8;
    border: 1px solid #bfdbfe;
    padding: 2px 8px;
    border-radius: 20px;
    font-size: .68rem;
    font-weight: 700;
    white-space: nowrap;
}
.badge-tipo-os {
    background: #f5f3ff;
    color: #6d28d9;
    border: 1px solid #ddd6fe;
    padding: 2px 8px;
    border-radius: 20px;
    font-size: .68rem;
    font-weight: 700;
    white-space: nowrap;
}

/* ── Botões de ação ──────────────────────────────────────────────────────── */
.btn-vd {
    padding: 4px 8px;
    border-radius: 6px;
    border: 1px solid #e5e7eb;
    background: #fff;
    cursor: pointer;
    color: #6b7280;
    font-size: .72rem;
    display: inline-flex;
    align-items: center;
    gap: 3px;
    transition: all .12s;
    text-decoration: none;
    white-space: nowrap;
}
.btn-vd:hover              { border-color: #e63946; color: #e63946; }
.btn-vd--email:hover       { border-color: #7c3aed; color: #7c3aed; }
.btn-vd--wpp:hover         { border-color: #16a34a; color: #16a34a; }
.btn-vd--pdf:hover         { border-color: #f59e0b; color: #f59e0b; }
.btn-vd--nfe:hover         { border-color: #0891b2; color: #0891b2; }

/* ── Modal ───────────────────────────────────────────────────────────────── */
.vd-overlay {
    display: none;
    position: fixed; inset: 0;
    background: rgba(0,0,0,.45);
    z-index: 900;
    align-items: center;
    justify-content: center;
    padding: 16px;
}
.vd-overlay.aberto { display: flex; }
.vd-modal {
    background: #fff;
    border-radius: 16px;
    width: 100%;
    max-width: 680px;
    max-height: 90vh;
    overflow-y: auto;
    box-shadow: 0 24px 64px rgba(0,0,0,.2);
}
.vd-modal__head {
    display: flex;
    align-items: center;
    justify-content: space-between;
    padding: 18px 22px;
    border-bottom: 1px solid #e5e7eb;
    position: sticky;
    top: 0;
    background: #fff;
    z-index: 1;
}
.vd-modal__titulo { font-size: 1rem; font-weight: 700; color: #111827; }
.vd-modal__body   { padding: 20px 22px; }

/* ── Tabela ──────────────────────────────────────────────────────────────── */
.numero-link {
    font-family: 'DM Mono', monospace;
    font-weight: 700;
    font-size: .85rem;
    color: #e63946;
    text-decoration: none;
    cursor: pointer;
}
.numero-link:hover { text-decoration: underline; }

/* ── Input período ───────────────────────────────────────────────────────── */
#bloco-periodo { display: none; gap: 6px; align-items: center; }
#bloco-periodo.visivel { display: flex; }
</style>
@endPushOnce

@section('content')

{{-- ─── Cabeçalho ─────────────────────────────────────────────────────────── --}}
<div class="page-header">
    <div>
        <h1 class="page-title">Vendas</h1>
        <p class="page-subtitle">PDV e Ordens de Serviço finalizadas</p>
    </div>
    <div style="display:flex;gap:8px;flex-wrap:wrap;">
        <a href="{{ route('vendas.exportar-excel', request()->query()) }}"
           class="btn btn--secondary btn--sm">
            <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                <path d="M14 2H6a2 2 0 00-2 2v16a2 2 0 002 2h12a2 2 0 002-2V8z"/>
                <polyline points="14 2 14 8 20 8"/>
                <line x1="16" y1="13" x2="8" y2="13"/><line x1="16" y1="17" x2="8" y2="17"/>
                <polyline points="10 9 9 9 8 9"/>
            </svg>
            Exportar Excel
        </a>
        <a href="{{ route('vendas.exportar-pdf', request()->query()) }}"
           target="_blank"
           class="btn btn--secondary btn--sm">
            <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                <path d="M14 2H6a2 2 0 00-2 2v16a2 2 0 002 2h12a2 2 0 002-2V8z"/>
                <polyline points="14 2 14 8 20 8"/>
            </svg>
            Exportar PDF
        </a>
    </div>
</div>

{{-- ─── Cards de totais ────────────────────────────────────────────────────── --}}
<div class="vd-totais">
    <div class="vd-card vd-card--total">
        <div class="vd-card__label">Total Geral</div>
        <div class="vd-card__valor">R$ {{ number_format((float)$totalValor, 2, ',', '.') }}</div>
        <div class="vd-card__sub">{{ $vendas->total() }} venda(s) encontrada(s)</div>
    </div>
    <div class="vd-card vd-card--pdv">
        <div class="vd-card__label">PDV / Balcão</div>
        <div class="vd-card__valor" id="total-pdv-valor">—</div>
        <div class="vd-card__sub" id="total-pdv-qtd"></div>
    </div>
    <div class="vd-card vd-card--os">
        <div class="vd-card__label">Ordens de Serviço</div>
        <div class="vd-card__valor" id="total-os-valor">—</div>
        <div class="vd-card__sub" id="total-os-qtd"></div>
    </div>
</div>

{{-- ─── Filtros ─────────────────────────────────────────────────────────────── --}}
<div class="filtro-bar">
    <form method="GET" id="form-filtros">
        {{-- Filtros rápidos de período --}}
        <div class="filtro-grupo">
            <span style="font-size:.75rem;font-weight:600;color:#6b7280;margin-right:4px;">Período:</span>
            @foreach(['hoje' => 'Hoje', 'ontem' => 'Ontem', 'semana' => 'Semana', 'mes' => 'Mês', 'periodo' => 'Período...'] as $val => $label)
                <a href="#"
                   class="fp-btn {{ request('periodo') === $val ? 'ativo' : '' }}"
                   onclick="setPeriodo('{{ $val }}'); return false;">
                    {{ $label }}
                </a>
            @endforeach
            <a href="{{ route('vendas.index') }}" class="fp-btn">Todos</a>
        </div>

        {{-- Bloco de datas personalizadas --}}
        <div id="bloco-periodo" class="{{ request('periodo') === 'periodo' ? 'visivel' : '' }}">
            <input type="date" name="data_inicio" id="inp-inicio"
                   value="{{ request('data_inicio') }}"
                   class="form-control" style="height:34px;width:150px;font-size:.8rem;">
            <span style="color:#9ca3af;font-size:.8rem;">até</span>
            <input type="date" name="data_fim" id="inp-fim"
                   value="{{ request('data_fim') }}"
                   class="form-control" style="height:34px;width:150px;font-size:.8rem;">
        </div>

        <input type="hidden" name="periodo" id="inp-periodo" value="{{ request('periodo') }}">

        {{-- Filtros de empresa, usuário e busca --}}
        <div class="filtro-grupo" style="margin-top:4px;">
            <select name="empresa_filtro" class="form-control" style="height:34px;font-size:.8rem;min-width:180px;">
                <option value="">Todas as empresas</option>
                @foreach($empresas as $emp)
                    <option value="{{ $emp->id }}" {{ request('empresa_filtro') == $emp->id ? 'selected' : '' }}>
                        {{ $emp->nome_fantasia ?? $emp->razao_social }}
                    </option>
                @endforeach
            </select>

            <select name="usuario_filtro" class="form-control" style="height:34px;font-size:.8rem;min-width:160px;">
                <option value="">Todos os usuários</option>
                @foreach($usuarios as $usr)
                    <option value="{{ $usr->id }}" {{ request('usuario_filtro') == $usr->id ? 'selected' : '' }}>
                        {{ $usr->nome_completo }}
                    </option>
                @endforeach
            </select>

            <input type="text" name="busca"
                   value="{{ request('busca') }}"
                   placeholder="Nº pedido, OS, cliente..."
                   class="form-control"
                   style="height:34px;font-size:.8rem;flex:1;min-width:160px;">

            <button type="submit" class="btn btn--primary btn--sm">Filtrar</button>
            <a href="{{ route('vendas.index') }}" class="btn btn--secondary btn--sm">Limpar</a>
        </div>
    </form>
</div>

{{-- ─── Tabela ──────────────────────────────────────────────────────────────── --}}
<div class="card">
    <div style="overflow-x:auto;">
        <table class="erp-table" id="tabela-vendas">
            <thead>
                <tr>
                    <th>Data/Hora</th>
                    <th>Tipo</th>
                    <th>Nº Pedido/OS</th>
                    <th>Cliente</th>
                    <th>Empresa</th>
                    <th>Vendedor/Técnico</th>
                    <th style="text-align:right;">Valor Total</th>
                    <th>NFe/NFSe</th>
                    <th>Ações</th>
                </tr>
            </thead>
            <tbody>
                @forelse($vendas as $venda)
                <tr data-tipo="{{ $venda->tipo }}"
                    data-valor="{{ $venda->valor_total }}">
                    <td style="font-size:.82rem;white-space:nowrap;">
                        {{ \Carbon\Carbon::parse($venda->data_hora)->format('d/m/Y') }}<br>
                        <span style="color:#9ca3af;font-size:.72rem;">
                            {{ \Carbon\Carbon::parse($venda->data_hora)->format('H:i') }}
                        </span>
                    </td>
                    <td>
                        <span class="badge-tipo-{{ $venda->tipo }}">
                            {{ strtoupper($venda->tipo) }}
                        </span>
                    </td>
                    <td>
                        <span class="numero-link"
                              onclick="abrirDetalhes('{{ $venda->tipo }}', {{ $venda->id }}, '{{ $venda->numero }}')">
                            {{ $venda->numero }}
                        </span>
                    </td>
                    <td style="font-size:.84rem;max-width:180px;">
                        {{ $venda->cliente_nome }}
                    </td>
                    <td style="font-size:.82rem;color:#6b7280;">
                        {{ $venda->empresa_nome ?? '—' }}
                    </td>
                    <td style="font-size:.82rem;color:#6b7280;">
                        {{ $venda->vendedor_nome }}
                    </td>
                    <td style="text-align:right;font-weight:700;font-size:.9rem;white-space:nowrap;">
                        R$ {{ number_format((float)$venda->valor_total, 2, ',', '.') }}
                    </td>
                    <td>
                        @if($venda->nfe)
                            <a href="{{ $venda->nfe }}" target="_blank"
                               class="btn-vd btn-vd--nfe" title="Abrir NF">
                                <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                    <path d="M14 2H6a2 2 0 00-2 2v16a2 2 0 002 2h12a2 2 0 002-2V8z"/>
                                    <polyline points="14 2 14 8 20 8"/>
                                </svg>
                                NF
                            </a>
                        @else
                            <span style="color:#d1d5db;font-size:.75rem;">—</span>
                        @endif
                    </td>
                    <td>
                        <div style="display:flex;gap:4px;flex-wrap:nowrap;">
                            {{-- Imprimir / Ver detalhes --}}
                            <button class="btn-vd"
                                    onclick="abrirDetalhes('{{ $venda->tipo }}', {{ $venda->id }}, '{{ $venda->numero }}')"
                                    title="Ver detalhes">
                                <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                    <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/>
                                    <circle cx="12" cy="12" r="3"/>
                                </svg>
                                Ver
                            </button>

                            {{-- E-mail --}}
                            <button class="btn-vd btn-vd--email"
                                    onclick="enviarEmail('{{ $venda->tipo }}', {{ $venda->id }})"
                                    title="Enviar e-mail">
                                <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                    <path d="M4 4h16c1.1 0 2 .9 2 2v12c0 1.1-.9 2-2 2H4c-1.1 0-2-.9-2-2V6c0-1.1.9-2 2-2z"/>
                                    <polyline points="22,6 12,13 2,6"/>
                                </svg>
                                E-mail
                            </button>

                            {{-- WhatsApp --}}
                            <button class="btn-vd btn-vd--wpp"
                                    onclick="enviarWhatsApp('{{ $venda->tipo }}', {{ $venda->id }})"
                                    title="Enviar WhatsApp">
                                <svg width="12" height="12" viewBox="0 0 24 24" fill="currentColor">
                                    <path d="M17.472 14.382c-.297-.149-1.758-.867-2.03-.967-.273-.099-.471-.148-.67.15-.197.297-.767.966-.94 1.164-.173.199-.347.223-.644.075-.297-.15-1.255-.463-2.39-1.475-.883-.788-1.48-1.761-1.653-2.059-.173-.297-.018-.458.13-.606.134-.133.298-.347.446-.52.149-.174.198-.298.298-.497.099-.198.05-.371-.025-.52-.075-.149-.669-1.612-.916-2.207-.242-.579-.487-.5-.669-.51-.173-.008-.371-.01-.57-.01-.198 0-.52.074-.792.372-.272.297-1.04 1.016-1.04 2.479 0 1.462 1.065 2.875 1.213 3.074.149.198 2.096 3.2 5.077 4.487.709.306 1.262.489 1.694.625.712.227 1.36.195 1.871.118.571-.085 1.758-.719 2.006-1.413.248-.694.248-1.289.173-1.413-.074-.124-.272-.198-.57-.347m-5.421 7.403h-.004a9.87 9.87 0 01-5.031-1.378l-.361-.214-3.741.982.998-3.648-.235-.374a9.86 9.86 0 01-1.51-5.26c.001-5.45 4.436-9.884 9.888-9.884 2.64 0 5.122 1.03 6.988 2.898a9.825 9.825 0 012.893 6.994c-.003 5.45-4.437 9.884-9.885 9.884m8.413-18.297A11.815 11.815 0 0012.05 0C5.495 0 .16 5.335.157 11.892c0 2.096.547 4.142 1.588 5.945L.057 24l6.305-1.654a11.882 11.882 0 005.683 1.448h.005c6.554 0 11.89-5.335 11.893-11.893a11.821 11.821 0 00-3.48-8.413z"/>
                                </svg>
                                WhatsApp
                            </button>
                        </div>
                    </td>
                </tr>
                @empty
                <tr>
                    <td colspan="9" style="text-align:center;padding:52px;color:#9ca3af;">
                        <svg width="44" height="44" viewBox="0 0 24 24" fill="none" stroke="#d1d5db" stroke-width="1.5" style="margin:0 auto 14px;display:block;">
                            <circle cx="9" cy="21" r="1"/><circle cx="20" cy="21" r="1"/>
                            <path d="M1 1h4l2.68 13.39a2 2 0 001.99 1.61h9.72a2 2 0 001.99-1.61L23 6H6"/>
                        </svg>
                        Nenhuma venda encontrada com os filtros selecionados.
                    </td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    {{-- Paginação --}}
    @if($vendas->hasPages())
    <div style="padding:13px 18px;border-top:1px solid #f1f5f9;display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:10px;">
        <span style="font-size:.82rem;color:#9ca3af;">
            {{ $vendas->firstItem() }}–{{ $vendas->lastItem() }} de {{ $vendas->total() }} vendas
        </span>
        <div style="display:flex;gap:4px;">
            @if($vendas->onFirstPage())
                <span class="btn btn--secondary btn--sm" style="opacity:.4;cursor:default;">‹</span>
            @else
                <a href="{{ $vendas->previousPageUrl() }}" class="btn btn--secondary btn--sm">‹</a>
            @endif

            @foreach($vendas->getUrlRange(max(1, $vendas->currentPage()-2), min($vendas->lastPage(), $vendas->currentPage()+2)) as $page => $url)
                @if($page == $vendas->currentPage())
                    <span class="btn btn--primary btn--sm">{{ $page }}</span>
                @else
                    <a href="{{ $url }}" class="btn btn--secondary btn--sm">{{ $page }}</a>
                @endif
            @endforeach

            @if($vendas->hasMorePages())
                <a href="{{ $vendas->nextPageUrl() }}" class="btn btn--secondary btn--sm">›</a>
            @else
                <span class="btn btn--secondary btn--sm" style="opacity:.4;cursor:default;">›</span>
            @endif
        </div>
    </div>
    @endif
</div>

{{-- ─── Modal de Detalhes ──────────────────────────────────────────────────── --}}
<div class="vd-overlay" id="modal-detalhes">
    <div class="vd-modal">
        <div class="vd-modal__head">
            <div>
                <h3 class="vd-modal__titulo" id="modal-titulo">Detalhes da Venda</h3>
                <p id="modal-subtitulo" style="font-size:.78rem;color:#9ca3af;margin-top:2px;"></p>
            </div>
            <button onclick="fecharModal()" style="padding:4px;border-radius:6px;color:#9ca3af;cursor:pointer;background:none;border:none;">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <path d="M18 6L6 18M6 6l12 12"/>
                </svg>
            </button>
        </div>
        <div class="vd-modal__body" id="modal-corpo">
            <div style="text-align:center;padding:40px;color:#9ca3af;">Carregando...</div>
        </div>
    </div>
</div>

@pushOnce('scripts')
<script>
// ── Totais por tipo (calculados via DOM) ─────────────────────────────────────
document.addEventListener('DOMContentLoaded', function () {
    let somaPdv = 0, qtdPdv = 0, somaOs = 0, qtdOs = 0;
    document.querySelectorAll('#tabela-vendas tbody tr[data-tipo]').forEach(tr => {
        const tipo  = tr.dataset.tipo;
        const valor = parseFloat(tr.dataset.valor) || 0;
        if (tipo === 'pdv') { somaPdv += valor; qtdPdv++; }
        if (tipo === 'os')  { somaOs  += valor; qtdOs++;  }
    });
    const fmt = v => 'R$ ' + v.toFixed(2).replace('.', ',').replace(/\B(?=(\d{3})+(?!\d))/g, '.');
    document.getElementById('total-pdv-valor').textContent = fmt(somaPdv);
    document.getElementById('total-pdv-qtd').textContent   = qtdPdv + ' venda(s) nesta página';
    document.getElementById('total-os-valor').textContent  = fmt(somaOs);
    document.getElementById('total-os-qtd').textContent    = qtdOs + ' OS(s) nesta página';
});

// ── Filtro de período ─────────────────────────────────────────────────────────
function setPeriodo(val) {
    document.getElementById('inp-periodo').value = val;
    const bloco = document.getElementById('bloco-periodo');
    if (val === 'periodo') {
        bloco.classList.add('visivel');
    } else {
        bloco.classList.remove('visivel');
        document.getElementById('inp-inicio').value = '';
        document.getElementById('inp-fim').value = '';
        document.getElementById('form-filtros').submit();
    }
    // Atualiza visual dos botões
    document.querySelectorAll('.fp-btn').forEach(b => b.classList.remove('ativo'));
    event.target.classList.add('ativo');
}

// ── Modal de Detalhes ─────────────────────────────────────────────────────────
async function abrirDetalhes(tipo, id, numero) {
    document.getElementById('modal-detalhes').classList.add('aberto');
    document.getElementById('modal-titulo').textContent = (tipo === 'pdv' ? 'PDV' : 'OS') + ' #' + numero;
    document.getElementById('modal-subtitulo').textContent = 'Carregando dados...';
    document.getElementById('modal-corpo').innerHTML =
        '<div style="text-align:center;padding:40px;color:#9ca3af;">Carregando...</div>';

    const { ok, data } = await ajax('/vendas/detalhes?tipo=' + tipo + '&id=' + id, { method: 'GET' });

    if (!ok) {
        document.getElementById('modal-corpo').innerHTML =
            '<div style="color:#ef4444;padding:20px;">Erro ao carregar dados.</div>';
        return;
    }

    const d = data.dados;
    document.getElementById('modal-titulo').textContent = d.tipo + ' #' + d.numero;
    document.getElementById('modal-subtitulo').textContent = d.data_hora + ' — ' + d.empresa;

    const fmt = v => 'R$ ' + parseFloat(v||0).toFixed(2).replace('.', ',').replace(/\B(?=(\d{3})+(?!\d))/g, '.');

    const itensHtml = (d.itens || []).map(it => `
        <tr>
            <td style="font-size:.82rem;">${it.descricao}</td>
            <td style="text-align:center;font-size:.82rem;">${parseFloat(it.quantidade)}</td>
            <td style="text-align:right;font-size:.82rem;">${fmt(it.preco_unitario)}</td>
            <td style="text-align:right;font-weight:600;font-size:.82rem;">${fmt(it.subtotal)}</td>
        </tr>`).join('') || '<tr><td colspan="4" style="text-align:center;color:#d1d5db;padding:12px;">Sem itens</td></tr>';

    const pagHtml = (d.pagamentos || []).map(p => `
        <span style="display:inline-flex;align-items:center;gap:4px;padding:3px 10px;background:#f0f9ff;color:#0369a1;border-radius:20px;font-size:.75rem;font-weight:700;margin:2px;">
            ${p.tipo}${p.parcelas > 1 ? ' ×' + p.parcelas : ''} — ${fmt(p.valor)}
        </span>`).join('');

    document.getElementById('modal-corpo').innerHTML = `
        <div style="display:grid;grid-template-columns:repeat(2,1fr);gap:10px;background:#f9fafb;border-radius:10px;padding:14px;margin-bottom:16px;">
            <div><span style="font-size:.67rem;color:#9ca3af;display:block;font-weight:700;text-transform:uppercase;">Cliente</span>
                <strong>${d.cliente}</strong></div>
            <div><span style="font-size:.67rem;color:#9ca3af;display:block;font-weight:700;text-transform:uppercase;">Vendedor/Técnico</span>
                ${d.vendedor}</div>
            <div><span style="font-size:.67rem;color:#9ca3af;display:block;font-weight:700;text-transform:uppercase;">Valor Total</span>
                <strong style="color:#e63946;font-size:1rem;">${fmt(d.valor_total)}</strong></div>
            ${d.desconto ? `<div><span style="font-size:.67rem;color:#9ca3af;display:block;font-weight:700;text-transform:uppercase;">Desconto</span>${d.desconto}</div>` : ''}
        </div>

        <p style="font-size:.78rem;font-weight:700;color:#374151;margin-bottom:8px;">
            Itens (${d.itens?.length || 0})
        </p>
        <div style="overflow-x:auto;margin-bottom:16px;">
            <table class="erp-table">
                <thead>
                    <tr>
                        <th>Descrição</th>
                        <th style="text-align:center;width:60px;">Qtd</th>
                        <th style="text-align:right;width:100px;">Unit.</th>
                        <th style="text-align:right;width:100px;">Subtotal</th>
                    </tr>
                </thead>
                <tbody>${itensHtml}</tbody>
            </table>
        </div>

        ${pagHtml ? `<p style="font-size:.78rem;font-weight:700;color:#374151;margin-bottom:8px;">Pagamentos</p><div style="margin-bottom:16px;">${pagHtml}</div>` : ''}

        <div style="display:flex;gap:8px;flex-wrap:wrap;border-top:1px solid #e5e7eb;padding-top:14px;margin-top:4px;">
            ${d.romaneio_url ? `<a href="${d.romaneio_url}" target="_blank" class="btn btn--secondary btn--sm">Imprimir Romaneio</a>` : ''}
            ${d.os_url ? `<a href="${d.os_url}" target="_blank" class="btn btn--secondary btn--sm">Abrir OS</a>` : ''}
            <button onclick="fecharModal()" class="btn btn--secondary btn--sm">Fechar</button>
        </div>`;
}

function fecharModal() {
    document.getElementById('modal-detalhes').classList.remove('aberto');
}

// Fecha ao clicar no overlay
document.getElementById('modal-detalhes').addEventListener('click', function(e) {
    if (e.target === this) fecharModal();
});

// ── Enviar E-mail ─────────────────────────────────────────────────────────────
async function enviarEmail(tipo, id) {
    const conf = await Swal.fire({
        title: 'Enviar comprovante por e-mail?',
        text: 'O comprovante será enviado ao e-mail cadastrado do cliente.',
        icon: 'question',
        showCancelButton: true,
        confirmButtonText: 'Sim, enviar',
        cancelButtonText: 'Cancelar',
        reverseButtons: true,
    });
    if (!conf.isConfirmed) return;

    Swal.fire({
        title: 'Enviando e-mail...',
        allowOutsideClick: false,
        allowEscapeKey: false,
        showConfirmButton: false,
        didOpen: () => Swal.showLoading(),
    });

    const { ok, data } = await ajax('/vendas/enviar-email', {
        method: 'POST',
        body: JSON.stringify({ tipo, id }),
    });
    alerta(ok ? 'success' : 'error', data?.mensagem ?? (ok ? 'E-mail enviado com sucesso!' : 'Erro ao enviar e-mail.'));
}

// ── Enviar WhatsApp ───────────────────────────────────────────────────────────
async function enviarWhatsApp(tipo, id) {
    const conf = await Swal.fire({
        title: 'Enviar comprovante via WhatsApp?',
        text: 'O comprovante em PDF será enviado ao número de WhatsApp do cliente.',
        icon: 'question',
        showCancelButton: true,
        confirmButtonText: 'Sim, enviar',
        cancelButtonText: 'Cancelar',
        confirmButtonColor: '#25d366',
        reverseButtons: true,
    });
    if (!conf.isConfirmed) return;

    Swal.fire({
        title: 'Enviando WhatsApp...',
        text: 'Gerando o comprovante em PDF e enviando ao cliente.',
        allowOutsideClick: false,
        allowEscapeKey: false,
        showConfirmButton: false,
        didOpen: () => Swal.showLoading(),
    });

    const { ok, data } = await ajax('/vendas/enviar-whatsapp', {
        method: 'POST',
        body: JSON.stringify({ tipo, id }),
    });
    alerta(ok ? 'success' : 'error', data?.mensagem ?? (ok ? 'Comprovante enviado via WhatsApp!' : 'Erro ao enviar WhatsApp.'));
}
</script>
@endPushOnce
@endsection
