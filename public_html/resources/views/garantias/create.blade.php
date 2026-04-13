@extends('layouts.app')
@section('title', 'Nova Garantia')

@pushOnce('styles')
<style>
.gar-step{display:none;}
.gar-step.active{display:block;}
.tipo-btn{border:2px solid #e5e7eb;border-radius:12px;padding:20px 28px;cursor:pointer;background:#fff;text-align:center;transition:all .15s;flex:1;min-width:160px;}
.tipo-btn:hover{border-color:#6366f1;background:#f5f3ff;}
.tipo-btn.selected{border-color:#6366f1;background:#ede9fe;color:#4f46e5;}
.tipo-btn svg{display:block;margin:0 auto 10px;}
.tipo-btn span{font-weight:600;font-size:15px;}
.origem-card{border:1px solid #e5e7eb;border-radius:10px;padding:14px 16px;cursor:pointer;background:#fff;transition:all .12s;margin-bottom:8px;}
.origem-card:hover{border-color:#6366f1;background:#f5f3ff;}
.origem-card.selected{border-color:#6366f1;background:#ede9fe;}
.origem-card__header{display:flex;justify-content:space-between;align-items:center;margin-bottom:6px;}
.origem-card__num{font-weight:700;font-size:13px;}
.origem-card__data{font-size:12px;color:#6b7280;}
.origem-card__cliente{font-size:12px;color:#374151;margin-bottom:4px;}
.prod-line{display:flex;align-items:center;justify-content:space-between;padding:6px 10px;border:1px solid #e5e7eb;border-radius:6px;margin-bottom:4px;cursor:pointer;background:#fff;transition:all .12s;}
.prod-line:hover{border-color:#6366f1;background:#f5f3ff;}
.prod-line.selected{border-color:#6366f1;background:#ede9fe;font-weight:600;}
.drop-zone{border:2px dashed #d1d5db;border-radius:10px;padding:30px;text-align:center;cursor:pointer;transition:all .15s;background:#fafafa;}
.drop-zone:hover,.drop-zone.over{border-color:#6366f1;background:#f5f3ff;}
.img-preview{width:80px;height:80px;object-fit:cover;border-radius:8px;border:1px solid #e5e7eb;}
.img-thumb{position:relative;display:inline-block;margin:4px;}
.img-thumb__del{position:absolute;top:-5px;right:-5px;width:18px;height:18px;background:#ef4444;color:#fff;border-radius:50%;border:none;cursor:pointer;font-size:10px;display:flex;align-items:center;justify-content:center;line-height:1;}
</style>
@endPushOnce

@section('content')

<div class="page-header">
    <div>
        <h1 class="page-title">Nova Garantia</h1>
        <p class="page-subtitle">Registre uma garantia de venda ao cliente ou de compra do fornecedor</p>
    </div>
    <a href="{{ route('garantias.index') }}" class="btn btn--secondary">
        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M15 18l-6-6 6-6"/></svg>
        Voltar
    </a>
</div>

<div class="card" style="max-width:860px;">
    <div class="card__body" style="padding:28px;">

        {{-- STEP 1: Tipo --}}
        <div class="gar-step active" id="step-tipo">
            <h3 style="margin:0 0 20px;font-size:16px;">1. Qual o tipo da garantia?</h3>
            <div style="display:flex;gap:16px;flex-wrap:wrap;">
                <div class="tipo-btn" onclick="selecionarTipo('venda')">
                    <svg width="32" height="32" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5">
                        <path d="M20 7H4a1 1 0 00-1 1v10a1 1 0 001 1h16a1 1 0 001-1V8a1 1 0 00-1-1z"/><path d="M16 3H8L4 7h16l-4-4z"/>
                    </svg>
                    <span>Garantia de Venda</span>
                    <p style="font-size:12px;color:#6b7280;margin:6px 0 0;">Cliente devolve produto com defeito</p>
                </div>
                <div class="tipo-btn" onclick="selecionarTipo('compra')">
                    <svg width="32" height="32" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5">
                        <rect x="1" y="3" width="22" height="18" rx="2"/><path d="M1 9h22"/>
                    </svg>
                    <span>Garantia de Compra</span>
                    <p style="font-size:12px;color:#6b7280;margin:6px 0 0;">Devolução ao fornecedor</p>
                </div>
            </div>
        </div>

        {{-- STEP 2: Origem --}}
        <div class="gar-step" id="step-origem">
            <h3 style="margin:0 0 4px;font-size:16px;">2. Vincular a uma <span id="lbl-origem-tipo">venda</span>?</h3>
            <p style="color:#6b7280;font-size:13px;margin:0 0 16px;">Busque pelo número do pedido, nome do cliente ou CPF/CNPJ. Ou clique em "Entrada Manual" para preencher manualmente.</p>

            <div style="display:flex;gap:8px;margin-bottom:12px;">
                <input type="text" id="busca-origem" class="form-control" placeholder="Número, nome ou documento..."
                       oninput="debounceOrigem()" style="flex:1;">
                <button type="button" class="btn btn--secondary" onclick="avancarManual()">Entrada Manual</button>
            </div>

            <div id="resultados-origem" style="max-height:340px;overflow-y:auto;"></div>

            <div style="display:flex;gap:8px;margin-top:20px;">
                <button type="button" class="btn btn--secondary" onclick="voltarStep('step-tipo')">Voltar</button>
            </div>
        </div>

        {{-- STEP 3: Produto --}}
        <div class="gar-step" id="step-produto">
            <h3 style="margin:0 0 4px;font-size:16px;">3. Qual produto está com defeito?</h3>
            <p style="color:#6b7280;font-size:13px;margin:0 0 16px;" id="lbl-produtos-origem"></p>

            <div id="lista-produtos-origem"></div>

            <div id="produto-manual-wrap" style="display:none;margin-top:8px;">
                <label class="form-label">Buscar produto manualmente</label>
                <select id="select-produto-manual" class="form-control select2-produto" style="width:100%;" data-placeholder="Nome, código interno ou código do fabricante...">
                    <option></option>
                </select>
            </div>

            <div style="display:flex;gap:8px;margin-top:20px;">
                <button type="button" class="btn btn--secondary" id="btn-volta-step2" onclick="voltarStep('step-origem')">Voltar</button>
            </div>
        </div>

        {{-- STEP 4: Detalhes --}}
        <div class="gar-step" id="step-detalhes">
            <h3 style="margin:0 0 16px;font-size:16px;">4. Detalhes da Garantia</h3>

            {{-- Resumo selecionado --}}
            <div id="resumo-selecao" style="background:#f9fafb;border:1px solid #e5e7eb;border-radius:8px;padding:14px;margin-bottom:20px;font-size:13px;"></div>

            <div style="display:grid;grid-template-columns:1fr 1fr;gap:16px;" class="gar-grid">
                <div class="form-group">
                    <label class="form-label">Quantidade com defeito <span style="color:red">*</span></label>
                    <input type="number" id="inp-quantidade" class="form-control" min="0.001" step="0.001" value="1">
                </div>
                <div class="form-group">
                    <label class="form-label">Valor do Produto (R$) <span style="color:red">*</span></label>
                    <input type="number" id="inp-valor" class="form-control" min="0" step="0.01" value="0">
                </div>
            </div>

            <div class="form-group">
                <label class="form-label">Motivo / Defeito Relatado <span style="color:red">*</span></label>
                <textarea id="inp-motivo" class="form-control" rows="3"
                          placeholder="Descreva o defeito ou motivo da garantia (mínimo 10 caracteres)..."></textarea>
            </div>

            <div class="form-group">
                <label class="form-label">Observações</label>
                <textarea id="inp-obs" class="form-control" rows="2" placeholder="Observações adicionais..."></textarea>
            </div>

            {{-- Upload de imagens --}}
            <div class="form-group">
                <label class="form-label">Imagens (opcional, máx. 5MB por arquivo)</label>
                <div class="drop-zone" id="drop-zone" onclick="document.getElementById('inp-imagens').click()">
                    <svg width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="#9ca3af" stroke-width="1.5" style="margin:0 auto 8px;display:block;">
                        <path d="M21 15v4a2 2 0 01-2 2H5a2 2 0 01-2-2v-4M17 8l-5-5-5 5M12 3v12"/>
                    </svg>
                    <p style="color:#6b7280;margin:0;font-size:13px;">Clique ou arraste fotos do defeito</p>
                </div>
                <input type="file" id="inp-imagens" accept="image/*" multiple style="display:none;" onchange="adicionarImagens(this)">
                <div id="preview-imagens" style="display:flex;flex-wrap:wrap;gap:6px;margin-top:8px;"></div>
            </div>

            <div style="display:flex;gap:8px;margin-top:4px;">
                <button type="button" class="btn btn--secondary" onclick="voltarStep('step-produto')">Voltar</button>
                <button type="button" class="btn btn--primary" id="btn-salvar" onclick="salvarGarantia()">
                    Registrar Garantia
                </button>
            </div>
        </div>

    </div>
</div>

{{-- Dados ocultos --}}
<input type="hidden" id="hd-tipo">
<input type="hidden" id="hd-origem">
<input type="hidden" id="hd-origem-id">
<input type="hidden" id="hd-cliente-id">
<input type="hidden" id="hd-fornecedor-id">
<input type="hidden" id="hd-produto-id">
<input type="hidden" id="hd-preco-unitario">

@endsection

@push('scripts')
<script>
// ── Estado ──────────────────────────────────────────────────────────────────
let tipo          = null;
let origemSel     = null;   // objeto {id, origem, numero, cliente/fornecedor, produtos}
let produtoSel    = null;   // objeto {id, titulo, preco_unitario, quantidade}
let imagensFiles  = [];

// ── Helpers ──────────────────────────────────────────────────────────────────
function irStep(id) {
    document.querySelectorAll('.gar-step').forEach(s => s.classList.remove('active'));
    document.getElementById(id).classList.add('active');
    window.scrollTo({top: 0, behavior: 'smooth'});
}
function voltarStep(id) { irStep(id); }

// ── STEP 1: Tipo ─────────────────────────────────────────────────────────────
function selecionarTipo(t) {
    tipo = t;
    document.querySelectorAll('.tipo-btn').forEach(b => b.classList.remove('selected'));
    event.currentTarget.classList.add('selected');
    document.getElementById('hd-tipo').value = t;
    document.getElementById('lbl-origem-tipo').textContent = t === 'venda' ? 'venda / OS' : 'compra / NF';
    // reset
    origemSel = null; produtoSel = null;
    document.getElementById('busca-origem').value = '';
    document.getElementById('resultados-origem').innerHTML = '';
    irStep('step-origem');
}

// ── STEP 2: Origem ────────────────────────────────────────────────────────────
let debTimer = null;
function debounceOrigem() {
    clearTimeout(debTimer);
    debTimer = setTimeout(buscarOrigem, 400);
}

function buscarOrigem() {
    const q = document.getElementById('busca-origem').value.trim();
    if (q.length < 2) return;
    const el = document.getElementById('resultados-origem');
    el.innerHTML = '<p style="color:#6b7280;font-size:13px;padding:8px">Buscando...</p>';

    ajax('{{ route("garantias.buscar-origem") }}?tipo=' + tipo + '&busca=' + encodeURIComponent(q))
        .then(r => {
            if (!r.sucesso || !r.dados.resultados.length) {
                el.innerHTML = '<p style="color:#6b7280;font-size:13px;padding:8px">Nenhum resultado encontrado.</p>';
                return;
            }
            el.innerHTML = r.dados.resultados.map(item => `
                <div class="origem-card" onclick="selecionarOrigem(${JSON.stringify(item).replace(/"/g,'&quot;')})">
                    <div class="origem-card__header">
                        <span class="origem-card__num">${origemLabel(item)} #${item.numero}</span>
                        <span class="origem-card__data">${item.data}</span>
                    </div>
                    <div class="origem-card__cliente">${clienteNome(item)}</div>
                    <div style="font-size:12px;color:#6b7280;">${item.produtos.length} produto(s) — R$ ${fmtMoeda(item.valor_total)}</div>
                </div>
            `).join('');
        })
        .catch(() => el.innerHTML = '<p style="color:#ef4444;font-size:13px;padding:8px">Erro ao buscar.</p>');
}

function origemLabel(item) {
    return {pdv:'PDV', os:'OS', compra:'NF'}[item.origem] ?? item.origem.toUpperCase();
}
function clienteNome(item) {
    return item.cliente?.nome ?? item.fornecedor?.nome ?? '—';
}

function selecionarOrigem(item) {
    origemSel = item;
    document.getElementById('hd-origem').value    = item.origem;
    document.getElementById('hd-origem-id').value = item.id;
    if (item.cliente)    document.getElementById('hd-cliente-id').value    = item.cliente.id;
    if (item.fornecedor) document.getElementById('hd-fornecedor-id').value = item.fornecedor.id;

    document.querySelectorAll('.origem-card').forEach(c => c.classList.remove('selected'));
    event.currentTarget.classList.add('selected');

    // preencher produtos
    preencherProdutos(item.produtos);
    irStep('step-produto');
}

function avancarManual() {
    origemSel = null;
    document.getElementById('hd-origem').value    = 'manual';
    document.getElementById('hd-origem-id').value = '';
    document.getElementById('lbl-produtos-origem').textContent = 'Selecione o produto manualmente abaixo:';
    document.getElementById('lista-produtos-origem').innerHTML = '';
    document.getElementById('produto-manual-wrap').style.display = 'block';
    iniciarSelect2Manual();
    irStep('step-produto');
}

// ── STEP 3: Produto ───────────────────────────────────────────────────────────
function preencherProdutos(produtos) {
    document.getElementById('produto-manual-wrap').style.display = 'none';
    document.getElementById('lbl-produtos-origem').textContent = 'Clique no produto com defeito:';
    const el = document.getElementById('lista-produtos-origem');
    el.innerHTML = produtos.map(p => `
        <div class="prod-line" onclick="selecionarProduto(${JSON.stringify(p).replace(/"/g,'&quot;')}, this)">
            <span>${p.titulo}</span>
            <span style="color:#6b7280;font-size:12px;">Qtd: ${p.quantidade} &nbsp;|&nbsp; R$ ${fmtMoeda(p.preco_unitario)}</span>
        </div>
    `).join('') + `
        <div class="prod-line" onclick="mostrarManual()" style="color:#6b7280;border-style:dashed;">
            + Produto não listado (buscar manualmente)
        </div>`;
}

function selecionarProduto(p, el) {
    produtoSel = p;
    document.querySelectorAll('.prod-line').forEach(l => l.classList.remove('selected'));
    el.classList.add('selected');
    document.getElementById('hd-produto-id').value    = p.id;
    document.getElementById('hd-preco-unitario').value = p.preco_unitario;
    setTimeout(() => irParaDetalhes(), 300);
}

function mostrarManual() {
    document.getElementById('produto-manual-wrap').style.display = 'block';
    iniciarSelect2Manual();
}

function iniciarSelect2Manual() {
    if (window._select2ProdInit) return;
    window._select2ProdInit = true;
    $('#select-produto-manual').select2({
        placeholder: 'Digite para buscar produto...',
        minimumInputLength: 2,
        ajax: {
            url: '{{ route("produtos.buscar") }}',
            dataType: 'json',
            delay: 300,
            data: p => ({q: p.term}),
            processResults: r => ({
                results: (r.results ?? []).map(p => ({id: p.id, text: p.text, p}))
            }),
        }
    }).on('select2:select', function(e) {
        const d = e.params.data;
        produtoSel = {id: d.id, titulo: d.text, preco_unitario: d.p?.preco_venda ?? 0, quantidade: 1};
        document.getElementById('hd-produto-id').value    = produtoSel.id;
        document.getElementById('hd-preco-unitario').value = produtoSel.preco_unitario;
        irParaDetalhes();
    });
}

function irParaDetalhes() {
    // Resumo
    const resumo = document.getElementById('resumo-selecao');
    let html = '<strong>Resumo:</strong><br>';
    html += 'Tipo: ' + (tipo === 'venda' ? 'Garantia de Venda' : 'Garantia de Compra') + '<br>';
    if (origemSel) {
        html += `Origem: ${origemLabel(origemSel)} #${origemSel.numero} — ${clienteNome(origemSel)}<br>`;
    }
    if (produtoSel) {
        html += `Produto: <strong>${produtoSel.titulo}</strong>`;
    }
    resumo.innerHTML = html;

    // preencher valor
    if (produtoSel?.preco_unitario) {
        document.getElementById('inp-valor').value = parseFloat(produtoSel.preco_unitario).toFixed(2);
    }
    if (produtoSel?.quantidade) {
        document.getElementById('inp-quantidade').value = produtoSel.quantidade;
    }

    irStep('step-detalhes');
}

// ── Imagens ───────────────────────────────────────────────────────────────────
function adicionarImagens(input) {
    Array.from(input.files).forEach(f => {
        if (!imagensFiles.some(e => e.name === f.name && e.size === f.size)) {
            imagensFiles.push(f);
        }
    });
    renderPreviews();
    input.value = '';
}

function renderPreviews() {
    const el = document.getElementById('preview-imagens');
    el.innerHTML = '';
    imagensFiles.forEach((f, i) => {
        const url = URL.createObjectURL(f);
        const div = document.createElement('div');
        div.className = 'img-thumb';
        div.innerHTML = `<img src="${url}" class="img-preview" title="${f.name}">
            <button class="img-thumb__del" onclick="removerImagem(${i})" type="button">✕</button>`;
        el.appendChild(div);
    });
}

function removerImagem(idx) {
    imagensFiles.splice(idx, 1);
    renderPreviews();
}

// Drag-and-drop
const dz = document.getElementById('drop-zone');
dz.addEventListener('dragover', e => { e.preventDefault(); dz.classList.add('over'); });
dz.addEventListener('dragleave', () => dz.classList.remove('over'));
dz.addEventListener('drop', e => {
    e.preventDefault(); dz.classList.remove('over');
    Array.from(e.dataTransfer.files).filter(f => f.type.startsWith('image/')).forEach(f => {
        if (!imagensFiles.some(x => x.name === f.name)) imagensFiles.push(f);
    });
    renderPreviews();
});

// ── Salvar ────────────────────────────────────────────────────────────────────
async function salvarGarantia() {
    const motivo = document.getElementById('inp-motivo').value.trim();
    const qtd    = document.getElementById('inp-quantidade').value;
    const valor  = document.getElementById('inp-valor').value;

    if (!motivo || motivo.length < 10) {
        alert('Descreva o motivo/defeito com pelo menos 10 caracteres.');
        return;
    }
    if (!qtd || parseFloat(qtd) <= 0) {
        alert('Informe a quantidade com defeito.');
        return;
    }

    const btn = document.getElementById('btn-salvar');
    btn.disabled = true;
    btn.textContent = 'Salvando...';

    const fd = new FormData();
    fd.append('_token', document.querySelector('meta[name="csrf-token"]')?.content ?? '{{ csrf_token() }}');
    fd.append('tipo',          document.getElementById('hd-tipo').value);
    fd.append('origem',        document.getElementById('hd-origem').value || 'manual');
    fd.append('origem_id',     document.getElementById('hd-origem-id').value);
    fd.append('cliente_id',    document.getElementById('hd-cliente-id').value);
    fd.append('fornecedor_id', document.getElementById('hd-fornecedor-id').value);
    fd.append('produto_id',    document.getElementById('hd-produto-id').value);
    fd.append('quantidade',    qtd);
    fd.append('valor_produto', valor);
    fd.append('motivo',        motivo);
    fd.append('observacoes',   document.getElementById('inp-obs').value);
    imagensFiles.forEach(f => fd.append('imagens[]', f));

    try {
        const res = await fetch('{{ route("garantias.store") }}', {
            method: 'POST',
            headers: {'X-CSRF-TOKEN': '{{ csrf_token() }}', 'Accept': 'application/json'},
            body: fd,
        });
        const r = await res.json();
        if (r.sucesso) {
            window.location.href = r.dados.url;
        } else {
            alert(r.mensagem ?? 'Erro ao registrar.');
            btn.disabled = false;
            btn.textContent = 'Registrar Garantia';
        }
    } catch(e) {
        alert('Erro de comunicação com o servidor.');
        btn.disabled = false;
        btn.textContent = 'Registrar Garantia';
    }
}

// ── Utilitários ───────────────────────────────────────────────────────────────
function fmtMoeda(v) {
    return parseFloat(v || 0).toLocaleString('pt-BR', {minimumFractionDigits:2, maximumFractionDigits:2});
}

// Responsivo grid
const mq = window.matchMedia('(max-width: 600px)');
function ajustarGrid() {
    document.querySelectorAll('.gar-grid').forEach(g => {
        g.style.gridTemplateColumns = mq.matches ? '1fr' : '1fr 1fr';
    });
}
mq.addEventListener('change', ajustarGrid);
ajustarGrid();
</script>
@endpush
