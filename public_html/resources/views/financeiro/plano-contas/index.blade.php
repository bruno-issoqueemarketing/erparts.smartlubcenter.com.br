@extends('layouts.app')
@section('title', 'Plano de Contas')

@pushOnce('styles')
<style>
.tipo-receita{background:rgba(16,185,129,.1);color:#065f46;border:1px solid rgba(16,185,129,.25);}
.tipo-despesa{background:rgba(239,68,68,.1);color:#991b1b;border:1px solid rgba(239,68,68,.25);}
.tipo-pill{display:inline-flex;align-items:center;gap:5px;padding:3px 10px;border-radius:20px;font-size:.72rem;font-weight:700;letter-spacing:.02em;}
.stat-card{background:#fff;border:1px solid #e5e7eb;border-radius:12px;padding:16px 20px;display:flex;align-items:center;gap:14px;}
.stat-icon{width:42px;height:42px;border-radius:10px;display:flex;align-items:center;justify-content:center;flex-shrink:0;}
.btn-acao-pc{padding:5px 8px;border-radius:6px;border:1px solid #e5e7eb;background:#fff;cursor:pointer;color:#6b7280;transition:all .12s;display:inline-flex;align-items:center;}
.btn-acao-pc:hover{border-color:#e63946;color:#e63946;}
.filtro-tipo{padding:7px 16px;border-radius:8px;border:1px solid #e5e7eb;background:#fff;font-size:.8rem;cursor:pointer;transition:all .12s;color:#374151;}
.filtro-tipo:hover,.filtro-tipo.ativo{border-color:#e63946;color:#e63946;background:#fff5f5;}
.filtro-tipo.ativo{font-weight:600;}
.ativo-toggle{display:inline-flex;align-items:center;gap:5px;padding:3px 10px;border-radius:20px;font-size:.72rem;font-weight:600;cursor:pointer;border:none;transition:all .15s;}
.ativo-toggle.sim{background:rgba(16,185,129,.1);color:#065f46;}
.ativo-toggle.nao{background:#f1f5f9;color:#9ca3af;}
.modal-pc-aba{padding:10px 14px;border-bottom:2px solid transparent;font-size:.82rem;color:#6b7280;background:none;cursor:pointer;border-left:none;border-right:none;border-top:none;transition:all .15s;white-space:nowrap;}
.modal-pc-aba.ativo{border-bottom-color:#e63946;color:#e63946;font-weight:500;}
</style>
@endPushOnce

@section('content')

<div class="page-header">
    <div>
        <h1 class="page-title">Plano de Contas</h1>
        <p class="page-subtitle">Categorias globais de receitas e despesas — compartilhadas por todas as empresas</p>
    </div>
    <button class="btn btn--primary" onclick="abrirModalNovo()">
        <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><path d="M12 5v14M5 12h14"/></svg>
        Novo Plano de Conta
    </button>
</div>

{{-- Stats --}}
<div style="display:grid;grid-template-columns:repeat(auto-fill,minmax(180px,1fr));gap:14px;margin-bottom:22px;">

    <div class="stat-card">
        <div class="stat-icon" style="background:rgba(16,185,129,.1);">
            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="#10b981" stroke-width="2">
                <line x1="12" y1="1" x2="12" y2="23"/><path d="M17 5H9.5a3.5 3.5 0 000 7h5a3.5 3.5 0 010 7H6"/>
            </svg>
        </div>
        <div>
            <div style="font-size:1.5rem;font-weight:700;color:#111827;">{{ $totais['receita']->total ?? 0 }}</div>
            <div style="font-size:.73rem;color:#9ca3af;">Receitas</div>
            <div style="font-size:.7rem;color:#10b981;">{{ $totais['receita']->ativos ?? 0 }} ativas</div>
        </div>
    </div>

    <div class="stat-card">
        <div class="stat-icon" style="background:rgba(239,68,68,.1);">
            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="#ef4444" stroke-width="2">
                <line x1="12" y1="1" x2="12" y2="23"/><path d="M17 5H9.5a3.5 3.5 0 000 7h5a3.5 3.5 0 010 7H6"/>
            </svg>
        </div>
        <div>
            <div style="font-size:1.5rem;font-weight:700;color:#111827;">{{ $totais['despesa']->total ?? 0 }}</div>
            <div style="font-size:.73rem;color:#9ca3af;">Despesas</div>
            <div style="font-size:.7rem;color:#ef4444;">{{ $totais['despesa']->ativos ?? 0 }} ativas</div>
        </div>
    </div>

    <div class="stat-card">
        <div class="stat-icon" style="background:rgba(100,116,139,.1);">
            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="#64748b" stroke-width="2">
                <rect x="2" y="3" width="20" height="14" rx="2"/><line x1="8" y1="21" x2="16" y2="21"/><line x1="12" y1="17" x2="12" y2="21"/>
            </svg>
        </div>
        <div>
            <div style="font-size:1.5rem;font-weight:700;color:#111827;">{{ ($totais['receita']->total ?? 0) + ($totais['despesa']->total ?? 0) }}</div>
            <div style="font-size:.73rem;color:#9ca3af;">Total</div>
            <div style="font-size:.7rem;color:#6b7280;">{{ ($totais['receita']->ativos ?? 0) + ($totais['despesa']->ativos ?? 0) }} ativos</div>
        </div>
    </div>

</div>

{{-- Filtros --}}
<div class="card" style="margin-bottom:20px;">
    <div class="card__body" style="padding:14px 18px;">
        <form method="GET" style="display:flex;gap:10px;flex-wrap:wrap;align-items:center;">

            {{-- Filtro rápido por tipo --}}
            <div style="display:flex;gap:6px;">
                <a href="{{ route('plano-contas.index') }}"
                   class="filtro-tipo {{ !request('tipo') ? 'ativo' : '' }}">
                    Todos
                </a>
                <a href="{{ route('plano-contas.index', ['tipo' => 'receita'] + request()->except('tipo', 'page')) }}"
                   class="filtro-tipo {{ request('tipo') === 'receita' ? 'ativo' : '' }}"
                   style="{{ request('tipo') === 'receita' ? 'border-color:#10b981;color:#10b981;background:rgba(16,185,129,.06);' : '' }}">
                    <svg width="11" height="11" viewBox="0 0 24 24" fill="{{ request('tipo') === 'receita' ? '#10b981' : '#9ca3af' }}"><circle cx="12" cy="12" r="10"/></svg>
                    Receitas
                </a>
                <a href="{{ route('plano-contas.index', ['tipo' => 'despesa'] + request()->except('tipo', 'page')) }}"
                   class="filtro-tipo {{ request('tipo') === 'despesa' ? 'ativo' : '' }}"
                   style="{{ request('tipo') === 'despesa' ? 'border-color:#ef4444;color:#ef4444;background:rgba(239,68,68,.06);' : '' }}">
                    <svg width="11" height="11" viewBox="0 0 24 24" fill="{{ request('tipo') === 'despesa' ? '#ef4444' : '#9ca3af' }}"><circle cx="12" cy="12" r="10"/></svg>
                    Despesas
                </a>
            </div>

            <div style="width:1px;height:24px;background:#e5e7eb;"></div>

            <div class="form-group" style="flex:2;min-width:200px;margin:0;">
                <input type="text" name="busca" class="form-control"
                       placeholder="Buscar por nome ou descrição..."
                       value="{{ request('busca') }}"
                       style="height:36px;">
                @if(request('tipo')) <input type="hidden" name="tipo" value="{{ request('tipo') }}"> @endif
            </div>

            <button type="submit" class="btn btn--primary btn--sm">Filtrar</button>
            <a href="{{ route('plano-contas.index') }}" class="btn btn--secondary btn--sm">Limpar</a>
        </form>
    </div>
</div>

{{-- Tabela --}}
<div class="card">
    <div style="overflow-x:auto;">
        <table class="erp-table">
            <thead>
                <tr>
                    <th style="width:100px;">Tipo</th>
                    <th>Nome</th>
                    <th>Descrição</th>
                    <th style="width:110px;text-align:center;">Lançamentos</th>
                    <th style="width:90px;text-align:center;">Status</th>
                    <th style="width:50px;"></th>
                </tr>
            </thead>
            <tbody>
                @forelse($planos as $plano)
                <tr style="{{ !$plano->ativo ? 'opacity:.55;' : '' }}">
                    <td>
                        <span class="tipo-pill {{ $plano->tipo === 'receita' ? 'tipo-receita' : 'tipo-despesa' }}">
                            @if($plano->tipo === 'receita')
                                <svg width="10" height="10" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3"><polyline points="18 15 12 9 6 15"/></svg>
                                Receita
                            @else
                                <svg width="10" height="10" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3"><polyline points="6 9 12 15 18 9"/></svg>
                                Despesa
                            @endif
                        </span>
                    </td>
                    <td>
                        <span style="font-weight:500;">{{ $plano->nome }}</span>
                    </td>
                    <td style="color:#9ca3af;font-size:.82rem;max-width:300px;">
                        @if($plano->descricao)
                            <span style="display:block;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;max-width:280px;">
                                {{ $plano->descricao }}
                            </span>
                        @else
                            <span style="color:#d1d5db;">—</span>
                        @endif
                    </td>
                    <td style="text-align:center;">
                        @if($plano->financeiros_count > 0)
                            <span style="font-size:.82rem;font-weight:600;color:#374151;">
                                {{ number_format($plano->financeiros_count) }}
                            </span>
                        @else
                            <span style="color:#d1d5db;font-size:.8rem;">—</span>
                        @endif
                    </td>
                    <td style="text-align:center;">
                        <button class="ativo-toggle {{ $plano->ativo ? 'sim' : 'nao' }}"
                                onclick="toggleAtivo({{ $plano->id }}, {{ $plano->ativo ? 'true' : 'false' }}, this)"
                                title="{{ $plano->ativo ? 'Clique para desativar' : 'Clique para ativar' }}">
                            @if($plano->ativo)
                                <svg width="9" height="9" viewBox="0 0 24 24" fill="currentColor"><circle cx="12" cy="12" r="10"/></svg>
                                Ativo
                            @else
                                <svg width="9" height="9" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/></svg>
                                Inativo
                            @endif
                        </button>
                    </td>
                    <td>
                        <button class="btn-acao-pc"
                                onclick="abrirMenuPc(event, {{ $plano->id }}, '{{ addslashes($plano->nome) }}', {{ $plano->financeiros_count }})"
                                title="Ações">
                            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <circle cx="12" cy="5" r="1"/><circle cx="12" cy="12" r="1"/><circle cx="12" cy="19" r="1"/>
                            </svg>
                        </button>
                    </td>
                </tr>
                @empty
                <tr>
                    <td colspan="6" style="text-align:center;padding:48px;color:#9ca3af;">
                        <svg width="40" height="40" viewBox="0 0 24 24" fill="none" stroke="#d1d5db" stroke-width="1.5" style="margin:0 auto 12px;display:block;">
                            <line x1="12" y1="1" x2="12" y2="23"/>
                            <path d="M17 5H9.5a3.5 3.5 0 000 7h5a3.5 3.5 0 010 7H6"/>
                        </svg>
                        @if(request('busca') || request('tipo'))
                            Nenhum plano de conta encontrado para este filtro.
                            <a href="{{ route('plano-contas.index') }}" style="color:#e63946;display:block;margin-top:8px;">Limpar filtros</a>
                        @else
                            Nenhum plano de conta cadastrado.
                            <button class="btn btn--primary btn--sm" onclick="abrirModalNovo()" style="margin-top:12px;display:block;margin-inline:auto;">
                                Criar primeiro plano
                            </button>
                        @endif
                    </td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    {{-- Paginação --}}
    @if($planos->hasPages())
    <div style="padding:14px 18px;border-top:1px solid #f1f5f9;display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:10px;">
        <span style="font-size:.82rem;color:#9ca3af;">
            Exibindo {{ $planos->firstItem() }}–{{ $planos->lastItem() }} de {{ $planos->total() }}
        </span>
        <div style="display:flex;gap:4px;">
            @if($planos->onFirstPage())
                <span class="btn btn--secondary btn--sm" style="opacity:.4;cursor:default;">‹</span>
            @else
                <a href="{{ $planos->previousPageUrl() }}" class="btn btn--secondary btn--sm">‹</a>
            @endif
            @foreach($planos->getUrlRange(max(1,$planos->currentPage()-2), min($planos->lastPage(),$planos->currentPage()+2)) as $page => $url)
                @if($page == $planos->currentPage())
                    <span class="btn btn--primary btn--sm">{{ $page }}</span>
                @else
                    <a href="{{ $url }}" class="btn btn--secondary btn--sm">{{ $page }}</a>
                @endif
            @endforeach
            @if($planos->hasMorePages())
                <a href="{{ $planos->nextPageUrl() }}" class="btn btn--secondary btn--sm">›</a>
            @else
                <span class="btn btn--secondary btn--sm" style="opacity:.4;cursor:default;">›</span>
            @endif
        </div>
    </div>
    @endif
</div>

{{-- Menu global de ações --}}
<div id="menu-pc-global" style="display:none;position:fixed;z-index:9999;background:#fff;border:1px solid #e5e7eb;border-radius:10px;box-shadow:0 8px 28px rgba(0,0,0,.13);padding:4px;min-width:180px;"></div>

{{-- Modal Novo/Editar --}}
<div id="modal-plano"
     style="display:none;position:fixed;inset:0;background:rgba(0,0,0,.5);z-index:900;align-items:center;justify-content:center;">
    <div style="background:#fff;border-radius:16px;width:520px;max-width:96vw;box-shadow:0 24px 64px rgba(0,0,0,.2);">

        {{-- Header --}}
        <div style="display:flex;align-items:center;justify-content:space-between;padding:20px 24px;border-bottom:1px solid #e5e7eb;border-radius:16px 16px 0 0;">
            <h2 id="modal-pc-titulo" style="font-size:1.05rem;font-weight:600;">Novo Plano de Conta</h2>
            <button onclick="fecharModal()" style="padding:6px;border-radius:8px;color:#9ca3af;"
                    onmouseover="this.style.background='#f3f4f6'" onmouseout="this.style.background='none'">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M18 6L6 18M6 6l12 12"/></svg>
            </button>
        </div>

        <form id="form-plano" method="POST">
            @csrf
            <input type="hidden" name="_method" id="form-plano-method" value="POST">

            <div style="padding:22px 24px;display:flex;flex-direction:column;gap:16px;">

                {{-- Seletor de tipo visual --}}
                <div>
                    <label class="form-label required">Tipo</label>
                    <div style="display:grid;grid-template-columns:1fr 1fr;gap:10px;margin-top:6px;">
                        <label id="label-receita"
                               style="display:flex;align-items:center;gap:10px;padding:12px 14px;border:2px solid #e5e7eb;border-radius:10px;cursor:pointer;transition:all .15s;"
                               onclick="selecionarTipo('receita')">
                            <input type="radio" name="tipo" id="tipo-receita" value="receita" style="display:none;">
                            <div style="width:36px;height:36px;border-radius:8px;background:rgba(16,185,129,.1);display:flex;align-items:center;justify-content:center;flex-shrink:0;">
                                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="#10b981" stroke-width="2"><polyline points="18 15 12 9 6 15"/></svg>
                            </div>
                            <div>
                                <div style="font-weight:600;font-size:.88rem;color:#374151;">Receita</div>
                                <div style="font-size:.72rem;color:#9ca3af;">Entrada de dinheiro</div>
                            </div>
                        </label>

                        <label id="label-despesa"
                               style="display:flex;align-items:center;gap:10px;padding:12px 14px;border:2px solid #e5e7eb;border-radius:10px;cursor:pointer;transition:all .15s;"
                               onclick="selecionarTipo('despesa')">
                            <input type="radio" name="tipo" id="tipo-despesa" value="despesa" style="display:none;">
                            <div style="width:36px;height:36px;border-radius:8px;background:rgba(239,68,68,.1);display:flex;align-items:center;justify-content:center;flex-shrink:0;">
                                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="#ef4444" stroke-width="2"><polyline points="6 9 12 15 18 9"/></svg>
                            </div>
                            <div>
                                <div style="font-weight:600;font-size:.88rem;color:#374151;">Despesa</div>
                                <div style="font-size:.72rem;color:#9ca3af;">Saída de dinheiro</div>
                            </div>
                        </label>
                    </div>
                </div>

                <div class="form-group" style="margin:0;">
                    <label class="form-label required">Nome do Plano de Conta</label>
                    <input type="text" name="nome" id="pc-nome" class="form-control"
                           placeholder="Ex: Aluguel, Venda de Peças, Salários..."
                           maxlength="100" required autofocus>
                </div>

                <div class="form-group" style="margin:0;">
                    <label class="form-label">Descrição <span style="color:#9ca3af;font-size:.75rem;font-weight:400;">(opcional)</span></label>
                    <textarea name="descricao" id="pc-descricao" class="form-control" rows="3"
                              placeholder="Descreva quando usar esta categoria..."></textarea>
                </div>

                <label style="display:flex;align-items:center;gap:10px;cursor:pointer;padding:10px 12px;background:#f9fafb;border-radius:8px;border:1px solid #f1f5f9;">
                    <input type="checkbox" name="ativo" id="pc-ativo" value="1" checked
                           style="accent-color:#e63946;width:15px;height:15px;">
                    <div>
                        <span style="font-size:.875rem;font-weight:500;color:#374151;display:block;">Plano ativo</span>
                        <span style="font-size:.72rem;color:#9ca3af;">Planos inativos não aparecem na seleção de lançamentos</span>
                    </div>
                </label>

                {{-- Exemplos por tipo --}}
                <div id="exemplos-box" style="background:#f9fafb;border-radius:10px;padding:12px 14px;display:none;">
                    <p style="font-size:.72rem;font-weight:600;color:#9ca3af;text-transform:uppercase;letter-spacing:.05em;margin-bottom:8px;">
                        Exemplos de <span id="exemplos-tipo"></span>
                    </p>
                    <div id="exemplos-lista" style="display:flex;flex-wrap:wrap;gap:5px;"></div>
                </div>

            </div>

            {{-- Footer --}}
            <div style="display:flex;align-items:center;justify-content:flex-end;gap:10px;padding:14px 24px;border-top:1px solid #e5e7eb;">
                <button type="button" class="btn btn--secondary" onclick="fecharModal()">Cancelar</button>
                <button type="submit" class="btn btn--primary">
                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><polyline points="20 6 9 17 4 12"/></svg>
                    Salvar
                </button>
            </div>
        </form>
    </div>
</div>

@pushOnce('scripts')
<script>
// ── Exemplos por tipo ─────────────────────────────────────────
const _EXEMPLOS = {
    receita: ['Venda de Peças', 'Serviços Mecânicos', 'Venda de Óleo Queimado', 'Reboque', 'Lavagem', 'Funilaria', 'Revisão Preventiva', 'Diagnóstico'],
    despesa: ['Aluguel', 'Salários', 'Energia Elétrica', 'Água', 'Internet', 'Fornecedores', 'Impostos', 'Combustível', 'Manutenção', 'Marketing', 'Contador', 'Pró-labore'],
};

function selecionarTipo(tipo) {
    document.getElementById('tipo-receita').checked = tipo === 'receita';
    document.getElementById('tipo-despesa').checked = tipo === 'despesa';

    const lR = document.getElementById('label-receita');
    const lD = document.getElementById('label-despesa');

    if (tipo === 'receita') {
        lR.style.borderColor = '#10b981';
        lR.style.background  = 'rgba(16,185,129,.04)';
        lD.style.borderColor = '#e5e7eb';
        lD.style.background  = '';
    } else {
        lD.style.borderColor = '#ef4444';
        lD.style.background  = 'rgba(239,68,68,.04)';
        lR.style.borderColor = '#e5e7eb';
        lR.style.background  = '';
    }

    // Exemplos
    const box    = document.getElementById('exemplos-box');
    const tipoEl = document.getElementById('exemplos-tipo');
    const lista  = document.getElementById('exemplos-lista');
    const cor    = tipo === 'receita' ? '#10b981' : '#ef4444';
    const bg     = tipo === 'receita' ? 'rgba(16,185,129,.1)' : 'rgba(239,68,68,.1)';

    tipoEl.textContent = tipo;
    lista.innerHTML = _EXEMPLOS[tipo].map(ex =>
        `<button type="button"
                 style="font-size:.72rem;padding:3px 10px;border-radius:20px;border:1px solid ${cor}30;background:${bg};color:${cor};cursor:pointer;"
                 onclick="document.getElementById('pc-nome').value='${ex}'"
                 title="Clique para usar este nome">
            ${ex}
        </button>`
    ).join('');
    box.style.display = 'block';
}

// ── Menu de ações ─────────────────────────────────────────────
function abrirMenuPc(event, id, nome, qtdLancamentos) {
    event.stopPropagation();
    const menu = document.getElementById('menu-pc-global');
    menu.innerHTML = `
        <button class="mnu-item" onclick="editarPlano(${id});fecharMenuPc()">
            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M11 4H4a2 2 0 00-2 2v14a2 2 0 002 2h14a2 2 0 002-2v-7"/><path d="M18.5 2.5a2.121 2.121 0 013 3L12 15l-4 1 1-4 9.5-9.5z"/></svg>
            Editar
        </button>
        <div style="height:1px;background:#f1f5f9;margin:4px 0;"></div>
        <button class="mnu-item mnu-item--danger" onclick="excluirPlano(${id},'${nome.replace(/'/g,"\\'")}',${qtdLancamentos});fecharMenuPc()">
            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="3 6 5 6 21 6"/><path d="M19 6l-1 14H6L5 6"/><path d="M9 6V4h6v2"/></svg>
            Excluir
        </button>`;

    const btn  = event.currentTarget;
    const rect = btn.getBoundingClientRect();
    const menuW = 180;
    let top  = rect.bottom + 6;
    let left = rect.right - menuW;
    if (left < 8) left = 8;
    if (top + 110 > window.innerHeight - 8) top = rect.top - 110 - 6;
    menu.style.top           = top + 'px';
    menu.style.left          = left + 'px';
    menu.style.display       = 'flex';
    menu.style.flexDirection = 'column';
}

function fecharMenuPc() { document.getElementById('menu-pc-global').style.display = 'none'; }
document.addEventListener('click', e => {
    if (!e.target.closest('#menu-pc-global') && !e.target.closest('.btn-acao-pc')) fecharMenuPc();
});
document.addEventListener('scroll', fecharMenuPc, true);

// ── Modal ─────────────────────────────────────────────────────
function abrirModalNovo() {
    document.getElementById('modal-pc-titulo').textContent = 'Novo Plano de Conta';
    document.getElementById('form-plano').reset();
    document.getElementById('form-plano').action = '{{ route("plano-contas.store") }}';
    document.getElementById('form-plano-method').value = 'POST';
    document.getElementById('pc-ativo').checked = true;
    document.getElementById('exemplos-box').style.display = 'none';
    // Reseta visual dos botões de tipo
    ['label-receita','label-despesa'].forEach(id => {
        document.getElementById(id).style.borderColor = '#e5e7eb';
        document.getElementById(id).style.background = '';
    });
    document.getElementById('modal-plano').style.display = 'flex';
    setTimeout(() => document.getElementById('pc-nome').focus(), 100);
}

function fecharModal() {
    document.getElementById('modal-plano').style.display = 'none';
}

async function editarPlano(id) {
    document.getElementById('modal-pc-titulo').textContent = 'Editar Plano de Conta';
    document.getElementById('form-plano').action = `/plano-contas/${id}`;
    document.getElementById('form-plano-method').value = 'PUT';

    try {
        const res  = await fetch(`/plano-contas/${id}`, { headers: { 'Accept': 'application/json' } });
        const json = await res.json();
        const p    = json.dados ?? {};

        document.getElementById('pc-nome').value      = p.nome      ?? '';
        document.getElementById('pc-descricao').value = p.descricao ?? '';
        document.getElementById('pc-ativo').checked   = !!p.ativo;
        selecionarTipo(p.tipo ?? 'despesa');
    } catch(e) {
        alerta('error', 'Erro ao carregar plano.'); return;
    }

    document.getElementById('modal-plano').style.display = 'flex';
}

// ── Toggle ativo inline ───────────────────────────────────────
async function toggleAtivo(id, atual, btn) {
    const { ok, data } = await ajax(`/plano-contas/${id}/toggle`, { method: 'PATCH' });
    if (ok) {
        const novoAtivo = !atual;
        btn.className   = `ativo-toggle ${novoAtivo ? 'sim' : 'nao'}`;
        btn.innerHTML   = novoAtivo
            ? '<svg width="9" height="9" viewBox="0 0 24 24" fill="currentColor"><circle cx="12" cy="12" r="10"/></svg> Ativo'
            : '<svg width="9" height="9" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/></svg> Inativo';
        btn.setAttribute('onclick', `toggleAtivo(${id}, ${novoAtivo}, this)`);
        btn.closest('tr').style.opacity = novoAtivo ? '1' : '.55';
    } else {
        alerta('error', data.mensagem);
    }
}

// ── Excluir ───────────────────────────────────────────────────
async function excluirPlano(id, nome, qtd) {
    if (qtd > 0) {
        alerta('error', `Não é possível excluir "${nome}" pois está vinculado a ${qtd} lançamento(s).`);
        return;
    }
    const ok = await confirmarExclusao(`Excluir o plano "${nome}"?`);
    if (!ok) return;
    const { ok: s, data } = await ajax(`/plano-contas/${id}`, { method: 'DELETE' });
    if (s) { alerta('success', data.mensagem); setTimeout(() => location.reload(), 1200); }
    else   { alerta('error',   data.mensagem); }
}

// ── Submit ────────────────────────────────────────────────────
document.getElementById('form-plano')?.addEventListener('submit', async function(e) {
    e.preventDefault();

    if (!document.querySelector('input[name=tipo]:checked')) {
        alerta('warning', 'Selecione o tipo: Receita ou Despesa.');
        return;
    }

    const formData = new FormData(this);
    try {
        const res  = await fetch(this.action, {
            method: 'POST',
            headers: { 'X-CSRF-TOKEN': '{{ csrf_token() }}', 'Accept': 'application/json' },
            body: formData,
        });
        const data = await res.json();
        if (res.ok) {
            alerta('success', data.mensagem ?? 'Plano salvo!');
            fecharModal();
            setTimeout(() => location.reload(), 1500);
        } else {
            const erros = data.erros ?? data.errors ?? {};
            alerta('error', Object.values(erros).flat().join('\n') || data.mensagem || 'Erro ao salvar.');
        }
    } catch { alerta('error', 'Erro de conexão.'); }
});
</script>
@endPushOnce

@endsection
