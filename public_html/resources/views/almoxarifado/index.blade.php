@extends('layouts.app')
@section('title', 'Almoxarifado — Requisições')

@pushOnce('styles')
<style>
.status-req{display:inline-flex;align-items:center;gap:5px;padding:3px 10px;border-radius:20px;font-size:.72rem;font-weight:700;}
.req-aguardando{background:rgba(245,158,11,.12);color:#92400e;}
.req-entregue{background:rgba(16,185,129,.12);color:#065f46;}
.req-devolvida{background:rgba(239,68,68,.12);color:#991b1b;}
.req-parcial{background:rgba(59,130,246,.12);color:#1e3a8a;}
.btn-acao-req{padding:5px 8px;border-radius:6px;border:1px solid #e5e7eb;background:#fff;cursor:pointer;color:#6b7280;transition:all .12s;display:inline-flex;align-items:center;gap:5px;font-size:.75rem;}
.btn-acao-req:hover{border-color:#e63946;color:#e63946;}
.item-chip{display:inline-block;padding:2px 8px;border-radius:6px;font-size:.7rem;font-weight:500;margin:1px;}
.item-pendente{background:#fef3c7;color:#92400e;}
.item-entregue{background:#d1fae5;color:#065f46;}
.item-devolvido{background:#fee2e2;color:#991b1b;}
.filtro-btn{padding:6px 12px;border-radius:8px;border:1px solid #e5e7eb;background:#fff;font-size:.78rem;cursor:pointer;color:#374151;text-decoration:none;display:inline-flex;align-items:center;gap:4px;transition:all .12s;}
.filtro-btn:hover,.filtro-btn.ativo{border-color:#e63946;color:#e63946;background:#fff5f5;}
</style>
@endPushOnce

@section('content')

<div class="page-header">
    <div>
        <h1 class="page-title">Almoxarifado — Requisições</h1>
        <p class="page-subtitle">Gerencie as requisições de peças e materiais para as ordens de serviço</p>
    </div>
    <a href="{{ route('os.index') }}" class="btn btn--secondary btn--sm">
        <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="15 18 9 12 15 6"/></svg>
        Ordens de Serviço
    </a>
</div>

{{-- Stats --}}
<div style="display:grid;grid-template-columns:repeat(auto-fill,minmax(160px,1fr));gap:14px;margin-bottom:20px;">
    @foreach([
        ['aguardando', '⏳', 'Aguardando', 'rgba(245,158,11,.1)', '#92400e'],
        ['entregue',   '✅', 'Entregues',  'rgba(16,185,129,.1)','#065f46'],
        ['devolvida',  '❌', 'Devolvidas', 'rgba(239,68,68,.1)', '#991b1b'],
        ['parcial',    '⚠️', 'Parcial',    'rgba(59,130,246,.1)','#1e3a8a'],
    ] as [$st, $emoji, $label, $bg, $cor])
    <div style="background:#fff;border:1px solid #e5e7eb;border-radius:12px;padding:14px 18px;display:flex;align-items:center;gap:12px;">
        <div style="width:38px;height:38px;border-radius:10px;background:{{ $bg }};display:flex;align-items:center;justify-content:center;font-size:1.1rem;flex-shrink:0;">{{ $emoji }}</div>
        <div>
            <div style="font-size:1.3rem;font-weight:700;color:#111827;">{{ $totais[$st] ?? 0 }}</div>
            <div style="font-size:.72rem;color:#9ca3af;">{{ $label }}</div>
        </div>
    </div>
    @endforeach
</div>

{{-- Filtros --}}
<div class="card" style="margin-bottom:18px;">
    <div class="card__body" style="padding:14px 18px;">
        <form method="GET" style="display:flex;gap:10px;flex-wrap:wrap;align-items:center;">
            <div style="display:flex;gap:6px;flex-wrap:wrap;">
                <a href="{{ route('almoxarifado.index') }}" class="filtro-btn {{ !request('status') ? 'ativo' : '' }}">Todas</a>
                @foreach(['aguardando' => '⏳ Aguardando', 'entregue' => '✅ Entregues', 'devolvida' => '❌ Devolvidas'] as $st => $label)
                <a href="{{ route('almoxarifado.index', ['status' => $st]) }}"
                   class="filtro-btn {{ request('status') === $st ? 'ativo' : '' }}">{{ $label }}</a>
                @endforeach
            </div>
            <div style="width:1px;height:24px;background:#e5e7eb;"></div>
            <div class="form-group" style="flex:2;min-width:180px;margin:0;">
                <input type="text" name="busca" class="form-control" style="height:36px;"
                       placeholder="Nº req, OS, cliente, técnico..."
                       value="{{ request('busca') }}">
                @if(request('status')) <input type="hidden" name="status" value="{{ request('status') }}"> @endif
            </div>
            <button type="submit" class="btn btn--primary btn--sm">Filtrar</button>
            <a href="{{ route('almoxarifado.index') }}" class="btn btn--secondary btn--sm">Limpar</a>
        </form>
    </div>
</div>

{{-- Lista --}}
<div class="card">
    <div style="overflow-x:auto;">
        <table class="erp-table">
            <thead>
                <tr>
                    <th>Requisição</th>
                    <th>OS / PDV</th>
                    <th>Cliente</th>
                    <th>Técnico</th>
                    <th>Itens</th>
                    <th>Criado em</th>
                    <th>Status</th>
                    <th style="min-width:280px;">Ações</th>
                </tr>
            </thead>
            <tbody>
                @forelse($requisicoes as $req)
                <tr>
                    <td>
                        <span style="font-family:'DM Mono',monospace;font-size:.83rem;font-weight:600;color:#e63946;">
                            {{ $req->numero }}
                        </span>
                    </td>
                    <td>
                        @if($req->os)
                            <a href="{{ route('os.show', $req->os_id) }}"
                               style="font-family:'DM Mono',monospace;font-size:.82rem;font-weight:600;color:#374151;text-decoration:none;">
                                {{ $req->os->numero }}
                            </a>
                            @if($req->os->veiculo)
                                <div style="font-size:.7rem;color:#9ca3af;">{{ $req->os->veiculo->placa }}</div>
                            @endif
                        @else
                            <span style="color:#d1d5db;">—</span>
                        @endif
                    </td>
                    <td style="font-size:.83rem;">
                        {{ $req->os?->cliente?->nome_completo ?? $req->os?->cliente?->razao_social ?? '—' }}
                    </td>
                    <td style="font-size:.83rem;">
                        {{ $req->tecnico?->nome_completo ?? '—' }}
                    </td>
                    <td>
                        <div style="display:flex;flex-wrap:wrap;gap:2px;max-width:200px;">
                            @foreach($req->itens->take(3) as $item)
                                <span class="item-chip item-{{ $item->status_item }}"
                                      title="{{ $item->descricao }}">
                                    {{ number_format($item->quantidade, 0) }}x {{ Str::limit($item->descricao, 18) }}
                                </span>
                            @endforeach
                            @if($req->itens->count() > 3)
                                <span class="item-chip" style="background:#f1f5f9;color:#6b7280;">
                                    +{{ $req->itens->count() - 3 }} item(s)
                                </span>
                            @endif
                        </div>
                    </td>
                    <td style="font-size:.8rem;color:#9ca3af;">
                        {{ $req->created_at->format('d/m/Y H:i') }}
                        @if($req->entregue_em)
                            <div style="color:#10b981;font-size:.72rem;">Entregue {{ $req->entregue_em->format('d/m H:i') }}</div>
                        @elseif($req->devolvida_em)
                            <div style="color:#ef4444;font-size:.72rem;">Devolvida {{ $req->devolvida_em->format('d/m H:i') }}</div>
                        @endif
                    </td>
                    <td>
                        <span class="status-req req-{{ $req->status }}">
                            @if($req->status === 'aguardando') ⏳ Aguardando
                            @elseif($req->status === 'entregue') ✅ Entregue
                            @elseif($req->status === 'devolvida') ❌ Devolvida
                            @else ⚠️ Parcial
                            @endif
                        </span>
                    </td>
                    <td>
                        <div style="display:flex;gap:5px;flex-wrap:wrap;">
                            {{-- Imprimir Romaneio --}}
                            <a href="{{ route('almoxarifado.romaneio', $req->id) }}" target="_blank"
                               class="btn-acao-req" title="Imprimir romaneio">
                                <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="6 9 6 2 18 2 18 9"/><path d="M6 18H4a2 2 0 01-2-2v-5a2 2 0 012-2h16a2 2 0 012 2v5a2 2 0 01-2 2h-2"/><rect x="6" y="14" width="12" height="8"/></svg>
                                Romaneio
                            </a>

                            @if($req->status === 'aguardando')
                            {{-- Marcar Entregue --}}
                            <button class="btn-acao-req" style="color:#10b981;border-color:#a7f3d0;"
                                    onclick="marcarEntregue({{ $req->id }}, '{{ $req->numero }}')"
                                    title="Marcar como entregue">
                                <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="20 6 9 17 4 12"/></svg>
                                Entregue
                            </button>
                            {{-- Devolver --}}
                            <button class="btn-acao-req" style="color:#ef4444;border-color:#fca5a5;"
                                    onclick="devolverRequisicao({{ $req->id }}, '{{ $req->numero }}')"
                                    title="Devolver — peça não encontrada">
                                <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="9 14 4 9 9 4"/><path d="M20 20v-7a4 4 0 00-4-4H4"/></svg>
                                Devolver
                            </button>
                            {{-- Enviar mensagem --}}
                            <button class="btn-acao-req" style="color:#3b82f6;border-color:#93c5fd;"
                                    onclick="enviarMensagem({{ $req->id }}, '{{ $req->numero }}', '{{ addslashes($req->tecnico?->nome_completo ?? '') }}')"
                                    title="Enviar mensagem ao técnico">
                                <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M18 8h1a4 4 0 010 8h-1"/><path d="M2 8h16v9a4 4 0 01-4 4H6a4 4 0 01-4-4V8z"/><line x1="6" y1="1" x2="6" y2="4"/><line x1="10" y1="1" x2="10" y2="4"/><line x1="14" y1="1" x2="14" y2="4"/></svg>
                                Mensagem
                            </button>
                            @endif

                            {{-- Ver detalhes --}}
                            <button class="btn-acao-req" onclick="verDetalhesReq({{ $req->id }})" title="Ver detalhes">
                                <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>
                            </button>
                        </div>
                    </td>
                </tr>
                @empty
                <tr>
                    <td colspan="8" style="text-align:center;padding:48px;color:#9ca3af;">
                        <svg width="44" height="44" viewBox="0 0 24 24" fill="none" stroke="#d1d5db" stroke-width="1.5" style="margin:0 auto 14px;display:block;">
                            <path d="M20 7H4a2 2 0 00-2 2v6a2 2 0 002 2h16a2 2 0 002-2V9a2 2 0 00-2-2z"/>
                            <path d="M16 21V5a2 2 0 00-2-2h-4a2 2 0 00-2 2v16"/>
                        </svg>
                        Nenhuma requisição encontrada.
                        <p style="font-size:.8rem;margin-top:8px;">As requisições são criadas automaticamente ao adicionar produtos em uma OS.</p>
                    </td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @if($requisicoes->hasPages())
    <div style="padding:14px 18px;border-top:1px solid #f1f5f9;display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:10px;">
        <span style="font-size:.82rem;color:#9ca3af;">{{ $requisicoes->firstItem() }}–{{ $requisicoes->lastItem() }} de {{ $requisicoes->total() }}</span>
        <div style="display:flex;gap:4px;">
            @if($requisicoes->onFirstPage())
                <span class="btn btn--secondary btn--sm" style="opacity:.4;cursor:default;">‹</span>
            @else
                <a href="{{ $requisicoes->previousPageUrl() }}" class="btn btn--secondary btn--sm">‹</a>
            @endif
            @foreach($requisicoes->getUrlRange(max(1,$requisicoes->currentPage()-2),min($requisicoes->lastPage(),$requisicoes->currentPage()+2)) as $page => $url)
                @if($page == $requisicoes->currentPage())
                    <span class="btn btn--primary btn--sm">{{ $page }}</span>
                @else
                    <a href="{{ $url }}" class="btn btn--secondary btn--sm">{{ $page }}</a>
                @endif
            @endforeach
            @if($requisicoes->hasMorePages())
                <a href="{{ $requisicoes->nextPageUrl() }}" class="btn btn--secondary btn--sm">›</a>
            @else
                <span class="btn btn--secondary btn--sm" style="opacity:.4;cursor:default;">›</span>
            @endif
        </div>
    </div>
    @endif
</div>

{{-- Modal Detalhes --}}
<div id="modal-req-det" style="display:none;position:fixed;inset:0;background:rgba(0,0,0,.5);z-index:900;align-items:center;justify-content:center;">
    <div style="background:#fff;border-radius:16px;width:560px;max-width:96vw;max-height:85vh;overflow-y:auto;box-shadow:0 24px 64px rgba(0,0,0,.2);">
        <div style="display:flex;align-items:center;justify-content:space-between;padding:18px 22px;border-bottom:1px solid #e5e7eb;position:sticky;top:0;background:#fff;">
            <h3 id="req-det-titulo" style="font-size:1rem;font-weight:600;">Requisição</h3>
            <button onclick="document.getElementById('modal-req-det').style.display='none'" style="padding:4px;border-radius:6px;color:#9ca3af;">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M18 6L6 18M6 6l12 12"/></svg>
            </button>
        </div>
        <div id="req-det-conteudo" style="padding:20px;">
            <div style="text-align:center;padding:32px;color:#9ca3af;">Carregando...</div>
        </div>
    </div>
</div>

{{-- Modal Mensagem --}}
<div id="modal-msg-req" style="display:none;position:fixed;inset:0;background:rgba(0,0,0,.5);z-index:900;align-items:center;justify-content:center;">
    <div style="background:#fff;border-radius:16px;width:460px;max-width:96vw;box-shadow:0 24px 64px rgba(0,0,0,.2);">
        <div style="display:flex;align-items:center;justify-content:space-between;padding:18px 22px;border-bottom:1px solid #e5e7eb;">
            <h3 id="msg-req-titulo" style="font-size:1rem;font-weight:600;">Enviar Mensagem ao Técnico</h3>
            <button onclick="document.getElementById('modal-msg-req').style.display='none'" style="padding:4px;border-radius:6px;color:#9ca3af;">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M18 6L6 18M6 6l12 12"/></svg>
            </button>
        </div>
        <div style="padding:20px;">
            <input type="hidden" id="msg-req-id">
            <div class="form-group" style="margin-bottom:14px;">
                <label class="form-label">Mensagem</label>
                <textarea id="msg-req-texto" class="form-control" rows="4"
                          placeholder="Digite a mensagem que aparecerá na notificação do técnico..."></textarea>
            </div>
            <div style="display:flex;gap:8px;justify-content:flex-end;">
                <button class="btn btn--secondary" onclick="document.getElementById('modal-msg-req').style.display='none'">Cancelar</button>
                <button class="btn btn--primary" onclick="confirmarMensagem()">
                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="22" y1="2" x2="11" y2="13"/><polygon points="22 2 15 22 11 13 2 9 22 2"/></svg>
                    Enviar
                </button>
            </div>
        </div>
    </div>
</div>

@pushOnce('scripts')
<script>
async function marcarEntregue(id, numero) {
    const { isConfirmed } = await Swal.fire({
        icon: 'question',
        title: `Marcar ${numero} como entregue?`,
        text: 'O técnico será notificado que os itens foram entregues.',
        showCancelButton: true,
        confirmButtonText: '✅ Marcar Entregue',
        cancelButtonText: 'Cancelar',
        confirmButtonColor: '#10b981',
    });
    if (!isConfirmed) return;
    const { ok, data } = await ajax(`/almoxarifado/${id}/entregar`, { method: 'POST' });
    if (ok) { alerta('success', data.mensagem); setTimeout(() => location.reload(), 1200); }
    else    { alerta('error', data.mensagem); }
}

async function devolverRequisicao(id, numero) {
    const { value: motivo, isConfirmed } = await Swal.fire({
        icon: 'warning',
        title: `Devolver ${numero}`,
        input: 'textarea',
        inputLabel: 'Motivo da devolução',
        inputPlaceholder: 'Ex: Peça não encontrada no estoque...',
        inputAttributes: { 'aria-label': 'Motivo' },
        showCancelButton: true,
        confirmButtonText: 'Devolver',
        cancelButtonText: 'Cancelar',
        confirmButtonColor: '#ef4444',
        inputValidator: v => !v && 'Informe o motivo da devolução.',
    });
    if (!isConfirmed || !motivo) return;
    const { ok, data } = await ajax(`/almoxarifado/${id}/devolver`, { method: 'POST', body: { motivo } });
    if (ok) { alerta('success', data.mensagem); setTimeout(() => location.reload(), 1200); }
    else    { alerta('error', data.mensagem); }
}

function enviarMensagem(id, numero, tecnico) {
    document.getElementById('msg-req-id').value      = id;
    document.getElementById('msg-req-titulo').textContent = `Mensagem para ${tecnico || 'Técnico'} — ${numero}`;
    document.getElementById('msg-req-texto').value   = '';
    document.getElementById('modal-msg-req').style.display = 'flex';
    setTimeout(() => document.getElementById('msg-req-texto').focus(), 100);
}

async function confirmarMensagem() {
    const id  = document.getElementById('msg-req-id').value;
    const msg = document.getElementById('msg-req-texto').value.trim();
    if (!msg) { alerta('warning', 'Digite uma mensagem.'); return; }
    const { ok, data } = await ajax(`/almoxarifado/${id}/mensagem`, { method: 'POST', body: { mensagem: msg } });
    if (ok) {
        alerta('success', data.mensagem);
        document.getElementById('modal-msg-req').style.display = 'none';
    } else {
        alerta('error', data.mensagem);
    }
}

async function verDetalhesReq(id) {
    document.getElementById('modal-req-det').style.display = 'flex';
    document.getElementById('req-det-conteudo').innerHTML = '<div style="text-align:center;padding:32px;color:#9ca3af;">Carregando...</div>';

    const { ok, data } = await ajax(`/almoxarifado/${id}/dados`, { method: 'GET' });
    if (!ok) { document.getElementById('req-det-conteudo').innerHTML = '<div style="text-align:center;padding:32px;color:#ef4444;">Erro ao carregar.</div>'; return; }

    const d = data.dados ?? {};
    document.getElementById('req-det-titulo').textContent = `Requisição ${d.numero}`;

    const statusColors = { aguardando: '#f59e0b', entregue: '#10b981', devolvida: '#ef4444', parcial: '#3b82f6' };
    const statusLabels = { aguardando: '⏳ Aguardando', entregue: '✅ Entregue', devolvida: '❌ Devolvida', parcial: '⚠️ Parcial' };
    const cor   = statusColors[d.status] ?? '#9ca3af';
    const label = statusLabels[d.status] ?? d.status;

    let html = `
        <div style="background:#f9fafb;border-radius:10px;padding:12px 14px;margin-bottom:16px;display:grid;grid-template-columns:1fr 1fr;gap:8px;">
            <div><span style="font-size:.7rem;color:#9ca3af;display:block;">OS</span><strong>${d.os_numero ?? '—'}</strong></div>
            <div><span style="font-size:.7rem;color:#9ca3af;display:block;">Status</span>
                <span style="font-size:.78rem;font-weight:700;color:${cor};">${label}</span></div>
            <div><span style="font-size:.7rem;color:#9ca3af;display:block;">Cliente</span>${d.cliente ?? '—'}</div>
            <div><span style="font-size:.7rem;color:#9ca3af;display:block;">Técnico</span>${d.tecnico ?? '—'}</div>
            <div><span style="font-size:.7rem;color:#9ca3af;display:block;">Veículo</span>${d.veiculo ?? '—'}</div>
            <div><span style="font-size:.7rem;color:#9ca3af;display:block;">Criado em</span>${d.criado_em}</div>
            ${d.entregue_em ? `<div style="grid-column:1/-1;"><span style="font-size:.7rem;color:#9ca3af;display:block;">Entregue em</span><strong style="color:#10b981;">${d.entregue_em}</strong></div>` : ''}
            ${d.devolvida_em ? `<div style="grid-column:1/-1;"><span style="font-size:.7rem;color:#9ca3af;display:block;">Devolvida em</span><strong style="color:#ef4444;">${d.devolvida_em}</strong><br><span style="font-size:.75rem;color:#374151;">${d.motivo_devolucao ?? ''}</span></div>` : ''}
        </div>
        <h4 style="font-size:.82rem;font-weight:600;color:#374151;margin-bottom:10px;">Itens (${d.itens?.length ?? 0})</h4>
        <table class="erp-table">
            <thead><tr><th>Descrição</th><th style="width:60px;text-align:center;">Qtd</th><th style="width:80px;text-align:center;">Status</th></tr></thead>
            <tbody>`;

    (d.itens ?? []).forEach(item => {
        const itemCors = { pendente: '#92400e', entregue: '#065f46', devolvido: '#991b1b' };
        const itemBgs  = { pendente: '#fef3c7', entregue: '#d1fae5', devolvido: '#fee2e2' };
        const itemLabs = { pendente: 'Pendente', entregue: 'Entregue', devolvido: 'Devolvido' };
        html += `<tr>
            <td style="font-size:.83rem;">${item.descricao}</td>
            <td style="text-align:center;">${item.quantidade}</td>
            <td style="text-align:center;">
                <span style="font-size:.7rem;font-weight:600;padding:2px 8px;border-radius:10px;background:${itemBgs[item.status_item]};color:${itemCors[item.status_item]};">
                    ${itemLabs[item.status_item] ?? item.status_item}
                </span>
            </td>
        </tr>`;
    });

    html += '</tbody></table>';
    document.getElementById('req-det-conteudo').innerHTML = html;
}
</script>
@endPushOnce

@endsection
