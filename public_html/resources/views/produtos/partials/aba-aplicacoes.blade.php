{{-- resources/views/produtos/partials/aba-aplicacoes.blade.php --}}
{{-- Incluído dentro do modal-form.blade.php na aba "Aplicações" --}}

<div id="aba-aplicacoes" class="aba-conteudo" style="display:none;">

    {{-- Cabeçalho + botões de ação --}}
    <div style="display:flex;align-items:flex-start;justify-content:space-between;gap:16px;margin-bottom:6px;flex-wrap:wrap;">
        <div>
            <h4 style="font-size:.9rem;font-weight:600;margin-bottom:3px;">Aplicações Compatíveis</h4>
            <p style="font-size:.78rem;color:#9ca3af;">
                Informe os veículos em que este produto pode ser utilizado.<br>
                <a href="#" onclick="baixarCsvExemplo(event)"
                   style="color:#e63946;text-decoration:underline;font-size:.75rem;">
                    ⬇ Baixar modelo CSV para importação
                </a>
            </p>
        </div>
        <div style="display:flex;gap:6px;flex-wrap:wrap;align-items:center;">
            <button type="button" class="btn btn--secondary btn--sm" onclick="adicionarAplicacao()" title="Adicionar nova linha no topo">
                <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><path d="M12 5v14M5 12h14"/></svg>
                Adicionar
            </button>
            <button type="button" class="btn btn--secondary btn--sm" onclick="abrirSincronizar()" title="Sincronizar aplicações de outro produto">
                <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M23 4v6h-6"/><path d="M1 20v-6h6"/><path d="M3.51 9a9 9 0 0114.85-3.36L23 10M1 14l4.64 4.36A9 9 0 0020.49 15"/></svg>
                Sincronizar
            </button>
            <label class="btn btn--secondary btn--sm" style="cursor:pointer;margin:0;" title="Importar CSV">
                <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 15v4a2 2 0 01-2 2H5a2 2 0 01-2-2v-4"/><polyline points="17 8 12 3 7 8"/><line x1="12" y1="3" x2="12" y2="15"/></svg>
                Importar CSV
                <input type="file" id="importar-csv-input" accept=".csv" style="display:none;" onchange="importarCsv(this)">
            </label>
            <button type="button" class="btn btn--secondary btn--sm" onclick="exportarAplicacoes()" title="Exportar lista para Excel/CSV">
                <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 15v4a2 2 0 01-2 2H5a2 2 0 01-2-2v-4"/><polyline points="7 10 12 15 17 10"/><line x1="12" y1="15" x2="12" y2="3"/></svg>
                Exportar
            </button>
        </div>
    </div>

    {{-- Cabeçalho das colunas --}}
    <div style="display:grid;grid-template-columns:1fr 1fr 1fr 80px 80px 36px;gap:6px;margin-bottom:4px;padding:0 2px;">
        <span style="font-size:.7rem;color:#9ca3af;font-weight:600;text-transform:uppercase;letter-spacing:.05em;">MARCA</span>
        <span style="font-size:.7rem;color:#9ca3af;font-weight:600;text-transform:uppercase;letter-spacing:.05em;">MODELO</span>
        <span style="font-size:.7rem;color:#9ca3af;font-weight:600;text-transform:uppercase;letter-spacing:.05em;">MOTOR</span>
        <span style="font-size:.7rem;color:#9ca3af;font-weight:600;text-transform:uppercase;letter-spacing:.05em;">DE</span>
        <span style="font-size:.7rem;color:#9ca3af;font-weight:600;text-transform:uppercase;letter-spacing:.05em;">ATÉ</span>
        <span></span>
    </div>

    {{-- Container de linhas (novo item sempre no topo) --}}
    <div id="aplicacoes-container" style="min-height:60px;">
        {{-- Linhas injetadas dinamicamente via JS --}}
    </div>

    {{-- Paginação da lista --}}
    <div id="aplic-paginacao" style="display:none;border-top:1px solid #f1f5f9;padding-top:10px;margin-top:8px;display:flex;align-items:center;justify-content:space-between;gap:8px;flex-wrap:wrap;">
        <span id="aplic-info" style="font-size:.78rem;color:#9ca3af;"></span>
        <div id="aplic-btns-pag" style="display:flex;gap:4px;"></div>
    </div>

    {{-- Contador --}}
    <div style="margin-top:8px;">
        <span id="aplic-contador" style="font-size:.75rem;color:#9ca3af;"></span>
    </div>

