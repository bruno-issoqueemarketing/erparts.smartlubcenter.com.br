@extends('layouts.app')

@section('title', 'Dashboard')

@pushOnce('styles')
<style>
/* ── KPI cards ─────────────────────────────────────────────────────── */
.dash-kpi{background:#fff;border:1px solid #e5e7eb;border-radius:14px;padding:16px 20px;display:flex;align-items:center;gap:14px;}
.dash-kpi-icon{width:44px;height:44px;border-radius:12px;display:flex;align-items:center;justify-content:center;flex-shrink:0;}
.dash-kpi-label{font-size:.72rem;color:#9ca3af;font-weight:600;text-transform:uppercase;letter-spacing:.05em;}
.dash-kpi-value{font-size:1.7rem;font-weight:800;color:#111827;line-height:1.1;}
/* ── Widget cards ──────────────────────────────────────────────────── */
.dash-widget{background:#fff;border:1px solid #e5e7eb;border-radius:14px;overflow:hidden;}
.dash-widget-header{display:flex;align-items:center;justify-content:space-between;padding:14px 18px;border-bottom:1px solid #f1f5f9;}
.dash-widget-title{font-size:.88rem;font-weight:700;color:#111827;}
/* ── Filtros de período ────────────────────────────────────────────── */
.periodo-btn{padding:4px 10px;border-radius:20px;border:1px solid #e5e7eb;background:#fff;font-size:.72rem;cursor:pointer;color:#6b7280;transition:all .12s;white-space:nowrap;}
.periodo-btn:hover,.periodo-btn.ativo{border-color:#e63946;color:#e63946;background:#fff5f5;font-weight:600;}
/* ── Linha de item estoque ─────────────────────────────────────────── */
.estoque-row{display:grid;grid-template-columns:1fr auto;align-items:center;gap:8px;padding:9px 18px;border-bottom:1px solid #f9fafb;font-size:.82rem;}
.estoque-row:last-child{border-bottom:none;}
.estoque-bar{height:5px;border-radius:3px;background:#e5e7eb;overflow:hidden;margin-top:3px;}
.estoque-bar-fill{height:100%;border-radius:3px;transition:width .4s;}
</style>
@endPushOnce

@section('content')

<div class="page-header">
    <div>
        <h1 class="page-title">Dashboard</h1>
        <p class="page-subtitle">Visão geral · {{ now()->format('d/m/Y') }}</p>
    </div>
</div>

{{-- ── KPIs ────────────────────────────────────────────────────────────── --}}
<div style="display:grid;grid-template-columns:repeat(auto-fill,minmax(190px,1fr));gap:14px;margin-bottom:24px;">

    <div class="dash-kpi">
        <div class="dash-kpi-icon" style="background:rgba(230,57,70,.1);">
            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="#e63946" stroke-width="1.8"><path d="M14.7 6.3a1 1 0 000 1.4l1.6 1.6a1 1 0 001.4 0l3.77-3.77a6 6 0 01-7.94 7.94l-6.91 6.91a2.12 2.12 0 01-3-3l6.91-6.91a6 6 0 017.94-7.94l-3.76 3.76z"/></svg>
        </div>
        <div>
            <div class="dash-kpi-label">OS em Aberto</div>
            <div class="dash-kpi-value">{{ $osEmAberto }}</div>
        </div>
    </div>

    <div class="dash-kpi">
        <div class="dash-kpi-icon" style="background:rgba(16,185,129,.1);">
            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="#10b981" stroke-width="1.8"><line x1="12" y1="1" x2="12" y2="23"/><path d="M17 5H9.5a3.5 3.5 0 000 7h5a3.5 3.5 0 010 7H6"/></svg>
        </div>
        <div>
            <div class="dash-kpi-label">Receita do Mês</div>
            <div class="dash-kpi-value" style="font-size:1.0rem;"><small>R$</small> {{ number_format($receitaMes, 2, ',', '.') }}</div>
        </div>
    </div>

    <div class="dash-kpi">
        <div class="dash-kpi-icon" style="background:rgba(239,68,68,.1);">
            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="#ef4444" stroke-width="1.8"><line x1="12" y1="1" x2="12" y2="23"/><path d="M17 5H9.5a3.5 3.5 0 000 7h5a3.5 3.5 0 010 7H6"/></svg>
        </div>
        <div>
            <div class="dash-kpi-label">Despesas </div>
            <div class="dash-kpi-value" style="font-size:1.0rem;"><small>R$</small> {{ number_format($despesaMes, 2, ',', '.') }}</div>
        </div>
    </div>

    <div class="dash-kpi">
        <div class="dash-kpi-icon" style="background:rgba(59,130,246,.1);">
            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="#3b82f6" stroke-width="1.8"><polyline points="23 6 13.5 15.5 8.5 10.5 1 18"/><polyline points="17 6 23 6 23 12"/></svg>
        </div>
        <div>
            <div class="dash-kpi-label">Lucro Bruto</div>
            <div class="dash-kpi-value" style="font-size:1.0rem;color:{{ $lucroBruto >= 0 ? '#111827' : '#e63946' }};">
                <small>R$</small> {{ number_format($lucroBruto, 2, ',', '.') }}
            </div>
        </div>
    </div>

    <div class="dash-kpi">
        <div class="dash-kpi-icon" style="background:rgba(245,158,11,.1);">
            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="#f59e0b" stroke-width="1.8"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/></svg>
        </div>
        <div>
            <div class="dash-kpi-label">Contas Vencidas</div>
            <div class="dash-kpi-value" style="color:{{ $contasVencidas > 0 ? '#e63946' : '#111827' }};">{{ $contasVencidas }}</div>
        </div>
    </div>

    <div class="dash-kpi">
        <div class="dash-kpi-icon" style="background:rgba(139,92,246,.1);">
            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="#8b5cf6" stroke-width="1.8"><rect x="3" y="4" width="18" height="18" rx="2"/><line x1="16" y1="2" x2="16" y2="6"/><line x1="8" y1="2" x2="8" y2="6"/><line x1="3" y1="10" x2="21" y2="10"/></svg>
        </div>
        <div>
            <div class="dash-kpi-label">Agenda Hoje</div>
            <div class="dash-kpi-value">{{ $agendamentosHoje }}</div>
        </div>
    </div>

    <div class="dash-kpi">
        <div class="dash-kpi-icon" style="background:rgba(245,158,11,.1);">
            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="#f59e0b" stroke-width="1.8"><path d="M21 16V8a2 2 0 00-1-1.73l-7-4a2 2 0 00-2 0l-7 4A2 2 0 002 8v8a2 2 0 001 1.73l7 4a2 2 0 002 0l7-4A2 2 0 0021 16z"/></svg>
        </div>
        <div>
            <div class="dash-kpi-label">Estoque Baixo</div>
            <div class="dash-kpi-value" style="color:{{ $estoqueBaixo > 0 ? '#f59e0b' : '#111827' }};">{{ $estoqueBaixo }}</div>
        </div>
    </div>

</div>

{{-- ── Linha: Contas a Pagar + Vendas ─────────────────────────────────── --}}
<div style="display:grid;grid-template-columns:1fr 1fr;gap:16px;margin-bottom:16px;">

    {{-- Contas a Pagar ──────────────────────────────────────────────────── --}}
    <div class="dash-widget">
        <div class="dash-widget-header">
            <div class="dash-widget-title">
                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="#ef4444" stroke-width="2" style="vertical-align:middle;margin-right:5px;"><rect x="1" y="4" width="22" height="16" rx="2"/><line x1="1" y1="10" x2="23" y2="10"/></svg>
                Contas a Pagar
            </div>
            <div style="display:flex;gap:4px;flex-wrap:wrap;">
                <button class="periodo-btn ativo" data-widget="pagar" data-periodo="hoje" onclick="setPerido(this,'pagar')">Hoje</button>
                <button class="periodo-btn" data-widget="pagar" data-periodo="semana" onclick="setPerido(this,'pagar')">Semana</button>
                <button class="periodo-btn" data-widget="pagar" data-periodo="mes" onclick="setPerido(this,'pagar')">Mês</button>
                <button class="periodo-btn" data-widget="pagar" data-periodo="periodo" onclick="abrirPeriodoCustom('pagar')">Período</button>
            </div>
        </div>
        <div id="pagar-conteudo" style="padding:20px;">
            <div style="text-align:center;">
                <div style="font-size:.72rem;color:#9ca3af;font-weight:600;text-transform:uppercase;letter-spacing:.05em;margin-bottom:4px;">Total a Pagar Hoje</div>
                <div style="font-size:2.2rem;font-weight:800;color:#ef4444;">
                    R$ {{ number_format($contasPagarHoje, 2, ',', '.') }}
                </div>
                <div id="pagar-rodape" style="font-size:.75rem;color:#9ca3af;margin-top:4px;"></div>
            </div>
        </div>
    </div>

    {{-- Vendas ─────────────────────────────────────────────────────────── --}}
    <div class="dash-widget">
        <div class="dash-widget-header">
            <div class="dash-widget-title">
                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="#10b981" stroke-width="2" style="vertical-align:middle;margin-right:5px;"><circle cx="9" cy="21" r="1"/><circle cx="20" cy="21" r="1"/><path d="M1 1h4l2.68 13.39a2 2 0 002 1.61h9.72a2 2 0 001.95-1.57L23 6H6"/></svg>
                Vendas
            </div>
            <div style="display:flex;gap:4px;flex-wrap:wrap;">
                <button class="periodo-btn ativo" data-widget="vendas" data-periodo="hoje" onclick="setPerido(this,'vendas')">Hoje</button>
                <button class="periodo-btn" data-widget="vendas" data-periodo="semana" onclick="setPerido(this,'vendas')">Semana</button>
                <button class="periodo-btn" data-widget="vendas" data-periodo="mes" onclick="setPerido(this,'vendas')">Mês</button>
                <button class="periodo-btn" data-widget="vendas" data-periodo="periodo" onclick="abrirPeriodoCustom('vendas')">Período</button>
            </div>
        </div>
        <div id="vendas-conteudo" style="padding:20px;">
            <div style="display:grid;grid-template-columns:1fr 1fr 1fr;gap:14px;text-align:center;">
                <div>
                    <div style="font-size:.68rem;color:#9ca3af;font-weight:600;text-transform:uppercase;letter-spacing:.05em;">Total Vendido</div>
                    <div id="vendas-total" style="font-size:1.5rem;font-weight:800;color:#10b981;">R$ {{ number_format($vendasHojeTotal, 2, ',', '.') }}</div>
                </div>
                <div>
                    <div style="font-size:.68rem;color:#9ca3af;font-weight:600;text-transform:uppercase;letter-spacing:.05em;">Ticket Médio</div>
                    <div id="vendas-ticket" style="font-size:1.5rem;font-weight:800;color:#3b82f6;">R$ {{ number_format($vendasHojeTicket, 2, ',', '.') }}</div>
                </div>
                <div>
                    <div style="font-size:.68rem;color:#9ca3af;font-weight:600;text-transform:uppercase;letter-spacing:.05em;">Qtd Vendas</div>
                    <div id="vendas-qtd" style="font-size:1.5rem;font-weight:800;color:#8b5cf6;">{{ $vendasHojeQtd }}</div>
                </div>
            </div>

            {{-- Vendas em aberto --}}
            <div id="vendas-abertas-wrap" style="margin-top:12px;padding:10px 14px;border-radius:8px;background:rgba(245,158,11,.08);border:1px solid rgba(245,158,11,.2);display:{{ $vendasHojeAbertas > 0 ? 'flex' : 'none' }};align-items:center;justify-content:space-between;gap:8px;">
                <div style="display:flex;align-items:center;gap:7px;">
                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="#f59e0b" stroke-width="2"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/></svg>
                    <span style="font-size:.78rem;color:#92400e;font-weight:600;">Vendas em aberto</span>
                    <span style="font-size:.72rem;color:#6b7280;">(fiado / pendente de pagamento)</span>
                </div>
                <a href="{{ route('caixa.index') }}" style="font-size:.78rem;font-weight:700;color:#f59e0b;text-decoration:none;white-space:nowrap;">
                    <span id="vendas-abertas">{{ $vendasHojeAbertas }}</span> venda(s) →
                </a>
            </div>

            <div id="vendas-rodape" style="font-size:.72rem;color:#9ca3af;text-align:center;margin-top:8px;"></div>
        </div>
    </div>

</div>

{{-- ── Linha: Estoque Baixo + Sem Estoque ─────────────────────────────── --}}
<div style="display:grid;grid-template-columns:1fr 1fr;gap:16px;margin-bottom:16px;">

    {{-- Estoque Baixo ───────────────────────────────────────────────────── --}}
    <div class="dash-widget">
        <div class="dash-widget-header">
            <div class="dash-widget-title">
                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="#f59e0b" stroke-width="2" style="vertical-align:middle;margin-right:5px;"><path d="M21 16V8a2 2 0 00-1-1.73l-7-4a2 2 0 00-2 0l-7 4A2 2 0 002 8v8a2 2 0 001 1.73l7 4a2 2 0 002 0l7-4A2 2 0 0021 16z"/></svg>
                Estoque Baixo
                <span style="font-size:.7rem;font-weight:600;background:rgba(245,158,11,.12);color:#f59e0b;padding:1px 8px;border-radius:10px;margin-left:6px;">{{ $estoqueBaixo }}</span>
            </div>
            @if($estoqueBaixo > 10)
            <button onclick="abrirModalEstoque('baixo')"
                    style="font-size:.72rem;color:#e63946;background:none;border:none;cursor:pointer;padding:0;">
                Ver todos →
            </button>
            @endif
        </div>
        @forelse($estoqueBaixoItens as $item)
        @php $pct = $item->estoque_minimo > 0 ? min(100, ($item->quantidade / $item->estoque_minimo) * 100) : 100; @endphp
        <div class="estoque-row">
            <div style="min-width:0;">
                <div style="font-weight:500;color:#111827;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;">{{ $item->titulo }}</div>
                <div style="font-size:.7rem;color:#9ca3af;">{{ $item->codigo_interno }}</div>
                <div class="estoque-bar">
                    <div class="estoque-bar-fill" style="width:{{ $pct }}%;background:#f59e0b;"></div>
                </div>
            </div>
            <div style="text-align:right;flex-shrink:0;">
                <div style="font-weight:700;color:#f59e0b;font-size:.88rem;">{{ number_format($item->quantidade, 0, ',', '.') }}</div>
                <div style="font-size:.68rem;color:#9ca3af;">mín: {{ number_format($item->estoque_minimo, 0, ',', '.') }}</div>
            </div>
        </div>
        @empty
        <div style="padding:32px;text-align:center;color:#9ca3af;font-size:.83rem;">
            <svg width="32" height="32" viewBox="0 0 24 24" fill="none" stroke="#d1d5db" stroke-width="1.5" style="margin:0 auto 8px;display:block;"><polyline points="20 6 9 17 4 12"/></svg>
            Nenhum produto com estoque baixo
        </div>
        @endforelse
        @if($estoqueBaixo > 10)
        <div style="padding:10px 18px;border-top:1px solid #f9fafb;">
            <button onclick="abrirModalEstoque('baixo')"
                    style="width:100%;padding:7px;border-radius:8px;border:1px dashed #e5e7eb;background:#f9fafb;color:#6b7280;font-size:.78rem;cursor:pointer;">
                + {{ $estoqueBaixo - 10 }} produtos a mais com estoque baixo
            </button>
        </div>
        @endif
    </div>

    {{-- Sem Estoque ─────────────────────────────────────────────────────── --}}
    <div class="dash-widget">
        <div class="dash-widget-header">
            <div class="dash-widget-title">
                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="#ef4444" stroke-width="2" style="vertical-align:middle;margin-right:5px;"><path d="M21 16V8a2 2 0 00-1-1.73l-7-4a2 2 0 00-2 0l-7 4A2 2 0 002 8v8a2 2 0 001 1.73l7 4a2 2 0 002 0l7-4A2 2 0 0021 16z"/></svg>
                Sem Estoque
                @if($semEstoqueTotal > 0)
                <span style="font-size:.7rem;font-weight:600;background:rgba(239,68,68,.1);color:#ef4444;padding:1px 8px;border-radius:10px;margin-left:6px;">{{ $semEstoqueTotal }}</span>
                @endif
            </div>
            @if($semEstoqueTotal > 10)
            <button onclick="abrirModalEstoque('zero')"
                    style="font-size:.72rem;color:#e63946;background:none;border:none;cursor:pointer;padding:0;">
                Ver todos →
            </button>
            @endif
        </div>
        @forelse($semEstoqueItens as $item)
        <div class="estoque-row">
            <div style="min-width:0;">
                <div style="font-weight:500;color:#111827;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;">{{ $item->titulo }}</div>
                <div style="font-size:.7rem;color:#9ca3af;">{{ $item->codigo_interno }}</div>
            </div>
            <div style="text-align:right;flex-shrink:0;">
                <span style="font-size:.72rem;font-weight:700;background:#fef2f2;color:#ef4444;padding:2px 8px;border-radius:8px;">ZERADO</span>
                @if($item->estoque_minimo > 0)
                <div style="font-size:.68rem;color:#9ca3af;margin-top:2px;">mín: {{ number_format($item->estoque_minimo, 0, ',', '.') }}</div>
                @endif
            </div>
        </div>
        @empty
        <div style="padding:32px;text-align:center;color:#9ca3af;font-size:.83rem;">
            <svg width="32" height="32" viewBox="0 0 24 24" fill="none" stroke="#d1d5db" stroke-width="1.5" style="margin:0 auto 8px;display:block;"><polyline points="20 6 9 17 4 12"/></svg>
            Nenhum produto zerado
        </div>
        @endforelse
        @if($semEstoqueTotal > 10)
        <div style="padding:10px 18px;border-top:1px solid #f9fafb;">
            <button onclick="abrirModalEstoque('zero')"
                    style="width:100%;padding:7px;border-radius:8px;border:1px dashed #e5e7eb;background:#f9fafb;color:#6b7280;font-size:.78rem;cursor:pointer;">
                + {{ $semEstoqueTotal - 10 }} produtos a mais sem estoque
            </button>
        </div>
        @endif
    </div>

</div>

{{-- ── Linha: OS por Status + Produtos Mais Vendidos ──────────────────── --}}
<div style="display:grid;grid-template-columns:1fr 1fr;gap:16px;">

    <div class="dash-widget">
        <div class="dash-widget-header"><div class="dash-widget-title">OS por Status</div></div>
        @forelse($osporStatus as $item)
        <div style="display:flex;align-items:center;justify-content:space-between;padding:11px 18px;border-bottom:1px solid #f9fafb;">
            <div style="display:flex;align-items:center;gap:9px;">
                <span style="width:9px;height:9px;border-radius:50%;background:{{ $item->cor }};display:inline-block;flex-shrink:0;"></span>
                <span style="font-size:.84rem;color:#374151;">{{ $item->nome }}</span>
            </div>
            <span style="font-size:.84rem;font-weight:700;color:#111827;">{{ $item->total }}</span>
        </div>
        @empty
        <div style="padding:32px;text-align:center;color:#9ca3af;font-size:.83rem;">Nenhuma OS cadastrada</div>
        @endforelse
    </div>

    <div class="dash-widget">
        <div class="dash-widget-header"><div class="dash-widget-title">Produtos Mais Vendidos (mês)</div></div>
        @forelse($maisProdutosVendidos as $item)
        <div style="display:flex;align-items:center;justify-content:space-between;padding:11px 18px;border-bottom:1px solid #f9fafb;">
            <div style="min-width:0;">
                <div style="font-size:.84rem;font-weight:500;color:#111827;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;max-width:220px;">{{ $item->titulo }}</div>
                <div style="font-size:.7rem;color:#9ca3af;">{{ $item->codigo_interno }}</div>
            </div>
            <div style="text-align:right;flex-shrink:0;margin-left:12px;">
                <div style="font-size:.84rem;font-weight:700;color:#111827;">{{ number_format($item->total_vendido, 0, ',', '.') }} un.</div>
                <div style="font-size:.72rem;color:#10b981;">R$ {{ number_format($item->total_valor, 2, ',', '.') }}</div>
            </div>
        </div>
        @empty
        <div style="padding:32px;text-align:center;color:#9ca3af;font-size:.83rem;">Nenhuma venda neste mês</div>
        @endforelse
    </div>

</div>

{{-- ── Modal Lista Estoque ─────────────────────────────────────────────── --}}
<div id="modal-estoque" style="display:none;position:fixed;inset:0;background:rgba(0,0,0,.5);z-index:900;align-items:center;justify-content:center;">
    <div style="background:#fff;border-radius:16px;width:680px;max-width:96vw;max-height:90vh;display:flex;flex-direction:column;box-shadow:0 24px 64px rgba(0,0,0,.2);">
        <div style="display:flex;align-items:center;justify-content:space-between;padding:16px 22px;border-bottom:1px solid #e5e7eb;flex-shrink:0;">
            <h3 id="estoque-modal-titulo" style="font-size:1rem;font-weight:700;"></h3>
            <button onclick="document.getElementById('modal-estoque').style.display='none'" style="padding:4px;border-radius:6px;color:#9ca3af;">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M18 6L6 18M6 6l12 12"/></svg>
            </button>
        </div>
        <div id="estoque-modal-body" style="overflow-y:auto;flex:1;"></div>
        <div id="estoque-modal-pag" style="padding:12px 20px;border-top:1px solid #f1f5f9;display:flex;align-items:center;justify-content:space-between;flex-shrink:0;"></div>
    </div>
</div>

{{-- ── Modal Período Customizado ───────────────────────────────────────── --}}
<div id="modal-periodo" style="display:none;position:fixed;inset:0;background:rgba(0,0,0,.45);z-index:910;align-items:center;justify-content:center;">
    <div style="background:#fff;border-radius:14px;width:340px;max-width:96vw;box-shadow:0 16px 48px rgba(0,0,0,.18);padding:22px 24px;">
        <h4 style="font-size:.95rem;font-weight:700;margin-bottom:16px;">Selecionar Período</h4>
        <input type="hidden" id="periodo-widget">
        <div style="display:grid;grid-template-columns:1fr 1fr;gap:10px;margin-bottom:16px;">
            <div class="form-group" style="margin:0;">
                <label class="form-label">De</label>
                <input type="date" id="periodo-inicio" class="form-control" value="{{ today()->format('Y-m-d') }}">
            </div>
            <div class="form-group" style="margin:0;">
                <label class="form-label">Até</label>
                <input type="date" id="periodo-fim" class="form-control" value="{{ today()->format('Y-m-d') }}">
            </div>
        </div>
        <div style="display:flex;gap:8px;justify-content:flex-end;">
            <button class="btn btn--secondary btn--sm" onclick="document.getElementById('modal-periodo').style.display='none'">Cancelar</button>
            <button class="btn btn--primary btn--sm" onclick="confirmarPeriodo()">Aplicar</button>
        </div>
    </div>
</div>

@pushOnce('scripts')
<script>
// ── Filtros de período ────────────────────────────────────────────────
const _periodoAtual = { pagar: 'hoje', vendas: 'hoje' };

function setPerido(btn, widget) {
    document.querySelectorAll(`[data-widget="${widget}"]`).forEach(b => b.classList.remove('ativo'));
    btn.classList.add('ativo');
    const periodo = btn.dataset.periodo;
    _periodoAtual[widget] = periodo;
    carregarWidget(widget, periodo);
}

function abrirPeriodoCustom(widget) {
    document.getElementById('periodo-widget').value = widget;
    document.getElementById('modal-periodo').style.display = 'flex';
}

function confirmarPeriodo() {
    const widget  = document.getElementById('periodo-widget').value;
    const inicio  = document.getElementById('periodo-inicio').value;
    const fim     = document.getElementById('periodo-fim').value;
    document.getElementById('modal-periodo').style.display = 'none';
    document.querySelectorAll(`[data-widget="${widget}"]`).forEach(b => b.classList.remove('ativo'));
    document.querySelector(`[data-widget="${widget}"][data-periodo="periodo"]`).classList.add('ativo');
    carregarWidget(widget, 'periodo', inicio, fim);
}

async function carregarWidget(widget, periodo, inicio = null, fim = null) {
    let url = widget === 'pagar'
        ? `/dashboard/contas-pagar?periodo=${periodo}`
        : `/dashboard/vendas?periodo=${periodo}`;
    if (periodo === 'periodo' && inicio && fim) {
        url += `&inicio=${inicio}&fim=${fim}`;
    }

    const res  = await fetch(url, { headers: { 'Accept': 'application/json' } });
    const json = await res.json();

    if (widget === 'pagar') {
        const el = document.getElementById('pagar-conteudo');
        el.innerHTML = `<div style="text-align:center;">
            <div style="font-size:.72rem;color:#9ca3af;font-weight:600;text-transform:uppercase;letter-spacing:.05em;margin-bottom:4px;">Total a Pagar</div>
            <div style="font-size:2.2rem;font-weight:800;color:#ef4444;">R$ ${parseFloat(json.total ?? 0).toFixed(2).replace('.',',')}</div>
            <div style="display:flex;gap:16px;justify-content:center;margin-top:8px;">
                <span style="font-size:.75rem;color:#6b7280;">${json.qtd ?? 0} conta(s)</span>
                ${json.vencidas > 0 ? `<span style="font-size:.75rem;color:#ef4444;font-weight:600;">⚠️ ${json.vencidas} vencida(s)</span>` : ''}
            </div>
            <div style="font-size:.72rem;color:#d1d5db;margin-top:4px;">${json.periodo ?? ''}</div>
        </div>`;
    } else {
        document.getElementById('vendas-total').textContent  = 'R$ ' + parseFloat(json.total  ?? 0).toFixed(2).replace('.',',');
        document.getElementById('vendas-ticket').textContent = 'R$ ' + parseFloat(json.ticket ?? 0).toFixed(2).replace('.',',');
        document.getElementById('vendas-qtd').textContent    = json.qtd ?? 0;
        document.getElementById('vendas-rodape').textContent = json.periodo ?? '';

        const abertas = parseInt(json.abertas ?? 0);
        const wrap    = document.getElementById('vendas-abertas-wrap');
        document.getElementById('vendas-abertas').textContent = abertas;
        wrap.style.display = abertas > 0 ? 'flex' : 'none';
    }
}

// ── Modais de estoque ─────────────────────────────────────────────────
let _estoqueModalTipo = 'baixo';

function abrirModalEstoque(tipo) {
    _estoqueModalTipo = tipo;
    document.getElementById('estoque-modal-titulo').textContent =
        tipo === 'baixo' ? 'Produtos com Estoque Baixo' : 'Produtos sem Estoque';
    document.getElementById('modal-estoque').style.display = 'flex';
    carregarListaEstoque(1);
}

async function carregarListaEstoque(pagina) {
    const body = document.getElementById('estoque-modal-body');
    body.innerHTML = '<div style="text-align:center;padding:40px;color:#9ca3af;">Carregando...</div>';

    const url  = _estoqueModalTipo === 'baixo'
        ? `/dashboard/estoque-baixo?page=${pagina}`
        : `/dashboard/sem-estoque?page=${pagina}`;

    const res  = await fetch(url, { headers: { 'Accept': 'application/json' } });
    const json = await res.json();
    const itens = json.itens ?? [];

    if (!itens.length) {
        body.innerHTML = '<div style="text-align:center;padding:40px;color:#9ca3af;">Nenhum item encontrado.</div>';
        document.getElementById('estoque-modal-pag').innerHTML = '';
        return;
    }

    const rows = itens.map(item => {
        const pct    = item.estoque_minimo > 0 ? Math.min(100, (item.quantidade / item.estoque_minimo) * 100) : 0;
        const corBar = _estoqueModalTipo === 'baixo' ? '#f59e0b' : '#ef4444';
        return `<tr>
            <td>
                <div style="font-weight:500;font-size:.84rem;">${item.titulo}</div>
                <div style="font-size:.7rem;color:#9ca3af;">${item.codigo_interno ?? ''}</div>
            </td>
            <td style="text-align:center;font-weight:700;font-size:.88rem;color:${_estoqueModalTipo === 'zero' ? '#ef4444' : '#f59e0b'};">
                ${parseFloat(item.quantidade).toLocaleString('pt-BR')} ${item.unidade_medida ?? ''}
            </td>
            <td style="text-align:center;font-size:.82rem;color:#6b7280;">
                ${item.estoque_minimo > 0 ? parseFloat(item.estoque_minimo).toLocaleString('pt-BR') : '—'}
            </td>
            <td style="text-align:center;font-size:.82rem;color:#6b7280;">
                ${item.estoque_ideal > 0 ? parseFloat(item.estoque_ideal).toLocaleString('pt-BR') : '—'}
            </td>
            <td>
                <div style="height:6px;background:#f1f5f9;border-radius:3px;min-width:60px;">
                    <div style="height:100%;width:${pct}%;background:${corBar};border-radius:3px;"></div>
                </div>
            </td>
        </tr>`;
    }).join('');

    body.innerHTML = `<table class="erp-table" style="font-size:.82rem;">
        <thead>
            <tr>
                <th>Produto</th>
                <th style="text-align:center;">Qtd Atual</th>
                <th style="text-align:center;">Mínimo</th>
                <th style="text-align:center;">Ideal</th>
                <th style="min-width:70px;">Nível</th>
            </tr>
        </thead>
        <tbody>${rows}</tbody>
    </table>`;

    // Paginação
    const pag = document.getElementById('estoque-modal-pag');
    if (json.paginas > 1) {
        let btns = '';
        for (let p = 1; p <= json.paginas; p++) {
            const ativo = p === json.pagina;
            btns += `<button onclick="carregarListaEstoque(${p})"
                style="padding:4px 10px;border-radius:6px;border:1px solid ${ativo?'#e63946':'#e5e7eb'};
                       background:${ativo?'#e63946':'#fff'};color:${ativo?'#fff':'#374151'};
                       cursor:pointer;font-size:.78rem;min-width:32px;">${p}</button>`;
        }
        pag.innerHTML = `<span style="font-size:.78rem;color:#9ca3af;">Página ${json.pagina} de ${json.paginas} · ${json.total} itens</span>
                         <div style="display:flex;gap:4px;">${btns}</div>`;
    } else {
        pag.innerHTML = `<span style="font-size:.78rem;color:#9ca3af;">${json.total} item(s)</span><span></span>`;
    }
}
</script>
@endPushOnce

@endsection
