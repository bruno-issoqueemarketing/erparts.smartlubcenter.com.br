<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Romaneio PDV {{ $pdv->numero }}</title>
    <style>
        *{box-sizing:border-box;margin:0;padding:0;}
        body{font-family:-apple-system,BlinkMacSystemFont,'Segoe UI',sans-serif;color:#111827;font-size:13px;background:#fff;}
        .page{max-width:780px;margin:0 auto;padding:24px;}
        .header{display:flex;justify-content:space-between;align-items:flex-start;padding-bottom:14px;border-bottom:2px solid #e63946;margin-bottom:18px;}
        .tag{font-size:.65rem;font-weight:700;text-transform:uppercase;letter-spacing:.06em;color:#9ca3af;}
        .romaneio-num{font-size:1.8rem;font-weight:800;color:#e63946;font-family:monospace;}
        .grid-info{display:grid;grid-template-columns:1fr 1fr 1fr;gap:10px;background:#f9fafb;padding:12px;border-radius:8px;margin-bottom:14px;}
        .info-item .label{font-size:.65rem;font-weight:700;text-transform:uppercase;letter-spacing:.05em;color:#9ca3af;display:block;}
        .info-item .value{font-size:.86rem;font-weight:600;margin-top:2px;}
        table{width:100%;border-collapse:collapse;margin-bottom:18px;}
        th{font-size:.68rem;font-weight:700;text-transform:uppercase;letter-spacing:.04em;color:#6b7280;padding:8px 10px;border-bottom:2px solid #e5e7eb;background:#f9fafb;text-align:left;}
        td{padding:10px 10px;border-bottom:1px solid #f1f5f9;font-size:.86rem;vertical-align:middle;}
        .check-box{width:20px;height:20px;border:2px solid #374151;border-radius:4px;display:inline-block;}
        .avulso-tag{font-size:.65rem;background:#fef3c7;color:#92400e;padding:2px 6px;border-radius:4px;font-weight:700;margin-left:4px;}
        .footer{display:flex;justify-content:space-between;margin-top:24px;padding-top:14px;border-top:1px solid #e5e7eb;}
        .assinatura{width:200px;border-top:1px solid #374151;text-align:center;padding-top:4px;font-size:.7rem;color:#6b7280;margin-top:40px;}
        @media print{.no-print{display:none!important;}body{font-size:12px;}.page{padding:14px;}}
    </style>
</head>
<body>

<div class="no-print" style="background:#1e2535;color:#fff;padding:10px 20px;display:flex;justify-content:space-between;align-items:center;">
    <span>Romaneio PDV — Separação de Peças</span>
    <div style="display:flex;gap:8px;">
        <button onclick="window.print()" style="background:#e63946;color:#fff;border:none;padding:6px 16px;border-radius:6px;cursor:pointer;font-size:.82rem;">🖨 Imprimir</button>
        <button onclick="window.close()" style="background:rgba(255,255,255,.15);color:#fff;border:none;padding:6px 16px;border-radius:6px;cursor:pointer;font-size:.82rem;">Fechar</button>
    </div>
</div>

<div class="page">
    <div class="header">
        <div>
            <div style="font-size:1.1rem;font-weight:700;">{{ $pdv->empresa?->nome_fantasia ?? $pdv->empresa?->razao_social }}</div>
            <div class="tag">Romaneio de Separação — Frente de Caixa</div>
        </div>
        <div style="text-align:right;">
            <div class="romaneio-num">{{ $pdv->numero }}</div>
            <div class="tag">{{ now()->format('d/m/Y H:i') }}</div>
        </div>
    </div>

    <div class="grid-info">
        <div class="info-item">
            <span class="label">Cliente</span>
            <span class="value">{{ $pdv->cliente?->nome_completo ?? 'Balcão' }}</span>
        </div>
        <div class="info-item">
            <span class="label">Operador</span>
            <span class="value">{{ $pdv->usuario?->nome_completo ?? '—' }}</span>
        </div>
        <div class="info-item">
            <span class="label">Data / Hora</span>
            <span class="value">{{ $pdv->created_at->format('d/m/Y H:i') }}</span>
        </div>
        @if($pdv->numero_pedido_compra)
        <div class="info-item">
            <span class="label">Pedido de Compra</span>
            <span class="value" style="color:#e63946;">{{ $pdv->numero_pedido_compra }}</span>
        </div>
        @endif
        <div class="info-item">
            <span class="label">Total da Venda</span>
            <span class="value" style="color:#e63946;">R$ {{ number_format($pdv->valor_total, 2, ',', '.') }}</span>
        </div>
        @if($pdv->observacoes)
        <div class="info-item" style="grid-column:1/-1;">
            <span class="label">Observações</span>
            <span class="value">{{ $pdv->observacoes }}</span>
        </div>
        @endif
    </div>

    {{-- Produtos cadastrados --}}
    @if($pdv->produtos->count() > 0)
    <div class="tag" style="margin-bottom:8px;">Produtos cadastrados ({{ $pdv->produtos->count() }})</div>
    <table>
        <thead>
            <tr>
                <th style="width:36px;">#</th>
                <th>Produto</th>
                <th style="width:80px;">Código</th>
                <th style="width:70px;text-align:center;">Qtd</th>
                <th style="width:90px;text-align:right;">Unit.</th>
                <th style="width:90px;text-align:right;">Total</th>
                <th style="width:55px;text-align:center;">Separ.</th>
            </tr>
        </thead>
        <tbody>
            @foreach($pdv->produtos as $i => $item)
            <tr>
                <td style="font-weight:700;color:#9ca3af;">{{ $i + 1 }}</td>
                <td>
                    <div style="font-weight:500;">{{ $item->produto?->titulo }}</div>
                    @if($item->produto?->prateleira)
                        <div style="font-size:.7rem;color:#9ca3af;">📍 Prateleira: {{ $item->produto->prateleira }}</div>
                    @endif
                </td>
                <td style="font-family:monospace;font-size:.78rem;color:#374151;">{{ $item->produto?->codigo_fabricante ?? '—' }}</td>
                <td style="text-align:center;font-weight:700;font-size:1.05rem;">{{ number_format($item->quantidade, 0, ',', '.') }}</td>
                <td style="text-align:right;">R$ {{ number_format($item->preco_unitario, 2, ',', '.') }}</td>
                <td style="text-align:right;font-weight:600;">R$ {{ number_format($item->subtotal, 2, ',', '.') }}</td>
                <td style="text-align:center;"><span class="check-box"></span></td>
            </tr>
            @endforeach
        </tbody>
    </table>
    @endif

    {{-- Itens avulsos --}}
    @if($pdv->avulsos->count() > 0)
    <div class="tag" style="margin-bottom:8px;">Itens avulsos (sem cadastro) — {{ $pdv->avulsos->count() }}</div>
    <table>
        <thead>
            <tr>
                <th style="width:36px;">#</th>
                <th>Descrição</th>
                <th style="width:70px;text-align:center;">Qtd</th>
                <th style="width:90px;text-align:right;">Unit.</th>
                <th style="width:90px;text-align:right;">Total</th>
                <th style="width:55px;text-align:center;">OK</th>
            </tr>
        </thead>
        <tbody>
            @foreach($pdv->avulsos as $i => $item)
            <tr style="background:#fffbeb;">
                <td style="font-weight:700;color:#9ca3af;">{{ $i + 1 }}</td>
                <td>{{ $item->descricao }} <span class="avulso-tag">AVULSO</span></td>
                <td style="text-align:center;font-weight:700;">{{ number_format($item->quantidade, 0, ',', '.') }}</td>
                <td style="text-align:right;">R$ {{ number_format($item->preco_unitario, 2, ',', '.') }}</td>
                <td style="text-align:right;font-weight:600;">R$ {{ number_format($item->subtotal, 2, ',', '.') }}</td>
                <td style="text-align:center;"><span class="check-box"></span></td>
            </tr>
            @endforeach
        </tbody>
    </table>
    @endif

    {{-- Totais --}}
    <div style="background:#f9fafb;border-radius:8px;padding:12px 16px;max-width:320px;margin-left:auto;margin-bottom:20px;">
        @php
            $sub = $pdv->produtos->sum('subtotal') + $pdv->avulsos->sum('subtotal');
        @endphp
        <div style="display:flex;justify-content:space-between;font-size:.82rem;color:#6b7280;padding:3px 0;">
            <span>Subtotal</span><span>R$ {{ number_format($sub, 2, ',', '.') }}</span>
        </div>
        @if($pdv->desconto > 0)
        <div style="display:flex;justify-content:space-between;font-size:.82rem;color:#ef4444;padding:3px 0;">
            <span>Desconto</span><span>- R$ {{ number_format($pdv->desconto, 2, ',', '.') }}</span>
        </div>
        @endif
        @if($pdv->taxa_operadora > 0)
        <div style="display:flex;justify-content:space-between;font-size:.82rem;color:#f59e0b;padding:3px 0;">
            <span>Taxa Operadora</span><span>+ R$ {{ number_format($pdv->taxa_operadora, 2, ',', '.') }}</span>
        </div>
        @endif
        <div style="height:1px;background:#e5e7eb;margin:6px 0;"></div>
        <div style="display:flex;justify-content:space-between;font-weight:800;font-size:1rem;color:#e63946;">
            <span>TOTAL</span><span>R$ {{ number_format($pdv->valor_total, 2, ',', '.') }}</span>
        </div>
    </div>

    <div class="footer">
        <div><div class="assinatura">Responsável pelo Almoxarifado</div></div>
        <div><div class="assinatura">Caixa / Vendedor</div></div>
        <div style="font-size:.65rem;color:#9ca3af;margin-top:50px;text-align:right;">
            ERParts — {{ $pdv->numero }}<br>
            {{ now()->format('d/m/Y H:i') }}
        </div>
    </div>
</div>

<script>window.addEventListener('load', () => window.print());</script>
</body>
</html>
