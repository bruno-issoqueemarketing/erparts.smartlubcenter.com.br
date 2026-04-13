@extends('layouts.app')
@section('title', 'OS ' . $ordemServico->numero)

@pushOnce('styles')
<style>
/* ── Layout ── */
.os-grid{display:grid;grid-template-columns:1fr 300px;gap:20px;align-items:start;}
@media(max-width:860px){.os-grid{grid-template-columns:1fr;}}

/* ── Cards ── */
.sc{background:#fff;border:1px solid #e5e7eb;border-radius:14px;overflow:hidden;margin-bottom:16px;}
.sc__head{padding:13px 18px;border-bottom:1px solid #f1f5f9;display:flex;align-items:center;justify-content:space-between;gap:10px;}
.sc__head h3{font-size:.82rem;font-weight:600;color:#374151;margin:0;}
.sc__body{padding:18px;}

/* ── Info grid ── */
.info-grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(150px,1fr));gap:14px;}
.info-item .lbl{font-size:.68rem;font-weight:600;color:#9ca3af;text-transform:uppercase;letter-spacing:.06em;display:block;margin-bottom:3px;}
.info-item .val{font-size:.85rem;color:#111827;font-weight:500;}

/* ── Tabela de itens ── */
.it{width:100%;border-collapse:collapse;}
.it th{font-size:.68rem;font-weight:600;color:#9ca3af;text-transform:uppercase;letter-spacing:.05em;padding:9px 14px;text-align:left;border-bottom:1px solid #f1f5f9;background:#fafafa;white-space:nowrap;}
.it td{padding:10px 14px;border-bottom:1px solid #f9fafb;font-size:.83rem;vertical-align:middle;}
.it tr:last-child td{border-bottom:none;}
.it tr:hover td{background:#fafafa;}
.it .num{text-align:right;font-variant-numeric:tabular-nums;}
.empty-itens{padding:28px;text-align:center;color:#d1d5db;font-size:.82rem;}

/* ── Totais ── */
.totais{background:#f9fafb;border-radius:10px;padding:14px 18px;}
.tot-row{display:flex;justify-content:space-between;align-items:center;padding:4px 0;font-size:.82rem;color:#6b7280;}
.tot-row.grand{font-size:1.05rem;font-weight:700;color:#e63946;padding-top:10px;margin-top:6px;border-top:2px solid #e5e7eb;}

/* ── Status badge ── */
.status-pill{display:inline-flex;align-items:center;gap:6px;padding:4px 12px;border-radius:20px;font-size:.78rem;font-weight:700;}

/* ── Side cards ── */
.side-row{display:flex;justify-content:space-between;align-items:flex-start;padding:8px 0;border-bottom:1px solid #f9fafb;font-size:.82rem;}
.side-row:last-child{border-bottom:none;}
.side-row .k{color:#9ca3af;}
.side-row .v{font-weight:500;color:#111827;text-align:right;max-width:160px;}

/* ── Assinatura ── */
.assin-img{border:1px solid #e5e7eb;border-radius:8px;background:#fafafa;max-width:100%;height:100px;object-fit:contain;padding:6px;}

/* ── Placa ── */
.placa{font-family:'DM Mono',monospace;font-size:.82rem;font-weight:700;background:#1e2535;color:#fff;padding:2px 8px;border-radius:5px;letter-spacing:.06em;}

/* ── Botões de ação ── */
.btn-wpp{color:#25d366;border-color:#25d366;}
.btn-wpp:hover{background:#25d366;color:#fff;}

/* ── Print ── */
@media print{
    .no-print{display:none!important;}
    body{background:#fff;}
    .sc{box-shadow:none;border:1px solid #ddd;}
    .os-grid{grid-template-columns:1fr;}
}
</style>
@endPushOnce

@section('content')

{{-- ── Page header ── --}}
<div class="page-header no-print">
    <div style="display:flex;align-items:center;gap:12px;flex-wrap:wrap;">
        <a href="{{ route('os.index') }}" class="btn btn--secondary btn--sm">
            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="15 18 9 12 15 6"/></svg>
            Ordens de Serviço
        </a>
        <div>
            <h1 class="page-title" style="display:flex;align-items:center;gap:10px;flex-wrap:wrap;">
                OS {{ $ordemServico->numero }}
                <span class="status-pill"
                      style="background:{{ $ordemServico->statusOs?->cor ?? '#9ca3af' }}20;color:{{ $ordemServico->statusOs?->cor ?? '#9ca3af' }};border:1px solid {{ $ordemServico->statusOs?->cor ?? '#e5e7eb' }}40;">
                    <span style="width:7px;height:7px;border-radius:50%;background:{{ $ordemServico->statusOs?->cor ?? '#9ca3af' }};flex-shrink:0;"></span>
                    {{ $ordemServico->statusOs?->nome ?? '—' }}
                </span>
                @if($ordemServico->assinado_em)
                    <span style="font-size:.72rem;background:rgba(16,185,129,.1);color:#065f46;padding:3px 10px;border-radius:20px;font-weight:600;">✅ Assinada</span>
                @endif
            </h1>
            <p class="page-subtitle">Aberta em {{ $ordemServico->created_at->format('d/m/Y \à\s H:i') }}</p>
        </div>
    </div>
    <div style="display:flex;gap:8px;flex-wrap:wrap;">
        <button class="btn btn--secondary btn--sm" onclick="editarOs({{ $ordemServico->id }})">
            <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M11 4H4a2 2 0 00-2 2v14a2 2 0 002 2h14a2 2 0 002-2v-7"/><path d="M18.5 2.5a2.121 2.121 0 013 3L12 15l-4 1 1-4 9.5-9.5z"/></svg>
            Editar
        </button>
        @if($ordemServico->cliente?->whatsapp)
        <button class="btn btn--secondary btn--sm btn-wpp" onclick="enviarWppPronto()">
            <svg width="13" height="13" viewBox="0 0 24 24" fill="currentColor"><path d="M17.472 14.382c-.297-.149-1.758-.867-2.03-.967-.273-.099-.471-.148-.67.15-.197.297-.767.966-.94 1.164-.173.199-.347.223-.644.075-.297-.15-1.255-.463-2.39-1.475-.883-.788-1.48-1.761-1.653-2.059-.173-.297-.018-.458.13-.606.134-.133.298-.347.446-.52.149-.174.198-.298.298-.497.099-.198.05-.371-.025-.52-.075-.149-.669-1.612-.916-2.207-.242-.579-.487-.5-.669-.51-.173-.008-.371-.01-.57-.01-.198 0-.52.074-.792.372-.272.297-1.04 1.016-1.04 2.479 0 1.462 1.065 2.875 1.213 3.074.149.198 2.096 3.2 5.077 4.487.709.306 1.262.489 1.694.625.712.227 1.36.195 1.871.118.571-.085 1.758-.719 2.006-1.413.248-.694.248-1.289.173-1.413-.074-.124-.272-.198-.57-.347m-5.421 7.403h-.004a9.87 9.87 0 01-5.031-1.378l-.361-.214-3.741.982.998-3.648-.235-.374a9.86 9.86 0 01-1.51-5.26c.001-5.45 4.436-9.884 9.888-9.884 2.64 0 5.122 1.03 6.988 2.898a9.825 9.825 0 012.893 6.994c-.003 5.45-4.437 9.884-9.885 9.884m8.413-18.297A11.815 11.815 0 0012.05 0C5.495 0 .16 5.335.157 11.892c0 2.096.547 4.142 1.588 5.945L.057 24l6.305-1.654a11.882 11.882 0 005.683 1.448h.005c6.554 0 11.89-5.335 11.893-11.893a11.821 11.821 0 00-3.48-8.413z"/></svg>
            Veículo Pronto
        </button>
        @endif
        <button class="btn btn--secondary btn--sm" onclick="copiarLinkAssinatura()">
            <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="9" y="9" width="13" height="13" rx="2"/><path d="M5 15H4a2 2 0 01-2-2V4a2 2 0 012-2h9a2 2 0 012 2v1"/></svg>
            Link Assinatura
        </button>
        <button class="btn btn--secondary btn--sm" onclick="window.print()">
            <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="6 9 6 2 18 2 18 9"/><path d="M6 18H4a2 2 0 01-2-2v-5a2 2 0 012-2h16a2 2 0 012 2v5a2 2 0 01-2 2h-2"/><rect x="6" y="14" width="12" height="8"/></svg>
            Imprimir
        </button>
        @if($ordemServico->no_caixa)
        <span class="btn btn--sm" style="background:#fef3c7;color:#92400e;border:1px solid #fde68a;cursor:default;">
            <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="2" y="7" width="20" height="14" rx="2"/><path d="M16 7V5a2 2 0 00-2-2h-4a2 2 0 00-2 2v2"/></svg>
            No Caixa
        </span>
        @else
        <button class="btn btn--sm" style="background:#f59e0b;color:#fff;border:1px solid #f59e0b;"
                onclick="enviarAoCaixaShow({{ $ordemServico->id }}, '{{ $ordemServico->numero }}')">
            <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="2" y="7" width="20" height="14" rx="2"/><path d="M16 7V5a2 2 0 00-2-2h-4a2 2 0 00-2 2v2"/><line x1="12" y1="12" x2="12" y2="16"/><line x1="10" y1="14" x2="14" y2="14"/></svg>
            Enviar ao Caixa
        </button>
        @endif
    </div>
</div>

<div class="os-grid">

    {{-- ══ COLUNA PRINCIPAL ══ --}}
    <div>

        {{-- Cabeçalho imprimível (empresa + OS) --}}
        <div class="sc" style="padding:20px 22px;">
            <div style="display:flex;justify-content:space-between;align-items:flex-start;flex-wrap:wrap;gap:16px;margin-bottom:20px;">
                {{-- Empresa --}}
                <div style="display:flex;align-items:center;gap:14px;">
                    <div style="width:48px;height:48px;border-radius:12px;background:rgba(230,57,70,.1);display:flex;align-items:center;justify-content:center;font-size:.88rem;font-weight:700;color:#e63946;flex-shrink:0;overflow:hidden;">
                        @if($ordemServico->empresa->imagens?->first()?->url)
                            <img src="{{ asset($ordemServico->empresa->imagens->first()->url) }}" style="width:100%;height:100%;object-fit:cover;border-radius:12px;">
                        @else
                            {{ strtoupper(substr($ordemServico->empresa->nome_fantasia ?? $ordemServico->empresa->razao_social, 0, 2)) }}
                        @endif
                    </div>
                    <div>
                        <div style="font-size:.95rem;font-weight:700;color:#111827;">{{ $ordemServico->empresa->nome_fantasia ?? $ordemServico->empresa->razao_social }}</div>
                        @if($ordemServico->empresa->cnpj)<div style="font-size:.73rem;color:#9ca3af;font-family:'DM Mono',monospace;">{{ $ordemServico->empresa->cnpj }}</div>@endif
                        @if($ordemServico->empresa->telefone)<div style="font-size:.73rem;color:#9ca3af;">{{ $ordemServico->empresa->telefone }}</div>@endif
                    </div>
                </div>
                {{-- Número OS --}}
                <div style="text-align:right;">
                    <div style="font-size:1.4rem;font-weight:800;color:#e63946;font-family:'DM Mono',monospace;">{{ $ordemServico->numero }}</div>
                    <div style="font-size:.73rem;color:#9ca3af;">ORDEM DE SERVIÇO</div>
                    <div style="font-size:.73rem;color:#9ca3af;">{{ $ordemServico->created_at->format('d/m/Y H:i') }}</div>
                </div>
            </div>

            {{-- Dados gerais --}}
            <div class="info-grid">
                <div class="info-item">
                    <span class="lbl">Cliente</span>
                    <span class="val">{{ $ordemServico->cliente?->nome_completo ?? $ordemServico->cliente?->razao_social ?? '—' }}</span>
                </div>
                @if($ordemServico->cliente?->whatsapp)
                <div class="info-item">
                    <span class="lbl">WhatsApp</span>
                    <span class="val">{{ $ordemServico->cliente->whatsapp }}</span>
                </div>
                @endif
                @if($ordemServico->veiculo)
                <div class="info-item">
                    <span class="lbl">Veículo</span>
                    <span class="val">
                        <span class="placa">{{ $ordemServico->veiculo->placa }}</span>
                        <div style="margin-top:3px;font-size:.78rem;color:#6b7280;">{{ $ordemServico->veiculo->marca }} {{ $ordemServico->veiculo->modelo }}</div>
                    </span>
                </div>
                @endif
                @if($ordemServico->km)
                <div class="info-item">
                    <span class="lbl">KM Atual</span>
                    <span class="val">{{ number_format($ordemServico->km, 0, ',', '.') }} km</span>
                </div>
                @endif
                @if($ordemServico->tecnico)
                <div class="info-item">
                    <span class="lbl">Técnico</span>
                    <span class="val">{{ $ordemServico->tecnico->nome_completo }}</span>
                </div>
                @endif
                @if($ordemServico->previsao_entrega)
                @php $atrasada = $ordemServico->previsao_entrega->isPast() && !in_array($ordemServico->statusOs?->nome, ['Concluída','Cancelada']); @endphp
                <div class="info-item">
                    <span class="lbl">Previsão</span>
                    <span class="val" style="color:{{ $atrasada ? '#ef4444' : '#111827' }};">
                        {{ $ordemServico->previsao_entrega->format('d/m/Y H:i') }}
                        @if($atrasada)<div style="font-size:.7rem;color:#ef4444;font-weight:600;">Atrasada</div>@endif
                    </span>
                </div>
                @endif
            </div>
        </div>

        {{-- Produtos --}}
        <div class="sc">
            <div class="sc__head">
                <h3>
                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="#e63946" stroke-width="2" style="vertical-align:middle;margin-right:4px;"><path d="M21 16V8a2 2 0 00-1-1.73l-7-4a2 2 0 00-2 0l-7 4A2 2 0 003 8v8a2 2 0 001 1.73l7 4a2 2 0 002 0l7-4A2 2 0 0021 16z"/></svg>
                    Produtos
                </h3>
                <span style="font-size:.75rem;color:#9ca3af;">{{ $ordemServico->produtos->count() }} item(ns)</span>
            </div>
            @if($ordemServico->produtos->count())
            <div style="overflow-x:auto;">
                <table class="it">
                    <thead>
                        <tr>
                            <th>Produto</th>
                            <th class="num">Qtd</th>
                            <th class="num">Preço Unit.</th>
                            <th class="num">Desconto</th>
                            <th class="num">Subtotal</th>
                            <th style="text-align:center;">Autorizado</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($ordemServico->produtos as $item)
                        <tr>
                            <td>
                                <div style="font-weight:500;">{{ $item->produto?->titulo ?? 'Produto #'.$item->produto_id }}</div>
                                @if($item->produto?->codigo_interno)
                                    <div style="font-size:.7rem;color:#9ca3af;font-family:'DM Mono',monospace;">{{ $item->produto->codigo_interno }}</div>
                                @endif
                                @if($item->tecnico)
                                    <div style="font-size:.7rem;color:#6b7280;">👤 {{ $item->tecnico->nome_completo }}</div>
                                @endif
                            </td>
                            <td class="num">{{ number_format($item->quantidade, 0, ',', '.') }}</td>
                            <td class="num">R$ {{ number_format($item->preco_unitario, 2, ',', '.') }}</td>
                            <td class="num" style="color:{{ $item->desconto > 0 ? '#ef4444' : '#d1d5db' }};">
                                @if($item->desconto > 0) -R$ {{ number_format($item->desconto, 2, ',', '.') }}
                                @else —
                                @endif
                            </td>
                            <td class="num" style="font-weight:600;">R$ {{ number_format($item->subtotal, 2, ',', '.') }}</td>
                            <td style="text-align:center;">
                                @if($item->autorizado)
                                    <span style="color:#10b981;font-size:.8rem;font-weight:600;">✅ Sim</span>
                                @else
                                    <span style="color:#f59e0b;font-size:.8rem;">⏳ Não</span>
                                @endif
                            </td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            @else
            <div class="empty-itens">Nenhum produto adicionado.</div>
            @endif
        </div>

        {{-- Serviços --}}
        <div class="sc">
            <div class="sc__head">
                <h3>
                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="#e63946" stroke-width="2" style="vertical-align:middle;margin-right:4px;"><path d="M14.7 6.3a1 1 0 000 1.4l1.6 1.6a1 1 0 001.4 0l3.77-3.77a6 6 0 01-7.94 7.94l-6.91 6.91a2.12 2.12 0 01-3-3l6.91-6.91a6 6 0 017.94-7.94l-3.76 3.76z"/></svg>
                    Serviços
                </h3>
                <span style="font-size:.75rem;color:#9ca3af;">{{ $ordemServico->servicos->count() }} item(ns)</span>
            </div>
            @if($ordemServico->servicos->count())
            <div style="overflow-x:auto;">
                <table class="it">
                    <thead>
                        <tr>
                            <th>Serviço</th>
                            <th class="num">Qtd</th>
                            <th class="num">Preço Unit.</th>
                            <th class="num">Desconto</th>
                            <th class="num">Subtotal</th>
                            <th style="text-align:center;">Autorizado</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($ordemServico->servicos as $item)
                        <tr>
                            <td>
                                <div style="font-weight:500;">{{ $item->servico?->titulo ?? 'Serviço #'.$item->servico_id }}</div>
                                @if($item->tecnico)
                                    <div style="font-size:.7rem;color:#6b7280;">👤 {{ $item->tecnico->nome_completo }}</div>
                                @endif
                            </td>
                            <td class="num">{{ number_format($item->quantidade, 0, ',', '.') }}</td>
                            <td class="num">R$ {{ number_format($item->preco_unitario, 2, ',', '.') }}</td>
                            <td class="num" style="color:{{ $item->desconto > 0 ? '#ef4444' : '#d1d5db' }};">
                                @if($item->desconto > 0) -R$ {{ number_format($item->desconto, 2, ',', '.') }}
                                @else —
                                @endif
                            </td>
                            <td class="num" style="font-weight:600;">R$ {{ number_format($item->subtotal, 2, ',', '.') }}</td>
                            <td style="text-align:center;">
                                @if($item->autorizado)
                                    <span style="color:#10b981;font-size:.8rem;font-weight:600;">✅ Sim</span>
                                @else
                                    <span style="color:#f59e0b;font-size:.8rem;">⏳ Não</span>
                                @endif
                            </td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            @else
            <div class="empty-itens">Nenhum serviço adicionado.</div>
            @endif
        </div>

        {{-- Itens Avulsos --}}
        @if($ordemServico->avulsos->count())
        <div class="sc">
            <div class="sc__head">
                <h3>
                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="#f59e0b" stroke-width="2" style="vertical-align:middle;margin-right:4px;"><path d="M21 16V8a2 2 0 00-1-1.73l-7-4a2 2 0 00-2 0l-7 4A2 2 0 003 8v8a2 2 0 001 1.73l7 4a2 2 0 002 0l7-4A2 2 0 0021 16z"/><polyline points="3.27 6.96 12 12.01 20.73 6.96"/><line x1="12" y1="22.08" x2="12" y2="12"/></svg>
                    Itens Avulsos
                </h3>
                <span style="font-size:.75rem;color:#9ca3af;">{{ $ordemServico->avulsos->count() }} item(ns)</span>
            </div>
            <div style="overflow-x:auto;">
                <table class="it">
                    <thead>
                        <tr>
                            <th>Descrição</th>
                            <th>Tipo</th>
                            <th class="num">Qtd</th>
                            <th class="num">Preço Unit.</th>
                            <th class="num">Desconto</th>
                            <th class="num">Subtotal</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($ordemServico->avulsos as $item)
                        <tr>
                            <td>
                                <div style="font-weight:500;">{{ $item->descricao }}</div>
                                @if($item->tecnico)
                                    <div style="font-size:.7rem;color:#6b7280;">👤 {{ $item->tecnico->nome_completo }}</div>
                                @endif
                            </td>
                            <td>
                                <span style="font-size:.73rem;padding:2px 7px;border-radius:5px;font-weight:600;background:{{ $item->tipo === 'produto' ? 'rgba(99,102,241,.1)' : 'rgba(16,185,129,.1)' }};color:{{ $item->tipo === 'produto' ? '#6366f1' : '#059669' }};">
                                    {{ ucfirst($item->tipo) }}
                                </span>
                            </td>
                            <td class="num">{{ number_format($item->quantidade, 0, ',', '.') }}</td>
                            <td class="num">R$ {{ number_format($item->preco_unitario, 2, ',', '.') }}</td>
                            <td class="num" style="color:{{ $item->desconto > 0 ? '#ef4444' : '#d1d5db' }};">
                                @if($item->desconto > 0) -R$ {{ number_format($item->desconto, 2, ',', '.') }}
                                @else —
                                @endif
                            </td>
                            <td class="num" style="font-weight:600;">R$ {{ number_format($item->subtotal, 2, ',', '.') }}</td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
        @endif

        {{-- Totais --}}
        @php
            $subProd = $ordemServico->produtos->sum('subtotal');
            $subSvc  = $ordemServico->servicos->sum('subtotal');
            $subAvul = $ordemServico->avulsos->sum('subtotal');
            $subTotal= $subProd + $subSvc + $subAvul;
            $descVal = $subTotal * ($ordemServico->desconto_percentual / 100);
        @endphp
        <div class="sc">
            <div class="sc__head"><h3>Resumo Financeiro</h3></div>
            <div class="sc__body">
                <div class="totais">
                    @if($subProd > 0)
                    <div class="tot-row">
                        <span>Produtos</span>
                        <span>R$ {{ number_format($subProd, 2, ',', '.') }}</span>
                    </div>
                    @endif
                    @if($subSvc > 0)
                    <div class="tot-row">
                        <span>Serviços</span>
                        <span>R$ {{ number_format($subSvc, 2, ',', '.') }}</span>
                    </div>
                    @endif
                    @if($subAvul > 0)
                    <div class="tot-row">
                        <span>Avulsos</span>
                        <span>R$ {{ number_format($subAvul, 2, ',', '.') }}</span>
                    </div>
                    @endif
                    @if($ordemServico->desconto_percentual > 0)
                    <div class="tot-row" style="color:#ef4444;">
                        <span>Desconto ({{ number_format($ordemServico->desconto_percentual, 1) }}%)</span>
                        <span>-R$ {{ number_format($descVal, 2, ',', '.') }}</span>
                    </div>
                    @endif
                    @if((float)$ordemServico->frete > 0)
                    <div class="tot-row">
                        <span>Frete</span>
                        <span>R$ {{ number_format($ordemServico->frete, 2, ',', '.') }}</span>
                    </div>
                    @endif
                    @if((float)$ordemServico->guincho > 0)
                    <div class="tot-row">
                        <span>Guincho</span>
                        <span>R$ {{ number_format($ordemServico->guincho, 2, ',', '.') }}</span>
                    </div>
                    @endif
                    @if((float)$ordemServico->juros > 0)
                    <div class="tot-row">
                        <span>Juros</span>
                        <span>R$ {{ number_format($ordemServico->juros, 2, ',', '.') }}</span>
                    </div>
                    @endif
                    <div class="tot-row grand">
                        <span>Total</span>
                        <span>R$ {{ number_format($ordemServico->valor_total, 2, ',', '.') }}</span>
                    </div>
                </div>
            </div>
        </div>

        {{-- Detalhes / Observações --}}
        @if($ordemServico->detalhes || $ordemServico->observacoes)
        <div class="sc">
            <div class="sc__head"><h3>Anotações</h3></div>
            <div class="sc__body">
                @if($ordemServico->detalhes)
                <div style="margin-bottom:12px;">
                    <div style="font-size:.7rem;font-weight:600;color:#9ca3af;text-transform:uppercase;letter-spacing:.06em;margin-bottom:5px;">Detalhes do serviço</div>
                    <p style="font-size:.83rem;color:#374151;margin:0;white-space:pre-wrap;">{{ $ordemServico->detalhes }}</p>
                </div>
                @endif
                @if($ordemServico->observacoes)
                <div>
                    <div style="font-size:.7rem;font-weight:600;color:#9ca3af;text-transform:uppercase;letter-spacing:.06em;margin-bottom:5px;">Observações internas</div>
                    <p style="font-size:.83rem;color:#374151;margin:0;white-space:pre-wrap;">{{ $ordemServico->observacoes }}</p>
                </div>
                @endif
            </div>
        </div>
        @endif

        {{-- Tipo de Serviço --}}
        @php $tiposServico = $ordemServico->tipos_servico ?? []; @endphp
        @if(count($tiposServico))
        <div class="sc">
            <div class="sc__head">
                <h3>
                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="#6366f1" stroke-width="2" style="vertical-align:middle;margin-right:4px;"><path d="M14.7 6.3a1 1 0 000 1.4l1.6 1.6a1 1 0 001.4 0l3.77-3.77a6 6 0 01-7.94 7.94l-6.91 6.91a2.12 2.12 0 01-3-3l6.91-6.91a6 6 0 017.94-7.94l-3.76 3.76z"/></svg>
                    Tipo de Serviço
                </h3>
            </div>
            <div class="sc__body" style="display:flex;flex-direction:column;gap:14px;">

                {{-- Troca de Óleo --}}
                @if(in_array('troca_oleo', $tiposServico))
                <div style="background:#fff8f0;border:1px solid #fed7aa;border-radius:10px;padding:14px 16px;">
                    <div style="font-size:.75rem;font-weight:700;color:#c2410c;text-transform:uppercase;letter-spacing:.05em;margin-bottom:8px;">🛢️ Troca de Óleo</div>
                    <div style="font-size:.85rem;color:#374151;line-height:1.7;">
                        @if($ordemServico->km)
                        <div>Trocado aos <strong>{{ number_format($ordemServico->km, 0, ',', '.') }} km</strong></div>
                        @endif
                        @if($ordemServico->troca_oleo_proxima_data || $ordemServico->troca_oleo_proxima_km)
                        @php
                            $oleo_partes = [];
                            if ($ordemServico->troca_oleo_proxima_data) $oleo_partes[] = '<strong>' . $ordemServico->troca_oleo_proxima_data->format('d/m/Y') . '</strong>';
                            if ($ordemServico->troca_oleo_proxima_km)   $oleo_partes[] = '<strong>' . number_format($ordemServico->troca_oleo_proxima_km, 0, ',', '.') . ' km</strong>';
                            $oleo_sufixo = (count($oleo_partes) > 1) ? ' — O que ocorrer primeiro' : '';
                        @endphp
                        <div>Próxima Troca Recomendada em {!! implode(' ou com ', $oleo_partes) . $oleo_sufixo !!}</div>
                        @endif
                        @if($ordemServico->troca_oleo_tipo)
                        <div>Tipo de Troca: <strong>{{ $ordemServico->troca_oleo_tipo === 'bujao' ? 'Bujão' : 'Sucção' }}</strong></div>
                        @endif
                        @if($ordemServico->troca_oleo_qtd_carter)
                        <div>Quantidade no Cárter: <strong>{{ number_format($ordemServico->troca_oleo_qtd_carter, 1, ',', '.') }} litros</strong></div>
                        @endif
                        @if($ordemServico->troca_oleo_sobra)
                        @php $sobras = ['nao_sobrou' => 'Não sobrou', 'cliente_levou' => 'Cliente levou', 'nao_levou' => 'Não levou']; @endphp
                        <div>Sobra do Óleo: <strong>{{ $sobras[$ordemServico->troca_oleo_sobra] ?? $ordemServico->troca_oleo_sobra }}</strong></div>
                        @endif
                        @if($ordemServico->troca_oleo_obs)
                        <div style="color:#6b7280;font-size:.8rem;margin-top:4px;">{{ $ordemServico->troca_oleo_obs }}</div>
                        @endif
                    </div>
                </div>
                @endif

                {{-- Revisão --}}
                @if(in_array('revisao', $tiposServico))
                <div style="background:#f0fdf4;border:1px solid #a7f3d0;border-radius:10px;padding:14px 16px;">
                    <div style="font-size:.75rem;font-weight:700;color:#065f46;text-transform:uppercase;letter-spacing:.05em;margin-bottom:8px;">🔧 Revisão</div>
                    <div style="font-size:.85rem;color:#374151;line-height:1.7;">
                        @if($ordemServico->km)
                        <div>Revisado aos <strong>{{ number_format($ordemServico->km, 0, ',', '.') }} km</strong></div>
                        @endif
                        @if($ordemServico->revisao_proxima_data || $ordemServico->revisao_proxima_km)
                        @php
                            $rev_partes = [];
                            if ($ordemServico->revisao_proxima_data) $rev_partes[] = '<strong>' . $ordemServico->revisao_proxima_data->format('d/m/Y') . '</strong>';
                            if ($ordemServico->revisao_proxima_km)   $rev_partes[] = '<strong>' . number_format($ordemServico->revisao_proxima_km, 0, ',', '.') . ' km</strong>';
                            $rev_sufixo = (count($rev_partes) > 1) ? ' — O que ocorrer primeiro' : '';
                        @endphp
                        <div>Próxima Revisão Recomendada em {!! implode(' ou com ', $rev_partes) . $rev_sufixo !!}</div>
                        @endif
                        @if($ordemServico->revisao_obs)
                        <div style="color:#6b7280;font-size:.8rem;margin-top:4px;">{{ $ordemServico->revisao_obs }}</div>
                        @endif
                    </div>
                </div>
                @endif

                {{-- Correia Dentada --}}
                @if(in_array('correia_dentada', $tiposServico))
                <div style="background:#eff6ff;border:1px solid #bfdbfe;border-radius:10px;padding:14px 16px;">
                    <div style="font-size:.75rem;font-weight:700;color:#1e40af;text-transform:uppercase;letter-spacing:.05em;margin-bottom:8px;">⚙️ Troca de Correia Dentada</div>
                    <div style="font-size:.85rem;color:#374151;line-height:1.7;">
                        @if($ordemServico->km)
                        <div>Correia Dentada substituída aos <strong>{{ number_format($ordemServico->km, 0, ',', '.') }} km</strong></div>
                        @endif
                        @if($ordemServico->correia_proxima_data || $ordemServico->correia_proxima_km)
                        @php
                            $cor_partes = [];
                            if ($ordemServico->correia_proxima_data) $cor_partes[] = '<strong>' . $ordemServico->correia_proxima_data->format('d/m/Y') . '</strong>';
                            if ($ordemServico->correia_proxima_km)   $cor_partes[] = '<strong>' . number_format($ordemServico->correia_proxima_km, 0, ',', '.') . ' km</strong>';
                            $cor_sufixo = (count($cor_partes) > 1) ? ' — O que ocorrer primeiro' : '';
                        @endphp
                        <div>Próxima Troca Recomendada em {!! implode(' ou com ', $cor_partes) . $cor_sufixo !!}</div>
                        @endif
                        @if($ordemServico->correia_obs)
                        <div style="color:#6b7280;font-size:.8rem;margin-top:4px;">{{ $ordemServico->correia_obs }}</div>
                        @endif
                    </div>
                </div>
                @endif

            </div>
        </div>
        @endif

        {{-- Assinatura digital --}}
        @if($ordemServico->assinatura_digital)
        <div class="sc">
            <div class="sc__head"><h3>Assinatura Digital</h3></div>
            <div class="sc__body" style="display:flex;align-items:flex-start;gap:20px;flex-wrap:wrap;">
                <img src="{{ $ordemServico->assinatura_digital }}" class="assin-img" alt="Assinatura">
                <div style="font-size:.82rem;">
                    @if($ordemServico->assinado_em)
                    <div style="color:#10b981;font-weight:600;margin-bottom:4px;">✅ Assinado em {{ $ordemServico->assinado_em->format('d/m/Y \à\s H:i') }}</div>
                    @endif
                    @if($ordemServico->autorizado_em)
                    <div style="color:#10b981;">✅ Autorizado em {{ $ordemServico->autorizado_em->format('d/m/Y \à\s H:i') }}</div>
                    @else
                    <div style="color:#ef4444;">❌ Serviço não autorizado</div>
                    @endif
                </div>
            </div>
        </div>
        @endif

    </div>

    {{-- ══ COLUNA LATERAL ══ --}}
    <div class="no-print">

        {{-- Alterar status --}}
        <div class="sc">
            <div class="sc__head"><h3>Status da OS</h3></div>
            <div class="sc__body">
                <div style="margin-bottom:12px;">
                    <span class="status-pill"
                          style="background:{{ $ordemServico->statusOs?->cor ?? '#9ca3af' }}20;color:{{ $ordemServico->statusOs?->cor ?? '#9ca3af' }};border:1px solid {{ $ordemServico->statusOs?->cor ?? '#e5e7eb' }}40;">
                        <span style="width:7px;height:7px;border-radius:50%;background:{{ $ordemServico->statusOs?->cor ?? '#9ca3af' }};flex-shrink:0;"></span>
                        {{ $ordemServico->statusOs?->nome ?? '—' }}
                    </span>
                </div>
                <select id="select-status" class="form-control" style="font-size:.82rem;margin-bottom:10px;">
                    @foreach($statusList as $st)
                        <option value="{{ $st->id }}" {{ $ordemServico->status_os_id == $st->id ? 'selected' : '' }}>
                            {{ $st->nome }}
                        </option>
                    @endforeach
                </select>
                <button class="btn btn--primary btn--sm" style="width:100%;" onclick="alterarStatus()">
                    Atualizar Status
                </button>
            </div>
        </div>

        {{-- Cliente --}}
        <div class="sc">
            <div class="sc__head"><h3>Cliente</h3></div>
            <div class="sc__body" style="padding:12px 16px;">
                <div style="font-weight:600;color:#111827;margin-bottom:8px;font-size:.88rem;">
                    {{ $ordemServico->cliente?->nome_completo ?? $ordemServico->cliente?->razao_social ?? '—' }}
                </div>
                @if($ordemServico->cliente?->cpf_cnpj)
                <div class="side-row"><span class="k">CPF/CNPJ</span><span class="v" style="font-family:'DM Mono',monospace;font-size:.78rem;">{{ $ordemServico->cliente->cpf_cnpj }}</span></div>
                @endif
                @if($ordemServico->cliente?->whatsapp)
                <div class="side-row"><span class="k">WhatsApp</span><span class="v">{{ $ordemServico->cliente->whatsapp }}</span></div>
                @endif
                @if($ordemServico->cliente?->email)
                <div class="side-row"><span class="k">E-mail</span><span class="v" style="font-size:.78rem;word-break:break-all;">{{ $ordemServico->cliente->email }}</span></div>
                @endif
            </div>
        </div>

        {{-- Veículo --}}
        @if($ordemServico->veiculo)
        <div class="sc">
            <div class="sc__head"><h3>Veículo</h3></div>
            <div class="sc__body" style="padding:12px 16px;">
                <div style="margin-bottom:8px;"><span class="placa">{{ $ordemServico->veiculo->placa }}</span></div>
                <div class="side-row"><span class="k">Modelo</span><span class="v">{{ $ordemServico->veiculo->marca }} {{ $ordemServico->veiculo->modelo }}</span></div>
                @if($ordemServico->veiculo->ano_fabricacao || $ordemServico->veiculo->ano_modelo)
                <div class="side-row"><span class="k">Ano</span><span class="v">{{ $ordemServico->veiculo->ano_fabricacao }}/{{ $ordemServico->veiculo->ano_modelo }}</span></div>
                @endif
                @if($ordemServico->veiculo->cor)
                <div class="side-row"><span class="k">Cor</span><span class="v">{{ $ordemServico->veiculo->cor }}</span></div>
                @endif
                @if($ordemServico->km)
                <div class="side-row"><span class="k">KM</span><span class="v">{{ number_format($ordemServico->km, 0, ',', '.') }} km</span></div>
                @endif
            </div>
        </div>
        @endif

        {{-- Técnico --}}
        @if($ordemServico->tecnico)
        <div class="sc">
            <div class="sc__head"><h3>Técnico Responsável</h3></div>
            <div class="sc__body" style="padding:12px 16px;">
                <div style="display:flex;align-items:center;gap:10px;">
                    <div style="width:36px;height:36px;border-radius:50%;background:rgba(230,57,70,.1);display:flex;align-items:center;justify-content:center;font-size:.82rem;font-weight:700;color:#e63946;flex-shrink:0;">
                        {{ strtoupper(substr($ordemServico->tecnico->nome_completo, 0, 2)) }}
                    </div>
                    <div>
                        <div style="font-weight:600;font-size:.85rem;color:#111827;">{{ $ordemServico->tecnico->nome_completo }}</div>
                        @if($ordemServico->tecnico->especialidade)
                        <div style="font-size:.72rem;color:#9ca3af;">{{ $ordemServico->tecnico->especialidade }}</div>
                        @endif
                    </div>
                </div>
            </div>
        </div>
        @endif

        {{-- Datas e prazos --}}
        <div class="sc">
            <div class="sc__head"><h3>Datas</h3></div>
            <div class="sc__body" style="padding:12px 16px;">
                <div class="side-row">
                    <span class="k">Abertura</span>
                    <span class="v">{{ $ordemServico->created_at->format('d/m/Y H:i') }}</span>
                </div>
                @if($ordemServico->previsao_entrega)
                @php $atrasada = $ordemServico->previsao_entrega->isPast() && !in_array($ordemServico->statusOs?->nome, ['Concluída','Cancelada']); @endphp
                <div class="side-row">
                    <span class="k">Previsão</span>
                    <span class="v" style="color:{{ $atrasada ? '#ef4444' : '#111827' }};">{{ $ordemServico->previsao_entrega->format('d/m/Y H:i') }}</span>
                </div>
                @endif
                @if($ordemServico->assinado_em)
                <div class="side-row">
                    <span class="k">Assinado em</span>
                    <span class="v">{{ $ordemServico->assinado_em->format('d/m/Y H:i') }}</span>
                </div>
                @endif
            </div>
        </div>

        {{-- Assinatura / Link --}}
        <div class="sc">
            <div class="sc__head"><h3>Autorização</h3></div>
            <div class="sc__body">
                @if($ordemServico->assinado_em)
                    <div style="text-align:center;color:#10b981;font-size:.88rem;font-weight:600;margin-bottom:12px;">✅ Cliente assinou</div>
                    @if($ordemServico->autorizado_em)
                        <div style="text-align:center;color:#10b981;font-size:.8rem;">Serviço autorizado</div>
                    @else
                        <div style="text-align:center;color:#ef4444;font-size:.8rem;">Serviço não autorizado</div>
                    @endif
                @else
                    <div style="text-align:center;color:#f59e0b;font-size:.83rem;margin-bottom:12px;">⏳ Aguardando assinatura</div>
                    <button class="btn btn--secondary btn--sm" style="width:100%;margin-bottom:8px;" onclick="copiarLinkAssinatura()">
                        <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="9" y="9" width="13" height="13" rx="2"/><path d="M5 15H4a2 2 0 01-2-2V4a2 2 0 012-2h9a2 2 0 012 2v1"/></svg>
                        Copiar Link de Assinatura
                    </button>
                @endif
            </div>
        </div>

    </div>

</div>

{{-- Modal OS (edição) --}}
@include('ordens-servico.modal-form')

@pushOnce('scripts')
<script>
const _linkAssinatura = '{{ route("os.assinar", $ordemServico->token_assinatura) }}';

async function enviarAoCaixaShow(id, numero) {
    if (!confirm(`Enviar OS #${numero} ao Frente de Caixa?\n\nO caixa poderá receber o pagamento e emitir notas fiscais.`)) return;
    const { ok, data } = await ajax(`/ordens-servico/${id}/enviar-caixa`, { method: 'POST' });
    if (ok) {
        alerta('success', data.mensagem);
        setTimeout(() => location.reload(), 1200);
    }
}

async function alterarStatus() {
    const statusId = document.getElementById('select-status').value;
    try {
        const res = await fetch(`/ordens-servico/{{ $ordemServico->id }}/status`, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content },
            body: JSON.stringify({ status_os_id: statusId })
        });
        const json = await res.json();
        if (json.sucesso) {
            alerta('success', json.mensagem ?? 'Status atualizado!');
            setTimeout(() => location.reload(), 1200);
        } else {
            alerta('error', json.mensagem ?? 'Erro ao atualizar status.');
        }
    } catch(e) {
        alerta('error', 'Erro de comunicação.');
    }
}

async function enviarWppPronto() {
    if (!confirm('Enviar mensagem de veículo pronto para o cliente?')) return;
    try {
        const res = await fetch(`/ordens-servico/{{ $ordemServico->id }}/veiculo-pronto`, {
            method: 'POST',
            headers: { 'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content }
        });
        const json = await res.json();
        alerta(json.sucesso ? 'success' : 'error', json.mensagem);
    } catch(e) {
        alerta('error', 'Erro ao enviar mensagem.');
    }
}

function copiarLinkAssinatura() {
    if (navigator.clipboard && window.isSecureContext) {
        navigator.clipboard.writeText(_linkAssinatura)
            .then(() => alerta('success', 'Link copiado!'))
            .catch(() => _copiarFallback(_linkAssinatura));
    } else {
        _copiarFallback(_linkAssinatura);
    }
}

function _copiarFallback(texto) {
    const el = document.createElement('textarea');
    el.value = texto;
    el.style.cssText = 'position:fixed;top:-9999px;left:-9999px;opacity:0;';
    document.body.appendChild(el);
    el.focus();
    el.select();
    try {
        document.execCommand('copy');
        alerta('success', 'Link copiado!');
    } catch(e) {
        prompt('Copie o link abaixo:', texto);
    }
    document.body.removeChild(el);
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
