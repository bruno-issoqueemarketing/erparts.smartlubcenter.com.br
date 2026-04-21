<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Romaneio {{ $pdv->numero }}</title>
    <style>
        /* ── Reset ───────────────────────────────────────────── */
        * { box-sizing: border-box; margin: 0; padding: 0; }

        /* ── Cupom térmico: 80 mm ────────────────────────────── */
        body {
            font-family: 'Courier New', Courier, monospace;
            font-size: 11px;
            color: #000;
            background: #fff;
            width: 302px;          /* 80 mm a 96 dpi */
            margin: 0 auto;
        }

        .cupom {
            width: 100%;
            padding: 6px 4px;
        }

        /* ── Elementos base ──────────────────────────────────── */
        .centro   { text-align: center; }
        .direita  { text-align: right; }
        .negrito  { font-weight: bold; }
        .grande   { font-size: 13px; }
        .pequeno  { font-size: 9px; }

        .linha-sep {
            border: none;
            border-top: 1px dashed #000;
            margin: 5px 0;
        }
        .linha-solida {
            border: none;
            border-top: 1px solid #000;
            margin: 5px 0;
        }

        /* ── Cabeçalho empresa ───────────────────────────────── */
        .empresa-nome {
            font-size: 14px;
            font-weight: bold;
            text-align: center;
            text-transform: uppercase;
            letter-spacing: 1px;
            line-height: 1.3;
        }
        .empresa-sub {
            font-size: 9px;
            text-align: center;
            margin-top: 2px;
        }

        /* ── Título do cupom ─────────────────────────────────── */
        .titulo-cupom {
            font-size: 10px;
            font-weight: bold;
            text-align: center;
            text-transform: uppercase;
            letter-spacing: 2px;
            margin: 4px 0;
        }

        /* ── Info linha ──────────────────────────────────────── */
        .info-linha {
            display: flex;
            justify-content: space-between;
            font-size: 10px;
            line-height: 1.6;
        }
        .info-label { font-weight: bold; }

        /* ── Tabela de itens ─────────────────────────────────── */
        .item-bloco {
            margin: 3px 0;
            font-size: 10px;
            line-height: 1.5;
        }
        .item-nome {
            font-weight: bold;
            word-break: break-word;
        }
        .item-cod {
            font-size: 9px;
            color: #333;
        }
        .item-prateleira {
            font-size: 9px;
        }
        .item-valores {
            display: flex;
            justify-content: space-between;
        }
        .check-box {
            display: inline-block;
            width: 11px;
            height: 11px;
            border: 1.5px solid #000;
            vertical-align: middle;
            margin-right: 4px;
            flex-shrink: 0;
        }
        .item-seq {
            font-size: 9px;
            font-weight: bold;
        }
        .avulso-tag {
            font-size: 8px;
            border: 1px solid #000;
            padding: 0 2px;
            margin-left: 2px;
        }

        /* ── Totais ──────────────────────────────────────────── */
        .total-linha {
            display: flex;
            justify-content: space-between;
            font-size: 10px;
            line-height: 1.7;
        }
        .total-geral {
            display: flex;
            justify-content: space-between;
            font-size: 13px;
            font-weight: bold;
            margin-top: 2px;
        }

        /* ── Pagamentos ──────────────────────────────────────── */
        .pag-linha {
            display: flex;
            justify-content: space-between;
            font-size: 10px;
            line-height: 1.6;
        }

        /* ── Assinatura ──────────────────────────────────────── */
        .assinatura-area {
            margin-top: 16px;
            text-align: center;
            font-size: 9px;
        }
        .assinatura-linha {
            border-top: 1px solid #000;
            margin: 0 10px;
            padding-top: 3px;
        }

        /* ── Rodapé ──────────────────────────────────────────── */
        .rodape {
            font-size: 9px;
            text-align: center;
            margin-top: 6px;
            line-height: 1.5;
        }

        /* ── Barra de ações (apenas tela) ────────────────────── */
        .barra-acoes {
            position: fixed;
            top: 0; left: 0; right: 0;
            background: #1e2535;
            color: #fff;
            padding: 8px 16px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            font-family: sans-serif;
            font-size: 12px;
            z-index: 999;
        }
        .barra-acoes button {
            border: none;
            padding: 5px 14px;
            border-radius: 5px;
            cursor: pointer;
            font-size: 11px;
            margin-left: 6px;
        }
        .btn-imprimir { background: #e63946; color: #fff; }
        .btn-fechar   { background: rgba(255,255,255,.2); color: #fff; }

        /* ── Medidas de impressão ────────────────────────────── */
        @media print {
            .barra-acoes { display: none !important; }
            body {
                width: 80mm;
                margin: 0;
                font-size: 10px;
            }
            .cupom { padding: 0 2mm; }
            @page {
                size: 80mm auto;
                margin: 4mm 0;
            }
        }
    </style>
</head>
<body>

{{-- Barra de ações (só na tela) --}}
<div class="barra-acoes">
    <span>Romaneio {{ $pdv->numero }}</span>
    <div>
        <button class="btn-imprimir" onclick="window.print()">🖨 Imprimir</button>
        <button class="btn-fechar"   onclick="window.close()">Fechar</button>
    </div>
</div>

<div class="cupom" style="margin-top: 48px;">

    {{-- ── Cabeçalho da empresa ─────────────────────────── --}}
    <div class="empresa-nome">{{ $pdv->empresa?->nome_fantasia ?? $pdv->empresa?->razao_social }}</div>

    @php
        $empresa = $pdv->empresa;
        $endereco = collect([
            $empresa?->logradouro,
            $empresa?->numero,
            $empresa?->bairro,
            $empresa?->cidade,
            $empresa?->uf,
        ])->filter()->implode(', ');
    @endphp

    @if($endereco)
        <div class="empresa-sub">{{ $endereco }}</div>
    @endif
    @if($empresa?->telefone)
        <div class="empresa-sub">Tel: {{ $empresa->telefone }}</div>
    @endif
    @if($empresa?->cnpj)
        <div class="empresa-sub">CNPJ: {{ $empresa->cnpj }}</div>
    @endif

    <hr class="linha-solida" style="margin-top:6px;">

    {{-- ── Título ────────────────────────────────────────── --}}
    <div class="titulo-cupom">*** ROMANEIO DE SEPARAÇÃO ***</div>

    <hr class="linha-sep">

    {{-- ── Dados da venda ────────────────────────────────── --}}
    <div class="info-linha">
        <span class="info-label">Número:</span>
        <span class="negrito">{{ $pdv->numero }}</span>
    </div>
    <div class="info-linha">
        <span class="info-label">Data:</span>
        <span>{{ $pdv->created_at->format('d/m/Y H:i') }}</span>
    </div>
    <div class="info-linha">
        <span class="info-label">Operador:</span>
        <span>{{ $pdv->usuario?->nome_completo ?? '—' }}</span>
    </div>
    <div class="info-linha">
        <span class="info-label">Cliente:</span>
        <span>{{ $pdv->cliente?->nome_completo ?? 'Balcão' }}</span>
    </div>
    @if($pdv->numero_pedido_compra)
    <div class="info-linha">
        <span class="info-label">Ped. Compra:</span>
        <span class="negrito">{{ $pdv->numero_pedido_compra }}</span>
    </div>
    @endif

    <hr class="linha-sep">

    {{-- ── Produtos cadastrados ──────────────────────────── --}}
    @if($pdv->produtos->count() > 0)
    <div class="titulo-cupom" style="letter-spacing:0;">ITENS ({{ $pdv->produtos->count() + $pdv->avulsos->count() }})</div>
    <hr class="linha-sep">

    @foreach($pdv->produtos as $i => $item)
    <div class="item-bloco">
        <div style="display:flex;align-items:flex-start;gap:4px;">
            <span class="check-box"></span>
            <div style="flex:1;">
                <div class="item-seq">{{ str_pad($i + 1, 2, '0', STR_PAD_LEFT) }}</div>
                <div class="item-nome">{{ $item->produto?->titulo }}</div>
                @if($item->produto?->codigo_fabricante)
                <div class="item-cod">Cód: {{ $item->produto->codigo_fabricante }}</div>
                @endif
                @if($item->produto?->prateleira)
                <div class="item-prateleira">📍 {{ $item->produto->prateleira }}</div>
                @endif
                <div class="item-valores">
                    <span>{{ number_format($item->quantidade, 0, ',', '.') }} x R$ {{ number_format($item->preco_unitario, 2, ',', '.') }}</span>
                    <span class="negrito">R$ {{ number_format($item->subtotal, 2, ',', '.') }}</span>
                </div>
            </div>
        </div>
    </div>
    @if(!$loop->last || $pdv->avulsos->count() > 0)
    <hr class="linha-sep" style="margin:3px 0;border-style:dotted;">
    @endif
    @endforeach
    @endif

    {{-- ── Itens avulsos ─────────────────────────────────── --}}
    @foreach($pdv->avulsos as $i => $item)
    @php $seq = $pdv->produtos->count() + $i + 1; @endphp
    <div class="item-bloco">
        <div style="display:flex;align-items:flex-start;gap:4px;">
            <span class="check-box"></span>
            <div style="flex:1;">
                <div class="item-seq">{{ str_pad($seq, 2, '0', STR_PAD_LEFT) }}</div>
                <div class="item-nome">
                    {{ $item->descricao }}
                    <span class="avulso-tag">AVULSO</span>
                </div>
                <div class="item-valores">
                    <span>{{ number_format($item->quantidade, 0, ',', '.') }} x R$ {{ number_format($item->preco_unitario, 2, ',', '.') }}</span>
                    <span class="negrito">R$ {{ number_format($item->subtotal, 2, ',', '.') }}</span>
                </div>
            </div>
        </div>
    </div>
    @if(!$loop->last)
    <hr class="linha-sep" style="margin:3px 0;border-style:dotted;">
    @endif
    @endforeach

    <hr class="linha-solida">

    {{-- ── Totais ─────────────────────────────────────────── --}}
    @php $sub = $pdv->produtos->sum('subtotal') + $pdv->avulsos->sum('subtotal'); @endphp

    <div class="total-linha">
        <span>Subtotal</span>
        <span>R$ {{ number_format($sub, 2, ',', '.') }}</span>
    </div>
    @if($pdv->desconto > 0)
    <div class="total-linha">
        <span>Desconto</span>
        <span>- R$ {{ number_format($pdv->desconto, 2, ',', '.') }}</span>
    </div>
    @endif
    @if($pdv->taxa_operadora > 0)
    <div class="total-linha">
        <span>Taxa Operadora</span>
        <span>+ R$ {{ number_format($pdv->taxa_operadora, 2, ',', '.') }}</span>
    </div>
    @endif

    <hr class="linha-sep">

    <div class="total-geral">
        <span>TOTAL</span>
        <span>R$ {{ number_format($pdv->valor_total, 2, ',', '.') }}</span>
    </div>

    @if($pdv->pagamentos->count() > 0)
    <hr class="linha-sep">
    <div class="titulo-cupom" style="letter-spacing:0;font-size:9px;">PAGAMENTO</div>
    @php
        $labelTipo = [
            'dinheiro'       => 'Dinheiro',
            'pix'            => 'PIX',
            'cartao_debito'  => 'Cartão Débito',
            'cartao_credito' => 'Cartão Crédito',
            'boleto'         => 'Boleto',
            'cashback'       => 'Cashback',
            'fiado'          => 'Fiado',
            'vale_credito'   => 'Vale Crédito',
        ];
    @endphp
    @foreach($pdv->pagamentos as $pag)
    <div class="pag-linha">
        <span>
            {{ $labelTipo[$pag->tipo] ?? $pag->tipo }}
            @if($pag->tipo === 'cartao_credito' && $pag->parcelas > 1)
                {{ $pag->parcelas }}x
            @endif
            @if($pag->tipo === 'fiado' && $pag->vencimento_fiado)
                ({{ \Carbon\Carbon::parse($pag->vencimento_fiado)->format('d/m/Y') }})
            @endif
        </span>
        <span>R$ {{ number_format($pag->valor, 2, ',', '.') }}</span>
    </div>
    @endforeach
    @endif

    @if($pdv->observacoes)
    <hr class="linha-sep">
    <div style="font-size:9px;"><span class="negrito">Obs:</span> {{ $pdv->observacoes }}</div>
    @endif

    {{-- ── Assinatura ─────────────────────────────────────── --}}
    <hr class="linha-sep" style="margin-top:14px;">
    <div class="assinatura-area">
        <div class="assinatura-linha">Separado por: ___________________</div>
    </div>

    {{-- ── Rodapé ──────────────────────────────────────────── --}}
    <hr class="linha-sep" style="margin-top:10px;">
    <div class="rodape">
        ERParts — {{ $pdv->numero }}<br>
        {{ now()->format('d/m/Y H:i') }}
    </div>

    {{-- Espaço final para corte do papel --}}
    <div style="height:20px;"></div>

</div>

<script>
    // Aguarda fontes e imprime automaticamente
    window.addEventListener('load', () => {
        setTimeout(() => window.print(), 400);
    });
</script>

</body>
</html>
