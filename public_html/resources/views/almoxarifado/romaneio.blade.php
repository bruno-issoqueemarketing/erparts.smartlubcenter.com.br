<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Romaneio {{ $requisicao->numero }}</title>
    <style>
        *{box-sizing:border-box;margin:0;padding:0;}
        body{font-family:-apple-system,BlinkMacSystemFont,'Segoe UI',sans-serif;color:#111827;font-size:13px;background:#fff;}
        .page{max-width:800px;margin:0 auto;padding:24px;}
        .header{display:flex;justify-content:space-between;align-items:flex-start;padding-bottom:16px;border-bottom:2px solid #e63946;margin-bottom:20px;}
        .empresa-nome{font-size:1.2rem;font-weight:700;color:#111827;}
        .romaneio-num{font-size:1.8rem;font-weight:800;color:#e63946;font-family:monospace;}
        .grid-info{display:grid;grid-template-columns:1fr 1fr 1fr;gap:12px;background:#f9fafb;padding:14px;border-radius:8px;margin-bottom:16px;}
        .info-item .label{font-size:.65rem;font-weight:700;text-transform:uppercase;letter-spacing:.05em;color:#9ca3af;}
        .info-item .value{font-size:.88rem;font-weight:600;margin-top:2px;}
        table{width:100%;border-collapse:collapse;margin-bottom:20px;}
        th{text-align:left;font-size:.7rem;font-weight:700;text-transform:uppercase;letter-spacing:.04em;color:#6b7280;padding:8px 10px;border-bottom:2px solid #e5e7eb;background:#f9fafb;}
        td{padding:10px 10px;border-bottom:1px solid #f1f5f9;font-size:.88rem;vertical-align:middle;}
        .num-col{text-align:center;font-weight:700;font-size:1rem;color:#374151;width:40px;}
        .check-col{text-align:center;width:60px;}
        .check-box{width:20px;height:20px;border:2px solid #374151;border-radius:4px;display:inline-block;}
        .footer{display:flex;justify-content:space-between;margin-top:30px;padding-top:16px;border-top:1px solid #e5e7eb;}
        .assinatura{width:200px;border-top:1px solid #374151;text-align:center;padding-top:4px;font-size:.72rem;color:#6b7280;margin-top:40px;}
        .urgente-tag{background:#ef4444;color:#fff;font-size:.62rem;font-weight:700;padding:1px 6px;border-radius:4px;margin-left:6px;}
        @media print{
            body{font-size:12px;}
            .no-print{display:none!important;}
            .page{padding:12px;}
        }
    </style>
</head>
<body>

<div class="no-print" style="background:#1e2535;color:#fff;padding:10px 20px;display:flex;justify-content:space-between;align-items:center;">
    <span style="font-size:.85rem;">Prévia do Romaneio</span>
    <div style="display:flex;gap:8px;">
        <button onclick="window.print()" style="background:#e63946;color:#fff;border:none;padding:6px 16px;border-radius:6px;cursor:pointer;font-size:.82rem;">🖨 Imprimir</button>
        <button onclick="window.close()" style="background:rgba(255,255,255,.15);color:#fff;border:none;padding:6px 16px;border-radius:6px;cursor:pointer;font-size:.82rem;">Fechar</button>
    </div>
</div>

<div class="page">

    {{-- Cabeçalho --}}
    <div class="header">
        <div>
            <div class="empresa-nome">{{ $requisicao->os?->empresa?->nome_fantasia ?? $requisicao->os?->empresa?->razao_social }}</div>
            @if($requisicao->os?->empresa?->cnpj)
                <div style="font-size:.75rem;color:#9ca3af;font-family:monospace;">{{ $requisicao->os->empresa->cnpj }}</div>
            @endif
            @if($requisicao->os?->empresa?->telefone)
                <div style="font-size:.75rem;color:#9ca3af;">{{ $requisicao->os->empresa->telefone }}</div>
            @endif
        </div>
        <div style="text-align:right;">
            <div style="font-size:.65rem;color:#9ca3af;font-weight:700;text-transform:uppercase;letter-spacing:.08em;">Requisição de Almoxarifado</div>
            <div class="romaneio-num">{{ $requisicao->numero }}</div>
            <div style="font-size:.75rem;color:#9ca3af;">{{ now()->format('d/m/Y H:i') }}</div>
        </div>
    </div>

    {{-- Informações da OS --}}
    <div class="grid-info">
        <div class="info-item">
            <div class="label">Ordem de Serviço</div>
            <div class="value" style="color:#e63946;">{{ $requisicao->os?->numero ?? '—' }}</div>
        </div>
        <div class="info-item">
            <div class="label">Cliente</div>
            <div class="value">{{ $requisicao->os?->cliente?->nome_completo ?? $requisicao->os?->cliente?->razao_social ?? '—' }}</div>
        </div>
        <div class="info-item">
            <div class="label">Técnico</div>
            <div class="value">{{ $requisicao->tecnico?->nome_completo ?? '—' }}</div>
        </div>
        @if($requisicao->os?->veiculo)
        <div class="info-item">
            <div class="label">Veículo</div>
            <div class="value" style="font-family:monospace;">{{ $requisicao->os->veiculo->placa }}</div>
        </div>
        <div class="info-item">
            <div class="label">Marca / Modelo</div>
            <div class="value">{{ $requisicao->os->veiculo->marca }} {{ $requisicao->os->veiculo->modelo }}</div>
        </div>
        <div class="info-item">
            <div class="label">Ano</div>
            <div class="value">{{ $requisicao->os->veiculo->ano_modelo ?? '—' }}</div>
        </div>
        @endif
        <div class="info-item">
            <div class="label">Solicitado em</div>
            <div class="value">{{ $requisicao->created_at->format('d/m/Y H:i') }}</div>
        </div>
        <div class="info-item">
            <div class="label">Status</div>
            <div class="value" style="color:{{ ['aguardando'=>'#f59e0b','entregue'=>'#10b981','devolvida'=>'#ef4444'][$requisicao->status] ?? '#9ca3af' }};">
                {{ ['aguardando'=>'⏳ Aguardando','entregue'=>'✅ Entregue','devolvida'=>'❌ Devolvida'][$requisicao->status] ?? $requisicao->status }}
            </div>
        </div>
    </div>

    {{-- Lista de itens --}}
    <div style="font-size:.7rem;font-weight:700;text-transform:uppercase;letter-spacing:.06em;color:#9ca3af;margin-bottom:8px;">
        Itens solicitados ({{ $requisicao->itens->count() }})
    </div>

    <table>
        <thead>
            <tr>
                <th style="width:40px;">#</th>
                <th>Descrição do Item</th>
                <th style="width:80px;text-align:center;">Quantidade</th>
                <th style="width:60px;text-align:center;">Conferido</th>
                <th style="width:60px;text-align:center;">Entregue</th>
            </tr>
        </thead>
        <tbody>
            @foreach($requisicao->itens as $i => $item)
            <tr>
                <td class="num-col">{{ $i + 1 }}</td>
                <td>
                    <div style="font-weight:500;">{{ $item->descricao }}</div>
                    @php
                        $prateleira = $item->produto?->estoques->first()?->prateleira;
                    @endphp
                    <div style="display:flex;align-items:center;gap:10px;margin-top:3px;flex-wrap:wrap;">
                        @if($item->produto?->codigo_fabricante)
                            <span style="font-size:.72rem;color:#9ca3af;font-family:monospace;">Cód: {{ $item->produto->codigo_fabricante }}</span>
                        @endif
                        @if($prateleira)
                            <span style="font-size:.72rem;font-weight:700;background:#fef9c3;color:#713f12;border:1px solid #fde047;padding:1px 7px;border-radius:4px;font-family:monospace;">
                                📦 {{ $prateleira }}
                            </span>
                        @endif
                    </div>
                    @if(str_contains(strtolower($item->descricao), 'avulso'))
                        <span class="urgente-tag">Avulso</span>
                    @endif
                </td>
                <td style="text-align:center;font-weight:700;font-size:1rem;">
                    {{ number_format($item->quantidade, $item->quantidade == intval($item->quantidade) ? 0 : 2, ',', '.') }}
                    <div style="font-size:.65rem;color:#9ca3af;">{{ $item->unidade }}</div>
                </td>
                <td class="check-col"><span class="check-box"></span></td>
                <td class="check-col"><span class="check-box"></span></td>
            </tr>
            @endforeach
        </tbody>
    </table>

    {{-- Observações --}}
    @if($requisicao->observacoes)
    <div style="background:#fef3c7;border:1px solid #fcd34d;border-radius:8px;padding:10px 14px;margin-bottom:16px;">
        <div style="font-size:.7rem;font-weight:700;color:#92400e;margin-bottom:4px;">⚠️ OBSERVAÇÕES</div>
        <div style="font-size:.84rem;color:#374151;">{{ $requisicao->observacoes }}</div>
    </div>
    @endif

    {{-- Assinaturas --}}
    <div class="footer">
        <div>
            <div class="assinatura">Responsável pelo Almoxarifado</div>
        </div>
        <div>
            <div class="assinatura">Técnico / Recebedor</div>
        </div>
        <div>
            <div style="font-size:.65rem;color:#9ca3af;margin-top:50px;text-align:right;">
                ERParts — {{ $requisicao->numero }}<br>
                Emitido em {{ now()->format('d/m/Y H:i') }}
            </div>
        </div>
    </div>

</div>

<script>
// Abre automaticamente o diálogo de impressão ao carregar
window.addEventListener('load', () => window.print());
</script>

</body>
</html>