</div>


{{-- ─────────────────────────────────────────────────────────
     Modal Sincronizar Aplicações
     ───────────────────────────────────────────────────────── --}}
<div id="modal-sincronizar"
     style="display:none;position:fixed;inset:0;background:rgba(0,0,0,.6);z-index:1100;align-items:center;justify-content:center;">
    <div style="background:#fff;border-radius:16px;width:480px;max-width:94vw;padding:28px;box-shadow:0 24px 64px rgba(0,0,0,.25);">
        <h3 style="font-size:1rem;font-weight:600;margin-bottom:6px;">Sincronizar Aplicações</h3>
        <p style="font-size:.82rem;color:#6b7280;margin-bottom:20px;">
            Selecione o produto de origem. As aplicações dele serão copiadas para este produto,
            ignorando duplicatas.
        </p>

        <div class="form-group" style="margin-bottom:20px;">
            <label class="form-label required">Produto de origem</label>
            <select id="sync-produto-origem" class="form-control" style="width:100%;">
                <option value="">Buscar produto pelo nome ou código...</option>
            </select>
            <span id="sync-preview" style="font-size:.75rem;color:#9ca3af;margin-top:4px;display:block;"></span>
        </div>

        <div style="display:flex;gap:8px;justify-content:flex-end;">
            <button class="btn btn--secondary" onclick="fecharSincronizar()">Cancelar</button>
            <button class="btn btn--primary" onclick="executarSincronizar()">
                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M23 4v6h-6"/><path d="M1 20v-6h6"/></svg>
                Sincronizar
            </button>
        </div>
    </div>
</div>


@pushOnce('scripts')
<script>
// ══════════════════════════════════════════════════════════════
// GERENCIADOR DE APLICAÇÕES
// ══════════════════════════════════════════════════════════════

