@extends('layouts.app')
@section('title', 'Orçamento ' . $orcamento->numero)

@pushOnce('styles')
<style>
.status-pill{display:inline-flex;align-items:center;gap:6px;padding:5px 14px;border-radius:20px;font-size:.8rem;font-weight:700;}
.status-aguardando{background:rgba(245,158,11,.12);color:#92400e;}
.status-aprovado{background:rgba(16,185,129,.12);color:#065f46;}
.status-reprovado{background:rgba(239,68,68,.12);color:#991b1b;}
.status-expirado{background:#f1f5f9;color:#9ca3af;}
.info-grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(180px,1fr));gap:16px;}
.info-item .label{font-size:.7rem;font-weight:600;color:#9ca3af;text-transform:uppercase;letter-spacing:.06em;display:block;margin-bottom:4px;}
.info-item .value{font-size:.88rem;color:#111827;font-weight:500;}
.section-card{background:#fff;border:1px solid #e5e7eb;border-radius:14px;overflow:hidden;margin-bottom:16px;}
.section-card__header{padding:14px 20px;border-bottom:1px solid #f1f5f9;display:flex;align-items:center;gap:10px;}
.section-card__body{padding:0;}
.itens-table{width:100%;border-collapse:collapse;}
.itens-table th{font-size:.7rem;font-weight:600;color:#9ca3af;text-transform:uppercase;letter-spacing:.05em;padding:10px 16px;text-align:left;border-bottom:1px solid #f1f5f9;background:#fafafa;}
.itens-table td{padding:12px 16px;border-bottom:1px solid #f9fafb;font-size:.84rem;vertical-align:middle;}
.itens-table tr:last-child td{border-bottom:none;}
.itens-table tr:hover td{background:#fafafa;}
.total-box{background:#f9fafb;border-radius:12px;padding:16px 20px;}
.total-row{display:flex;justify-content:space-between;align-items:center;padding:5px 0;font-size:.83rem;color:#6b7280;}
.total-row.grande{font-size:1.1rem;font-weight:700;color:#e63946;padding-top:10px;margin-top:4px;border-top:2px solid #e5e7eb;}
.timeline-item{display:flex;gap:12px;padding:10px 0;}
.timeline-dot{width:10px;height:10px;border-radius:50%;flex-shrink:0;margin-top:4px;}
.timeline-line{width:2px;background:#f1f5f9;margin:0 auto;}
.assinatura-img{border:1px solid #e5e7eb;border-radius:10px;background:#fafafa;max-width:100%;height:120px;object-fit:contain;padding:8px;}
@media print{
    .no-print{display:none!important;}
    body{background:#fff;}
    .section-card{box-shadow:none;border:1px solid #ddd;}
}
</style>
@endPushOnce

@section('content')

{{-- Page header --}}
<div class="page-header no-print">
    <div style="display:flex;align-items:center;gap:12px;">
        <a href="{{ route('orcamentos.index') }}" class="btn btn--secondary btn--sm">
            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="15 18 9 12 15 6"/></svg>
            Orçamentos
        </a>
        <div>
            <h1 class="page-title" style="display:flex;align-items:center;gap:10px;">
                Orçamento {{ $orcamento->numero }}
                <span class="status-pill status-{{ $orcamento->status }}">
                    @if($orcamento->status === 'aguardando') ⏳ Aguardando
                    @elseif($orcamento->status === 'aprovado') ✅ Aprovado
                    @elseif($orcamento->status === 'reprovado') ❌ Reprovado
                    @else ⚠️ Expirado
                    @endif
                </span>
            </h1>
            <p class="page-subtitle">Criado em {{ $orcamento->created_at->format('d/m/Y \à\s H:i') }}</p>
        </div>
    </div>
    <div style="display:flex;gap:8px;flex-wrap:wrap;">
        {{-- Ações conforme status --}}
        @if($orcamento->status === 'aguardando')
            <button class="btn btn--secondary btn--sm" onclick="editarOrcamento({{ $orcamento->id }})">
                <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M11 4H4a2 2 0 00-2 2v14a2 2 0 002 2h14a2 2 0 002-2v-7"/><path d="M18.5 2.5a2.121 2.121 0 013 3L12 15l-4 1 1-4 9.5-9.5z"/></svg>
                Editar
            </button>
            <button class="btn btn--secondary btn--sm" onclick="reenviarWpp({{ $orcamento->id }})" style="color:#25d366;border-color:#25d366;">
                <svg width="13" height="13" viewBox="0 0 24 24" fill="#25d366"><path d="M17.472 14.382c-.297-.149-1.758-.867-2.03-.967-.273-.099-.471-.148-.67.15-.197.297-.767.966-.94 1.164-.173.199-.347.223-.644.075-.297-.15-1.255-.463-2.39-1.475-.883-.788-1.48-1.761-1.653-2.059-.173-.297-.018-.458.13-.606.134-.133.298-.347.446-.52.149-.174.198-.298.298-.497.099-.198.05-.371-.025-.52-.075-.149-.669-1.612-.916-2.207-.242-.579-.487-.5-.669-.51-.173-.008-.371-.01-.57-.01-.198 0-.52.074-.792.372-.272.297-1.04 1.016-1.04 2.479 0 1.462 1.065 2.875 1.213 3.074.149.198 2.096 3.2 5.077 4.487.709.306 1.262.489 1.694.625.712.227 1.36.195 1.871.118.571-.085 1.758-.719 2.006-1.413.248-.694.248-1.289.173-1.413-.074-.124-.272-.198-.57-.347m-5.421 7.403h-.004a9.87 9.87 0 01-5.031-1.378l-.361-.214-3.741.982.998-3.648-.235-.374a9.86 9.86 0 01-1.51-5.26c.001-5.45 4.436-9.884 9.888-9.884 2.64 0 5.122 1.03 6.988 2.898a9.825 9.825 0 012.893 6.994c-.003 5.45-4.437 9.884-9.885 9.884m8.413-18.297A11.815 11.815 0 0012.05 0C5.495 0 .16 5.335.157 11.892c0 2.096.547 4.142 1.588 5.945L.057 24l6.305-1.654a11.882 11.882 0 005.683 1.448h.005c6.554 0 11.89-5.335 11.893-11.893a11.821 11.821 0 00-3.48-8.413z"/></svg>
                Reenviar WhatsApp
            </button>
        @endif
        @if($orcamento->status === 'aprovado')
            <button class="btn btn--primary btn--sm" onclick="converterEmOs({{ $orcamento->id }})">
                <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M14.7 6.3a1 1 0 000 1.4l1.6 1.6a1 1 0 001.4 0l3.77-3.77a6 6 0 01-7.94 7.94l-6.91 6.91a2.12 2.12 0 01-3-3l6.91-6.91a6 6 0 017.94-7.94l-3.76 3.76z"/></svg>
                Converter em OS
            </button>
        @endif
        <button class="btn btn--secondary btn--sm" onclick="window.print()">
            <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="6 9 6 2 18 2 18 9"/><path d="M6 18H4a2 2 0 01-2-2v-5a2 2 0 012-2h16a2 2 0 012 2v5a2 2 0 01-2 2h-2"/><rect x="6" y="14" width="12" height="8"/></svg>
            Imprimir
        </button>
        @if($orcamento->link_aprovacao)
        <button class="btn btn--secondary btn--sm" onclick="copiarLink('{{ $orcamento->link_aprovacao }}')" title="Copiar link de aprovação">
            <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="9" y="9" width="13" height="13" rx="2"/><path d="M5 15H4a2 2 0 01-2-2V4a2 2 0 012-2h9a2 2 0 012 2v1"/></svg>
            Copiar Link
        </button>
        @endif
    </div>
</div>

{{-- Layout: 2 colunas --}}
<div style="display:grid;grid-template-columns:1fr 320px;gap:20px;align-items:start;">

    {{-- Coluna principal --}}
    <div>

        {{-- Cabeçalho do orçamento (para impressão) --}}
        <div class="section-card" style="padding:22px 24px;">
            <div style="display:flex;justify-content:space-between;align-items:flex-start;flex-wrap:wrap;gap:16px;margin-bottom:20px;">
                {{-- Empresa --}}
                <div style="display:flex;align-items:center;gap:14px;">
                    <div style="width:52px;height:52px;border-radius:12px;background:rgba(230,57,70,.1);display:flex;align-items:center;justify-content:center;font-size:.9rem;font-weight:700;color:#e63946;flex-shrink:0;overflow:hidden;">
                        @if($orcamento->empresa->imagens->first()?->url)
                            <img src="{{ asset($orcamento->empresa->imagens->first()->url) }}" style="width:100%;height:100%;object-fit:cover;border-radius:12px;">
                        @else
                            {{ strtoupper(substr($orcamento->empresa->nome_fantasia ?? $orcamento->empresa->razao_social, 0, 2)) }}
                        @endif
                    </div>
                    <div>
                        <div style="font-size:1rem;font-weight:700;color:#111827;">{{ $orcamento->empresa->nome_fantasia ?? $orcamento->empresa->razao_social }}</div>
                        @if($orcamento->empresa->cnpj)<div style="font-size:.75rem;color:#9ca3af;font-family:'DM Mono',monospace;">{{ $orcamento->empresa->cnpj }}</div>@endif
                        @if($orcamento->empresa->telefone)<div style="font-size:.75rem;color:#9ca3af;">{{ $orcamento->empresa->telefone }}</div>@endif
                    </div>
                </div>
                {{-- Dados do orçamento --}}
                <div style="text-align:right;">
                    <div style="font-size:1.3rem;font-weight:800;color:#e63946;font-family:'DM Mono',monospace;">{{ $orcamento->numero }}</div>
                    <div style="font-size:.75rem;color:#9ca3af;">Emitido em {{ $orcamento->created_at->format('d/m/Y') }}</div>
                    @if($orcamento->validade)
                        <div style="font-size:.75rem;color:{{ \Carbon\Carbon::parse($orcamento->validade)->isPast() ? '#ef4444' : '#9ca3af' }};">
                            Válido até {{ \Carbon\Carbon::parse($orcamento->validade)->format('d/m/Y') }}
                        </div>
                    @endif
                </div>
            </div>

            {{-- Infos rápidas --}}
            <div class="info-grid">
                @if($orcamento->cliente)
                <div class="info-item">
                    <span class="label">Cliente</span>
                    <span class="value">{{ $orcamento->cliente->nome_completo ?? $orcamento->cliente->razao_social }}</span>
                    @if($orcamento->cliente->cpf || $orcamento->cliente->cnpj)
                        <span style="font-size:.72rem;color:#9ca3af;font-family:'DM Mono',monospace;">{{ $orcamento->cliente->cpf ?? $orcamento->cliente->cnpj }}</span>
                    @endif
                </div>
                @endif

                @if($orcamento->veiculo)
                <div class="info-item">
                    <span class="label">Veículo</span>
                    <span class="value" style="font-family:'DM Mono',monospace;font-weight:700;">{{ $orcamento->veiculo->placa }}</span>
                    <span style="font-size:.75rem;color:#9ca3af;display:block;">{{ $orcamento->veiculo->marca }} {{ $orcamento->veiculo->modelo }} {{ $orcamento->veiculo->ano_modelo }}</span>
                </div>
                @endif

                @if($orcamento->tecnico)
                <div class="info-item">
                    <span class="label">Técnico</span>
                    <span class="value">{{ $orcamento->tecnico->nome_completo }}</span>
                </div>
                @endif

                <div class="info-item">
                    <span class="label">Valor Total</span>
                    <span class="value" style="font-size:1.1rem;font-weight:700;color:#e63946;">
                        R$ {{ number_format($orcamento->valor_total, 2, ',', '.') }}
                    </span>
                </div>
            </div>
        </div>

        {{-- Produtos --}}
        @if($orcamento->produtos->count() > 0)
        <div class="section-card">
            <div class="section-card__header">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="#e63946" stroke-width="2"><path d="M14 2H6a2 2 0 00-2 2v16a2 2 0 002 2h12a2 2 0 002-2V8z"/><polyline points="14 2 14 8 20 8"/></svg>
                <span style="font-size:.88rem;font-weight:600;">Produtos ({{ $orcamento->produtos->count() }})</span>
            </div>
            <div class="section-card__body">
                <table class="itens-table">
                    <thead>
                        <tr>
                            <th>Produto</th>
                            <th style="text-align:center;width:70px;">Qtd</th>
                            <th style="text-align:right;width:110px;">Unit.</th>
                            <th style="text-align:right;width:90px;">Desc.</th>
                            <th style="text-align:right;width:110px;">Subtotal</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($orcamento->produtos as $item)
                        <tr>
                            <td>
                                <div style="font-weight:500;">{{ $item->produto?->titulo ?? '—' }}</div>
                                @if($item->produto?->codigo_fabricante)
                                    <div style="font-size:.72rem;color:#9ca3af;font-family:'DM Mono',monospace;">{{ $item->produto->codigo_fabricante }}</div>
                                @endif
                                @if($item->tecnico)
                                    <div style="font-size:.72rem;color:#6b7280;">🔧 {{ $item->tecnico->nome_completo }}</div>
                                @endif
                            </td>
                            <td style="text-align:center;">
                                {{ number_format($item->quantidade, $item->quantidade == intval($item->quantidade) ? 0 : 3, ',', '.') }}
                            </td>
                            <td style="text-align:right;">R$ {{ number_format($item->preco_unitario, 2, ',', '.') }}</td>
                            <td style="text-align:right;color:{{ $item->desconto > 0 ? '#ef4444' : '#d1d5db' }};">
                                {{ $item->desconto > 0 ? '- R$ ' . number_format($item->desconto, 2, ',', '.') : '—' }}
                            </td>
                            <td style="text-align:right;font-weight:600;">R$ {{ number_format($item->subtotal, 2, ',', '.') }}</td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
        @endif

        {{-- Serviços --}}
        @if($orcamento->servicos->count() > 0)
        <div class="section-card">
            <div class="section-card__header">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="#e63946" stroke-width="2"><path d="M14.7 6.3a1 1 0 000 1.4l1.6 1.6a1 1 0 001.4 0l3.77-3.77a6 6 0 01-7.94 7.94l-6.91 6.91a2.12 2.12 0 01-3-3l6.91-6.91a6 6 0 017.94-7.94l-3.76 3.76z"/></svg>
                <span style="font-size:.88rem;font-weight:600;">Serviços ({{ $orcamento->servicos->count() }})</span>
            </div>
            <div class="section-card__body">
                <table class="itens-table">
                    <thead>
                        <tr>
                            <th>Serviço</th>
                            <th style="text-align:center;width:70px;">Qtd</th>
                            <th style="text-align:right;width:110px;">Unit.</th>
                            <th style="text-align:right;width:90px;">Desc.</th>
                            <th style="text-align:right;width:110px;">Subtotal</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($orcamento->servicos as $item)
                        <tr>
                            <td>
                                <div style="font-weight:500;">{{ $item->servico?->titulo ?? '—' }}</div>
                                @if($item->tecnico)
                                    <div style="font-size:.72rem;color:#6b7280;">🔧 {{ $item->tecnico->nome_completo }}</div>
                                @endif
                            </td>
                            <td style="text-align:center;">{{ number_format($item->quantidade, 0, ',', '.') }}</td>
                            <td style="text-align:right;">R$ {{ number_format($item->preco_unitario, 2, ',', '.') }}</td>
                            <td style="text-align:right;color:{{ $item->desconto > 0 ? '#ef4444' : '#d1d5db' }};">
                                {{ $item->desconto > 0 ? '- R$ ' . number_format($item->desconto, 2, ',', '.') : '—' }}
                            </td>
                            <td style="text-align:right;font-weight:600;">R$ {{ number_format($item->subtotal, 2, ',', '.') }}</td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
        @endif

        {{-- Observações --}}
        @if($orcamento->detalhes)
        <div class="section-card">
            <div class="section-card__header">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="#9ca3af" stroke-width="2"><path d="M14 2H6a2 2 0 00-2 2v16a2 2 0 002 2h12a2 2 0 002-2V8z"/><polyline points="14 2 14 8 20 8"/><line x1="16" y1="13" x2="8" y2="13"/><line x1="16" y1="17" x2="8" y2="17"/></svg>
                <span style="font-size:.88rem;font-weight:600;">Observações</span>
            </div>
            <div style="padding:16px 20px;">
                <p style="font-size:.84rem;color:#374151;line-height:1.7;white-space:pre-line;">{{ $orcamento->detalhes }}</p>
            </div>
        </div>
        @endif

    </div>

    {{-- Coluna lateral --}}
    <div style="display:flex;flex-direction:column;gap:16px;position:sticky;top:90px;" class="no-print">

        {{-- Resumo financeiro --}}
        <div class="section-card" style="overflow:visible;">
            <div class="section-card__header">
                <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="#e63946" stroke-width="2"><line x1="12" y1="1" x2="12" y2="23"/><path d="M17 5H9.5a3.5 3.5 0 000 7h5a3.5 3.5 0 010 7H6"/></svg>
                <span style="font-size:.85rem;font-weight:600;">Resumo</span>
            </div>
            <div style="padding:16px 20px;">
                @php
                    $subProd = $orcamento->produtos->sum('subtotal');
                    $subSvc  = $orcamento->servicos->sum('subtotal');
                    $sub     = $subProd + $subSvc;
                    $desc    = $sub * ($orcamento->desconto_percentual / 100);
                @endphp

                @if($subProd > 0)
                <div class="total-row">
                    <span>Produtos</span>
                    <span>R$ {{ number_format($subProd, 2, ',', '.') }}</span>
                </div>
                @endif
                @if($subSvc > 0)
                <div class="total-row">
                    <span>Serviços</span>
                    <span>R$ {{ number_format($subSvc, 2, ',', '.') }}</span>
                </div>
                @endif
                @if($orcamento->frete > 0)
                <div class="total-row" style="color:#10b981;">
                    <span>Frete</span>
                    <span>+ R$ {{ number_format($orcamento->frete, 2, ',', '.') }}</span>
                </div>
                @endif
                @if($orcamento->guincho > 0)
                <div class="total-row" style="color:#10b981;">
                    <span>Guincho</span>
                    <span>+ R$ {{ number_format($orcamento->guincho, 2, ',', '.') }}</span>
                </div>
                @endif
                @if($desc > 0)
                <div class="total-row" style="color:#ef4444;">
                    <span>Desconto ({{ $orcamento->desconto_percentual }}%)</span>
                    <span>- R$ {{ number_format($desc, 2, ',', '.') }}</span>
                </div>
                @endif
                @if($orcamento->juros > 0)
                <div class="total-row" style="color:#f59e0b;">
                    <span>Juros</span>
                    <span>+ R$ {{ number_format($orcamento->juros, 2, ',', '.') }}</span>
                </div>
                @endif
                <div class="total-row grande">
                    <span>Total</span>
                    <span>R$ {{ number_format($orcamento->valor_total, 2, ',', '.') }}</span>
                </div>
            </div>
        </div>

        {{-- Status e assinatura --}}
        <div class="section-card">
            <div class="section-card__header">
                <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="#9ca3af" stroke-width="2"><polyline points="9 11 12 14 22 4"/><path d="M21 12v7a2 2 0 01-2 2H5a2 2 0 01-2-2V5a2 2 0 012-2h11"/></svg>
                <span style="font-size:.85rem;font-weight:600;">Status de Aprovação</span>
            </div>
            <div style="padding:16px 20px;">

                {{-- Timeline de status --}}
                <div class="timeline-item">
                    <div>
                        <div class="timeline-dot" style="background:#10b981;"></div>
                        <div class="timeline-line" style="height:32px;"></div>
                    </div>
                    <div>
                        <div style="font-size:.8rem;font-weight:600;color:#374151;">Orçamento criado</div>
                        <div style="font-size:.72rem;color:#9ca3af;">{{ $orcamento->created_at->format('d/m/Y H:i') }}</div>
                    </div>
                </div>

                <div class="timeline-item">
                    <div>
                        <div class="timeline-dot" style="background:{{ $orcamento->assinado_em ? '#10b981' : '#e5e7eb' }};"></div>
                        @if($orcamento->status === 'aguardando')
                        <div class="timeline-line" style="height:32px;"></div>
                        @endif
                    </div>
                    <div>
                        @if($orcamento->assinado_em)
                            <div style="font-size:.8rem;font-weight:600;color:#374151;">
                                {{ $orcamento->status === 'aprovado' ? '✅ Aprovado pelo cliente' : '❌ Recusado pelo cliente' }}
                            </div>
                            <div style="font-size:.72rem;color:#9ca3af;">{{ $orcamento->assinado_em->format('d/m/Y H:i') }}</div>
                        @elseif($orcamento->status === 'aguardando')
                            <div style="font-size:.8rem;color:#9ca3af;">⏳ Aguardando resposta do cliente</div>
                        @else
                            <div style="font-size:.8rem;color:#9ca3af;">Não respondido</div>
                        @endif
                    </div>
                </div>

                @if($orcamento->status === 'aguardando')
                <div class="timeline-item">
                    <div><div class="timeline-dot" style="background:#e5e7eb;"></div></div>
                    <div><div style="font-size:.8rem;color:#d1d5db;">Conclusão pendente</div></div>
                </div>
                @endif

                {{-- Assinatura digital --}}
                @if($orcamento->assinatura && $orcamento->status === 'aprovado')
                <div style="margin-top:12px;padding-top:12px;border-top:1px solid #f1f5f9;">
                    <div style="font-size:.72rem;font-weight:600;color:#9ca3af;text-transform:uppercase;letter-spacing:.05em;margin-bottom:6px;">Assinatura Digital</div>
                    <img src="{{ $orcamento->assinatura }}" alt="Assinatura digital" class="assinatura-img">
                </div>
                @endif

            </div>
        </div>

        {{-- Link de aprovação --}}
        @if($orcamento->link_aprovacao && $orcamento->status === 'aguardando')
        <div style="background:rgba(37,211,102,.06);border:1px solid rgba(37,211,102,.2);border-radius:12px;padding:14px 16px;">
            <p style="font-size:.78rem;font-weight:600;color:#065f46;margin-bottom:8px;">🔗 Link de aprovação</p>
            <div style="background:#fff;border:1px solid #e5e7eb;border-radius:8px;padding:8px 10px;font-size:.68rem;font-family:'DM Mono',monospace;color:#374151;word-break:break-all;margin-bottom:8px;">
                {{ $orcamento->link_aprovacao }}
            </div>
            <button onclick="copiarLink('{{ $orcamento->link_aprovacao }}')"
                    class="btn btn--secondary btn--sm" style="width:100%;justify-content:center;">
                <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="9" y="9" width="13" height="13" rx="2"/><path d="M5 15H4a2 2 0 01-2-2V4a2 2 0 012-2h9a2 2 0 012 2v1"/></svg>
                Copiar link
            </button>
        </div>
        @endif

        {{-- Ações --}}
        <div style="display:flex;flex-direction:column;gap:8px;">
            @if($orcamento->status === 'aguardando')
            <button class="btn btn--secondary btn--sm" onclick="cancelarOrcamento({{ $orcamento->id }}, '{{ $orcamento->numero }}')"
                    style="color:#ef4444;border-color:#fca5a5;">
                <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><line x1="15" y1="9" x2="9" y2="15"/><line x1="9" y1="9" x2="15" y2="15"/></svg>
                Cancelar Orçamento
            </button>
            @endif
            @if($orcamento->status !== 'aprovado')
            <button class="btn btn--secondary btn--sm" style="color:#ef4444;"
                    onclick="excluirOrcamento({{ $orcamento->id }}, '{{ $orcamento->numero }}', '{{ $orcamento->status }}')">
                <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="3 6 5 6 21 6"/><path d="M19 6l-1 14H6L5 6"/><path d="M9 6V4h6v2"/></svg>
                Excluir
            </button>
            @endif
        </div>

    </div>
</div>

{{-- Modal de edição (reutiliza o mesmo modal da index) --}}
@include('orcamentos.modal-form')

@pushOnce('scripts')
<script>
// Técnicos para o modal de edição
const _tecnicos = @json($tecnicos ?? []);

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
    if (s) {
        alerta('success', data.mensagem);
        setTimeout(() => window.location.href = '{{ route("orcamentos.index") }}', 1200);
    } else {
        alerta('error', data.mensagem);
    }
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

function copiarLink(link) {
    navigator.clipboard.writeText(link)
        .then(() => alerta('success', 'Link copiado para a área de transferência!'))
        .catch(() => {
            // Fallback para browsers sem clipboard API
            const el = document.createElement('textarea');
            el.value = link;
            document.body.appendChild(el);
            el.select();
            document.execCommand('copy');
            document.body.removeChild(el);
            alerta('success', 'Link copiado!');
        });
}

// Init Select2 no modal
document.addEventListener('DOMContentLoaded', () => {
    if (typeof $.fn.select2 !== 'undefined') {
        $('#orc-cliente').select2({
            language: 'pt-BR',
            width: '100%',
            dropdownParent: $('#modal-orcamento'),
            ajax: {
                url: '/clientes/buscar',
                dataType: 'json',
                delay: 300,
                data: p => ({ q: p.term }),
                processResults: d => ({ results: d.results }),
                cache: true,
            },
            minimumInputLength: 2,
            placeholder: 'Buscar cliente...',
        }).on('change', function() {
            carregarVeiculosOrc(this.value);
        });
    }
});
</script>
@endPushOnce

@endsection
