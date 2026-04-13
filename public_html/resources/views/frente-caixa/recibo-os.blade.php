<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Recibo OS — {{ $os->numero }}</title>
    <style>
        *{box-sizing:border-box;margin:0;padding:0;}
        body{font-family:-apple-system,BlinkMacSystemFont,'Segoe UI',sans-serif;background:#fff;color:#111827;font-size:13px;}
        .page{max-width:680px;margin:0 auto;padding:20px 18px;}
        .header{display:flex;justify-content:space-between;align-items:flex-start;padding-bottom:14px;border-bottom:2px solid #e63946;margin-bottom:16px;}
        .empresa-nome{font-size:1.05rem;font-weight:700;}
        .recibo-title{font-size:1.6rem;font-weight:800;color:#e63946;font-family:monospace;}
        .info-grid{display:grid;grid-template-columns:repeat(3,1fr);gap:10px;background:#f9fafb;border-radius:8px;padding:12px;margin-bottom:14px;}
        .info-item .lbl{font-size:.62rem;font-weight:700;text-transform:uppercase;letter-spacing:.06em;color:#9ca3af;display:block;}
        .info-item .val{font-size:.84rem;font-weight:600;margin-top:1px;}
        table{width:100%;border-collapse:collapse;margin-bottom:14px;}
        th{font-size:.65rem;font-weight:700;text-transform:uppercase;letter-spacing:.04em;color:#6b7280;padding:7px 8px;border-bottom:2px solid #e5e7eb;text-align:left;}
        td{padding:8px 8px;border-bottom:1px dotted #f9fafb;font-size:.82rem;vertical-align:middle;}
        .subtab-header{font-size:.68rem;font-weight:700;text-transform:uppercase;letter-spacing:.05em;color:#9ca3af;margin:14px 0 6px;}
        .total-box{display:flex;flex-direction:column;align-items:flex-end;gap:3px;background:#f9fafb;border-radius:8px;padding:12px 16px;margin-bottom:16px;}
        .total-row{display:flex;justify-content:space-between;width:240px;font-size:.82rem;color:#6b7280;}
        .total-final{font-size:1.2rem;font-weight:800;color:#e63946;border-top:1px solid #e5e7eb;padding-top:8px;margin-top:4px;width:240px;display:flex;justify-content:space-between;}
        .signatures{display:grid;grid-template-columns:1fr 1fr;gap:30px;margin-top:32px;}
        .sig-line{border-top:1px solid #374151;text-align:center;padding-top:4px;font-size:.7rem;color:#6b7280;margin-top:36px;}
        @media print{.no-print{display:none!important;}.page{max-width:100%;padding:12px 10px;}body{font-size:11px;}}
    </style>
</head>
<body>

<div class="no-print" style="background:#1e2535;color:#fff;padding:8px 16px;display:flex;justify-content:space-between;align-items:center;">
    <span style="font-size:.82rem;">Recibo — OS {{ $os->numero }}</span>
    <div style="display:flex;gap:8px;">
        <button onclick="window.print()" style="background:#e63946;color:#fff;border:none;padding:5px 14px;border-radius:6px;cursor:pointer;font-size:.8rem;">🖨 Imprimir</button>
        <button onclick="window.close()" style="background:rgba(255,255,255,.15);color:#fff;border:none;padding:5px 14px;border-radius:6px;cursor:pointer;font-size:.8rem;">Fechar</button>
    </div>
</div>

<div class="page">

    {{-- Cabeçalho --}}
    <div class="header">
        <div>
            <div class="empresa-nome">{{ $os->empresa?->nome_fantasia ?? $os->empresa?->razao_social }}</div>
            @if($os->empresa?->cnpj) <div style="font-size:.72rem;color:#9ca3af;font-family:monospace;">{{ $os->empresa->cnpj }}</div> @endif
            @if($os->empresa?->telefone) <div style="font-size:.72rem;color:#9ca3af;">{{ $os->empresa->telefone }}</div> @endif
        </div>
        <div style="text-align:right;">
            <div style="font-size:.62rem;color:#9ca3af;text-transform:uppercase;letter-spacing:.06em;">Recibo de Ordem de Serviço</div>
            <div class="recibo-title">{{ $os->numero }}</div>
            <div style="font-size:.72rem;color:#9ca3af;">{{ now()->format('d/m/Y H:i') }}</div>
        </div>
    </div>

    {{-- Dados gerais --}}
    <div class="info-grid">
        <div class="info-item">
            <span class="lbl">Cliente</span>
            <span class="val">{{ $os->cliente?->nome_completo ?? $os->cliente?->razao_social ?? '—' }}</span>
        </div>
        @if($os->veiculo)
        <div class="info-item">
            <span class="lbl">Veículo / Placa</span>
            <span class="val" style="font-family:monospace;font-weight:700;">{{ $os->veiculo->placa }}</span>
            <span style="font-size:.72rem;color:#9ca3af;">{{ $os->veiculo->marca }} {{ $os->veiculo->modelo }}</span>
        </div>
        @endif
        @if($os->tecnico)
        <div class="info-item">
            <span class="lbl">Técnico</span>
            <span class="val">{{ $os->tecnico->nome_completo }}</span>
        </div>
        @endif
        <div class="info-item">
            <span class="lbl">Abertura</span>
            <span class="val">{{ $os->created_at->format('d/m/Y H:i') }}</span>
        </div>
        <div class="info-item">
            <span class="lbl">Status</span>
            <span class="val" style="color:{{ $os->statusOs?->cor ?? '#9ca3af' }};">{{ $os->statusOs?->nome ?? '—' }}</span>
        </div>
        @if($os->km)
        <div class="info-item">
            <span class="lbl">KM</span>
            <span class="val">{{ number_format($os->km, 0, ',', '.') }} km</span>
        </div>
        @endif
    </div>

    {{-- Produtos --}}
    @if($os->produtos->count() > 0)
    <div class="subtab-header">🔩 Peças / Produtos</div>
    <table>
        <thead><tr>
            <th>Descrição</th>
            <th style="text-align:center;width:50px;">Qtd</th>
            <th style="text-align:right;width:90px;">Unitário</th>
            <th style="text-align:right;width:90px;">Subtotal</th>
        </tr></thead>
        <tbody>
            @foreach($os->produtos as $item)
            <tr>
                <td>{{ $item->produto?->titulo ?? '—' }}</td>
                <td style="text-align:center;">{{ number_format($item->quantidade, 0, ',', '.') }}</td>
                <td style="text-align:right;">R$ {{ number_format($item->preco_unitario, 2, ',', '.') }}</td>
                <td style="text-align:right;font-weight:600;">R$ {{ number_format($item->subtotal, 2, ',', '.') }}</td>
            </tr>
            @endforeach
        </tbody>
    </table>
    @endif

    {{-- Serviços --}}
    @if($os->servicos->count() > 0)
    <div class="subtab-header">🔧 Serviços</div>
    <table>
        <thead><tr>
            <th>Descrição</th>
            <th style="text-align:center;width:50px;">Qtd</th>
            <th style="text-align:right;width:90px;">Unitário</th>
            <th style="text-align:right;width:90px;">Subtotal</th>
        </tr></thead>
        <tbody>
            @foreach($os->servicos as $item)
            <tr>
                <td>{{ $item->servico?->titulo ?? '—' }}</td>
                <td style="text-align:center;">{{ number_format($item->quantidade, 0, ',', '.') }}</td>
                <td style="text-align:right;">R$ {{ number_format($item->preco_unitario, 2, ',', '.') }}</td>
                <td style="text-align:right;font-weight:600;">R$ {{ number_format($item->subtotal, 2, ',', '.') }}</td>
            </tr>
            @endforeach
        </tbody>
    </table>
    @endif

    {{-- Itens avulsos --}}
    @if($os->avulsos->count() > 0)
    <div class="subtab-header">📦 Itens Avulsos</div>
    <table>
        <tbody>
            @foreach($os->avulsos as $item)
            <tr>
                <td>{{ $item->descricao }}</td>
                <td style="text-align:center;width:50px;">{{ number_format($item->quantidade, 0, ',', '.') }}</td>
                <td style="text-align:right;width:90px;">R$ {{ number_format($item->preco_unitario, 2, ',', '.') }}</td>
                <td style="text-align:right;width:90px;font-weight:600;">R$ {{ number_format($item->subtotal, 2, ',', '.') }}</td>
            </tr>
            @endforeach
        </tbody>
    </table>
    @endif

    {{-- Totais --}}
    @php
        $sub = $os->produtos->sum('subtotal') + $os->servicos->sum('subtotal') + $os->avulsos->sum('subtotal');
        $desc = $sub * ($os->desconto_percentual / 100);
    @endphp
    <div class="total-box">
        @if($os->frete > 0)
        <div class="total-row"><span>Frete</span><span>+ R$ {{ number_format($os->frete, 2, ',', '.') }}</span></div>
        @endif
        @if($os->guincho > 0)
        <div class="total-row"><span>Guincho</span><span>+ R$ {{ number_format($os->guincho, 2, ',', '.') }}</span></div>
        @endif
        @if($desc > 0)
        <div class="total-row" style="color:#ef4444;"><span>Desconto ({{ $os->desconto_percentual }}%)</span><span>- R$ {{ number_format($desc, 2, ',', '.') }}</span></div>
        @endif
        <div class="total-final">
            <span>TOTAL</span>
            <span>R$ {{ number_format($os->valor_total, 2, ',', '.') }}</span>
        </div>
    </div>

    {{-- Observações/Garantia --}}
    @if($os->detalhes)
    <div style="background:#f9fafb;border-radius:8px;padding:10px 12px;margin-bottom:14px;font-size:.8rem;color:#374151;">
        <strong style="font-size:.68rem;text-transform:uppercase;color:#9ca3af;letter-spacing:.05em;">Descrição do Serviço</strong><br>
        {{ $os->detalhes }}
    </div>
    @endif

    {{-- Assinaturas --}}
    <div class="signatures">
        <div><div class="sig-line">Assinatura do Cliente</div></div>
        <div><div class="sig-line">Responsável Técnico</div></div>
    </div>

    <div style="text-align:center;margin-top:20px;font-size:.65rem;color:#d1d5db;">
        ERParts · {{ $os->empresa?->nome_fantasia ?? '' }} · {{ now()->format('d/m/Y H:i') }}
    </div>
</div>

<script>window.addEventListener('load', () => window.print());</script>
</body>
</html>
