@extends('layouts.app')
@section('title', 'Serviços')

@pushOnce('styles')
<style>
.btn-acao-svc{padding:5px 8px;border-radius:6px;border:1px solid #e5e7eb;background:#fff;cursor:pointer;color:#6b7280;transition:all .12s;display:inline-flex;align-items:center;}
.btn-acao-svc:hover{border-color:#e63946;color:#e63946;}
.modal-svc-aba{padding:11px 14px;border-bottom:2px solid transparent;font-size:.82rem;color:#6b7280;background:none;cursor:pointer;white-space:nowrap;transition:all .15s;border-left:none;border-right:none;border-top:none;}
.modal-svc-aba.ativo{border-bottom-color:#e63946;color:#e63946;font-weight:500;}
</style>
@endPushOnce

@section('content')

<div class="page-header">
    <div>
        <h1 class="page-title">Serviços</h1>
        <p class="page-subtitle">{{ $servicos->total() }} serviço(s) cadastrado(s)</p>
    </div>
    <button class="btn btn--primary" onclick="abrirModalNovoServico()">
        <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><path d="M12 5v14M5 12h14"/></svg>
        Novo Serviço
    </button>
</div>

{{-- Filtros --}}
<div class="card" style="margin-bottom:20px;">
    <div class="card__body" style="padding:16px 20px;">
        <form method="GET" style="display:flex;gap:10px;flex-wrap:wrap;align-items:flex-end;">
            <div class="form-group" style="flex:2;min-width:220px;margin:0;">
                <label class="form-label">Buscar</label>
                <input type="text" name="busca" class="form-control"
                       placeholder="Nome ou código do serviço..."
                       value="{{ request('busca') }}">
            </div>
            <div class="form-group" style="min-width:130px;margin:0;">
                <label class="form-label">Status</label>
                <select name="status" class="form-control">
                    <option value="">Todos</option>
                    <option value="ativo"   {{ request('status') === 'ativo'   ? 'selected' : '' }}>Ativo</option>
                    <option value="inativo" {{ request('status') === 'inativo' ? 'selected' : '' }}>Inativo</option>
                </select>
            </div>
            <div style="display:flex;gap:6px;align-items:flex-end;">
                <button type="submit" class="btn btn--primary btn--sm">Filtrar</button>
                <a href="{{ route('servicos.index') }}" class="btn btn--secondary btn--sm">Limpar</a>
            </div>
        </form>
    </div>
</div>

{{-- Tabela --}}
<div class="card">
    <div style="overflow-x:auto;">
        <table class="erp-table">
            <thead>
                <tr>
                    <th>Código</th>
                    <th>Título</th>
                    <th>Preço de Venda</th>
                    <th>Margem</th>
                    <th>Garantia</th>
                    <th>Comissão</th>
                    <th>Terceiros</th>
                    <th>Status</th>
                    <th style="width:50px;"></th>
                </tr>
            </thead>
            <tbody>
                @forelse($servicos as $svc)
                <tr>
                    <td>
                        <span style="font-family:'DM Mono',monospace;font-size:.8rem;color:#6b7280;">
                            {{ $svc->codigo_servico ?? '—' }}
                        </span>
                    </td>
                    <td>
                        <div style="font-weight:500;">{{ $svc->titulo }}</div>
                        @if($svc->observacoes)
                            <div style="font-size:.73rem;color:#9ca3af;max-width:280px;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;">
                                {{ $svc->observacoes }}
                            </div>
                        @endif
                    </td>
                    <td style="font-weight:600;color:#111827;">
                        R$ {{ number_format($svc->preco_venda, 2, ',', '.') }}
                        @if($svc->preco_custo > 0)
                            <div style="font-size:.72rem;color:#9ca3af;font-weight:400;">
                                Custo: R$ {{ number_format($svc->preco_custo, 2, ',', '.') }}
                            </div>
                        @endif
                    </td>
                    <td>
                        @if($svc->margem_lucro > 0)
                            <span class="badge badge--green">{{ number_format($svc->margem_lucro, 1) }}%</span>
                        @else
                            <span style="color:#d1d5db;">—</span>
                        @endif
                    </td>
                    <td>
                        @if($svc->garantia_dias > 0)
                            <span style="font-size:.83rem;">{{ $svc->garantia_dias }} dia(s)</span>
                        @else
                            <span style="color:#d1d5db;">—</span>
                        @endif
                    </td>
                    <td>
                        @if($svc->permite_comissao && $svc->percentual_comissao > 0)
                            <span class="badge badge--blue">{{ number_format($svc->percentual_comissao, 1) }}%</span>
                        @else
                            <span style="color:#d1d5db;">—</span>
                        @endif
                    </td>
                    <td>
                        @if($svc->servico_terceiros)
                            <span class="badge badge--amber">Terceiros</span>
                        @else
                            <span style="font-size:.78rem;color:#9ca3af;">Próprio</span>
                        @endif
                    </td>
                    <td>
                        @if($svc->status === 'ativo')
                            <span class="badge badge--green">Ativo</span>
                        @else
                            <span class="badge badge--gray">Inativo</span>
                        @endif
                    </td>
                    <td>
                        <button class="btn-acao-svc"
                                onclick="abrirMenuServico(event, {{ $svc->id }}, '{{ addslashes($svc->titulo) }}')"
                                title="Ações">
                            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <circle cx="12" cy="5" r="1"/><circle cx="12" cy="12" r="1"/><circle cx="12" cy="19" r="1"/>
                            </svg>
                        </button>
                    </td>
                </tr>
                @empty
                <tr>
                    <td colspan="9" style="text-align:center;padding:48px;color:#9ca3af;">
                        <svg width="40" height="40" viewBox="0 0 24 24" fill="none" stroke="#d1d5db" stroke-width="1.5" style="margin:0 auto 12px;display:block;">
                            <path d="M14.7 6.3a1 1 0 000 1.4l1.6 1.6a1 1 0 001.4 0l3.77-3.77a6 6 0 01-7.94 7.94l-6.91 6.91a2.12 2.12 0 01-3-3l6.91-6.91a6 6 0 017.94-7.94l-3.76 3.76z"/>
                        </svg>
                        Nenhum serviço cadastrado.
                        <button class="btn btn--primary btn--sm" style="margin-top:12px;display:block;margin-left:auto;margin-right:auto;"
                                onclick="abrirModalNovoServico()">
                            Cadastrar primeiro serviço
                        </button>
                    </td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    {{-- Paginação --}}
    @if($servicos->hasPages())
    <div style="padding:16px 20px;border-top:1px solid #f1f5f9;display:flex;align-items:center;justify-content:space-between;gap:12px;flex-wrap:wrap;">
        <span style="font-size:.82rem;color:#9ca3af;">
            Exibindo {{ $servicos->firstItem() }}–{{ $servicos->lastItem() }} de {{ $servicos->total() }}
        </span>
        <div style="display:flex;gap:4px;">
            @if($servicos->onFirstPage())
                <span class="btn btn--secondary btn--sm" style="opacity:.4;cursor:default;">‹ Anterior</span>
            @else
                <a href="{{ $servicos->previousPageUrl() }}" class="btn btn--secondary btn--sm">‹ Anterior</a>
            @endif
            @foreach($servicos->getUrlRange(max(1,$servicos->currentPage()-2), min($servicos->lastPage(),$servicos->currentPage()+2)) as $page => $url)
                @if($page == $servicos->currentPage())
                    <span class="btn btn--primary btn--sm">{{ $page }}</span>
                @else
                    <a href="{{ $url }}" class="btn btn--secondary btn--sm">{{ $page }}</a>
                @endif
            @endforeach
            @if($servicos->hasMorePages())
                <a href="{{ $servicos->nextPageUrl() }}" class="btn btn--secondary btn--sm">Próximo ›</a>
            @else
                <span class="btn btn--secondary btn--sm" style="opacity:.4;cursor:default;">Próximo ›</span>
            @endif
        </div>
    </div>
    @endif
</div>

{{-- Menu global de ações --}}
<div id="menu-svc-global" style="display:none;position:fixed;z-index:9999;background:#fff;border:1px solid #e5e7eb;border-radius:10px;box-shadow:0 8px 28px rgba(0,0,0,.13);padding:4px;min-width:200px;"></div>

{{-- Modal Novo/Editar Serviço --}}
<div id="modal-servico"
     style="display:none;position:fixed;inset:0;background:rgba(0,0,0,.5);z-index:900;align-items:flex-start;justify-content:center;overflow-y:auto;padding:20px;">
    <div style="background:#fff;border-radius:16px;width:760px;max-width:98vw;margin:auto;box-shadow:0 24px 64px rgba(0,0,0,.2);">

        {{-- Header --}}
        <div style="display:flex;align-items:center;justify-content:space-between;padding:20px 24px;border-bottom:1px solid #e5e7eb;position:sticky;top:0;background:#fff;z-index:10;border-radius:16px 16px 0 0;">
            <h2 id="modal-svc-titulo" style="font-size:1.1rem;font-weight:600;">Novo Serviço</h2>
            <button onclick="fecharModalServico()"
                    style="padding:6px;border-radius:8px;color:#9ca3af;"
                    onmouseover="this.style.background='#f3f4f6'" onmouseout="this.style.background='none'">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M18 6L6 18M6 6l12 12"/></svg>
            </button>
        </div>

        {{-- Abas --}}
        <div style="display:flex;padding:0 20px;border-bottom:1px solid #e5e7eb;overflow-x:auto;">
            @foreach([
                ['svc-aba-dados',     'Dados do Serviço'],
                ['svc-aba-comissao',  'Comissão'],
                ['svc-aba-valores',   'Valores'],
                ['svc-aba-obs',       'Observações'],
            ] as [$id, $label])
            <button class="modal-svc-aba {{ $id === 'svc-aba-dados' ? 'ativo' : '' }}"
                    data-svc-aba="{{ $id }}"
                    onclick="abrirAbaSvc('{{ $id }}')">
                {{ $label }}
            </button>
            @endforeach
        </div>

        {{-- Form --}}
        <form id="form-servico" method="POST">
            @csrf
            <input type="hidden" name="_method" id="form-servico-method" value="POST">

            <div style="padding:22px 24px;max-height:70vh;overflow-y:auto;">

                {{-- ── ABA: DADOS DO SERVIÇO ── --}}
                <div id="svc-aba-dados" class="svc-aba-conteudo">

                    <div style="display:flex;align-items:center;gap:12px;margin-bottom:18px;padding:12px 14px;background:#f9fafb;border-radius:10px;">
                        <label style="font-size:.875rem;font-weight:500;color:#374151;flex:1;">Status do Serviço</label>
                        <select name="status" id="svc-status" class="form-control" style="width:120px;">
                            <option value="ativo">✅ Ativo</option>
                            <option value="inativo">⏸ Inativo</option>
                        </select>
                    </div>

                    <div style="display:grid;grid-template-columns:1fr 1fr;gap:14px;">

                        <div class="form-group" style="grid-column:1/-1;">
                            <label class="form-label required">Título do Serviço</label>
                            <input type="text" name="titulo" id="svc-titulo" class="form-control"
                                   placeholder="Ex: Troca de óleo e filtro, Alinhamento e balanceamento..."
                                   maxlength="200" required>
                        </div>

                        <div class="form-group">
                            <label class="form-label">Código do Serviço</label>
                            <input type="text" name="codigo_servico" id="svc-codigo" class="form-control"
                                   placeholder="Ex: SVC001" maxlength="50">
                        </div>

                        <div class="form-group">
                            <label class="form-label">Tempo de Garantia (dias)</label>
                            <input type="number" name="garantia_dias" id="svc-garantia" class="form-control"
                                   value="0" min="0" placeholder="0 = sem garantia">
                        </div>

                        <div class="form-group" style="grid-column:1/-1;">
                            <label style="display:flex;align-items:center;gap:10px;cursor:pointer;padding:12px 14px;background:#f9fafb;border-radius:10px;border:1px solid #f1f5f9;">
                                <input type="checkbox" name="servico_terceiros" id="svc-terceiros" value="1"
                                       style="width:16px;height:16px;accent-color:#e63946;">
                                <div>
                                    <span style="font-size:.875rem;font-weight:500;color:#374151;display:block;">Serviço de Terceiros</span>
                                    <span style="font-size:.75rem;color:#9ca3af;">Marque se este serviço é executado por um fornecedor externo</span>
                                </div>
                            </label>
                        </div>

                    </div>
                </div>

                {{-- ── ABA: COMISSÃO ── --}}
                <div id="svc-aba-comissao" class="svc-aba-conteudo" style="display:none;">

                    <div style="margin-bottom:18px;">
                        <label style="display:flex;align-items:center;gap:10px;cursor:pointer;padding:14px 16px;background:#f9fafb;border-radius:10px;border:1px solid #f1f5f9;">
                            <input type="checkbox" name="permite_comissao" id="svc-permite-comissao" value="1"
                                   style="width:16px;height:16px;accent-color:#e63946;"
                                   onchange="toggleComissao(this.checked)">
                            <div>
                                <span style="font-size:.875rem;font-weight:500;color:#374151;display:block;">Permitir comissão para técnico</span>
                                <span style="font-size:.75rem;color:#9ca3af;">Ao ativar, o técnico receberá comissão ao realizar este serviço</span>
                            </div>
                        </label>
                    </div>

                    <div id="comissao-campos" style="display:none;">
                        <div class="form-group" style="max-width:280px;">
                            <label class="form-label">Percentual de Comissão (%)</label>
                            <div style="position:relative;">
                                <input type="number" name="percentual_comissao" id="svc-percentual-comissao"
                                       class="form-control" step="0.01" min="0" max="100"
                                       placeholder="0.00" style="padding-right:36px;">
                                <span style="position:absolute;right:12px;top:50%;transform:translateY(-50%);font-size:.8rem;color:#9ca3af;">%</span>
                            </div>
                        </div>
                    </div>

                    <div style="background:rgba(59,130,246,.06);border:1px solid rgba(59,130,246,.15);border-radius:10px;padding:14px 16px;margin-top:16px;">
                        <p style="font-size:.82rem;color:#374151;font-weight:500;margin-bottom:4px;">ℹ️ Como funciona a comissão</p>
                        <p style="font-size:.78rem;color:#6b7280;line-height:1.6;">
                            A comissão é calculada sobre o valor de venda do serviço. Por exemplo, se o serviço vale R$ 200,00 e a comissão é de 10%, o técnico receberá R$ 20,00 pela execução.
                        </p>
                    </div>
                </div>

                {{-- ── ABA: VALORES ── --}}
                <div id="svc-aba-valores" class="svc-aba-conteudo" style="display:none;">
                    <div style="display:grid;grid-template-columns:repeat(3,1fr);gap:14px;">

                        <div class="form-group">
                            <label class="form-label">Preço de Custo (R$)</label>
                            <input type="text" name="preco_custo" id="svc-preco-custo" class="form-control"
                                   placeholder="0,00" oninput="mascararMoeda(this)" onblur="calcularMargemSvc()">
                        </div>

                        <div class="form-group">
                            <label class="form-label">Preço de Venda (R$)</label>
                            <input type="text" name="preco_venda" id="svc-preco-venda" class="form-control"
                                   placeholder="0,00" oninput="mascararMoeda(this)" onblur="calcularMargemSvc()">
                        </div>

                        <div class="form-group">
                            <label class="form-label">Margem de Lucro (%)</label>
                            <input type="number" name="margem_lucro" id="svc-margem" class="form-control"
                                   placeholder="0.00" step="0.01" onblur="calcularVendaSvc()">
                        </div>

                        <div class="form-group">
                            <label class="form-label">Cashback (%)</label>
                            <input type="number" name="cashback_percentual" id="svc-cashback" class="form-control"
                                   placeholder="Regra global" step="0.01" min="0" max="100">
                            <span style="font-size:.72rem;color:#9ca3af;">Vazio = usa regra global</span>
                        </div>

                        <div class="form-group">
                            <label class="form-label">Frete (R$)</label>
                            <input type="text" name="frete" id="svc-frete" class="form-control"
                                   placeholder="0,00" oninput="mascararMoeda(this)">
                        </div>

                        <div class="form-group">
                            <label class="form-label">Acréscimos (R$)</label>
                            <input type="text" name="acrescimos" id="svc-acrescimos" class="form-control"
                                   placeholder="0,00" oninput="mascararMoeda(this)">
                        </div>

                    </div>

                    {{-- Resumo de preço --}}
                    <div id="resumo-preco-svc" style="display:none;margin-top:16px;padding:14px 16px;background:#f9fafb;border-radius:10px;border:1px solid #f1f5f9;">
                        <div style="display:grid;grid-template-columns:1fr 1fr 1fr;gap:12px;text-align:center;">
                            <div>
                                <div style="font-size:.7rem;color:#9ca3af;text-transform:uppercase;letter-spacing:.05em;">Custo</div>
                                <div id="res-custo" style="font-size:1rem;font-weight:600;color:#374151;">R$ 0,00</div>
                            </div>
                            <div style="border-left:1px solid #e5e7eb;border-right:1px solid #e5e7eb;">
                                <div style="font-size:.7rem;color:#9ca3af;text-transform:uppercase;letter-spacing:.05em;">Margem</div>
                                <div id="res-margem" style="font-size:1rem;font-weight:600;color:#10b981;">0%</div>
                            </div>
                            <div>
                                <div style="font-size:.7rem;color:#9ca3af;text-transform:uppercase;letter-spacing:.05em;">Venda</div>
                                <div id="res-venda" style="font-size:1rem;font-weight:600;color:#e63946;">R$ 0,00</div>
                            </div>
                        </div>
                    </div>
                </div>

                {{-- ── ABA: OBSERVAÇÕES ── --}}
                <div id="svc-aba-obs" class="svc-aba-conteudo" style="display:none;">
                    <div class="form-group">
                        <label class="form-label">Descrição / Observações</label>
                        <textarea name="observacoes" id="svc-observacoes" class="form-control" rows="9"
                                  placeholder="Descreva o serviço, procedimentos, materiais utilizados..."></textarea>
                    </div>
                </div>

            </div>

            {{-- Footer --}}
            <div style="display:flex;align-items:center;justify-content:flex-end;gap:10px;padding:14px 24px;border-top:1px solid #e5e7eb;background:#fff;border-radius:0 0 16px 16px;">
                <button type="button" class="btn btn--secondary" onclick="fecharModalServico()">Cancelar</button>
                <button type="submit" class="btn btn--primary">
                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><polyline points="20 6 9 17 4 12"/></svg>
                    Salvar Serviço
                </button>
            </div>
        </form>
    </div>
</div>

@pushOnce('scripts')
<script>
// ── Menu de ações global ──────────────────────────────────────
function abrirMenuServico(event, id, titulo) {
    event.stopPropagation();
    const menu = document.getElementById('menu-svc-global');
    menu.innerHTML = `
        <button class="mnu-item" onclick="editarServico(${id});fecharMenuSvc()">
            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M11 4H4a2 2 0 00-2 2v14a2 2 0 002 2h14a2 2 0 002-2v-7"/><path d="M18.5 2.5a2.121 2.121 0 013 3L12 15l-4 1 1-4 9.5-9.5z"/></svg>
            Editar
        </button>
        <button class="mnu-item" onclick="duplicarServico(${id},'${titulo.replace(/'/g,"\\'")}');fecharMenuSvc()">
            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="9" y="9" width="13" height="13" rx="2"/><path d="M5 15H4a2 2 0 01-2-2V4a2 2 0 012-2h9a2 2 0 012 2v1"/></svg>
            Duplicar
        </button>
        <button class="mnu-item" onclick="abrirOsComServico(${id});fecharMenuSvc()">
            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M14.7 6.3a1 1 0 000 1.4l1.6 1.6a1 1 0 001.4 0l3.77-3.77a6 6 0 01-7.94 7.94l-6.91 6.91a2.12 2.12 0 01-3-3l6.91-6.91a6 6 0 017.94-7.94l-3.76 3.76z"/></svg>
            Abrir OS
        </button>
        <div style="height:1px;background:#f1f5f9;margin:4px 0;"></div>
        <button class="mnu-item mnu-item--danger" onclick="excluirServico(${id},'${titulo.replace(/'/g,"\\'")}');fecharMenuSvc()">
            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="3 6 5 6 21 6"/><path d="M19 6l-1 14H6L5 6"/><path d="M9 6V4h6v2"/></svg>
            Excluir
        </button>`;

    const btn  = event.currentTarget;
    const rect = btn.getBoundingClientRect();
    const menuW = 200;
    let top  = rect.bottom + 6;
    let left = rect.right - menuW;
    if (left < 8) left = 8;
    if (top + 200 > window.innerHeight - 8) top = rect.top - 200 - 6;
    menu.style.top           = top + 'px';
    menu.style.left          = left + 'px';
    menu.style.display       = 'flex';
    menu.style.flexDirection = 'column';
}

function fecharMenuSvc() { document.getElementById('menu-svc-global').style.display = 'none'; }
document.addEventListener('click', e => {
    if (!e.target.closest('#menu-svc-global') && !e.target.closest('.btn-acao-svc')) fecharMenuSvc();
});
document.addEventListener('scroll', fecharMenuSvc, true);

// ── Modal ─────────────────────────────────────────────────────
function abrirModalNovoServico() {
    document.getElementById('modal-svc-titulo').textContent = 'Novo Serviço';
    document.getElementById('form-servico').reset();
    document.getElementById('form-servico').action = '{{ route("servicos.store") }}';
    document.getElementById('form-servico-method').value = 'POST';
    document.getElementById('comissao-campos').style.display = 'none';
    document.getElementById('resumo-preco-svc').style.display = 'none';
    document.getElementById('modal-servico').style.display = 'flex';
    abrirAbaSvc('svc-aba-dados');
    document.getElementById('svc-titulo').focus();
}

function fecharModalServico() {
    document.getElementById('modal-servico').style.display = 'none';
}

async function editarServico(id) {
    document.getElementById('modal-svc-titulo').textContent = 'Editar Serviço';
    document.getElementById('form-servico').action = `/servicos/${id}`;
    document.getElementById('form-servico-method').value = 'PUT';
    document.getElementById('modal-servico').style.display = 'flex';
    abrirAbaSvc('svc-aba-dados');

    try {
        const res  = await fetch(`/servicos/${id}`, { headers: { 'Accept': 'application/json' } });
        const json = await res.json();
        const s    = json.dados ?? json;

        document.getElementById('svc-status').value          = s.status             ?? 'ativo';
        document.getElementById('svc-titulo').value          = s.titulo             ?? '';
        document.getElementById('svc-codigo').value          = s.codigo_servico     ?? '';
        document.getElementById('svc-garantia').value        = s.garantia_dias      ?? 0;
        document.getElementById('svc-terceiros').checked     = !!s.servico_terceiros;
        document.getElementById('svc-permite-comissao').checked = !!s.permite_comissao;
        document.getElementById('svc-percentual-comissao').value = s.percentual_comissao ?? '';
        document.getElementById('svc-preco-custo').value     = s.preco_custo ? parseFloat(s.preco_custo).toFixed(2).replace('.',',') : '';
        document.getElementById('svc-preco-venda').value     = s.preco_venda ? parseFloat(s.preco_venda).toFixed(2).replace('.',',') : '';
        document.getElementById('svc-margem').value          = s.margem_lucro      ?? '';
        document.getElementById('svc-cashback').value        = s.cashback_percentual ?? '';
        document.getElementById('svc-frete').value           = s.frete ? parseFloat(s.frete).toFixed(2).replace('.',',') : '';
        document.getElementById('svc-acrescimos').value      = s.acrescimos ? parseFloat(s.acrescimos).toFixed(2).replace('.',',') : '';
        document.getElementById('svc-observacoes').value     = s.observacoes       ?? '';

        toggleComissao(!!s.permite_comissao);
        atualizarResumoPrecosvc();
    } catch(e) {
        alerta('error', 'Erro ao carregar dados do serviço.');
        fecharModalServico();
    }
}

// ── Abas do modal ─────────────────────────────────────────────
function abrirAbaSvc(abaId) {
    document.querySelectorAll('.modal-svc-aba').forEach(a => a.classList.remove('ativo'));
    document.querySelectorAll('.svc-aba-conteudo').forEach(c => c.style.display = 'none');
    document.querySelector(`[data-svc-aba="${abaId}"]`)?.classList.add('ativo');
    document.getElementById(abaId).style.display = 'block';
}

// ── Toggle comissão ───────────────────────────────────────────
function toggleComissao(ativo) {
    document.getElementById('comissao-campos').style.display = ativo ? 'block' : 'none';
}

// ── Cálculo de margem ─────────────────────────────────────────
function calcularMargemSvc() {
    const c = parseFloat(document.getElementById('svc-preco-custo').value.replace(',','.')) || 0;
    const v = parseFloat(document.getElementById('svc-preco-venda').value.replace(',','.')) || 0;
    if (c > 0 && v > 0) {
        document.getElementById('svc-margem').value = ((v - c) / c * 100).toFixed(2);
    }
    atualizarResumoPrecosvc();
}

function calcularVendaSvc() {
    const c  = parseFloat(document.getElementById('svc-preco-custo').value.replace(',','.')) || 0;
    const m  = parseFloat(document.getElementById('svc-margem').value) || 0;
    const el = document.getElementById('svc-preco-venda');
    if (c > 0 && m > 0 && !el.value) {
        el.value = (c * (1 + m / 100)).toFixed(2).replace('.', ',');
    }
    atualizarResumoPrecosvc();
}

function atualizarResumoPrecosvc() {
    const c = parseFloat(document.getElementById('svc-preco-custo').value.replace(',','.')) || 0;
    const v = parseFloat(document.getElementById('svc-preco-venda').value.replace(',','.')) || 0;
    const m = c > 0 && v > 0 ? ((v - c) / c * 100).toFixed(1) : 0;
    const resumo = document.getElementById('resumo-preco-svc');

    if (c > 0 || v > 0) {
        resumo.style.display = 'block';
        document.getElementById('res-custo').textContent  = 'R$ ' + c.toFixed(2).replace('.',',');
        document.getElementById('res-venda').textContent  = 'R$ ' + v.toFixed(2).replace('.',',');
        document.getElementById('res-margem').textContent = m + '%';
        document.getElementById('res-margem').style.color = m > 0 ? '#10b981' : '#e63946';
    } else {
        resumo.style.display = 'none';
    }
}

// ── Ações ─────────────────────────────────────────────────────
async function duplicarServico(id, titulo) {
    const ok = await Swal.fire({
        icon: 'question',
        title: 'Duplicar serviço?',
        text: `Será criada uma cópia de "${titulo}".`,
        showCancelButton: true,
        confirmButtonText: 'Duplicar',
        cancelButtonText: 'Cancelar',
        confirmButtonColor: '#e63946',
    });
    if (!ok.isConfirmed) return;
    const { ok: s, data } = await ajax(`/servicos/${id}/duplicar`, { method: 'POST' });
    if (s) { alerta('success', data.mensagem); setTimeout(() => location.reload(), 1200); }
    else   { alerta('error', data.mensagem); }
}

function abrirOsComServico(id) {
    window.location.href = `/ordens-servico?servico_id=${id}`;
}

async function excluirServico(id, titulo) {
    const ok = await confirmarExclusao(`Excluir o serviço "${titulo}"?`);
    if (!ok) return;
    const { ok: s, data } = await ajax(`/servicos/${id}`, { method: 'DELETE' });
    if (s) { alerta('success', data.mensagem); setTimeout(() => location.reload(), 1200); }
    else   { alerta('error', data.mensagem); }
}

// ── Submit ─────────────────────────────────────────────────────
document.getElementById('form-servico')?.addEventListener('submit', async function(e) {
    e.preventDefault();
    const formData = new FormData(this);
    // Converte vírgula para ponto
    ['preco_custo','preco_venda','frete','acrescimos'].forEach(c => {
        const v = formData.get(c); if (v) formData.set(c, v.replace(',','.'));
    });
    try {
        const res  = await fetch(this.action, {
            method: 'POST',
            headers: { 'X-CSRF-TOKEN': '{{ csrf_token() }}', 'Accept': 'application/json' },
            body: formData,
        });
        const data = await res.json();
        if (res.ok) {
            alerta('success', data.mensagem ?? 'Serviço salvo com sucesso!');
            fecharModalServico();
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
