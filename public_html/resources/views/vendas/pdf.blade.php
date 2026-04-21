<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <title>Relatório de Vendas</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: 'Segoe UI', Arial, sans-serif; font-size: 12px; color: #1f2937; background: #fff; }
        .cabecalho { padding: 20px 24px 14px; border-bottom: 2px solid #e63946; display: flex; justify-content: space-between; align-items: flex-end; }
        .cab-empresa { font-size: 18px; font-weight: 800; color: #e63946; }
        .cab-sub { font-size: 11px; color: #6b7280; margin-top: 2px; }
        .cab-info { text-align: right; font-size: 11px; color: #6b7280; }
        .cab-info strong { display: block; font-size: 13px; color: #111827; }

        .filtros-bar { background: #f9fafb; border: 1px solid #e5e7eb; border-radius: 6px; padding: 8px 12px; margin: 14px 24px; font-size: 11px; color: #6b7280; }
        .filtros-bar strong { color: #374151; }

        table { width: calc(100% - 48px); margin: 0 24px; border-collapse: collapse; }
        thead tr { background: #1f2937; color: #fff; }
        thead th { padding: 8px 10px; font-size: 10.5px; font-weight: 700; text-transform: uppercase; letter-spacing: .04em; text-align: left; }
        thead th.r { text-align: right; }
        tbody tr:nth-child(even) { background: #f9fafb; }
        tbody tr:hover { background: #f0f9ff; }
        tbody td { padding: 7px 10px; border-bottom: 1px solid #e5e7eb; font-size: 11.5px; }
        tbody td.r { text-align: right; font-weight: 600; }

        .badge { display: inline-block; padding: 1px 7px; border-radius: 20px; font-size: 9.5px; font-weight: 700; }
        .badge-pdv { background: #eff6ff; color: #1d4ed8; }
        .badge-os  { background: #f5f3ff; color: #6d28d9; }

        .rodape { margin: 16px 24px; padding-top: 12px; border-top: 1px solid #e5e7eb; display: flex; justify-content: space-between; align-items: center; }
        .rodape-total { font-size: 14px; font-weight: 800; color: #111827; }
        .rodape-total span { color: #e63946; }
        .rodape-sub { font-size: 10px; color: #9ca3af; }

        @media print {
            body { -webkit-print-color-adjust: exact; print-color-adjust: exact; }
            @page { margin: 12mm; }
        }
    </style>
</head>
<body>

<div class="cabecalho">
    <div>
        <div class="cab-empresa">{{ $empresa?->nome_fantasia ?? $empresa?->razao_social ?? 'ERParts' }}</div>
        <div class="cab-sub">Relatório de Vendas &mdash; PDV e Ordens de Serviço</div>
    </div>
    <div class="cab-info">
        <strong>{{ now()->format('d/m/Y H:i') }}</strong>
        Gerado em {{ now()->format('d/m/Y \à\s H:i') }}
    </div>
</div>

<div class="filtros-bar">
    <strong>Filtros aplicados:</strong> {{ $filtros }}
    &nbsp;&nbsp;|&nbsp;&nbsp;
    <strong>Total de registros:</strong> {{ count($registros) }}
</div>

<table>
    <thead>
        <tr>
            <th>Data/Hora</th>
            <th>Tipo</th>
            <th>Número</th>
            <th>Cliente</th>
            <th>Empresa</th>
            <th>Vendedor/Técnico</th>
            <th class="r">Valor Total</th>
            <th>NFe/NFSe</th>
        </tr>
    </thead>
    <tbody>
        @forelse($registros as $row)
        <tr>
            <td style="white-space:nowrap;">
                {{ \Carbon\Carbon::parse($row->data_hora)->format('d/m/Y H:i') }}
            </td>
            <td><span class="badge badge-{{ $row->tipo }}">{{ strtoupper($row->tipo) }}</span></td>
            <td style="font-family:monospace;font-weight:700;">{{ $row->numero }}</td>
            <td>{{ $row->cliente_nome }}</td>
            <td>{{ $row->empresa_nome ?? '—' }}</td>
            <td>{{ $row->vendedor_nome }}</td>
            <td class="r">R$ {{ number_format((float)$row->valor_total, 2, ',', '.') }}</td>
            <td>{{ $row->nfe ?? '—' }}</td>
        </tr>
        @empty
        <tr>
            <td colspan="8" style="text-align:center;padding:24px;color:#9ca3af;">
                Nenhuma venda encontrada.
            </td>
        </tr>
        @endforelse
    </tbody>
</table>

<div class="rodape">
    <div class="rodape-sub">
        {{ count($registros) }} registros exportados
    </div>
    <div class="rodape-total">
        Total Geral: <span>R$ {{ number_format((float)$totalValor, 2, ',', '.') }}</span>
    </div>
</div>

<script>window.onload = () => window.print();</script>
</body>
</html>
