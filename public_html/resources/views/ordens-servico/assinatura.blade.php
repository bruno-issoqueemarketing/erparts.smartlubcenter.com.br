<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Autorização de Serviço — OS {{ $os->numero }}</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@300;400;500;600;700&family=DM+Mono:wght@400;500&display=swap" rel="stylesheet">
    <style>
        *{box-sizing:border-box;margin:0;padding:0;}
        body{font-family:'DM Sans',sans-serif;background:#f1f5f9;color:#111827;min-height:100vh;}

        .wrap{max-width:680px;margin:0 auto;padding:24px 16px 48px;}

        /* Header */
        .top{background:#fff;border-bottom:1px solid #e5e7eb;padding:14px 24px;display:flex;align-items:center;gap:14px;position:sticky;top:0;z-index:10;}
        .logo-mark{width:36px;height:36px;border-radius:10px;background:#e63946;display:flex;align-items:center;justify-content:center;flex-shrink:0;}
        .top-info{flex:1;}
        .top-title{font-size:.95rem;font-weight:700;color:#111827;}
        .top-sub{font-size:.73rem;color:#9ca3af;}

        /* Cards */
        .card{background:#fff;border:1px solid #e5e7eb;border-radius:14px;overflow:hidden;margin-bottom:16px;}
        .card__head{padding:13px 18px;border-bottom:1px solid #f1f5f9;display:flex;align-items:center;gap:8px;}
        .card__head h2{font-size:.85rem;font-weight:600;color:#374151;}
        .card__body{padding:18px;}

        /* Info */
        .info-row{display:flex;justify-content:space-between;align-items:flex-start;padding:7px 0;border-bottom:1px solid #f9fafb;font-size:.83rem;}
        .info-row:last-child{border-bottom:none;}
        .info-row .k{color:#9ca3af;flex-shrink:0;}
        .info-row .v{font-weight:500;text-align:right;max-width:65%;}

        /* Tabela itens */
        .it{width:100%;border-collapse:collapse;font-size:.82rem;}
        .it th{font-size:.68rem;font-weight:600;color:#9ca3af;text-transform:uppercase;letter-spacing:.05em;padding:8px 12px;text-align:left;border-bottom:1px solid #f1f5f9;background:#fafafa;}
        .it td{padding:10px 12px;border-bottom:1px solid #f9fafb;vertical-align:middle;}
        .it tr:last-child td{border-bottom:none;}
        .num{text-align:right;font-variant-numeric:tabular-nums;}

        /* Total */
        .total-box{background:#f9fafb;border-radius:10px;padding:14px 18px;}
        .tot-row{display:flex;justify-content:space-between;padding:4px 0;font-size:.83rem;color:#6b7280;}
        .tot-row.grand{font-size:1.05rem;font-weight:700;color:#e63946;padding-top:10px;margin-top:6px;border-top:2px solid #e5e7eb;}

        /* Placa */
        .placa{font-family:'DM Mono',monospace;font-size:.82rem;font-weight:700;background:#1e2535;color:#fff;padding:2px 8px;border-radius:5px;letter-spacing:.06em;}

        /* Canvas assinatura */
        #canvas-assinatura{border:2px dashed #e5e7eb;border-radius:10px;background:#fafafa;cursor:crosshair;touch-action:none;width:100%;height:180px;display:block;}
        #canvas-assinatura.assinado{border-color:#10b981;border-style:solid;}

        /* Botões */
        .btn{display:inline-flex;align-items:center;gap:6px;padding:10px 18px;border-radius:10px;font-size:.85rem;font-weight:600;cursor:pointer;border:none;transition:all .15s;}
        .btn-primary{background:#e63946;color:#fff;}
        .btn-primary:hover{background:#c1121f;}
        .btn-danger{background:#ef4444;color:#fff;}
        .btn-danger:hover{background:#dc2626;}
        .btn-ghost{background:#f1f5f9;color:#374151;border:1px solid #e5e7eb;}
        .btn-ghost:hover{background:#e5e7eb;}
        .btn:disabled{opacity:.5;cursor:not-allowed;}

        /* Estado já assinado */
        .signed-banner{background:rgba(16,185,129,.08);border:1px solid rgba(16,185,129,.3);border-radius:12px;padding:18px;text-align:center;color:#065f46;}
        .signed-banner .icon{font-size:2rem;margin-bottom:8px;}
        .signed-banner h3{font-size:1rem;font-weight:700;margin-bottom:4px;}
        .signed-banner p{font-size:.82rem;color:#6b7280;}

        /* Status badge */
        .badge{display:inline-flex;align-items:center;gap:5px;padding:3px 10px;border-radius:20px;font-size:.73rem;font-weight:700;}

        @media(max-width:500px){
            .wrap{padding:16px 10px 40px;}
            .it th,.it td{padding:7px 8px;}
        }
    </style>
</head>
<body>

{{-- Header fixo --}}
<div class="top">
    <div class="logo-mark">
        <svg width="20" height="20" viewBox="0 0 36 36" fill="none">
            <path d="M8 10h12a6 6 0 010 12H8V10z" fill="white" opacity=".9"/>
            <path d="M14 22h10a4 4 0 010 8H14v-8z" fill="white" opacity=".6"/>
        </svg>
    </div>
    <div class="top-info">
        <div class="top-title">{{ $os->empresa->nome_fantasia ?? $os->empresa->razao_social }}</div>
        <div class="top-sub">Autorização de Serviço — OS {{ $os->numero }}</div>
    </div>
</div>

<div class="wrap">

    {{-- Dados da OS --}}
    <div class="card">
        <div class="card__head">
            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="#e63946" stroke-width="2"><path d="M14.7 6.3a1 1 0 000 1.4l1.6 1.6a1 1 0 001.4 0l3.77-3.77a6 6 0 01-7.94 7.94l-6.91 6.91a2.12 2.12 0 01-3-3l6.91-6.91a6 6 0 017.94-7.94l-3.76 3.76z"/></svg>
            <h2>Dados da Ordem de Serviço</h2>
        </div>
        <div class="card__body" style="padding:12px 18px;">
            <div class="info-row"><span class="k">Número</span><span class="v" style="font-family:'DM Mono',monospace;font-weight:700;color:#e63946;">{{ $os->numero }}</span></div>
            <div class="info-row"><span class="k">Data de abertura</span><span class="v">{{ $os->created_at->format('d/m/Y \à\s H:i') }}</span></div>
            @if($os->previsao_entrega)
            <div class="info-row"><span class="k">Previsão de entrega</span><span class="v">{{ $os->previsao_entrega->format('d/m/Y H:i') }}</span></div>
            @endif
            <div class="info-row"><span class="k">Cliente</span><span class="v">{{ $os->cliente?->nome_completo ?? $os->cliente?->razao_social ?? '—' }}</span></div>
            @if($os->veiculo)
            <div class="info-row">
                <span class="k">Veículo</span>
                <span class="v">
                    <span class="placa">{{ $os->veiculo->placa }}</span>
                    <span style="font-size:.75rem;color:#6b7280;margin-left:5px;">{{ $os->veiculo->marca }} {{ $os->veiculo->modelo }}</span>
                </span>
            </div>
            @endif
            @if($os->km)
            <div class="info-row"><span class="k">KM Atual</span><span class="v">{{ number_format($os->km, 0, ',', '.') }} km</span></div>
            @endif
        </div>
    </div>

    {{-- Produtos --}}
    @if($os->produtos->count())
    <div class="card">
        <div class="card__head">
            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="#e63946" stroke-width="2"><path d="M21 16V8a2 2 0 00-1-1.73l-7-4a2 2 0 00-2 0l-7 4A2 2 0 003 8v8a2 2 0 001 1.73l7 4a2 2 0 002 0l7-4A2 2 0 0021 16z"/></svg>
            <h2>Produtos</h2>
        </div>
        <div style="overflow-x:auto;">
            <table class="it">
                <thead>
                    <tr>
                        <th>Produto</th>
                        <th class="num">Qtd</th>
                        <th class="num">Unit.</th>
                        <th class="num">Subtotal</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($os->produtos as $item)
                    <tr>
                        <td style="font-weight:500;">{{ $item->produto?->titulo ?? 'Produto' }}</td>
                        <td class="num">{{ number_format($item->quantidade, 0, ',', '.') }}</td>
                        <td class="num">R$ {{ number_format($item->preco_unitario, 2, ',', '.') }}</td>
                        <td class="num" style="font-weight:600;">R$ {{ number_format($item->subtotal, 2, ',', '.') }}</td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
    @endif

    {{-- Serviços --}}
    @if($os->servicos->count())
    <div class="card">
        <div class="card__head">
            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="#e63946" stroke-width="2"><path d="M14.7 6.3a1 1 0 000 1.4l1.6 1.6a1 1 0 001.4 0l3.77-3.77a6 6 0 01-7.94 7.94l-6.91 6.91a2.12 2.12 0 01-3-3l6.91-6.91a6 6 0 017.94-7.94l-3.76 3.76z"/></svg>
            <h2>Serviços</h2>
        </div>
        <div style="overflow-x:auto;">
            <table class="it">
                <thead>
                    <tr>
                        <th>Serviço</th>
                        <th class="num">Qtd</th>
                        <th class="num">Unit.</th>
                        <th class="num">Subtotal</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($os->servicos as $item)
                    <tr>
                        <td style="font-weight:500;">{{ $item->servico?->titulo ?? 'Serviço' }}</td>
                        <td class="num">{{ number_format($item->quantidade, 0, ',', '.') }}</td>
                        <td class="num">R$ {{ number_format($item->preco_unitario, 2, ',', '.') }}</td>
                        <td class="num" style="font-weight:600;">R$ {{ number_format($item->subtotal, 2, ',', '.') }}</td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
    @endif

    {{-- Avulsos --}}
    @if($os->avulsos->count())
    <div class="card">
        <div class="card__head">
            <h2>Itens Avulsos</h2>
        </div>
        <div style="overflow-x:auto;">
            <table class="it">
                <thead>
                    <tr>
                        <th>Descrição</th>
                        <th class="num">Qtd</th>
                        <th class="num">Unit.</th>
                        <th class="num">Subtotal</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($os->avulsos as $item)
                    <tr>
                        <td style="font-weight:500;">{{ $item->descricao }}</td>
                        <td class="num">{{ number_format($item->quantidade, 0, ',', '.') }}</td>
                        <td class="num">R$ {{ number_format($item->preco_unitario, 2, ',', '.') }}</td>
                        <td class="num" style="font-weight:600;">R$ {{ number_format($item->subtotal, 2, ',', '.') }}</td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
    @endif

    {{-- Total --}}
    @php
        $sub     = $os->produtos->sum('subtotal') + $os->servicos->sum('subtotal') + $os->avulsos->sum('subtotal');
        $descVal = $sub * ($os->desconto_percentual / 100);
    @endphp
    <div class="card">
        <div class="card__body">
            <div class="total-box">
                <div class="tot-row"><span>Subtotal</span><span>R$ {{ number_format($sub, 2, ',', '.') }}</span></div>
                @if($os->desconto_percentual > 0)
                <div class="tot-row" style="color:#ef4444;"><span>Desconto ({{ number_format($os->desconto_percentual,1) }}%)</span><span>-R$ {{ number_format($descVal,2,',','.') }}</span></div>
                @endif
                @if((float)$os->frete > 0)
                <div class="tot-row"><span>Frete</span><span>R$ {{ number_format($os->frete,2,',','.') }}</span></div>
                @endif
                @if((float)$os->guincho > 0)
                <div class="tot-row"><span>Guincho</span><span>R$ {{ number_format($os->guincho,2,',','.') }}</span></div>
                @endif
                @if((float)$os->juros > 0)
                <div class="tot-row"><span>Juros</span><span>R$ {{ number_format($os->juros,2,',','.') }}</span></div>
                @endif
                <div class="tot-row grand"><span>Total</span><span>R$ {{ number_format($os->valor_total,2,',','.') }}</span></div>
            </div>
        </div>
    </div>

    {{-- Observações --}}
    @if($os->detalhes || $os->observacoes)
    <div class="card">
        <div class="card__head"><h2>Observações</h2></div>
        <div class="card__body">
            @if($os->detalhes)
            <p style="font-size:.83rem;color:#374151;white-space:pre-wrap;margin-bottom:{{ $os->observacoes ? '12px' : '0' }};">{{ $os->detalhes }}</p>
            @endif
            @if($os->observacoes)
            <p style="font-size:.83rem;color:#374151;white-space:pre-wrap;">{{ $os->observacoes }}</p>
            @endif
        </div>
    </div>
    @endif

    {{-- Seção de assinatura --}}
    @if($os->assinado_em)
        <div class="signed-banner">
            <div class="icon">✅</div>
            <h3>Esta OS já foi assinada</h3>
            <p>Assinado em {{ $os->assinado_em->format('d/m/Y \à\s H:i') }}</p>
            @if($os->autorizado_em)
                <p style="margin-top:6px;color:#059669;font-weight:600;">Serviço autorizado.</p>
            @else
                <p style="margin-top:6px;color:#ef4444;font-weight:600;">Serviço não autorizado.</p>
            @endif
        </div>
    @else
        <div class="card" id="secao-assinatura">
            <div class="card__head">
                <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="#e63946" stroke-width="2"><path d="M12 19l7-7 3 3-7 7-3-3z"/><path d="M18 13l-1.5-7.5L2 2l3.5 14.5L13 18l5-5z"/><path d="M2 2l7.586 7.586"/><circle cx="11" cy="11" r="2"/></svg>
                <h2>Assinatura Digital</h2>
            </div>
            <div class="card__body">
                <p style="font-size:.82rem;color:#6b7280;margin-bottom:14px;">
                    Ao assinar, você confirma que está ciente dos serviços e valores listados acima.
                    Assine no espaço abaixo usando o dedo ou mouse.
                </p>

                <canvas id="canvas-assinatura"></canvas>

                <div style="display:flex;gap:8px;margin-top:12px;flex-wrap:wrap;">
                    <button class="btn btn-ghost" onclick="limparAssinatura()" type="button">
                        <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="1 4 1 10 7 10"/><path d="M3.51 15a9 9 0 102.13-9.36L1 10"/></svg>
                        Limpar
                    </button>
                    <div style="flex:1;"></div>
                    <button class="btn btn-danger" id="btn-nao-autorizar" onclick="enviarResposta(false)" type="button">
                        ❌ Não autorizar
                    </button>
                    <button class="btn btn-primary" id="btn-autorizar" onclick="enviarResposta(true)" type="button">
                        ✅ Autorizar serviço
                    </button>
                </div>

                <p id="erro-assinatura" style="display:none;color:#ef4444;font-size:.78rem;margin-top:10px;">Por favor, assine antes de confirmar.</p>
            </div>
        </div>
    @endif

</div>

<script>
// ── Canvas de assinatura ──────────────────────────────────────────────────────
const canvas = document.getElementById('canvas-assinatura');
let ctx = null;
let desenhando = false;
let temAssinatura = false;

if (canvas) {
    ctx = canvas.getContext('2d');

    function redimensionar() {
        const ratio = window.devicePixelRatio || 1;
        const w = canvas.offsetWidth;
        const h = canvas.offsetHeight;
        canvas.width  = w * ratio;
        canvas.height = h * ratio;
        ctx.scale(ratio, ratio);
        ctx.strokeStyle = '#111827';
        ctx.lineWidth   = 2.5;
        ctx.lineCap     = 'round';
        ctx.lineJoin    = 'round';
    }
    redimensionar();
    window.addEventListener('resize', redimensionar);

    function posicao(e) {
        const rect = canvas.getBoundingClientRect();
        const src  = e.touches ? e.touches[0] : e;
        return { x: src.clientX - rect.left, y: src.clientY - rect.top };
    }

    canvas.addEventListener('mousedown',  e => { desenhando = true; const p = posicao(e); ctx.beginPath(); ctx.moveTo(p.x, p.y); });
    canvas.addEventListener('mousemove',  e => { if (!desenhando) return; const p = posicao(e); ctx.lineTo(p.x, p.y); ctx.stroke(); temAssinatura = true; canvas.classList.add('assinado'); });
    canvas.addEventListener('mouseup',    () => desenhando = false);
    canvas.addEventListener('mouseleave', () => desenhando = false);

    canvas.addEventListener('touchstart',  e => { e.preventDefault(); desenhando = true; const p = posicao(e); ctx.beginPath(); ctx.moveTo(p.x, p.y); }, { passive: false });
    canvas.addEventListener('touchmove',   e => { e.preventDefault(); if (!desenhando) return; const p = posicao(e); ctx.lineTo(p.x, p.y); ctx.stroke(); temAssinatura = true; canvas.classList.add('assinado'); }, { passive: false });
    canvas.addEventListener('touchend',    () => desenhando = false);
}

function limparAssinatura() {
    if (!canvas || !ctx) return;
    const ratio = window.devicePixelRatio || 1;
    ctx.clearRect(0, 0, canvas.width / ratio, canvas.height / ratio);
    canvas.classList.remove('assinado');
    temAssinatura = false;
    document.getElementById('erro-assinatura').style.display = 'none';
}

async function enviarResposta(aprovado) {
    if (!temAssinatura) {
        document.getElementById('erro-assinatura').style.display = 'block';
        canvas.scrollIntoView({ behavior: 'smooth', block: 'center' });
        return;
    }
    document.getElementById('erro-assinatura').style.display = 'none';

    const btnA = document.getElementById('btn-autorizar');
    const btnN = document.getElementById('btn-nao-autorizar');
    btnA.disabled = true;
    btnN.disabled = true;
    btnA.textContent = aprovado ? 'Enviando...' : '✅ Autorizar serviço';
    btnN.textContent = !aprovado ? 'Enviando...' : '❌ Não autorizar';

    const assinatura = canvas.toDataURL('image/png');

    try {
        const res = await fetch('{{ route("os.assinar.store", $os->token_assinatura) }}', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content,
            },
            body: JSON.stringify({ assinatura, aprovado }),
        });
        const json = await res.json();

        document.getElementById('secao-assinatura').innerHTML = `
            <div style="padding:30px;text-align:center;">
                <div style="font-size:2.5rem;margin-bottom:12px;">${aprovado ? '✅' : '❌'}</div>
                <h3 style="font-size:1.05rem;font-weight:700;color:#111827;margin-bottom:8px;">${json.mensagem ?? 'Resposta registrada!'}</h3>
                <p style="font-size:.83rem;color:#9ca3af;">Pode fechar esta página.</p>
            </div>`;
    } catch(e) {
        btnA.disabled = false;
        btnN.disabled = false;
        btnA.textContent = '✅ Autorizar serviço';
        btnN.textContent = '❌ Não autorizar';
        alert('Erro ao enviar. Verifique sua conexão e tente novamente.');
    }
}
</script>

</body>
</html>
