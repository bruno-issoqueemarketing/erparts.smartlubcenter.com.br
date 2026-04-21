<!DOCTYPE html>
<html lang="pt-BR">
<head>
<meta charset="UTF-8">
<style>
* { margin: 0; padding: 0; box-sizing: border-box; }
body { font-family: DejaVu Sans, sans-serif; font-size: 11px; color: #111; background: #fff; }

@page { margin: 14mm 14mm 14mm 14mm; }

.header { text-align: center; margin-bottom: 14px; border-bottom: 2px solid #e63946; padding-bottom: 12px; }
.header .empresa { font-size: 16px; font-weight: bold; text-transform: uppercase; color: #1e2535; }
.header .empresa-sub { font-size: 10px; color: #555; margin-top: 3px; }

.titulo { text-align: center; font-size: 13px; font-weight: bold; color: #e63946; margin: 10px 0; text-transform: uppercase; letter-spacing: 1px; }

.info-table { width: 100%; border-collapse: collapse; margin-bottom: 10px; table-layout: fixed; }
.info-table td { padding: 4px 6px; font-size: 10px; word-wrap: break-word; }
.info-table .lbl { font-weight: bold; color: #555; width: 32%; }
.info-table .val { color: #111; width: 68%; }

.sep { border: none; border-top: 1px dashed #bbb; margin: 8px 0; }

.section-title { font-size: 10px; font-weight: bold; text-transform: uppercase; letter-spacing: .5px; color: #777; margin: 8px 0 4px; }

.items-table { width: 100%; border-collapse: collapse; margin-bottom: 8px; table-layout: fixed; }
.items-table col.c-desc { width: 54%; }
.items-table col.c-qtd  { width: 8%;  }
.items-table col.c-unit { width: 19%; }
.items-table col.c-tot  { width: 19%; }
.items-table th { background: #f1f5f9; font-size: 9px; font-weight: bold; text-transform: uppercase; letter-spacing: .3px; color: #555; padding: 5px 6px; text-align: left; border-bottom: 1px solid #ddd; overflow: hidden; }
.items-table th.r { text-align: right; }
.items-table td { padding: 5px 6px; font-size: 10px; border-bottom: 1px solid #f3f4f6; vertical-align: top; word-wrap: break-word; overflow: hidden; }
.items-table td.r { text-align: right; white-space: nowrap; }

.totais-table { width: 100%; border-collapse: collapse; margin-top: 6px; table-layout: fixed; }
.totais-table col.c-lbl { width: 65%; }
.totais-table col.c-val { width: 35%; }
.totais-table td { padding: 3px 6px; font-size: 10px; }
.totais-table .lbl { color: #555; }
.totais-table .val { text-align: right; font-weight: bold; white-space: nowrap; }
.totais-table .grand td { font-size: 13px; font-weight: bold; color: #e63946; border-top: 2px solid #e5e7eb; padding-top: 6px; }

.obs { font-size: 9px; color: #555; margin-top: 6px; word-wrap: break-word; }

.rodape { text-align: center; font-size: 9px; color: #999; margin-top: 16px; border-top: 1px solid #eee; padding-top: 8px; }
</style>
</head>
<body>

    {{-- Cabeçalho --}}
    <div class="header">
        <div class="empresa">{{ $os->empresa?->nome_fantasia ?? $os->empresa?->razao_social }}</div>
        @php
            $empresa = $os->empresa;
            $end = collect([$empresa?->logradouro, $empresa?->numero, $empresa?->bairro, $empresa?->cidade, $empresa?->uf])->filter()->implode(', ');
        @endphp
        @if($end)
        <div class="empresa-sub">{{ $end }}</div>
        @endif
        @if($empresa?->cnpj)
        <div class="empresa-sub">CNPJ: {{ $empresa->cnpj }}</div>
        @endif
        @if($empresa?->telefone)
        <div class="empresa-sub">Tel: {{ $empresa->telefone }}</div>
        @endif
    </div>

    <div class="titulo">Comprovante de Ordem de Serviço</div>

    {{-- Dados da OS --}}
    <table class="info-table">
        <colgroup><col class="c-lbl"><col class="c-val"></colgroup>
        <tr><td class="lbl">Número OS:</td><td class="val"><strong>#{{ $os->numero }}</strong></td></tr>
        <tr><td class="lbl">Data:</td><td class="val">{{ $os->created_at->format('d/m/Y H:i') }}</td></tr>
        <tr><td class="lbl">Status:</td><td class="val">{{ $os->statusOs?->nome ?? '—' }}</td></tr>
        <tr><td class="lbl">Cliente:</td><td class="val">{{ $os->cliente?->nome_completo ?? $os->cliente?->razao_social ?? '—' }}</td></tr>
        @if($os->veiculo)
        <tr><td class="lbl">Veículo:</td><td class="val">{{ $os->veiculo->modelo ?? '' }}{{ $os->veiculo->placa ? ' — '.$os->veiculo->placa : '' }}</td></tr>
        @endif
        @if($os->tecnico)
        <tr><td class="lbl">Técnico:</td><td class="val">{{ $os->tecnico->nome_completo }}</td></tr>
        @endif
        @if($os->previsao_entrega)
        <tr><td class="lbl">Previsão:</td><td class="val">{{ $os->previsao_entrega->format('d/m/Y H:i') }}</td></tr>
        @endif
    </table>

    {{-- Serviços --}}
    @if($os->servicos->count() > 0)
    <hr class="sep">
    <div class="section-title">Serviços</div>
    <table class="items-table">
        <colgroup>
            <col class="c-desc">
            <col class="c-qtd">
            <col class="c-unit">
            <col class="c-tot">
        </colgroup>
        <thead>
            <tr>
                <th>Descrição</th>
                <th class="r">Qtd</th>
                <th class="r">Unit.</th>
                <th class="r">Total</th>
            </tr>
        </thead>
        <tbody>
            @foreach($os->servicos as $item)
            <tr>
                <td>{{ $item->servico?->titulo }}</td>
                <td class="r">{{ number_format($item->quantidade, 0, ',', '.') }}</td>
                <td class="r">R$ {{ number_format($item->preco_unitario, 2, ',', '.') }}</td>
                <td class="r">R$ {{ number_format($item->subtotal, 2, ',', '.') }}</td>
            </tr>
            @endforeach
        </tbody>
    </table>
    @endif

    {{-- Produtos --}}
    @if($os->produtos->count() > 0)
    <hr class="sep">
    <div class="section-title">Peças / Produtos</div>
    <table class="items-table">
        <colgroup>
            <col class="c-desc">
            <col class="c-qtd">
            <col class="c-unit">
            <col class="c-tot">
        </colgroup>
        <thead>
            <tr>
                <th>Descrição</th>
                <th class="r">Qtd</th>
                <th class="r">Unit.</th>
                <th class="r">Total</th>
            </tr>
        </thead>
        <tbody>
            @foreach($os->produtos as $item)
            <tr>
                <td>{{ $item->produto?->titulo }}</td>
                <td class="r">{{ number_format($item->quantidade, 0, ',', '.') }}</td>
                <td class="r">R$ {{ number_format($item->preco_unitario, 2, ',', '.') }}</td>
                <td class="r">R$ {{ number_format($item->subtotal, 2, ',', '.') }}</td>
            </tr>
            @endforeach
        </tbody>
    </table>
    @endif

    {{-- Avulsos --}}
    @if($os->avulsos->count() > 0)
    @if($os->servicos->count() > 0 || $os->produtos->count() > 0)<hr class="sep">@endif
    <div class="section-title">Itens Avulsos</div>
    <table class="items-table">
        <colgroup>
            <col class="c-desc">
            <col class="c-qtd">
            <col class="c-unit">
            <col class="c-tot">
        </colgroup>
        <thead>
            <tr>
                <th>Descrição</th>
                <th class="r">Qtd</th>
                <th class="r">Unit.</th>
                <th class="r">Total</th>
            </tr>
        </thead>
        <tbody>
            @foreach($os->avulsos as $item)
            <tr>
                <td>{{ $item->descricao }}</td>
                <td class="r">{{ number_format($item->quantidade, 0, ',', '.') }}</td>
                <td class="r">R$ {{ number_format($item->preco_unitario, 2, ',', '.') }}</td>
                <td class="r">R$ {{ number_format($item->subtotal, 2, ',', '.') }}</td>
            </tr>
            @endforeach
        </tbody>
    </table>
    @endif

    <hr class="sep">

    {{-- Totais --}}
    @php
        $subServicos = $os->servicos->sum('subtotal');
        $subProdutos = $os->produtos->sum('subtotal');
        $subAvulsos  = $os->avulsos->sum('subtotal');
        $sub         = $subServicos + $subProdutos + $subAvulsos;
        $descValor   = $sub * ($os->desconto_percentual / 100);
    @endphp
    <table class="totais-table">
        <colgroup><col class="c-lbl"><col class="c-val"></colgroup>
        <tr><td class="lbl">Subtotal</td><td class="val">R$ {{ number_format($sub, 2, ',', '.') }}</td></tr>
        @if($os->desconto_percentual > 0)
        <tr><td class="lbl">Desconto ({{ number_format($os->desconto_percentual, 2, ',', '.') }}%)</td><td class="val">- R$ {{ number_format($descValor, 2, ',', '.') }}</td></tr>
        @endif
        @if($os->frete > 0)
        <tr><td class="lbl">Frete</td><td class="val">+ R$ {{ number_format($os->frete, 2, ',', '.') }}</td></tr>
        @endif
        @if($os->guincho > 0)
        <tr><td class="lbl">Guincho</td><td class="val">+ R$ {{ number_format($os->guincho, 2, ',', '.') }}</td></tr>
        @endif
        @if($os->juros > 0)
        <tr><td class="lbl">Juros</td><td class="val">+ R$ {{ number_format($os->juros, 2, ',', '.') }}</td></tr>
        @endif
        @if($os->taxa_operadora > 0)
        <tr><td class="lbl">Taxa Operadora</td><td class="val">+ R$ {{ number_format($os->taxa_operadora, 2, ',', '.') }}</td></tr>
        @endif
        <tr class="grand">
            <td class="lbl">TOTAL</td>
            <td class="val">R$ {{ number_format($os->valor_total, 2, ',', '.') }}</td>
        </tr>
    </table>

    {{-- Observações --}}
    @if($os->observacoes)
    <hr class="sep">
    <div class="obs"><strong>Obs:</strong> {{ $os->observacoes }}</div>
    @endif

    <div class="rodape">
        ERParts &mdash; OS #{{ $os->numero }} &mdash; {{ now()->format('d/m/Y H:i') }}
    </div>

</body>
</html>