const ApplicManager = {
    todas:   [],      // array de { marca, modelo, motor, ano_inicial, ano_final, _id }
    pag:     1,
    porPag:  20,

    // ── Gera um ID interno único ──────────────────────────────
    novoId() { return '_' + Math.random().toString(36).slice(2, 9); },

    // ── Adiciona linha no TOPO ────────────────────────────────
    adicionar(dados = {}) {
        const item = {
            _id:        this.novoId(),
            marca:      dados.marca       ?? '',
            modelo:     dados.modelo      ?? '',
            motor:      dados.motor       ?? '',
            ano_inicial:dados.ano_inicial ?? '',
            ano_final:  dados.ano_final   ?? '',
        };
        this.todas.unshift(item);   // TOPO
        this.pag = 1;               // volta pra primeira página
        this.renderizar();
        // Foca no primeiro input da linha recém adicionada
        setTimeout(() => {
            const primeiroInput = document.querySelector(`[data-aplic-id="${item._id}"] input`);
            primeiroInput?.focus();
        }, 50);
    },

    // ── Remove linha por _id ──────────────────────────────────
    remover(id) {
        this.todas = this.todas.filter(a => a._id !== id);
        if (this.paginaAtual() > this.totalPaginas()) this.pag = Math.max(1, this.totalPaginas());
        this.renderizar();
    },

    // ── Atualiza campo de uma linha ───────────────────────────
    atualizar(id, campo, valor) {
        const item = this.todas.find(a => a._id === id);
        if (item) item[campo] = valor;
    },

    totalPaginas() { return Math.max(1, Math.ceil(this.todas.length / this.porPag)); },
    paginaAtual()  { return Math.min(this.pag, this.totalPaginas()); },
    itensPagina()  {
        const p = this.paginaAtual();
        return this.todas.slice((p - 1) * this.porPag, p * this.porPag);
    },

    // ── Verifica duplicata ────────────────────────────────────
    isDuplicata(nova) {
        return this.todas.some(a =>
            a._id !== nova._id &&
            a.marca?.trim().toLowerCase()       === nova.marca?.trim().toLowerCase() &&
            a.modelo?.trim().toLowerCase()      === nova.modelo?.trim().toLowerCase() &&
            a.motor?.trim().toLowerCase()       === nova.motor?.trim().toLowerCase() &&
            String(a.ano_inicial).trim()         === String(nova.ano_inicial).trim() &&
            String(a.ano_final).trim()           === String(nova.ano_final).trim()
        );
    },

    // ── Renderiza a página atual ──────────────────────────────
    renderizar() {
        const container = document.getElementById('aplicacoes-container');
        const items     = this.itensPagina();
        container.innerHTML = '';

        if (items.length === 0 && this.todas.length === 0) {
            container.innerHTML = `<div style="text-align:center;padding:24px;color:#d1d5db;font-size:.83rem;">
                Nenhuma aplicação cadastrada. Clique em <strong>Adicionar</strong> para começar.
            </div>`;
        }

        items.forEach(item => {
            const row = document.createElement('div');
            row.dataset.aplicId = item._id;
            row.style.cssText = 'display:grid;grid-template-columns:1fr 1fr 1fr 80px 80px 36px;gap:6px;margin-bottom:6px;align-items:center;';
            row.innerHTML = `
                <input type="text"   class="form-control" placeholder="Toyota" value="${this._esc(item.marca)}"
                       oninput="ApplicManager.atualizar('${item._id}','marca',this.value)">
                <input type="text"   class="form-control" placeholder="Corolla" value="${this._esc(item.modelo)}"
                       oninput="ApplicManager.atualizar('${item._id}','modelo',this.value)">
                <input type="text"   class="form-control" placeholder="2.0" value="${this._esc(item.motor)}"
                       oninput="ApplicManager.atualizar('${item._id}','motor',this.value)">
                <input type="number" class="form-control" placeholder="2018" value="${item.ano_inicial}"
                       min="1900" max="2099"
                       oninput="ApplicManager.atualizar('${item._id}','ano_inicial',this.value)">
                <input type="number" class="form-control" placeholder="2024" value="${item.ano_final}"
                       min="1900" max="2099"
                       oninput="ApplicManager.atualizar('${item._id}','ano_final',this.value)">
                <button type="button" class="btn btn--danger btn--icon btn--sm"
                        onclick="ApplicManager.remover('${item._id}')" title="Remover">
                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <path d="M18 6L6 18M6 6l12 12"/>
                    </svg>
                </button>`;
            container.appendChild(row);
        });

        this._renderizarPaginacao();
        this._atualizarContador();
        this._sincronizarHiddens();
    },

    _esc(v) { return (v ?? '').replace(/"/g, '&quot;'); },

    _renderizarPaginacao() {
        const total = this.totalPaginas();
        const atual = this.paginaAtual();
        const pag   = document.getElementById('aplic-paginacao');
        const info  = document.getElementById('aplic-info');
        const btns  = document.getElementById('aplic-btns-pag');

        if (this.todas.length <= this.porPag) {
            pag.style.display = 'none';
            return;
        }

        pag.style.display = 'flex';
        const inicio = (atual - 1) * this.porPag + 1;
        const fim    = Math.min(atual * this.porPag, this.todas.length);
        info.textContent = `Exibindo ${inicio}–${fim} de ${this.todas.length}`;

        btns.innerHTML = '';
        const btnStyle = (ativo) => `padding:4px 10px;border-radius:6px;font-size:.78rem;cursor:pointer;border:1px solid ${ativo ? '#e63946' : '#e5e7eb'};background:${ativo ? '#e63946' : '#fff'};color:${ativo ? '#fff' : '#374151'};font-family:inherit;`;

        // Anterior
        const prev = document.createElement('button');
        prev.type = 'button'; prev.textContent = '‹';
        prev.style.cssText = btnStyle(false) + (atual === 1 ? 'opacity:.4;cursor:default;' : '');
        prev.onclick = () => { if (atual > 1) { this.pag--; this.renderizar(); } };
        btns.appendChild(prev);

        // Páginas
        const inicio_p = Math.max(1, atual - 2);
        const fim_p    = Math.min(total, atual + 2);
        for (let p = inicio_p; p <= fim_p; p++) {
            const b = document.createElement('button');
            b.type = 'button'; b.textContent = p;
            b.style.cssText = btnStyle(p === atual);
            b.onclick = ((pg) => () => { this.pag = pg; this.renderizar(); })(p);
            btns.appendChild(b);
        }

        // Próximo
        const next = document.createElement('button');
        next.type = 'button'; next.textContent = '›';
        next.style.cssText = btnStyle(false) + (atual === total ? 'opacity:.4;cursor:default;' : '');
        next.onclick = () => { if (atual < total) { this.pag++; this.renderizar(); } };
        btns.appendChild(next);
    },

    _atualizarContador() {
        const el = document.getElementById('aplic-contador');
        if (el) el.textContent = this.todas.length > 0
            ? `${this.todas.length} aplicação(ões) cadastrada(s)`
            : '';
    },

    // ── Sincroniza com inputs hidden no form ──────────────────
    // Remove hiddens antigos e recria com os dados atuais
    _sincronizarHiddens() {
        // Remove hiddens anteriores
        document.querySelectorAll('input[name^="aplicacoes["]').forEach(el => el.remove());

        const form = document.getElementById('form-produto');
        if (!form) return;

        this.todas.forEach((item, idx) => {
            ['marca', 'modelo', 'motor', 'ano_inicial', 'ano_final'].forEach(campo => {
                const h = document.createElement('input');
                h.type  = 'hidden';
                h.name  = `aplicacoes[${idx}][${campo}]`;
                h.value = item[campo] ?? '';
                form.appendChild(h);
            });
        });
    },

    // ── Carrega dados existentes (ao editar produto) ──────────
    carregar(aplicacoes = []) {
        this.todas = aplicacoes.map(a => ({
            _id:        this.novoId(),
            marca:      a.marca       ?? '',
            modelo:     a.modelo      ?? '',
            motor:      a.motor       ?? '',
            ano_inicial:a.ano_inicial ?? '',
            ano_final:  a.ano_final   ?? '',
        }));
        this.pag = 1;
        this.renderizar();
    },

    // ── Limpa tudo ────────────────────────────────────────────
    limpar() { this.todas = []; this.pag = 1; this.renderizar(); },
};

// Inicializa ao carregar a página
document.addEventListener('DOMContentLoaded', () => ApplicManager.renderizar());


// ── Função global chamada pelo botão Adicionar ────────────────
function adicionarAplicacao() { ApplicManager.adicionar(); }


// ══════════════════════════════════════════════════════════════
// EXPORTAR APLICAÇÕES (CSV / download direto)
// ══════════════════════════════════════════════════════════════
function exportarAplicacoes() {
    if (ApplicManager.todas.length === 0) {
        alerta('warning', 'Nenhuma aplicação para exportar.');
        return;
    }

    const titulo  = document.getElementById('p-titulo')?.value || 'produto';
    const linhas  = [['marca', 'modelo', 'motor', 'ano_inicial', 'ano_final']];

    ApplicManager.todas.forEach(a => {
        linhas.push([
            a.marca       ?? '',
            a.modelo      ?? '',
            a.motor       ?? '',
            a.ano_inicial ?? '',
            a.ano_final   ?? '',
        ]);
    });

    const csv  = linhas.map(l => l.map(v => `"${String(v).replace(/"/g, '""')}"`).join(',')).join('\n');
    const blob = new Blob(['\uFEFF' + csv], { type: 'text/csv;charset=utf-8;' });
    const url  = URL.createObjectURL(blob);
    const a    = document.createElement('a');
    a.href     = url;
    a.download = `aplicacoes_${titulo.replace(/\s+/g,'_').toLowerCase()}.csv`;
    a.click();
    URL.revokeObjectURL(url);
}


// ══════════════════════════════════════════════════════════════
// BAIXAR CSV EXEMPLO
// ══════════════════════════════════════════════════════════════
function baixarCsvExemplo(e) {
    e.preventDefault();
    const exemplo = [
        ['marca', 'modelo', 'motor', 'ano_inicial', 'ano_final'],
        ['Toyota', 'Corolla', '2.0', '2015', '2023'],
        ['Honda', 'Civic', '1.5T', '2017', '2024'],
        ['Volkswagen', 'Jetta', '1.4T', '2016', '2022'],
        ['Ford', 'Focus', '2.0', '2013', '2019'],
    ];
    const csv  = exemplo.map(l => l.map(v => `"${v}"`).join(',')).join('\n');
    const blob = new Blob(['\uFEFF' + csv], { type: 'text/csv;charset=utf-8;' });
    const url  = URL.createObjectURL(blob);
    const a    = document.createElement('a');
    a.href     = url;
    a.download = 'modelo_aplicacoes_erparts.csv';
    a.click();
    URL.revokeObjectURL(url);
}


// ══════════════════════════════════════════════════════════════
// IMPORTAR CSV
// ══════════════════════════════════════════════════════════════
function importarCsv(input) {
    const file = input.files[0];
    if (!file) return;
    input.value = ''; // reseta para permitir reimportar o mesmo arquivo

    const reader = new FileReader();
    reader.onload = (e) => {
        const texto = e.target.result;
        // Remove BOM se houver
        const limpo = texto.replace(/^\uFEFF/, '').trim();
        const linhas = limpo.split(/\r?\n/).filter(l => l.trim());

        if (linhas.length < 2) {
            alerta('error', 'Arquivo CSV vazio ou inválido.');
            return;
        }

        // Detecta separador (vírgula ou ponto-e-vírgula)
        const separador = linhas[0].includes(';') ? ';' : ',';

        const parseLinha = (linha) => {
            const resultado = [];
            let campo = '';
            let dentroAspas = false;
            for (let i = 0; i < linha.length; i++) {
                const c = linha[i];
                if (c === '"') {
                    if (dentroAspas && linha[i+1] === '"') { campo += '"'; i++; }
                    else dentroAspas = !dentroAspas;
                } else if (c === separador && !dentroAspas) {
                    resultado.push(campo.trim()); campo = '';
                } else {
                    campo += c;
                }
            }
            resultado.push(campo.trim());
            return resultado;
        };

        const cabecalho = parseLinha(linhas[0]).map(c => c.toLowerCase().trim());
        const idxMarca  = cabecalho.indexOf('marca');
        const idxModelo = cabecalho.indexOf('modelo');
        const idxMotor  = cabecalho.indexOf('motor');
        const idxAnoIni = cabecalho.indexOf('ano_inicial');
        const idxAnoFim = cabecalho.indexOf('ano_final');

        if ([idxMarca, idxModelo, idxMotor, idxAnoIni, idxAnoFim].some(i => i === -1)) {
            alerta('error', 'O CSV deve ter as colunas: marca, modelo, motor, ano_inicial, ano_final');
            return;
        }

        let importadas = 0;
        let duplicadas = 0;

        for (let i = 1; i < linhas.length; i++) {
            const cols = parseLinha(linhas[i]);
            if (cols.length < 2) continue;

            const nova = {
                marca:       cols[idxMarca]  ?? '',
                modelo:      cols[idxModelo] ?? '',
                motor:       cols[idxMotor]  ?? '',
                ano_inicial: cols[idxAnoIni] ?? '',
                ano_final:   cols[idxAnoFim] ?? '',
            };

            // Ignora linhas completamente vazias
            if (!nova.marca && !nova.modelo) continue;

            // Verifica duplicata antes de adicionar
            if (ApplicManager.isDuplicata({ ...nova, _id: '__check__' })) {
                duplicadas++;
                continue;
            }

            ApplicManager.todas.push({ ...nova, _id: ApplicManager.novoId() });
            importadas++;
        }

        ApplicManager.pag = 1;
        ApplicManager.renderizar();

        let msg = `${importadas} aplicação(ões) importada(s) com sucesso!`;
        if (duplicadas > 0) msg += ` ${duplicadas} duplicata(s) ignorada(s).`;
        alerta('success', msg);
    };

    reader.readAsText(file, 'UTF-8');
}


// ══════════════════════════════════════════════════════════════
// SINCRONIZAR APLICAÇÕES DE OUTRO PRODUTO
// ══════════════════════════════════════════════════════════════
function abrirSincronizar() {
    document.getElementById('modal-sincronizar').style.display = 'flex';
    document.getElementById('sync-preview').textContent = '';

    // Inicializa Select2 no modal de sincronizar
    if (typeof $.fn.select2 !== 'undefined') {
        $('#sync-produto-origem').select2({
            language: 'pt-BR',
            width: '100%',
            dropdownParent: $('#modal-sincronizar'),
            ajax: {
                url: '/produtos/buscar',
                dataType: 'json',
                delay: 300,
                data: params => ({ q: params.term }),
                processResults: data => ({ results: data.results }),
                cache: true,
            },
            minimumInputLength: 2,
            placeholder: 'Digite o nome ou código do produto...',
        }).on('select2:select', async function(e) {
            const id = e.params.data.id;
            // Busca contagem de aplicações do produto selecionado
            try {
                const res  = await fetch(`/produtos/${id}`, { headers: { 'Accept': 'application/json' } });
                const data = await res.json();
                const apls = data.dados?.aplicacoes ?? [];
                document.getElementById('sync-preview').textContent =
                    `Este produto tem ${apls.length} aplicação(ões) cadastrada(s).`;
            } catch (e) {
                document.getElementById('sync-preview').textContent = '';
            }
        });
    }
}

function fecharSincronizar() {
    document.getElementById('modal-sincronizar').style.display = 'none';
    if (typeof $.fn.select2 !== 'undefined') {
        $('#sync-produto-origem').val(null).trigger('change');
    }
}

async function executarSincronizar() {
    const id = document.getElementById('sync-produto-origem').value;
    if (!id) { alerta('warning', 'Selecione um produto de origem.'); return; }

    try {
        const res  = await fetch(`/produtos/${id}`, { headers: { 'Accept': 'application/json' } });
        const data = await res.json();
        const apls = data.dados?.aplicacoes ?? [];

        if (apls.length === 0) {
            alerta('warning', 'O produto selecionado não tem aplicações cadastradas.');
            return;
        }

        let importadas = 0;
        let duplicadas = 0;

        apls.forEach(a => {
            const nova = {
                marca:       a.marca        ?? '',
                modelo:      a.modelo       ?? '',
                motor:       a.motor        ?? '',
                ano_inicial: a.ano_inicial  ?? '',
                ano_final:   a.ano_final    ?? '',
            };

            if (ApplicManager.isDuplicata({ ...nova, _id: '__sync__' })) {
                duplicadas++;
            } else {
                ApplicManager.todas.push({ ...nova, _id: ApplicManager.novoId() });
                importadas++;
            }
        });

        ApplicManager.pag = 1;
        ApplicManager.renderizar();
        fecharSincronizar();

        let msg = `${importadas} aplicação(ões) sincronizada(s)!`;
        if (duplicadas > 0) msg += ` ${duplicadas} duplicata(s) ignorada(s).`;
        alerta('success', msg);

    } catch (err) {
        alerta('error', 'Erro ao buscar aplicações do produto de origem.');
    }
}


// O carregamento das aplicações é feito diretamente pelo editarProduto()
// no modal-form.blade.php via /dados-modal. Não duplicar aqui.
</script>
@endPushOnce
