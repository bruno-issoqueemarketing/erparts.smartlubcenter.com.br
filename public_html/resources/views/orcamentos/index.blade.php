@extends('layouts.app')
@section('title', 'Orçamentos')

@pushOnce('styles')
<style>
.status-pill{display:inline-flex;align-items:center;gap:5px;padding:3px 10px;border-radius:20px;font-size:.72rem;font-weight:700;letter-spacing:.02em;}
.status-aguardando{background:rgba(245,158,11,.12);color:#92400e;}
.status-aprovado{background:rgba(16,185,129,.12);color:#065f46;}
.status-reprovado{background:rgba(239,68,68,.12);color:#991b1b;}
.status-expirado{background:#f1f5f9;color:#9ca3af;}
.btn-acao-orc{padding:5px 8px;border-radius:6px;border:1px solid #e5e7eb;background:#fff;cursor:pointer;color:#6b7280;transition:all .12s;display:inline-flex;align-items:center;}
.btn-acao-orc:hover{border-color:#e63946;color:#e63946;}
.stat-card{background:#fff;border:1px solid #e5e7eb;border-radius:12px;padding:16px 20px;display:flex;align-items:center;gap:14px;}
.stat-icon{width:40px;height:40px;border-radius:10px;display:flex;align-items:center;justify-content:center;flex-shrink:0;}
.filtro-status{padding:6px 14px;border-radius:8px;border:1px solid #e5e7eb;background:#fff;font-size:.79rem;cursor:pointer;transition:all .12s;color:#374151;text-decoration:none;display:inline-flex;align-items:center;gap:5px;}
.filtro-status:hover{border-color:#e63946;color:#e63946;}
.filtro-status.ativo{font-weight:600;}
</style>
@endPushOnce

@section('content')

<div class="page-header">
    <div>
        <h1 class="page-title">Orçamentos</h1>
        <p class="page-subtitle">{{ $orcamentos->total() }} orçamento(s) encontrado(s)</p>
    </div>
    <button class="btn btn--primary" onclick="abrirModalNovoOrcamento()">
        <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><path d="M12 5v14M5 12h14"/></svg>
        Novo Orçamento
    </button>
</div>

{{-- Stats --}}
<div style="display:grid;grid-template-columns:repeat(auto-fill,minmax(170px,1fr));gap:14px;margin-bottom:20px;">

    @php
        $statsConfig = [
            'aguardando' => ['label' => 'Aguardando',  'cor' => '#f59e0b', 'bg' => 'rgba(245,158,11,.1)',   'icon' => 'clock'],
            'aprovado'   => ['label' => 'Aprovados',   'cor' => '#10b981', 'bg' => 'rgba(16,185,129,.1)',   'icon' => 'check'],
            'reprovado'  => ['label' => 'Reprovados',  'cor' => '#ef4444', 'bg' => 'rgba(239,68,68,.1)',    'icon' => 'x'],
            'expirado'   => ['label' => 'Expirados',   'cor' => '#9ca3af', 'bg' => '#f1f5f9',              'icon' => 'alert'],
        ];
    @endphp

    @foreach($statsConfig as $status => $cfg)
    <div class="stat-card">
        <div class="stat-icon" style="background:{{ $cfg['bg'] }};">
            @if($cfg['icon'] === 'clock')
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="{{ $cfg['cor'] }}" stroke-width="2"><circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/></svg>
            @elseif($cfg['icon'] === 'check')
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="{{ $cfg['cor'] }}" stroke-width="2"><polyline points="20 6 9 17 4 12"/></svg>
            @elseif($cfg['icon'] === 'x')
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="{{ $cfg['cor'] }}" stroke-width="2"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
            @else
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="{{ $cfg['cor'] }}" stroke-width="2"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/></svg>
            @endif
        </div>
        <div>
            <div style="font-size:1.4rem;font-weight:700;color:#111827;">{{ $totais[$status]->total ?? 0 }}</div>
            <div style="font-size:.73rem;color:#9ca3af;">{{ $cfg['label'] }}</div>
        </div>
    </div>
    @endforeach

</div>

{{-- Filtros --}}
<div class="card" style="margin-bottom:18px;">
    <div class="card__body" style="padding:14px 18px;">
        <form method="GET" style="display:flex;gap:10px;flex-wrap:wrap;align-items:center;">

            {{-- Filtros rápidos de status --}}
            <div style="display:flex;gap:6px;flex-wrap:wrap;">
                <a href="{{ route('orcamentos.index', request()->except('status','page')) }}"
                   class="filtro-status {{ !request('status') ? 'ativo' : '' }}"
                   style="{{ !request('status') ? 'border-color:#e63946;color:#e63946;background:#fff5f5;' : '' }}">
                    Todos
                </a>
                @foreach(['aguardando' => '⏳', 'aprovado' => '✅', 'reprovado' => '❌', 'expirado' => '⚠️'] as $st => $emoji)
                <a href="{{ route('orcamentos.index', array_merge(request()->except('status','page'), ['status' => $st])) }}"
                   class="filtro-status {{ request('status') === $st ? 'ativo' : '' }}"
                   style="{{ request('status') === $st ? 'border-color:#e63946;color:#e63946;background:#fff5f5;' : '' }}">
                    {{ $emoji }} {{ ucfirst($st) }}
                </a>
                @endforeach
            </div>

            <div style="width:1px;height:24px;background:#e5e7eb;"></div>

            {{-- Filtros de período --}}
            @foreach(['hoje' => 'Hoje', 'semana' => 'Esta semana', 'mes' => 'Este mês'] as $per => $label)
            <a href="{{ route('orcamentos.index', array_merge(request()->except('periodo','page'), ['periodo' => $per])) }}"
               class="filtro-status {{ request('periodo') === $per ? 'ativo' : '' }}"
               style="{{ request('periodo') === $per ? 'border-color:#3b82f6;color:#1e3a8a;background:rgba(59,130,246,.06);' : '' }}">
                {{ $label }}
            </a>
            @endforeach

            <div style="width:1px;height:24px;background:#e5e7eb;"></div>

            <div class="form-group" style="flex:2;min-width:180px;margin:0;">
                <input type="text" name="busca" class="form-control"
                       placeholder="Nº, cliente..." value="{{ request('busca') }}" style="height:36px;">
                @if(request('status'))   <input type="hidden" name="status"  value="{{ request('status') }}"> @endif
                @if(request('periodo'))  <input type="hidden" name="periodo" value="{{ request('periodo') }}"> @endif
            </div>

            <button type="submit" class="btn btn--primary btn--sm">Filtrar</button>
            <a href="{{ route('orcamentos.index') }}" class="btn btn--secondary btn--sm">Limpar</a>
        </form>
    </div>
</div>

{{-- Tabela --}}
<div class="card">
    <div style="overflow-x:auto;">
        <table class="erp-table">
            <thead>
                <tr>
                    <th>Nº</th>
                    <th>Cliente</th>
                    <th>Veículo</th>
                    <th>Técnico</th>
                    <th>Validade</th>
                    <th>Valor Total</th>
                    <th>Status</th>
                    <th style="width:50px;"></th>
                </tr>
            </thead>
            <tbody>
                @forelse($orcamentos as $orc)
                <tr>
                    <td>
                        <span style="font-family:'DM Mono',monospace;font-size:.82rem;font-weight:600;color:#374151;">
                            {{ $orc->numero }}
                        </span>
                        <div style="font-size:.7rem;color:#9ca3af;">{{ $orc->created_at->format('d/m/Y H:i') }}</div>
                    </td>
                    <td>
                        @if($orc->cliente)
                            <div style="font-weight:500;font-size:.85rem;">
                                {{ $orc->cliente->nome_completo ?? $orc->cliente->razao_social }}
                            </div>
                        @else
                            <span style="color:#d1d5db;font-size:.82rem;">Sem cliente</span>
                        @endif
                    </td>
                    <td>
                        @if($orc->veiculo)
                            <div style="font-size:.82rem;">
                                <span style="font-family:'DM Mono',monospace;font-weight:600;">{{ $orc->veiculo->placa }}</span>
                                <div style="color:#9ca3af;font-size:.75rem;">{{ $orc->veiculo->marca }} {{ $orc->veiculo->modelo }}</div>
                            </div>
                        @else
                            <span style="color:#d1d5db;">—</span>
                        @endif
                    </td>
                    <td>
                        <span style="font-size:.82rem;">{{ $orc->tecnico?->nome_completo ?? '—' }}</span>
                    </td>
                    <td>
                        @if($orc->validade)
                            @php $expirado = \Carbon\Carbon::parse($orc->validade)->isPast(); @endphp
                            <span style="font-size:.82rem;color:{{ $expirado ? '#ef4444' : '#374151' }};">
                                {{ \Carbon\Carbon::parse($orc->validade)->format('d/m/Y') }}
                                @if($expirado && $orc->status === 'aguardando')
                                    <br><span style="font-size:.7rem;color:#ef4444;">Expirado</span>
                                @endif
                            </span>
                        @else
                            <span style="color:#d1d5db;">—</span>
                        @endif
                    </td>
                    <td>
                        <span style="font-weight:700;font-size:.9rem;color:#111827;">
                            R$ {{ number_format($orc->valor_total, 2, ',', '.') }}
                        </span>
                    </td>
                    <td>
                        <span class="status-pill status-{{ $orc->status }}">
                            @if($orc->status === 'aguardando') ⏳
                            @elseif($orc->status === 'aprovado') ✅
                            @elseif($orc->status === 'reprovado') ❌
                            @else ⚠️
                            @endif
                            {{ ucfirst($orc->status) }}
                        </span>
                        @if($orc->assinado_em)
                            <div style="font-size:.68rem;color:#9ca3af;margin-top:2px;">
                                Assinado {{ $orc->assinado_em->format('d/m H:i') }}
                            </div>
                        @endif
                    </td>
                    <td>
                        <button class="btn-acao-orc"
                                onclick="abrirMenuOrc(event, {{ $orc->id }}, '{{ $orc->numero }}', '{{ $orc->status }}')"
                                title="Ações">
                            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <circle cx="12" cy="5" r="1"/><circle cx="12" cy="12" r="1"/><circle cx="12" cy="19" r="1"/>
                            </svg>
                        </button>
                    </td>
                </tr>
                @empty
                <tr>
                    <td colspan="8" style="text-align:center;padding:48px;color:#9ca3af;">
                        <svg width="44" height="44" viewBox="0 0 24 24" fill="none" stroke="#d1d5db" stroke-width="1.5" style="margin:0 auto 14px;display:block;">
                            <path d="M14 2H6a2 2 0 00-2 2v16a2 2 0 002 2h12a2 2 0 002-2V8z"/>
                            <polyline points="14 2 14 8 20 8"/>
                            <line x1="16" y1="13" x2="8" y2="13"/>
                            <line x1="16" y1="17" x2="8" y2="17"/>
                            <polyline points="10 9 9 9 8 9"/>
                        </svg>
                        Nenhum orçamento encontrado.
                        <button class="btn btn--primary btn--sm" onclick="abrirModalNovoOrcamento()"
                                style="margin-top:12px;display:block;margin-inline:auto;">
                            Criar primeiro orçamento
                        </button>
                    </td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @if($orcamentos->hasPages())
    <div style="padding:14px 18px;border-top:1px solid #f1f5f9;display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:10px;">
        <span style="font-size:.82rem;color:#9ca3af;">
            {{ $orcamentos->firstItem() }}–{{ $orcamentos->lastItem() }} de {{ $orcamentos->total() }}
        </span>
        <div style="display:flex;gap:4px;">
            @if($orcamentos->onFirstPage())
                <span class="btn btn--secondary btn--sm" style="opacity:.4;cursor:default;">‹</span>
            @else
                <a href="{{ $orcamentos->previousPageUrl() }}" class="btn btn--secondary btn--sm">‹</a>
            @endif
            @foreach($orcamentos->getUrlRange(max(1,$orcamentos->currentPage()-2), min($orcamentos->lastPage(),$orcamentos->currentPage()+2)) as $page => $url)
                @if($page == $orcamentos->currentPage())
                    <span class="btn btn--primary btn--sm">{{ $page }}</span>
                @else
                    <a href="{{ $url }}" class="btn btn--secondary btn--sm">{{ $page }}</a>
                @endif
            @endforeach
            @if($orcamentos->hasMorePages())
                <a href="{{ $orcamentos->nextPageUrl() }}" class="btn btn--secondary btn--sm">›</a>
            @else
                <span class="btn btn--secondary btn--sm" style="opacity:.4;cursor:default;">›</span>
            @endif
        </div>
    </div>
    @endif
</div>

{{-- Menu global de ações --}}
<div id="menu-orc-global" style="display:none;position:fixed;z-index:9999;background:#fff;border:1px solid #e5e7eb;border-radius:10px;box-shadow:0 8px 28px rgba(0,0,0,.13);padding:4px;min-width:200px;"></div>

{{-- Modal Orçamento --}}
@include('orcamentos.modal-form')

@pushOnce('scripts')
<script>
// ── Menu de ações ─────────────────────────────────────────────
function abrirMenuOrc(event, id, numero, status) {
    event.stopPropagation();
    const aprovado  = status === 'aprovado';
    const aguardando = status === 'aguardando';
    const menu = document.getElementById('menu-orc-global');

    menu.innerHTML = `
        <button class="mnu-item" onclick="verOrcamento(${id});fecharMenuOrc()">
            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>
            Visualizar
        </button>
        ${!aprovado ? `
        <button class="mnu-item" onclick="editarOrcamento(${id});fecharMenuOrc()">
            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M11 4H4a2 2 0 00-2 2v14a2 2 0 002 2h14a2 2 0 002-2v-7"/><path d="M18.5 2.5a2.121 2.121 0 013 3L12 15l-4 1 1-4 9.5-9.5z"/></svg>
            Editar
        </button>` : ''}
        ${aguardando ? `
        <button class="mnu-item" onclick="reenviarWpp(${id});fecharMenuOrc()">
            <svg width="14" height="14" viewBox="0 0 24 24" fill="#25d366"><path d="M17.472 14.382c-.297-.149-1.758-.867-2.03-.967-.273-.099-.471-.148-.67.15-.197.297-.767.966-.94 1.164-.173.199-.347.223-.644.075-.297-.15-1.255-.463-2.39-1.475-.883-.788-1.48-1.761-1.653-2.059-.173-.297-.018-.458.13-.606.134-.133.298-.347.446-.52.149-.174.198-.298.298-.497.099-.198.05-.371-.025-.52-.075-.149-.669-1.612-.916-2.207-.242-.579-.487-.5-.669-.51-.173-.008-.371-.01-.57-.01-.198 0-.52.074-.792.372-.272.297-1.04 1.016-1.04 2.479 0 1.462 1.065 2.875 1.213 3.074.149.198 2.096 3.2 5.077 4.487.709.306 1.262.489 1.694.625.712.227 1.36.195 1.871.118.571-.085 1.758-.719 2.006-1.413.248-.694.248-1.289.173-1.413-.074-.124-.272-.198-.57-.347m-5.421 7.403h-.004a9.87 9.87 0 01-5.031-1.378l-.361-.214-3.741.982.998-3.648-.235-.374a9.86 9.86 0 01-1.51-5.26c.001-5.45 4.436-9.884 9.888-9.884 2.64 0 5.122 1.03 6.988 2.898a9.825 9.825 0 012.893 6.994c-.003 5.45-4.437 9.884-9.885 9.884m8.413-18.297A11.815 11.815 0 0012.05 0C5.495 0 .16 5.335.157 11.892c0 2.096.547 4.142 1.588 5.945L.057 24l6.305-1.654a11.882 11.882 0 005.683 1.448h.005c6.554 0 11.89-5.335 11.893-11.893a11.821 11.821 0 00-3.48-8.413z"/></svg>
            Reenviar WhatsApp
        </button>` : ''}
        ${aprovado ? `
        <button class="mnu-item" onclick="converterEmOs(${id});fecharMenuOrc()">
            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M14.7 6.3a1 1 0 000 1.4l1.6 1.6a1 1 0 001.4 0l3.77-3.77a6 6 0 01-7.94 7.94l-6.91 6.91a2.12 2.12 0 01-3-3l6.91-6.91a6 6 0 017.94-7.94l-3.76 3.76z"/></svg>
            Converter em OS
        </button>` : ''}
        ${aguardando ? `
        <div style="height:1px;background:#f1f5f9;margin:4px 0;"></div>
        <button class="mnu-item mnu-item--danger" onclick="cancelarOrcamento(${id},'${numero}');fecharMenuOrc()">
            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><line x1="15" y1="9" x2="9" y2="15"/><line x1="9" y1="9" x2="15" y2="15"/></svg>
            Cancelar
        </button>` : ''}
        ${!aprovado ? `
        <button class="mnu-item mnu-item--danger" onclick="excluirOrcamento(${id},'${numero}','${status}');fecharMenuOrc()">
            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="3 6 5 6 21 6"/><path d="M19 6l-1 14H6L5 6"/><path d="M9 6V4h6v2"/></svg>
            Excluir
        </button>` : ''}`;

    const btn  = event.currentTarget;
    const rect = btn.getBoundingClientRect();
    const menuW = 200;
    let top  = rect.bottom + 6;
    let left = rect.right - menuW;
    if (left < 8) left = 8;
    if (top + 250 > window.innerHeight - 8) top = rect.top - 250 - 6;
    menu.style.top           = top + 'px';
    menu.style.left          = left + 'px';
    menu.style.display       = 'flex';
    menu.style.flexDirection = 'column';
}

function fecharMenuOrc() { document.getElementById('menu-orc-global').style.display = 'none'; }
document.addEventListener('click', e => {
    if (!e.target.closest('#menu-orc-global') && !e.target.closest('.btn-acao-orc')) fecharMenuOrc();
});
document.addEventListener('scroll', fecharMenuOrc, true);

// ── Ações ─────────────────────────────────────────────────────
function abrirModalNovoOrcamento() {
    _orcamentoId = null;
    document.getElementById('modal-orc-titulo').textContent = 'Novo Orçamento';
    document.getElementById('form-orcamento').action = '{{ route("orcamentos.store") }}';
    document.getElementById('form-orcamento-method').value = 'POST';
    limparFormOrcamento();
    document.getElementById('modal-orcamento').style.display = 'flex';
    abrirAbaOrc('orc-aba-inicial');
}

async function verOrcamento(id) {
    window.location.href = `/orcamentos/${id}`;
}

async function editarOrcamento(id) {
    _orcamentoId = id;
    document.getElementById('modal-orc-titulo').textContent = 'Editar Orçamento';
    document.getElementById('form-orcamento').action = `/orcamentos/${id}`;
    document.getElementById('form-orcamento-method').value = 'PUT';
    document.getElementById('modal-orcamento').style.display = 'flex';
    abrirAbaOrc('orc-aba-inicial');

    try {
        const res  = await fetch(`/orcamentos/${id}`, { headers: { 'Accept': 'application/json' } });
        const json = await res.json();
        await preencherFormOrcamento(json.dados ?? {});
    } catch(e) {
        alerta('error', 'Erro ao carregar orçamento.');
        document.getElementById('modal-orcamento').style.display = 'none';
    }
}

async function reenviarWpp(id) {
    const { ok, data } = await ajax(`/orcamentos/${id}/reenviar-whatsapp`, { method: 'POST' });
    ok ? alerta('success', data.mensagem) : alerta('error', data.mensagem);
}

async function converterEmOs(id) {
    const { isConfirmed } = await Swal.fire({
        icon: 'question',
        title: 'Converter em Ordem de Serviço?',
        text: 'Os dados do orçamento serão copiados para uma nova OS.',
        showCancelButton: true,
        confirmButtonText: 'Converter',
        cancelButtonText: 'Cancelar',
        confirmButtonColor: '#e63946',
    });
    if (!isConfirmed) return;
    const { ok, data } = await ajax(`/orcamentos/${id}/converter-em-os`, { method: 'POST' });
    if (ok && data.dados?.redirect) {
        window.location.href = data.dados.redirect;
    } else {
        alerta('error', data.mensagem ?? 'Erro ao converter.');
    }
}

async function cancelarOrcamento(id, numero) {
    const { isConfirmed } = await Swal.fire({
        icon: 'warning',
        title: `Cancelar orçamento ${numero}?`,
        text: 'O status será alterado para "Reprovado".',
        showCancelButton: true,
        confirmButtonText: 'Cancelar Orçamento',
        cancelButtonText: 'Voltar',
        confirmButtonColor: '#ef4444',
    });
    if (!isConfirmed) return;
    const { ok, data } = await ajax(`/orcamentos/${id}/cancelar`, { method: 'POST' });
    if (ok) { alerta('success', data.mensagem); setTimeout(() => location.reload(), 1200); }
    else    { alerta('error', data.mensagem); }
}

async function excluirOrcamento(id, numero, status) {
    const ok = await confirmarExclusao(`Excluir o orçamento ${numero}?`);
    if (!ok) return;
    const { ok: s, data } = await ajax(`/orcamentos/${id}`, { method: 'DELETE' });
    if (s) { alerta('success', data.mensagem); setTimeout(() => location.reload(), 1200); }
    else   { alerta('error', data.mensagem); }
}
</script>
@endPushOnce

@endsection
