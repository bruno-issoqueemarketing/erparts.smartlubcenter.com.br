@extends('layouts.app')
@section('title', 'Permissões')

@pushOnce('styles')
<style>
.perm-card{background:#fff;border:1px solid #e5e7eb;border-radius:12px;padding:0;overflow:hidden;transition:box-shadow .15s;}
.perm-card:hover{box-shadow:0 4px 16px rgba(0,0,0,.07);}
.perm-card__header{padding:16px 18px;border-bottom:1px solid #f1f5f9;display:flex;align-items:flex-start;gap:12px;}
.perm-card__body{padding:14px 18px;}
.perm-card__footer{padding:10px 18px;border-top:1px solid #f9fafb;background:#fafafa;display:flex;align-items:center;justify-content:space-between;gap:8px;}
.modulo-chip{display:inline-block;padding:2px 8px;border-radius:6px;font-size:.68rem;font-weight:600;margin:2px;background:#f1f5f9;color:#374151;}
.modulo-chip.config{background:rgba(230,57,70,.1);color:#e63946;}
.grupo-titulo{font-size:.72rem;font-weight:700;text-transform:uppercase;letter-spacing:.07em;color:#9ca3af;margin:16px 0 8px;padding-bottom:6px;border-bottom:1px solid #f1f5f9;}
.grupo-titulo:first-child{margin-top:0;}
.modulo-item{display:flex;align-items:flex-start;gap:10px;padding:8px 12px;border:1px solid #e5e7eb;border-radius:8px;cursor:pointer;transition:all .12s;margin-bottom:6px;}
.modulo-item:hover{border-color:#e63946;background:#fff5f5;}
.modulo-item input[type=checkbox]{margin-top:2px;accent-color:#e63946;width:15px;height:15px;flex-shrink:0;}
.modulo-item.checado{border-color:#e63946;background:#fff5f5;}
.modulo-item.config-item{border-style:dashed;border-color:#e63946;}
.selecionar-todos{font-size:.75rem;color:#e63946;cursor:pointer;background:none;border:none;padding:0;text-decoration:underline;}
.usuarios-list{display:flex;flex-wrap:wrap;gap:4px;}
.usr-mini{width:26px;height:26px;border-radius:50%;background:rgba(230,57,70,.12);display:inline-flex;align-items:center;justify-content:center;font-size:.62rem;font-weight:700;color:#e63946;border:2px solid #fff;box-shadow:0 0 0 1px rgba(230,57,70,.2);}
</style>
@endPushOnce

@section('content')

<div class="page-header">
    <div>
        <h1 class="page-title">Permissões</h1>
        <p class="page-subtitle">{{ $permissoes->count() }} perfil(s) de acesso cadastrado(s)</p>
    </div>
    <button class="btn btn--primary" onclick="abrirModalNovaPermissao()">
        <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><path d="M12 5v14M5 12h14"/></svg>
        Nova Permissão
    </button>
</div>

{{-- Cards --}}
<div style="display:grid;grid-template-columns:repeat(auto-fill,minmax(340px,1fr));gap:18px;">
    @forelse($permissoes as $perm)
    <div class="perm-card">
        <div class="perm-card__header">
            <div style="width:40px;height:40px;border-radius:10px;background:rgba(230,57,70,.1);display:flex;align-items:center;justify-content:center;flex-shrink:0;">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="#e63946" stroke-width="2">
                    <rect x="3" y="11" width="18" height="11" rx="2" ry="2"/>
                    <path d="M7 11V7a5 5 0 0110 0v4"/>
                </svg>
            </div>
            <div style="flex:1;min-width:0;">
                <div style="display:flex;align-items:center;gap:8px;flex-wrap:wrap;">
                    <h3 style="font-size:.92rem;font-weight:600;">{{ $perm->nome }}</h3>
                    <span style="font-size:.7rem;background:#f1f5f9;padding:2px 8px;border-radius:10px;color:#6b7280;">
                        {{ count($perm->modulos ?? []) }} módulo(s)
                    </span>
                </div>
                @if($perm->descricao)
                    <p style="font-size:.77rem;color:#9ca3af;margin-top:2px;">{{ $perm->descricao }}</p>
                @endif
            </div>
        </div>

        <div class="perm-card__body">
            {{-- Módulos como chips --}}
            @php
                $todosModulos = collect($modulos)->flatMap(fn($m) => $m)->keyBy('slug');
                $modulosPerm  = $perm->modulos ?? [];
            @endphp

            @if(count($modulosPerm) > 0)
                <div style="margin-bottom:12px;">
                    @foreach($modulosPerm as $slug)
                        @php $m = $todosModulos[$slug] ?? null @endphp
                        @if($m)
                            <span class="modulo-chip {{ $slug === 'configuracao_erp' ? 'config' : '' }}">
                                {{ $m['nome'] }}
                            </span>
                        @endif
                    @endforeach
                </div>
            @else
                <p style="font-size:.78rem;color:#d1d5db;margin-bottom:12px;">Nenhum módulo liberado.</p>
            @endif

            {{-- Usuários vinculados --}}
            @if($perm->usuarios_count > 0)
                <div style="border-top:1px solid #f9fafb;padding-top:10px;display:flex;align-items:center;gap:8px;">
                    <div class="usuarios-list">
                        @foreach($perm->usuarios()->with([])->limit(5)->get() as $usr)
                            <div class="usr-mini" title="{{ $usr->nome_completo }}">
                                {{ strtoupper(substr($usr->nome_completo, 0, 2)) }}
                            </div>
                        @endforeach
                        @if($perm->usuarios_count > 5)
                            <div class="usr-mini" style="background:#e5e7eb;color:#6b7280;">
                                +{{ $perm->usuarios_count - 5 }}
                            </div>
                        @endif
                    </div>
                    <span style="font-size:.75rem;color:#9ca3af;">
                        {{ $perm->usuarios_count }} usuário(s)
                    </span>
                </div>
            @else
                <p style="font-size:.75rem;color:#d1d5db;border-top:1px solid #f9fafb;padding-top:10px;">
                    Nenhum usuário vinculado
                </p>
            @endif
        </div>

        <div class="perm-card__footer">
            <div style="display:flex;gap:6px;">
                <button class="btn btn--secondary btn--sm" onclick="editarPermissao({{ $perm->id }})">
                    <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M11 4H4a2 2 0 00-2 2v14a2 2 0 002 2h14a2 2 0 002-2v-7"/><path d="M18.5 2.5a2.121 2.121 0 013 3L12 15l-4 1 1-4 9.5-9.5z"/></svg>
                    Editar
                </button>
                <button class="btn btn--secondary btn--sm" onclick="duplicarPermissao({{ $perm->id }}, '{{ addslashes($perm->nome) }}')">
                    <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="9" y="9" width="13" height="13" rx="2"/><path d="M5 15H4a2 2 0 01-2-2V4a2 2 0 012-2h9a2 2 0 012 2v1"/></svg>
                    Duplicar
                </button>
            </div>
            <button class="btn btn--ghost btn--sm btn--icon" style="color:#e63946;"
                    onclick="excluirPermissao({{ $perm->id }}, '{{ addslashes($perm->nome) }}', {{ $perm->usuarios_count }})"
                    title="Excluir permissão">
                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="3 6 5 6 21 6"/><path d="M19 6l-1 14H6L5 6"/><path d="M9 6V4h6v2"/></svg>
            </button>
        </div>
    </div>
    @empty
    <div style="grid-column:1/-1;text-align:center;padding:60px;color:#9ca3af;">
        <svg width="48" height="48" viewBox="0 0 24 24" fill="none" stroke="#d1d5db" stroke-width="1.5" style="margin:0 auto 16px;display:block;">
            <rect x="3" y="11" width="18" height="11" rx="2" ry="2"/>
            <path d="M7 11V7a5 5 0 0110 0v4"/>
        </svg>
        <p style="font-size:.95rem;margin-bottom:16px;">Nenhuma permissão cadastrada.</p>
        <button class="btn btn--primary" onclick="abrirModalNovaPermissao()">Criar primeira permissão</button>
    </div>
    @endforelse
</div>

{{-- Modal Permissão --}}
<div id="modal-permissao"
     style="display:none;position:fixed;inset:0;background:rgba(0,0,0,.5);z-index:900;align-items:center;justify-content:center;padding:20px;">
    <div style="background:#fff;border-radius:16px;width:820px;max-width:98vw;max-height:90vh;box-shadow:0 24px 64px rgba(0,0,0,.2);display:flex;flex-direction:column;">

        {{-- Header --}}
        <div style="display:flex;align-items:center;justify-content:space-between;padding:20px 24px;border-bottom:1px solid #e5e7eb;border-radius:16px 16px 0 0;flex-shrink:0;">
            <div>
                <h2 id="modal-perm-titulo" style="font-size:1.1rem;font-weight:600;">Nova Permissão</h2>
                <p style="font-size:.78rem;color:#9ca3af;margin-top:2px;">Selecione os módulos que este perfil pode acessar</p>
            </div>
            <button type="button" onclick="fecharModalPermissao()" style="padding:6px;border-radius:8px;color:#9ca3af;background:none;border:none;cursor:pointer;"
                    onmouseover="this.style.background='#f3f4f6'" onmouseout="this.style.background='none'">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M18 6L6 18M6 6l12 12"/></svg>
            </button>
        </div>

        {{-- ID oculto da permissão em edição --}}
        <input type="hidden" id="perm-id" value="">

        <div style="display:grid;grid-template-columns:280px 1fr;gap:0;flex:1;min-height:0;overflow:hidden;">

            {{-- Coluna esquerda: nome + desc --}}
            <div style="padding:22px 20px;border-right:1px solid #f1f5f9;overflow-y:auto;background:#fafafa;">

                <div class="form-group" style="margin-bottom:16px;">
                    <label class="form-label required">Nome do Perfil</label>
                    <input type="text" id="perm-nome" class="form-control"
                           placeholder="Ex: Vendedor, Técnico..." maxlength="100">
                </div>

                <div class="form-group" style="margin-bottom:20px;">
                    <label class="form-label">Descrição</label>
                    <textarea id="perm-descricao" class="form-control" rows="3"
                              placeholder="Descreva quando usar este perfil..."></textarea>
                </div>

                {{-- Resumo selecionados --}}
                <div style="background:#fff;border:1px solid #e5e7eb;border-radius:10px;padding:12px;">
                    <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:8px;">
                        <span style="font-size:.75rem;font-weight:600;color:#374151;">Módulos selecionados</span>
                        <span id="contador-modulos" style="font-size:.72rem;background:#e63946;color:#fff;padding:1px 8px;border-radius:10px;font-weight:600;">0</span>
                    </div>
                    <div id="resumo-modulos" style="font-size:.73rem;color:#9ca3af;line-height:1.8;">
                        Nenhum módulo selecionado
                    </div>
                </div>

                {{-- Perfis rápidos --}}
                <div style="margin-top:16px;">
                    <p style="font-size:.72rem;font-weight:600;color:#9ca3af;text-transform:uppercase;letter-spacing:.05em;margin-bottom:8px;">Perfis rápidos</p>
                    <div style="display:flex;flex-direction:column;gap:6px;">
                        <button type="button" class="btn btn--secondary btn--sm" onclick="aplicarPerfilRapido('vendedor')" style="text-align:left;justify-content:flex-start;">
                            🛒 Vendedor
                        </button>
                        <button type="button" class="btn btn--secondary btn--sm" onclick="aplicarPerfilRapido('tecnico')" style="text-align:left;justify-content:flex-start;">
                            🔧 Técnico
                        </button>
                        <button type="button" class="btn btn--secondary btn--sm" onclick="aplicarPerfilRapido('financeiro')" style="text-align:left;justify-content:flex-start;">
                            💰 Financeiro
                        </button>
                        <button type="button" class="btn btn--secondary btn--sm" onclick="aplicarPerfilRapido('admin')" style="text-align:left;justify-content:flex-start;">
                            ⚙️ Administrador
                        </button>
                    </div>
                </div>

            </div>

            {{-- Coluna direita: checkboxes de módulos --}}
            <div style="padding:22px 24px;overflow-y:auto;">

                @foreach($modulos as $grupo => $itens)
                <p class="grupo-titulo">{{ $grupo }}</p>

                <div style="display:flex;justify-content:flex-end;margin-bottom:6px;">
                    <button type="button" class="selecionar-todos" onclick="selecionarGrupo('{{ $grupo }}', true)">
                        Marcar todos
                    </button>
                    &nbsp;·&nbsp;
                    <button type="button" class="selecionar-todos" onclick="selecionarGrupo('{{ $grupo }}', false)">
                        Desmarcar
                    </button>
                </div>

                @foreach($itens as $mod)
                <label class="modulo-item {{ $mod['slug'] === 'configuracao_erp' ? 'config-item' : '' }}"
                       data-grupo="{{ $grupo }}"
                       id="label-{{ $mod['slug'] }}">
                    <input type="checkbox"
                           value="{{ $mod['slug'] }}"
                           class="modulo-checkbox"
                           onchange="atualizarResumo(); atualizarEstiloItem(this);">
                    <div style="flex:1;">
                        <div style="font-size:.83rem;font-weight:500;color:#374151;display:flex;align-items:center;gap:6px;">
                            {{ $mod['nome'] }}
                            @if($mod['slug'] === 'configuracao_erp')
                                <span style="font-size:.65rem;background:#e63946;color:#fff;padding:1px 6px;border-radius:10px;">Admin</span>
                            @endif
                        </div>
                        <div style="font-size:.73rem;color:#9ca3af;margin-top:1px;">{{ $mod['desc'] }}</div>
                    </div>
                </label>
                @endforeach
                @endforeach

            </div>
        </div>

        {{-- Footer --}}
        <div style="display:flex;align-items:center;justify-content:flex-end;gap:10px;padding:14px 24px;border-top:1px solid #e5e7eb;background:#fff;border-radius:0 0 16px 16px;flex-shrink:0;">
            <button type="button" class="btn btn--secondary" onclick="fecharModalPermissao()">Cancelar</button>
            <button type="button" class="btn btn--primary" id="btn-salvar-perm" onclick="salvarPermissao()">
                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><polyline points="20 6 9 17 4 12"/></svg>
                Salvar Permissão
            </button>
        </div>

    </div>
</div>

@endsection

@push('scripts')
<script>
// ── Dados de apoio ────────────────────────────────────────────
const _PERFIS_RAPIDOS = {
    vendedor:   ['dashboard', 'pdv', 'caixa_erp', 'cliente', 'veiculo', 'produto', 'orcamento'],
    tecnico:    ['dashboard', 'ordem_servico', 'agendamento', 'cliente', 'veiculo', 'produto', 'servico'],
    financeiro: ['dashboard', 'financeiro', 'compras', 'fiscal', 'cliente', 'fornecedor', 'relatorios'],
    admin:      @json(collect($modulos)->flatMap(fn($m) => $m)->pluck('slug')->values()),
};

const _NOMES_MODULOS = @json(collect($modulos)->flatMap(fn($m) => $m)->pluck('nome', 'slug'));

// ── Perfis rápidos ────────────────────────────────────────────
function aplicarPerfilRapido(perfil) {
    const slugs = _PERFIS_RAPIDOS[perfil] ?? [];
    document.querySelectorAll('.modulo-checkbox').forEach(c => {
        c.checked = slugs.includes(c.value);
        atualizarEstiloItem(c);
    });
    atualizarResumo();
}

// ── Seleção por grupo ─────────────────────────────────────────
function selecionarGrupo(grupo, marcar) {
    document.querySelectorAll(`[data-grupo="${grupo}"] .modulo-checkbox`).forEach(c => {
        c.checked = marcar;
        atualizarEstiloItem(c);
    });
    atualizarResumo();
}

// ── Estilo do item ao marcar/desmarcar ────────────────────────
function atualizarEstiloItem(checkbox) {
    const label = checkbox.closest('.modulo-item');
    if (!label) return;
    label.style.borderColor = checkbox.checked ? '#e63946' : '#e5e7eb';
    label.style.background  = checkbox.checked ? '#fff5f5' : '';
}

// ── Resumo de módulos selecionados ────────────────────────────
function atualizarResumo() {
    const selecionados = [...document.querySelectorAll('.modulo-checkbox:checked')].map(c => c.value);
    document.getElementById('contador-modulos').textContent = selecionados.length;
    const resumo = document.getElementById('resumo-modulos');
    if (selecionados.length === 0) {
        resumo.textContent = 'Nenhum módulo selecionado';
        resumo.style.color = '#9ca3af';
    } else {
        resumo.innerHTML = selecionados.map(s =>
            `<span style="display:inline-block;">${_NOMES_MODULOS[s] ?? s}</span>`
        ).join('<br>');
        resumo.style.color = '#374151';
    }
}

// ── Modal: abrir / fechar ─────────────────────────────────────
function _limparModal() {
    document.getElementById('perm-id').value       = '';
    document.getElementById('perm-nome').value     = '';
    document.getElementById('perm-descricao').value= '';
    document.querySelectorAll('.modulo-checkbox').forEach(c => {
        c.checked = false;
        atualizarEstiloItem(c);
    });
    atualizarResumo();
}

function abrirModalNovaPermissao() {
    document.getElementById('modal-perm-titulo').textContent = 'Nova Permissão';
    _limparModal();
    document.getElementById('modal-permissao').style.display = 'flex';
    document.getElementById('perm-nome').focus();
}

function fecharModalPermissao() {
    document.getElementById('modal-permissao').style.display = 'none';
}

// ── Editar ────────────────────────────────────────────────────
async function editarPermissao(id) {
    document.getElementById('modal-perm-titulo').textContent = 'Editar Permissão';
    _limparModal();
    document.getElementById('modal-permissao').style.display = 'flex';

    const { ok, data } = await ajax(`/configuracoes/permissoes/${id}`, { method: 'GET' });
    if (!ok) {
        fecharModalPermissao();
        alerta('error', 'Erro ao carregar permissão.');
        return;
    }

    const p = data.dados ?? {};
    document.getElementById('perm-id').value       = id;
    document.getElementById('perm-nome').value     = p.nome      ?? '';
    document.getElementById('perm-descricao').value= p.descricao ?? '';

    document.querySelectorAll('.modulo-checkbox').forEach(c => {
        c.checked = (p.modulos ?? []).includes(c.value);
        atualizarEstiloItem(c);
    });
    atualizarResumo();
    document.getElementById('perm-nome').focus();
}

// ── Salvar (criar / atualizar) ────────────────────────────────
async function salvarPermissao() {
    const id      = document.getElementById('perm-id').value;
    const nome    = document.getElementById('perm-nome').value.trim();
    const descricao = document.getElementById('perm-descricao').value.trim();
    const modulos = [...document.querySelectorAll('.modulo-checkbox:checked')].map(c => c.value);

    if (!nome) {
        alerta('warning', 'Informe o nome do perfil de acesso.');
        document.getElementById('perm-nome').focus();
        return;
    }

    const btn = document.getElementById('btn-salvar-perm');
    btn.disabled = true;
    btn.innerHTML = 'Salvando...';

    const isEdit = !!id;
    const url    = isEdit ? `/configuracoes/permissoes/${id}` : '{{ route("config.permissoes.store") }}';
    const method = isEdit ? 'PUT' : 'POST';

    const { ok, data } = await ajax(url, {
        method,
        body: { nome, descricao: descricao || null, modulos },
    });

    btn.disabled = false;
    btn.innerHTML = '<svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><polyline points="20 6 9 17 4 12"/></svg> Salvar Permissão';

    if (ok) {
        fecharModalPermissao();
        alerta('success', data.mensagem ?? 'Permissão salva com sucesso!');
        setTimeout(() => location.reload(), 1600);
    } else {
        const erros = data.errors ?? data.erros ?? {};
        const msg   = Object.values(erros).flat().join('\n') || data.message || data.mensagem || 'Erro ao salvar.';
        alerta('error', msg);
    }
}

// ── Duplicar ──────────────────────────────────────────────────
async function duplicarPermissao(id, nome) {
    const { isConfirmed } = await Swal.fire({
        icon: 'question',
        title: 'Duplicar permissão?',
        text: `Será criada uma cópia de "${nome}".`,
        showCancelButton: true,
        confirmButtonText: 'Duplicar',
        cancelButtonText: 'Cancelar',
        confirmButtonColor: '#e63946',
    });
    if (!isConfirmed) return;

    const { ok, data } = await ajax(`/configuracoes/permissoes/${id}/duplicar`, { method: 'POST' });
    if (ok) { alerta('success', data.mensagem); setTimeout(() => location.reload(), 1200); }
    else    { alerta('error', data.message ?? data.mensagem ?? 'Erro ao duplicar.'); }
}

// ── Excluir ───────────────────────────────────────────────────
async function excluirPermissao(id, nome, qtdUsuarios) {
    if (qtdUsuarios > 0) {
        alerta('error', `Não é possível excluir "${nome}" pois está vinculada a ${qtdUsuarios} usuário(s).`);
        return;
    }

    const confirmou = await confirmarExclusao(`Excluir a permissão "${nome}" permanentemente?`);
    if (!confirmou) return;

    const { ok, data } = await ajax(`/configuracoes/permissoes/${id}`, { method: 'DELETE' });
    if (ok) {
        alerta('success', data.mensagem);
        setTimeout(() => location.reload(), 1200);
    } else {
        alerta('error', data.message ?? data.mensagem ?? 'Erro ao excluir.');
    }
}

// ── Fechar modal ao clicar no overlay ────────────────────────
document.getElementById('modal-permissao').addEventListener('click', function(e) {
    if (e.target === this) fecharModalPermissao();
});
</script>
@endpush
