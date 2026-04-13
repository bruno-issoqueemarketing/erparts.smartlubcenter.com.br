<!DOCTYPE html>
<html lang="pt-BR">
<head>
<meta charset="UTF-8">
<style>
* { margin: 0; padding: 0; box-sizing: border-box; }
body {
    font-family: DejaVu Sans, Arial, sans-serif;
    font-size: 8px;
    color: #1f2937;
    background: #fff;
}
.page-title {
    text-align: center;
    font-size: 10px;
    font-weight: 700;
    color: #e63946;
    border-bottom: 1px solid #e5e7eb;
    padding-bottom: 6px;
    margin-bottom: 10px;
}
.grid {
    display: table;
    width: 100%;
    border-collapse: separate;
    border-spacing: 4px;
}
.grid-row {
    display: table-row;
}
.etiqueta {
    display: table-cell;
    width: 33.33%;
    border: 1px solid #d1d5db;
    border-radius: 5px;
    padding: 8px;
    vertical-align: top;
    background: #fff;
}
.etiqueta-codigo {
    font-family: monospace;
    font-size: 7px;
    color: #9ca3af;
    background: #f9fafb;
    padding: 2px 4px;
    border-radius: 3px;
    margin-bottom: 4px;
    display: block;
}
.etiqueta-titulo {
    font-size: 8.5px;
    font-weight: 600;
    color: #111827;
    line-height: 1.3;
    margin-bottom: 4px;
    min-height: 22px;
}
.etiqueta-marca {
    font-size: 7px;
    color: #6b7280;
    margin-bottom: 6px;
}
.etiqueta-preco {
    font-size: 13px;
    font-weight: 700;
    color: #e63946;
    border-top: 1px solid #f3f4f6;
    padding-top: 5px;
    margin-top: auto;
}
.etiqueta-custo {
    font-size: 7px;
    color: #9ca3af;
    margin-top: 1px;
}
.etiqueta-estoque {
    font-size: 7px;
    color: #6b7280;
    margin-top: 3px;
}
.etiqueta-vazia {
    border: 1px dashed #e5e7eb;
    background: #fafafa;
}
.footer-doc {
    margin-top: 12px;
    border-top: 1px solid #e5e7eb;
    padding-top: 6px;
    font-size: 7px;
    color: #9ca3af;
    text-align: center;
}
</style>
</head>
<body>

<div class="page-title">
    Etiquetas de Produtos — ERParts · {{ now()->format('d/m/Y') }}
</div>

@php
    $colunas = 3;
    $linhas  = $produtos->chunk($colunas);
@endphp

<table class="grid" cellspacing="4" cellpadding="0" width="100%">
@foreach($linhas as $linha)
<tr class="grid-row">
    @foreach($linha as $p)
    @php
        $estoque = $p->estoques->sum('quantidade');
        $codigo  = $p->codigo_fabricante ?: ($p->codigo_interno ?: "ID:{$p->id}");
    @endphp
    <td class="etiqueta" width="33%">
        <span class="etiqueta-codigo">{{ $codigo }}</span>
        <div class="etiqueta-titulo">{{ Str::limit($p->titulo, 50) }}</div>
        @if($p->marca)
        <div class="etiqueta-marca">{{ $p->marca->nome }}</div>
        @endif
        <div class="etiqueta-preco">R$ {{ number_format((float)$p->preco_venda, 2, ',', '.') }}</div>
        <div class="etiqueta-custo">Custo: R$ {{ number_format((float)$p->preco_custo, 2, ',', '.') }}</div>
        <div class="etiqueta-estoque" style="{{ $estoque <= 0 ? 'color:#dc2626' : '' }}">
            Estoque: {{ number_format($estoque, 0, ',', '.') }} un.
        </div>
    </td>
    @endforeach
    {{-- Completa colunas vazias na última linha --}}
    @for($i = $linha->count(); $i < $colunas; $i++)
    <td class="etiqueta etiqueta-vazia" width="33%"></td>
    @endfor
</tr>
@endforeach
</table>

<div class="footer-doc">
    {{ $produtos->count() }} etiqueta(s) · Gerado pelo ERParts em {{ now()->format('d/m/Y \à\s H:i') }}
</div>

</body>
</html>
