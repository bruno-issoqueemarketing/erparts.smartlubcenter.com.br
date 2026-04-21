{{-- resources/views/orcamentos/modal-form.blade.php --}}

<div id="modal-orcamento"
     style="display:none;position:fixed;inset:0;background:rgba(0,0,0,.5);z-index:900;align-items:flex-start;justify-content:center;overflow-y:auto;padding:20px;">
    <div style="background:#fff;border-radius:16px;width:940px;max-width:98vw;margin:auto;box-shadow:0 24px 64px rgba(0,0,0,.2);">

        {{-- Header --}}
        <div style="display:flex;align-items:center;justify-content:space-between;padding:18px 24px;border-bottom:1px solid #e5e7eb;position:sticky;top:0;background:#fff;z-index:10;border-radius:16px 16px 0 0;">
            <h2 id="modal-orc-titulo" style="font-size:1.05rem;font-weight:600;">Novo Orçamento</h2>
            <button onclick="document.getElementById('modal-orcamento').style.display='none'"
                    style="padding:6px;border-radius:8px;color:#9ca3af;"
                    onmouseover="this.style.background='#f3f4f6'" onmouseout="this.style.background='none'">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M18 6L6 18M6 6l12 12"/></svg>
            </button>
        </div>

        {{-- Abas --}}
        <div style="display:flex;padding:0 20px;border-bottom:1px solid #e5e7eb;overflow-x:auto;background:#fff;">
            @foreach([
                ['orc-aba-inicial',  'Inicial'],
                ['orc-aba-produtos', 'Produtos'],
                ['orc-aba-servicos', 'Serviços'],
                ['orc-aba-adicionais','Adicionais'],
                ['orc-aba-detalhes', 'Detalhes'],
            ] as [$id, $label])
            <button class="orc-aba {{ $id === 'orc-aba-inicial' ? 'orc-aba--ativo' : '' }}"
                    data-orc-aba="{{ $id }}"
                    onclick="abrirAbaOrc('{{ $id }}')"
                    style="padding:11px 14px;border-bottom:2px solid {{ $id === 'orc-aba-inicial' ? '#e63946' : 'transparent' }};font-size:.82rem;color:{{ $id === 'orc-aba-inicial' ? '#e63946' : '#6b7280' }};font-weight:{{ $id === 'orc-aba-inicial' ? '500' : '400' }};background:none;cursor:pointer;white-space:nowrap;border-left:none;border-right:none;border-top:none;transition:all .15s;">
                {{ $label }}
            </button>
            @endforeach
        </div>

        <form id="form-orcamento" method="POST">
            @csrf
            <input type="hidden" name="_method" id="form-orcamento-method" value="POST">

            <div style="padding:20px 24px;max-height:68vh;overflow-y:auto;" id="orc-scroll">

                {{-- ── ABA INICIAL ── --}}
                <div id="orc-aba-inicial" class="orc-aba-conteudo">
                    <div style="display:grid;grid-template-columns:1fr 1fr;gap:16px;">
                        <div class="form-group" style="grid-column:1/-1;">
                            <label class="form-label">Cliente</label>
                            <div style="display:flex;gap:8px;">
                                <select name="cliente_id" id="orc-cliente" class="form-control" style="flex:1;" onchange="carregarVeiculosOrc(this.value)">
                                    <option value="">Selecionar cliente...</option>
                                </select>
                                <button type="button" class="btn btn--secondary btn--sm" onclick="abrirModalNovoCliente?.()" title="Novo Cliente">
                                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M16 21v-2a4 4 0 00-4-4H6a4 4 0 00-4 4v2"/><circle cx="9" cy="7" r="4"/><line x1="19" y1="8" x2="19" y2="14"/><line x1="22" y1="11" x2="16" y2="11"/></svg>
                                </button>
                            </div>
                        </div>
                        <div class="form-group">
                            <label class="form-label">Veículo</label>
                            <select name="veiculo_id" id="orc-veiculo" class="form-control">
                                <option value="">Selecionar veículo...</option>
                            </select>
                        </div>
                        <div class="form-group">
                            <label class="form-label">Técnico Responsável</label>
                            <select name="tecnico_id" id="orc-tecnico" class="form-control">
                                <option value="">Selecionar técnico...</option>
                                @foreach($tecnicos as $tec)
                                    <option value="{{ $tec->id }}">{{ $tec->nome_completo }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="form-group">
                            <label class="form-label">Validade do Orçamento</label>
                            <input type="date" name="validade" id="orc-validade" class="form-control"
                                   value="{{ now()->addDays(7)->format('Y-m-d') }}">
                        </div>
                    </div>

                    <div style="background:rgba(59,130,246,.05);border:1px solid rgba(59,130,246,.15);border-radius:10px;padding:12px 14px;margin-top:8px;">
                        <p style="font-size:.78rem;color:#374151;">
                            💡 Após salvar, o cliente receberá um <strong>link de aprovação por WhatsApp</strong> para assinar digitalmente o orçamento.
                        </p>
                    </div>
                </div>

                {{-- ── ABA PRODUTOS ── --}}
                <div id="orc-aba-produtos" class="orc-aba-conteudo" style="display:none;">

                    {{-- Busca de produto --}}
                    <div style="display:flex;gap:8px;margin-bottom:8px;">
                        <input type="text" id="busca-produto-orc" class="form-control"
                               placeholder="Buscar produto por nome, código..."
                               oninput="buscarProdutoOrc(this.value)"
                               style="flex:1;">
                        <button type="button" class="btn btn--secondary btn--sm" title="Ler código de barras">
                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="1" y="4" width="22" height="16" rx="2"/><line x1="1" y1="10" x2="23" y2="10"/></svg>
                        </button>
                    </div>

                    {{-- Filtros de aplicação do veículo --}}
                    <div style="background:#f8fafc;border:1px solid #e5e7eb;border-radius:10px;padding:10px 12px;margin-bottom:10px;">
                        <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:8px;">
                            <span style="font-size:.72rem;font-weight:600;text-transform:uppercase;letter-spacing:.06em;color:#9ca3af;">
                                <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" style="vertical-align:middle;margin-right:4px;"><rect x="1" y="3" width="15" height="13" rx="2"/><path d="M16 8h5l2 5v3h-2M3 16v2M16 16v2M5 11h6M1 11h1"/></svg>
                                Filtrar por Aplicação do Veículo
                            </span>
                            <button type="button" onclick="limparFiltrosAplicacaoOrc()"
                                    style="font-size:.72rem;color:#9ca3af;background:none;border:none;cursor:pointer;padding:2px 6px;border-radius:4px;"
                                    onmouseover="this.style.color='#e63946'" onmouseout="this.style.color='#9ca3af'">
                                Limpar filtros
                            </button>
                        </div>
                        <div style="display:flex;gap:8px;flex-wrap:wrap;">
                            <div style="flex:1.5;min-width:120px;">
                                <label style="font-size:.72rem;color:#6b7280;display:block;margin-bottom:3px;">Marca</label>
                                <input type="text" id="orc-app-marca" class="form-control"
                                       placeholder="Ex: Toyota" style="height:32px;font-size:.8rem;">
                            </div>
                            <div style="flex:1.5;min-width:120px;">
                                <label style="font-size:.72rem;color:#6b7280;display:block;margin-bottom:3px;">Modelo</label>
                                <input type="text" id="orc-app-modelo" class="form-control"
                                       placeholder="Ex: Corolla" style="height:32px;font-size:.8rem;">
                            </div>
                            <div style="flex:1;min-width:90px;">
                                <label style="font-size:.72rem;color:#6b7280;display:block;margin-bottom:3px;">Motor</label>
                                <input type="text" id="orc-app-motor" class="form-control"
                                       placeholder="Ex: 2.0" style="height:32px;font-size:.8rem;">
                            </div>
                            <div style="width:80px;">
                                <label style="font-size:.72rem;color:#6b7280;display:block;margin-bottom:3px;">Ano início</label>
                                <input type="number" id="orc-app-ano-ini" class="form-control"
                                       placeholder="2018" min="1900" max="2099" style="height:32px;font-size:.8rem;">
                            </div>
                            <div style="width:80px;">
                                <label style="font-size:.72rem;color:#6b7280;display:block;margin-bottom:3px;">Ano fim</label>
                                <input type="number" id="orc-app-ano-fim" class="form-control"
                                       placeholder="2024" min="1900" max="2099" style="height:32px;font-size:.8rem;">
                            </div>
                        </div>
                    </div>

                    {{-- Resultados da busca --}}
                    <div id="resultados-prod-orc" style="display:none;background:#fff;border:1px solid #e5e7eb;border-radius:10px;max-height:220px;overflow-y:auto;margin-bottom:14px;box-shadow:0 4px 12px rgba(0,0,0,.08);">
                    </div>

                    {{-- Tabela de produtos adicionados --}}
                    <table class="erp-table" id="tabela-produtos-orc">
                        <thead>
                            <tr>
                                <th>Produto</th>
                                <th style="width:90px;">Qtd</th>
                                <th style="width:120px;">Preço Unit.</th>
                                <th style="width:90px;">Desconto</th>
                                <th style="width:100px;">Subtotal</th>
                                <th style="width:40px;"></th>
                            </tr>
                        </thead>
                        <tbody id="tbody-produtos-orc">
                            <tr id="tr-empty-prod">
                                <td colspan="6" style="text-align:center;color:#d1d5db;padding:20px;font-size:.82rem;">
                                    Nenhum produto adicionado
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                {{-- ── ABA SERVIÇOS ── --}}
                <div id="orc-aba-servicos" class="orc-aba-conteudo" style="display:none;">

                    <div style="display:flex;gap:8px;margin-bottom:14px;">
                        <input type="text" id="busca-servico-orc" class="form-control"
                               placeholder="Buscar serviço por nome..."
                               oninput="buscarServicoOrc(this.value)"
                               style="flex:1;">
                    </div>

                    <div id="resultados-svc-orc" style="display:none;background:#fff;border:1px solid #e5e7eb;border-radius:10px;max-height:200px;overflow-y:auto;margin-bottom:14px;box-shadow:0 4px 12px rgba(0,0,0,.08);">
                    </div>

                    <table class="erp-table" id="tabela-servicos-orc">
                        <thead>
                            <tr>
                                <th>Serviço</th>
                                <th style="width:90px;">Qtd</th>
                                <th style="width:120px;">Preço Unit.</th>
                                <th style="width:90px;">Desconto</th>
                                <th style="width:100px;">Subtotal</th>
                                <th style="width:40px;"></th>
                            </tr>
                        </thead>
                        <tbody id="tbody-servicos-orc">
                            <tr id="tr-empty-svc">
                                <td colspan="6" style="text-align:center;color:#d1d5db;padding:20px;font-size:.82rem;">
                                    Nenhum serviço adicionado
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                {{-- ── ABA ADICIONAIS ── --}}
                <div id="orc-aba-adicionais" class="orc-aba-conteudo" style="display:none;">
                    <div style="display:grid;grid-template-columns:1fr 1fr;gap:16px;max-width:500px;">
                        <div class="form-group">
                            <label class="form-label">Frete (R$) <span style="font-size:.72rem;color:#10b981;">(+)</span></label>
                            <input type="text" name="frete" id="orc-frete" class="form-control"
                                   placeholder="0,00" oninput="mascararMoeda(this);recalcularOrc()">
                        </div>
                        <div class="form-group">
                            <label class="form-label">Guincho (R$) <span style="font-size:.72rem;color:#10b981;">(+)</span></label>
                            <input type="text" name="guincho" id="orc-guincho" class="form-control"
                                   placeholder="0,00" oninput="mascararMoeda(this);recalcularOrc()">
                        </div>
                        <div class="form-group">
                            <label class="form-label">Desconto (%) <span style="font-size:.72rem;color:#ef4444;">(-)</span></label>
                            <div style="position:relative;">
                                <input type="number" name="desconto_percentual" id="orc-desconto" class="form-control"
                                       placeholder="0" step="0.01" min="0" max="100"
                                       style="padding-right:30px;" oninput="recalcularOrc()">
                                <span style="position:absolute;right:10px;top:50%;transform:translateY(-50%);color:#9ca3af;font-size:.8rem;">%</span>
                            </div>
                        </div>
                        <div class="form-group">
                            <label class="form-label">Juros (R$) <span style="font-size:.72rem;color:#10b981;">(+)</span></label>
                            <input type="text" name="juros" id="orc-juros" class="form-control"
                                   placeholder="0,00" oninput="mascararMoeda(this);recalcularOrc()">
                        </div>
                    </div>

                    {{-- Resumo do total --}}
                    <div id="resumo-orc" style="margin-top:16px;background:#f9fafb;border-radius:12px;padding:16px 18px;max-width:400px;">
                        <div style="display:flex;justify-content:space-between;padding:5px 0;font-size:.83rem;color:#6b7280;">
                            <span>Subtotal Produtos</span>
                            <span id="res-prod">R$ 0,00</span>
                        </div>
                        <div style="display:flex;justify-content:space-between;padding:5px 0;font-size:.83rem;color:#6b7280;">
                            <span>Subtotal Serviços</span>
                            <span id="res-svc">R$ 0,00</span>
                        </div>
                        <div style="display:flex;justify-content:space-between;padding:5px 0;font-size:.83rem;color:#10b981;" id="row-frete" style="display:none;">
                            <span>Frete / Guincho</span>
                            <span id="res-frete">+ R$ 0,00</span>
                        </div>
                        <div style="display:flex;justify-content:space-between;padding:5px 0;font-size:.83rem;color:#ef4444;" id="row-desc" style="display:none;">
                            <span>Desconto</span>
                            <span id="res-desc">- R$ 0,00</span>
                        </div>
                        <div style="height:1px;background:#e5e7eb;margin:8px 0;"></div>
                        <div style="display:flex;justify-content:space-between;font-size:1rem;font-weight:700;color:#111827;">
                            <span>Total</span>
                            <span id="res-total" style="color:#e63946;">R$ 0,00</span>
                        </div>
                    </div>
                </div>

                {{-- ── ABA DETALHES ── --}}
                <div id="orc-aba-detalhes" class="orc-aba-conteudo" style="display:none;">
                    <div class="form-group">
                        <label class="form-label">Observações / Detalhes do Orçamento</label>
                        <textarea name="detalhes" id="orc-detalhes" class="form-control" rows="6"
                                  placeholder="Descreva condições, observações, prazo de execução..."></textarea>
                    </div>
                </div>

            </div>

            {{-- Footer --}}
            <div style="display:flex;align-items:center;justify-content:space-between;padding:14px 24px;border-top:1px solid #e5e7eb;background:#fff;border-radius:0 0 16px 16px;">
                <div id="total-footer-orc" style="font-size:.9rem;font-weight:600;color:#e63946;">
                    Total: <span id="total-footer-valor">R$ 0,00</span>
                </div>
                <div style="display:flex;gap:8px;">
                    <button type="button" class="btn btn--secondary"
                            onclick="document.getElementById('modal-orcamento').style.display='none'">Cancelar</button>
                    <button type="submit" class="btn btn--primary">
                        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><polyline points="20 6 9 17 4 12"/></svg>
                        Salvar Orçamento
                    </button>
                </div>
            </div>
        </form>
    </div>
</div>

@pushOnce('scripts')
<script>
let _orcamentoId       = null;
let _produtosOrc       = [];
let _servicosOrc       = [];
let _buscaProdTimer    = null;
let _buscaSvcTimer     = null;
let _resultadosBuscaOrc = [];

// ── Abas ──────────────────────────────────────────────────────
function abrirAbaOrc(abaId) {
    document.querySelectorAll('.orc-aba').forEach(a => {
        a.style.borderBottomColor = 'transparent';
        a.style.color = '#6b7280';
        a.style.fontWeight = '400';
    });
    document.querySelectorAll('.orc-aba-conteudo').forEach(c => c.style.display = 'none');
    const btn = document.querySelector(`[data-orc-aba="${abaId}"]`);
    if (btn) { btn.style.borderBottomColor = '#e63946'; btn.style.color = '#e63946'; btn.style.fontWeight = '500'; }
    document.getElementById(abaId).style.display = 'block';
}

// ── Limpar form ───────────────────────────────────────────────
function limparFormOrcamento() {
    _produtosOrc = [];
    _servicosOrc = [];
    document.getElementById('form-orcamento').reset();
    document.getElementById('orc-validade').value = '{{ now()->addDays(7)->format("Y-m-d") }}';
    renderizarProdutosOrc();
    renderizarServicosOrc();
    recalcularOrc();
    // Reset Select2 de cliente
    if (typeof $ !== 'undefined' && $('#orc-cliente').data('select2')) {
        $('#orc-cliente').val(null).trigger('change');
    }
    document.getElementById('orc-veiculo').innerHTML = '<option value="">Selecionar veículo...</option>';
    // Limpa filtros de aplicação
    limparFiltrosAplicacaoOrc?.();
}

// ── Preenche form ao editar ───────────────────────────────────
async function preencherFormOrcamento(o) {
    // Cliente
    if (o.cliente_id && o.cliente) {
        const opt = new Option(o.cliente.nome, o.cliente_id, true, true);
        if (typeof $ !== 'undefined' && $('#orc-cliente').data('select2')) {
            $('#orc-cliente').append(opt).trigger('change');
        } else {
            document.getElementById('orc-cliente').value = o.cliente_id;
        }
        await carregarVeiculosOrc(o.cliente_id);
    }
    document.getElementById('orc-veiculo').value  = o.veiculo_id ?? '';
    document.getElementById('orc-tecnico').value  = o.tecnico_id ?? '';
    document.getElementById('orc-validade').value = o.validade ?? '';
    document.getElementById('orc-frete').value    = o.frete ? parseFloat(o.frete).toFixed(2).replace('.',',') : '';
    document.getElementById('orc-guincho').value  = o.guincho ? parseFloat(o.guincho).toFixed(2).replace('.',',') : '';
    document.getElementById('orc-desconto').value = o.desconto_percentual ?? '';
    document.getElementById('orc-juros').value    = o.juros ? parseFloat(o.juros).toFixed(2).replace('.',',') : '';
    document.getElementById('orc-detalhes').value = o.detalhes ?? '';

    _produtosOrc = (o.produtos ?? []).map(p => ({
        produto_id:     p.produto_id,
        nome:           p.nome,
        quantidade:     p.quantidade,
        preco_unitario: p.preco_unitario,
        desconto:       p.desconto,
        subtotal:       p.subtotal,
        tecnico_id:     p.tecnico_id,
    }));

    _servicosOrc = (o.servicos ?? []).map(s => ({
        servico_id:     s.servico_id,
        nome:           s.nome,
        quantidade:     s.quantidade,
        preco_unitario: s.preco_unitario,
        desconto:       s.desconto,
        subtotal:       s.subtotal,
        tecnico_id:     s.tecnico_id,
    }));

    renderizarProdutosOrc();
    renderizarServicosOrc();
    recalcularOrc();
}

// ── Veículos do cliente ───────────────────────────────────────
async function carregarVeiculosOrc(clienteId) {
    const sel = document.getElementById('orc-veiculo');
    sel.innerHTML = '<option value="">Sem veículo</option>';
    if (!clienteId) return;
    try {
        const res  = await fetch(`/veiculos/por-cliente?cliente_id=${clienteId}`, { headers: { 'Accept': 'application/json' } });
        const json = await res.json();
        (json.results ?? []).forEach(v => {
            sel.innerHTML += `<option value="${v.id}">${v.text}</option>`;
        });
    } catch(e) {}
}

// ── Busca de produtos (com filtros de aplicação) ──────────────
function _escHtml(s) {
    return String(s ?? '').replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;').replace(/"/g,'&quot;');
}

function _getAplicacaoOrcParams() {
    return {
        marca:  document.getElementById('orc-app-marca')?.value.trim()   || '',
        modelo: document.getElementById('orc-app-modelo')?.value.trim()  || '',
        motor:  document.getElementById('orc-app-motor')?.value.trim()   || '',
        anoIni: document.getElementById('orc-app-ano-ini')?.value.trim() || '',
        anoFim: document.getElementById('orc-app-ano-fim')?.value.trim() || '',
    };
}

function buscarProdutoOrc(termo) {
    clearTimeout(_buscaProdTimer);
    if (!termo || termo.length < 2) {
        document.getElementById('resultados-prod-orc').style.display = 'none';
        return;
    }
    _buscaProdTimer = setTimeout(async () => {
        const { marca, modelo, motor, anoIni, anoFim } = _getAplicacaoOrcParams();
        const params = new URLSearchParams({ q: termo });
        if (marca)  params.append('veiculo_marca',  marca);
        if (modelo) params.append('veiculo_modelo', modelo);
        if (motor)  params.append('veiculo_motor',  motor);
        if (anoIni) params.append('ano_inicial',    anoIni);
        if (anoFim) params.append('ano_final',      anoFim);

        const res  = await fetch(`/produtos/buscar?${params}`, { headers: { 'Accept': 'application/json' } });
        const json = await res.json();
        const lista = json.results ?? [];
        const div   = document.getElementById('resultados-prod-orc');

        if (!lista.length) {
            div.innerHTML = `<div style="padding:14px 16px;font-size:.82rem;color:#9ca3af;text-align:center;">Nenhum produto encontrado</div>`;
            div.style.display = 'block';
            return;
        }

        _resultadosBuscaOrc = lista;
        div.innerHTML = lista.map((p, i) => {
            const nomeSeg    = _escHtml(p.text);
            const codFabSeg  = _escHtml(p.codigo_fab);
            const marcaSeg   = _escHtml(p.marca);
            const preco      = parseFloat(p.preco_venda ?? 0).toFixed(2).replace('.',',');
            const estoqueTag = p.estoque > 0
                ? `<span style="font-size:.7rem;color:#16a34a;background:rgba(22,163,74,.08);padding:1px 6px;border-radius:10px;">${parseFloat(p.estoque).toLocaleString('pt-BR',{maximumFractionDigits:2})} em estoque</span>`
                : `<span style="font-size:.7rem;color:#dc2626;background:rgba(220,38,38,.08);padding:1px 6px;border-radius:10px;">Sem estoque</span>`;
            const marcaTag   = marcaSeg ? `<span style="font-size:.7rem;color:#9ca3af;">${marcaSeg}</span>` : '';
            return `
            <div onclick="_selecionarResultadoOrc(${i})"
                 style="padding:9px 14px;cursor:pointer;border-bottom:1px solid #f1f5f9;font-size:.83rem;"
                 onmouseover="this.style.background='#f9fafb'" onmouseout="this.style.background=''">
                <div style="display:flex;justify-content:space-between;align-items:flex-start;">
                    <div>
                        <span style="font-weight:500;">${nomeSeg}</span>
                        ${codFabSeg ? `<span style="font-size:.7rem;color:#9ca3af;margin-left:6px;">${codFabSeg}</span>` : ''}
                    </div>
                    <span style="color:#e63946;font-weight:600;white-space:nowrap;margin-left:8px;">R$ ${preco}</span>
                </div>
                <div style="display:flex;gap:6px;margin-top:3px;flex-wrap:wrap;">${marcaTag} ${estoqueTag}</div>
            </div>`;
        }).join('');
        div.style.display = 'block';
    }, 300);
}

function _selecionarResultadoOrc(i) {
    const p = _resultadosBuscaOrc[i];
    if (p) adicionarProdutoOrc(p.id, p.text, p.preco_venda ?? 0);
}

function limparFiltrosAplicacaoOrc() {
    ['orc-app-marca','orc-app-modelo','orc-app-motor','orc-app-ano-ini','orc-app-ano-fim']
        .forEach(id => { const el = document.getElementById(id); if (el) el.value = ''; });
    const termo = document.getElementById('busca-produto-orc')?.value.trim() || '';
    if (!termo || termo.length < 2) {
        document.getElementById('resultados-prod-orc').style.display = 'none';
    }
}

function adicionarProdutoOrc(id, nome, preco) {
    const existente = _produtosOrc.findIndex(p => p.produto_id === id);
    if (existente >= 0) {
        _produtosOrc[existente].quantidade += 1;
        _produtosOrc[existente].subtotal = _produtosOrc[existente].quantidade * _produtosOrc[existente].preco_unitario;
    } else {
        _produtosOrc.push({ produto_id: id, nome, quantidade: 1, preco_unitario: preco, desconto: 0, subtotal: preco, tecnico_id: null });
    }
    document.getElementById('resultados-prod-orc').style.display = 'none';
    document.getElementById('busca-produto-orc').value = '';
    renderizarProdutosOrc();
    recalcularOrc();
}

function renderizarProdutosOrc() {
    const tbody = document.getElementById('tbody-produtos-orc');
    if (!_produtosOrc.length) {
        tbody.innerHTML = '<tr id="tr-empty-prod"><td colspan="6" style="text-align:center;color:#d1d5db;padding:20px;font-size:.82rem;">Nenhum produto adicionado</td></tr>';
        return;
    }
    tbody.innerHTML = _produtosOrc.map((p, i) => `
        <tr>
            <td>
                <div style="font-size:.83rem;font-weight:500;">${p.nome}</div>
                <input type="hidden" name="produtos[${i}][produto_id]" value="${p.produto_id}">
                <input type="hidden" name="produtos[${i}][tecnico_id]" value="${p.tecnico_id ?? ''}">
            </td>
            <td>
                <input type="number" name="produtos[${i}][quantidade]" value="${p.quantidade}" min="0.001" step="0.001"
                       class="form-control" style="padding:4px 8px;font-size:.82rem;"
                       onchange="_produtosOrc[${i}].quantidade=parseFloat(this.value)||1;_produtosOrc[${i}].subtotal=_produtosOrc[${i}].quantidade*_produtosOrc[${i}].preco_unitario-_produtosOrc[${i}].desconto;renderizarProdutosOrc();recalcularOrc();">
            </td>
            <td>
                <input type="text" name="produtos[${i}][preco_unitario]" value="${parseFloat(p.preco_unitario).toFixed(2).replace('.',',')}"
                       class="form-control" style="padding:4px 8px;font-size:.82rem;"
                       oninput="mascararMoeda(this);_produtosOrc[${i}].preco_unitario=parseFloat(this.value.replace(',','.'))||0;_produtosOrc[${i}].subtotal=_produtosOrc[${i}].quantidade*_produtosOrc[${i}].preco_unitario-_produtosOrc[${i}].desconto;recalcularOrc();">
            </td>
            <td>
                <input type="text" name="produtos[${i}][desconto]" value="${parseFloat(p.desconto).toFixed(2).replace('.',',')}"
                       class="form-control" style="padding:4px 8px;font-size:.82rem;"
                       oninput="mascararMoeda(this);_produtosOrc[${i}].desconto=parseFloat(this.value.replace(',','.'))||0;_produtosOrc[${i}].subtotal=_produtosOrc[${i}].quantidade*_produtosOrc[${i}].preco_unitario-_produtosOrc[${i}].desconto;recalcularOrc();">
            </td>
            <td>
                <input type="hidden" name="produtos[${i}][subtotal]" value="${p.subtotal}">
                <span style="font-weight:600;font-size:.82rem;">R$ ${parseFloat(p.subtotal).toFixed(2).replace('.',',')}</span>
            </td>
            <td>
                <button type="button" onclick="_produtosOrc.splice(${i},1);renderizarProdutosOrc();recalcularOrc();"
                        style="color:#ef4444;background:none;border:none;cursor:pointer;padding:4px;">
                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
                </button>
            </td>
        </tr>`).join('');
}

// ── Busca de serviços ─────────────────────────────────────────
function buscarServicoOrc(termo) {
    clearTimeout(_buscaSvcTimer);
    if (!termo || termo.length < 2) {
        document.getElementById('resultados-svc-orc').style.display = 'none';
        return;
    }
    _buscaSvcTimer = setTimeout(async () => {
        const res  = await fetch(`/servicos/buscar?q=${encodeURIComponent(termo)}`, { headers: { 'Accept': 'application/json' } });
        const json = await res.json();
        const lista = json.results ?? [];
        const div   = document.getElementById('resultados-svc-orc');
        if (!lista.length) { div.style.display = 'none'; return; }
        div.innerHTML = lista.map(s => `
            <div onclick="adicionarServicoOrc(${s.id},'${s.text.replace(/'/g,"\\'")}',${s.preco_venda ?? 0})"
                 style="padding:10px 14px;cursor:pointer;border-bottom:1px solid #f1f5f9;font-size:.83rem;display:flex;justify-content:space-between;"
                 onmouseover="this.style.background='#f9fafb'" onmouseout="this.style.background=''">
                <span style="font-weight:500;">${s.text}</span>
                <span style="color:#e63946;font-weight:600;">R$ ${parseFloat(s.preco_venda ?? 0).toFixed(2).replace('.',',')}</span>
            </div>`).join('');
        div.style.display = 'block';
    }, 300);
}

function adicionarServicoOrc(id, nome, preco) {
    const existente = _servicosOrc.findIndex(s => s.servico_id === id);
    if (existente >= 0) {
        _servicosOrc[existente].quantidade += 1;
        _servicosOrc[existente].subtotal = _servicosOrc[existente].quantidade * _servicosOrc[existente].preco_unitario;
    } else {
        _servicosOrc.push({ servico_id: id, nome, quantidade: 1, preco_unitario: preco, desconto: 0, subtotal: preco, tecnico_id: null });
    }
    document.getElementById('resultados-svc-orc').style.display = 'none';
    document.getElementById('busca-servico-orc').value = '';
    renderizarServicosOrc();
    recalcularOrc();
}

function renderizarServicosOrc() {
    const tbody = document.getElementById('tbody-servicos-orc');
    if (!_servicosOrc.length) {
        tbody.innerHTML = '<tr id="tr-empty-svc"><td colspan="6" style="text-align:center;color:#d1d5db;padding:20px;font-size:.82rem;">Nenhum serviço adicionado</td></tr>';
        return;
    }
    tbody.innerHTML = _servicosOrc.map((s, i) => `
        <tr>
            <td>
                <div style="font-size:.83rem;font-weight:500;">${s.nome}</div>
                <input type="hidden" name="servicos[${i}][servico_id]" value="${s.servico_id}">
            </td>
            <td>
                <input type="number" name="servicos[${i}][quantidade]" value="${s.quantidade}" min="0.001" step="0.001"
                       class="form-control" style="padding:4px 8px;font-size:.82rem;"
                       onchange="_servicosOrc[${i}].quantidade=parseFloat(this.value)||1;_servicosOrc[${i}].subtotal=_servicosOrc[${i}].quantidade*_servicosOrc[${i}].preco_unitario-_servicosOrc[${i}].desconto;renderizarServicosOrc();recalcularOrc();">
            </td>
            <td>
                <input type="text" name="servicos[${i}][preco_unitario]" value="${parseFloat(s.preco_unitario).toFixed(2).replace('.',',')}"
                       class="form-control" style="padding:4px 8px;font-size:.82rem;"
                       oninput="mascararMoeda(this);_servicosOrc[${i}].preco_unitario=parseFloat(this.value.replace(',','.'))||0;_servicosOrc[${i}].subtotal=_servicosOrc[${i}].quantidade*_servicosOrc[${i}].preco_unitario-_servicosOrc[${i}].desconto;recalcularOrc();">
            </td>
            <td>
                <input type="text" name="servicos[${i}][desconto]" value="${parseFloat(s.desconto).toFixed(2).replace('.',',')}"
                       class="form-control" style="padding:4px 8px;font-size:.82rem;"
                       oninput="mascararMoeda(this);_servicosOrc[${i}].desconto=parseFloat(this.value.replace(',','.'))||0;_servicosOrc[${i}].subtotal=_servicosOrc[${i}].quantidade*_servicosOrc[${i}].preco_unitario-_servicosOrc[${i}].desconto;recalcularOrc();">
            </td>
            <td>
                <input type="hidden" name="servicos[${i}][subtotal]" value="${s.subtotal}">
                <span style="font-weight:600;font-size:.82rem;">R$ ${parseFloat(s.subtotal).toFixed(2).replace('.',',')}</span>
            </td>
            <td>
                <button type="button" onclick="_servicosOrc.splice(${i},1);renderizarServicosOrc();recalcularOrc();"
                        style="color:#ef4444;background:none;border:none;cursor:pointer;padding:4px;">
                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
                </button>
            </td>
        </tr>`).join('');
}

// ── Recalcular total ──────────────────────────────────────────
function recalcularOrc() {
    const subProd = _produtosOrc.reduce((s, p) => s + (parseFloat(p.subtotal) || 0), 0);
    const subSvc  = _servicosOrc.reduce((s, sv) => s + (parseFloat(sv.subtotal) || 0), 0);
    const subtotal = subProd + subSvc;

    const frete    = parseFloat((document.getElementById('orc-frete')?.value   || '0').replace(',','.')) || 0;
    const guincho  = parseFloat((document.getElementById('orc-guincho')?.value || '0').replace(',','.')) || 0;
    const descPct  = parseFloat(document.getElementById('orc-desconto')?.value || '0') || 0;
    const juros    = parseFloat((document.getElementById('orc-juros')?.value   || '0').replace(',','.')) || 0;

    const descVal  = subtotal * (descPct / 100);
    const total    = subtotal - descVal + frete + guincho + juros;

    const fmt = v => 'R$ ' + Math.max(0, v).toFixed(2).replace('.',',');

    const set = (id, v) => { const el = document.getElementById(id); if (el) el.textContent = v; };
    set('res-prod',  fmt(subProd));
    set('res-svc',   fmt(subSvc));
    set('res-frete', '+ ' + fmt(frete + guincho));
    set('res-desc',  '- ' + fmt(descVal));
    set('res-total', fmt(total));
    set('total-footer-valor', fmt(total));
}

// ── Select2 cliente ───────────────────────────────────────────
document.addEventListener('DOMContentLoaded', () => {
    if (typeof $.fn.select2 !== 'undefined') {
        $('#orc-cliente').select2({
            language: 'pt-BR',
            width: '100%',
            dropdownParent: $('#modal-orcamento'),
            ajax: {
                url: '/clientes/buscar',
                dataType: 'json',
                delay: 300,
                data: p => ({ q: p.term }),
                processResults: d => ({ results: d.results }),
                cache: true,
            },
            minimumInputLength: 2,
            placeholder: 'Buscar cliente...',
        }).on('change', function() {
            carregarVeiculosOrc(this.value);
        });
    }
});

// ── Submit ────────────────────────────────────────────────────
document.getElementById('form-orcamento')?.addEventListener('submit', async function(e) {
    e.preventDefault();
    const formData = new FormData(this);
    // Converte campos monetários
    ['frete','guincho','juros'].forEach(f => {
        const v = formData.get(f); if (v) formData.set(f, v.replace(',','.'));
    });
    try {
        const res  = await fetch(this.action, {
            method: 'POST',
            headers: { 'X-CSRF-TOKEN': '{{ csrf_token() }}', 'Accept': 'application/json' },
            body: formData,
        });
        const data = await res.json();
        if (res.ok) {
            alerta('success', data.mensagem ?? 'Orçamento salvo!');
            document.getElementById('modal-orcamento').style.display = 'none';
            setTimeout(() => location.reload(), 1500);
        } else {
            const erros = data.erros ?? data.errors ?? {};
            alerta('error', Object.values(erros).flat().join('\n') || data.mensagem || 'Erro ao salvar.');
        }
    } catch { alerta('error', 'Erro de conexão.'); }
});

// Fecha resultado de busca ao clicar fora
document.addEventListener('click', e => {
    const dentroAreaProdOrc = e.target.closest('#resultados-prod-orc')
        || e.target.closest('#busca-produto-orc')
        || e.target.closest('#orc-app-marca')
        || e.target.closest('#orc-app-modelo')
        || e.target.closest('#orc-app-motor')
        || e.target.closest('#orc-app-ano-ini')
        || e.target.closest('#orc-app-ano-fim');
    if (!dentroAreaProdOrc)
        document.getElementById('resultados-prod-orc').style.display = 'none';
    if (!e.target.closest('#resultados-svc-orc') && !e.target.closest('#busca-servico-orc'))
        document.getElementById('resultados-svc-orc').style.display = 'none';
});
</script>
@endPushOnce
