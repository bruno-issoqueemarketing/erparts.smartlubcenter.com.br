<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Orçamento {{ $orcamento->numero }} — {{ $orcamento->empresa->nome_fantasia ?? $orcamento->empresa->razao_social }}</title>
    <style>
        *{box-sizing:border-box;margin:0;padding:0;}
        body{font-family:-apple-system,BlinkMacSystemFont,'Segoe UI',sans-serif;background:#f1f5f9;color:#374151;min-height:100vh;}
        .container{max-width:680px;margin:0 auto;padding:20px 16px 40px;}
        .card{background:#fff;border-radius:16px;box-shadow:0 4px 20px rgba(0,0,0,.08);overflow:hidden;margin-bottom:16px;}
        .card__header{padding:20px 22px;border-bottom:1px solid #f1f5f9;}
        .card__body{padding:20px 22px;}
        .empresa-logo{width:56px;height:56px;border-radius:12px;background:rgba(230,57,70,.1);display:flex;align-items:center;justify-content:center;font-size:1.2rem;font-weight:700;color:#e63946;margin-bottom:12px;}
        .status-badge{display:inline-flex;align-items:center;gap:5px;padding:4px 12px;border-radius:20px;font-size:.75rem;font-weight:700;}
        .status-aguardando{background:rgba(245,158,11,.12);color:#92400e;}
        .status-aprovado{background:rgba(16,185,129,.12);color:#065f46;}
        .status-reprovado{background:rgba(239,68,68,.12);color:#991b1b;}
        table{width:100%;border-collapse:collapse;}
        th{text-align:left;font-size:.72rem;font-weight:600;color:#9ca3af;text-transform:uppercase;letter-spacing:.04em;padding:8px 0;border-bottom:1px solid #f1f5f9;}
        td{padding:10px 0;border-bottom:1px solid #f9fafb;font-size:.84rem;vertical-align:top;}
        tr:last-child td{border-bottom:none;}
        .total-row{font-weight:700;font-size:1rem;color:#e63946;}
        #canvas-assinatura{border:2px dashed #d1d5db;border-radius:10px;cursor:crosshair;background:#fafafa;touch-action:none;display:block;width:100%;}
        #canvas-assinatura.assinando{border-color:#e63946;background:#fff;}
        .btn{display:inline-flex;align-items:center;justify-content:center;gap:8px;padding:12px 24px;border-radius:10px;font-size:.875rem;font-weight:600;cursor:pointer;border:none;transition:all .15s;width:100%;}
        .btn-aprovar{background:#10b981;color:#fff;}
        .btn-aprovar:hover{background:#059669;}
        .btn-reprovar{background:#f9fafb;color:#6b7280;border:1px solid #e5e7eb;}
        .btn-reprovar:hover{background:#fee2e2;color:#ef4444;border-color:#ef4444;}
        .btn:disabled{opacity:.6;cursor:not-allowed;}
        .info-row{display:flex;gap:10px;margin-bottom:8px;font-size:.83rem;}
        .info-label{color:#9ca3af;min-width:100px;}
        .alert-success{background:#f0fdf4;border:1px solid #86efac;border-radius:12px;padding:20px;text-align:center;margin-top:16px;}
        .alert-danger{background:#fef2f2;border:1px solid #fca5a5;border-radius:12px;padding:20px;text-align:center;margin-top:16px;}
    </style>
</head>
<body>

<div class="container">

    {{-- Cabeçalho --}}
    <div class="card">
        <div class="card__header">
            <div class="empresa-logo">
                @if($orcamento->empresa->imagens->first()?->url)
                    <img src="{{ asset($orcamento->empresa->imagens->first()->url) }}" style="width:100%;height:100%;object-fit:cover;border-radius:12px;">
                @else
                    {{ strtoupper(substr($orcamento->empresa->nome_fantasia ?? $orcamento->empresa->razao_social, 0, 2)) }}
                @endif
            </div>
            <div style="display:flex;align-items:flex-start;justify-content:space-between;flex-wrap:wrap;gap:10px;">
                <div>
                    <h1 style="font-size:1.1rem;font-weight:700;color:#111827;">
                        {{ $orcamento->empresa->nome_fantasia ?? $orcamento->empresa->razao_social }}
                    </h1>
                    <p style="font-size:.8rem;color:#9ca3af;margin-top:2px;">
                        Orçamento <strong style="color:#374151;">#{{ $orcamento->numero }}</strong> ·
                        {{ $orcamento->created_at->format('d/m/Y') }}
                    </p>
                </div>
                <span class="status-badge status-{{ $orcamento->status }}">
                    @if($orcamento->status === 'aguardando') ⏳ Aguardando aprovação
                    @elseif($orcamento->status === 'aprovado') ✅ Aprovado
                    @else ❌ Reprovado
                    @endif
                </span>
            </div>
        </div>
        <div class="card__body">
            @if($orcamento->cliente)
                <div class="info-row">
                    <span class="info-label">Cliente:</span>
                    <span>{{ $orcamento->cliente->nome_completo ?? $orcamento->cliente->razao_social }}</span>
                </div>
            @endif
            @if($orcamento->veiculo)
                <div class="info-row">
                    <span class="info-label">Veículo:</span>
                    <span>{{ $orcamento->veiculo->placa }} — {{ $orcamento->veiculo->marca }} {{ $orcamento->veiculo->modelo }}</span>
                </div>
            @endif
            @if($orcamento->validade)
                <div class="info-row">
                    <span class="info-label">Validade:</span>
                    <span>{{ \Carbon\Carbon::parse($orcamento->validade)->format('d/m/Y') }}</span>
                </div>
            @endif
        </div>
    </div>

    {{-- Produtos --}}
    @if($orcamento->produtos->count() > 0)
    <div class="card">
        <div class="card__header">
            <h3 style="font-size:.88rem;font-weight:600;color:#374151;">🔩 Produtos</h3>
        </div>
        <div class="card__body">
            <table>
                <thead>
                    <tr>
                        <th>Produto</th>
                        <th style="text-align:right;width:60px;">Qtd</th>
                        <th style="text-align:right;width:100px;">Unitário</th>
                        <th style="text-align:right;width:100px;">Subtotal</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($orcamento->produtos as $item)
                    <tr>
                        <td>{{ $item->produto?->titulo ?? '—' }}</td>
                        <td style="text-align:right;">{{ number_format($item->quantidade, 0, ',', '.') }}</td>
                        <td style="text-align:right;">R$ {{ number_format($item->preco_unitario, 2, ',', '.') }}</td>
                        <td style="text-align:right;font-weight:600;">R$ {{ number_format($item->subtotal, 2, ',', '.') }}</td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
    @endif

    {{-- Serviços --}}
    @if($orcamento->servicos->count() > 0)
    <div class="card">
        <div class="card__header">
            <h3 style="font-size:.88rem;font-weight:600;color:#374151;">🔧 Serviços</h3>
        </div>
        <div class="card__body">
            <table>
                <thead>
                    <tr>
                        <th>Serviço</th>
                        <th style="text-align:right;width:60px;">Qtd</th>
                        <th style="text-align:right;width:100px;">Unitário</th>
                        <th style="text-align:right;width:100px;">Subtotal</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($orcamento->servicos as $item)
                    <tr>
                        <td>{{ $item->servico?->titulo ?? '—' }}</td>
                        <td style="text-align:right;">{{ number_format($item->quantidade, 0, ',', '.') }}</td>
                        <td style="text-align:right;">R$ {{ number_format($item->preco_unitario, 2, ',', '.') }}</td>
                        <td style="text-align:right;font-weight:600;">R$ {{ number_format($item->subtotal, 2, ',', '.') }}</td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
    @endif

    {{-- Totais --}}
    <div class="card">
        <div class="card__body">
            @php
                $subProd = $orcamento->produtos->sum('subtotal');
                $subSvc  = $orcamento->servicos->sum('subtotal');
                $sub     = $subProd + $subSvc;
                $desc    = $sub * ($orcamento->desconto_percentual / 100);
            @endphp
            @if($orcamento->frete > 0 || $orcamento->guincho > 0)
            <div style="display:flex;justify-content:space-between;padding:6px 0;font-size:.83rem;color:#6b7280;">
                <span>Frete / Guincho</span>
                <span>+ R$ {{ number_format($orcamento->frete + $orcamento->guincho, 2, ',', '.') }}</span>
            </div>
            @endif
            @if($desc > 0)
            <div style="display:flex;justify-content:space-between;padding:6px 0;font-size:.83rem;color:#ef4444;">
                <span>Desconto ({{ $orcamento->desconto_percentual }}%)</span>
                <span>- R$ {{ number_format($desc, 2, ',', '.') }}</span>
            </div>
            @endif
            <div style="height:1px;background:#f1f5f9;margin:10px 0;"></div>
            <div style="display:flex;justify-content:space-between;font-size:1.2rem;font-weight:700;color:#e63946;">
                <span>Total</span>
                <span>R$ {{ number_format($orcamento->valor_total, 2, ',', '.') }}</span>
            </div>
        </div>
    </div>

    {{-- Detalhes --}}
    @if($orcamento->detalhes)
    <div class="card">
        <div class="card__header"><h3 style="font-size:.88rem;font-weight:600;color:#374151;">📋 Observações</h3></div>
        <div class="card__body"><p style="font-size:.84rem;line-height:1.7;">{{ $orcamento->detalhes }}</p></div>
    </div>
    @endif

    {{-- Área de aprovação ou status --}}
    @if($orcamento->status === 'aguardando')
    <div class="card">
        <div class="card__header">
            <h3 style="font-size:.88rem;font-weight:600;color:#374151;">✍️ Assinatura Digital</h3>
            <p style="font-size:.76rem;color:#9ca3af;margin-top:4px;">Assine no espaço abaixo e clique em Aprovar</p>
        </div>
        <div class="card__body">
            <canvas id="canvas-assinatura" width="600" height="160"></canvas>
            <div style="display:flex;gap:8px;margin-top:8px;justify-content:flex-end;">
                <button onclick="limparAssinatura()" style="font-size:.75rem;color:#9ca3af;background:none;border:none;cursor:pointer;padding:4px 8px;">
                    Limpar assinatura
                </button>
            </div>
        </div>
    </div>

    <div id="area-botoes">
        <div style="display:grid;grid-template-columns:1fr 1fr;gap:10px;margin-top:4px;">
            <button class="btn btn-aprovar" id="btn-aprovar" onclick="aprovarOrcamento()">
                ✅ Aprovar Orçamento
            </button>
            <button class="btn btn-reprovar" id="btn-reprovar" onclick="reprovarOrcamento()">
                ❌ Não Aprovar
            </button>
        </div>
        <p style="text-align:center;font-size:.72rem;color:#d1d5db;margin-top:10px;">
            Ao clicar em "Aprovar", você confirma estar de acordo com os termos deste orçamento.
        </p>
    </div>

    @elseif($orcamento->status === 'aprovado')
    <div class="alert-success">
        <div style="font-size:2rem;margin-bottom:8px;">✅</div>
        <h3 style="font-weight:700;color:#065f46;margin-bottom:4px;">Orçamento Aprovado!</h3>
        <p style="font-size:.83rem;color:#374151;">Aprovado em {{ $orcamento->assinado_em?->format('d/m/Y \à\s H:i') }}.</p>
        <p style="font-size:.83rem;color:#374151;margin-top:6px;">Em breve entraremos em contato para agendar o serviço.</p>
    </div>
    @else
    <div class="alert-danger">
        <div style="font-size:2rem;margin-bottom:8px;">❌</div>
        <h3 style="font-weight:700;color:#991b1b;margin-bottom:4px;">Orçamento Recusado</h3>
        <p style="font-size:.83rem;color:#374151;">Em caso de dúvidas, entre em contato conosco.</p>
    </div>
    @endif

</div>

@if($orcamento->status === 'aguardando')
<script>
// ── Canvas de assinatura ──────────────────────────────────────
const canvas = document.getElementById('canvas-assinatura');
const ctx    = canvas.getContext('2d');
let desenhando = false;
let temAssinatura = false;

// Ajusta DPI
function ajustarCanvas() {
    const dpr  = window.devicePixelRatio || 1;
    const rect = canvas.getBoundingClientRect();
    canvas.width  = rect.width  * dpr;
    canvas.height = rect.height * dpr;
    ctx.scale(dpr, dpr);
    ctx.strokeStyle = '#1e2535';
    ctx.lineWidth   = 2.5;
    ctx.lineCap     = 'round';
    ctx.lineJoin    = 'round';
}

window.addEventListener('resize', ajustarCanvas);
ajustarCanvas();

function getPos(e) {
    const rect = canvas.getBoundingClientRect();
    const src  = e.touches ? e.touches[0] : e;
    return { x: src.clientX - rect.left, y: src.clientY - rect.top };
}

canvas.addEventListener('mousedown',  e => { desenhando = true; ctx.beginPath(); ctx.moveTo(...Object.values(getPos(e))); canvas.classList.add('assinando'); });
canvas.addEventListener('mousemove',  e => { if (!desenhando) return; const {x,y} = getPos(e); ctx.lineTo(x,y); ctx.stroke(); temAssinatura = true; });
canvas.addEventListener('mouseup',    () => desenhando = false);
canvas.addEventListener('mouseleave', () => desenhando = false);
canvas.addEventListener('touchstart', e => { e.preventDefault(); desenhando = true; ctx.beginPath(); ctx.moveTo(...Object.values(getPos(e))); canvas.classList.add('assinando'); }, { passive: false });
canvas.addEventListener('touchmove',  e => { e.preventDefault(); if (!desenhando) return; const {x,y} = getPos(e); ctx.lineTo(x,y); ctx.stroke(); temAssinatura = true; }, { passive: false });
canvas.addEventListener('touchend',   () => desenhando = false);

function limparAssinatura() {
    const rect = canvas.getBoundingClientRect();
    ctx.clearRect(0, 0, rect.width, rect.height);
    temAssinatura = false;
    canvas.classList.remove('assinando');
}

async function aprovarOrcamento() {
    if (!temAssinatura) {
        alert('Por favor, assine no espaço acima antes de aprovar.');
        return;
    }

    const btn = document.getElementById('btn-aprovar');
    btn.disabled    = true;
    btn.textContent = 'Enviando...';

    const assinatura = canvas.toDataURL('image/png');

    try {
        const res  = await fetch('{{ route("orcamento.aprovar.store", $orcamento->token_aprovacao) }}', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': '{{ csrf_token() }}' },
            body: JSON.stringify({ assinatura, aprovado: true }),
        });
        const data = await res.json();

        document.getElementById('area-botoes').innerHTML = `
            <div class="alert-success">
                <div style="font-size:2.5rem;margin-bottom:8px;">✅</div>
                <h3 style="font-weight:700;color:#065f46;font-size:1.1rem;margin-bottom:6px;">Orçamento Aprovado!</h3>
                <p style="font-size:.85rem;color:#374151;">${data.mensagem}</p>
            </div>`;
    } catch(e) {
        btn.disabled    = false;
        btn.textContent = '✅ Aprovar Orçamento';
        alert('Erro ao enviar. Tente novamente.');
    }
}

async function reprovarOrcamento() {
    if (!confirm('Confirma a recusa deste orçamento?')) return;

    const btn = document.getElementById('btn-reprovar');
    btn.disabled    = true;
    btn.textContent = 'Processando...';

    try {
        const res  = await fetch('{{ route("orcamento.aprovar.store", $orcamento->token_aprovacao) }}', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': '{{ csrf_token() }}' },
            body: JSON.stringify({ assinatura: '', aprovado: false }),
        });
        const data = await res.json();

        document.getElementById('area-botoes').innerHTML = `
            <div class="alert-danger">
                <div style="font-size:2.5rem;margin-bottom:8px;">❌</div>
                <h3 style="font-weight:700;color:#991b1b;font-size:1.1rem;margin-bottom:6px;">Orçamento Recusado</h3>
                <p style="font-size:.85rem;color:#374151;">${data.mensagem}</p>
            </div>`;
    } catch(e) {
        btn.disabled    = false;
        btn.textContent = '❌ Não Aprovar';
        alert('Erro ao enviar. Tente novamente.');
    }
}
</script>
@endif

</body>
</html>
