@extends('layouts.app')
@section('title', 'Dar Entrada — Nota Fiscal')

@pushOnce('styles')
<style>
.step-bubble{width:26px;height:26px;border-radius:50%;background:#e63946;color:#fff;font-size:.72rem;font-weight:700;display:flex;align-items:center;justify-content:center;flex-shrink:0;}
.item-row{display:grid;grid-template-columns:2fr 80px 110px 110px 130px 36px;gap:8px;align-items:flex-end;padding:10px 14px;border-bottom:1px solid #f9fafb;}
.item-row:last-child{border-bottom:none;}
.item-row:hover{background:#fafafa;}
</style>
@endPushOnce

@section('content')

<div class="page-header">
    <div>
        <h1 class="page-title">Nova Entrada de Estoque</h1>
        <p class="page-subtitle">{{ $compra ? 'Baseado na NF #' . $compra->numero_nf : 'Entrada manual de nota fiscal' }}</p>
    </div>
    <div style="display:flex;gap:8px;">
        <a href="{{ route('compras.xml-manual') }}" class="btn btn--secondary btn--sm">Importar XML</a>
        <a href="{{ route('compras.index') }}" class="btn btn--secondary btn--sm">Lista de Compras</a>
    </div>
</div>

<form id="form-entrada">
    @csrf

    <div style="display:grid;grid-template-columns:1fr 300px;gap:18px;align-items:start;">
        <div>

            {{-- Dados da NF --}}
            <div class="card" style="margin-bottom:14px;">
                <div style="padding:14px 18px;border-bottom:1px solid #f1f5f9;display:flex;align-items:center;gap:10px;">
                    <div class="step-bubble">1</div>
                    <span style="font-weight:600;font-size:.88rem;">Dados da Nota Fiscal</span>
                </div>
                <div style="padding:16px 18px;display:grid;grid-template-columns:repeat(4,1fr);gap:12px;">
                    <div class="form-group" style="margin:0;">
                        <label class="form-label">Nº da NF</label>
                        <input type="text" id="e-nro-nf" class="form-control" placeholder="000001" value="{{ $compra?->numero_nf }}">
                    </div>
                    <div class="form-group" style="margin:0;">
                        <label class="form-label">Série</label>
                        <input type="text" id="e-serie" class="form-control" placeholder="1" value="{{ $compra?->serie_nf }}">
                    </div>
                    <div class="form-group" style="margin:0;">
                        <label class="form-label">Data Emissão</label>
                        <input type="date" id="e-data" class="form-control" value="{{ $compra?->data_emissao?->format('Y-m-d') ?? today()->format('Y-m-d') }}">
                    </div>
                    <div class="form-group" style="margin:0;">
                        <label class="form-label">Valor Total</label>
                        <input type="text" id="e-total" class="form-control" placeholder="0,00"
                               value="{{ $compra ? number_format($compra->valor_total, 2, ',', '.') : '' }}"
                               oninput="mascararMoeda(this)">
                    </div>
                    <div class="form-group" style="margin:0;">
                        <label class="form-label">Frete</label>
                        <input type="text" id="e-frete" class="form-control" placeholder="0,00" oninput="mascararMoeda(this)">
                    </div>
                    <div class="form-group" style="margin:0;">
                        <label class="form-label">Desconto</label>
                        <input type="text" id="e-desconto" class="form-control" placeholder="0,00" oninput="mascararMoeda(this)">
                    </div>
                    <div class="form-group" style="margin:0;">
                        <label class="form-label">IPI</label>
                        <input type="text" id="e-ipi" class="form-control" placeholder="0,00" oninput="mascararMoeda(this)">
                    </div>
                    <div class="form-group" style="margin:0;grid-column:1/-1;">
                        <label class="form-label">Chave de Acesso</label>
                        <input type="text" id="e-chave" class="form-control" style="font-family:'DM Mono',monospace;font-size:.8rem;"
                               placeholder="00000000000000000000000000000000000000000000" maxlength="44"
                               value="{{ $compra?->chave_acesso }}">
                    </div>
                </div>
            </div>

            {{-- Fornecedor --}}
            <div class="card" style="margin-bottom:14px;">
                <div style="padding:14px 18px;border-bottom:1px solid #f1f5f9;display:flex;align-items:center;gap:10px;">
                    <div class="step-bubble">2</div>
                    <span style="font-weight:600;font-size:.88rem;">Fornecedor</span>
                </div>
                <div style="padding:14px 18px;">
                    <select id="e-fornecedor" class="form-control" style="width:100%;">
                        <option value="">Selecionar fornecedor...</option>
                        @if($compra?->fornecedor)
                            <option value="{{ $compra->fornecedor_id }}" selected>{{ $compra->fornecedor->razao_social }}</option>
                        @endif
                    </select>
                </div>
            </div>

            {{-- Depósito --}}
            <div class="card" style="margin-bottom:14px;">
                <div style="padding:14px 18px;border-bottom:1px solid #f1f5f9;display:flex;align-items:center;gap:10px;">
                    <div class="step-bubble">3</div>
                    <span style="font-weight:600;font-size:.88rem;">Depósito (empresa que receberá o estoque)</span>
                </div>
                <div style="padding:14px 18px;">
                    <select id="e-empresa" class="form-control">
                        @foreach($empresas as $emp)
                            <option value="{{ $emp->id }}">{{ $emp->nome_fantasia ?? $emp->razao_social }}</option>
                        @endforeach
                    </select>
                </div>
            </div>

            {{-- Itens --}}
            <div class="card" style="margin-bottom:14px;">
                <div style="padding:14px 18px;border-bottom:1px solid #f1f5f9;display:flex;align-items:center;justify-content:space-between;">
                    <div style="display:flex;align-items:center;gap:10px;">
                        <div class="step-bubble">4</div>
                        <span style="font-weight:600;font-size:.88rem;">Itens / Produtos</span>
                    </div>
                    <button type="button" onclick="adicionarItemEntrada()" class="btn btn--secondary btn--sm">
                        <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 5v14M5 12h14"/></svg>
                        Adicionar Item
                    </button>
                </div>

                <div style="overflow-x:auto;">
                    <div style="display:grid;grid-template-columns:2fr 80px 110px 110px 130px 36px;gap:8px;padding:8px 14px;background:#f9fafb;font-size:.7rem;font-weight:700;text-transform:uppercase;letter-spacing:.04em;color:#9ca3af;">
                        <span>Produto</span><span>Qtd</span><span>Preço XML</span><span>Custo Final</span><span>Subtotal</span><span></span>
                    </div>
                    <div id="itens-entrada">
                        @if($compra && $compra->itens->count())
                            @foreach($compra->itens as $i => $item)
                            <script>
                                document.addEventListener('DOMContentLoaded', () => {
                                    _itensEntrada.push({
                                        descricao: '{{ addslashes($item->descricao_xml) }}',
                                        produto_id: {{ $item->produto_id ?? 'null' }},
                                        qtd: {{ $item->quantidade }},
                                        preco_xml: {{ $item->preco_unitario }},
                                        custo: {{ $item->preco_custo_editado ?? $item->preco_unitario }},
                                    });
                                });
                            </script>
                            @endforeach
                        @endif
                    </div>
                    <div id="entrada-vazio" style="text-align:center;padding:28px;color:#d1d5db;font-size:.83rem;">
                        Clique em "Adicionar Item" para inserir produtos
                    </div>
                </div>
            </div>

            {{-- Faturas --}}
            <div class="card" style="margin-bottom:14px;">
                <div style="padding:14px 18px;border-bottom:1px solid #f1f5f9;display:flex;align-items:center;justify-content:space-between;">
                    <div style="display:flex;align-items:center;gap:10px;">
                        <div class="step-bubble">5</div>
                        <span style="font-weight:600;font-size:.88rem;">Faturas / Contas a Pagar</span>
                    </div>
                    <button type="button" onclick="adicionarFaturaEntrada()" class="btn btn--secondary btn--sm">+ Fatura</button>
                </div>
                <div style="padding:14px 18px;" id="faturas-entrada">
                    <div id="faturas-entrada-vazio" style="color:#d1d5db;font-size:.82rem;padding:8px 0;">Nenhuma fatura — clique em "+ Fatura" para adicionar</div>
                </div>
            </div>

        </div>

        {{-- Lateral --}}
        <div style="position:sticky;top:90px;">
            <div style="background:#fff;border:1px solid #e5e7eb;border-radius:12px;padding:16px 18px;margin-bottom:14px;">
                <p style="font-size:.82rem;font-weight:700;color:#374151;margin-bottom:12px;">📊 Resumo da Entrada</p>
                <div id="resumo-entrada" style="font-size:.82rem;display:flex;flex-direction:column;gap:4px;">
                    <div style="display:flex;justify-content:space-between;color:#6b7280;"><span>Itens</span><span id="r-itens">0</span></div>
                    <div style="display:flex;justify-content:space-between;font-weight:700;color:#e63946;margin-top:8px;font-size:1rem;"><span>Total</span><span id="r-total">R$ 0,00</span></div>
                </div>
            </div>

            <button type="button" class="btn btn--primary" onclick="confirmarEntradaManual()" style="width:100%;justify-content:center;">
                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><polyline points="20 6 9 17 4 12"/></svg>
                Confirmar Entrada
            </button>
            <a href="{{ route('compras.index') }}" class="btn btn--secondary" style="width:100%;justify-content:center;margin-top:8px;">Cancelar</a>
        </div>
    </div>
</form>

@pushOnce('scripts')
<script>
let _itensEntrada = [];
let _faturasEntrada = [];
let _nrFatEnt = 1;

// Select2 fornecedor
document.addEventListener('DOMContentLoaded', () => {
    if (typeof $.fn.select2 !== 'undefined') {
        $('#e-fornecedor').select2({
            language: 'pt-BR', width: '100%',
            ajax: {
                url: '/fornecedores/buscar',
                dataType: 'json', delay: 300,
                data: p => ({ q: p.term }),
                processResults: d => ({ results: d.results }),
                cache: true,
            },
            minimumInputLength: 2,
            placeholder: 'Buscar fornecedor...',
        });
    }
    renderizarItensEntrada();
});

function adicionarItemEntrada() {
    _itensEntrada.push({ descricao: '', produto_id: null, qtd: 1, preco_xml: 0, custo: 0 });
    renderizarItensEntrada();
    setTimeout(() => {
        const inputs = document.querySelectorAll('.item-desc-ent');
        if (inputs.length) inputs[inputs.length-1].focus();
    }, 50);
}

function renderizarItensEntrada() {
    const container = document.getElementById('itens-entrada');
    const vazio     = document.getElementById('entrada-vazio');
    vazio.style.display = _itensEntrada.length ? 'none' : 'block';

    container.innerHTML = _itensEntrada.map((item, i) => `
        <div class="item-row">
            <div>
                <input type="text" class="form-control item-desc-ent" placeholder="Nome do produto ou busque..." style="font-size:.82rem;"
                       value="${item.descricao}" oninput="_itensEntrada[${i}].descricao=this.value;">
                <div id="prod-link-${i}" style="margin-top:4px;"></div>
            </div>
            <input type="number" class="form-control" value="${item.qtd}" min="0.001" step="0.001" style="font-size:.82rem;padding:5px 6px;"
                   onchange="_itensEntrada[${i}].qtd=parseFloat(this.value)||1;atualizarSubtotalEntrada(${i});">
            <input type="text" class="form-control" value="${parseFloat(item.preco_xml).toFixed(2).replace('.',',')}" style="font-size:.82rem;padding:5px 6px;"
                   placeholder="Preço XML" oninput="mascararMoeda(this);_itensEntrada[${i}].preco_xml=parseFloat(this.value.replace(',','.'))||0;atualizarSubtotalEntrada(${i});">
            <input type="text" class="form-control" value="${parseFloat(item.custo).toFixed(2).replace('.',',')}" style="font-size:.82rem;padding:5px 6px;border-color:#e63946;"
                   placeholder="Custo final" title="Este valor será atualizado no cadastro do produto"
                   oninput="mascararMoeda(this);_itensEntrada[${i}].custo=parseFloat(this.value.replace(',','.'))||0;">
            <div id="subtotal-${i}" style="font-weight:700;font-size:.85rem;text-align:right;color:#374151;padding-bottom:2px;">
                R$ ${parseFloat(item.qtd * item.preco_xml).toFixed(2).replace('.',',')}
            </div>
            <button type="button" onclick="_itensEntrada.splice(${i},1);renderizarItensEntrada();"
                    style="color:#ef4444;background:none;border:none;cursor:pointer;font-size:1rem;padding:2px;">✕</button>
        </div>`).join('');

    atualizarResumoEntrada();
}

function atualizarSubtotalEntrada(i) {
    const sub = _itensEntrada[i].qtd * _itensEntrada[i].preco_xml;
    const el  = document.getElementById(`subtotal-${i}`);
    if (el) el.textContent = 'R$ ' + sub.toFixed(2).replace('.',',');
    atualizarResumoEntrada();
}

function atualizarResumoEntrada() {
    document.getElementById('r-itens').textContent = _itensEntrada.length;
    const total = _itensEntrada.reduce((s, i) => s + i.qtd * i.preco_xml, 0);
    document.getElementById('r-total').textContent = 'R$ ' + total.toFixed(2).replace('.',',');
}

function adicionarFaturaEntrada() {
    _faturasEntrada.push({ numero: _nrFatEnt++, vencimento: '', valor: 0 });
    renderizarFaturasEntrada();
}

function renderizarFaturasEntrada() {
    const div   = document.getElementById('faturas-entrada');
    const vazio = document.getElementById('faturas-entrada-vazio');
    vazio.style.display = _faturasEntrada.length ? 'none' : 'block';
    const htmlFat = _faturasEntrada.map((f, i) => `
        <div style="display:grid;grid-template-columns:60px 1fr 1fr auto;gap:8px;align-items:center;margin-bottom:8px;">
            <div>
                <label style="font-size:.7rem;color:#9ca3af;">Nº</label>
                <input type="number" value="${f.numero}" min="1" class="form-control" style="padding:5px 8px;font-size:.82rem;"
                       onchange="_faturasEntrada[${i}].numero=parseInt(this.value)||${i+1};">
            </div>
            <div>
                <label style="font-size:.7rem;color:#9ca3af;">Vencimento</label>
                <input type="date" value="${f.vencimento}" class="form-control" style="padding:5px 8px;font-size:.82rem;"
                       onchange="_faturasEntrada[${i}].vencimento=this.value;">
            </div>
            <div>
                <label style="font-size:.7rem;color:#9ca3af;">Valor</label>
                <input type="text" value="${parseFloat(f.valor).toFixed(2).replace('.',',')}" class="form-control" style="padding:5px 8px;font-size:.82rem;"
                       oninput="mascararMoeda(this);_faturasEntrada[${i}].valor=parseFloat(this.value.replace(',','.'))||0;">
            </div>
            <button type="button" onclick="_faturasEntrada.splice(${i},1);renderizarFaturasEntrada();"
                    style="color:#ef4444;background:none;border:none;cursor:pointer;margin-top:14px;">✕</button>
        </div>`).join('');
    div.innerHTML = (htmlFat || '') + `<div id="faturas-entrada-vazio" style="color:#d1d5db;font-size:.82rem;padding:8px 0;${_faturasEntrada.length?'display:none':''}">Nenhuma fatura adicionada</div>`;
}

async function confirmarEntradaManual() {
    if (!_itensEntrada.length) { alerta('warning', 'Adicione ao menos um item.'); return; }

    const body = {
        empresa_id:    document.getElementById('e-empresa').value,
        fornecedor_id: document.getElementById('e-fornecedor').value || null,
        numero_nf:     document.getElementById('e-nro-nf').value,
        serie_nf:      document.getElementById('e-serie').value,
        chave_acesso:  document.getElementById('e-chave').value || null,
        data_emissao:  document.getElementById('e-data').value,
        valor_total:   parseFloat((document.getElementById('e-total').value||'0').replace(',','.')),
        valor_frete:   parseFloat((document.getElementById('e-frete').value||'0').replace(',','.')),
        valor_desconto:parseFloat((document.getElementById('e-desconto').value||'0').replace(',','.')),
        valor_ipi:     parseFloat((document.getElementById('e-ipi').value||'0').replace(',','.')),
        itens: _itensEntrada.map(i => ({
            descricao_xml:       i.descricao,
            quantidade:          i.qtd,
            preco_unitario:      i.preco_xml,
            preco_custo_editado: i.custo,
            produto_id:          i.produto_id || null,
        })),
        faturas: _faturasEntrada.filter(f => f.vencimento && f.valor > 0),
    };

    const { ok, data } = await ajax('{{ route("compras.dar-entrada") }}', { method: 'POST', body });

    if (ok) {
        await Swal.fire({
            icon: 'success',
            title: '✅ Entrada realizada!',
            text: `NF ${data.dados?.numero_nf ?? ''} processada com sucesso.`,
            confirmButtonColor: '#e63946',
            confirmButtonText: 'Ver lista de compras',
        });
        window.location.href = '{{ route("compras.index") }}';
    } else {
        alerta('error', data.mensagem ?? 'Erro ao processar.');
    }
}
</script>
@endPushOnce

@endsection
