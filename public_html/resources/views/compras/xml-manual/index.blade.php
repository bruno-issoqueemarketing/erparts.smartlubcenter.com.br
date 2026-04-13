@extends('layouts.app')
@section('title', 'Importar XML de NF-e')

@pushOnce('styles')
<style>
.drop-zone{border:2px dashed #e5e7eb;border-radius:14px;padding:48px 24px;text-align:center;transition:all .2s;cursor:pointer;background:#fafafa;}
.drop-zone:hover,.drop-zone.drag-over{border-color:#e63946;background:#fff5f5;}
.drop-zone svg{margin:0 auto 12px;display:block;color:#d1d5db;}
.step-bubble{width:28px;height:28px;border-radius:50%;background:#e63946;color:#fff;font-size:.72rem;font-weight:700;display:flex;align-items:center;justify-content:center;flex-shrink:0;}
.item-card{border:1px solid #e5e7eb;border-radius:10px;padding:12px 14px;background:#fff;transition:box-shadow .1s;}
.item-card:hover{box-shadow:0 2px 8px rgba(0,0,0,.07);}
.badge-aviso{font-size:.7rem;padding:2px 7px;border-radius:8px;font-weight:700;}
</style>
@endPushOnce

@section('content')

<div class="page-header">
    <div>
        <h1 class="page-title">Importar XML de NF-e</h1>
        <p class="page-subtitle">Leia o XML da nota fiscal e dê entrada no estoque</p>
    </div>
    <div style="display:flex;gap:8px;">
        <a href="{{ route('compras.radar') }}" class="btn btn--secondary btn--sm">Radar XML</a>
        <a href="{{ route('compras.index') }}" class="btn btn--secondary btn--sm">Lista de Compras</a>
    </div>
</div>

<div style="display:grid;grid-template-columns:1fr 300px;gap:20px;align-items:start;">
    <div>
        {{-- Etapa 1: Upload --}}
        <div class="card" style="margin-bottom:16px;" id="secao-upload">
            <div style="padding:18px 22px;border-bottom:1px solid #f1f5f9;display:flex;align-items:center;gap:10px;">
                <div class="step-bubble">1</div>
                <span style="font-size:.9rem;font-weight:600;">Selecionar arquivo XML</span>
            </div>
            <div style="padding:20px;">
                <div class="drop-zone" id="drop-zone" onclick="document.getElementById('xml-file').click()">
                    <svg width="48" height="48" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5">
                        <polyline points="21 15 21 19 3 19 3 15"/><polyline points="7 10 12 15 17 10"/><line x1="12" y1="15" x2="12" y2="3"/>
                    </svg>
                    <p style="font-size:.9rem;font-weight:500;color:#374151;margin-bottom:4px;">Clique ou arraste o arquivo XML aqui</p>
                    <p style="font-size:.78rem;color:#9ca3af;">Formatos aceitos: .xml — Máx. 10MB</p>
                </div>
                <input type="file" id="xml-file" accept=".xml,.txt" style="display:none;" onchange="processarXml(this.files[0])">

                <div id="xml-loading" style="display:none;text-align:center;padding:24px;color:#9ca3af;">
                    <div style="width:24px;height:24px;border:3px solid #e63946;border-top-color:transparent;border-radius:50%;animation:spin .8s linear infinite;margin:0 auto 10px;"></div>
                    Lendo XML...
                </div>
            </div>
        </div>

        {{-- Etapa 2: Dados do XML (aparece após leitura) --}}
        <div id="secao-dados" style="display:none;">

            {{-- Emitente/Fornecedor --}}
            <div class="card" style="margin-bottom:14px;">
                <div style="padding:14px 18px;border-bottom:1px solid #f1f5f9;display:flex;align-items:center;gap:10px;">
                    <div class="step-bubble">2</div>
                    <span style="font-size:.88rem;font-weight:600;">Fornecedor</span>
                </div>
                <div style="padding:16px 18px;">
                    <div style="display:grid;grid-template-columns:1fr 1fr;gap:12px;" id="emitente-grid">
                        {{-- preenchido via JS --}}
                    </div>
                    <div class="form-group" style="margin-top:12px;">
                        <label class="form-label">Vincular ao fornecedor cadastrado</label>
                        <select id="xml-fornecedor-id" class="form-control" style="width:100%;">
                            <option value="">Selecionar fornecedor...</option>
                        </select>
                        <span style="font-size:.72rem;color:#9ca3af;">Se o CNPJ for encontrado, será selecionado automaticamente</span>
                    </div>
                </div>
            </div>

            {{-- Dados da NF --}}
            <div class="card" style="margin-bottom:14px;">
                <div style="padding:14px 18px;border-bottom:1px solid #f1f5f9;display:flex;align-items:center;gap:10px;">
                    <div class="step-bubble">3</div>
                    <span style="font-size:.88rem;font-weight:600;">Dados da Nota Fiscal</span>
                </div>
                <div style="padding:16px 18px;display:grid;grid-template-columns:repeat(4,1fr);gap:12px;" id="nf-grid">
                    {{-- preenchido via JS --}}
                </div>
            </div>

            {{-- Itens --}}
            <div class="card" style="margin-bottom:14px;">
                <div style="padding:14px 18px;border-bottom:1px solid #f1f5f9;display:flex;align-items:center;gap:10px;">
                    <div class="step-bubble">4</div>
                    <span style="font-size:.88rem;font-weight:600;">Itens da Nota — vincule com produtos cadastrados</span>
                </div>
                <div style="padding:16px 18px;">
                    <div class="form-group" style="margin-bottom:14px;">
                        <label class="form-label required">Depósito (empresa que receberá o estoque)</label>
                        <select id="xml-empresa-id" class="form-control">
                            @foreach(\App\Models\Empresa::where('status','ativo')->get() as $emp)
                                <option value="{{ $emp->id }}">{{ $emp->nome_fantasia ?? $emp->razao_social }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div id="itens-xml-lista" style="display:flex;flex-direction:column;gap:10px;">
                        {{-- preenchido via JS --}}
                    </div>
                </div>
            </div>

            {{-- Faturas --}}
            <div class="card" style="margin-bottom:14px;">
                <div style="padding:14px 18px;border-bottom:1px solid #f1f5f9;display:flex;align-items:center;gap:10px;">
                    <div class="step-bubble">5</div>
                    <span style="font-size:.88rem;font-weight:600;">Faturas / Contas a Pagar</span>
                </div>
                <div style="padding:16px 18px;">
                    <div id="faturas-lista" style="display:flex;flex-direction:column;gap:8px;"></div>
                    <button type="button" onclick="adicionarFatura()" class="btn btn--secondary btn--sm" style="margin-top:8px;">
                        <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 5v14M5 12h14"/></svg>
                        Adicionar Fatura
                    </button>
                </div>
            </div>

            {{-- Botão confirmar --}}
            <div style="display:flex;gap:10px;justify-content:flex-end;">
                <button class="btn btn--secondary" onclick="limparXml()">Cancelar</button>
                <button class="btn btn--primary" onclick="confirmarEntrada()" id="btn-confirmar">
                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><polyline points="20 6 9 17 4 12"/></svg>
                    Confirmar Entrada no Estoque
                </button>
            </div>
        </div>
    </div>

    {{-- Coluna lateral --}}
    <div style="position:sticky;top:90px;display:flex;flex-direction:column;gap:14px;">
        <div style="background:rgba(59,130,246,.05);border:1px solid rgba(59,130,246,.15);border-radius:10px;padding:14px 16px;">
            <p style="font-size:.78rem;font-weight:600;color:#1e3a8a;margin-bottom:8px;">📋 Como funciona</p>
            <ol style="font-size:.75rem;color:#374151;line-height:2;padding-left:14px;margin:0;">
                <li>Selecione o arquivo XML da NF-e</li>
                <li>O sistema lê automaticamente todos os dados</li>
                <li>Vincule cada item da NF a um produto cadastrado</li>
                <li>Revise as faturas/contas a pagar</li>
                <li>Clique em "Confirmar Entrada"</li>
            </ol>
        </div>
        <div style="background:rgba(245,158,11,.05);border:1px solid rgba(245,158,11,.2);border-radius:10px;padding:14px 16px;">
            <p style="font-size:.78rem;font-weight:600;color:#92400e;margin-bottom:6px;">⚠️ O que acontece ao confirmar</p>
            <ul style="font-size:.75rem;color:#374151;line-height:2;padding-left:14px;margin:0;">
                <li>Estoque atualizado por produto</li>
                <li>Preço de custo atualizado</li>
                <li>Contas a pagar geradas no financeiro</li>
                <li>Nota arquivada no sistema</li>
            </ul>
        </div>
        <div id="resumo-xml" style="display:none;background:#fff;border:1px solid #e5e7eb;border-radius:10px;padding:14px 16px;">
            <p style="font-size:.78rem;font-weight:700;color:#374151;margin-bottom:10px;">📊 Resumo do XML</p>
            <div id="resumo-xml-conteudo" style="font-size:.82rem;"></div>
        </div>
    </div>
</div>

@pushOnce('scripts')
<style>@keyframes spin{to{transform:rotate(360deg);}}</style>
<script>
let _dadosXml = null;
let _faturas  = [];
let _nrFatura = 1;

// ── Drag & Drop ───────────────────────────────────────────────
const dropZone = document.getElementById('drop-zone');
dropZone.addEventListener('dragover', e => { e.preventDefault(); dropZone.classList.add('drag-over'); });
dropZone.addEventListener('dragleave', () => dropZone.classList.remove('drag-over'));
dropZone.addEventListener('drop', e => {
    e.preventDefault();
    dropZone.classList.remove('drag-over');
    const file = e.dataTransfer.files[0];
    if (file) processarXml(file);
});

// ── Processar XML ─────────────────────────────────────────────
async function processarXml(file) {
    if (!file) return;
    document.getElementById('xml-loading').style.display = 'block';
    document.getElementById('drop-zone').style.display = 'none';

    const formData = new FormData();
    formData.append('xml', file);
    formData.append('_token', '{{ csrf_token() }}');

    try {
        const res  = await fetch('{{ route("compras.ler-xml") }}', {
            method: 'POST',
            body: formData,
        });
        const data = await res.json();

        if (!res.ok) {
            alerta('error', data.mensagem ?? 'Erro ao ler XML.');
            limparXml();
            return;
        }

        _dadosXml = data.dados;
        preencherFormulario(_dadosXml);
        document.getElementById('secao-dados').style.display = 'block';
        document.getElementById('xml-loading').style.display = 'none';
        document.getElementById('secao-upload').style.display = 'none';

    } catch(e) {
        alerta('error', 'Erro de conexão ao ler o XML.');
        limparXml();
    }
}

function preencherFormulario(d) {
    // Emitente
    const emit = d.emitente ?? {};
    document.getElementById('emitente-grid').innerHTML = `
        <div><label style="font-size:.7rem;color:#9ca3af;font-weight:600;display:block;text-transform:uppercase;">Razão Social</label>
        <strong>${emit.razao_social ?? '—'}</strong></div>
        <div><label style="font-size:.7rem;color:#9ca3af;font-weight:600;display:block;text-transform:uppercase;">CNPJ</label>
        <span style="font-family:'DM Mono',monospace;">${emit.cnpj ?? '—'}</span></div>
        <div><label style="font-size:.7rem;color:#9ca3af;font-weight:600;display:block;text-transform:uppercase;">Município</label>${emit.municipio ?? '—'} / ${emit.uf ?? '—'}</div>
        <div><label style="font-size:.7rem;color:#9ca3af;font-weight:600;display:block;text-transform:uppercase;">Telefone</label>${emit.telefone ?? '—'}</div>`;

    // Init Select2 de fornecedor
    if (typeof $.fn.select2 !== 'undefined') {
        $('#xml-fornecedor-id').select2({
            language: 'pt-BR', width: '100%',
            ajax: {
                url: '{{ route("fornecedores.buscar") }}',
                dataType: 'json', delay: 300,
                data: p => ({ q: p.term }),
                processResults: d => ({ results: d.results }),
                cache: true,
            },
            templateResult: function(f) {
                if (!f.id) return f.text;
                return $(`<span>${f.text}${f.cnpj ? ' <small style="color:#9ca3af;">— '+f.cnpj+'</small>' : ''}</span>`);
            },
            minimumInputLength: 2,
            placeholder: 'Buscar fornecedor pelo nome ou CNPJ...',
            allowClear: true,
        });

        // Auto-selecionar pelo CNPJ do emitente (banco pode ter formatação diferente)
        const cnpjEmit = (d.emitente?.cnpj ?? '').replace(/\D/g, '');
        if (cnpjEmit.length === 14) {
            fetch(`{{ route("fornecedores.buscar") }}?q=${cnpjEmit}`, { headers: { 'Accept': 'application/json' } })
                .then(r => r.json())
                .then(json => {
                    const found = (json.results ?? []).find(f =>
                        (f.cnpj ?? '').replace(/\D/g, '') === cnpjEmit
                    );
                    if (found) {
                        const opt = new Option(found.text, found.id, true, true);
                        $('#xml-fornecedor-id').append(opt).trigger('change');
                    }
                })
                .catch(() => {});
        }
    }

    // NF dados
    const nf = d.nf ?? {};
    document.getElementById('nf-grid').innerHTML = `
        <div class="form-group" style="margin:0;">
            <label class="form-label required" style="font-size:.72rem;">Nº NF</label>
            <input type="text" id="xml-nro-nf" class="form-control" value="${nf.numero_nf ?? ''}" style="font-size:.83rem;">
        </div>
        <div class="form-group" style="margin:0;">
            <label class="form-label" style="font-size:.72rem;">Série</label>
            <input type="text" id="xml-serie" class="form-control" value="${nf.serie_nf ?? ''}" style="font-size:.83rem;">
        </div>
        <div class="form-group" style="margin:0;">
            <label class="form-label" style="font-size:.72rem;">Data Emissão</label>
            <input type="date" id="xml-data" class="form-control" value="${nf.data_emissao ?? ''}" style="font-size:.83rem;">
        </div>
        <div class="form-group" style="margin:0;">
            <label class="form-label" style="font-size:.72rem;">Valor Total</label>
            <input type="text" id="xml-valor" class="form-control" value="${parseFloat(nf.valor_total ?? 0).toFixed(2).replace('.',',')}" style="font-size:.83rem;font-weight:700;color:#e63946;">
        </div>
        <div class="form-group" style="margin:0;grid-column:1/-1;">
            <label class="form-label" style="font-size:.72rem;">Chave de Acesso</label>
            <input type="text" id="xml-chave" class="form-control" value="${nf.chave_acesso ?? ''}" style="font-size:.72rem;font-family:'DM Mono',monospace;">
        </div>`;

    // Resumo lateral
    const resumo = document.getElementById('resumo-xml');
    resumo.style.display = 'block';
    document.getElementById('resumo-xml-conteudo').innerHTML = `
        <div style="display:flex;justify-content:space-between;padding:4px 0;border-bottom:1px solid #f1f5f9;"><span style="color:#6b7280;">Itens</span><strong>${(d.itens??[]).length}</strong></div>
        <div style="display:flex;justify-content:space-between;padding:4px 0;border-bottom:1px solid #f1f5f9;"><span style="color:#6b7280;">Faturas</span><strong>${(d.faturas??[]).length}</strong></div>
        <div style="display:flex;justify-content:space-between;padding:4px 0;border-bottom:1px solid #f1f5f9;"><span style="color:#6b7280;">Frete</span><strong>R$ ${parseFloat(nf.valor_frete??0).toFixed(2).replace('.',',')}</strong></div>
        <div style="display:flex;justify-content:space-between;padding:4px 0;border-bottom:1px solid #f1f5f9;"><span style="color:#6b7280;">IPI</span><strong>R$ ${parseFloat(nf.valor_ipi??0).toFixed(2).replace('.',',')}</strong></div>
        <div style="display:flex;justify-content:space-between;padding:6px 0;"><span style="color:#374151;font-weight:600;">Total</span><strong style="color:#e63946;font-size:1rem;">R$ ${parseFloat(nf.valor_total??0).toFixed(2).replace('.',',')}</strong></div>`;

    // Itens
    const lista = document.getElementById('itens-xml-lista');
    lista.innerHTML = (d.itens ?? []).map((item, i) => `
        <div class="item-card" id="item-card-${i}">
            <div style="display:flex;justify-content:space-between;align-items:flex-start;flex-wrap:wrap;gap:8px;margin-bottom:10px;">
                <div>
                    <span style="font-weight:600;font-size:.85rem;">${item.descricao_xml}</span>
                    <span style="font-size:.7rem;color:#9ca3af;margin-left:8px;">${item.codigo_xml ?? ''} ${item.ncm ? '· NCM: '+item.ncm : ''}</span>
                </div>
                <div style="text-align:right;">
                    <span style="font-weight:700;color:#e63946;">R$ ${parseFloat(item.preco_unitario).toFixed(2).replace('.',',')}</span>
                    <span style="font-size:.72rem;color:#9ca3af;"> × ${item.quantidade} ${item.unidade}</span>
                </div>
            </div>
            <div style="display:grid;grid-template-columns:1fr auto;gap:8px;align-items:flex-end;">
                <div>
                    <label style="font-size:.72rem;color:#9ca3af;font-weight:600;display:block;margin-bottom:3px;">Vincular com produto cadastrado</label>
                    <select id="item-produto-${i}" class="form-control produto-select" style="font-size:.82rem;width:100%;" data-index="${i}">
                        <option value="">Selecionar produto...</option>
                    </select>
                </div>
                <div>
                    <label style="font-size:.72rem;color:#9ca3af;font-weight:600;display:block;margin-bottom:3px;">Custo / embalagem</label>
                    <input type="text" id="item-custo-${i}" class="form-control"
                           value="${parseFloat(item.preco_unitario).toFixed(2).replace('.',',')}"
                           style="width:110px;font-size:.82rem;"
                           oninput="mascararMoeda(this);atualizarFracionamento(${i});">
                </div>
            </div>

            {{-- Fracionamento --}}
            <div style="margin-top:10px;border-top:1px dashed #f1f5f9;padding-top:10px;">
                <label style="display:flex;align-items:center;gap:6px;cursor:pointer;font-size:.78rem;color:#6b7280;user-select:none;">
                    <input type="checkbox" id="item-fracao-toggle-${i}" onchange="toggleFracionamento(${i})"
                           style="width:14px;height:14px;accent-color:#e63946;">
                    <span>Fracionar embalagem</span>
                    <span style="font-size:.68rem;background:#f3f4f6;border-radius:4px;padding:1px 5px;color:#9ca3af;">CX → UN</span>
                </label>
                <div id="item-fracao-painel-${i}" style="display:none;margin-top:8px;">
                    <div style="display:flex;align-items:flex-end;gap:10px;flex-wrap:wrap;">
                        <div>
                            <label style="font-size:.7rem;color:#9ca3af;font-weight:600;display:block;margin-bottom:3px;">Unidades por embalagem</label>
                            <input type="number" id="item-fator-${i}" min="2" step="1" value="24"
                                   class="form-control" style="width:90px;font-size:.83rem;"
                                   oninput="atualizarFracionamento(${i})">
                        </div>
                        <div id="item-fracao-preview-${i}"
                             style="font-size:.78rem;color:#374151;padding:6px 10px;background:#f0fdf4;border:1px solid #bbf7d0;border-radius:7px;line-height:1.7;"></div>
                    </div>
                </div>
            </div>

            <div id="item-vinculo-${i}" style="margin-top:6px;font-size:.72rem;color:#10b981;display:none;"></div>
        </div>`).join('');

    // Init Select2 nos itens
    if (typeof $.fn.select2 !== 'undefined') {
        $('.produto-select').each(function() {
            const idx = $(this).data('index');
            $(this).select2({
                language: 'pt-BR', width: '100%',
                ajax: {
                    url: '/compras/buscar-produto',
                    dataType: 'json', delay: 300,
                    data: p => ({ q: p.term }),
                    processResults: d => ({ results: d.results }),
                    cache: true,
                },
                minimumInputLength: 2,
                placeholder: 'Buscar produto...',
                allowClear: true,
            }).on('change', function() {
                const pid = this.value;
                const info = document.getElementById(`item-vinculo-${idx}`);
                info.style.display = pid ? 'block' : 'none';
                info.textContent   = pid ? '✅ Produto vinculado — estoque será atualizado' : '';
            });
        });
    }

    // Faturas
    _faturas = (d.faturas ?? []).map((f, i) => ({ numero: i+1, vencimento: f.vencimento, valor: f.valor }));
    _nrFatura= _faturas.length + 1;
    renderizarFaturas();
}

// ── Faturas ───────────────────────────────────────────────────
function adicionarFatura() {
    _faturas.push({ numero: _nrFatura++, vencimento: '', valor: 0 });
    renderizarFaturas();
}

function renderizarFaturas() {
    const lista = document.getElementById('faturas-lista');
    lista.innerHTML = _faturas.map((f, i) => `
        <div style="display:grid;grid-template-columns:60px 1fr 1fr auto;gap:8px;align-items:center;">
            <div>
                <label style="font-size:.7rem;color:#9ca3af;">Nº</label>
                <input type="number" value="${f.numero}" min="1" class="form-control" style="font-size:.82rem;padding:5px 8px;"
                       onchange="_faturas[${i}].numero=parseInt(this.value)||${i+1};">
            </div>
            <div>
                <label style="font-size:.7rem;color:#9ca3af;">Vencimento</label>
                <input type="date" value="${f.vencimento ?? ''}" class="form-control" style="font-size:.82rem;padding:5px 8px;"
                       onchange="_faturas[${i}].vencimento=this.value;">
            </div>
            <div>
                <label style="font-size:.7rem;color:#9ca3af;">Valor</label>
                <input type="text" value="${parseFloat(f.valor).toFixed(2).replace('.',',')}" class="form-control" style="font-size:.82rem;padding:5px 8px;"
                       oninput="mascararMoeda(this);_faturas[${i}].valor=parseFloat(this.value.replace(',','.'))||0;">
            </div>
            <button type="button" onclick="_faturas.splice(${i},1);renderizarFaturas();"
                    style="color:#ef4444;background:none;border:none;cursor:pointer;padding:4px;margin-top:14px;">✕</button>
        </div>`).join('');
}

// ── Confirmar Entrada ─────────────────────────────────────────
async function confirmarEntrada() {
    const d = _dadosXml;
    if (!d) return;

    const empresaId   = document.getElementById('xml-empresa-id').value;
    const fornecedorId= document.getElementById('xml-fornecedor-id')?.value || null;
    const nroNf       = document.getElementById('xml-nro-nf').value;
    const serieNf     = document.getElementById('xml-serie').value;
    const dataEmissao = document.getElementById('xml-data').value;
    const valorTotal  = parseFloat((document.getElementById('xml-valor').value||'0').replace(',','.'));
    const chave       = document.getElementById('xml-chave').value;

    // Coleta itens
    const itens = (d.itens ?? []).map((item, i) => {
        const produtoId  = document.getElementById(`item-produto-${i}`)?.value || null;
        const custo      = parseFloat((document.getElementById(`item-custo-${i}`)?.value||'0').replace(',','.'));
        const fracionado = document.getElementById(`item-fracao-toggle-${i}`)?.checked;
        const fator      = fracionado ? (parseInt(document.getElementById(`item-fator-${i}`)?.value) || 1) : 1;
        return {
            ...item,
            produto_id:           produtoId || null,
            preco_custo_editado:  custo,
            fator_conversao:      fator,
            empresa_id:           empresaId,
        };
    });

    const body = {
        empresa_id:    empresaId,
        fornecedor_id: fornecedorId || null,
        numero_nf:     nroNf,
        serie_nf:      serieNf,
        chave_acesso:  chave || null,
        data_emissao:  dataEmissao,
        valor_total:   valorTotal,
        valor_frete:   d.nf?.valor_frete ?? 0,
        valor_desconto:d.nf?.valor_desconto ?? 0,
        valor_ipi:     d.nf?.valor_ipi ?? 0,
        itens,
        faturas: _faturas.filter(f => f.vencimento && f.valor > 0),
    };

    const btn = document.getElementById('btn-confirmar');
    btn.disabled    = true;
    btn.textContent = 'Processando...';

    const { ok, data } = await ajax('{{ route("compras.dar-entrada") }}', { method: 'POST', body });

    btn.disabled    = false;
    btn.textContent = 'Confirmar Entrada no Estoque';

    if (ok) {
        await Swal.fire({
            icon: 'success',
            title: '✅ Entrada realizada!',
            html: `NF <b>${data.dados?.numero_nf ?? ''}</b> processada com sucesso.<br>Estoque e financeiro atualizados.`,
            confirmButtonColor: '#e63946',
            confirmButtonText: 'Ir para lista de compras',
        });
        window.location.href = '{{ route("compras.index") }}';
    } else {
        alerta('error', data.mensagem ?? 'Erro ao processar entrada.');
    }
}

// ── Fracionamento ─────────────────────────────────────────────
function toggleFracionamento(i) {
    const ativo  = document.getElementById(`item-fracao-toggle-${i}`).checked;
    const painel = document.getElementById(`item-fracao-painel-${i}`);
    painel.style.display = ativo ? 'block' : 'none';
    atualizarFracionamento(i);
}

function atualizarFracionamento(i) {
    const ativo   = document.getElementById(`item-fracao-toggle-${i}`)?.checked;
    const preview = document.getElementById(`item-fracao-preview-${i}`);
    if (!ativo || !preview) return;

    const fator   = parseInt(document.getElementById(`item-fator-${i}`)?.value) || 1;
    const item    = (_dadosXml?.itens ?? [])[i];
    if (!item) return;

    const custoEmb  = parseFloat((document.getElementById(`item-custo-${i}`)?.value || '0').replace(',', '.')) || parseFloat(item.preco_unitario);
    const qtdXml    = item.quantidade;
    const qtdUnit   = qtdXml * fator;
    const custoUnit = fator > 1 ? custoEmb / fator : custoEmb;

    preview.innerHTML = `
        <span style="color:#6b7280;">${qtdXml} ${item.unidade} × ${fator} un</span>
        &rarr; <strong style="color:#16a34a;">${qtdUnit} unidades no estoque</strong><br>
        <span style="color:#6b7280;">Custo/un:</span> <strong>R$ ${custoUnit.toFixed(2).replace('.',',')}</strong>`;
}

function limparXml() {
    _dadosXml = null;
    _faturas  = [];
    document.getElementById('secao-upload').style.display = 'block';
    document.getElementById('secao-dados').style.display  = 'none';
    document.getElementById('drop-zone').style.display    = 'block';
    document.getElementById('xml-loading').style.display  = 'none';
    document.getElementById('resumo-xml').style.display   = 'none';
    document.getElementById('xml-file').value             = '';
}
</script>
@endPushOnce

@endsection
