<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Recibo — {{ $venda->numero }}</title>
    <style>
        *{box-sizing:border-box;margin:0;padding:0;}
        body{font-family:-apple-system,BlinkMacSystemFont,'Segoe UI',sans-serif;background:#fff;color:#111827;}
        /* ── Layout 58mm (bobina térmica) ou A4 ─── */
        .page{max-width:380px;margin:0 auto;padding:16px 14px;}
        .center{text-align:center;}
        .empresa-nome{font-size:1rem;font-weight:700;text-transform:uppercase;letter-spacing:.04em;}
        .empresa-info{font-size:.7rem;color:#6b7280;line-height:1.8;}
        .divider{border:none;border-top:1px dashed #374151;margin:10px 0;}
        .numero{font-size:1.4rem;font-weight:800;font-family:monospace;color:#e63946;text-align:center;margin:6px 0;}
        .info-row{display:flex;justify-content:space-between;font-size:.78rem;padding:3px 0;border-bottom:1px dotted #f1f5f9;}
        .info-row:last-child{border-bottom:none;}
        .label{color:#6b7280;}
        table{width:100%;border-collapse:collapse;font-size:.75rem;margin:8px 0;}
        th{text-align:left;color:#9ca3af;padding:4px 2px;border-bottom:1px solid #e5e7eb;font-weight:600;text-transform:uppercase;font-size:.65rem;}
        td{padding:5px 2px;border-bottom:1px dotted #f9fafb;vertical-align:top;}
        .total-final{font-size:1.2rem;font-weight:800;color:#e63946;text-align:right;padding:10px 0 4px;}
        .rodape{font-size:.68rem;color:#9ca3af;text-align:center;margin-top:14px;line-height:2;}
        .assinatura{width:180px;border-top:1px solid #374151;text-align:center;padding-top:4px;font-size:.65rem;color:#6b7280;margin:40px auto 0;}
        @media print{.no-print{display:none!important;}.page{max-width:100%;padding:8px 6px;}body{font-size:11px;}}
    </style>
</head>
<body>

<div class="no-print" style="background:#1e2535;color:#fff;padding:8px 16px;display:flex;justify-content:space-between;align-items:center;">
    <span style="font-size:.82rem;">Recibo PDV</span>
    <div style="display:flex;gap:8px;">
        <button onclick="window.print()" style="background:#e63946;color:#fff;border:none;padding:5px 14px;border-radius:6px;cursor:pointer;font-size:.8rem;">🖨 Imprimir</button>
        <button onclick="window.close()" style="background:rgba(255,255,255,.15);color:#fff;border:none;padding:5px 14px;border-radius:6px;cursor:pointer;font-size:.8rem;">Fechar</button>
    </div>
</div>

<div class="page">

    {{-- Cabeçalho --}}
    <div class="center" style="padding:8px 0 6px;">
        <div class="empresa-nome">{{ $venda->empresa?->nome_fantasia ?? $venda->empresa?->razao_social }}</div>
        @if($venda->empresa?->cnpj)
        <div class="empresa-info">CNPJ: {{ $venda->empresa->cnpj }}</div>
        @endif
        @if($venda->empresa?->telefone)
        <div class="empresa-info">Tel: {{ $venda->empresa->telefone }}</div>
        @endif
        @if($venda->empresa?->email)
        <div class="empresa-info">{{ $venda->empresa->email }}</div>
        @endif
    </div>

    <hr class="divider">

    <div class="center" style="font-size:.7rem;color:#9ca3af;letter-spacing:.06em;text-transform:uppercase;margin-bottom:2px;">Recibo de Venda</div>
    <div class="numero">{{ $venda->numero }}</div>

    <hr class="divider">

    {{-- Dados --}}
    <div class="info-row">
        <span class="label">Data:</span>
        <span>{{ $venda->created_at->format('d/m/Y H:i') }}</span>
    </div>
    <div class="info-row">
        <span class="label">Operador:</span>
        <span>{{ $venda->usuario?->nome_completo ?? '—' }}</span>
    </div>
    @if($venda->cliente)
    <div class="info-row">
        <span class="label">Cliente:</span>
        <span>{{ $venda->cliente?->nome_completo ?? $venda->cliente?->razao_social }}</span>
    </div>
    @endif
    @if($venda->numero_pedido_compra)
    <div class="info-row">
        <span class="label">PC:</span>
        <span style="font-family:monospace;font-weight:700;">{{ $venda->numero_pedido_compra }}</span>
    </div>
    @endif

    <hr class="divider">

    {{-- Itens --}}
    <table>
        <thead>
            <tr>
                <th>Produto / Serviço</th>
                <th style="text-align:center;width:36px;">Qtd</th>
                <th style="text-align:right;width:65px;">Unit.</th>
                <th style="text-align:right;width:70px;">Total</th>
            </tr>
        </thead>
        <tbody>
            @foreach($venda->produtos as $item)
            <tr>
                <td>{{ $item->produto?->titulo ?? '—' }}</td>
                <td style="text-align:center;">{{ number_format($item->quantidade, 0, ',', '.') }}</td>
                <td style="text-align:right;">{{ number_format($item->preco_unitario, 2, ',', '.') }}</td>
                <td style="text-align:right;font-weight:600;">{{ number_format($item->subtotal, 2, ',', '.') }}</td>
            </tr>
            @endforeach
            @foreach($venda->avulsos as $item)
            <tr style="color:#6b7280;">
                <td>{{ $item->descricao }}</td>
                <td style="text-align:center;">{{ number_format($item->quantidade, 0, ',', '.') }}</td>
                <td style="text-align:right;">{{ number_format($item->preco_unitario, 2, ',', '.') }}</td>
                <td style="text-align:right;font-weight:600;">{{ number_format($item->subtotal, 2, ',', '.') }}</td>
            </tr>
            @endforeach
        </tbody>
    </table>

    <hr class="divider">

    {{-- Totais --}}
    @php
        $sub = $venda->produtos->sum('subtotal') + $venda->avulsos->sum('subtotal');
    @endphp
    @if($venda->desconto > 0)
    <div class="info-row" style="color:#ef4444;">
        <span>Desconto:</span>
        <span>- R$ {{ number_format($venda->desconto, 2, ',', '.') }}</span>
    </div>
    @endif
    @if($venda->taxa_operadora > 0)
    <div class="info-row" style="color:#f59e0b;">
        <span>Taxa Operadora:</span>
        <span>+ R$ {{ number_format($venda->taxa_operadora, 2, ',', '.') }}</span>
    </div>
    @endif
    <div class="total-final">TOTAL: R$ {{ number_format($venda->valor_total, 2, ',', '.') }}</div>

    {{-- Pagamentos --}}
    @if($venda->pagamentos->count() > 0)
    <hr class="divider">
    <div style="font-size:.68rem;color:#9ca3af;text-transform:uppercase;letter-spacing:.05em;margin-bottom:4px;">Forma(s) de Pagamento</div>
    @php
        $labels = ['dinheiro'=>'Dinheiro','pix'=>'Pix','cartao_debito'=>'Débito','cartao_credito'=>'Crédito','boleto'=>'Boleto','cashback'=>'Cashback','fiado'=>'Fiado','vale_credito'=>'Vale Crédito'];
    @endphp
    @foreach($venda->pagamentos as $pag)
    <div class="info-row">
        <span class="label">{{ $labels[$pag->tipo] ?? $pag->tipo }}{{ $pag->parcelas > 1 ? " ({$pag->parcelas}x)" : '' }}:</span>
        <span style="font-weight:600;">R$ {{ number_format($pag->valor, 2, ',', '.') }}</span>
    </div>
    @endforeach
    @endif

    <hr class="divider">

    {{-- Assinatura --}}
    <div class="assinatura">Assinatura do Cliente</div>

    <div class="rodape" style="margin-top:18px;">
        <div>Obrigado pela preferência!</div>
        <div>{{ $venda->empresa?->nome_fantasia ?? '' }}</div>
        <div style="font-size:.62rem;color:#d1d5db;margin-top:4px;">ERParts · {{ now()->format('d/m/Y H:i') }}</div>
    </div>
</div>

<script>window.addEventListener('load', () => window.print());</script>
</body>
</html>
