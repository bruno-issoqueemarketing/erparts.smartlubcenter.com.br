@extends('layouts.app')
@section('title', 'Contas a Receber')

@pushOnce('styles')
<style>
/* ── Filtros rápidos ─────────────────────────────────────────── */
.fr-btn {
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
.fr-btn:hover { border-color: #10b981; color: #10b981; background: #f0fdf4; }
.fr-btn.ativo { border-color: #10b981; color: #10b981; background: #f0fdf4; font-weight: 600; }
.fr-btn--warn { border-color: #fed7aa; color: #c2410c; background: #fff7ed; }
.fr-btn--warn.ativo { background: #c2410c; color: #fff; border-color: #c2410c; }

/* ── Cards totais ────────────────────────────────────────────── */
.cr-totais { display: grid; grid-template-columns: repeat(3, 1fr); gap: 14px; margin-bottom: 18px; }
@media(max-width:640px){ .cr-totais { grid-template-columns: 1fr; } }
.cr-total-card {
    background: #fff;
    border: 1px solid #e5e7eb;
    border-radius: 12px;
    padding: 16px 20px;
}
.cr-total-card__label { font-size: .74rem; color: #9ca3af; font-weight: 600; text-transform: uppercase; letter-spacing: .04em; margin-bottom: 4px; }
.cr-total-card__valor { font-size: 1.45rem; font-weight: 800; }
.cr-total-card--aberto .cr-total-card__valor { color: #f59e0b; }
.cr-total-card--recebido .cr-total-card__valor { color: #10b981; }
.cr-total-card--total .cr-total-card__valor   { color: #111827; }
.cr-total-card__sub { font-size: .72rem; color: #9ca3af; margin-top: 3px; }

/* ── Badges status ───────────────────────────────────────────── */
.badge-aberto   { background: #fffbeb; color: #b45309; border: 1px solid #fde68a; padding: 2px 8px; border-radius: 20px; font-size: .7rem; font-weight: 700; white-space: nowrap; }
.badge-pago     { background: #f0fdf4; color: #16a34a; border: 1px solid #bbf7d0; padding: 2px 8px; border-radius: 20px; font-size: .7rem; font-weight: 700; }
.badge-vencida  { background: #fff7ed; color: #c2410c; border: 1px solid #fed7aa; padding: 2px 8px; border-radius: 20px; font-size: .7rem; font-weight: 700; }
.badge-origem   { background: #f0f9ff; color: #0369a1; border: 1px solid #bae6fd; padding: 1px 6px; border-radius: 20px; font-size: .65rem; font-weight: 700; letter-spacing: .02em; }

/* ── Botões de ação ──────────────────────────────────────────── */
.btn-cr { padding: 4px 8px; border-radius: 6px; border: 1px solid #e5e7eb; background: #fff; cursor: pointer; color: #6b7280; font-size: .72rem; display: inline-flex; align-items: center; gap: 3px; transition: all .12s; text-decoration: none; }
.btn-cr:hover              { border-color: #10b981; color: #10b981; }
.btn-cr--desfazer:hover    { border-color: #f59e0b; color: #f59e0b; }
.btn-cr--nota:hover        { border-color: #6366f1; color: #6366f1; }
.btn-cr--email:hover       { border-color: #7c3aed; color: #7c3aed; }
.btn-cr--whatsapp:hover    { border-color: #16a34a; color: #16a34a; }
.btn-cr--venda:hover       { border-color: #2563eb; color: #2563eb; }

/* ── Modais ──────────────────────────────────────────────────── */
.cr-overlay {
    position: fixed; inset: 0; background: rgba(0,0,0,.45);
    display: flex; align-items: center; justify-content: center;
    z-index: 1000; padding: 16px;
}
.cr-modal {
    background: #fff; border-radius: 16px;
    width: 100%; max-width: 520px;
    max-height: 90vh; overflow-y: auto;
    box-shadow: 0 25px 60px rgba(0,0,0,.18);
}
.cr-modal--wide { max-width: 680px; }
.cr-modal__head {
    display: flex; align-items: center; justify-content: space-between;
    padding: 18px 22px 0;
}
.cr-modal__titulo { font-size: 1rem; font-weight: 700; color: #111827; display: flex; align-items: center; gap: 8px; }
.cr-modal__body  { padding: 18px 22px 22px; }
.cr-modal__close {
    background: none; border: none; cursor: pointer;
    color: #9ca3af; padding: 4px; border-radius: 6px;
    display: flex; align-items: center; transition: color .12s;
}
.cr-modal__close:hover { color: #374151; }
.cr-modal__footer {
    display: flex; gap: 8px; justify-content: flex-end; flex-wrap: wrap;
    padding: 14px 22px; border-top: 1px solid #f1f5f9;
}

/* ── Rows de detalhe ─────────────────────────────────────────── */
.det-row { display: flex; gap: 6px; padding: 7px 0; border-bottom: 1px solid #f1f5f9; font-size: .83rem; }
.det-row:last-child { border-bottom: none; }
.det-row__label { color: #6b7280; min-width: 140px; flex-shrink: 0; font-weight: 500; }
.det-row__value { color: #111827; word-break: break-all; }
.det-tabela { width: 100%; border-collapse: collapse; font-size: .78rem; margin-top: 8px; }
.det-tabela th { background: #f8fafc; padding: 6px 8px; text-align: left; color: #6b7280; font-weight: 600; border-bottom: 1px solid #e5e7eb; }
.det-tabela td { padding: 6px 8px; border-bottom: 1px solid #f1f5f9; color: #374151; }
.det-section { font-size: .74rem; font-weight: 700; color: #6b7280; text-transform: uppercase; letter-spacing: .05em; margin: 14px 0 6px; }
</style>
@endPushOnce

@section('content')

<div class="page-header">
    <div>
        <h1 class="page-title">Contas a Receber</h1>
        <p class="page-subtitle">{{ $contas->total() }} conta(s) encontrada(s)</p>
    </div>
</div>

{{-- Totais --}}
<div class="cr-totais">
    <div class="cr-total-card cr-total-card--aberto">
        <div class="cr-total-card__label">A Receber</div>
        <div class="cr-total-card__valor">R$ {{ number_format($totais['aberto'], 2, ',', '.') }}</div>
        <div class="cr-total-card__sub">em aberto</div>
    </div>
    <div class="cr-total-card cr-total-card--recebido">
        <div class="cr-total-card__label">Recebidas</div>
        <div class="cr-total-card__valor">R$ {{ number_format($totais['pago'], 2, ',', '.') }}</div>
        <div class="cr-total-card__sub">quitadas</div>
    </div>
    <div class="cr-total-card cr-total-card--total">
        <div class="cr-total-card__label">Total</div>
        <div class="cr-total-card__valor">R$ {{ number_format($totais['total'], 2, ',', '.') }}</div>
        <div class="cr-total-card__sub">no período filtrado</div>
    </div>
</div>

{{-- Filtros --}}
<div class="card" style="margin-bottom:18px;">
    <div class="card__body" style="padding:14px 18px;">
        <form method="GET">

            {{-- Filtros rápidos --}}
            <div style="display:flex;gap:5px;flex-wrap:wrap;margin-bottom:12px;align-items:center;">
                <span style="font-size:.74rem;color:#9ca3af;font-weight:600;text-transform:uppercase;letter-spacing:.04em;margin-right:4px;">Período</span>
                @php $filtroAtual = request('filtro',''); $baseParams = request()->except(['filtro','page']); @endphp
                <a href="{{ route('financeiro.receber', array_merge($baseParams, ['filtro'=>''])) }}"
                   class="fr-btn {{ $filtroAtual === '' ? 'ativo' : '' }}">Todas</a>
                <a href="{{ route('financeiro.receber', array_merge($baseParams, ['filtro'=>'hoje'])) }}"
                   class="fr-btn {{ $filtroAtual === 'hoje' ? 'ativo' : '' }}">Hoje</a>
                <a href="{{ route('financeiro.receber', array_merge($baseParams, ['filtro'=>'amanha'])) }}"
                   class="fr-btn {{ $filtroAtual === 'amanha' ? 'ativo' : '' }}">Amanhã</a>
                <a href="{{ route('financeiro.receber', array_merge($baseParams, ['filtro'=>'semana'])) }}"
                   class="fr-btn {{ $filtroAtual === 'semana' ? 'ativo' : '' }}">Esta semana</a>
                <a href="{{ route('financeiro.receber', array_merge($baseParams, ['filtro'=>'mes'])) }}"
                   class="fr-btn {{ $filtroAtual === 'mes' ? 'ativo' : '' }}">Este mês</a>
                <a href="{{ route('financeiro.receber', array_merge($baseParams, ['filtro'=>'ano'])) }}"
                   class="fr-btn {{ $filtroAtual === 'ano' ? 'ativo' : '' }}">Este ano</a>
                <a href="{{ route('financeiro.receber', array_merge($baseParams, ['filtro'=>'vencidas'])) }}"
                   class="fr-btn fr-btn--warn {{ $filtroAtual === 'vencidas' ? 'ativo' : '' }}">
                    <svg width="11" height="11" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/></svg>
                    Vencidas
                </a>
            </div>

            <div style="height:1px;background:#f1f5f9;margin-bottom:12px;"></div>

            <div style="display:flex;gap:8px;flex-wrap:wrap;align-items:flex-end;">

                <div class="form-group" style="min-width:130px;margin:0;">
                    <label class="form-label" style="font-size:.74rem;">Status</label>
                    <select name="status" class="form-control" style="height:34px;">
                        <option value="todas"  {{ request('status') === 'todas'  ? 'selected' : '' }}>Todas</option>
                        <option value="aberto" {{ request('status','aberto') === 'aberto' ? 'selected' : '' }}>Em Aberto</option>
                        <option value="pago"   {{ request('status') === 'pago'   ? 'selected' : '' }}>Recebidas</option>
                    </select>
                </div>

                <div class="form-group" style="flex:2;min-width:200px;margin:0;">
                    <label class="form-label" style="font-size:.74rem;">Cliente</label>
                    <select name="cliente_id" class="form-control" style="height:34px;">
                        <option value="">Todos os clientes</option>
                        @foreach($clientes as $c)
                        <option value="{{ $c->id }}" {{ request('cliente_id') == $c->id ? 'selected' : '' }}>
                            {{ $c->nome_exibicao }}
                        </option>
                        @endforeach
                    </select>
                </div>

                <div class="form-group" style="min-width:130px;margin:0;">
                    <label class="form-label" style="font-size:.74rem;">De</label>
                    <input type="date" name="data_inicio" class="form-control" style="height:34px;"
                           value="{{ request('data_inicio') }}">
                </div>
                <div class="form-group" style="min-width:130px;margin:0;">
                    <label class="form-label" style="font-size:.74rem;">Até</label>
                    <input type="date" name="data_fim" class="form-control" style="height:34px;"
                           value="{{ request('data_fim') }}">
                </div>

                <div style="display:flex;gap:6px;align-items:flex-end;">
                    @if(request('filtro'))
                        <input type="hidden" name="filtro" value="{{ request('filtro') }}">
                    @endif
                    <button type="submit" class="btn btn--primary btn--sm">Filtrar</button>
                    <a href="{{ route('financeiro.receber') }}" class="btn btn--secondary btn--sm">Limpar</a>
                </div>
            </div>
        </form>
    </div>
</div>

{{-- Tabela --}}
<div class="card">
    <div style="overflow-x:auto;">
        <table class="erp-table">
            <thead>
                <tr>
                    <th>Nº / Origem</th>
                    <th>Cliente</th>
                    <th>Emissão</th>
                    <th>Vencimento</th>
                    <th style="text-align:center;">Parcela</th>
                    <th style="text-align:right;">Valor</th>
                    <th style="text-align:center;">Status</th>
                    <th style="text-align:center;">Ações</th>
                </tr>
            </thead>
            <tbody>
                @forelse($contas as $conta)
                @php $vencida = $conta->estaVencido(); @endphp
                <tr style="{{ $vencida ? 'background:#fffcf5;' : '' }}">

                    {{-- Nº / Origem --}}
                    <td>
                        @php
                            $origemLabel = match($conta->origem) {
                                'os'     => 'OS',
                                'pdv'    => 'PDV',
                                'manual' => 'Manual',
                                default  => ucfirst($conta->origem ?? 'manual'),
                            };
                        @endphp
                        <div style="display:flex;align-items:center;gap:5px;">
                            <span class="badge-origem">{{ $origemLabel }}</span>
                            <span style="font-family:'DM Mono',monospace;font-size:.82rem;font-weight:700;color:#111827;">
                                {{ $conta->origem_id ? '#'.$conta->origem_id : '—' }}
                            </span>
                        </div>
                        <div style="font-size:.72rem;color:#9ca3af;margin-top:2px;max-width:160px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;"
                             title="{{ $conta->descricao }}">
                            {{ $conta->descricao }}
                        </div>
                    </td>

                    {{-- Cliente --}}
                    <td>
                        @if($conta->cliente)
                            <div style="font-weight:500;font-size:.85rem;">{{ $conta->cliente->nome_exibicao }}</div>
                            @if($conta->cliente->documento)
                                <div style="font-size:.7rem;color:#9ca3af;font-family:'DM Mono',monospace;">{{ $conta->cliente->documento }}</div>
                            @endif
                        @else
                            <span style="color:#d1d5db;font-size:.83rem;">Consumidor</span>
                        @endif
                    </td>

                    {{-- Emissão --}}
                    <td style="font-size:.83rem;color:#6b7280;white-space:nowrap;">
                        {{ $conta->data_emissao?->format('d/m/Y') ?? '—' }}
                    </td>

                    {{-- Vencimento --}}
                    <td style="white-space:nowrap;">
                        <span style="font-size:.83rem;font-weight:{{ $vencida ? '700' : '400' }};color:{{ $vencida ? '#c2410c' : '#374151' }};">
                            {{ $conta->data_vencimento?->format('d/m/Y') ?? '—' }}
                        </span>
                        @if($vencida)
                            <div style="font-size:.68rem;color:#c2410c;font-weight:600;">
                                {{ $conta->data_vencimento->diffForHumans() }}
                            </div>
                        @endif
                    </td>

                    {{-- Parcela --}}
                    <td style="text-align:center;font-family:'DM Mono',monospace;font-size:.8rem;color:#6b7280;">
                        {{ $conta->parcela_exibicao }}
                    </td>

                    {{-- Valor --}}
                    <td style="text-align:right;">
                        <span style="font-weight:700;font-size:.9rem;color:#111827;">
                            R$ {{ number_format($conta->valor, 2, ',', '.') }}
                        </span>
                        @if($conta->status === 'pago' && $conta->data_pagamento)
                            <div style="font-size:.68rem;color:#10b981;">
                                Recebido {{ $conta->data_pagamento->format('d/m/Y') }}
                            </div>
                        @endif
                    </td>

                    {{-- Status --}}
                    <td style="text-align:center;">
                        @if($conta->status === 'pago')
                            <span class="badge-pago">Recebido</span>
                        @elseif($vencida)
                            <span class="badge-vencida">Vencida</span>
                        @else
                            <span class="badge-aberto">Em aberto</span>
                        @endif
                    </td>

                    {{-- Ações --}}
                    <td>
                        <div style="display:flex;gap:3px;justify-content:center;flex-wrap:wrap;">

                            {{-- Dar baixa / Desfazer --}}
                            @if($conta->status === 'aberto')
                            <button class="btn-cr"
                                    onclick="abrirBaixa({{ $conta->id }}, '{{ addslashes($conta->cliente?->nome_exibicao ?? 'Consumidor') }}', 'R$ {{ number_format($conta->valor, 2, ',', '.') }}', '{{ $conta->data_vencimento?->format('Y-m-d') }}')"
                                    title="Registrar recebimento">
                                <svg width="11" height="11" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><polyline points="20 6 9 17 4 12"/></svg>
                                Baixa
                            </button>
                            @else
                            <button class="btn-cr btn-cr--desfazer"
                                    onclick="desfazerBaixa({{ $conta->id }}, '{{ addslashes($conta->cliente?->nome_exibicao ?? 'Consumidor') }}')"
                                    title="Desfazer recebimento">
                                <svg width="11" height="11" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M3 12a9 9 0 109-9 9.75 9.75 0 00-6.74 2.74L3 8"/><path d="M3 3v5h5"/></svg>
                                Desfazer
                            </button>
                            @endif

                            {{-- Ver venda --}}
                            @if($conta->origem_id && in_array($conta->origem, ['os','pdv']))
                            <button class="btn-cr btn-cr--venda"
                                    onclick="verOrigem({{ $conta->id }}, '{{ $conta->origem }}')"
                                    title="Ver detalhes da venda">
                                <svg width="11" height="11" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>
                                Ver venda
                            </button>
                            @endif

                            {{-- Nota Fiscal --}}
                            @if($conta->origem_id && in_array($conta->origem, ['os','pdv']))
                            <button class="btn-cr btn-cr--nota"
                                    onclick="verNota({{ $conta->id }})"
                                    title="Nota fiscal emitida">
                                <svg width="11" height="11" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M14 2H6a2 2 0 00-2 2v16a2 2 0 002 2h12a2 2 0 002-2V8z"/><polyline points="14 2 14 8 20 8"/></svg>
                                NF
                            </button>
                            @endif

                            {{-- Lembretes (só conta em aberto com cliente) --}}
                            @if($conta->cliente_id && $conta->status === 'aberto')
                            <button class="btn-cr btn-cr--email"
                                    onclick="enviarLembrete({{ $conta->id }}, 'email', '{{ addslashes($conta->cliente?->nome_exibicao ?? '') }}')"
                                    title="Lembrete por e-mail">
                                <svg width="11" height="11" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M4 4h16c1.1 0 2 .9 2 2v12c0 1.1-.9 2-2 2H4c-1.1 0-2-.9-2-2V6c0-1.1.9-2 2-2z"/><polyline points="22,6 12,13 2,6"/></svg>
                                E-mail
                            </button>
                            <button class="btn-cr btn-cr--whatsapp"
                                    onclick="enviarLembrete({{ $conta->id }}, 'whatsapp', '{{ addslashes($conta->cliente?->nome_exibicao ?? '') }}')"
                                    title="Lembrete por WhatsApp">
                                <svg width="11" height="11" viewBox="0 0 24 24" fill="currentColor"><path d="M17.472 14.382c-.297-.149-1.758-.867-2.03-.967-.273-.099-.471-.148-.67.15-.197.297-.767.966-.94 1.164-.173.199-.347.223-.644.075-.297-.15-1.255-.463-2.39-1.475-.883-.788-1.48-1.761-1.653-2.059-.173-.297-.018-.458.13-.606.134-.133.298-.347.446-.52.149-.174.198-.298.298-.497.099-.198.05-.371-.025-.52-.075-.149-.669-1.612-.916-2.207-.242-.579-.487-.5-.669-.51-.173-.008-.371-.01-.57-.01-.198 0-.52.074-.792.372-.272.297-1.04 1.016-1.04 2.479 0 1.462 1.065 2.875 1.213 3.074.149.198 2.096 3.2 5.077 4.487.709.306 1.262.489 1.694.625.712.227 1.36.195 1.871.118.571-.085 1.758-.719 2.006-1.413.248-.694.248-1.289.173-1.413-.074-.124-.272-.198-.57-.347m-5.421 7.403h-.004a9.87 9.87 0 01-5.031-1.378l-.361-.214-3.741.982.998-3.648-.235-.374a9.86 9.86 0 01-1.51-5.26c.001-5.45 4.436-9.884 9.888-9.884 2.64 0 5.122 1.03 6.988 2.898a9.825 9.825 0 012.893 6.994c-.003 5.45-4.437 9.884-9.885 9.884m8.413-18.297A11.815 11.815 0 0012.05 0C5.495 0 .16 5.335.157 11.892c0 2.096.547 4.142 1.588 5.945L.057 24l6.305-1.654a11.882 11.882 0 005.683 1.448h.005c6.554 0 11.89-5.335 11.893-11.893a11.821 11.821 0 00-3.48-8.413z"/></svg>
                                WhatsApp
                            </button>
                            @endif

                        </div>
                    </td>
                </tr>
                @empty
                <tr>
                    <td colspan="8" style="text-align:center;padding:56px 20px;color:#9ca3af;">
                        <svg width="44" height="44" viewBox="0 0 24 24" fill="none" stroke="#d1d5db" stroke-width="1.5" style="margin:0 auto 14px;display:block;">
                            <rect x="1" y="4" width="22" height="16" rx="2" ry="2"/><line x1="1" y1="10" x2="23" y2="10"/>
                        </svg>
                        <div style="font-size:.9rem;margin-bottom:4px;">Nenhuma conta a receber encontrada</div>
                        <div style="font-size:.78rem;color:#d1d5db;">Ajuste os filtros ou aguarde o registro de vendas.</div>
                    </td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    {{-- Paginação --}}
    @if($contas->hasPages())
    <div style="padding:13px 18px;border-top:1px solid #f1f5f9;display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:10px;">
        <span style="font-size:.82rem;color:#9ca3af;">
            Exibindo {{ $contas->firstItem() }}–{{ $contas->lastItem() }} de {{ $contas->total() }}
        </span>
        <div style="display:flex;gap:4px;">
            @if($contas->onFirstPage())
                <span class="btn btn--secondary btn--sm" style="opacity:.4;cursor:default;">‹</span>
            @else
                <a href="{{ $contas->previousPageUrl() }}" class="btn btn--secondary btn--sm">‹</a>
            @endif
            @foreach($contas->getUrlRange(max(1,$contas->currentPage()-2), min($contas->lastPage(),$contas->currentPage()+2)) as $page => $url)
                @if($page === $contas->currentPage())
                    <span class="btn btn--primary btn--sm" style="min-width:32px;justify-content:center;">{{ $page }}</span>
                @else
                    <a href="{{ $url }}" class="btn btn--secondary btn--sm" style="min-width:32px;justify-content:center;">{{ $page }}</a>
                @endif
            @endforeach
            @if($contas->currentPage() === $contas->lastPage())
                <span class="btn btn--secondary btn--sm" style="opacity:.4;cursor:default;">›</span>
            @else
                <a href="{{ $contas->nextPageUrl() }}" class="btn btn--secondary btn--sm">›</a>
            @endif
        </div>
    </div>
    @endif
</div>

{{-- ═══════════════════════════════════════════════════════════ --}}
{{-- Modal: Dar Baixa                                           --}}
{{-- ═══════════════════════════════════════════════════════════ --}}
<div id="modal-baixa" class="cr-overlay" style="display:none;" onclick="fecharModal('modal-baixa',event)">
    <div class="cr-modal" onclick="event.stopPropagation()">
        <div class="cr-modal__head">
            <div class="cr-modal__titulo">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="#10b981" stroke-width="2.5"><polyline points="20 6 9 17 4 12"/></svg>
                Registrar Recebimento
            </div>
            <button class="cr-modal__close" onclick="fecharModal('modal-baixa')">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
            </button>
        </div>
        <div class="cr-modal__body">
            <div style="background:#f0fdf4;border:1px solid #bbf7d0;border-radius:10px;padding:12px 14px;margin-bottom:16px;font-size:.83rem;">
                <div id="baixa-desc" style="font-weight:600;color:#111827;margin-bottom:4px;"></div>
                <div style="display:flex;gap:16px;color:#6b7280;">
                    <span>Valor: <strong id="baixa-valor" style="color:#10b981;"></strong></span>
                    <span>Vence: <strong id="baixa-vence" style="color:#374151;"></strong></span>
                </div>
            </div>
            <form id="form-baixa">
                <input type="hidden" id="baixa-id">
                @csrf
                <div class="form-group">
                    <label class="form-label">Data do Recebimento <span style="color:#e63946;">*</span></label>
                    <input type="date" name="data_pagamento" id="baixa-data" class="form-control" required>
                </div>
                <div class="form-group">
                    <label class="form-label">Forma de Pagamento</label>
                    <select name="forma_pagamento_id" class="form-control">
                        <option value="">— selecione —</option>
                        @foreach($formasPag as $fp)
                        <option value="{{ $fp->id }}">{{ $fp->nome }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="form-group">
                    <label class="form-label">Conta Bancária (creditada)</label>
                    <select name="conta_bancaria_id" class="form-control">
                        <option value="">— selecione —</option>
                        @foreach($contasBanc as $cb)
                        <option value="{{ $cb->id }}">{{ $cb->titulo }}</option>
                        @endforeach
                    </select>
                </div>
            </form>
        </div>
        <div class="cr-modal__footer">
            <button class="btn btn--secondary btn--sm" onclick="fecharModal('modal-baixa')">Cancelar</button>
            <button class="btn btn--primary btn--sm" onclick="confirmarBaixa()">
                <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><polyline points="20 6 9 17 4 12"/></svg>
                Confirmar Recebimento
            </button>
        </div>
    </div>
</div>

{{-- ═══════════════════════════════════════════════════════════ --}}
{{-- Modal: Detalhes da Venda                                   --}}
{{-- ═══════════════════════════════════════════════════════════ --}}
<div id="modal-venda" class="cr-overlay" style="display:none;" onclick="fecharModal('modal-venda',event)">
    <div class="cr-modal cr-modal--wide" onclick="event.stopPropagation()">
        <div class="cr-modal__head">
            <div class="cr-modal__titulo" id="venda-titulo">
                <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="#2563eb" stroke-width="2"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>
                Detalhes da Venda
            </div>
            <button class="cr-modal__close" onclick="fecharModal('modal-venda')">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
            </button>
        </div>
        <div class="cr-modal__body" id="venda-body">
            <div style="text-align:center;padding:32px;color:#9ca3af;">Carregando...</div>
        </div>
        <div class="cr-modal__footer">
            <button class="btn btn--secondary btn--sm" onclick="fecharModal('modal-venda')">Fechar</button>
        </div>
    </div>
</div>

{{-- ═══════════════════════════════════════════════════════════ --}}
{{-- Modal: Nota Fiscal                                         --}}
{{-- ═══════════════════════════════════════════════════════════ --}}
<div id="modal-nota" class="cr-overlay" style="display:none;" onclick="fecharModal('modal-nota',event)">
    <div class="cr-modal" onclick="event.stopPropagation()">
        <div class="cr-modal__head">
            <div class="cr-modal__titulo">
                <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="#6366f1" stroke-width="2"><path d="M14 2H6a2 2 0 00-2 2v16a2 2 0 002 2h12a2 2 0 002-2V8z"/><polyline points="14 2 14 8 20 8"/></svg>
                Nota Fiscal Emitida
            </div>
            <button class="cr-modal__close" onclick="fecharModal('modal-nota')">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
            </button>
        </div>
        <div class="cr-modal__body" id="nota-body">
            <div style="text-align:center;padding:32px;color:#9ca3af;">Carregando...</div>
        </div>
        <div class="cr-modal__footer" id="nota-footer" style="display:none;">
            <button class="btn btn--secondary btn--sm" onclick="fecharModal('modal-nota')">Fechar</button>
            <a id="nota-xml-btn" href="#" class="btn btn--secondary btn--sm" style="display:none;">
                <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="21 15 21 19 3 19 3 15"/><polyline points="7 10 12 15 17 10"/><line x1="12" y1="15" x2="12" y2="3"/></svg>
                Baixar XML
            </a>
            <a id="nota-pdf-btn" href="#" target="_blank" class="btn btn--primary btn--sm" style="display:none;">
                <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M14 2H6a2 2 0 00-2 2v16a2 2 0 002 2h12a2 2 0 002-2V8z"/><polyline points="14 2 14 8 20 8"/></svg>
                Baixar PDF
            </a>
        </div>
    </div>
</div>

@endsection

@pushOnce('scripts')
<script>
const rotaBase  = '{{ rtrim(route("financeiro.receber"), "/") }}';
const csrfToken = document.querySelector('meta[name="csrf-token"]')?.content ?? '';

function fecharModal(id, e) {
    if (e && e.target !== document.getElementById(id)) return;
    document.getElementById(id).style.display = 'none';
}
document.addEventListener('keydown', e => {
    if (e.key === 'Escape') document.querySelectorAll('.cr-overlay').forEach(m => m.style.display = 'none');
});

function toast(msg, tipo) {
    if (window.Swal) {
        Swal.fire({ icon: tipo === 'erro' ? 'error' : 'success', title: msg, timer: 2800, showConfirmButton: false, toast: true, position: 'top-end' });
    } else { alert(msg); }
}

// ── Dar Baixa ──────────────────────────────────────────────────────────────────
function abrirBaixa(id, desc, valor, vence) {
    document.getElementById('baixa-id').value = id;
    document.getElementById('baixa-desc').textContent = desc;
    document.getElementById('baixa-valor').textContent = valor;
    document.getElementById('baixa-vence').textContent = vence
        ? new Date(vence + 'T12:00:00').toLocaleDateString('pt-BR') : '—';
    document.getElementById('baixa-data').value = new Date().toISOString().split('T')[0];
    document.getElementById('modal-baixa').style.display = 'flex';
}

async function confirmarBaixa() {
    const id   = document.getElementById('baixa-id').value;
    const data = new FormData(document.getElementById('form-baixa'));
    const btn  = event.currentTarget;
    btn.disabled = true; btn.textContent = 'Salvando...';
    try {
        const r    = await fetch(`${rotaBase}/${id}/baixa`, {
            method: 'POST',
            headers: { 'X-CSRF-TOKEN': csrfToken, 'Accept': 'application/json' },
            body: data,
        });
        const json = await r.json();
        if (json.sucesso) { fecharModal('modal-baixa'); toast(json.mensagem, 'sucesso'); setTimeout(() => location.reload(), 1200); }
        else toast(json.mensagem || 'Erro.', 'erro');
    } catch { toast('Erro de comunicação.', 'erro'); }
    finally { btn.disabled = false; btn.textContent = 'Confirmar Recebimento'; }
}

// ── Desfazer Baixa ─────────────────────────────────────────────────────────────
async function desfazerBaixa(id, desc) {
    if (window.Swal) {
        const c = await Swal.fire({ title: 'Desfazer recebimento?', html: `<b>${desc}</b><br><small style="color:#6b7280;">A conta voltará para <b>Em Aberto</b>.</small>`, icon: 'warning', showCancelButton: true, confirmButtonText: 'Sim, desfazer', cancelButtonText: 'Cancelar', confirmButtonColor: '#f59e0b' });
        if (!c.isConfirmed) return;
    } else if (!confirm(`Desfazer recebimento de "${desc}"?`)) return;
    try {
        const r    = await fetch(`${rotaBase}/${id}/desfazer`, { method: 'POST', headers: { 'X-CSRF-TOKEN': csrfToken, 'Accept': 'application/json' } });
        const json = await r.json();
        toast(json.mensagem, json.sucesso ? 'sucesso' : 'erro');
        if (json.sucesso) setTimeout(() => location.reload(), 1200);
    } catch { toast('Erro de comunicação.', 'erro'); }
}

// ── Ver detalhes da venda ─────────────────────────────────────────────────────
async function verOrigem(id, tipo) {
    document.getElementById('venda-titulo').innerHTML = `
        <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="#2563eb" stroke-width="2"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>
        Detalhes da ${tipo === 'os' ? 'Ordem de Serviço' : 'Venda PDV'}`;
    document.getElementById('venda-body').innerHTML = '<div style="text-align:center;padding:32px;color:#9ca3af;">Carregando...</div>';
    document.getElementById('modal-venda').style.display = 'flex';
    try {
        const r    = await fetch(`${rotaBase}/${id}/origem`, { headers: { Accept: 'application/json' } });
        const json = await r.json();
        if (!json.sucesso) { document.getElementById('venda-body').innerHTML = `<p style="color:#dc2626;padding:20px;">${json.mensagem}</p>`; return; }
        const d = json.dados;
        let servicosHtml = '';
        if (d.servicos && d.servicos.length) {
            servicosHtml = `<div class="det-section">Serviços</div><table class="det-tabela"><thead><tr><th>Serviço</th><th style="text-align:right;">Valor</th></tr></thead><tbody>${d.servicos.map(s => `<tr><td>${s.nome}</td><td style="text-align:right;">R$ ${s.valor}</td></tr>`).join('')}</tbody></table>`;
        }
        let produtosHtml = '';
        if (d.produtos && d.produtos.length) {
            produtosHtml = `<div class="det-section">Produtos</div><table class="det-tabela"><thead><tr><th>Produto</th><th style="text-align:right;">Qtd</th><th style="text-align:right;">Subtotal</th></tr></thead><tbody>${d.produtos.map(p => `<tr><td>${p.nome}</td><td style="text-align:right;">${p.quantidade}</td><td style="text-align:right;">R$ ${p.valor}</td></tr>`).join('')}</tbody></table>`;
        }
        document.getElementById('venda-body').innerHTML = `<div>
            <div class="det-row"><span class="det-row__label">Nº</span><span class="det-row__value" style="font-family:'DM Mono',monospace;font-weight:700;">${d.tipo} #${d.numero}</span></div>
            <div class="det-row"><span class="det-row__label">Cliente</span><span class="det-row__value">${d.cliente ?? 'Consumidor'}</span></div>
            ${d.veiculo ? `<div class="det-row"><span class="det-row__label">Veículo</span><span class="det-row__value">${d.veiculo}${d.placa ? ` — <b>${d.placa}</b>` : ''}</span></div>` : ''}
            <div class="det-row"><span class="det-row__label">Status</span><span class="det-row__value">${d.status ?? '—'}</span></div>
            <div class="det-row"><span class="det-row__label">Data</span><span class="det-row__value">${d.criado_em ?? '—'}</span></div>
            <div class="det-row"><span class="det-row__label">Valor Total</span><span class="det-row__value" style="font-weight:800;font-size:1rem;">R$ ${d.valor_total}</span></div>
            ${servicosHtml}${produtosHtml}
        </div>`;
    } catch { document.getElementById('venda-body').innerHTML = `<p style="color:#dc2626;padding:20px;">Erro ao carregar detalhes.</p>`; }
}

// ── Ver Nota Fiscal ────────────────────────────────────────────────────────────
async function verNota(id) {
    document.getElementById('nota-body').innerHTML = '<div style="text-align:center;padding:32px;color:#9ca3af;">Carregando...</div>';
    document.getElementById('nota-footer').style.display = 'none';
    document.getElementById('modal-nota').style.display = 'flex';
    try {
        const r    = await fetch(`${rotaBase}/${id}/nota`, { headers: { Accept: 'application/json' } });
        const json = await r.json();
        if (!json.sucesso) {
            document.getElementById('nota-body').innerHTML = `
                <div style="text-align:center;padding:28px;">
                    <svg width="36" height="36" viewBox="0 0 24 24" fill="none" stroke="#d1d5db" stroke-width="1.5" style="margin:0 auto 10px;display:block;"><path d="M14 2H6a2 2 0 00-2 2v16a2 2 0 002 2h12a2 2 0 002-2V8z"/><polyline points="14 2 14 8 20 8"/></svg>
                    <p style="color:#6b7280;font-size:.85rem;">${json.mensagem}</p>
                    <p style="color:#9ca3af;font-size:.75rem;margin-top:4px;">Nenhuma NF-e/NFS-e emitida para esta venda.</p>
                </div>`;
            document.getElementById('nota-xml-btn').style.display = 'none';
            document.getElementById('nota-pdf-btn').style.display = 'none';
            document.getElementById('nota-footer').style.display = 'flex';
            return;
        }
        const d = json.dados;
        document.getElementById('nota-body').innerHTML = `<div>
            <div class="det-row"><span class="det-row__label">Tipo</span><span class="det-row__value"><b>${d.tipo}</b></span></div>
            <div class="det-row"><span class="det-row__label">Número / Série</span><span class="det-row__value" style="font-family:'DM Mono',monospace;">${d.numero ?? '—'} / ${d.serie ?? '—'}</span></div>
            <div class="det-row"><span class="det-row__label">Data Emissão</span><span class="det-row__value">${d.data_emissao ?? '—'}</span></div>
            <div class="det-row"><span class="det-row__label">Valor Total</span><span class="det-row__value" style="font-weight:800;font-size:1rem;">R$ ${d.valor_total}</span></div>
            <div class="det-row"><span class="det-row__label">Status</span><span class="det-row__value">${d.status}</span></div>
            ${d.chave_acesso ? `<div class="det-row"><span class="det-row__label">Chave de Acesso</span><span class="det-row__value" style="font-family:'DM Mono',monospace;font-size:.68rem;">${d.chave_acesso}</span></div>` : ''}
        </div>`;
        const pdfBtn = document.getElementById('nota-pdf-btn');
        const xmlBtn = document.getElementById('nota-xml-btn');
        pdfBtn.style.display = d.pdf_url ? 'inline-flex' : 'none';
        if (d.pdf_url) pdfBtn.href = d.pdf_url;
        xmlBtn.style.display = d.tem_xml ? 'inline-flex' : 'none';
        if (d.tem_xml) xmlBtn.href = d.xml_url;
        document.getElementById('nota-footer').style.display = 'flex';
    } catch { document.getElementById('nota-body').innerHTML = `<p style="color:#dc2626;padding:20px;">Erro ao carregar nota fiscal.</p>`; }
}

// ── Enviar Lembrete ────────────────────────────────────────────────────────────
async function enviarLembrete(id, canal, nomeCliente) {
    const canalLabel = canal === 'whatsapp' ? 'WhatsApp' : 'e-mail';
    if (window.Swal) {
        const c = await Swal.fire({ title: `Enviar lembrete por ${canalLabel}?`, html: `Será enviado para <b>${nomeCliente}</b>.`, icon: 'question', showCancelButton: true, confirmButtonText: `Enviar`, cancelButtonText: 'Cancelar', confirmButtonColor: canal === 'whatsapp' ? '#16a34a' : '#7c3aed' });
        if (!c.isConfirmed) return;
    } else if (!confirm(`Enviar lembrete por ${canalLabel} para ${nomeCliente}?`)) return;
    try {
        const r    = await fetch(`${rotaBase}/${id}/lembrete`, {
            method: 'POST',
            headers: { 'X-CSRF-TOKEN': csrfToken, 'Content-Type': 'application/json', 'Accept': 'application/json' },
            body: JSON.stringify({ canal }),
        });
        const json = await r.json();
        toast(json.mensagem, json.sucesso ? 'sucesso' : 'erro');
    } catch { toast('Erro ao enviar lembrete.', 'erro'); }
}
</script>
@endPushOnce
