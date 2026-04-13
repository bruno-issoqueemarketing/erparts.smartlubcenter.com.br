<!DOCTYPE html>
<html lang="pt-BR">
<head>
<meta charset="UTF-8">
<style>
* { margin: 0; padding: 0; box-sizing: border-box; }
body { font-family: DejaVu Sans, Arial, sans-serif; font-size: 9px; color: #1f2937; background: #fff; }
.header { background: #e63946; color: #fff; padding: 10px 16px; display: flex; justify-content: space-between; align-items: center; margin-bottom: 12px; }
.header h1 { font-size: 14px; font-weight: 700; }
.header p { font-size: 8px; opacity: .85; margin-top: 2px; }
.header .meta { text-align: right; font-size: 8px; }
table { width: 100%; border-collapse: collapse; }
thead th {
    background: #1f2937;
    color: #fff;
    padding: 6px 8px;
    text-align: left;
    font-size: 8px;
    font-weight: 600;
    text-transform: uppercase;
    letter-spacing: .04em;
}
tbody tr:nth-child(even) { background: #f9fafb; }
tbody tr:hover { background: #f3f4f6; }
tbody td { padding: 5px 8px; border-bottom: 1px solid #f1f5f9; vertical-align: middle; }
.td-code { font-family: monospace; font-size: 8px; color: #6b7280; }
.td-titulo { font-weight: 500; max-width: 200px; }
.td-preco { text-align: right; font-weight: 600; }
.td-custo { text-align: right; color: #6b7280; }
.td-estoque { text-align: center; }
.badge-ativo { background: #dcfce7; color: #166534; padding: 1px 5px; border-radius: 4px; font-size: 7px; font-weight: 600; }
.badge-inativo { background: #fee2e2; color: #991b1b; padding: 1px 5px; border-radius: 4px; font-size: 7px; font-weight: 600; }
.footer { margin-top: 16px; border-top: 1px solid #e5e7eb; padding-top: 8px; display: flex; justify-content: space-between; font-size: 7px; color: #9ca3af; }
.total-row { background: #f3f4f6 !important; font-weight: 700; border-top: 2px solid #e5e7eb; }
</style>
</head>
<body>

<div class="header">
    <div>
        <h1>Lista de Produtos</h1>
        <p>{{ $produtos->count() }} produto(s) · ERParts</p>
    </div>
    <div class="meta">
        <div>Gerado em: {{ now()->format('d/m/Y H:i') }}</div>
        <div>Página <span class="pagenum"></span></div>
    </div>
</div>

<table>
    <thead>
        <tr>
            <th style="width:90px;">Cód. Fabricante</th>
            <th>Título</th>
            <th style="width:80px;">Marca</th>
            <th style="width:30px;text-align:center;">Estq.</th>
            <th style="width:60px;text-align:right;">Custo</th>
            <th style="width:60px;text-align:right;">Venda</th>
            <th style="width:35px;text-align:right;">Margem</th>
            <th style="width:40px;text-align:center;">Status</th>
        </tr>
    </thead>
    <tbody>
        @php $totalCusto = 0; $totalVenda = 0; @endphp
        @foreach($produtos as $p)
        @php
            $estoque = $p->estoques->sum('quantidade');
            $totalCusto += (float)$p->preco_custo;
            $totalVenda += (float)$p->preco_venda;
        @endphp
        <tr>
            <td class="td-code">{{ $p->codigo_fabricante ?: ($p->codigo_interno ?: '—') }}</td>
            <td class="td-titulo">{{ Str::limit($p->titulo, 55) }}</td>
            <td>{{ $p->marca?->nome ?? '—' }}</td>
            <td class="td-estoque" style="{{ $estoque <= 0 ? 'color:#dc2626;' : '' }}">{{ number_format($estoque, 0, ',', '.') }}</td>
            <td class="td-custo">R$ {{ number_format((float)$p->preco_custo, 2, ',', '.') }}</td>
            <td class="td-preco">R$ {{ number_format((float)$p->preco_venda, 2, ',', '.') }}</td>
            <td style="text-align:right;color:#6b7280;">{{ number_format((float)$p->margem_lucro, 1, ',', '.') }}%</td>
            <td style="text-align:center;">
                @if($p->status === 'ativo')
                    <span class="badge-ativo">Ativo</span>
                @else
                    <span class="badge-inativo">Inativo</span>
                @endif
            </td>
        </tr>
        @endforeach
        <tr class="total-row">
            <td colspan="4" style="text-align:right;padding-right:8px;">TOTAIS:</td>
            <td class="td-custo">R$ {{ number_format($totalCusto, 2, ',', '.') }}</td>
            <td class="td-preco">R$ {{ number_format($totalVenda, 2, ',', '.') }}</td>
            <td colspan="2"></td>
        </tr>
    </tbody>
</table>

<div class="footer">
    <span>ERParts — Sistema de Gestão</span>
    <span>Exportado em {{ now()->format('d/m/Y \à\s H:i') }}</span>
</div>

</body>
</html>
