@extends('layouts.app')
@section('title', 'Garantia ' . $garantia->numero)

@pushOnce('styles')
<style>
.gar-info{display:grid;grid-template-columns:repeat(auto-fill,minmax(200px,1fr));gap:14px;margin-bottom:24px;}
.gar-info__item label{display:block;font-size:11px;text-transform:uppercase;color:#9ca3af;letter-spacing:.5px;margin-bottom:3px;}
.gar-info__item span{font-size:14px;color:#111827;font-weight:500;}
.badge-status{display:inline-flex;align-items:center;gap:5px;padding:4px 12px;border-radius:20px;font-size:13px;font-weight:600;}
.badge-status::before{content:'';width:8px;height:8px;border-radius:50%;background:currentColor;opacity:.7;}
.status-aberta     {background:#fef3c7;color:#92400e;}
.status-em_analise {background:#dbeafe;color:#1e40af;}
.status-aprovada   {background:#d1fae5;color:#065f46;}
.status-reprovada  {background:#fee2e2;color:#991b1b;}
.status-resolvida  {background:#f3f4f6;color:#374151;}
.status-cancelada  {background:#f9fafb;color:#9ca3af;}
.img-thumb{width:90px;height:90px;object-fit:cover;border-radius:8px;border:1px solid #e5e7eb;cursor:pointer;transition:transform .12s;}
.img-thumb:hover{transform:scale(1.05);}
.timeline-item{display:flex;gap:12px;padding:10px 0;border-bottom:1px solid #f3f4f6;}
.timeline-item:last-child{border:none;}
.timeline-dot{width:10px;height:10px;border-radius:50%;background:#6366f1;flex-shrink:0;margin-top:4px;}
</style>
@endPushOnce

@section('content')

<div class="page-header">
    <div>
        <h1 class="page-title">Garantia {{ $garantia->numero }}</h1>
        <p class="page-subtitle">Aberta em {{ $garantia->data_abertura?->format('d/m/Y') }}</p>
    </div>
    <div style="display:flex;gap:8px;">
        <a href="{{ route('garantias.index') }}" class="btn btn--secondary">
            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M15 18l-6-6 6-6"/></svg>
            Voltar
        </a>
    </div>
</div>

<div style="display:grid;grid-template-columns:1fr 340px;gap:20px;align-items:start;" class="gar-layout">

    {{-- Coluna Principal --}}
    <div>

        {{-- Cabeçalho da Garantia --}}
        <div class="card" style="margin-bottom:16px;">
            <div class="card__body" style="padding:20px 24px;">
                <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:16px;">
                    <div style="display:flex;align-items:center;gap:12px;">
                        <span class="badge-status status-{{ $garantia->status }}">{{ $garantia->status_label }}</span>
                        @if($garantia->tipo === 'venda')
                            <span style="background:#dbeafe;color:#1e40af;padding:3px 10px;border-radius:10px;font-size:12px;font-weight:600;">Venda</span>
                        @else
                            <span style="background:#fef3c7;color:#92400e;padding:3px 10px;border-radius:10px;font-size:12px;font-weight:600;">Compra</span>
                        @endif
                        @if($garantia->credito_gerado)
                            <span style="background:#d1fae5;color:#065f46;padding:3px 10px;border-radius:10px;font-size:12px;font-weight:600;">
                                Crédito R$ {{ number_format($garantia->valor_credito, 2, ',', '.') }} gerado
                            </span>
                        @endif
                    </div>
                </div>

                <div class="gar-info">
                    @if($garantia->cliente)
                    <div class="gar-info__item">
                        <label>Cliente</label>
                        <span>{{ $garantia->cliente->razao_social ?? $garantia->cliente->nome_completo }}</span>
                    </div>
                    @endif
                    @if($garantia->fornecedor)
                    <div class="gar-info__item">
                        <label>Fornecedor</label>
                        <span>{{ $garantia->fornecedor->razao_social }}</span>
                    </div>
                    @endif
                    @if($garantia->produto)
                    <div class="gar-info__item">
                        <label>Produto</label>
                        <span>{{ $garantia->produto->titulo }}</span>
                    </div>
                    @endif
                    <div class="gar-info__item">
                        <label>Quantidade</label>
                        <span>{{ number_format($garantia->quantidade, 0, ',', '.') }} unidade(s)</span>
                    </div>
                    <div class="gar-info__item">
                        <label>Valor do Produto</label>
                        <span>R$ {{ number_format($garantia->valor_produto, 2, ',', '.') }}</span>
                    </div>
                    <div class="gar-info__item">
                        <label>Registrado por</label>
                        <span>{{ $garantia->usuario?->name ?? '—' }}</span>
                    </div>
                    @if($garantia->origem && $garantia->origem !== 'manual')
                    <div class="gar-info__item">
                        <label>Origem</label>
                        <span>{{ strtoupper($garantia->origem) }} #{{ $garantia->origem_id }}</span>
                    </div>
                    @endif
                </div>

                <div style="background:#f9fafb;border-radius:8px;padding:14px;margin-bottom:12px;">
                    <label style="font-size:11px;text-transform:uppercase;color:#9ca3af;letter-spacing:.5px;display:block;margin-bottom:6px;">Motivo / Defeito</label>
                    <p style="margin:0;color:#111827;font-size:14px;line-height:1.6;">{{ $garantia->motivo }}</p>
                </div>

                @if($garantia->observacoes)
                <div style="background:#f9fafb;border-radius:8px;padding:14px;">
                    <label style="font-size:11px;text-transform:uppercase;color:#9ca3af;letter-spacing:.5px;display:block;margin-bottom:6px;">Observações</label>
                    <p style="margin:0;color:#374151;font-size:13px;line-height:1.6;">{{ $garantia->observacoes }}</p>
                </div>
                @endif
            </div>
        </div>

        {{-- Resolução (se resolvida) --}}
        @if($garantia->resolucao)
        <div class="card" style="margin-bottom:16px;">
            <div class="card__body" style="padding:20px 24px;">
                <h3 style="margin:0 0 14px;font-size:15px;">Resolução</h3>
                <div class="gar-info">
                    <div class="gar-info__item">
                        <label>Tipo de Resolução</label>
                        <span>{{ $garantia->resolucao_label }}</span>
                    </div>
                    @if($garantia->data_resolucao)
                    <div class="gar-info__item">
                        <label>Data de Resolução</label>
                        <span>{{ $garantia->data_resolucao->format('d/m/Y H:i') }}</span>
                    </div>
                    @endif
                    @if($garantia->usuarioResolucao)
                    <div class="gar-info__item">
                        <label>Resolvido por</label>
                        <span>{{ $garantia->usuarioResolucao->name }}</span>
                    </div>
                    @endif
                </div>
                @if($garantia->observacoes_resolucao)
                <div style="background:#f9fafb;border-radius:8px;padding:14px;margin-top:12px;">
                    <label style="font-size:11px;text-transform:uppercase;color:#9ca3af;letter-spacing:.5px;display:block;margin-bottom:6px;">Observações da Resolução</label>
                    <p style="margin:0;color:#374151;font-size:13px;line-height:1.6;">{{ $garantia->observacoes_resolucao }}</p>
                </div>
                @endif
            </div>
        </div>
        @endif

        {{-- Imagens --}}
        <div class="card">
            <div class="card__body" style="padding:20px 24px;">
                <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:14px;">
                    <h3 style="margin:0;font-size:15px;">Imagens</h3>
                    @if(in_array($garantia->status, ['aberta','em_analise','aprovada']))
                    <button class="btn btn--secondary btn--sm" onclick="document.getElementById('inp-nova-img').click()">
                        + Adicionar
                    </button>
                    <input type="file" id="inp-nova-img" accept="image/*" style="display:none;" onchange="uploadImagem(this)">
                    @endif
                </div>

                <div id="galeria-imgs" style="display:flex;flex-wrap:wrap;gap:8px;">
                    @forelse($garantia->imagens as $img)
                    <div style="position:relative;" id="img-{{ $img->id }}">
                        <img src="{{ $img->url }}" class="img-thumb" alt="{{ $img->nome_original }}"
                             onclick="abrirImagem('{{ $img->url }}')">
                        @if(in_array($garantia->status, ['aberta','em_analise','aprovada']))
                        <button onclick="excluirImagem({{ $img->id }})"
                                style="position:absolute;top:-5px;right:-5px;width:18px;height:18px;background:#ef4444;color:#fff;border-radius:50%;border:none;cursor:pointer;font-size:10px;line-height:1;display:flex;align-items:center;justify-content:center;">✕</button>
                        @endif
                    </div>
                    @empty
                    <p style="color:#9ca3af;font-size:13px;margin:0;" id="sem-imagens">Nenhuma imagem adicionada.</p>
                    @endforelse
                </div>
            </div>
        </div>

    </div>

    {{-- Coluna Lateral: Ações --}}
    <div>

        {{-- Alterar Status --}}
        @if(!in_array($garantia->status, ['resolvida','cancelada']))
        <div class="card" style="margin-bottom:16px;">
            <div class="card__body" style="padding:18px 20px;">
                <h3 style="margin:0 0 12px;font-size:14px;">Alterar Status</h3>
                <div style="display:flex;flex-direction:column;gap:6px;">
                    @php
                    $transicoes = [
                        'aberta'     => ['em_analise' => 'Colocar em Análise', 'aprovada' => 'Aprovar', 'reprovada' => 'Reprovar', 'cancelada' => 'Cancelar'],
                        'em_analise' => ['aprovada' => 'Aprovar', 'reprovada' => 'Reprovar', 'cancelada' => 'Cancelar'],
                        'aprovada'   => ['reprovada' => 'Reprovar', 'cancelada' => 'Cancelar'],
                        'reprovada'  => ['aberta' => 'Reabrir'],
                    ];
                    $opcoes = $transicoes[$garantia->status] ?? [];
                    @endphp
                    @foreach($opcoes as $st => $label)
                    <button class="btn btn--sm {{ in_array($st,['cancelada','reprovada']) ? 'btn--danger' : (in_array($st,['aprovada']) ? 'btn--success' : 'btn--secondary') }}"
                            onclick="alterarStatus('{{ $st }}', '{{ $label }}')">
                        {{ $label }}
                    </button>
                    @endforeach
                </div>
            </div>
        </div>
        @endif

        {{-- Resolver --}}
        @if($garantia->podeResolver())
        <div class="card" style="margin-bottom:16px;">
            <div class="card__body" style="padding:18px 20px;">
                <h3 style="margin:0 0 14px;font-size:14px;">Resolução da Garantia</h3>
                <div class="form-group">
                    <label class="form-label">Tipo de Resolução <span style="color:red">*</span></label>
                    <select id="sel-resolucao" class="form-control">
                        <option value="">Selecione...</option>
                        @foreach(\App\Models\Garantia::RESOLUCAO_LABELS as $val => $lbl)
                        @if($garantia->tipo === 'venda' || $val !== 'credito_cliente')
                        <option value="{{ $val }}">{{ $lbl }}</option>
                        @endif
                        @endforeach
                    </select>
                </div>
                <div id="wrap-credito" style="display:none;" class="form-group">
                    <label class="form-label">Valor do Crédito (R$)</label>
                    <input type="number" id="inp-credito" class="form-control" min="0" step="0.01"
                           value="{{ number_format($garantia->valor_produto, 2, '.', '') }}">
                    <p style="font-size:11px;color:#6b7280;margin:4px 0 0;">Deixe vazio para usar o valor do produto.</p>
                </div>
                <div class="form-group">
                    <label class="form-label">Observações</label>
                    <textarea id="inp-obs-res" class="form-control" rows="2" placeholder="Observações sobre a resolução..."></textarea>
                </div>
                <button class="btn btn--primary" style="width:100%;" onclick="resolver()">
                    Confirmar Resolução
                </button>
            </div>
        </div>
        @endif

        {{-- Info Resumida --}}
        <div class="card">
            <div class="card__body" style="padding:18px 20px;">
                <h3 style="margin:0 0 12px;font-size:14px;">Histórico</h3>
                <div class="timeline-item">
                    <div class="timeline-dot"></div>
                    <div>
                        <div style="font-size:13px;font-weight:600;">Garantia Aberta</div>
                        <div style="font-size:12px;color:#6b7280;">{{ $garantia->data_abertura?->format('d/m/Y') }} — {{ $garantia->usuario?->name }}</div>
                    </div>
                </div>
                @if($garantia->data_resolucao)
                <div class="timeline-item">
                    <div class="timeline-dot" style="background:#10b981;"></div>
                    <div>
                        <div style="font-size:13px;font-weight:600;">{{ $garantia->resolucao_label }}</div>
                        <div style="font-size:12px;color:#6b7280;">{{ $garantia->data_resolucao->format('d/m/Y H:i') }} — {{ $garantia->usuarioResolucao?->name }}</div>
                    </div>
                </div>
                @endif
            </div>
        </div>

    </div>
</div>

{{-- Lightbox simples --}}
<div id="lightbox" onclick="fecharLightbox()" style="display:none;position:fixed;inset:0;background:rgba(0,0,0,.85);z-index:9999;align-items:center;justify-content:center;cursor:zoom-out;">
    <img id="lightbox-img" style="max-width:90vw;max-height:90vh;border-radius:6px;" src="">
</div>

@endsection

@push('scripts')
<script>
const garantiaId = {{ $garantia->id }};

// ── Alterar Status ────────────────────────────────────────────────────────────
function alterarStatus(status, label) {
    if (!confirm(`Deseja alterar o status para "${label}"?`)) return;

    ajax('{{ route("garantias.status", $garantia->id) }}', 'POST', {status})
        .then(r => {
            if (r.sucesso) location.reload();
            else alert(r.mensagem ?? 'Erro.');
        });
}

// ── Resolver ──────────────────────────────────────────────────────────────────
const selRes = document.getElementById('sel-resolucao');
if (selRes) {
    selRes.addEventListener('change', function() {
        const wrap = document.getElementById('wrap-credito');
        if (wrap) wrap.style.display = this.value === 'credito_cliente' ? 'block' : 'none';
    });
}

function resolver() {
    const resolucao = selRes?.value;
    if (!resolucao) { alert('Selecione o tipo de resolução.'); return; }

    const payload = {
        resolucao,
        valor_credito:         document.getElementById('inp-credito')?.value ?? null,
        observacoes_resolucao: document.getElementById('inp-obs-res')?.value ?? '',
    };

    ajax('{{ route("garantias.resolver", $garantia->id) }}', 'POST', payload)
        .then(r => {
            if (r.sucesso) location.reload();
            else alert(r.mensagem ?? 'Erro.');
        });
}

// ── Imagens ───────────────────────────────────────────────────────────────────
function uploadImagem(input) {
    const file = input.files[0];
    if (!file) return;
    const fd = new FormData();
    fd.append('imagem', file);
    fd.append('_token', '{{ csrf_token() }}');

    fetch('{{ route("garantias.imagem.upload", $garantia->id) }}', {
        method: 'POST',
        headers: {'X-CSRF-TOKEN': '{{ csrf_token() }}', 'Accept': 'application/json'},
        body: fd,
    })
    .then(r => r.json())
    .then(r => {
        if (r.sucesso) {
            document.getElementById('sem-imagens')?.remove();
            const galeria = document.getElementById('galeria-imgs');
            const div = document.createElement('div');
            div.style.position = 'relative';
            div.id = 'img-' + r.dados.id;
            div.innerHTML = `<img src="${r.dados.url}" class="img-thumb" onclick="abrirImagem('${r.dados.url}')">
                <button onclick="excluirImagem(${r.dados.id})" style="position:absolute;top:-5px;right:-5px;width:18px;height:18px;background:#ef4444;color:#fff;border-radius:50%;border:none;cursor:pointer;font-size:10px;line-height:1;display:flex;align-items:center;justify-content:center;">✕</button>`;
            galeria.appendChild(div);
        } else {
            alert(r.mensagem ?? 'Erro ao enviar imagem.');
        }
    })
    .catch(() => alert('Erro ao enviar imagem.'));

    input.value = '';
}

function excluirImagem(id) {
    if (!confirm('Remover esta imagem?')) return;
    ajax('{{ url("garantias/imagem") }}/' + id, 'DELETE')
        .then(r => {
            if (r.sucesso) document.getElementById('img-' + id)?.remove();
            else alert(r.mensagem ?? 'Erro.');
        });
}

// ── Lightbox ──────────────────────────────────────────────────────────────────
function abrirImagem(url) {
    document.getElementById('lightbox-img').src = url;
    const lb = document.getElementById('lightbox');
    lb.style.display = 'flex';
}
function fecharLightbox() {
    document.getElementById('lightbox').style.display = 'none';
}

// ── Responsivo ────────────────────────────────────────────────────────────────
const mq = window.matchMedia('(max-width: 768px)');
function ajustarLayout() {
    const el = document.querySelector('.gar-layout');
    if (el) el.style.gridTemplateColumns = mq.matches ? '1fr' : '1fr 340px';
}
mq.addEventListener('change', ajustarLayout);
ajustarLayout();
</script>
@endpush
