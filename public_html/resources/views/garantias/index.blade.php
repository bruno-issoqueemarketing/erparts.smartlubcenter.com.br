@extends('layouts.app')
@section('title', 'Garantias')

@pushOnce('styles')
<style>
.badge-status{display:inline-flex;align-items:center;gap:5px;padding:3px 10px;border-radius:20px;font-size:12px;font-weight:600;white-space:nowrap;}
.badge-status::before{content:'';width:7px;height:7px;border-radius:50%;background:currentColor;opacity:.7;}
.status-aberta     {background:#fef3c7;color:#92400e;}
.status-em_analise {background:#dbeafe;color:#1e40af;}
.status-aprovada   {background:#d1fae5;color:#065f46;}
.status-reprovada  {background:#fee2e2;color:#991b1b;}
.status-resolvida  {background:#f3f4f6;color:#374151;}
.status-cancelada  {background:#f9fafb;color:#9ca3af;}
.counter-card{background:#fff;border:1px solid #e5e7eb;border-radius:10px;padding:14px 18px;display:flex;align-items:center;gap:12px;}
.counter-card__dot{width:12px;height:12px;border-radius:50%;flex-shrink:0;}
.counter-card__num{font-size:22px;font-weight:700;line-height:1;}
.counter-card__lbl{font-size:11px;color:#6b7280;margin-top:2px;}
</style>
@endPushOnce

@section('content')

<div class="page-header">
    <div>
        <h1 class="page-title">Garantias</h1>
        <p class="page-subtitle">{{ $garantias->total() }} garantia(s) registrada(s)</p>
    </div>
    <a href="{{ route('garantias.create') }}" class="btn btn--primary">
        <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><path d="M12 5v14M5 12h14"/></svg>
        Nova Garantia
    </a>
</div>

{{-- Contadores por status --}}
@php
$statusInfo = [
    'aberta'      => ['cor' => '#f59e0b', 'label' => 'Aberta'],
    'em_analise'  => ['cor' => '#3b82f6', 'label' => 'Em Análise'],
    'aprovada'    => ['cor' => '#10b981', 'label' => 'Aprovada'],
    'reprovada'   => ['cor' => '#ef4444', 'label' => 'Reprovada'],
    'resolvida'   => ['cor' => '#6b7280', 'label' => 'Resolvida'],
    'cancelada'   => ['cor' => '#d1d5db', 'label' => 'Cancelada'],
];
@endphp
<div style="display:flex;gap:10px;flex-wrap:wrap;margin-bottom:20px;">
    @foreach($statusInfo as $st => $info)
    <div class="counter-card">
        <div class="counter-card__dot" style="background:{{ $info['cor'] }};"></div>
        <div>
            <div class="counter-card__num">{{ $totaisPorStatus[$st] ?? 0 }}</div>
            <div class="counter-card__lbl">{{ $info['label'] }}</div>
        </div>
    </div>
    @endforeach
</div>

{{-- Filtros --}}
<div class="card" style="margin-bottom:20px;">
    <div class="card__body" style="padding:16px 20px;">
        <form method="GET" style="display:flex;gap:10px;flex-wrap:wrap;align-items:flex-end;">
            <div class="form-group" style="flex:2;min-width:200px;margin:0;">
                <label class="form-label">Buscar</label>
                <input type="text" name="busca" class="form-control"
                       placeholder="Número, cliente, produto ou motivo..."
                       value="{{ request('busca') }}">
            </div>
            <div class="form-group" style="min-width:150px;margin:0;">
                <label class="form-label">Status</label>
                <select name="status" class="form-control">
                    <option value="">Todos</option>
                    @foreach(\App\Models\Garantia::STATUS_LABELS as $val => $lbl)
                        <option value="{{ $val }}" {{ request('status') === $val ? 'selected' : '' }}>{{ $lbl }}</option>
                    @endforeach
                </select>
            </div>
            <div class="form-group" style="min-width:130px;margin:0;">
                <label class="form-label">Tipo</label>
                <select name="tipo" class="form-control">
                    <option value="">Todos</option>
                    <option value="venda"  {{ request('tipo') === 'venda'  ? 'selected' : '' }}>Venda</option>
                    <option value="compra" {{ request('tipo') === 'compra' ? 'selected' : '' }}>Compra</option>
                </select>
            </div>
            <div style="display:flex;gap:6px;align-items:flex-end;">
                <button type="submit" class="btn btn--primary btn--sm">Filtrar</button>
                <a href="{{ route('garantias.index') }}" class="btn btn--secondary btn--sm">Limpar</a>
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
                    <th>Número</th>
                    <th>Tipo</th>
                    <th>Data</th>
                    <th>Cliente / Fornecedor</th>
                    <th>Produto</th>
                    <th>Status</th>
                    <th>Qtd</th>
                    <th>Valor</th>
                    <th></th>
                </tr>
            </thead>
            <tbody>
                @forelse($garantias as $g)
                <tr>
                    <td><strong>{{ $g->numero }}</strong></td>
                    <td>
                        @if($g->tipo === 'venda')
                            <span style="background:#dbeafe;color:#1e40af;padding:2px 8px;border-radius:10px;font-size:11px;font-weight:600;">Venda</span>
                        @else
                            <span style="background:#fef3c7;color:#92400e;padding:2px 8px;border-radius:10px;font-size:11px;font-weight:600;">Compra</span>
                        @endif
                    </td>
                    <td style="white-space:nowrap;">{{ $g->data_abertura?->format('d/m/Y') }}</td>
                    <td>
                        @if($g->cliente)
                            {{ $g->cliente->razao_social ?? $g->cliente->nome_completo }}
                        @elseif($g->fornecedor)
                            {{ $g->fornecedor->razao_social }}
                        @else
                            <span style="color:#9ca3af;">—</span>
                        @endif
                    </td>
                    <td>{{ $g->produto?->titulo ?? '—' }}</td>
                    <td>
                        <span class="badge-status status-{{ $g->status }}">{{ $g->status_label }}</span>
                    </td>
                    <td>{{ number_format($g->quantidade, 0, ',', '.') }}</td>
                    <td style="white-space:nowrap;">R$ {{ number_format($g->valor_produto, 2, ',', '.') }}</td>
                    <td>
                        <a href="{{ route('garantias.show', $g->id) }}" class="btn btn--secondary btn--sm">Ver</a>
                    </td>
                </tr>
                @empty
                <tr>
                    <td colspan="9" style="text-align:center;padding:40px;color:#9ca3af;">
                        Nenhuma garantia encontrada.
                    </td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @if($garantias->hasPages())
    <div class="card__body" style="padding:16px 20px;border-top:1px solid #f3f4f6;">
        {{ $garantias->links() }}
    </div>
    @endif
</div>

@endsection
