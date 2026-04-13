{{-- resources/views/produtos/modal-form.blade.php --}}

<div id="modal-produto"
     style="display:none;position:fixed;inset:0;background:rgba(0,0,0,.5);z-index:900;align-items:flex-start;justify-content:center;overflow-y:auto;padding:20px;">

    <div style="background:#fff;border-radius:16px;width:960px;max-width:98vw;margin:auto;box-shadow:0 24px 64px rgba(0,0,0,.2);">

        {{-- Header --}}
        <div style="display:flex;align-items:center;justify-content:space-between;padding:20px 24px;border-bottom:1px solid #e5e7eb;position:sticky;top:0;background:#fff;z-index:10;border-radius:16px 16px 0 0;">
            <h2 id="modal-produto-titulo" style="font-size:1.1rem;font-weight:600;">Novo Produto</h2>
            <button onclick="document.getElementById('modal-produto').style.display='none'"
                    style="padding:6px;border-radius:8px;color:#9ca3af;"
                    onmouseover="this.style.background='#f3f4f6'" onmouseout="this.style.background='none'">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M18 6L6 18M6 6l12 12"/></svg>
            </button>
        </div>

        {{-- Abas --}}
        <div style="display:flex;gap:0;padding:0 20px;border-bottom:1px solid #e5e7eb;overflow-x:auto;background:#fff;">
            @foreach([
                ['aba-dados','Dados'],
                ['aba-similares','Similares'],
                ['aba-aplicacoes','Aplicações'],
                ['aba-fiscal','Fiscal'],
                ['aba-logistica','Logística'],
                ['aba-marketplace','Marketplace'],
                ['aba-obs','Observações'],
            ] as [$id, $label])
            <button class="modal-aba {{ $id==='aba-dados' ? 'modal-aba--active' : '' }}"
                    data-aba="{{ $id }}" onclick="abrirAba('{{ $id }}')"
                    style="padding:11px 14px;border-bottom:2px solid transparent;font-size:.82rem;color:#6b7280;background:none;cursor:pointer;white-space:nowrap;transition:all .15s;">
                {{ $label }}
            </button>
            @endforeach
        </div>

        {{-- Form --}}
        <form id="form-produto" method="POST" enctype="multipart/form-data">
            @csrf
            <input type="hidden" name="_method" id="form-produto-method" value="POST">

            <div style="padding:22px 24px;max-height:72vh;overflow-y:auto;" id="modal-produto-scroll">

                {{-- ── ABA: DADOS ── --}}
                <div id="aba-dados" class="aba-conteudo">
                    <div style="display:flex;align-items:center;gap:16px;margin-bottom:18px;padding:12px 14px;background:#f9fafb;border-radius:10px;flex-wrap:wrap;">
                        <label style="font-size:.875rem;font-weight:500;color:#374151;flex:1;min-width:120px;">Status do produto</label>
                        <select name="status" id="p-status" class="form-control" style="width:120px;">
                            <option value="ativo">✅ Ativo</option>
                            <option value="inativo">⏸ Inativo</option>
                        </select>
                        <div id="barcode-wrapper" style="display:none;flex-direction:column;align-items:center;gap:4px;border-left:1px solid #e5e7eb;padding-left:16px;">
                            <svg id="barcode-svg"></svg>
                        </div>
                    </div>

                    <div style="display:grid;grid-template-columns:1fr 1fr;gap:14px;">
                        <div class="form-group" style="grid-column:1/-1;">
                            <label class="form-label required">Título do Produto</label>
                            <input type="text" name="titulo" id="p-titulo" class="form-control" required maxlength="250" placeholder="Ex: Filtro de Óleo Mann W712">
                        </div>
                        <div class="form-group">
                            <label class="form-label">Código Interno</label>
                            <input type="text" name="codigo_interno" id="p-codigo-interno" class="form-control" maxlength="50" placeholder="Ex: PSL55">
                        </div>
                        <div class="form-group">
                            <label class="form-label">Código do Fabricante</label>
                            <input type="text" name="codigo_fabricante" id="p-codigo-fab" class="form-control" maxlength="100" placeholder="Ex: W712/75">
                        </div>
                        <div class="form-group">
                            <label class="form-label">Marca</label>
                            <select name="marca_id" id="p-marca-id" class="form-control select2">
                                <option value="">Selecione...</option>
                                @foreach($marcas as $m)<option value="{{ $m->id }}">{{ $m->nome }}</option>@endforeach
                            </select>
                        </div>
                        <div class="form-group">
                            <label class="form-label">Tabela de Preço</label>
                            <select name="tabela_preco_id" id="p-tabela-preco-id" class="form-control select2">
                                <option value="">Padrão</option>
                                @foreach(\App\Models\TabelaPreco::orderBy('titulo')->get() as $tab)
                                    <option value="{{ $tab->id }}">{{ $tab->titulo }} ({{ $tab->margem }}%)</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="form-group">
                            <label class="form-label">Categorias</label>
                            <select name="categorias[]" id="p-categorias" class="form-control select2" multiple>
                                @foreach($categorias as $cat)<option value="{{ $cat->id }}">{{ $cat->nome }}</option>@endforeach
                            </select>
                        </div>
                        <div class="form-group">
                            <label class="form-label">Subcategorias</label>
                            <select name="subcategorias[]" id="p-subcategorias" class="form-control select2" multiple>
                                @foreach(\App\Models\Subcategoria::with('categoria')->orderBy('nome')->get() as $sub)
                                    <option value="{{ $sub->id }}">{{ $sub->categoria->nome }} › {{ $sub->nome }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="form-group">
                            <label class="form-label">Prateleira</label>
                            <input type="text" name="prateleira" id="p-prateleira" class="form-control" maxlength="50" placeholder="Ex: A-01-02">
                        </div>
                        <div class="form-group">
                            <label class="form-label">Qtd. Mínima de Venda</label>
                            <input type="number" name="qtd_minima_venda" id="p-qtd-min-venda" class="form-control" value="1" min="0.001" step="0.001">
                        </div>
                    </div>

                    {{-- Preços --}}
                    <div style="border-top:1px solid #f1f5f9;margin:18px 0;padding-top:16px;">
                        <p style="font-size:.8rem;font-weight:600;color:#374151;margin-bottom:12px;">💰 Preços</p>
                        <div style="display:grid;grid-template-columns:repeat(3,1fr);gap:14px;">
                            <div class="form-group">
                                <label class="form-label">Preço de Custo (R$)</label>
                                <input type="text" name="preco_custo" id="p-preco-custo" class="form-control" placeholder="0,00" oninput="mascararMoeda(this)" onblur="calcularMargem()">
                            </div>
                            <div class="form-group">
                                <label class="form-label">Preço de Venda (R$)</label>
                                <input type="text" name="preco_venda" id="p-preco-venda" class="form-control" placeholder="0,00" oninput="mascararMoeda(this)" onblur="calcularMargem()">
                            </div>
                            <div class="form-group">
                                <label class="form-label">Margem de Lucro (%)</label>
                                <input type="number" name="margem_lucro" id="p-margem" class="form-control" placeholder="0.00" step="0.01" min="0" onblur="calcularVendaPorMargem()">
                            </div>
                            <div class="form-group">
                                <label class="form-label">Cashback (%)</label>
                                <input type="number" name="cashback_percentual" id="p-cashback" class="form-control" placeholder="Regra global" step="0.01" min="0" max="100">
                            </div>
                            <div class="form-group">
                                <label class="form-label">Frete (R$)</label>
                                <input type="text" name="frete" id="p-frete" class="form-control" placeholder="0,00" oninput="mascararMoeda(this)">
                            </div>
                            <div class="form-group">
                                <label class="form-label">Acréscimos (R$)</label>
                                <input type="text" name="acrescimos" id="p-acrescimos" class="form-control" placeholder="0,00" oninput="mascararMoeda(this)">
                            </div>
                        </div>
                    </div>

                    {{-- Estoque --}}
                    <div style="border-top:1px solid #f1f5f9;margin:18px 0;padding-top:16px;">
                        <p style="font-size:.8rem;font-weight:600;color:#374151;margin-bottom:12px;">📦 Controle de Estoque</p>
                        <div style="display:grid;grid-template-columns:repeat(3,1fr);gap:14px;">
                            <div class="form-group"><label class="form-label">Estoque Mínimo</label><input type="number" name="estoque_minimo" id="p-estoque-min" class="form-control" value="0" min="0" step="0.001"></div>
                            <div class="form-group"><label class="form-label">Estoque Ideal</label><input type="number" name="estoque_ideal" id="p-estoque-ideal" class="form-control" value="0" min="0" step="0.001"></div>
                            <div class="form-group"><label class="form-label">Garantia (dias)</label><input type="number" name="garantia_dias" id="p-garantia" class="form-control" value="0" min="0"></div>
                        </div>
                    </div>

                    {{-- Fotos --}}
                    <div style="border-top:1px solid #f1f5f9;margin:18px 0;padding-top:16px;">
                        <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:10px;">
                            <div>
                                <p style="font-size:.8rem;font-weight:600;color:#374151;">🖼 Galeria de Fotos</p>
                                <p style="font-size:.72rem;color:#9ca3af;">Até 5 imagens · JPG, PNG, WEBP · máx 1MB cada</p>
                            </div>
                            <span id="galeria-contador" style="font-size:.75rem;color:#9ca3af;font-weight:500;">0 / 5</span>
                        </div>

                        {{-- Thumbnails das fotos salvas --}}
                        <div id="galeria-fotos" style="display:flex;gap:10px;flex-wrap:wrap;margin-bottom:12px;min-height:0;"></div>

                        {{-- Botão adicionar --}}
                        <label id="galeria-add-btn"
                               style="display:inline-flex;align-items:center;gap:8px;padding:9px 16px;border:1.5px dashed #d1d5db;border-radius:10px;cursor:pointer;color:#6b7280;font-size:.82rem;transition:border-color .12s,color .12s;"
                               onmouseover="this.style.borderColor='#e63946';this.style.color='#e63946'"
                               onmouseout="this.style.borderColor='#d1d5db';this.style.color='#6b7280'">
                            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><path d="M12 5v14M5 12h14"/></svg>
                            Adicionar fotos
                            <input type="file" name="imagens[]" id="p-imagens" multiple
                                   accept="image/jpeg,image/png,image/webp" style="display:none;"
                                   onchange="galeriaPreviewNovas(this)">
                        </label>
                    </div>
                </div>

                {{-- ── ABA: SIMILARES ── --}}
                <div id="aba-similares" class="aba-conteudo" style="display:none;">
                    <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:16px;">
                        <div>
                            <h4 style="font-size:.9rem;font-weight:600;">Produtos Similares</h4>
                            <p style="font-size:.78rem;color:#9ca3af;">Códigos equivalentes de outras marcas.</p>
                        </div>
                        <button type="button" class="btn btn--secondary btn--sm" onclick="adicionarSimilar()">+ Adicionar</button>
                    </div>
                    <div style="display:grid;grid-template-columns:1fr 1fr 36px;gap:6px;margin-bottom:6px;">
                        <span style="font-size:.7rem;color:#9ca3af;font-weight:600;text-transform:uppercase;">CÓDIGO DO FABRICANTE</span>
                        <span style="font-size:.7rem;color:#9ca3af;font-weight:600;text-transform:uppercase;">MARCA</span>
                        <span></span>
                    </div>
                    <div id="similares-container">
                        <div class="similar-row" style="display:grid;grid-template-columns:1fr 1fr 36px;gap:6px;align-items:center;margin-bottom:6px;">
                            <input type="text" name="similares[0][codigo_fabricante]" class="form-control" placeholder="Ex: TM5, W6100, OC259">
                            <select name="similares[0][marca_id]" class="form-control">
                                <option value="">Selecionar marca...</option>
                                @foreach($marcas as $m)<option value="{{ $m->id }}">{{ $m->nome }}</option>@endforeach
                            </select>
                            <button type="button" class="btn btn--danger btn--icon btn--sm" onclick="this.closest('.similar-row').remove()">
                                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M18 6L6 18M6 6l12 12"/></svg>
                            </button>
                        </div>
                    </div>
                </div>

                {{-- ── ABA: APLICAÇÕES ── partial completo --}}
                @include('produtos.partials.aba-aplicacoes')

                {{-- ── ABA: FISCAL ── --}}
                <div id="aba-fiscal" class="aba-conteudo" style="display:none;">
                    <div style="display:grid;grid-template-columns:1fr 1fr 1fr;gap:14px;">
                        <div class="form-group"><label class="form-label">Unidade de Medida</label><input type="text" name="unidade_medida" class="form-control" placeholder="UN, CX, KG"></div>
                        <div class="form-group" style="position:relative;">
                            <label class="form-label">NCM</label>
                            <input type="text" name="ncm" id="p-ncm" class="form-control" placeholder="Digite o código ou descrição..." autocomplete="off"
                                   oninput="ncmBuscar(this.value)" onfocus="ncmBuscar(this.value)">
                            <div id="p-ncm-dropdown" style="display:none;position:absolute;top:100%;left:0;right:0;background:#fff;border:1px solid #e5e7eb;border-radius:8px;box-shadow:0 8px 24px rgba(0,0,0,.1);z-index:9999;max-height:220px;overflow-y:auto;margin-top:2px;"></div>
                        </div>
                        <div class="form-group"><label class="form-label">EAN / GTIN</label><input type="text" name="ean" id="p-ean" class="form-control" placeholder="7891234567890" oninput="renderizarCodigoBarras()"></div>
                        <div class="form-group"><label class="form-label">CEST</label><input type="text" name="cest" class="form-control"></div>
                        <div class="form-group">
                            <label class="form-label">Origem da Mercadoria</label>
                            <select name="origem_mercadoria" class="form-control">
                                <option value="0">0 — Nacional</option>
                                <option value="1">1 — Estrangeira (import. direta)</option>
                                <option value="2">2 — Estrangeira (merc. interno)</option>
                                <option value="3">3 — Nacional &gt;40% conteúdo ext.</option>
                                <option value="4">4 — Nacional prod. básica</option>
                                <option value="5">5 — Nacional ≤40% conteúdo ext.</option>
                                <option value="6">6 — Estrangeira s/ similar nac.</option>
                                <option value="7">7 — Estrangeira merc. s/ similar</option>
                            </select>
                        </div>
                        <div class="form-group"><label class="form-label">CST / CSOSN</label><input type="text" name="situacao_tributaria" class="form-control" placeholder="00"></div>
                        <div class="form-group"><label class="form-label">CFOP</label><input type="text" name="cfop" class="form-control" placeholder="5102"></div>
                        <div class="form-group"><label class="form-label">IPI (%)</label><input type="number" name="ipi" class="form-control" step="0.01" min="0" placeholder="0.00"></div>
                        <div class="form-group"><label class="form-label">PIS (%)</label><input type="number" name="pis" class="form-control" step="0.01" min="0" placeholder="0.00"></div>
                        <div class="form-group"><label class="form-label">COFINS (%)</label><input type="number" name="cofins" class="form-control" step="0.01" min="0" placeholder="0.00"></div>
                        <div class="form-group"><label class="form-label">CST PIS</label><input type="text" name="cst_pis" class="form-control" placeholder="07"></div>
                        <div class="form-group"><label class="form-label">CST COFINS</label><input type="text" name="cst_cofins" class="form-control" placeholder="07"></div>
                        <div class="form-group" style="grid-column:1/-1;"><label class="form-label">Informações Adicionais NFe</label><textarea name="info_adicionais_nfe" class="form-control" rows="2"></textarea></div>
                    </div>
                </div>

                {{-- ── ABA: LOGÍSTICA ── --}}
                <div id="aba-logistica" class="aba-conteudo" style="display:none;">
                    <div style="display:grid;grid-template-columns:1fr 1fr 1fr;gap:14px;">
                        <div class="form-group"><label class="form-label">Peso Bruto (kg)</label><input type="number" name="peso_bruto" class="form-control" step="0.001" min="0"></div>
                        <div class="form-group"><label class="form-label">Peso Líquido (kg)</label><input type="number" name="peso_liquido" class="form-control" step="0.001" min="0"></div>
                        <div class="form-group">
                            <label class="form-label">Tipo de Embalagem</label>
                            <select name="embalagem_id" class="form-control">
                                <option value="">Nenhuma</option>
                                @foreach(\App\Models\Embalagem::orderBy('titulo')->get() as $emb)<option value="{{ $emb->id }}">{{ $emb->titulo }}</option>@endforeach
                            </select>
                        </div>
                    </div>
                </div>

                {{-- ── ABA: MARKETPLACE ── --}}
                <div id="aba-marketplace" class="aba-conteudo" style="display:none;">
                    <div style="display:grid;grid-template-columns:1fr 1fr;gap:14px;">
                        <div class="form-group" style="grid-column:1/-1;"><label class="form-label">Título nas lojas online</label><input type="text" name="titulo_marketplace" class="form-control" maxlength="250" placeholder="Título otimizado para SEO"></div>
                        <div class="form-group"><label class="form-label">Preço nos Marketplaces (R$)</label><input type="text" name="preco_marketplace" class="form-control" placeholder="0,00" oninput="mascararMoeda(this)"></div>
                    </div>
                </div>

                {{-- ── ABA: OBSERVAÇÕES ── --}}
                <div id="aba-obs" class="aba-conteudo" style="display:none;">
                    <div class="form-group">
                        <label class="form-label">Observações internas</label>
                        <textarea name="observacoes" id="p-observacoes" class="form-control" rows="9" placeholder="Informações internas, notas..."></textarea>
                    </div>
                </div>

            </div>

            {{-- Footer --}}
            <div style="display:flex;align-items:center;justify-content:flex-end;gap:10px;padding:14px 24px;border-top:1px solid #e5e7eb;background:#fff;border-radius:0 0 16px 16px;">
                <button type="button" class="btn btn--secondary" onclick="document.getElementById('modal-produto').style.display='none'">Cancelar</button>
                <button type="submit" class="btn btn--primary">
                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><polyline points="20 6 9 17 4 12"/></svg>
                    Salvar Produto
                </button>
            </div>
        </form>
    </div>
</div>

<style>
.modal-aba--active { color:#e63946 !important; border-bottom-color:#e63946 !important; font-weight:500 !important; }

/* ── Galeria de fotos no modal ── */
.galeria-thumb {
    position: relative;
    width: 90px;
    height: 90px;
    border-radius: 10px;
    overflow: hidden;
    border: 1.5px solid #e5e7eb;
    flex-shrink: 0;
}
.galeria-thumb img {
    width: 100%;
    height: 100%;
    object-fit: cover;
    display: block;
}
.galeria-thumb .galeria-del {
    position: absolute;
    top: 4px;
    right: 4px;
    width: 22px;
    height: 22px;
    border-radius: 50%;
    background: rgba(0,0,0,.55);
    border: none;
    color: #fff;
    cursor: pointer;
    display: flex;
    align-items: center;
    justify-content: center;
    opacity: 0;
    transition: opacity .15s;
    padding: 0;
}
.galeria-thumb:hover .galeria-del { opacity: 1; }
.galeria-thumb.galeria-preview { border-style: dashed; border-color: #a5b4fc; }
.galeria-thumb.galeria-preview::after {
    content: 'Novo';
    position: absolute;
    bottom: 0;
    left: 0;
    right: 0;
    background: rgba(99,102,241,.8);
    color: #fff;
    font-size: .6rem;
    text-align: center;
    padding: 2px 0;
    font-weight: 600;
    text-transform: uppercase;
    letter-spacing: .05em;
}
</style>

@pushOnce('scripts')
<script>
function _criarLinhaSimiular(idx, codigoFabricante = '', marcaId = '') {
    const row = document.createElement('div');
    row.className = 'similar-row';
    row.style.cssText = 'display:grid;grid-template-columns:1fr 1fr 36px;gap:6px;align-items:center;margin-bottom:6px;';
    row.innerHTML = `
        <input type="text" name="similares[${idx}][codigo_fabricante]" class="form-control" placeholder="Ex: TM5, W6100, OC259">
        <select name="similares[${idx}][marca_id]" class="form-control">
            <option value="">Selecionar marca...</option>
            @foreach($marcas as $m)<option value="{{ $m->id }}">{{ $m->nome }}</option>@endforeach
        </select>
        <button type="button" class="btn btn--danger btn--icon btn--sm" onclick="this.closest('.similar-row').remove()">
            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M18 6L6 18M6 6l12 12"/></svg>
        </button>`;
    row.querySelector('input').value = codigoFabricante;
    if (marcaId) row.querySelector('select').value = marcaId;
    return row;
}

function adicionarSimilar() {
    const container = document.getElementById('similares-container');
    const idx = container.querySelectorAll('.similar-row').length;
    container.appendChild(_criarLinhaSimiular(idx));
}

function carregarSimilares(similares) {
    const container = document.getElementById('similares-container');
    container.innerHTML = '';
    const lista = Array.isArray(similares) && similares.length > 0 ? similares : [{}];
    lista.forEach((s, idx) => {
        container.appendChild(_criarLinhaSimiular(idx, s.codigo_fabricante ?? '', s.marca_id ?? ''));
    });
}

function calcularMargem() {
    const c = parseFloat(document.getElementById('p-preco-custo')?.value?.replace(',','.')) || 0;
    const v = parseFloat(document.getElementById('p-preco-venda')?.value?.replace(',','.')) || 0;
    if (c > 0 && v > 0) document.getElementById('p-margem').value = ((v-c)/c*100).toFixed(2);
}

function calcularVendaPorMargem() {
    const c  = parseFloat(document.getElementById('p-preco-custo')?.value?.replace(',','.')) || 0;
    const m  = parseFloat(document.getElementById('p-margem')?.value) || 0;
    const el = document.getElementById('p-preco-venda');
    if (c > 0 && m > 0 && !el.value) el.value = (c*(1+m/100)).toFixed(2).replace('.', ',');
}

function abrirAba(abaId) {
    document.querySelectorAll('.modal-aba').forEach(a => a.classList.remove('modal-aba--active'));
    document.querySelectorAll('.aba-conteudo').forEach(c => c.style.display = 'none');
    document.querySelector(`[data-aba="${abaId}"]`)?.classList.add('modal-aba--active');
    document.getElementById(abaId).style.display = 'block';
    document.getElementById('modal-produto-scroll')?.scrollTo(0, 0);
}

document.getElementById('form-produto')?.addEventListener('submit', async function(e) {
    e.preventDefault();

    // Coleta dados do form ANTES de injetar hiddens
    const formData = new FormData(this);

    // Converte vírgula para ponto nos campos monetários
    ['preco_custo','preco_venda','frete','acrescimos','preco_marketplace'].forEach(c => {
        const v = formData.get(c); if (v) formData.set(c, v.replace(',', '.'));
    });

    // Injeta as aplicações diretamente no FormData (não depende de hidden inputs no DOM)
    // Remove quaisquer aplicacoes que vieram do form (evita duplicatas)
    for (const key of [...formData.keys()]) {
        if (key.startsWith('aplicacoes[')) formData.delete(key);
    }
    // Adiciona cada aplicação do ApplicManager
    ApplicManager.todas.forEach((item, idx) => {
        ['marca','modelo','motor','ano_inicial','ano_final'].forEach(campo => {
            formData.append(`aplicacoes[${idx}][${campo}]`, item[campo] ?? '');
        });
    });

    try {
        const res  = await fetch(this.action, { method:'POST', headers:{'X-CSRF-TOKEN':'{{ csrf_token() }}','Accept':'application/json'}, body:formData });
        const data = await res.json();
        if (res.ok) {
            alerta('success', data.mensagem ?? 'Produto salvo!');
            document.getElementById('modal-produto').style.display = 'none';
            setTimeout(() => location.reload(), 1500);
        } else {
            const erros = data.erros ?? data.errors ?? {};
            alerta('error', Object.values(erros).flat().join('\n') || data.mensagem || 'Erro ao salvar.');
        }
    } catch { alerta('error','Erro de conexão.'); }
});

// ── Helpers de modal ─────────────────────────────────────────
function _s2set(id, val) {
    if (typeof $ !== 'undefined' && $.fn.select2) {
        $(id).val(val).trigger('change');
    } else {
        const el = document.querySelector(id);
        if (el) el.value = val ?? '';
    }
}

function _moneyFmt(v) {
    return v ? parseFloat(v).toFixed(2).replace('.', ',') : '';
}

// ── Galeria de fotos ─────────────────────────────────────────
function galeriaAtualizar() {
    const grid    = document.getElementById('galeria-fotos');
    const counter = document.getElementById('galeria-contador');
    const addBtn  = document.getElementById('galeria-add-btn');
    if (!grid) return;
    const total = grid.querySelectorAll('.galeria-thumb').length;
    if (counter) counter.textContent = `${total} / 5`;
    if (addBtn)  addBtn.style.display = total >= 5 ? 'none' : 'inline-flex';
}

function galeriaCarregar(imagens) {
    const grid = document.getElementById('galeria-fotos');
    if (!grid) return;
    grid.innerHTML = '';
    (imagens ?? []).forEach(img => galeriaAdicionarThumb(img.id, img.url));
    galeriaAtualizar();
}

function galeriaAdicionarThumb(id, url) {
    const grid = document.getElementById('galeria-fotos');
    const src  = url.startsWith('http') ? url : '/' + url;
    const div  = document.createElement('div');
    div.className   = 'galeria-thumb';
    div.dataset.id  = id;
    div.innerHTML   = `
        <img src="${src}" alt="foto">
        <button type="button" class="galeria-del" title="Excluir foto" onclick="galeriaExcluir(${id}, this)">
            <svg width="11" height="11" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3"><path d="M18 6L6 18M6 6l12 12"/></svg>
        </button>`;
    grid.appendChild(div);
}

async function galeriaExcluir(id, btn) {
    const thumb = btn.closest('.galeria-thumb');

    // Foto de preview local (ainda não salva) — só remove do DOM
    if (!id) {
        thumb.remove();
        galeriaAtualizar();
        return;
    }

    btn.disabled = true;
    const { ok, data } = await ajax(`/produtos/imagem/${id}`, { method: 'DELETE' });
    if (ok) {
        thumb.remove();
        galeriaAtualizar();
        // Atualiza o mapa global da lista de produtos
        const prodId = parseInt(document.getElementById('form-produto').action.split('/').filter(Boolean).pop());
        if (_prodImagens && prodId && _prodImagens[prodId]) {
            _prodImagens[prodId] = _prodImagens[prodId].filter(u => !u.includes(id));
        }
    } else {
        btn.disabled = false;
        alerta('error', data?.mensagem ?? 'Erro ao excluir foto.');
    }
}

function galeriaPreviewNovas(input) {
    const grid  = document.getElementById('galeria-fotos');
    const atual = grid.querySelectorAll('.galeria-thumb').length;
    const vagas = 5 - atual;
    const arquivos = Array.from(input.files).slice(0, vagas);

    arquivos.forEach(file => {
        const reader = new FileReader();
        reader.onload = e => {
            const div = document.createElement('div');
            div.className = 'galeria-thumb galeria-preview';
            div.innerHTML = `
                <img src="${e.target.result}" alt="preview">
                <button type="button" class="galeria-del" title="Remover" onclick="galeriaExcluir(0, this)">
                    <svg width="11" height="11" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3"><path d="M18 6L6 18M6 6l12 12"/></svg>
                </button>`;
            grid.appendChild(div);
            galeriaAtualizar();
        };
        reader.readAsDataURL(file);
    });

    // Limita arquivos excedentes
    if (input.files.length > vagas) {
        alerta('warning', `Limite de 5 fotos atingido. Apenas ${vagas} foto(s) foram adicionadas.`);
    }
}

function _limparModal() {
    document.getElementById('form-produto').reset();
    _s2set('#p-marca-id',        null);
    _s2set('#p-tabela-preco-id', null);
    _s2set('#p-categorias',      []);
    _s2set('#p-subcategorias',   []);
    ApplicManager.limpar();
    carregarSimilares([]);
    galeriaCarregar([]);
}

function abrirModalProduto() {
    document.getElementById('modal-produto-titulo').textContent = 'Novo Produto';
    document.getElementById('form-produto').action = '{{ route("produtos.store") }}';
    document.getElementById('form-produto-method').value = 'POST';
    _limparModal();
    renderizarCodigoBarras();
    document.getElementById('modal-produto').style.display = 'flex';
    abrirAba('aba-dados');
}

async function editarProduto(id) {
    document.getElementById('modal-produto-titulo').textContent = 'Editar Produto';
    document.getElementById('form-produto').action = `/produtos/${id}`;
    document.getElementById('form-produto-method').value = 'PUT';
    _limparModal();
    document.getElementById('modal-produto').style.display = 'flex';
    abrirAba('aba-dados');

    try {
        const res = await fetch(`/produtos/${id}/dados-modal`, {
            headers: { 'Accept': 'application/json' }
        });

        if (!res.ok) throw new Error(`HTTP ${res.status}`);

        const json = await res.json();
        const p = json.dados ?? json;

        if (!p || !p.titulo) throw new Error('Resposta inválida do servidor');

        // Campos simples
        document.getElementById('p-status').value         = p.status ?? 'ativo';
        document.getElementById('p-titulo').value         = p.titulo ?? '';
        document.getElementById('p-codigo-interno').value = p.codigo_interno ?? '';
        document.getElementById('p-codigo-fab').value     = p.codigo_fabricante ?? '';
        document.getElementById('p-preco-custo').value    = _moneyFmt(p.preco_custo);
        document.getElementById('p-preco-venda').value    = _moneyFmt(p.preco_venda);
        document.getElementById('p-margem').value         = p.margem_lucro ?? '';
        document.getElementById('p-cashback').value       = p.cashback_percentual ?? '';
        document.getElementById('p-frete').value          = _moneyFmt(p.frete);
        document.getElementById('p-acrescimos').value     = _moneyFmt(p.acrescimos);
        document.getElementById('p-estoque-min').value    = p.estoque_minimo ?? '';
        document.getElementById('p-estoque-ideal').value  = p.estoque_ideal ?? '';
        document.getElementById('p-qtd-min-venda').value  = p.qtd_minima_venda ?? 1;
        document.getElementById('p-garantia').value       = p.garantia_dias ?? '';
        document.getElementById('p-prateleira').value     = p.prateleira ?? '';
        document.getElementById('p-observacoes').value    = p.observacoes ?? '';

        // Campos das abas Fiscal, Logística e Marketplace (sem id, usar name)
        const _f = (name, val) => { const el = document.querySelector(`[name="${name}"]`); if (el) el.value = val ?? ''; };
        _f('unidade_medida',      p.unidade_medida);
        _f('ncm',                 p.ncm);
        _f('ean',                 p.ean);
        renderizarCodigoBarras();
        _f('cest',                p.cest);
        _f('origem_mercadoria',   p.origem_mercadoria ?? 0);
        _f('situacao_tributaria', p.situacao_tributaria);
        _f('cfop',                p.cfop);
        _f('ipi',                 p.ipi ?? '');
        _f('pis',                 p.pis ?? '');
        _f('cofins',              p.cofins ?? '');
        _f('cst_pis',             p.cst_pis);
        _f('cst_cofins',          p.cst_cofins);
        _f('info_adicionais_nfe', p.info_adicionais_nfe);
        _f('embalagem_id',        p.embalagem_id ?? '');
        _f('peso_bruto',          p.peso_bruto ?? '');
        _f('peso_liquido',        p.peso_liquido ?? '');
        _f('titulo_marketplace',  p.titulo_marketplace);
        _f('preco_marketplace',   p.preco_marketplace != null ? _moneyFmt(p.preco_marketplace) : '');

        // Campos Select2 — exigem .val().trigger('change')
        _s2set('#p-marca-id',        p.marca_id        ?? null);
        _s2set('#p-tabela-preco-id', p.tabela_preco_id ?? null);
        _s2set('#p-categorias',      p.categorias      ?? []);
        _s2set('#p-subcategorias',   p.subcategorias   ?? []);

        // Similares, aplicações e galeria
        carregarSimilares(p.similares ?? []);
        ApplicManager.carregar(Array.isArray(p.aplicacoes) ? p.aplicacoes : []);
        galeriaCarregar(p.imagens ?? []);

    } catch (err) {
        console.error('[ERParts] Erro ao carregar produto:', err);
        alerta('error', 'Erro ao carregar dados do produto: ' + err.message);
        document.getElementById('modal-produto').style.display = 'none';
    }
}

document.addEventListener('DOMContentLoaded', () => {
    if (typeof $.fn.select2 !== 'undefined') {
        $('#p-marca-id,#p-tabela-preco-id,#p-categorias,#p-subcategorias').select2({language:'pt-BR',width:'100%',dropdownParent:$('#modal-produto')});
    }
    ApplicManager.renderizar();
});

// ── NCM Autocomplete ──────────────────────────────────────────────────────────

let _ncmTimer = null;

function ncmBuscar(valor) {
    clearTimeout(_ncmTimer);
    const dropdown = document.getElementById('p-ncm-dropdown');

    if (!valor || valor.length < 2) {
        dropdown.style.display = 'none';
        return;
    }

    _ncmTimer = setTimeout(async () => {
        try {
            const url = '{{ route("fiscal.nomenclaturas.buscar") }}?q=' + encodeURIComponent(valor) + '&limit=12';
            const res = await fetch(url, { headers: { 'Accept': 'application/json' } });
            if (!res.ok) return;
            const lista = await res.json();

            if (!lista.length) {
                dropdown.style.display = 'none';
                return;
            }

            dropdown.innerHTML = lista.map(n => `
                <div class="ncm-opt"
                     onmousedown="event.preventDefault(); ncmSelecionar(${JSON.stringify(n.codigo)}, ${JSON.stringify(n.descricao)})"
                     style="padding:9px 12px;cursor:pointer;border-bottom:1px solid #f1f5f9;transition:background .1s;"
                     onmouseenter="this.style.background='#f8fafc'" onmouseleave="this.style.background=''">
                    <div style="display:flex;align-items:center;gap:10px;">
                        <span style="font-family:monospace;font-size:.82rem;font-weight:700;color:#1e40af;white-space:nowrap;">${n.codigo}</span>
                        <span style="font-size:.8rem;color:#374151;flex:1;line-height:1.3;">${n.descricao}</span>
                        ${n.categoria ? `<span style="font-size:.68rem;background:#f1f5f9;color:#64748b;padding:1px 7px;border-radius:10px;white-space:nowrap;">${n.categoria}</span>` : ''}
                    </div>
                </div>
            `).join('');

            dropdown.style.display = 'block';
        } catch { /* silencioso */ }
    }, 280);
}

function ncmSelecionar(codigo, descricao) {
    const input    = document.getElementById('p-ncm');
    input.value    = codigo;
    input.title    = descricao;
    input.setAttribute('data-ncm-descricao', descricao);
    document.getElementById('p-ncm-dropdown').style.display = 'none';
}

// Fecha dropdown ao clicar fora
document.addEventListener('click', function(e) {
    if (!e.target.closest('#p-ncm') && !e.target.closest('#p-ncm-dropdown')) {
        const dd = document.getElementById('p-ncm-dropdown');
        if (dd) dd.style.display = 'none';
    }
});

// ── Código de Barras (EAN/GTIN) ──────────────────────────────────────────────
function renderizarCodigoBarras() {
    const ean     = (document.getElementById('p-ean')?.value ?? '').trim();
    const wrapper = document.getElementById('barcode-wrapper');
    const svg     = document.getElementById('barcode-svg');

    if (!ean || typeof JsBarcode === 'undefined') {
        wrapper.style.display = 'none';
        return;
    }

    try {
        JsBarcode(svg, ean, {
            format       : ean.length <= 8 ? 'EAN8' : 'EAN13',
            width        : 1.5,
            height       : 40,
            displayValue : true,
            fontSize     : 11,
            margin       : 4,
            background   : '#f9fafb',
        });
        wrapper.style.display = 'flex';
    } catch (e) {
        wrapper.style.display = 'none';
    }
}
</script>
@endPushOnce
