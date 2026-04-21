@extends('layouts.app')
@section('title', 'Ordens de Serviço')

@pushOnce('styles')
<style>
.btn-acao-os{padding:5px 8px;border-radius:6px;border:1px solid #e5e7eb;background:#fff;cursor:pointer;color:#6b7280;transition:all .12s;display:inline-flex;align-items:center;}
.btn-acao-os:hover{border-color:#e63946;color:#e63946;}
.status-badge-os{display:inline-flex;align-items:center;gap:5px;padding:3px 10px;border-radius:20px;font-size:.72rem;font-weight:700;white-space:nowrap;}
.placa-tag{font-family:'DM Mono',monospace;font-size:.8rem;font-weight:700;background:#1e2535;color:#fff;padding:2px 8px;border-radius:5px;letter-spacing:.06em;}
.stat-card{background:#fff;border:1px solid #e5e7eb;border-radius:12px;padding:14px 18px;display:flex;align-items:center;gap:12px;}
.filtro-btn{padding:6px 12px;border-radius:8px;border:1px solid #e5e7eb;background:#fff;font-size:.78rem;cursor:pointer;transition:all .12s;color:#374151;text-decoration:none;display:inline-flex;align-items:center;gap:4px;}
.filtro-btn:hover,.filtro-btn.ativo{border-color:#e63946;color:#e63946;background:#fff5f5;}
</style>
@endPushOnce

@section('content')

<div class="page-header">
    <div>
        <h1 class="page-title">Ordens de Serviço</h1>
        <p class="page-subtitle">{{ $ordens->total() }} OS encontrada(s)</p>
    </div>
    <button class="btn btn--primary" onclick="abrirModalNovaOs()">
        <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><path d="M12 5v14M5 12h14"/></svg>
        Nova OS
    </button>
</div>

{{-- Stats por status --}}
@if($totaisPorStatus->count() > 0)
<div style="display:flex;gap:10px;flex-wrap:wrap;margin-bottom:20px;overflow-x:auto;padding-bottom:4px;">
    @foreach($totaisPorStatus as $stat)
    <div class="stat-card" style="flex-shrink:0;">
        <div style="width:10px;height:10px;border-radius:50%;background:{{ $stat->statusOs?->cor ?? '#9ca3af' }};flex-shrink:0;"></div>
        <div>
            <div style="font-size:1.2rem;font-weight:700;color:#111827;">{{ $stat->total }}</div>
            <div style="font-size:.72rem;color:#9ca3af;white-space:nowrap;">{{ $stat->statusOs?->nome ?? 'Status' }}</div>
        </div>
    </div>
    @endforeach
</div>
@endif

{{-- Filtros --}}
<div class="card" style="margin-bottom:18px;">
    <div class="card__body" style="padding:14px 18px;">
        <form method="GET" style="display:flex;gap:10px;flex-wrap:wrap;align-items:flex-end;">

            <div style="display:flex;gap:6px;flex-wrap:wrap;">
                <a href="{{ route('os.index') }}" class="filtro-btn {{ !request('periodo') ? 'ativo' : '' }}">Todas</a>
                <a href="{{ route('os.index', ['periodo' => 'hoje'] + request()->except('periodo','page')) }}"
                   class="filtro-btn {{ request('periodo') === 'hoje' ? 'ativo' : '' }}">Hoje</a>
                <a href="{{ route('os.index', ['periodo' => 'semana'] + request()->except('periodo','page')) }}"
                   class="filtro-btn {{ request('periodo') === 'semana' ? 'ativo' : '' }}">Esta Semana</a>
                <a href="{{ route('os.index', ['periodo' => 'mes'] + request()->except('periodo','page')) }}"
                   class="filtro-btn {{ request('periodo') === 'mes' ? 'ativo' : '' }}">Este Mês</a>
            </div>

            <div style="width:1px;height:24px;background:#e5e7eb;"></div>

            <div class="form-group" style="min-width:140px;margin:0;">
                <select name="status_os_id" class="form-control" style="height:36px;font-size:.82rem;">
                    <option value="">Todos os status</option>
                    @foreach($statusList as $st)
                        <option value="{{ $st->id }}" {{ request('status_os_id') == $st->id ? 'selected' : '' }}>
                            {{ $st->nome }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div class="form-group" style="min-width:130px;margin:0;">
                <select name="tecnico_id" class="form-control" style="height:36px;font-size:.82rem;">
                    <option value="">Todos técnicos</option>
                    @foreach($tecnicos as $tec)
                        <option value="{{ $tec->id }}" {{ request('tecnico_id') == $tec->id ? 'selected' : '' }}>
                            {{ $tec->nome_completo }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div class="form-group" style="flex:2;min-width:180px;margin:0;">
                <input type="text" name="busca" class="form-control"
                       placeholder="Nº OS, cliente, placa..." value="{{ request('busca') }}" style="height:36px;">
                @foreach(request()->except('busca','page') as $k => $v)
                    <input type="hidden" name="{{ $k }}" value="{{ $v }}">
                @endforeach
            </div>

            <button type="submit" class="btn btn--primary btn--sm">Filtrar</button>
            <a href="{{ route('os.index') }}" class="btn btn--secondary btn--sm">Limpar</a>
        </form>
    </div>
</div>

{{-- Tabela --}}
<div class="card">
    <div style="overflow-x:auto;">
        <table class="erp-table">
            <thead>
                <tr>
                    <th>Nº OS</th>
                    <th>Cliente</th>
                    <th>Veículo</th>
                    <th>Técnico</th>
                    <th>Previsão</th>
                    <th>Valor</th>
                    <th>Status</th>
                    <th style="width:50px;"></th>
                </tr>
            </thead>
            <tbody>
                @forelse($ordens as $os)
                <tr>
                    <td>
                        <a href="{{ route('os.show', $os->id) }}"
                           style="font-family:'DM Mono',monospace;font-size:.83rem;font-weight:600;color:#e63946;text-decoration:none;">
                            {{ $os->numero }}
                        </a>
                        <div style="font-size:.7rem;color:#9ca3af;">{{ $os->created_at->format('d/m/Y H:i') }}</div>
                    </td>
                    <td>
                        <div style="font-weight:500;font-size:.85rem;">
                            {{ $os->cliente?->nome_completo ?? $os->cliente?->razao_social ?? '—' }}
                        </div>
                    </td>
                    <td>
                        @if($os->veiculo)
                            <span class="placa-tag">{{ $os->veiculo->placa }}</span>
                            <div style="font-size:.72rem;color:#9ca3af;margin-top:2px;">
                                {{ $os->veiculo->marca }} {{ $os->veiculo->modelo }}
                            </div>
                        @else
                            <span style="color:#d1d5db;">—</span>
                        @endif
                    </td>
                    <td style="font-size:.83rem;">{{ $os->tecnico?->nome_completo ?? '—' }}</td>
                    <td>
                        @if($os->previsao_entrega)
                            @php $atrasada = \Carbon\Carbon::parse($os->previsao_entrega)->isPast(); @endphp
                            <span style="font-size:.82rem;color:{{ $atrasada ? '#ef4444' : '#374151' }};">
                                {{ \Carbon\Carbon::parse($os->previsao_entrega)->format('d/m/Y H:i') }}
                                @if($atrasada)<div style="font-size:.68rem;color:#ef4444;">Atrasada</div>@endif
                            </span>
                        @else
                            <span style="color:#d1d5db;">—</span>
                        @endif
                    </td>
                    <td style="font-weight:700;font-size:.88rem;">
                        R$ {{ number_format($os->valor_total, 2, ',', '.') }}
                    </td>
                    <td>
                        <span class="status-badge-os"
                              style="background:{{ $os->statusOs?->cor ?? '#9ca3af' }}20;color:{{ $os->statusOs?->cor ?? '#9ca3af' }};border:1px solid {{ $os->statusOs?->cor ?? '#e5e7eb' }}40;">
                            <span style="width:7px;height:7px;border-radius:50%;background:{{ $os->statusOs?->cor ?? '#9ca3af' }};flex-shrink:0;"></span>
                            {{ $os->statusOs?->nome ?? '—' }}
                        </span>
                        @if($os->assinado_em)
                            <div style="font-size:.68rem;color:#10b981;margin-top:2px;">✅ Assinada</div>
                        @endif
                    </td>
                    <td>
                        <button class="btn-acao-os"
                                onclick="abrirMenuOs(event, {{ $os->id }}, '{{ $os->numero }}', {{ $os->no_caixa ? 'true' : 'false' }})"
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
                            <path d="M14.7 6.3a1 1 0 000 1.4l1.6 1.6a1 1 0 001.4 0l3.77-3.77a6 6 0 01-7.94 7.94l-6.91 6.91a2.12 2.12 0 01-3-3l6.91-6.91a6 6 0 017.94-7.94l-3.76 3.76z"/>
                        </svg>
                        Nenhuma OS encontrada.
                        <button class="btn btn--primary btn--sm" onclick="abrirModalNovaOs()"
                                style="margin-top:12px;display:block;margin-inline:auto;">Criar primeira OS</button>
                    </td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @if($ordens->hasPages())
    <div style="padding:14px 18px;border-top:1px solid #f1f5f9;display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:10px;">
        <span style="font-size:.82rem;color:#9ca3af;">{{ $ordens->firstItem() }}–{{ $ordens->lastItem() }} de {{ $ordens->total() }}</span>
        <div style="display:flex;gap:4px;">
            @if($ordens->onFirstPage())
                <span class="btn btn--secondary btn--sm" style="opacity:.4;cursor:default;">‹</span>
            @else
                <a href="{{ $ordens->previousPageUrl() }}" class="btn btn--secondary btn--sm">‹</a>
            @endif
            @foreach($ordens->getUrlRange(max(1,$ordens->currentPage()-2),min($ordens->lastPage(),$ordens->currentPage()+2)) as $page => $url)
                @if($page == $ordens->currentPage())
                    <span class="btn btn--primary btn--sm">{{ $page }}</span>
                @else
                    <a href="{{ $url }}" class="btn btn--secondary btn--sm">{{ $page }}</a>
                @endif
            @endforeach
            @if($ordens->hasMorePages())
                <a href="{{ $ordens->nextPageUrl() }}" class="btn btn--secondary btn--sm">›</a>
            @else
                <span class="btn btn--secondary btn--sm" style="opacity:.4;cursor:default;">›</span>
            @endif
        </div>
    </div>
    @endif
</div>

{{-- Menu global --}}
<div id="menu-os-global" style="display:none;position:fixed;z-index:9999;background:#fff;border:1px solid #e5e7eb;border-radius:10px;box-shadow:0 8px 28px rgba(0,0,0,.13);padding:4px;min-width:190px;"></div>

{{-- Modal OS --}}
@include('ordens-servico.modal-form')

@pushOnce('scripts')
<script>
function abrirMenuOs(event, id, numero, noCaixa) {
    event.stopPropagation();
    const menu = document.getElementById('menu-os-global');
    const btnCaixa = noCaixa
        ? `<button class="mnu-item" disabled style="opacity:.45;cursor:not-allowed;">
               <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="20 6 9 17 4 12"/></svg>
               Já no Caixa
           </button>`
        : `<button class="mnu-item" onclick="enviarAoCaixa(${id},'${numero}');fecharMenuOs()" style="color:#f59e0b;">
               <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="2" y="7" width="20" height="14" rx="2"/><path d="M16 7V5a2 2 0 00-2-2h-4a2 2 0 00-2 2v2"/><line x1="12" y1="12" x2="12" y2="16"/><line x1="10" y1="14" x2="14" y2="14"/></svg>
               Enviar ao Caixa
           </button>`;
    menu.innerHTML = `
        <button class="mnu-item" onclick="window.location='/ordens-servico/${id}';fecharMenuOs()">
            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>
            Visualizar OS
        </button>
        <button class="mnu-item" onclick="editarOs(${id});fecharMenuOs()">
            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M11 4H4a2 2 0 00-2 2v14a2 2 0 002 2h14a2 2 0 002-2v-7"/><path d="M18.5 2.5a2.121 2.121 0 013 3L12 15l-4 1 1-4 9.5-9.5z"/></svg>
            Editar
        </button>
        ${btnCaixa}
        <button class="mnu-item" onclick="window.print();fecharMenuOs()">
            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="6 9 6 2 18 2 18 9"/><path d="M6 18H4a2 2 0 01-2-2v-5a2 2 0 012-2h16a2 2 0 012 2v5a2 2 0 01-2 2h-2"/><rect x="6" y="14" width="12" height="8"/></svg>
            Imprimir
        </button>`;

    const btn  = event.currentTarget;
    const rect = btn.getBoundingClientRect();
    const menuW = 190;
    let top  = rect.bottom + 6;
    let left = rect.right - menuW;
    if (left < 8) left = 8;
    if (top + 140 > window.innerHeight - 8) top = rect.top - 140 - 6;
    menu.style.top           = top + 'px';
    menu.style.left          = left + 'px';
    menu.style.display       = 'flex';
    menu.style.flexDirection = 'column';
}

function fecharMenuOs() { document.getElementById('menu-os-global').style.display = 'none'; }
document.addEventListener('click', e => {
    if (!e.target.closest('#menu-os-global') && !e.target.closest('.btn-acao-os')) fecharMenuOs();
});

function abrirModalNovaOs() {
    _osId = null;
    document.getElementById('modal-os-titulo').textContent = 'Nova Ordem de Serviço';
    document.getElementById('form-os').action = '{{ route("os.store") }}';
    document.getElementById('form-os-method').value = 'POST';
    limparFormOs();
    document.getElementById('modal-os').style.display = 'flex';
    abrirAbaOs('os-aba-inicial');
}

async function enviarAoCaixa(id, numero) {
    if (!confirm(`Enviar OS #${numero} ao Frente de Caixa?\n\nO caixa poderá receber o pagamento e emitir notas fiscais.`)) return;
    const { ok, data } = await ajax(`/ordens-servico/${id}/enviar-caixa`, { method: 'POST' });
    if (ok) {
        alerta('success', data.mensagem);
        // Atualiza o botão do menu para desabilitar o envio
        setTimeout(() => location.reload(), 1200);
    }
}

async function editarOs(id) {
    _osId = id;
    document.getElementById('modal-os-titulo').textContent = 'Editar OS';
    document.getElementById('form-os').action = `/ordens-servico/${id}`;
    document.getElementById('form-os-method').value = 'PUT';
    document.getElementById('modal-os').style.display = 'flex';
    abrirAbaOs('os-aba-inicial');
    try {
        const res  = await fetch(`/ordens-servico/${id}`, { headers: { 'Accept': 'application/json' } });
        const json = await res.json();
        await preencherFormOs(json.dados ?? {});
    } catch(e) {
        alerta('error', 'Erro ao carregar OS.');
        document.getElementById('modal-os').style.display = 'none';
    }
}
</script>
@endPushOnce

@endsection
