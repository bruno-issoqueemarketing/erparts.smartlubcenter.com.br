@extends('layouts.app')
@section('title', 'Importar Produtos')

@pushOnce('styles')
<style>
.imp-zone{border:2px dashed #e5e7eb;border-radius:16px;padding:48px 24px;text-align:center;transition:all .2s;cursor:pointer;background:#fafafa;}
.imp-zone:hover,.imp-zone.drag-over{border-color:#e63946;background:#fff5f5;}
.imp-zone.has-file{border-color:#10b981;background:#f0fdf4;border-style:solid;}
.step-badge{width:32px;height:32px;border-radius:50%;background:#e63946;color:#fff;font-size:.82rem;font-weight:700;display:inline-flex;align-items:center;justify-content:center;flex-shrink:0;}
.step-badge.done{background:#10b981;}
.result-card{background:#fff;border:1px solid #e5e7eb;border-radius:12px;overflow:hidden;margin-bottom:12px;}
.result-card__header{padding:12px 16px;display:flex;align-items:center;gap:10px;cursor:pointer;}
.result-card__body{padding:0 16px 14px;display:none;}
.result-card__body.open{display:block;}
.diff-table{width:100%;border-collapse:collapse;font-size:.8rem;}
.diff-table th{background:#f9fafb;padding:6px 10px;text-align:left;font-weight:600;color:#6b7280;border-bottom:1px solid #e5e7eb;}
.diff-table td{padding:6px 10px;border-bottom:1px solid #f1f5f9;vertical-align:top;}
.diff-table tr:last-child td{border-bottom:none;}
.badge-novo{background:#dcfce7;color:#166534;padding:2px 8px;border-radius:6px;font-size:.7rem;font-weight:600;}
.badge-atualizar{background:#fef9c3;color:#854d0e;padding:2px 8px;border-radius:6px;font-size:.7rem;font-weight:600;}
.badge-erro{background:#fee2e2;color:#991b1b;padding:2px 8px;border-radius:6px;font-size:.7rem;font-weight:600;}
.progress-bar{height:6px;border-radius:3px;background:#e5e7eb;overflow:hidden;}
.progress-fill{height:100%;background:#e63946;border-radius:3px;transition:width .4s;}
</style>
@endPushOnce

@section('content')

<div class="page-header">
    <div>
        <h1 class="page-title">Importar Produtos</h1>
        <p class="page-subtitle">Cadastre ou atualize produtos em massa via planilha Excel ou CSV</p>
    </div>
    <a href="{{ route('produtos.index') }}" class="btn btn--secondary">
        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M19 12H5M12 5l-7 7 7 7"/></svg>
        Voltar
    </a>
</div>

<div style="display:grid;grid-template-columns:1fr 320px;gap:20px;align-items:start;">

    {{-- Coluna principal --}}
    <div>

        {{-- Passo 1: Download do modelo --}}
        <div class="result-card" style="margin-bottom:16px;">
            <div style="padding:18px 20px;">
                <div style="display:flex;align-items:center;gap:14px;margin-bottom:16px;">
                    <span class="step-badge" id="badge-passo1">1</span>
                    <div>
                        <h3 style="font-size:.95rem;font-weight:600;">Baixe o modelo de planilha</h3>
                        <p style="font-size:.78rem;color:#9ca3af;margin-top:2px;">Preencha com os dados dos produtos e salve o arquivo</p>
                    </div>
                </div>
                <a href="{{ route('produtos.importar.modelo') }}" class="btn btn--secondary" style="gap:8px;">
                    <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 15v4a2 2 0 01-2 2H5a2 2 0 01-2-2v-4"/><polyline points="7 10 12 15 17 10"/><line x1="12" y1="15" x2="12" y2="3"/></svg>
                    Baixar Modelo Excel (.xlsx)
                </a>
            </div>
        </div>

        {{-- Passo 2: Upload --}}
        <div class="result-card" style="margin-bottom:16px;">
            <div style="padding:18px 20px;">
                <div style="display:flex;align-items:center;gap:14px;margin-bottom:16px;">
                    <span class="step-badge" id="badge-passo2">2</span>
                    <div>
                        <h3 style="font-size:.95rem;font-weight:600;">Faça o upload da planilha preenchida</h3>
                        <p style="font-size:.78rem;color:#9ca3af;margin-top:2px;">Formatos aceitos: .xlsx, .xls, .csv — máximo 20 MB</p>
                    </div>
                </div>

                <div class="imp-zone" id="drop-zone" onclick="document.getElementById('arquivo-input').click()">
                    <svg width="40" height="40" viewBox="0 0 24 24" fill="none" stroke="#d1d5db" stroke-width="1.5" style="margin:0 auto 12px;display:block;">
                        <path d="M21 15v4a2 2 0 01-2 2H5a2 2 0 01-2-2v-4"/>
                        <polyline points="17 8 12 3 7 8"/>
                        <line x1="12" y1="3" x2="12" y2="15"/>
                    </svg>
                    <p id="drop-text" style="font-size:.9rem;font-weight:500;color:#6b7280;">Arraste a planilha aqui ou clique para selecionar</p>
                    <p style="font-size:.75rem;color:#9ca3af;margin-top:4px;">.xlsx · .xls · .csv</p>
                </div>
                <input type="file" id="arquivo-input" accept=".xlsx,.xls,.csv" style="display:none;" onchange="selecionarArquivo(this)">

                <div id="progresso-upload" style="display:none;margin-top:16px;">
                    <div class="progress-bar"><div class="progress-fill" id="barra-progresso" style="width:0%"></div></div>
                    <p style="font-size:.78rem;color:#6b7280;margin-top:6px;text-align:center;" id="status-upload">Analisando planilha...</p>
                </div>
            </div>
        </div>

        {{-- Passo 3: Preview e confirmação --}}
        <div id="area-preview" style="display:none;">
            <div style="display:flex;align-items:center;gap:14px;margin-bottom:16px;">
                <span class="step-badge" id="badge-passo3">3</span>
                <div>
                    <h3 style="font-size:.95rem;font-weight:600;">Revise e confirme a importação</h3>
                    <p style="font-size:.78rem;color:#9ca3af;margin-top:2px;">Verifique os dados antes de salvar no sistema</p>
                </div>
            </div>

            {{-- Resumo --}}
            <div style="display:grid;grid-template-columns:repeat(4,1fr);gap:12px;margin-bottom:16px;" id="resumo-cards">
            </div>

            {{-- Novos produtos --}}
            <div id="secao-novos" style="display:none;margin-bottom:12px;">
                <div class="result-card">
                    <div class="result-card__header" onclick="toggleSecao('novos')">
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="#10b981" stroke-width="2"><circle cx="12" cy="12" r="10"/><path d="M12 8v4m0 4h.01"/></svg>
                        <span style="font-size:.88rem;font-weight:600;flex:1;" id="titulo-novos">Novos produtos</span>
                        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="#9ca3af" stroke-width="2" id="chevron-novos"><polyline points="6 9 12 15 18 9"/></svg>
                    </div>
                    <div class="result-card__body" id="body-novos">
                        <table class="diff-table">
                            <thead><tr><th>Linha</th><th>Cód. Fabricante</th><th>Título</th><th>Marca</th><th>Custo</th><th>Venda</th></tr></thead>
                            <tbody id="tbody-novos"></tbody>
                        </table>
                    </div>
                </div>
            </div>

            {{-- Divergências --}}
            <div id="secao-divergentes" style="display:none;margin-bottom:12px;">
                <div class="result-card">
                    <div class="result-card__header" onclick="toggleSecao('divergentes')">
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="#f59e0b" stroke-width="2"><path d="M10.29 3.86L1.82 18a2 2 0 001.71 3h16.94a2 2 0 001.71-3L13.71 3.86a2 2 0 00-3.42 0z"/><line x1="12" y1="9" x2="12" y2="13"/><line x1="12" y1="17" x2="12.01" y2="17"/></svg>
                        <span style="font-size:.88rem;font-weight:600;flex:1;" id="titulo-divergentes">Produtos existentes com divergências</span>
                        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="#9ca3af" stroke-width="2" id="chevron-divergentes"><polyline points="6 9 12 15 18 9"/></svg>
                    </div>
                    <div class="result-card__body" id="body-divergentes"></div>
                </div>

                <div style="background:#fffbeb;border:1px solid #fcd34d;border-radius:10px;padding:14px 16px;margin-top:10px;display:flex;align-items:flex-start;gap:10px;">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="#d97706" stroke-width="2" style="flex-shrink:0;margin-top:1px;"><path d="M10.29 3.86L1.82 18a2 2 0 001.71 3h16.94a2 2 0 001.71-3L13.71 3.86a2 2 0 00-3.42 0z"/><line x1="12" y1="9" x2="12" y2="13"/><line x1="12" y1="17" x2="12.01" y2="17"/></svg>
                    <div style="flex:1;">
                        <p style="font-size:.83rem;font-weight:600;color:#92400e;margin-bottom:4px;">Atualizar produtos existentes?</p>
                        <p style="font-size:.77rem;color:#a16207;margin-bottom:10px;">Os produtos acima já existem no sistema com dados diferentes. Deseja sobrescrever com os dados da planilha?</p>
                        <label style="display:flex;align-items:center;gap:8px;cursor:pointer;">
                            <input type="checkbox" id="chk-atualizar" style="accent-color:#e63946;width:15px;height:15px;">
                            <span style="font-size:.83rem;font-weight:500;color:#92400e;">Sim, atualizar os dados divergentes</span>
                        </label>
                    </div>
                </div>
            </div>

            {{-- Erros --}}
            <div id="secao-erros" style="display:none;margin-bottom:12px;">
                <div class="result-card" style="border-color:#fca5a5;">
                    <div class="result-card__header" onclick="toggleSecao('erros')">
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="#ef4444" stroke-width="2"><circle cx="12" cy="12" r="10"/><line x1="15" y1="9" x2="9" y2="15"/><line x1="9" y1="9" x2="15" y2="15"/></svg>
                        <span style="font-size:.88rem;font-weight:600;flex:1;color:#dc2626;" id="titulo-erros">Linhas com erro (serão ignoradas)</span>
                        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="#9ca3af" stroke-width="2" id="chevron-erros"><polyline points="6 9 12 15 18 9"/></svg>
                    </div>
                    <div class="result-card__body" id="body-erros"></div>
                </div>
            </div>

            {{-- Botão confirmar --}}
            <div style="display:flex;justify-content:flex-end;gap:10px;margin-top:16px;">
                <button class="btn btn--secondary" onclick="resetarImportacao()">Cancelar</button>
                <button class="btn btn--primary" id="btn-importar" onclick="confirmarImportacao()">
                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><polyline points="20 6 9 17 4 12"/></svg>
                    Confirmar Importação
                </button>
            </div>
        </div>

    </div>

    {{-- Sidebar de ajuda --}}
    <div style="position:sticky;top:16px;">
        <div style="background:#fff;border:1px solid #e5e7eb;border-radius:14px;overflow:hidden;">
            <div style="background:#e63946;padding:14px 16px;">
                <h3 style="font-size:.88rem;font-weight:600;color:#fff;">Instruções de preenchimento</h3>
            </div>
            <div style="padding:16px;font-size:.78rem;color:#6b7280;line-height:1.7;">
                <p style="font-weight:600;color:#374151;margin-bottom:6px;">Campos obrigatórios *</p>
                <p>• <strong>Código Fabricante</strong> — identifica o produto. Se já existir, o sistema detecta divergências.</p>
                <p>• <strong>Título</strong> — nome do produto.</p>

                <p style="font-weight:600;color:#374151;margin:12px 0 6px;">Similares</p>
                <p>Separe com <code style="background:#f3f4f6;padding:1px 4px;border-radius:4px;">|</code> (pipe)</p>
                <p style="font-family:monospace;font-size:.73rem;background:#f9fafb;padding:4px 8px;border-radius:6px;margin-top:4px;">FAB-001|FAB-002|FAB-003</p>

                <p style="font-weight:600;color:#374151;margin:12px 0 6px;">Aplicações</p>
                <p>Formato: <code style="background:#f3f4f6;padding:1px 4px;border-radius:4px;">MARCA/MODELO/MOTOR/ANOINI-ANOFIM</code></p>
                <p style="font-family:monospace;font-size:.73rem;background:#f9fafb;padding:4px 8px;border-radius:6px;margin-top:4px;word-break:break-all;">FIAT/UNO/1.0/2005-2014|VW/GOL/1.6/2010-2020</p>

                <p style="font-weight:600;color:#374151;margin:12px 0 6px;">Valores</p>
                <p>Use ponto como decimal: <code style="background:#f3f4f6;padding:1px 4px;border-radius:4px;">25.90</code></p>

                <p style="font-weight:600;color:#374151;margin:12px 0 6px;">Peso</p>
                <p>Em quilogramas: <code style="background:#f3f4f6;padding:1px 4px;border-radius:4px;">0.350</code> = 350g</p>

                <div style="margin-top:16px;background:#fef2f2;border-radius:8px;padding:10px 12px;">
                    <p style="font-weight:600;color:#991b1b;font-size:.75rem;margin-bottom:4px;">Limite de segurança</p>
                    <p style="font-size:.73rem;color:#7f1d1d;">Máximo de 5.000 produtos por planilha. Para volumes maiores, divida em múltiplos arquivos.</p>
                </div>
            </div>
        </div>
    </div>

</div>

@endsection

@push('scripts')
<script>
let _tempPath   = null;
let _previewData = null;

// ── Drag & drop ───────────────────────────────────────────────────────────────
const dropZone = document.getElementById('drop-zone');
dropZone.addEventListener('dragover', e => { e.preventDefault(); dropZone.classList.add('drag-over'); });
dropZone.addEventListener('dragleave', () => dropZone.classList.remove('drag-over'));
dropZone.addEventListener('drop', e => {
    e.preventDefault();
    dropZone.classList.remove('drag-over');
    const file = e.dataTransfer.files[0];
    if (file) processarArquivo(file);
});

function selecionarArquivo(input) {
    if (input.files[0]) processarArquivo(input.files[0]);
}

async function processarArquivo(file) {
    const ext = file.name.split('.').pop().toLowerCase();
    if (!['xlsx','xls','csv'].includes(ext)) {
        alerta('error', 'Formato inválido. Use .xlsx, .xls ou .csv');
        return;
    }
    if (file.size > 20 * 1024 * 1024) {
        alerta('error', 'Arquivo muito grande. Máximo: 20 MB');
        return;
    }

    // UI: arquivo selecionado
    dropZone.classList.add('has-file');
    document.getElementById('drop-text').textContent = `✓ ${file.name}`;
    document.getElementById('progresso-upload').style.display = 'block';
    document.getElementById('area-preview').style.display = 'none';
    animarBarra(20, 60, 800);

    const form = new FormData();
    form.append('arquivo', file);
    form.append('_token', document.querySelector('meta[name="csrf-token"]').content);

    try {
        animarBarra(60, 90, 1200);
        const resp = await fetch('{{ route("produtos.importar.preview") }}', {
            method: 'POST',
            body: form,
        });
        const json = await resp.json();
        animarBarra(90, 100, 300);

        setTimeout(() => {
            document.getElementById('progresso-upload').style.display = 'none';
            if (!json.sucesso) {
                alerta('error', json.mensagem ?? 'Erro ao processar o arquivo.');
                resetarImportacao();
                return;
            }
            _tempPath    = json.dados.temp_path;
            _previewData = json.dados;
            renderizarPreview(json.dados);
        }, 400);
    } catch(e) {
        alerta('error', 'Falha na comunicação com o servidor.');
        resetarImportacao();
    }
}

function animarBarra(de, ate, ms) {
    const barra = document.getElementById('barra-progresso');
    barra.style.width = de + '%';
    setTimeout(() => { barra.style.width = ate + '%'; }, 50);
}

// ── Preview ───────────────────────────────────────────────────────────────────
function renderizarPreview(dados) {
    document.getElementById('badge-passo2').classList.add('done');
    document.getElementById('badge-passo2').textContent = '✓';

    // Resumo
    const cores = ['#dcfce7|#166534','#fef9c3|#854d0e','#fee2e2|#991b1b','#f0f9ff|#0c4a6e'];
    const resumos = [
        { label: 'Total de linhas', valor: dados.total, cor: cores[3] },
        { label: 'Novos produtos',  valor: dados.novos.length, cor: cores[0] },
        { label: 'Já existentes',   valor: dados.divergentes.length, cor: cores[1] },
        { label: 'Com erros',       valor: dados.erros.length, cor: cores[2] },
    ];
    document.getElementById('resumo-cards').innerHTML = resumos.map(r => {
        const [bg, txt] = r.cor.split('|');
        return `<div style="background:${bg};border-radius:10px;padding:14px;text-align:center;">
            <div style="font-size:1.6rem;font-weight:700;color:${txt};">${r.valor}</div>
            <div style="font-size:.73rem;color:${txt};margin-top:4px;">${r.label}</div>
        </div>`;
    }).join('');

    // Novos
    const secNovos = document.getElementById('secao-novos');
    if (dados.novos.length > 0) {
        secNovos.style.display = 'block';
        document.getElementById('titulo-novos').textContent = `${dados.novos.length} novo(s) produto(s) a cadastrar`;
        document.getElementById('tbody-novos').innerHTML = dados.novos.map(p =>
            `<tr>
                <td style="color:#9ca3af;">#${p.linha}</td>
                <td><code style="font-size:.78rem;">${p.codigo_fabricante || '—'}</code></td>
                <td style="font-weight:500;">${p.titulo}</td>
                <td>${p.marca || '—'}</td>
                <td>${p.preco_custo > 0 ? 'R$ ' + p.preco_custo.toFixed(2).replace('.',',') : '—'}</td>
                <td>${p.preco_venda > 0 ? 'R$ ' + p.preco_venda.toFixed(2).replace('.',',') : '—'}</td>
            </tr>`
        ).join('');
        toggleSecao('novos', true);
    }

    // Divergentes
    const secDiv = document.getElementById('secao-divergentes');
    if (dados.divergentes.length > 0) {
        secDiv.style.display = 'block';
        document.getElementById('titulo-divergentes').textContent =
            `${dados.divergentes.length} produto(s) já cadastrado(s)` +
            (dados.divergentes.filter(d => d.tem_divergencia).length > 0
                ? ` — ${dados.divergentes.filter(d => d.tem_divergencia).length} com divergências`
                : ' (sem divergências nos dados)');

        document.getElementById('body-divergentes').innerHTML = dados.divergentes.map(d => `
            <div style="border-top:1px solid #f1f5f9;padding:12px 0;">
                <div style="display:flex;align-items:center;gap:8px;margin-bottom:6px;">
                    <code style="font-size:.78rem;background:#f3f4f6;padding:1px 6px;border-radius:4px;">${d.codigo_fabricante}</code>
                    <span style="font-size:.82rem;font-weight:500;">${d.titulo_atual}</span>
                    <span class="${d.tem_divergencia ? 'badge-atualizar' : 'badge-novo'}">${d.tem_divergencia ? `${d.diferencas.length} divergência(s)` : 'Igual'}</span>
                </div>
                ${d.tem_divergencia ? `
                <table class="diff-table" style="margin-left:8px;">
                    <thead><tr><th>Campo</th><th>Valor atual</th><th>Valor na planilha</th></tr></thead>
                    <tbody>
                        ${d.diferencas.map(df => `<tr>
                            <td style="font-weight:500;">${df.campo}</td>
                            <td style="color:#9ca3af;text-decoration:line-through;">${df.atual}</td>
                            <td style="color:#059669;font-weight:500;">${df.novo}</td>
                        </tr>`).join('')}
                    </tbody>
                </table>` : ''}
            </div>`
        ).join('');
        toggleSecao('divergentes', true);
    }

    // Erros
    const secErros = document.getElementById('secao-erros');
    if (dados.erros.length > 0) {
        secErros.style.display = 'block';
        document.getElementById('titulo-erros').textContent = `${dados.erros.length} linha(s) com erro — serão ignoradas`;
        document.getElementById('body-erros').innerHTML = `<ul style="list-style:none;padding:0;font-size:.8rem;">` +
            dados.erros.map(e => `<li style="color:#dc2626;padding:4px 0;border-bottom:1px solid #fee2e2;">• ${e}</li>`).join('') +
            `</ul>`;
    }

    document.getElementById('area-preview').style.display = 'block';
    document.getElementById('area-preview').scrollIntoView({ behavior: 'smooth', block: 'start' });
}

function toggleSecao(id, forceOpen) {
    const body    = document.getElementById('body-' + id);
    const chevron = document.getElementById('chevron-' + id);
    const abrir   = forceOpen !== undefined ? forceOpen : !body.classList.contains('open');
    body.classList.toggle('open', abrir);
    if (chevron) chevron.style.transform = abrir ? 'rotate(180deg)' : '';
}

// ── Importar ──────────────────────────────────────────────────────────────────
async function confirmarImportacao() {
    if (!_tempPath) { alerta('error', 'Faça o upload da planilha primeiro.'); return; }

    const temDivergentes = (_previewData?.divergentes?.length ?? 0) > 0;
    const confirmarAtualizar = document.getElementById('chk-atualizar')?.checked ?? false;

    if (temDivergentes && !confirmarAtualizar) {
        const { isConfirmed } = await Swal.fire({
            icon: 'question',
            title: 'Ignorar produtos existentes?',
            text: 'Você não marcou para atualizar os produtos já cadastrados. Eles serão ignorados. Deseja continuar assim mesmo?',
            showCancelButton: true,
            confirmButtonText: 'Sim, ignorar existentes',
            cancelButtonText: 'Voltar',
            confirmButtonColor: '#e63946',
        });
        if (!isConfirmed) return;
    }

    const btn = document.getElementById('btn-importar');
    btn.disabled = true;
    btn.textContent = 'Importando...';

    const { ok, data } = await ajax('{{ route("produtos.importar.store") }}', {
        method: 'POST',
        body: {
            temp_path:             _tempPath,
            confirmar_atualizacao: confirmarAtualizar,
        },
    });

    btn.disabled = false;
    btn.innerHTML = '<svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><polyline points="20 6 9 17 4 12"/></svg> Confirmar Importação';

    if (ok) {
        await Swal.fire({
            icon: 'success',
            title: 'Importação concluída!',
            text: data.mensagem,
            confirmButtonColor: '#e63946',
        });
        window.location.href = '{{ route("produtos.index") }}';
    } else {
        alerta('error', data.mensagem ?? 'Erro ao importar. Tente novamente.');
    }
}

function resetarImportacao() {
    _tempPath    = null;
    _previewData = null;
    document.getElementById('drop-zone').classList.remove('has-file', 'drag-over');
    document.getElementById('drop-text').textContent = 'Arraste a planilha aqui ou clique para selecionar';
    document.getElementById('progresso-upload').style.display = 'none';
    document.getElementById('area-preview').style.display = 'none';
    document.getElementById('arquivo-input').value = '';
    document.getElementById('badge-passo2').classList.remove('done');
    document.getElementById('badge-passo2').textContent = '2';
    ['novos','divergentes','erros'].forEach(s => {
        document.getElementById('secao-' + s).style.display = 'none';
    });
}
</script>
@endpush
