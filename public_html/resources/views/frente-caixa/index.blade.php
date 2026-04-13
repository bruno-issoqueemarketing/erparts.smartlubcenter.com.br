@extends('layouts.app')
@section('title', 'Frente de Caixa')

@pushOnce('styles')
<style>
/* ── Layout ──────────────────────────────────────────────────── */
.caixa-card{background:#fff;border:1px solid #e5e7eb;border-radius:12px;padding:16px 18px;display:flex;align-items:center;gap:14px;transition:box-shadow .15s;}
.caixa-card:hover{box-shadow:0 4px 14px rgba(0,0,0,.07);}
.caixa-icon{width:44px;height:44px;border-radius:10px;display:flex;align-items:center;justify-content:center;flex-shrink:0;}
/* ── Linha de venda ──────────────────────────────────────────── */
.venda-row{background:#fff;border:1px solid #e5e7eb;border-radius:12px;padding:14px 16px;display:grid;grid-template-columns:auto 1fr auto auto;gap:14px;align-items:center;transition:box-shadow .15s,border-color .15s;}
.venda-row:hover{box-shadow:0 4px 16px rgba(0,0,0,.07);}
.venda-row.vencida{border-left:3px solid #ef4444;}
.venda-row.hoje{border-left:3px solid #f59e0b;}
.tipo-badge{font-size:.68rem;font-weight:700;padding:3px 8px;border-radius:8px;letter-spacing:.04em;}
.tipo-pdv{background:rgba(59,130,246,.1);color:#1e3a8a;}
.tipo-os{background:rgba(230,57,70,.1);color:#991b1b;}
.placa-tag{font-family:'DM Mono',monospace;font-size:.78rem;font-weight:700;background:#1e2535;color:#fff;padding:2px 7px;border-radius:5px;}
/* ── Botões de ação ──────────────────────────────────────────── */
.btn-caixa{display:inline-flex;align-items:center;gap:5px;padding:5px 10px;border-radius:8px;border:1px solid #e5e7eb;background:#fff;cursor:pointer;font-size:.76rem;color:#374151;transition:all .12s;white-space:nowrap;}
.btn-caixa:hover{border-color:#e63946;color:#e63946;}
.btn-caixa.verde{border-color:#a7f3d0;color:#065f46;background:#f0fdf4;}
.btn-caixa.verde:hover{border-color:#10b981;background:#dcfce7;}
.btn-caixa.amarelo{border-color:#fde68a;color:#92400e;background:#fffbeb;}
.btn-caixa.vermelho{border-color:#fca5a5;color:#991b1b;background:#fef2f2;}
/* ── Modal ───────────────────────────────────────────────────── */
.tab-fin{padding:8px 14px;border-bottom:2px solid transparent;font-size:.82rem;color:#6b7280;background:none;cursor:pointer;border-left:none;border-right:none;border-top:none;transition:all .15s;}
.tab-fin.ativo{border-bottom-color:#e63946;color:#e63946;font-weight:500;}
/* ── Filtros ─────────────────────────────────────────────────── */
.filtro-chip{padding:5px 12px;border-radius:20px;border:1px solid #e5e7eb;background:#fff;font-size:.78rem;cursor:pointer;color:#374151;text-decoration:none;display:inline-flex;align-items:center;transition:all .12s;}
.filtro-chip:hover,.filtro-chip.ativo{border-color:#e63946;color:#e63946;background:#fff5f5;}
/* ── Alerta vencimento ───────────────────────────────────────── */
.venc-tag{font-size:.68rem;font-weight:700;padding:2px 6px;border-radius:6px;}
.venc-atrasado{background:#fef2f2;color:#ef4444;}
.venc-hoje{background:#fef3c7;color:#92400e;}
.venc-ok{background:#f0fdf4;color:#10b981;}
</style>
@endPushOnce

@section('content')

<div class="page-header">
    <div>
        <h1 class="page-title">Frente de Caixa</h1>
        <p class="page-subtitle">Vendas com pagamento em aberto — {{ now()->format('d/m/Y') }}</p>
    </div>
    <div style="display:flex;gap:8px;">
        <button class="btn btn--secondary btn--sm" onclick="abrirResumoCaixa()">
            <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="2" y="3" width="20" height="14" rx="2"/><line x1="8" y1="21" x2="16" y2="21"/><line x1="12" y1="17" x2="12" y2="21"/></svg>
            Resumo do Caixa
        </button>
        <a href="{{ route('pdv.index') }}" class="btn btn--primary btn--sm">
            <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="9" cy="21" r="1"/><circle cx="20" cy="21" r="1"/><path d="M1 1h4l2.68 13.39a2 2 0 002 1.61h9.72a2 2 0 001.95-1.57L23 6H6"/></svg>
            Ir ao PDV
        </a>
    </div>
</div>

{{-- Stats do caixa ──────────────────────────────────────────────── --}}
<div style="display:grid;grid-template-columns:repeat(auto-fill,minmax(200px,1fr));gap:14px;margin-bottom:22px;">

    <div class="caixa-card">
        <div class="caixa-icon" style="background:rgba(230,57,70,.1);">
            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="#e63946" stroke-width="2"><line x1="12" y1="1" x2="12" y2="23"/><path d="M17 5H9.5a3.5 3.5 0 000 7h5a3.5 3.5 0 010 7H6"/></svg>
        </div>
        <div>
            <div style="font-size:1.3rem;font-weight:800;color:#e63946;">R$ {{ number_format($stats['total_aberto'], 2, ',', '.') }}</div>
            <div style="font-size:.72rem;color:#9ca3af;">Total em aberto</div>
        </div>
    </div>

    <div class="caixa-card">
        <div class="caixa-icon" style="background:rgba(16,185,129,.1);">
            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="#10b981" stroke-width="2"><polyline points="20 6 9 17 4 12"/></svg>
        </div>
        <div>
            <div style="font-size:1.3rem;font-weight:800;color:#10b981;">R$ {{ number_format($stats['total_recebido_hoje'], 2, ',', '.') }}</div>
            <div style="font-size:.72rem;color:#9ca3af;">Recebido hoje</div>
        </div>
    </div>

    <div class="caixa-card" style="{{ $stats['vencidos'] > 0 ? 'border-color:#fca5a5;' : '' }}">
        <div class="caixa-icon" style="background:rgba(239,68,68,.1);">
            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="#ef4444" stroke-width="2"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/></svg>
        </div>
        <div>
            <div style="font-size:1.3rem;font-weight:800;color:{{ $stats['vencidos'] > 0 ? '#ef4444' : '#111827' }};">{{ $stats['vencidos'] }}</div>
            <div style="font-size:.72rem;color:#9ca3af;">Títulos vencidos</div>
        </div>
    </div>

    <div class="caixa-card">
        <div class="caixa-icon" style="background:rgba(245,158,11,.1);">
            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="#f59e0b" stroke-width="2"><circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/></svg>
        </div>
        <div>
            <div style="font-size:1.3rem;font-weight:800;color:#f59e0b;">R$ {{ number_format($stats['a_vencer_hoje'], 2, ',', '.') }}</div>
            <div style="font-size:.72rem;color:#9ca3af;">Vence hoje</div>
        </div>
    </div>

    <div class="caixa-card">
        <div class="caixa-icon" style="background:#f1f5f9;">
            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="#9ca3af" stroke-width="2"><path d="M14 2H6a2 2 0 00-2 2v16a2 2 0 002 2h12a2 2 0 002-2V8z"/><polyline points="14 2 14 8 20 8"/></svg>
        </div>
        <div>
            <div style="font-size:1.3rem;font-weight:800;color:#111827;">{{ $stats['qtd_aberto'] }}</div>
            <div style="font-size:.72rem;color:#9ca3af;">Títulos em aberto</div>
        </div>
    </div>

</div>

{{-- Filtros ──────────────────────────────────────────────────────── --}}
<div class="card" style="margin-bottom:16px;">
    <div class="card__body" style="padding:12px 18px;">
        <form method="GET" style="display:flex;gap:8px;flex-wrap:wrap;align-items:center;">

            {{-- Tipo --}}
            <div style="display:flex;gap:5px;">
                <a href="{{ route('caixa.index', request()->except('tipo','page')) }}"
                   class="filtro-chip {{ !request('tipo') ? 'ativo' : '' }}">Todos</a>
                <a href="{{ route('caixa.index', array_merge(request()->except('tipo','page'), ['tipo' => 'pdv'])) }}"
                   class="filtro-chip {{ request('tipo') === 'pdv' ? 'ativo' : '' }}">
                    🛒 PDV
                </a>
                <a href="{{ route('caixa.index', array_merge(request()->except('tipo','page'), ['tipo' => 'os'])) }}"
                   class="filtro-chip {{ request('tipo') === 'os' ? 'ativo' : '' }}">
                    🔧 OS
                </a>
            </div>

            <div style="width:1px;height:22px;background:#e5e7eb;"></div>

            {{-- Período --}}
            @foreach(['hoje' => 'Hoje', 'semana' => 'Semana', 'mes' => 'Mês'] as $per => $label)
            <a href="{{ route('caixa.index', array_merge(request()->except('periodo','page'), ['periodo' => $per])) }}"
               class="filtro-chip {{ request('periodo') === $per ? 'ativo' : '' }}">{{ $label }}</a>
            @endforeach

            <div style="width:1px;height:22px;background:#e5e7eb;"></div>

            <input type="text" name="busca" class="form-control" placeholder="Nº, cliente, placa..."
                   value="{{ request('busca') }}" style="height:34px;flex:2;min-width:160px;">
            @foreach(request()->except('busca','page') as $k => $v)
                <input type="hidden" name="{{ $k }}" value="{{ $v }}">
            @endforeach
            <button type="submit" class="btn btn--primary btn--sm">Filtrar</button>
            <a href="{{ route('caixa.index') }}" class="btn btn--secondary btn--sm">Limpar</a>
        </form>
    </div>
</div>

{{-- Lista de vendas ──────────────────────────────────────────────── --}}
<div style="display:flex;flex-direction:column;gap:10px;">

    @forelse($itens as $item)
    @php
        $vencido  = $item['vencido'];
        $hoje     = $item['vencimento'] && \Carbon\Carbon::parse($item['vencimento'])->isToday();
        $rowClass = $vencido ? 'vencida' : ($hoje ? 'hoje' : '');
    @endphp
    <div class="venda-row {{ $rowClass }}" id="row-{{ $item['tipo'] }}-{{ $item['id'] }}">

        {{-- Ícone + tipo --}}
        <div style="display:flex;flex-direction:column;align-items:center;gap:4px;">
            @if($item['tipo'] === 'pdv')
                <div style="width:38px;height:38px;border-radius:10px;background:rgba(59,130,246,.1);display:flex;align-items:center;justify-content:center;">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="#3b82f6" stroke-width="2"><circle cx="9" cy="21" r="1"/><circle cx="20" cy="21" r="1"/><path d="M1 1h4l2.68 13.39a2 2 0 002 1.61h9.72a2 2 0 001.95-1.57L23 6H6"/></svg>
                </div>
                <span class="tipo-badge tipo-pdv">PDV</span>
            @else
                <div style="width:38px;height:38px;border-radius:10px;background:rgba(230,57,70,.1);display:flex;align-items:center;justify-content:center;">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="#e63946" stroke-width="2"><path d="M14.7 6.3a1 1 0 000 1.4l1.6 1.6a1 1 0 001.4 0l3.77-3.77a6 6 0 01-7.94 7.94l-6.91 6.91a2.12 2.12 0 01-3-3l6.91-6.91a6 6 0 017.94-7.94l-3.76 3.76z"/></svg>
                </div>
                <span class="tipo-badge tipo-os">OS</span>
            @endif
        </div>

        {{-- Dados principais --}}
        <div style="min-width:0;">
            <div style="display:flex;align-items:center;gap:8px;flex-wrap:wrap;margin-bottom:4px;">
                <span style="font-family:'DM Mono',monospace;font-weight:700;font-size:.9rem;color:#e63946;">
                    {{ $item['numero'] }}
                </span>
                @if($item['tipo'] === 'os' && $item['status'])
                    <span style="font-size:.68rem;padding:2px 7px;border-radius:10px;font-weight:700;background:{{ $item['status_cor'] }}20;color:{{ $item['status_cor'] }};">
                        {{ $item['status'] }}
                    </span>
                @endif
                @if($vencido)
                    <span class="venc-tag venc-atrasado">⚠️ VENCIDO</span>
                @elseif($hoje)
                    <span class="venc-tag venc-hoje">🔔 VENCE HOJE</span>
                @endif
            </div>
            <div style="font-weight:500;font-size:.88rem;color:#111827;">{{ $item['cliente_nome'] }}</div>
            <div style="display:flex;align-items:center;gap:12px;margin-top:3px;flex-wrap:wrap;">
                @if($item['placa'])
                    <span class="placa-tag">{{ $item['placa'] }}</span>
                    <span style="font-size:.75rem;color:#9ca3af;">{{ $item['veiculo'] }}</span>
                @endif
                @if($item['tipo'] === 'os' && isset($item['tecnico']))
                    <span style="font-size:.75rem;color:#9ca3af;">🔧 {{ $item['tecnico'] }}</span>
                @endif
                @if($item['vencimento'])
                    <span style="font-size:.75rem;color:#9ca3af;">
                        📅 Vence: {{ \Carbon\Carbon::parse($item['vencimento'])->format('d/m/Y') }}
                    </span>
                @endif
                <span style="font-size:.75rem;color:#9ca3af;">
                    {{ \Carbon\Carbon::parse($item['created_at'])->format('d/m/Y H:i') }}
                </span>
            </div>
        </div>

        {{-- Valores --}}
        <div style="text-align:right;flex-shrink:0;">
            <div style="font-size:.72rem;color:#9ca3af;">Total da venda</div>
            <div style="font-size:.88rem;color:#374151;">R$ {{ number_format($item['valor_total'], 2, ',', '.') }}</div>
            <div style="font-size:1rem;font-weight:800;color:#e63946;margin-top:2px;">
                R$ {{ number_format($item['valor_aberto'], 2, ',', '.') }}
            </div>
            <div style="font-size:.68rem;color:#9ca3af;">em aberto</div>
        </div>

        {{-- Ações --}}
        <div style="display:flex;flex-direction:column;gap:5px;flex-shrink:0;min-width:130px;">
            {{-- Baixa completa --}}
            <button class="btn-caixa verde"
                    onclick="abrirBaixa('{{ $item['tipo'] }}', {{ $item['id'] }}, '{{ $item['numero'] }}', {{ $item['valor_aberto'] }})">
                <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="20 6 9 17 4 12"/></svg>
                Dar Baixa
            </button>
            {{-- Detalhes financeiros --}}
            <button class="btn-caixa"
                    onclick="abrirDetalhes('{{ $item['tipo'] }}', {{ $item['id'] }}, '{{ $item['numero'] }}')">
                <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="12" y1="1" x2="12" y2="23"/><path d="M17 5H9.5a3.5 3.5 0 000 7h5a3.5 3.5 0 010 7H6"/></svg>
                Financeiro
            </button>
            {{-- Recibo --}}
            <button class="btn-caixa"
                    onclick="abrirRecibo('{{ $item['tipo'] }}', {{ $item['id'] }})">
                <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="6 9 6 2 18 2 18 9"/><path d="M6 18H4a2 2 0 01-2-2v-5a2 2 0 012-2h16a2 2 0 012 2v5a2 2 0 01-2 2h-2"/><rect x="6" y="14" width="12" height="8"/></svg>
                Recibo
            </button>
            {{-- Cobrar WhatsApp --}}
            @if($item['cliente_wpp'])
            <button class="btn-caixa amarelo"
                    onclick="cobrarWhatsapp('{{ $item['tipo'] }}', {{ $item['id'] }})">
                <svg width="13" height="13" viewBox="0 0 24 24" fill="#25d366"><path d="M17.472 14.382c-.297-.149-1.758-.867-2.03-.967-.273-.099-.471-.148-.67.15-.197.297-.767.966-.94 1.164-.173.199-.347.223-.644.075-.297-.15-1.255-.463-2.39-1.475-.883-.788-1.48-1.761-1.653-2.059-.173-.297-.018-.458.13-.606.134-.133.298-.347.446-.52.149-.174.198-.298.298-.497.099-.198.05-.371-.025-.52-.075-.149-.669-1.612-.916-2.207-.242-.579-.487-.5-.669-.51-.173-.008-.371-.01-.57-.01-.198 0-.52.074-.792.372-.272.297-1.04 1.016-1.04 2.479 0 1.462 1.065 2.875 1.213 3.074.149.198 2.096 3.2 5.077 4.487.709.306 1.262.489 1.694.625.712.227 1.36.195 1.871.118.571-.085 1.758-.719 2.006-1.413.248-.694.248-1.289.173-1.413-.074-.124-.272-.198-.57-.347m-5.421 7.403h-.004a9.87 9.87 0 01-5.031-1.378l-.361-.214-3.741.982.998-3.648-.235-.374a9.86 9.86 0 01-1.51-5.26c.001-5.45 4.436-9.884 9.888-9.884 2.64 0 5.122 1.03 6.988 2.898a9.825 9.825 0 012.893 6.994c-.003 5.45-4.437 9.884-9.885 9.884m8.413-18.297A11.815 11.815 0 0012.05 0C5.495 0 .16 5.335.157 11.892c0 2.096.547 4.142 1.588 5.945L.057 24l6.305-1.654a11.882 11.882 0 005.683 1.448h.005c6.554 0 11.89-5.335 11.893-11.893a11.821 11.821 0 00-3.48-8.413z"/></svg>
                Cobrar
            </button>
            @endif
            {{-- NF --}}
            @if($item['tipo'] === 'os')
            <button class="btn-caixa"
                    onclick="emitirNf('{{ $item['tipo'] }}', {{ $item['id'] }})">
                <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M14 2H6a2 2 0 00-2 2v16a2 2 0 002 2h12a2 2 0 002-2V8z"/><polyline points="14 2 14 8 20 8"/></svg>
                Emitir NF
            </button>
            @endif
            {{-- Devolver ao técnico (só OS) --}}
            @if($item['tipo'] === 'os')
            <button class="btn-caixa amarelo"
                    onclick="devolverAoTecnico({{ $item['id'] }}, '{{ $item['numero'] }}')">
                <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="9 14 4 9 9 4"/><path d="M20 20v-7a4 4 0 00-4-4H4"/></svg>
                Devolver Técnico
            </button>
            @endif
            {{-- Cancelar --}}
            <button class="btn-caixa vermelho"
                    onclick="cancelarVenda('{{ $item['tipo'] }}', {{ $item['id'] }}, '{{ $item['numero'] }}')">
                <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><line x1="15" y1="9" x2="9" y2="15"/><line x1="9" y1="9" x2="15" y2="15"/></svg>
                Cancelar
            </button>
        </div>

    </div>
    @empty
    <div style="text-align:center;padding:64px;background:#fff;border-radius:14px;border:1px solid #e5e7eb;">
        <svg width="56" height="56" viewBox="0 0 24 24" fill="none" stroke="#d1d5db" stroke-width="1.3" style="margin:0 auto 16px;display:block;">
            <polyline points="22 12 18 12 15 21 9 3 6 12 2 12"/>
        </svg>
        <p style="font-size:1rem;font-weight:600;color:#374151;margin-bottom:6px;">Caixa zerado! ✅</p>
        <p style="font-size:.83rem;color:#9ca3af;">Nenhuma venda com pagamento em aberto encontrada.</p>
        <a href="{{ route('pdv.index') }}" class="btn btn--primary btn--sm" style="margin-top:14px;display:inline-flex;">Ir ao PDV</a>
    </div>
    @endforelse

</div>

{{-- ── Modal Dar Baixa ──────────────────────────────────────────── --}}
<div id="modal-baixa" style="display:none;position:fixed;inset:0;background:rgba(0,0,0,.5);z-index:900;align-items:center;justify-content:center;">
    <div style="background:#fff;border-radius:16px;width:520px;max-width:96vw;box-shadow:0 24px 64px rgba(0,0,0,.2);">
        <div style="display:flex;align-items:center;justify-content:space-between;padding:18px 22px;border-bottom:1px solid #e5e7eb;">
            <div>
                <h3 id="baixa-titulo" style="font-size:1rem;font-weight:600;">Dar Baixa</h3>
                <p id="baixa-numero" style="font-size:.78rem;color:#9ca3af;"></p>
            </div>
            <button onclick="document.getElementById('modal-baixa').style.display='none'" style="padding:4px;border-radius:6px;color:#9ca3af;">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M18 6L6 18M6 6l12 12"/></svg>
            </button>
        </div>
        <div style="padding:20px;">
            <input type="hidden" id="baixa-origem">
            <input type="hidden" id="baixa-origem-id">

            <div style="background:rgba(16,185,129,.05);border:1px solid rgba(16,185,129,.15);border-radius:10px;padding:12px 16px;margin-bottom:16px;display:flex;align-items:center;justify-content:space-between;">
                <span style="font-size:.85rem;color:#374151;">Valor em aberto</span>
                <span id="baixa-valor" style="font-size:1.3rem;font-weight:800;color:#e63946;"></span>
            </div>

            <div style="display:grid;grid-template-columns:1fr 1fr;gap:12px;margin-bottom:14px;">
                <div class="form-group" style="margin:0;">
                    <label class="form-label">Forma de Pagamento</label>
                    <select id="baixa-forma" class="form-control" style="font-size:.83rem;">
                        <option value="">Selecionar...</option>
                        @foreach($formasPagamento as $fp)
                            <option value="{{ $fp->id }}">{{ $fp->nome }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="form-group" style="margin:0;">
                    <label class="form-label">Conta Bancária</label>
                    <select id="baixa-conta" class="form-control" style="font-size:.83rem;">
                        <option value="">Selecionar...</option>
                        @foreach($contasBancarias as $cb)
                            <option value="{{ $cb->id }}">{{ $cb->descricao }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="form-group" style="margin:0;">
                    <label class="form-label">Data do Pagamento</label>
                    <input type="date" id="baixa-data" class="form-control" value="{{ today()->format('Y-m-d') }}">
                </div>
                <div class="form-group" style="margin:0;">
                    <label class="form-label">Observações</label>
                    <input type="text" id="baixa-obs" class="form-control" placeholder="Opcional...">
                </div>
            </div>

            <div style="background:rgba(245,158,11,.05);border:1px solid rgba(245,158,11,.15);border-radius:8px;padding:10px 12px;margin-bottom:14px;font-size:.78rem;color:#92400e;">
                💡 Esta ação baixa <strong>todos os títulos em aberto</strong> desta venda. Para baixa parcial, use o botão "Financeiro".
            </div>

            <div style="display:flex;gap:8px;justify-content:flex-end;">
                <button class="btn btn--secondary" onclick="document.getElementById('modal-baixa').style.display='none'">Cancelar</button>
                <button class="btn btn--primary" onclick="confirmarBaixa()" id="btn-confirmar-baixa">
                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><polyline points="20 6 9 17 4 12"/></svg>
                    Confirmar Baixa
                </button>
            </div>
        </div>
    </div>
</div>

{{-- ── Modal Detalhes Financeiro ────────────────────────────────── --}}
<div id="modal-fin" style="display:none;position:fixed;inset:0;background:rgba(0,0,0,.5);z-index:900;align-items:center;justify-content:center;">
    <div style="background:#fff;border-radius:16px;width:640px;max-width:96vw;max-height:85vh;overflow-y:auto;box-shadow:0 24px 64px rgba(0,0,0,.2);">
        <div style="display:flex;align-items:center;justify-content:space-between;padding:18px 22px;border-bottom:1px solid #e5e7eb;position:sticky;top:0;background:#fff;">
            <h3 id="fin-titulo" style="font-size:1rem;font-weight:600;">Detalhes Financeiros</h3>
            <button onclick="document.getElementById('modal-fin').style.display='none'" style="padding:4px;border-radius:6px;color:#9ca3af;">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M18 6L6 18M6 6l12 12"/></svg>
            </button>
        </div>
        <div id="fin-conteudo" style="padding:20px;"></div>
    </div>
</div>

{{-- ── Modal Resumo Caixa ───────────────────────────────────────── --}}
<div id="modal-resumo" style="display:none;position:fixed;inset:0;background:rgba(0,0,0,.5);z-index:900;align-items:center;justify-content:center;">
    <div style="background:#fff;border-radius:16px;width:480px;max-width:96vw;box-shadow:0 24px 64px rgba(0,0,0,.2);">
        <div style="display:flex;align-items:center;justify-content:space-between;padding:18px 22px;border-bottom:1px solid #e5e7eb;">
            <h3 style="font-size:1rem;font-weight:600;">📊 Resumo do Caixa</h3>
            <div style="display:flex;gap:8px;align-items:center;">
                <input type="date" id="resumo-data" class="form-control"
                       value="{{ today()->format('Y-m-d') }}"
                       onchange="carregarResumoCaixa(this.value)"
                       style="height:32px;font-size:.82rem;width:140px;">
                <button onclick="document.getElementById('modal-resumo').style.display='none'" style="padding:4px;border-radius:6px;color:#9ca3af;">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M18 6L6 18M6 6l12 12"/></svg>
                </button>
            </div>
        </div>
        <div id="resumo-conteudo" style="padding:20px;"></div>
    </div>
</div>

{{-- ── Modal Devolver ao Técnico ──────────────────────────────── --}}
<div id="modal-devolver" style="display:none;position:fixed;inset:0;background:rgba(0,0,0,.5);z-index:900;align-items:center;justify-content:center;">
    <div style="background:#fff;border-radius:16px;width:460px;max-width:96vw;box-shadow:0 24px 64px rgba(0,0,0,.2);">
        <div style="display:flex;align-items:center;justify-content:space-between;padding:18px 22px;border-bottom:1px solid #e5e7eb;">
            <div>
                <h3 style="font-size:1rem;font-weight:600;">Devolver OS ao Técnico</h3>
                <p id="devolver-numero" style="font-size:.78rem;color:#9ca3af;"></p>
            </div>
            <button onclick="document.getElementById('modal-devolver').style.display='none'" style="padding:4px;border-radius:6px;color:#9ca3af;">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M18 6L6 18M6 6l12 12"/></svg>
            </button>
        </div>
        <div style="padding:20px;">
            <input type="hidden" id="devolver-os-id">

            <div style="background:rgba(245,158,11,.06);border:1px solid rgba(245,158,11,.2);border-radius:10px;padding:12px 16px;margin-bottom:16px;font-size:.82rem;color:#92400e;">
                ↩️ A OS voltará para o técnico para que itens ou valores possam ser ajustados.
            </div>

            <div class="form-group" style="margin-bottom:16px;">
                <label class="form-label">Motivo da devolução <span style="color:#9ca3af;">(opcional)</span></label>
                <textarea id="devolver-motivo" class="form-control" rows="3"
                          placeholder="Ex: Falta incluir peça de filtro de óleo..."></textarea>
            </div>

            <div style="display:flex;gap:8px;justify-content:flex-end;">
                <button class="btn btn--secondary" onclick="document.getElementById('modal-devolver').style.display='none'">Cancelar</button>
                <button class="btn" id="btn-confirmar-devolver"
                        style="background:#f59e0b;color:#fff;border:none;"
                        onclick="confirmarDevolucao()">
                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="9 14 4 9 9 4"/><path d="M20 20v-7a4 4 0 00-4-4H4"/></svg>
                    Devolver ao Técnico
                </button>
            </div>
        </div>
    </div>
</div>

@pushOnce('scripts')
<script>
// ── Dar Baixa ─────────────────────────────────────────────────
function abrirBaixa(origem, id, numero, valorAberto) {
    document.getElementById('baixa-origem').value    = origem;
    document.getElementById('baixa-origem-id').value = id;
    document.getElementById('baixa-titulo').textContent  = `Dar Baixa — ${origem.toUpperCase()} #${numero}`;
    document.getElementById('baixa-numero').textContent  = numero;
    document.getElementById('baixa-valor').textContent   = 'R$ ' + parseFloat(valorAberto).toFixed(2).replace('.',',');
    document.getElementById('baixa-forma').value         = '';
    document.getElementById('baixa-conta').value         = '';
    document.getElementById('baixa-data').value          = '{{ today()->format("Y-m-d") }}';
    document.getElementById('baixa-obs').value           = '';
    document.getElementById('modal-baixa').style.display = 'flex';
}

async function confirmarBaixa() {
    const btn = document.getElementById('btn-confirmar-baixa');
    btn.disabled = true;
    btn.textContent = 'Processando...';

    const { ok, data } = await ajax('{{ route("caixa.baixa") }}', {
        method: 'POST',
        body: {
            origem:             document.getElementById('baixa-origem').value,
            origem_id:          document.getElementById('baixa-origem-id').value,
            forma_pagamento_id: document.getElementById('baixa-forma').value || null,
            conta_bancaria_id:  document.getElementById('baixa-conta').value || null,
            data_pagamento:     document.getElementById('baixa-data').value,
            observacoes:        document.getElementById('baixa-obs').value,
        },
    });

    btn.disabled = false;
    btn.innerHTML = '<svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><polyline points="20 6 9 17 4 12"/></svg> Confirmar Baixa';

    if (ok) {
        document.getElementById('modal-baixa').style.display = 'none';
        alerta('success', data.mensagem);
        // Remove o card da tela sem reload
        const origem   = document.getElementById('baixa-origem').value;
        const origemId = document.getElementById('baixa-origem-id').value;
        const row = document.getElementById(`row-${origem}-${origemId}`);
        if (row) {
            row.style.transition = 'opacity .4s,transform .4s';
            row.style.opacity = '0';
            row.style.transform = 'translateX(20px)';
            setTimeout(() => row.remove(), 420);
        }
        setTimeout(() => location.reload(), 1800);
    } else {
        alerta('error', data.mensagem);
    }
}

// ── Detalhes financeiros ──────────────────────────────────────
async function abrirDetalhes(origem, id, numero) {
    document.getElementById('fin-titulo').textContent = `Financeiro — ${origem.toUpperCase()} #${numero}`;
    document.getElementById('modal-fin').style.display  = 'flex';
    document.getElementById('fin-conteudo').innerHTML   = '<div style="text-align:center;padding:40px;color:#9ca3af;">Carregando...</div>';

    const { ok, data } = await ajax(`{{ route("caixa.detalhes") }}?origem=${origem}&origem_id=${id}`, { method: 'GET' });
    if (!ok) { document.getElementById('fin-conteudo').innerHTML = '<div style="color:#ef4444;padding:20px;">Erro ao carregar.</div>'; return; }

    const d = data.dados ?? {};
    const STATUS_COLORS = { aberto: ['#fef3c7','#92400e'], pago: ['#d1fae5','#065f46'], cancelado: ['#f1f5f9','#9ca3af'] };

    let html = `
        <div style="display:flex;justify-content:space-between;background:#f9fafb;border-radius:10px;padding:12px 14px;margin-bottom:16px;">
            <div><span style="font-size:.7rem;color:#9ca3af;display:block;font-weight:600;text-transform:uppercase;">Total em aberto</span>
                <strong style="color:#e63946;font-size:1.1rem;">R$ ${parseFloat(d.total_aberto??0).toFixed(2).replace('.',',')}</strong></div>
            <div><span style="font-size:.7rem;color:#9ca3af;display:block;font-weight:600;text-transform:uppercase;">Total pago</span>
                <strong style="color:#10b981;font-size:1.1rem;">R$ ${parseFloat(d.total_pago??0).toFixed(2).replace('.',',')}</strong></div>
        </div>
        <table class="erp-table" style="margin-bottom:16px;">
            <thead><tr>
                <th>Descrição</th><th>Parcela</th><th>Vencimento</th>
                <th style="text-align:right;">Valor</th><th>Status</th><th>Ação</th>
            </tr></thead>
            <tbody>`;

    (d.titulos??[]).forEach(t => {
        const [bg,cor] = STATUS_COLORS[t.status] ?? ['#f1f5f9','#9ca3af'];
        html += `<tr ${t.vencido ? 'style="background:#fff5f5;"' : ''}>
            <td style="font-size:.82rem;">${t.descricao}${t.vencido ? ' <span style="font-size:.7rem;color:#ef4444;">⚠️ vencido</span>' : ''}</td>
            <td style="text-align:center;font-size:.8rem;">${t.parcela}</td>
            <td style="font-size:.8rem;color:${t.vencido?'#ef4444':'#374151'};">${t.vencimento}</td>
            <td style="text-align:right;font-weight:700;">R$ ${parseFloat(t.valor).toFixed(2).replace('.',',')}</td>
            <td><span style="font-size:.7rem;font-weight:700;padding:2px 7px;border-radius:10px;background:${bg};color:${cor};">${t.status}</span></td>
            <td>
                ${t.status === 'aberto' ? `<button onclick="abrirBaixaParcial(${t.id}, ${t.valor})" class="btn-caixa verde" style="font-size:.7rem;padding:3px 8px;">Baixar</button>` : ''}
            </td>
        </tr>`;
    });

    html += '</tbody></table>';
    document.getElementById('fin-conteudo').innerHTML = html;
}

// ── Baixa parcial ─────────────────────────────────────────────
async function abrirBaixaParcial(financeiroId, valor) {
    const { value: valorPago, isConfirmed } = await Swal.fire({
        title: 'Pagamento Parcial',
        html: `<div style="margin-bottom:12px;font-size:.85rem;color:#6b7280;">Título: <strong>R$ ${parseFloat(valor).toFixed(2).replace('.',',')}</strong></div>
               <input type="text" id="swal-valor-parcial" class="swal2-input" placeholder="Valor pago (R$)" value="${parseFloat(valor).toFixed(2).replace('.',',')}">`,
        showCancelButton: true,
        confirmButtonText: 'Confirmar',
        cancelButtonText: 'Cancelar',
        confirmButtonColor: '#10b981',
        preConfirm: () => {
            const v = parseFloat(document.getElementById('swal-valor-parcial').value.replace(',','.'));
            if (!v || v <= 0) { Swal.showValidationMessage('Informe um valor válido.'); return false; }
            if (v > valor)    { Swal.showValidationMessage('Valor maior que o título.'); return false; }
            return v;
        },
    });
    if (!isConfirmed) return;

    const { ok, data } = await ajax('{{ route("caixa.baixa-parcial") }}', {
        method: 'POST',
        body: { financeiro_id: financeiroId, valor: valorPago },
    });
    if (ok) {
        alerta('success', data.mensagem);
        document.getElementById('modal-fin').style.display = 'none';
        setTimeout(() => location.reload(), 1500);
    } else {
        alerta('error', data.mensagem);
    }
}

// ── Recibo ────────────────────────────────────────────────────
function abrirRecibo(origem, id) {
    window.open(`{{ route("caixa.recibo") }}?origem=${origem}&origem_id=${id}`, '_blank', 'width=800,height=700');
}

// ── Cobrar WhatsApp ───────────────────────────────────────────
async function cobrarWhatsapp(origem, id) {
    const { isConfirmed } = await Swal.fire({
        icon: 'question',
        title: 'Enviar cobrança via WhatsApp?',
        text: 'O cliente receberá uma mensagem informando o valor em aberto.',
        showCancelButton: true,
        confirmButtonText: 'Enviar',
        cancelButtonText: 'Cancelar',
        confirmButtonColor: '#25d366',
    });
    if (!isConfirmed) return;

    const { ok, data } = await ajax('{{ route("caixa.cobrar-whatsapp") }}', {
        method: 'POST',
        body: { origem, origem_id: id },
    });
    ok ? alerta('success', data.mensagem) : alerta('error', data.mensagem);
}

// ── Emitir NF ─────────────────────────────────────────────────
function emitirNf(origem, id) {
    Swal.fire({
        title: 'Emitir Nota Fiscal',
        html: `
            <p style="font-size:.85rem;color:#6b7280;margin-bottom:14px;">Selecione o tipo de nota fiscal:</p>
            <div style="display:grid;grid-template-columns:1fr 1fr;gap:10px;">
                <button onclick="Swal.close(); window.location='/fiscal/nfe?origem_id=${id}&origem=${origem}'" 
                        style="padding:14px;border:2px solid #e5e7eb;border-radius:10px;cursor:pointer;background:#fff;transition:border-color .15s;"
                        onmouseover="this.style.borderColor='#e63946'" onmouseout="this.style.borderColor='#e5e7eb'">
                    <div style="font-size:1.2rem;margin-bottom:4px;">📄</div>
                    <div style="font-weight:600;font-size:.85rem;">NF-e</div>
                    <div style="font-size:.72rem;color:#9ca3af;">Nota Fiscal de Produtos</div>
                </button>
                <button onclick="Swal.close(); window.location='/fiscal/nfse?origem_id=${id}&origem=${origem}'"
                        style="padding:14px;border:2px solid #e5e7eb;border-radius:10px;cursor:pointer;background:#fff;transition:border-color .15s;"
                        onmouseover="this.style.borderColor='#e63946'" onmouseout="this.style.borderColor='#e5e7eb'">
                    <div style="font-size:1.2rem;margin-bottom:4px;">📋</div>
                    <div style="font-weight:600;font-size:.85rem;">NFS-e</div>
                    <div style="font-size:.72rem;color:#9ca3af;">Nota Fiscal de Serviços</div>
                </button>
            </div>`,
        showConfirmButton: false,
        showCloseButton: true,
    });
}

// ── Cancelar venda ────────────────────────────────────────────
async function cancelarVenda(origem, id, numero) {
    const { value: motivo, isConfirmed } = await Swal.fire({
        icon: 'warning',
        title: `Cancelar ${origem.toUpperCase()} #${numero}?`,
        input: 'textarea',
        inputLabel: 'Motivo do cancelamento',
        inputPlaceholder: 'Informe o motivo...',
        showCancelButton: true,
        confirmButtonText: 'Cancelar Venda',
        cancelButtonText: 'Voltar',
        confirmButtonColor: '#ef4444',
        inputValidator: v => !v && 'Informe o motivo.',
    });
    if (!isConfirmed || !motivo) return;

    const { ok, data } = await ajax('{{ route("caixa.cancelar") }}', {
        method: 'POST',
        body: { origem, origem_id: id, motivo },
    });
    if (ok) {
        alerta('success', data.mensagem);
        document.getElementById(`row-${origem}-${id}`)?.remove();
    } else {
        alerta('error', data.mensagem);
    }
}

// ── Devolver ao técnico ───────────────────────────────────────
function devolverAoTecnico(osId, numero) {
    document.getElementById('devolver-os-id').value          = osId;
    document.getElementById('devolver-numero').textContent   = `OS #${numero}`;
    document.getElementById('devolver-motivo').value         = '';
    document.getElementById('modal-devolver').style.display  = 'flex';
}

async function confirmarDevolucao() {
    const btn = document.getElementById('btn-confirmar-devolver');
    btn.disabled = true;

    const { ok, data } = await ajax('{{ route("caixa.devolver-tecnico") }}', {
        method: 'POST',
        body: {
            os_id:  document.getElementById('devolver-os-id').value,
            motivo: document.getElementById('devolver-motivo').value,
        },
    });

    btn.disabled = false;

    if (ok) {
        document.getElementById('modal-devolver').style.display = 'none';
        alerta('success', data.mensagem);
        const osId = document.getElementById('devolver-os-id').value;
        const row  = document.getElementById(`row-os-${osId}`);
        if (row) {
            row.style.transition = 'opacity .4s,transform .4s';
            row.style.opacity    = '0';
            row.style.transform  = 'translateX(-20px)';
            setTimeout(() => row.remove(), 420);
        }
    } else {
        alerta('error', data.mensagem);
    }
}

// ── Resumo do caixa ───────────────────────────────────────────
async function abrirResumoCaixa() {
    document.getElementById('modal-resumo').style.display = 'flex';
    await carregarResumoCaixa('{{ today()->format("Y-m-d") }}');
}

async function carregarResumoCaixa(data) {
    document.getElementById('resumo-conteudo').innerHTML = '<div style="text-align:center;padding:32px;color:#9ca3af;">Carregando...</div>';
    const { ok, d: res } = await ajax(`{{ route("caixa.resumo") }}?data=${data}`, { method: 'GET' })
        .then(r => ({ ok: r.ok, d: r.data }));

    if (!ok) return;
    const d = res?.dados ?? {};

    let linhas = (d.por_forma ?? []).map(f => `
        <div style="display:flex;justify-content:space-between;align-items:center;padding:8px 0;border-bottom:1px solid #f9fafb;">
            <span style="font-size:.83rem;color:#374151;">${f.nome}</span>
            <div style="text-align:right;">
                <div style="font-weight:700;">R$ ${parseFloat(f.total).toFixed(2).replace('.',',')}</div>
                <div style="font-size:.7rem;color:#9ca3af;">${f.qtd} título(s)</div>
            </div>
        </div>`).join('');

    document.getElementById('resumo-conteudo').innerHTML = `
        <div style="background:rgba(16,185,129,.06);border:1px solid rgba(16,185,129,.2);border-radius:10px;padding:14px;margin-bottom:16px;text-align:center;">
            <div style="font-size:.75rem;color:#9ca3af;">Total recebido em ${d.data ?? data}</div>
            <div style="font-size:2rem;font-weight:800;color:#10b981;">R$ ${parseFloat(d.total??0).toFixed(2).replace('.',',')}</div>
            <div style="font-size:.8rem;color:#6b7280;">${d.total_itens ?? 0} recebimento(s)</div>
        </div>
        <div style="font-size:.78rem;font-weight:700;text-transform:uppercase;letter-spacing:.05em;color:#9ca3af;margin-bottom:8px;">Por Forma de Pagamento</div>
        ${linhas || '<p style="text-align:center;color:#d1d5db;font-size:.83rem;padding:16px;">Nenhum recebimento nesta data.</p>'}`;
}
</script>
@endPushOnce

@endsection
