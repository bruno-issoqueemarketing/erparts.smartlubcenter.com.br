<!DOCTYPE html>
<html lang="pt-BR">
<head>
<meta charset="UTF-8">
<style>
* { margin: 0; padding: 0; box-sizing: border-box; }
body { font-family: DejaVu Sans, Arial, sans-serif; font-size: 9px; color: #1f2937; background: #fff; }
.ficha { border: 1px solid #e5e7eb; border-radius: 6px; margin-bottom: 18px; overflow: hidden; page-break-inside: avoid; }
.ficha-header { background: #1f2937; color: #fff; padding: 10px 14px; display: flex; justify-content: space-between; align-items: center; }
.ficha-header h2 { font-size: 11px; font-weight: 700; max-width: 400px; }
.ficha-header .badges { text-align: right; font-size: 8px; }
.ficha-body { display: flex; }
.ficha-col { flex: 1; padding: 10px 14px; }
.ficha-col + .ficha-col { border-left: 1px solid #f1f5f9; }
.campo-label { font-size: 7px; font-weight: 700; text-transform: uppercase; letter-spacing: .05em; color: #9ca3af; margin-bottom: 2px; }
.campo-val { font-size: 9px; color: #1f2937; margin-bottom: 8px; }
.campo-val.destaque { font-size: 12px; font-weight: 700; color: #e63946; }
.campo-val.code { font-family: monospace; color: #6b7280; }
.secao-title { font-size: 7px; font-weight: 700; text-transform: uppercase; letter-spacing: .05em; color: #e63946; border-bottom: 1px solid #fee2e2; padding-bottom: 3px; margin-bottom: 6px; }
.badge { padding: 1px 6px; border-radius: 4px; font-size: 7px; font-weight: 700; display: inline-block; }
.badge-ativo { background: #dcfce7; color: #166534; }
.badge-inativo { background: #fee2e2; color: #991b1b; }
.aplicacao-item { background: #f9fafb; border-radius: 4px; padding: 3px 6px; margin-bottom: 3px; font-size: 8px; color: #374151; }
.similar-item { display: inline-block; background: #f3f4f6; border-radius: 4px; padding: 2px 6px; margin: 2px 2px 0 0; font-size: 8px; font-family: monospace; color: #4b5563; }
.doc-header { background: #e63946; color: #fff; padding: 10px 16px; margin-bottom: 16px; display: flex; justify-content: space-between; align-items: center; }
.doc-header h1 { font-size: 13px; font-weight: 700; }
.doc-header .meta { text-align: right; font-size: 8px; opacity: .85; }
.page-break { page-break-before: always; }
</style>
</head>
<body>

<div class="doc-header">
    <div>
        <h1>Fichas Técnicas de Produtos</h1>
        <p style="font-size:8px;opacity:.85;margin-top:2px;">{{ $produtos->count() }} produto(s) · ERParts</p>
    </div>
    <div class="meta">
        <div>Gerado em: {{ now()->format('d/m/Y H:i') }}</div>
    </div>
</div>

@foreach($produtos as $p)
@php
    $estoque = $p->estoques->sum('quantidade');
    $imagem  = $p->imagens->first();
@endphp
<div class="ficha">

    <div class="ficha-header">
        <div>
            <h2>{{ $p->titulo }}</h2>
            <div style="margin-top:3px;font-size:8px;opacity:.8;">
                {{ $p->marca?->nome ?? '' }}
                @if($p->codigo_fabricante) · Cód: {{ $p->codigo_fabricante }} @endif
                @if($p->codigo_interno) · Int: {{ $p->codigo_interno }} @endif
            </div>
        </div>
        <div class="badges">
            <span class="badge {{ $p->status === 'ativo' ? 'badge-ativo' : 'badge-inativo' }}">
                {{ $p->status === 'ativo' ? 'Ativo' : 'Inativo' }}
            </span>
            <div style="margin-top:4px;font-size:9px;font-weight:700;">
                R$ {{ number_format((float)$p->preco_venda, 2, ',', '.') }}
            </div>
        </div>
    </div>

    <div class="ficha-body">

        {{-- Coluna 1: Identificação e Preços --}}
        <div class="ficha-col" style="max-width:160px;">
            <p class="secao-title">Identificação</p>

            @if($p->ean)
            <p class="campo-label">Código de Barras</p>
            <p class="campo-val code">{{ $p->ean }}</p>
            @endif

            @if($p->unidade_medida)
            <p class="campo-label">Unidade</p>
            <p class="campo-val">{{ $p->unidade_medida }}</p>
            @endif

            <p class="campo-label">Estoque atual</p>
            <p class="campo-val" style="{{ $estoque <= 0 ? 'color:#dc2626;' : 'color:#16a34a;' }}">
                {{ number_format($estoque, 0, ',', '.') }} un.
            </p>

            <p class="secao-title" style="margin-top:10px;">Preços</p>
            <p class="campo-label">Custo</p>
            <p class="campo-val">R$ {{ number_format((float)$p->preco_custo, 2, ',', '.') }}</p>
            <p class="campo-label">Venda</p>
            <p class="campo-val destaque">R$ {{ number_format((float)$p->preco_venda, 2, ',', '.') }}</p>
            @if($p->margem_lucro > 0)
            <p class="campo-label">Margem</p>
            <p class="campo-val">{{ number_format((float)$p->margem_lucro, 1, ',', '.') }}%</p>
            @endif
        </div>

        {{-- Coluna 2: Fiscal e Logística --}}
        <div class="ficha-col" style="max-width:150px;">
            <p class="secao-title">Fiscal</p>
            @if($p->ncm)
            <p class="campo-label">NCM</p>
            <p class="campo-val code">{{ $p->ncm }}</p>
            @endif
            @if($p->cfop)
            <p class="campo-label">CFOP</p>
            <p class="campo-val code">{{ $p->cfop }}</p>
            @endif
            @if($p->cest)
            <p class="campo-label">CEST</p>
            <p class="campo-val code">{{ $p->cest }}</p>
            @endif

            <p class="secao-title" style="margin-top:10px;">Logística</p>
            @if($p->peso_bruto)
            <p class="campo-label">Peso Bruto</p>
            <p class="campo-val">{{ number_format((float)$p->peso_bruto, 3, ',', '.') }} kg</p>
            @endif
            @if($p->peso_liquido)
            <p class="campo-label">Peso Líquido</p>
            <p class="campo-val">{{ number_format((float)$p->peso_liquido, 3, ',', '.') }} kg</p>
            @endif

            @if($p->categorias->isNotEmpty())
            <p class="secao-title" style="margin-top:10px;">Categoria</p>
            <p class="campo-val">{{ $p->categorias->pluck('nome')->join(', ') }}</p>
            @endif
        </div>

        {{-- Coluna 3: Similares e Aplicações --}}
        <div class="ficha-col">
            @if($p->similares->isNotEmpty())
            <p class="secao-title">Similares ({{ $p->similares->count() }})</p>
            <div style="margin-bottom:10px;">
                @foreach($p->similares as $s)
                    <span class="similar-item">{{ $s->codigo_fabricante }}</span>
                @endforeach
            </div>
            @endif

            @if($p->aplicacoes->isNotEmpty())
            <p class="secao-title">Aplicações ({{ $p->aplicacoes->count() }})</p>
            @foreach($p->aplicacoes->take(12) as $a)
            <div class="aplicacao-item">
                <strong>{{ $a->marca }}</strong> {{ $a->modelo }}
                @if($a->motor) · {{ $a->motor }} @endif
                @if($a->ano_inicial) · {{ $a->ano_inicial }}{{ $a->ano_final ? '-'.$a->ano_final : '+' }} @endif
            </div>
            @endforeach
            @if($p->aplicacoes->count() > 12)
            <p style="font-size:7px;color:#9ca3af;margin-top:4px;">+ {{ $p->aplicacoes->count() - 12 }} aplicação(ões) não exibida(s).</p>
            @endif
            @endif

            @if($p->observacoes)
            <p class="secao-title" style="margin-top:10px;">Observações</p>
            <p class="campo-val" style="color:#6b7280;">{{ Str::limit($p->observacoes, 200) }}</p>
            @endif
        </div>

    </div>
</div>
@endforeach

</body>
</html>
