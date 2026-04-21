@extends('layouts.app')
@section('title', 'Contas a Pagar')

@pushOnce('styles')
<style>
/* ── Filtros rápidos ─────────────────────────────────────────── */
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
.fp-btn:hover  { border-color: #e63946; color: #e63946; background: #fff5f5; }
.fp-btn.ativo  { border-color: #e63946; color: #e63946; background: #fff5f5; font-weight: 600; }
.fp-btn--danger { border-color: #fee2e2; color: #dc2626; background: #fef2f2; }
.fp-btn--danger.ativo { background: #dc2626; color: #fff; border-color: #dc2626; }

/* ── Cards de totais ─────────────────────────────────────────── */
.cp-totais { display: grid; grid-template-columns: repeat(3, 1fr); gap: 14px; margin-bottom: 18px; }
@media(max-width:640px){ .cp-totais { grid-template-columns: 1fr; } }
.cp-total-card {
    background: #fff;
    border: 1px solid #e5e7eb;
    border-radius: 12px;
    padding: 16px 20px;
}
.cp-total-card__label { font-size: .74rem; color: #9ca3af; font-weight: 600; text-transform: uppercase; letter-spacing: .04em; margin-bottom: 4px; }
.cp-total-card__valor { font-size: 1.45rem; font-weight: 800; }
.cp-total-card--aberto .cp-total-card__valor { color: #dc2626; }
.cp-total-card--pago   .cp-total-card__valor { color: #10b981; }
.cp-total-card--total  .cp-total-card__valor { color: #111827; }
.cp-total-card__sub { font-size: .72rem; color: #9ca3af; margin-top: 3px; }

/* ── Tabela / badges ─────────────────────────────────────────── */
.badge-aberto   { background: #fef2f2; color: #dc2626; border: 1px solid #fecaca; padding: 2px 8px; border-radius: 20px; font-size: .7rem; font-weight: 700; white-space: nowrap; }
.badge-pago     { background: #f0fdf4; color: #16a34a; border: 1px solid #bbf7d0; padding: 2px 8px; border-radius: 20px; font-size: .7rem; font-weight: 700; }
.badge-vencida  { background: #fff7ed; color: #c2410c; border: 1px solid #fed7aa; padding: 2px 8px; border-radius: 20px; font-size: .7rem; font-weight: 700; }

/* ── Botões de ação ──────────────────────────────────────────── */
.btn-cp { padding: 4px 9px; border-radius: 6px; border: 1px solid #e5e7eb; background: #fff; cursor: pointer; color: #6b7280; font-size: .75rem; display: inline-flex; align-items: center; gap: 4px; transition: all .12s; text-decoration: none; }
.btn-cp:hover { border-color: #2563eb; color: #2563eb; }
.btn-cp--green:hover  { border-color: #10b981; color: #10b981; }
.btn-cp--red:hover    { border-color: #dc2626; color: #dc2626; }
.btn-cp--orange:hover { border-color: #f59e0b; color: #f59e0b; }

/* ── Modal ───────────────────────────────────────────────────── */
.cp-overlay {
    position: fixed; inset: 0; background: rgba(0,0,0,.45);
    display: flex; align-items: center; justify-content: center;
    z-index: 1000; padding: 16px;
}
.cp-modal {
    background: #fff; border-radius: 16px;
    width: 100%; max-width: 520px;
    max-height: 90vh; overflow-y: auto;
    box-shadow: 0 25px 60px rgba(0,0,0,.18);
}
.cp-modal--wide { max-width: 740px; }
.cp-modal__head {
    display: flex; align-items: center; justify-content: space-between;
    padding: 18px 22px 0;
}
.cp-modal__titulo { font-size: 1rem; font-weight: 700; color: #111827; }
.cp-modal__body  { padding: 18px 22px 22px; }
.cp-modal__close {
    background: none; border: none; cursor: pointer;
    color: #9ca3af; padding: 4px; border-radius: 6px;
    display: flex; align-items: center; transition: color .12s;
}
.cp-modal__close:hover { color: #374151; }
.cp-modal__footer {
    display: flex; gap: 8px; justify-content: flex-end;
    padding: 14px 22px; border-top: 1px solid #f1f5f9;
}

/* ── Nota fiscal popup ───────────────────────────────────────── */
.nf-row { display: flex; gap: 6px; padding: 7px 0; border-bottom: 1px solid #f1f5f9; font-size: .83rem; }
.nf-row:last-child { border-bottom: none; }
.nf-row__label { color: #6b7280; min-width: 140px; flex-shrink: 0; }
.nf-row__value { font-weight: 500; color: #111827; word-break: break-all; }
.nf-tabela { width: 100%; border-collapse: collapse; font-size: .78rem; margin-top: 10px; }
.nf-tabela th { background: #f8fafc; padding: 6px 8px; text-align: left; color: #6b7280; font-weight: 600; border-bottom: 1px solid #e5e7eb; }
.nf-tabela td { padding: 6px 8px; border-bottom: 1px solid #f1f5f9; color: #374151; }
</style>
@endPushOnce

@section('content')

<div class="page-header">
    <div>
        <h1 class="page-title">Contas a Pagar</h1>
        <p class="page-subtitle">{{ $contas->total() }} conta(s) encontrada(s)</p>
    </div>
    <div>
        <button class="btn btn--primary" onclick="abrirNovaConta()">
            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" style="vertical-align:-2px;margin-right:5px;"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg>
            Nova Conta
        </button>
    </div>
</div>

{{-- Cards de totais --}}
<div class="cp-totais">
    <div class="cp-total-card cp-total-card--aberto">
        <div class="cp-total-card__label">Em Aberto</div>
        <div class="cp-total-card__valor">R$ {{ number_format($totais['aberto'], 2, ',', '.') }}</div>
        <div class="cp-total-card__sub">a pagar</div>
    </div>
    <div class="cp-total-card cp-total-card--pago">
        <div class="cp-total-card__label">Pagas</div>
        <div class="cp-total-card__valor">R$ {{ number_format($totais['pago'], 2, ',', '.') }}</div>
        <div class="cp-total-card__sub">quitadas</div>
    </div>
    <div class="cp-total-card cp-total-card--total">
        <div class="cp-total-card__label">Total</div>
        <div class="cp-total-card__valor">R$ {{ number_format($totais['total'], 2, ',', '.') }}</div>
        <div class="cp-total-card__sub">no período filtrado</div>
    </div>
</div>

{{-- Filtros --}}
<div class="card" style="margin-bottom:18px;">
    <div class="card__body" style="padding:14px 18px;">
        <form method="GET" id="form-filtro">

            {{-- Filtros rápidos por período --}}
            <div style="display:flex;gap:5px;flex-wrap:wrap;margin-bottom:12px;align-items:center;">
                <span style="font-size:.74rem;color:#9ca3af;font-weight:600;text-transform:uppercase;letter-spacing:.04em;margin-right:4px;">Período</span>
                @php
                    $filtroAtual = request('filtro','');
                    $statusAtual = request('status','aberto');
                    $baseParams  = request()->except(['filtro','page']);
                @endphp
                <a href="{{ route('financeiro.pagar', array_merge($baseParams, ['filtro'=>''])) }}"
                   class="fp-btn {{ $filtroAtual === '' ? 'ativo' : '' }}">Todas</a>
                <a href="{{ route('financeiro.pagar', array_merge($baseParams, ['filtro'=>'hoje'])) }}"
                   class="fp-btn {{ $filtroAtual === 'hoje' ? 'ativo' : '' }}">Hoje</a>
                <a href="{{ route('financeiro.pagar', array_merge($baseParams, ['filtro'=>'amanha'])) }}"
                   class="fp-btn {{ $filtroAtual === 'amanha' ? 'ativo' : '' }}">Amanhã</a>
                <a href="{{ route('financeiro.pagar', array_merge($baseParams, ['filtro'=>'semana'])) }}"
                   class="fp-btn {{ $filtroAtual === 'semana' ? 'ativo' : '' }}">Esta semana</a>
                <a href="{{ route('financeiro.pagar', array_merge($baseParams, ['filtro'=>'mes'])) }}"
                   class="fp-btn {{ $filtroAtual === 'mes' ? 'ativo' : '' }}">Este mês</a>
                <a href="{{ route('financeiro.pagar', array_merge($baseParams, ['filtro'=>'ano'])) }}"
                   class="fp-btn {{ $filtroAtual === 'ano' ? 'ativo' : '' }}">Este ano</a>
                <a href="{{ route('financeiro.pagar', array_merge($baseParams, ['filtro'=>'vencidas'])) }}"
                   class="fp-btn fp-btn--danger {{ $filtroAtual === 'vencidas' ? 'ativo' : '' }}">
                    <svg width="11" height="11" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/></svg>
                    Vencidas
                </a>
            </div>

            <div style="height:1px;background:#f1f5f9;margin-bottom:12px;"></div>

            {{-- Filtros secundários --}}
            <div style="display:flex;gap:8px;flex-wrap:wrap;align-items:flex-end;">

                {{-- Status --}}
                <div class="form-group" style="min-width:130px;margin:0;">
                    <label class="form-label" style="font-size:.74rem;">Status</label>
                    <select name="status" class="form-control" style="height:34px;">
                        <option value="todas"  {{ request('status') === 'todas'  ? 'selected' : '' }}>Todas</option>
                        <option value="aberto" {{ request('status','aberto') === 'aberto' ? 'selected' : '' }}>Em Aberto</option>
                        <option value="pago"   {{ request('status') === 'pago'   ? 'selected' : '' }}>Pagas</option>
                    </select>
                </div>

                {{-- Por Fornecedor --}}
                <div class="form-group" style="flex:2;min-width:200px;margin:0;">
                    <label class="form-label" style="font-size:.74rem;">Fornecedor</label>
                    <select name="fornecedor_id" class="form-control" style="height:34px;">
                        <option value="">Todos os fornecedores</option>
                        @foreach($fornecedores as $f)
                        <option value="{{ $f->id }}" {{ request('fornecedor_id') == $f->id ? 'selected' : '' }}>
                            {{ $f->razao_social }}
                        </option>
                        @endforeach
                    </select>
                </div>

                {{-- Por período manual --}}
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

                {{-- Filtro + Limpar --}}
                <div style="display:flex;gap:6px;align-items:flex-end;">
                    @if(request('filtro'))
                        <input type="hidden" name="filtro" value="{{ request('filtro') }}">
                    @endif
                    <button type="submit" class="btn btn--primary btn--sm">Filtrar</button>
                    <a href="{{ route('financeiro.pagar') }}" class="btn btn--secondary btn--sm">Limpar</a>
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
                    <th>Nº Nota</th>
                    <th>Fornecedor</th>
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
                @php
                    $vencida = $conta->estaVencido();
                @endphp
                <tr style="{{ $vencida ? 'background:#fffbfb;' : '' }}">

                    {{-- Nº Nota --}}
                    <td>
                        @if($conta->origem === 'compra' && $conta->origem_id)
                            @php $nf = $conta->descricao; @endphp
                            <div style="font-family:'DM Mono',monospace;font-size:.82rem;font-weight:700;color:#111827;">
                                {{ \Illuminate\Support\Str::contains($conta->descricao, 'NF') ? $conta->descricao : ($conta->descricao ?? '—') }}
                            </div>
                            <div style="font-size:.7rem;color:#9ca3af;">Compra #{{ $conta->origem_id }}</div>
                        @else
                            <div style="font-size:.82rem;color:#374151;">
                                {{ $conta->descricao ?? '—' }}
                                @if($conta->numero_nota)
                                    <span style="font-size:.7rem;color:#6b7280;font-family:'DM Mono',monospace;margin-left:4px;">{{ $conta->numero_nota }}</span>
                                @endif
                            </div>
                            <div style="font-size:.7rem;color:#d1d5db;display:flex;gap:4px;align-items:center;">
                                manual
                                @if($conta->recorrente)
                                    <span style="background:#eff6ff;color:#2563eb;border:1px solid #bfdbfe;padding:1px 6px;border-radius:20px;font-size:.65rem;font-weight:700;">↻ Recorrente</span>
                                @endif
                            </div>
                        @endif
                    </td>

                    {{-- Fornecedor --}}
                    <td>
                        @if($conta->fornecedor)
                            <div style="font-weight:500;font-size:.85rem;">{{ $conta->fornecedor->razao_social }}</div>
                            @if($conta->fornecedor->cnpj)
                                <div style="font-size:.7rem;color:#9ca3af;font-family:'DM Mono',monospace;">{{ $conta->fornecedor->cnpj }}</div>
                            @endif
                        @else
                            <span style="color:#d1d5db;">—</span>
                        @endif
                    </td>

                    {{-- Emissão --}}
                    <td style="font-size:.83rem;color:#6b7280;white-space:nowrap;">
                        {{ $conta->data_emissao?->format('d/m/Y') ?? '—' }}
                    </td>

                    {{-- Vencimento --}}
                    <td style="white-space:nowrap;">
                        <span style="font-size:.83rem;font-weight:{{ $vencida ? '700' : '400' }};color:{{ $vencida ? '#dc2626' : '#374151' }};">
                            {{ $conta->data_vencimento?->format('d/m/Y') ?? '—' }}
                        </span>
                        @if($vencida)
                            <div style="font-size:.68rem;color:#dc2626;font-weight:600;">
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
                                Pago em {{ $conta->data_pagamento->format('d/m/Y') }}
                            </div>
                        @endif
                    </td>

                    {{-- Status --}}
                    <td style="text-align:center;">
                        @if($conta->status === 'pago')
                            <span class="badge-pago">Pago</span>
                        @elseif($vencida)
                            <span class="badge-vencida">Vencida</span>
                        @else
                            <span class="badge-aberto">Em aberto</span>
                        @endif
                    </td>

                    {{-- Ações --}}
                    <td style="text-align:center;">
                        <div style="display:flex;gap:4px;justify-content:center;">

                            @if($conta->status === 'aberto')
                            <button class="btn-cp btn-cp--green"
                                    onclick="abrirBaixa({{ $conta->id }}, '{{ addslashes($conta->fornecedor?->razao_social ?? $conta->descricao) }}', 'R$ {{ number_format($conta->valor, 2, ',', '.') }}', '{{ $conta->data_vencimento?->format('Y-m-d') }}')"
                                    title="Dar baixa">
                                <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><polyline points="20 6 9 17 4 12"/></svg>
                                Baixa
                            </button>
                            @else
                            <button class="btn-cp btn-cp--orange"
                                    onclick="desfazerBaixa({{ $conta->id }}, '{{ addslashes($conta->fornecedor?->razao_social ?? $conta->descricao) }}')"
                                    title="Desfazer baixa">
                                <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M3 12a9 9 0 109-9 9.75 9.75 0 00-6.74 2.74L3 8"/><path d="M3 3v5h5"/></svg>
                                Desfazer
                            </button>
                            @endif

                            @if($conta->origem === 'compra' && $conta->origem_id)
                            <button class="btn-cp"
                                    onclick="verNota({{ $conta->id }})"
                                    title="Visualizar nota fiscal">
                                <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M14 2H6a2 2 0 00-2 2v16a2 2 0 002 2h12a2 2 0 002-2V8z"/><polyline points="14 2 14 8 20 8"/><line x1="16" y1="13" x2="8" y2="13"/><line x1="16" y1="17" x2="8" y2="17"/></svg>
                                Ver NF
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
                        <div style="font-size:.9rem;margin-bottom:4px;">Nenhuma conta a pagar encontrada</div>
                        <div style="font-size:.78rem;color:#d1d5db;">Ajuste os filtros ou aguarde o lançamento de compras.</div>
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

            @foreach($contas->getUrlRange(max(1, $contas->currentPage()-2), min($contas->lastPage(), $contas->currentPage()+2)) as $page => $url)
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
{{-- Modal: Nova Conta a Pagar                                  --}}
{{-- ═══════════════════════════════════════════════════════════ --}}
<div id="modal-nova-conta" class="cp-overlay" style="display:none;" onclick="fecharModal('modal-nova-conta',event)">
    <div class="cp-modal cp-modal--wide" onclick="event.stopPropagation()" style="max-width:640px;">
        <div class="cp-modal__head">
            <div class="cp-modal__titulo">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" style="vertical-align:-3px;margin-right:6px;"><rect x="1" y="4" width="22" height="16" rx="2"/><line x1="1" y1="10" x2="23" y2="10"/></svg>
                Nova Conta a Pagar
            </div>
            <button class="cp-modal__close" onclick="fecharModal('modal-nova-conta')">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
            </button>
        </div>
        <div class="cp-modal__body">
            <form id="form-nova-conta">
                @csrf

                {{-- Linha 1: Descrição --}}
                <div class="form-group">
                    <label class="form-label">Descrição / Conta <span style="color:#e63946;">*</span></label>
                    <input type="text" name="descricao" id="nc-descricao" class="form-control"
                           placeholder="Ex: Aluguel, Energia Elétrica, Prestação de Serviço..."
                           maxlength="200" required>
                </div>

                {{-- Linha 2: Fornecedor | Empresa --}}
                <div style="display:grid;grid-template-columns:1fr 1fr;gap:12px;">
                    <div class="form-group">
                        <label class="form-label">Fornecedor</label>
                        <select name="fornecedor_id" id="nc-fornecedor" class="form-control select2-fornecedor">
                            <option value="">— selecione —</option>
                            @foreach($fornecedores as $f)
                            <option value="{{ $f->id }}">{{ $f->razao_social }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Empresa</label>
                        <select name="empresa_vinculada_id" id="nc-empresa" class="form-control">
                            <option value="">— selecione —</option>
                            @foreach($empresas as $e)
                            <option value="{{ $e->id }}">{{ $e->nome_fantasia ?: $e->razao_social }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>

                {{-- Linha 3: Plano de Contas | Conta Bancária --}}
                <div style="display:grid;grid-template-columns:1fr 1fr;gap:12px;">
                    <div class="form-group">
                        <label class="form-label">Plano de Contas</label>
                        <select name="plano_conta_id" class="form-control">
                            <option value="">— selecione —</option>
                            @foreach($planos as $pl)
                            <option value="{{ $pl->id }}">{{ $pl->nome }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Conta Bancária</label>
                        <select name="conta_bancaria_id" class="form-control">
                            <option value="">— selecione —</option>
                            @foreach($contasBanc as $cb)
                            <option value="{{ $cb->id }}">{{ $cb->titulo }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>

                {{-- Linha 4: Valor | Vencimento | Nº Nota --}}
                <div style="display:grid;grid-template-columns:1fr 1fr 1fr;gap:12px;">
                    <div class="form-group">
                        <label class="form-label">Valor Total <span style="color:#e63946;">*</span></label>
                        <input type="number" name="valor" id="nc-valor" class="form-control"
                               step="0.01" min="0.01" placeholder="0,00" required>
                    </div>
                    <div class="form-group">
                        <label class="form-label">1º Vencimento <span style="color:#e63946;">*</span></label>
                        <input type="date" name="data_vencimento" id="nc-vencimento" class="form-control" required>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Nº Nota / Recibo</label>
                        <input type="text" name="numero_nota" class="form-control"
                               placeholder="NF-0001" maxlength="100">
                    </div>
                </div>

                {{-- Linha 5: Forma de Pagamento | Parcelas --}}
                <div style="display:grid;grid-template-columns:1fr 1fr;gap:12px;" id="nc-row-parcelas">
                    <div class="form-group">
                        <label class="form-label">Forma de Pagamento</label>
                        <select name="forma_pagamento_id" class="form-control">
                            <option value="">— selecione —</option>
                            @foreach($formasPag as $fp)
                            <option value="{{ $fp->id }}">{{ $fp->nome }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="form-group" id="nc-grupo-parcelas">
                        <label class="form-label">Parcelas</label>
                        <select name="total_parcelas" id="nc-parcelas" class="form-control">
                            @for($p = 1; $p <= 48; $p++)
                            <option value="{{ $p }}">{{ $p }}x</option>
                            @endfor
                        </select>
                    </div>
                </div>

                {{-- Linha 6: Observações --}}
                <div class="form-group">
                    <label class="form-label">Observações</label>
                    <textarea name="observacoes" class="form-control" rows="2"
                              placeholder="Informações adicionais..." maxlength="500"></textarea>
                </div>

                {{-- Linha 7: Recorrência --}}
                <div style="background:#f8fafc;border:1px solid #e5e7eb;border-radius:10px;padding:14px 16px;margin-top:4px;">
                    <label style="display:flex;align-items:center;gap:10px;cursor:pointer;margin:0;">
                        <input type="checkbox" name="recorrente" id="nc-recorrente" value="1"
                               onchange="toggleRecorrente(this.checked)"
                               style="width:16px;height:16px;accent-color:#e63946;cursor:pointer;">
                        <span style="font-size:.88rem;font-weight:600;color:#374151;">Conta Recorrente (mensal)</span>
                    </label>
                    <p id="nc-recorrente-hint" style="display:none;margin:8px 0 0 26px;font-size:.78rem;color:#6b7280;line-height:1.5;">
                        O sistema gerará automaticamente esta conta todo mês, mantendo o mesmo dia de vencimento.
                        As parcelas são desativadas — cada mês terá sua própria entrada em aberto.
                    </p>
                </div>

            </form>
        </div>
        <div class="cp-modal__footer">
            <button class="btn btn--secondary btn--sm" onclick="fecharModal('modal-nova-conta')">Cancelar</button>
            <button class="btn btn--primary btn--sm" onclick="salvarNovaConta()">
                <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><polyline points="20 6 9 17 4 12"/></svg>
                Lançar Conta
            </button>
        </div>
    </div>
</div>

{{-- ═══════════════════════════════════════════════════════════ --}}
{{-- Modal: Dar Baixa                                           --}}
{{-- ═══════════════════════════════════════════════════════════ --}}
<div id="modal-baixa" class="cp-overlay" style="display:none;" onclick="fecharModal('modal-baixa',event)">
    <div class="cp-modal" onclick="event.stopPropagation()">
        <div class="cp-modal__head">
            <div class="cp-modal__titulo">Dar Baixa</div>
            <button class="cp-modal__close" onclick="fecharModal('modal-baixa')">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
            </button>
        </div>
        <div class="cp-modal__body">
            <div id="baixa-info" style="background:#f8fafc;border-radius:10px;padding:12px 14px;margin-bottom:16px;font-size:.83rem;">
                <div id="baixa-desc" style="font-weight:600;color:#111827;margin-bottom:2px;"></div>
                <div style="display:flex;gap:16px;color:#6b7280;margin-top:4px;">
                    <span>Valor: <strong id="baixa-valor" style="color:#dc2626;"></strong></span>
                    <span>Vence: <strong id="baixa-vence" style="color:#374151;"></strong></span>
                </div>
            </div>

            <form id="form-baixa">
                <input type="hidden" id="baixa-id" name="financeiro_id">
                @csrf

                <div class="form-group">
                    <label class="form-label">Data do Pagamento <span style="color:#e63946;">*</span></label>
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
                    <label class="form-label">Conta Bancária (debitada)</label>
                    <select name="conta_bancaria_id" class="form-control">
                        <option value="">— selecione —</option>
                        @foreach($contasBanc as $cb)
                        <option value="{{ $cb->id }}">{{ $cb->titulo }}</option>
                        @endforeach
                    </select>
                </div>
            </form>
        </div>
        <div class="cp-modal__footer">
            <button class="btn btn--secondary btn--sm" onclick="fecharModal('modal-baixa')">Cancelar</button>
            <button class="btn btn--primary btn--sm" onclick="confirmarBaixa()">
                <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><polyline points="20 6 9 17 4 12"/></svg>
                Confirmar Baixa
            </button>
        </div>
    </div>
</div>

{{-- ═══════════════════════════════════════════════════════════ --}}
{{-- Modal: Visualizar Nota Fiscal                              --}}
{{-- ═══════════════════════════════════════════════════════════ --}}
<div id="modal-nota" class="cp-overlay" style="display:none;" onclick="fecharModal('modal-nota',event)">
    <div class="cp-modal cp-modal--wide" onclick="event.stopPropagation()">
        <div class="cp-modal__head">
            <div class="cp-modal__titulo">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" style="vertical-align:-3px;margin-right:6px;"><path d="M14 2H6a2 2 0 00-2 2v16a2 2 0 002 2h12a2 2 0 002-2V8z"/><polyline points="14 2 14 8 20 8"/></svg>
                Nota Fiscal de Compra
            </div>
            <button class="cp-modal__close" onclick="fecharModal('modal-nota')">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
            </button>
        </div>
        <div class="cp-modal__body" id="nota-body">
            <div style="text-align:center;padding:32px;color:#9ca3af;">
                <svg width="32" height="32" viewBox="0 0 24 24" fill="none" stroke="#d1d5db" stroke-width="1.5" style="margin:0 auto 10px;display:block;"><circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/></svg>
                Carregando...
            </div>
        </div>
        <div class="cp-modal__footer" id="nota-footer" style="display:none;">
            <button class="btn btn--secondary btn--sm" onclick="fecharModal('modal-nota')">Fechar</button>
            <a id="nota-pdf-btn" href="#" target="_blank" class="btn btn--primary btn--sm" style="display:none;">
                <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 15v4a2 2 0 01-2 2H5a2 2 0 01-2-2v-4"/><polyline points="7 10 12 15 17 10"/><line x1="12" y1="15" x2="12" y2="3"/></svg>
                Baixar PDF
            </a>
        </div>
    </div>
</div>

@endsection

@pushOnce('scripts')
<script>
const rotaBaixa    = '{{ rtrim(route("financeiro.pagar", []), "/") }}';
const rotaNota     = '{{ rtrim(route("financeiro.pagar", []), "/") }}';
const csrfToken    = document.querySelector('meta[name="csrf-token"]')?.content ?? '';

// ── Select2: Fornecedor ────────────────────────────────────────────────────────
$(document).ready(function () {
    $('#nc-fornecedor').select2({
        placeholder: '— selecione —',
        allowClear: true,
        dropdownParent: $('#modal-nova-conta'),
        width: '100%',
        language: { noResults: () => 'Nenhum fornecedor encontrado' },
    });
});

// ── Utilitários ────────────────────────────────────────────────────────────────
function fecharModal(id, e) {
    if (e && e.target !== document.getElementById(id)) return;
    document.getElementById(id).style.display = 'none';
}
document.addEventListener('keydown', e => {
    if (e.key === 'Escape') {
        document.querySelectorAll('.cp-overlay').forEach(m => m.style.display = 'none');
    }
});

function toast(msg, tipo) {
    if (window.Swal) {
        Swal.fire({ icon: tipo === 'erro' ? 'error' : 'success', title: msg, timer: 2800, showConfirmButton: false, toast: true, position: 'top-end' });
    } else {
        alert(msg);
    }
}

// ── Nova Conta a Pagar ─────────────────────────────────────────────────────────
function abrirNovaConta() {
    document.getElementById('form-nova-conta').reset();
    $('#nc-fornecedor').val(null).trigger('change');
    document.getElementById('nc-vencimento').value = new Date().toISOString().split('T')[0];
    document.getElementById('nc-recorrente-hint').style.display = 'none';
    document.getElementById('nc-grupo-parcelas').style.opacity = '1';
    document.getElementById('nc-parcelas').disabled = false;
    document.getElementById('modal-nova-conta').style.display = 'flex';
    setTimeout(() => document.getElementById('nc-descricao').focus(), 80);
}

function toggleRecorrente(checked) {
    const grp = document.getElementById('nc-grupo-parcelas');
    const sel = document.getElementById('nc-parcelas');
    const hint = document.getElementById('nc-recorrente-hint');
    grp.style.opacity  = checked ? '.4' : '1';
    sel.disabled       = checked;
    if (checked) sel.value = '1';
    hint.style.display = checked ? 'block' : 'none';
}

async function salvarNovaConta() {
    const form = document.getElementById('form-nova-conta');
    const data = new FormData(form);

    // Checkbox desmarcado não aparece no FormData
    if (!data.get('recorrente')) data.set('recorrente', '0');

    // Select desabilitado (quando recorrente) não é incluído pelo FormData
    if (!data.get('total_parcelas')) data.set('total_parcelas', '1');

    const btn = event.currentTarget;
    btn.disabled = true;
    const orig = btn.innerHTML;
    btn.textContent = 'Salvando...';

    try {
        const r = await fetch('{{ route("financeiro.pagar.store") }}', {
            method: 'POST',
            headers: { 'X-CSRF-TOKEN': csrfToken, 'Accept': 'application/json' },
            body: data,
        });
        const json = await r.json();
        if (json.sucesso) {
            fecharModal('modal-nova-conta');
            toast(json.mensagem, 'sucesso');
            setTimeout(() => location.reload(), 1400);
        } else {
            // Laravel retorna `errors` (inglês) em erros de validação; o sistema usa `erros` (português)
            const mapa = json.erros ?? json.errors;
            const msg  = mapa
                ? Object.values(mapa).flat().join('\n')
                : (json.mensagem ?? json.message ?? 'Erro ao salvar.');
            toast(msg, 'erro');
        }
    } catch {
        toast('Erro de comunicação.', 'erro');
    } finally {
        btn.disabled = false;
        btn.innerHTML = orig;
    }
}

// ── Dar Baixa ──────────────────────────────────────────────────────────────────
function abrirBaixa(id, desc, valor, vence) {
    document.getElementById('baixa-id').value = id;
    document.getElementById('baixa-desc').textContent = desc;
    document.getElementById('baixa-valor').textContent = valor;
    document.getElementById('baixa-vence').textContent = vence ? new Date(vence + 'T12:00:00').toLocaleDateString('pt-BR') : '—';
    document.getElementById('baixa-data').value = new Date().toISOString().split('T')[0];
    document.getElementById('modal-baixa').style.display = 'flex';
}

async function confirmarBaixa() {
    const id   = document.getElementById('baixa-id').value;
    const form = document.getElementById('form-baixa');
    const data = new FormData(form);

    const btn = event.currentTarget;
    btn.disabled = true;
    btn.textContent = 'Salvando...';

    try {
        const r = await fetch(`${rotaBaixa}/${id}/baixa`, {
            method: 'POST',
            headers: { 'X-CSRF-TOKEN': csrfToken, 'Accept': 'application/json' },
            body: data,
        });
        const json = await r.json();
        if (json.sucesso) {
            fecharModal('modal-baixa');
            toast(json.mensagem, 'sucesso');
            setTimeout(() => location.reload(), 1200);
        } else {
            toast(json.mensagem || 'Erro ao dar baixa.', 'erro');
        }
    } catch {
        toast('Erro de comunicação.', 'erro');
    } finally {
        btn.disabled = false;
        btn.textContent = 'Confirmar Baixa';
    }
}

// ── Desfazer Baixa ─────────────────────────────────────────────────────────────
async function desfazerBaixa(id, desc) {
    if (window.Swal) {
        const conf = await Swal.fire({
            title: 'Desfazer baixa?',
            html: `<b>${desc}</b><br><small style="color:#6b7280;">A conta voltará ao status <b>Em Aberto</b>.</small>`,
            icon: 'warning',
            showCancelButton: true,
            confirmButtonText: 'Sim, desfazer',
            cancelButtonText: 'Cancelar',
            confirmButtonColor: '#dc2626',
        });
        if (!conf.isConfirmed) return;
    } else if (!confirm(`Desfazer baixa de "${desc}"?`)) return;

    try {
        const r = await fetch(`${rotaBaixa}/${id}/desfazer`, {
            method: 'POST',
            headers: { 'X-CSRF-TOKEN': csrfToken, 'Accept': 'application/json' },
        });
        const json = await r.json();
        if (json.sucesso) {
            toast(json.mensagem, 'sucesso');
            setTimeout(() => location.reload(), 1200);
        } else {
            toast(json.mensagem || 'Erro ao desfazer baixa.', 'erro');
        }
    } catch {
        toast('Erro de comunicação.', 'erro');
    }
}

// ── Visualizar Nota Fiscal ─────────────────────────────────────────────────────
async function verNota(id) {
    document.getElementById('nota-body').innerHTML = `
        <div style="text-align:center;padding:32px;color:#9ca3af;">
            <svg width="32" height="32" viewBox="0 0 24 24" fill="none" stroke="#d1d5db" stroke-width="1.5" style="margin:0 auto 10px;display:block;"><circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/></svg>
            Carregando nota fiscal...
        </div>`;
    document.getElementById('nota-footer').style.display = 'none';
    document.getElementById('modal-nota').style.display = 'flex';

    try {
        const r    = await fetch(`${rotaNota}/${id}/nota`, { headers: { 'Accept': 'application/json' } });
        const json = await r.json();

        if (!json.sucesso) {
            document.getElementById('nota-body').innerHTML = `<p style="color:#dc2626;padding:20px;">${json.mensagem}</p>`;
            return;
        }

        const d = json.dados;
        let itensHtml = '';
        if (d.itens && d.itens.length) {
            itensHtml = `
            <div style="margin-top:16px;">
                <div style="font-size:.78rem;font-weight:700;color:#6b7280;text-transform:uppercase;letter-spacing:.05em;margin-bottom:6px;">Itens da Nota</div>
                <table class="nf-tabela">
                    <thead><tr><th>Descrição</th><th style="text-align:right;">Qtd</th><th style="text-align:right;">Unit.</th><th style="text-align:right;">Subtotal</th></tr></thead>
                    <tbody>
                        ${d.itens.map(i => `<tr>
                            <td>${i.descricao ?? '—'}</td>
                            <td style="text-align:right;font-family:'DM Mono',monospace;">${i.quantidade} ${i.unidade ?? ''}</td>
                            <td style="text-align:right;font-family:'DM Mono',monospace;">R$ ${i.preco_unitario}</td>
                            <td style="text-align:right;font-family:'DM Mono',monospace;font-weight:700;">R$ ${i.subtotal}</td>
                        </tr>`).join('')}
                    </tbody>
                </table>
            </div>`;
        }

        let faturasHtml = '';
        if (d.faturas && d.faturas.length) {
            faturasHtml = `
            <div style="margin-top:14px;">
                <div style="font-size:.78rem;font-weight:700;color:#6b7280;text-transform:uppercase;letter-spacing:.05em;margin-bottom:6px;">Faturas / Parcelas</div>
                <table class="nf-tabela">
                    <thead><tr><th>#</th><th>Vencimento</th><th style="text-align:right;">Valor</th><th>Status</th></tr></thead>
                    <tbody>
                        ${d.faturas.map(f => `<tr>
                            <td style="font-family:'DM Mono',monospace;">${f.numero}</td>
                            <td>${f.vencimento}</td>
                            <td style="text-align:right;font-family:'DM Mono',monospace;">R$ ${f.valor}</td>
                            <td>${f.status}</td>
                        </tr>`).join('')}
                    </tbody>
                </table>
            </div>`;
        }

        document.getElementById('nota-body').innerHTML = `
            <div>
                <div class="nf-row"><span class="nf-row__label">Fornecedor</span><span class="nf-row__value">${d.fornecedor?.razao_social ?? '—'}</span></div>
                <div class="nf-row"><span class="nf-row__label">CNPJ</span><span class="nf-row__value" style="font-family:'DM Mono',monospace;">${d.fornecedor?.cnpj ?? '—'}</span></div>
                <div class="nf-row"><span class="nf-row__label">Nº NF / Série</span><span class="nf-row__value">${d.numero_nf ?? '—'} / ${d.serie_nf ?? '—'}</span></div>
                <div class="nf-row"><span class="nf-row__label">Data Emissão</span><span class="nf-row__value">${d.data_emissao ?? '—'}</span></div>
                <div class="nf-row"><span class="nf-row__label">Data Entrada</span><span class="nf-row__value">${d.data_entrada ?? '—'}</span></div>
                <div class="nf-row"><span class="nf-row__label">Valor Total</span><span class="nf-row__value" style="font-weight:800;color:#111827;font-size:1rem;">R$ ${d.valor_total}</span></div>
                <div class="nf-row"><span class="nf-row__label">Frete</span><span class="nf-row__value">R$ ${d.valor_frete}</span></div>
                <div class="nf-row"><span class="nf-row__label">Desconto</span><span class="nf-row__value">R$ ${d.valor_desconto}</span></div>
                ${d.chave_acesso ? `<div class="nf-row"><span class="nf-row__label">Chave de Acesso</span><span class="nf-row__value" style="font-family:'DM Mono',monospace;font-size:.7rem;">${d.chave_acesso}</span></div>` : ''}
                ${itensHtml}
                ${faturasHtml}
            </div>`;

        // Botão PDF
        const pdfBtn = document.getElementById('nota-pdf-btn');
        if (d.pdf_url) {
            pdfBtn.href = d.pdf_url;
            pdfBtn.style.display = 'inline-flex';
        } else {
            pdfBtn.style.display = 'none';
        }
        document.getElementById('nota-footer').style.display = 'flex';

    } catch (err) {
        document.getElementById('nota-body').innerHTML = `<p style="color:#dc2626;padding:20px;">Erro ao carregar nota fiscal.</p>`;
    }
}
</script>
@endPushOnce
