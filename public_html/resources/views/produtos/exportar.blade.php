@extends('layouts.app')
@section('title', 'Exportar Produtos')

@pushOnce('styles')
<style>
.exp-modo{border:2px solid #e5e7eb;border-radius:12px;padding:16px;cursor:pointer;transition:all .15s;text-align:center;background:#fff;}
.exp-modo:hover{border-color:#e63946;background:#fff5f5;}
.exp-modo.ativo{border-color:#e63946;background:#fff5f5;}
.exp-modo__icon{width:44px;height:44px;border-radius:10px;display:flex;align-items:center;justify-content:center;margin:0 auto 10px;}
.exp-modo__label{font-size:.83rem;font-weight:600;color:#374151;margin-bottom:4px;}
.exp-modo__desc{font-size:.72rem;color:#9ca3af;}
.filtro-chip{display:inline-flex;align-items:center;gap:6px;padding:5px 12px;border:1px solid #e5e7eb;border-radius:20px;font-size:.78rem;cursor:pointer;transition:all .12s;background:#fff;}
.filtro-chip:hover{border-color:#e63946;color:#e63946;}
.filtro-chip.ativo{background:#e63946;border-color:#e63946;color:#fff;}
.stat-card{background:#fff;border:1px solid #e5e7eb;border-radius:12px;padding:16px 18px;display:flex;align-items:center;gap:14px;}
.stat-card__icon{width:40px;height:40px;border-radius:10px;display:flex;align-items:center;justify-content:center;flex-shrink:0;}
.stat-card__val{font-size:1.4rem;font-weight:700;color:#111827;line-height:1;}
.stat-card__lbl{font-size:.72rem;color:#9ca3af;margin-top:3px;}
</style>
@endPushOnce

@section('content')

<div class="page-header">
    <div>
        <h1 class="page-title">Exportar Produtos</h1>
        <p class="page-subtitle">Exporte sua base de produtos para Excel ou PDF com filtros avançados</p>
    </div>
    <a href="{{ route('produtos.index') }}" class="btn btn--secondary">
        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M19 12H5M12 5l-7 7 7 7"/></svg>
        Voltar
    </a>
</div>

{{-- Stats rápidas --}}
<div style="display:grid;grid-template-columns:repeat(4,1fr);gap:12px;margin-bottom:20px;">
    <div class="stat-card">
        <div class="stat-card__icon" style="background:#f0f9ff;">
            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="#0284c7" stroke-width="2"><path d="M20 7H4a2 2 0 00-2 2v6a2 2 0 002 2h16a2 2 0 002-2V9a2 2 0 00-2-2z"/><path d="M16 21V5a2 2 0 00-2-2h-4a2 2 0 00-2 2v16"/></svg>
        </div>
        <div><div class="stat-card__val">{{ number_format($stats['total']) }}</div><div class="stat-card__lbl">Total de produtos</div></div>
    </div>
    <div class="stat-card">
        <div class="stat-card__icon" style="background:#f0fdf4;">
            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="#16a34a" stroke-width="2"><polyline points="20 6 9 17 4 12"/></svg>
        </div>
        <div><div class="stat-card__val">{{ number_format($stats['ativos']) }}</div><div class="stat-card__lbl">Ativos</div></div>
    </div>
    <div class="stat-card">
        <div class="stat-card__icon" style="background:#fef2f2;">
            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="#dc2626" stroke-width="2"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg>
        </div>
        <div><div class="stat-card__val">{{ number_format($stats['sem_estoque']) }}</div><div class="stat-card__lbl">Sem estoque</div></div>
    </div>
    <div class="stat-card">
        <div class="stat-card__icon" style="background:#fdf4ff;">
            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="#9333ea" stroke-width="2"><rect x="3" y="3" width="18" height="18" rx="2"/><circle cx="8.5" cy="8.5" r="1.5"/><polyline points="21 15 16 10 5 21"/></svg>
        </div>
        <div><div class="stat-card__val">{{ number_format($stats['com_foto']) }}</div><div class="stat-card__lbl">Com foto</div></div>
    </div>
</div>

<div style="display:grid;grid-template-columns:1fr 300px;gap:20px;align-items:start;">

    {{-- Painel de exportação --}}
    <div style="background:#fff;border:1px solid #e5e7eb;border-radius:14px;padding:22px 24px;">

        {{-- Filtros --}}
        <h3 style="font-size:.88rem;font-weight:600;margin-bottom:14px;color:#374151;">Filtros</h3>

        <div style="display:grid;grid-template-columns:1fr 1fr;gap:12px;margin-bottom:20px;">
            <div class="form-group" style="margin:0;">
                <label class="form-label">Marca</label>
                <select id="filtro-marca" class="form-control">
                    <option value="">Todas as marcas</option>
                    @foreach($marcas as $m)
                        <option value="{{ $m->id }}">{{ $m->nome }}</option>
                    @endforeach
                </select>
            </div>
            <div class="form-group" style="margin:0;">
                <label class="form-label">Status</label>
                <select id="filtro-status" class="form-control">
                    <option value="">Todos</option>
                    <option value="ativo">Somente ativos</option>
                    <option value="inativo">Somente inativos</option>
                </select>
            </div>
            <div class="form-group" style="margin:0;">
                <label class="form-label">Busca (título / código)</label>
                <input type="text" id="filtro-busca" class="form-control" placeholder="Pesquisar...">
            </div>
            <div class="form-group" style="margin:0;">
                <label class="form-label">Código similar contém</label>
                <input type="text" id="filtro-similar" class="form-control" placeholder="Ex: FAB-123">
            </div>
        </div>

        <div style="display:flex;align-items:center;gap:10px;margin-bottom:24px;">
            <label style="display:flex;align-items:center;gap:7px;cursor:pointer;font-size:.83rem;color:#374151;">
                <input type="checkbox" id="filtro-sem-estoque" style="accent-color:#e63946;width:15px;height:15px;">
                Apenas produtos sem estoque
            </label>
            <button class="btn btn--ghost btn--sm" onclick="limparFiltros()">Limpar filtros</button>
        </div>

        <div id="contador-filtros" style="font-size:.8rem;color:#6b7280;margin-bottom:20px;">
            Exportando <strong id="total-filtrado">{{ $total }}</strong> produto(s)
        </div>

        <hr style="border:none;border-top:1px solid #f1f5f9;margin-bottom:22px;">

        {{-- Modo de exportação --}}
        <h3 style="font-size:.88rem;font-weight:600;margin-bottom:14px;color:#374151;">Formato de exportação</h3>

        {{-- Excel --}}
        <div style="margin-bottom:22px;">
            <p style="font-size:.75rem;font-weight:600;text-transform:uppercase;letter-spacing:.06em;color:#9ca3af;margin-bottom:10px;">Excel / CSV</p>
            <div style="display:grid;grid-template-columns:1fr 1fr;gap:10px;">
                <div class="exp-modo ativo" id="modo-excel-completo" onclick="selecionarModo('excel','completo')">
                    <div class="exp-modo__icon" style="background:#f0fdf4;">
                        <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="#16a34a" stroke-width="2"><rect x="2" y="3" width="20" height="14" rx="2"/><path d="M8 21h8M12 17v4"/></svg>
                    </div>
                    <div class="exp-modo__label">Planilha Completa</div>
                    <div class="exp-modo__desc">Todos os campos incluindo similares e aplicações</div>
                </div>
            </div>
        </div>

        {{-- PDF --}}
        <div style="margin-bottom:24px;">
            <p style="font-size:.75rem;font-weight:600;text-transform:uppercase;letter-spacing:.06em;color:#9ca3af;margin-bottom:10px;">PDF</p>
            <div style="display:grid;grid-template-columns:repeat(3,1fr);gap:10px;">
                <div class="exp-modo" id="modo-pdf-lista" onclick="selecionarModo('pdf','lista')">
                    <div class="exp-modo__icon" style="background:#fef2f2;">
                        <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="#e63946" stroke-width="2"><line x1="8" y1="6" x2="21" y2="6"/><line x1="8" y1="12" x2="21" y2="12"/><line x1="8" y1="18" x2="21" y2="18"/><line x1="3" y1="6" x2="3.01" y2="6"/><line x1="3" y1="12" x2="3.01" y2="12"/><line x1="3" y1="18" x2="3.01" y2="18"/></svg>
                    </div>
                    <div class="exp-modo__label">Lista de Preços</div>
                    <div class="exp-modo__desc">Tabela compacta A4 paisagem</div>
                </div>
                <div class="exp-modo" id="modo-pdf-fichas" onclick="selecionarModo('pdf','fichas')">
                    <div class="exp-modo__icon" style="background:#fdf4ff;">
                        <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="#9333ea" stroke-width="2"><rect x="3" y="3" width="18" height="18" rx="2"/><line x1="3" y1="9" x2="21" y2="9"/><line x1="9" y1="21" x2="9" y2="9"/></svg>
                    </div>
                    <div class="exp-modo__label">Fichas Técnicas</div>
                    <div class="exp-modo__desc">Detalhado com aplicações e similares</div>
                </div>
                <div class="exp-modo" id="modo-pdf-etiquetas" onclick="selecionarModo('pdf','etiquetas')">
                    <div class="exp-modo__icon" style="background:#fffbeb;">
                        <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="#d97706" stroke-width="2"><path d="M20.59 13.41l-7.17 7.17a2 2 0 01-2.83 0L2 12V2h10l8.59 8.59a2 2 0 010 2.82z"/><line x1="7" y1="7" x2="7.01" y2="7"/></svg>
                    </div>
                    <div class="exp-modo__label">Etiquetas</div>
                    <div class="exp-modo__desc">Folha de etiquetas para prateleira</div>
                </div>
            </div>
        </div>

        {{-- Botão exportar --}}
        <button class="btn btn--primary" style="width:100%;justify-content:center;gap:10px;padding:14px;" onclick="exportar()">
            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 15v4a2 2 0 01-2 2H5a2 2 0 01-2-2v-4"/><polyline points="7 10 12 15 17 10"/><line x1="12" y1="15" x2="12" y2="3"/></svg>
            <span id="btn-exportar-txt">Exportar Planilha Completa</span>
        </button>

    </div>

    {{-- Sidebar de ajuda --}}
    <div style="position:sticky;top:16px;">
        <div style="background:#fff;border:1px solid #e5e7eb;border-radius:14px;overflow:hidden;margin-bottom:12px;">
            <div style="background:#1d4ed8;padding:12px 16px;">
                <h4 style="font-size:.83rem;font-weight:600;color:#fff;">Planilha Completa (.xlsx)</h4>
            </div>
            <div style="padding:14px 16px;font-size:.76rem;color:#6b7280;line-height:1.6;">
                <p>Todos os campos da base de produtos:</p>
                <ul style="padding-left:14px;margin-top:6px;">
                    <li>Código interno e fabricante</li>
                    <li>Título, status, prateleira</li>
                    <li>Custo, venda e margem</li>
                    <li>Marca, similares e aplicações</li>
                    <li>NCM, EAN, CFOP, pesos</li>
                    <li>URLs das fotos</li>
                    <li>Observações</li>
                </ul>
                <p style="margin-top:8px;color:#9ca3af;">Ideal para backup, migração ou edição em massa.</p>
            </div>
        </div>

        <div style="background:#fff;border:1px solid #e5e7eb;border-radius:14px;overflow:hidden;margin-bottom:12px;">
            <div style="background:#e63946;padding:12px 16px;">
                <h4 style="font-size:.83rem;font-weight:600;color:#fff;">Lista de Preços (PDF)</h4>
            </div>
            <div style="padding:14px 16px;font-size:.76rem;color:#6b7280;line-height:1.6;">
                <p>Tabela A4 paisagem com:</p>
                <ul style="padding-left:14px;margin-top:6px;">
                    <li>Código fabricante</li>
                    <li>Título e marca</li>
                    <li>Estoque atual</li>
                    <li>Custo e venda</li>
                </ul>
                <p style="margin-top:8px;color:#9ca3af;">Ideal para consulta rápida ou apresentação.</p>
            </div>
        </div>

        <div style="background:#fff;border:1px solid #e5e7eb;border-radius:14px;overflow:hidden;margin-bottom:12px;">
            <div style="background:#9333ea;padding:12px 16px;">
                <h4 style="font-size:.83rem;font-weight:600;color:#fff;">Fichas Técnicas (PDF)</h4>
            </div>
            <div style="padding:14px 16px;font-size:.76rem;color:#6b7280;line-height:1.6;">
                <p>Uma ficha por produto com todos os dados técnicos: similares, aplicações, fiscal e logística.</p>
            </div>
        </div>

        <div style="background:#fff;border:1px solid #e5e7eb;border-radius:14px;overflow:hidden;">
            <div style="background:#d97706;padding:12px 16px;">
                <h4 style="font-size:.83rem;font-weight:600;color:#fff;">Etiquetas (PDF)</h4>
            </div>
            <div style="padding:14px 16px;font-size:.76rem;color:#6b7280;line-height:1.6;">
                <p>Grade de etiquetas para impressão: código, título e preço de venda. Perfeito para identificação de prateleiras.</p>
            </div>
        </div>
    </div>

</div>

@endsection

@push('scripts')
<script>
let _tipoExport  = 'excel';
let _modoExport  = 'completo';

const _labelsModo = {
    'excel|completo':     'Exportar Planilha Completa',
    'pdf|lista':          'Exportar Lista de Preços (PDF)',
    'pdf|fichas':         'Exportar Fichas Técnicas (PDF)',
    'pdf|etiquetas':      'Exportar Etiquetas (PDF)',
};

function selecionarModo(tipo, modo) {
    _tipoExport = tipo;
    _modoExport = modo;

    document.querySelectorAll('.exp-modo').forEach(el => el.classList.remove('ativo'));
    document.getElementById(`modo-${tipo}-${modo}`).classList.add('ativo');

    document.getElementById('btn-exportar-txt').textContent = _labelsModo[`${tipo}|${modo}`] ?? 'Exportar';
}

function limparFiltros() {
    document.getElementById('filtro-marca').value = '';
    document.getElementById('filtro-status').value = '';
    document.getElementById('filtro-busca').value = '';
    document.getElementById('filtro-similar').value = '';
    document.getElementById('filtro-sem-estoque').checked = false;
    document.getElementById('total-filtrado').textContent = '{{ $total }}';
}

function exportar() {
    const params = new URLSearchParams();

    const marca     = document.getElementById('filtro-marca').value;
    const status    = document.getElementById('filtro-status').value;
    const busca     = document.getElementById('filtro-busca').value.trim();
    const similar   = document.getElementById('filtro-similar').value.trim();
    const semEstoque = document.getElementById('filtro-sem-estoque').checked;

    if (marca)      params.set('marca_id', marca);
    if (status)     params.set('status', status);
    if (busca)      params.set('busca', busca);
    if (similar)    params.set('similaridade', similar);
    if (semEstoque) params.set('sem_estoque', '1');

    let url;
    if (_tipoExport === 'excel') {
        url = '{{ route("produtos.exportar.excel") }}';
    } else {
        url = '{{ route("produtos.exportar.pdf") }}';
        params.set('modo', _modoExport);
    }

    window.location.href = url + '?' + params.toString();
}

// Atualiza contador ao mudar filtros (com debounce)
let _debounce;
document.querySelectorAll('#filtro-marca,#filtro-status,#filtro-busca,#filtro-similar,#filtro-sem-estoque').forEach(el => {
    el.addEventListener('change', agendarContagem);
    el.addEventListener('input', agendarContagem);
});

function agendarContagem() {
    clearTimeout(_debounce);
    _debounce = setTimeout(atualizarContagem, 400);
}

async function atualizarContagem() {
    const params = new URLSearchParams();
    const marca     = document.getElementById('filtro-marca').value;
    const status    = document.getElementById('filtro-status').value;
    const busca     = document.getElementById('filtro-busca').value.trim();
    const similar   = document.getElementById('filtro-similar').value.trim();
    const semEstoque = document.getElementById('filtro-sem-estoque').checked;

    if (marca)      params.set('marca_id', marca);
    if (status)     params.set('status', status);
    if (busca)      params.set('busca', busca);
    if (similar)    params.set('similaridade', similar);
    if (semEstoque) params.set('sem_estoque', '1');

    const { ok, data } = await ajax('{{ route("produtos.exportar.contar") }}?' + params.toString(), { method: 'GET' });
    if (ok) {
        document.getElementById('total-filtrado').textContent = (data.dados?.total ?? 0).toLocaleString('pt-BR');
    }
}
</script>
@endpush
