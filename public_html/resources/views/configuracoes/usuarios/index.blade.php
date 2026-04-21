@extends('layouts.app')
@section('title', 'Usuários')

@pushOnce('styles')
<style>
.btn-acao-usr{padding:5px 8px;border-radius:6px;border:1px solid #e5e7eb;background:#fff;cursor:pointer;color:#6b7280;transition:all .12s;display:inline-flex;align-items:center;}
.btn-acao-usr:hover{border-color:#e63946;color:#e63946;}
.usr-avatar{width:38px;height:38px;border-radius:50%;background:rgba(230,57,70,.1);display:flex;align-items:center;justify-content:center;font-size:.8rem;font-weight:700;color:#e63946;flex-shrink:0;overflow:hidden;}
.usr-avatar img{width:100%;height:100%;object-fit:cover;}
.status-pill{display:inline-flex;align-items:center;gap:5px;padding:3px 10px;border-radius:20px;font-size:.73rem;font-weight:600;cursor:pointer;border:none;transition:all .15s;}
.status-pill.ativo{background:rgba(16,185,129,.1);color:#065f46;}
.status-pill.inativo{background:rgba(239,68,68,.1);color:#991b1b;}
.empresa-chip{display:inline-block;padding:2px 8px;border-radius:6px;font-size:.7rem;background:#f1f5f9;color:#374151;margin:1px;}
.modal-usr-aba{padding:11px 14px;border-bottom:2px solid transparent;font-size:.82rem;color:#6b7280;background:none;cursor:pointer;white-space:nowrap;border-left:none;border-right:none;border-top:none;transition:all .15s;}
.modal-usr-aba.ativo{border-bottom-color:#e63946;color:#e63946;font-weight:500;}
.empresa-check{display:flex;align-items:center;gap:10px;padding:10px 12px;border:1px solid #e5e7eb;border-radius:8px;cursor:pointer;transition:all .12s;}
.empresa-check:hover{border-color:#e63946;background:#fff5f5;}
.empresa-check input:checked ~ .emp-nome{color:#e63946;font-weight:500;}
.senha-meter{height:4px;border-radius:4px;transition:all .3s;margin-top:6px;}
</style>
@endPushOnce

@section('content')

<div class="page-header">
    <div>
        <h1 class="page-title">Usuários</h1>
        <p class="page-subtitle">{{ $usuarios->total() }} usuário(s) cadastrado(s)</p>
    </div>
    <button class="btn btn--primary" onclick="abrirModalNovoUsuario()">
        <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><path d="M12 5v14M5 12h14"/></svg>
        Novo Usuário
    </button>
</div>

{{-- Filtros --}}
<div class="card" style="margin-bottom:20px;">
    <div class="card__body" style="padding:16px 20px;">
        <form method="GET" style="display:flex;gap:10px;flex-wrap:wrap;align-items:flex-end;">
            <div class="form-group" style="flex:2;min-width:200px;margin:0;">
                <label class="form-label">Buscar</label>
                <input type="text" name="busca" class="form-control"
                       placeholder="Nome ou e-mail..." value="{{ request('busca') }}">
            </div>
            <div class="form-group" style="min-width:150px;margin:0;">
                <label class="form-label">Permissão</label>
                <select name="permissao_id" class="form-control">
                    <option value="">Todas</option>
                    @foreach($permissoes as $perm)
                        <option value="{{ $perm->id }}" {{ request('permissao_id') == $perm->id ? 'selected' : '' }}>
                            {{ $perm->nome }}
                        </option>
                    @endforeach
                </select>
            </div>
            <div class="form-group" style="min-width:120px;margin:0;">
                <label class="form-label">Status</label>
                <select name="status" class="form-control">
                    <option value="">Todos</option>
                    <option value="ativo"   {{ request('status') === 'ativo'   ? 'selected' : '' }}>Ativo</option>
                    <option value="inativo" {{ request('status') === 'inativo' ? 'selected' : '' }}>Inativo</option>
                </select>
            </div>
            <div style="display:flex;gap:6px;align-items:flex-end;">
                <button type="submit" class="btn btn--primary btn--sm">Filtrar</button>
                <a href="{{ route('config.usuarios') }}" class="btn btn--secondary btn--sm">Limpar</a>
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
                    <th>Usuário</th>
                    <th>E-mail</th>
                    <th>Permissão</th>
                    <th>Empresas</th>
                    <th>Empresa Ativa</th>
                    <th>Cadastro</th>
                    <th>Status</th>
                    <th style="width:50px;"></th>
                </tr>
            </thead>
            <tbody>
                @forelse($usuarios as $usr)
                <tr>
                    <td>
                        <div style="display:flex;align-items:center;gap:10px;">
                            <div class="usr-avatar">
                                @if($usr->foto)
                                    <img src="{{ asset($usr->foto) }}" alt="{{ $usr->nome_completo }}">
                                @else
                                    {{ strtoupper(substr($usr->nome_completo, 0, 2)) }}
                                @endif
                            </div>
                            <div>
                                <div style="font-weight:500;font-size:.88rem;">{{ $usr->nome_completo }}</div>
                                @if($usr->id === auth()->id())
                                    <span style="font-size:.68rem;background:#e63946;color:#fff;padding:1px 6px;border-radius:10px;">Você</span>
                                @endif
                            </div>
                        </div>
                    </td>
                    <td style="font-size:.83rem;">{{ $usr->email }}</td>
                    <td>
                        @if($usr->permissao)
                            <span style="font-size:.78rem;background:#f1f5f9;padding:3px 10px;border-radius:6px;color:#374151;">
                                {{ $usr->permissao->nome }}
                            </span>
                        @else
                            <span style="color:#d1d5db;font-size:.78rem;">Sem permissão</span>
                        @endif
                    </td>
                    <td>
                        @foreach($usr->empresas->take(3) as $emp)
                            <span class="empresa-chip">{{ $emp->nome_fantasia ?? $emp->razao_social }}</span>
                        @endforeach
                        @if($usr->empresas->count() > 3)
                            <span class="empresa-chip" style="background:#e63946;color:#fff;">+{{ $usr->empresas->count() - 3 }}</span>
                        @endif
                    </td>
                    <td style="font-size:.82rem;">
                        {{ $usr->empresaAtiva?->nome_fantasia ?? $usr->empresaAtiva?->razao_social ?? '—' }}
                    </td>
                    <td style="font-size:.78rem;color:#9ca3af;">
                        {{ $usr->created_at?->format('d/m/Y') }}
                    </td>
                    <td>
                        <button class="status-pill {{ $usr->status }}"
                                onclick="toggleStatusUsuario({{ $usr->id }}, '{{ $usr->status }}', '{{ addslashes($usr->nome_completo) }}')"
                                {{ $usr->id === auth()->id() ? 'disabled title=Você não pode desativar sua própria conta' : '' }}>
                            @if($usr->status === 'ativo')
                                <svg width="8" height="8" viewBox="0 0 24 24" fill="currentColor"><circle cx="12" cy="12" r="10"/></svg>
                                Ativo
                            @else
                                <svg width="8" height="8" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/></svg>
                                Inativo
                            @endif
                        </button>
                    </td>
                    <td>
                        <button class="btn-acao-usr"
                                onclick="abrirMenuUsuario(event, {{ $usr->id }}, '{{ addslashes($usr->nome_completo) }}')"
                                title="Ações">
                            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <circle cx="12" cy="5" r="1"/><circle cx="12" cy="12" r="1"/><circle cx="12" cy="19" r="1"/>
                            </svg>
                        </button>
                    </td>
                </tr>
                @empty
                <tr>
                    <td colspan="8" style="text-align:center;padding:48px;color:#9ca3af;">
                        <svg width="40" height="40" viewBox="0 0 24 24" fill="none" stroke="#d1d5db" stroke-width="1.5" style="margin:0 auto 12px;display:block;">
                            <path d="M17 21v-2a4 4 0 00-4-4H5a4 4 0 00-4 4v2"/><circle cx="9" cy="7" r="4"/>
                            <path d="M23 21v-2a4 4 0 00-3-3.87"/><path d="M16 3.13a4 4 0 010 7.75"/>
                        </svg>
                        Nenhum usuário encontrado.
                    </td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @if($usuarios->hasPages())
    <div style="padding:16px 20px;border-top:1px solid #f1f5f9;display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:12px;">
        <span style="font-size:.82rem;color:#9ca3af;">
            Exibindo {{ $usuarios->firstItem() }}–{{ $usuarios->lastItem() }} de {{ $usuarios->total() }}
        </span>
        <div style="display:flex;gap:4px;">
            @if($usuarios->onFirstPage())
                <span class="btn btn--secondary btn--sm" style="opacity:.4;cursor:default;">‹ Anterior</span>
            @else
                <a href="{{ $usuarios->previousPageUrl() }}" class="btn btn--secondary btn--sm">‹ Anterior</a>
            @endif
            @foreach($usuarios->getUrlRange(max(1,$usuarios->currentPage()-2), min($usuarios->lastPage(),$usuarios->currentPage()+2)) as $page => $url)
                @if($page == $usuarios->currentPage())
                    <span class="btn btn--primary btn--sm">{{ $page }}</span>
                @else
                    <a href="{{ $url }}" class="btn btn--secondary btn--sm">{{ $page }}</a>
                @endif
            @endforeach
            @if($usuarios->hasMorePages())
                <a href="{{ $usuarios->nextPageUrl() }}" class="btn btn--secondary btn--sm">Próximo ›</a>
            @else
                <span class="btn btn--secondary btn--sm" style="opacity:.4;cursor:default;">Próximo ›</span>
            @endif
        </div>
    </div>
    @endif
</div>

{{-- Menu global de ações --}}
<div id="menu-usr-global" style="display:none;position:fixed;z-index:9999;background:#fff;border:1px solid #e5e7eb;border-radius:10px;box-shadow:0 8px 28px rgba(0,0,0,.13);padding:4px;min-width:190px;"></div>

{{-- Modal Novo/Editar Usuário --}}
<div id="modal-usuario"
     style="display:none;position:fixed;inset:0;background:rgba(0,0,0,.5);z-index:900;align-items:flex-start;justify-content:center;overflow-y:auto;padding:20px;">
    <div style="background:#fff;border-radius:16px;width:800px;max-width:98vw;margin:auto;box-shadow:0 24px 64px rgba(0,0,0,.2);">

        {{-- Header --}}
        <div style="display:flex;align-items:center;justify-content:space-between;padding:20px 24px;border-bottom:1px solid #e5e7eb;position:sticky;top:0;background:#fff;z-index:10;border-radius:16px 16px 0 0;">
            <h2 id="modal-usr-titulo" style="font-size:1.1rem;font-weight:600;">Novo Usuário</h2>
            <button onclick="fecharModalUsuario()" style="padding:6px;border-radius:8px;color:#9ca3af;"
                    onmouseover="this.style.background='#f3f4f6'" onmouseout="this.style.background='none'">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M18 6L6 18M6 6l12 12"/></svg>
            </button>
        </div>

        {{-- Abas --}}
        <div style="display:flex;padding:0 20px;border-bottom:1px solid #e5e7eb;overflow-x:auto;">
            @foreach([
                ['usr-aba-dados',    'Dados do Usuário'],
                ['usr-aba-acesso',   'Acesso e Senha'],
                ['usr-aba-empresas', 'Empresas'],
            ] as [$id, $label])
            <button class="modal-usr-aba {{ $id === 'usr-aba-dados' ? 'ativo' : '' }}"
                    data-usr-aba="{{ $id }}"
                    onclick="abrirAbaUsr('{{ $id }}')">
                {{ $label }}
            </button>
            @endforeach
        </div>

        <form id="form-usuario" method="POST" enctype="multipart/form-data">
            @csrf
            <input type="hidden" name="_method" id="form-usuario-method" value="POST">

            <div style="padding:22px 24px;max-height:70vh;overflow-y:auto;">

                {{-- ── ABA: DADOS ── --}}
                <div id="usr-aba-dados" class="usr-aba-conteudo">

                    {{-- Avatar + Status --}}
                    <div style="display:flex;gap:20px;align-items:flex-start;margin-bottom:20px;padding:16px;background:#f9fafb;border-radius:12px;">
                        <div id="preview-usr-foto"
                             style="width:72px;height:72px;border-radius:50%;background:rgba(230,57,70,.1);display:flex;align-items:center;justify-content:center;font-size:1.1rem;font-weight:700;color:#e63946;flex-shrink:0;overflow:hidden;">
                            <svg width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5"><path d="M20 21v-2a4 4 0 00-4-4H8a4 4 0 00-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>
                        </div>
                        <div style="flex:1;">
                            <label class="form-label" style="display:block;margin-bottom:6px;">Foto de Perfil</label>
                            <input type="file" name="foto" id="usr-foto" accept="image/*" class="form-control"
                                   style="padding:8px;" onchange="previewFotoUsr(this)">
                            <span style="font-size:.72rem;color:#9ca3af;">JPG, PNG ou WEBP · máx 2MB</span>
                        </div>
                        <div class="form-group" style="margin:0;min-width:120px;">
                            <label class="form-label">Status</label>
                            <select name="status" id="usr-status" class="form-control">
                                <option value="ativo">✅ Ativo</option>
                                <option value="inativo">⏸ Inativo</option>
                            </select>
                        </div>
                    </div>

                    <div style="display:grid;grid-template-columns:1fr 1fr;gap:14px;">
                        <div class="form-group" style="grid-column:1/-1;">
                            <label class="form-label required">Nome Completo</label>
                            <input type="text" name="nome_completo" id="usr-nome" class="form-control"
                                   placeholder="Nome do usuário" maxlength="150" required>
                        </div>
                        <div class="form-group" style="grid-column:1/-1;">
                            <label class="form-label required">E-mail</label>
                            <input type="email" name="email" id="usr-email" class="form-control"
                                   placeholder="email@exemplo.com" required>
                        </div>
                        <div class="form-group" style="grid-column:1/-1;">
                            <label class="form-label">Perfil de Permissão</label>
                            <select name="permissao_id" id="usr-permissao" class="form-control">
                                <option value="">Sem perfil de permissão</option>
                                @foreach($permissoes as $perm)
                                    <option value="{{ $perm->id }}" data-modulos="{{ json_encode($perm->modulos) }}">
                                        {{ $perm->nome }}
                                    </option>
                                @endforeach
                            </select>
                            <div id="preview-permissao" style="margin-top:8px;display:none;">
                                <p style="font-size:.72rem;color:#9ca3af;margin-bottom:6px;">Módulos liberados:</p>
                                <div id="modulos-chips" style="display:flex;flex-wrap:wrap;gap:4px;"></div>
                            </div>
                        </div>
                    </div>
                </div>

                {{-- ── ABA: ACESSO E SENHA ── --}}
                <div id="usr-aba-acesso" class="usr-aba-conteudo" style="display:none;">

                    <div style="background:rgba(230,57,70,.05);border:1px solid rgba(230,57,70,.15);border-radius:10px;padding:14px 16px;margin-bottom:20px;">
                        <p style="font-size:.82rem;font-weight:500;color:#374151;">🔒 Política de senha</p>
                        <ul style="font-size:.75rem;color:#6b7280;margin-top:6px;padding-left:16px;line-height:2;">
                            <li>Mínimo 8 caracteres</li>
                            <li>Ao editar: deixe em branco para manter a senha atual</li>
                        </ul>
                    </div>

                    <div style="display:grid;grid-template-columns:1fr 1fr;gap:14px;">
                        <div class="form-group">
                            <label class="form-label" id="label-senha">Senha</label>
                            <div style="position:relative;">
                                <input type="password" name="senha" id="usr-senha" class="form-control"
                                       placeholder="Mínimo 8 caracteres"
                                       oninput="medirForcaSenha(this.value)" style="padding-right:42px;">
                                <button type="button" onclick="toggleSenhaVis('usr-senha', this)"
                                        style="position:absolute;right:10px;top:50%;transform:translateY(-50%);background:none;border:none;cursor:pointer;color:#9ca3af;padding:2px;">
                                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>
                                </button>
                            </div>
                            <div class="senha-meter" id="senha-meter" style="background:#e5e7eb;"></div>
                            <span id="senha-forca" style="font-size:.7rem;color:#9ca3af;"></span>
                        </div>

                        <div class="form-group">
                            <label class="form-label" id="label-senha-conf">Confirmar Senha</label>
                            <div style="position:relative;">
                                <input type="password" name="senha_confirmation" id="usr-senha-conf" class="form-control"
                                       placeholder="Repita a senha" style="padding-right:42px;">
                                <button type="button" onclick="toggleSenhaVis('usr-senha-conf', this)"
                                        style="position:absolute;right:10px;top:50%;transform:translateY(-50%);background:none;border:none;cursor:pointer;color:#9ca3af;padding:2px;">
                                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>
                                </button>
                            </div>
                        </div>
                    </div>

                </div>

                {{-- ── ABA: EMPRESAS ── --}}
                <div id="usr-aba-empresas" class="usr-aba-conteudo" style="display:none;">

                    <div class="form-group" style="margin-bottom:20px;">
                        <label class="form-label required">Empresa Padrão (ativa ao logar)</label>
                        <select name="empresa_ativa_id" id="usr-empresa-ativa" class="form-control" required>
                            <option value="">Selecione a empresa padrão...</option>
                            @foreach($empresas as $emp)
                                <option value="{{ $emp->id }}">
                                    {{ $emp->nome_fantasia ?? $emp->razao_social }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label class="form-label" style="margin-bottom:12px;display:block;">
                            Empresas que este usuário pode acessar
                            <span style="font-size:.72rem;color:#9ca3af;font-weight:400;">(pode selecionar mais de uma)</span>
                        </label>
                        <div style="display:grid;grid-template-columns:repeat(auto-fill,minmax(220px,1fr));gap:8px;">
                            @foreach($empresas as $emp)
                            <label class="empresa-check">
                                <input type="checkbox" name="empresas[]" value="{{ $emp->id }}"
                                       class="empresa-checkbox" style="accent-color:#e63946;">
                                <div>
                                    <div class="emp-nome" style="font-size:.83rem;font-weight:500;">
                                        {{ $emp->nome_fantasia ?? $emp->razao_social }}
                                    </div>
                                    @if($emp->cnpj)
                                        <div style="font-size:.7rem;color:#9ca3af;font-family:'DM Mono',monospace;">{{ $emp->cnpj }}</div>
                                    @endif
                                </div>
                            </label>
                            @endforeach
                        </div>
                    </div>

                    <div style="background:rgba(59,130,246,.05);border:1px solid rgba(59,130,246,.12);border-radius:10px;padding:12px 14px;margin-top:16px;">
                        <p style="font-size:.78rem;color:#374151;">
                            💡 O usuário poderá trocar de empresa pelo menu no topo após o login, dentro das empresas selecionadas acima.
                        </p>
                    </div>
                </div>

            </div>

            {{-- Footer --}}
            <div style="display:flex;align-items:center;justify-content:flex-end;gap:10px;padding:14px 24px;border-top:1px solid #e5e7eb;background:#fff;border-radius:0 0 16px 16px;">
                <button type="button" class="btn btn--secondary" onclick="fecharModalUsuario()">Cancelar</button>
                <button type="submit" class="btn btn--primary">
                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><polyline points="20 6 9 17 4 12"/></svg>
                    Salvar Usuário
                </button>
            </div>
        </form>
    </div>
</div>

@pushOnce('scripts')
<script>
const _USUARIO_LOGADO_ID = {{ auth()->id() }};

// ── Menu de ações ─────────────────────────────────────────────
function abrirMenuUsuario(event, id, nome) {
    event.stopPropagation();
    const isMe = id === _USUARIO_LOGADO_ID;
    const menu = document.getElementById('menu-usr-global');
    menu.innerHTML = `
        <button class="mnu-item" onclick="editarUsuario(${id});fecharMenuUsr()">
            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M11 4H4a2 2 0 00-2 2v14a2 2 0 002 2h14a2 2 0 002-2v-7"/><path d="M18.5 2.5a2.121 2.121 0 013 3L12 15l-4 1 1-4 9.5-9.5z"/></svg>
            Editar
        </button>
        ${!isMe ? `
        <div style="height:1px;background:#f1f5f9;margin:4px 0;"></div>
        <button class="mnu-item mnu-item--danger" onclick="excluirUsuario(${id},'${nome.replace(/'/g,"\\'")}');fecharMenuUsr()">
            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="3 6 5 6 21 6"/><path d="M19 6l-1 14H6L5 6"/><path d="M9 6V4h6v2"/></svg>
            Excluir
        </button>` : ''}`;

    const btn  = event.currentTarget;
    const rect = btn.getBoundingClientRect();
    const menuW = 190;
    let top  = rect.bottom + 6;
    let left = rect.right - menuW;
    if (left < 8) left = 8;
    if (top + 130 > window.innerHeight - 8) top = rect.top - 130 - 6;
    menu.style.top           = top + 'px';
    menu.style.left          = left + 'px';
    menu.style.display       = 'flex';
    menu.style.flexDirection = 'column';
}

function fecharMenuUsr() { document.getElementById('menu-usr-global').style.display = 'none'; }
document.addEventListener('click', e => {
    if (!e.target.closest('#menu-usr-global') && !e.target.closest('.btn-acao-usr')) fecharMenuUsr();
});
document.addEventListener('scroll', fecharMenuUsr, true);

// ── Modal ─────────────────────────────────────────────────────
function abrirModalNovoUsuario() {
    document.getElementById('modal-usr-titulo').textContent = 'Novo Usuário';
    document.getElementById('form-usuario').reset();
    document.getElementById('form-usuario').action = '{{ route("config.usuarios.store") }}';
    document.getElementById('form-usuario-method').value = 'POST';
    document.getElementById('preview-usr-foto').innerHTML = `<svg width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5"><path d="M20 21v-2a4 4 0 00-4-4H8a4 4 0 00-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>`;
    document.getElementById('label-senha').textContent = 'Senha *';
    document.getElementById('label-senha-conf').textContent = 'Confirmar Senha *';
    document.getElementById('preview-permissao').style.display = 'none';
    // Marca empresa padrão do sistema
    document.getElementById('usr-empresa-ativa').value = '{{ auth()->user()->empresa_ativa_id }}';
    // Reseta checkboxes
    document.querySelectorAll('.empresa-checkbox').forEach(c => c.checked = false);
    document.getElementById('modal-usuario').style.display = 'flex';
    abrirAbaUsr('usr-aba-dados');
    document.getElementById('usr-nome').focus();
}

function fecharModalUsuario() {
    document.getElementById('modal-usuario').style.display = 'none';
}

async function editarUsuario(id) {
    document.getElementById('modal-usr-titulo').textContent = 'Editar Usuário';
    document.getElementById('form-usuario').action = `/configuracoes/usuarios/${id}`;
    document.getElementById('form-usuario-method').value = 'PUT';
    document.getElementById('label-senha').textContent = 'Nova Senha (deixe em branco para manter)';
    document.getElementById('label-senha-conf').textContent = 'Confirmar Nova Senha';
    document.getElementById('modal-usuario').style.display = 'flex';
    abrirAbaUsr('usr-aba-dados');

    try {
        const res  = await fetch(`/configuracoes/usuarios/${id}/dados`, { headers: { 'Accept': 'application/json' } });
        const json = await res.json();
        const u    = json.dados ?? {};

        document.getElementById('usr-status').value    = u.status       ?? 'ativo';
        document.getElementById('usr-nome').value      = u.nome_completo ?? '';
        document.getElementById('usr-email').value     = u.email         ?? '';
        document.getElementById('usr-permissao').value = u.permissao_id  ?? '';
        document.getElementById('usr-empresa-ativa').value = u.empresa_ativa_id ?? '';

        // Preview foto
        if (u.foto) {
            document.getElementById('preview-usr-foto').innerHTML =
                `<img src="${u.foto}" style="width:100%;height:100%;object-fit:cover;">`;
        }

        // Checkboxes de empresas
        document.querySelectorAll('.empresa-checkbox').forEach(c => {
            c.checked = (u.empresas ?? []).includes(parseInt(c.value));
        });

        // Preview permissão
        mostrarPermissaoPreview();
    } catch(e) {
        alerta('error', 'Erro ao carregar dados do usuário.');
        fecharModalUsuario();
    }
}

// ── Abas ──────────────────────────────────────────────────────
function abrirAbaUsr(abaId) {
    document.querySelectorAll('.modal-usr-aba').forEach(a => a.classList.remove('ativo'));
    document.querySelectorAll('.usr-aba-conteudo').forEach(c => c.style.display = 'none');
    document.querySelector(`[data-usr-aba="${abaId}"]`)?.classList.add('ativo');
    document.getElementById(abaId).style.display = 'block';
}

// ── Preview foto ──────────────────────────────────────────────
function previewFotoUsr(input) {
    if (!input.files[0]) return;
    const r = new FileReader();
    r.onload = e => {
        document.getElementById('preview-usr-foto').innerHTML =
            `<img src="${e.target.result}" style="width:100%;height:100%;object-fit:cover;border-radius:50%;">`;
    };
    r.readAsDataURL(input.files[0]);
}

// ── Força da senha ────────────────────────────────────────────
function medirForcaSenha(senha) {
    const meter = document.getElementById('senha-meter');
    const label = document.getElementById('senha-forca');
    if (!senha) { meter.style.width = '0'; label.textContent = ''; return; }

    let forca = 0;
    if (senha.length >= 8)                    forca++;
    if (/[A-Z]/.test(senha))                  forca++;
    if (/[0-9]/.test(senha))                  forca++;
    if (/[^A-Za-z0-9]/.test(senha))           forca++;

    const cores  = ['#ef4444','#f97316','#eab308','#22c55e'];
    const labels = ['Muito fraca','Fraca','Razoável','Forte'];
    meter.style.background = cores[forca - 1] || '#e5e7eb';
    meter.style.width      = (forca * 25) + '%';
    label.style.color      = cores[forca - 1] || '#9ca3af';
    label.textContent      = labels[forca - 1] || '';
}

// ── Toggle visibilidade senha ─────────────────────────────────
function toggleSenhaVis(inputId, btn) {
    const input = document.getElementById(inputId);
    const oculto = input.type === 'password';
    input.type = oculto ? 'text' : 'password';
    btn.style.color = oculto ? '#e63946' : '#9ca3af';
}

// ── Preview de permissão ──────────────────────────────────────
function mostrarPermissaoPreview() {
    const sel     = document.getElementById('usr-permissao');
    const opt     = sel.selectedOptions[0];
    const modulos = opt?.dataset.modulos;
    const div     = document.getElementById('preview-permissao');
    const chips   = document.getElementById('modulos-chips');

    if (!modulos || !opt.value) {
        div.style.display = 'none';
        return;
    }

    try {
        const lista = JSON.parse(modulos);
        chips.innerHTML = lista.map(m => `<span style="font-size:.68rem;background:#f1f5f9;padding:2px 8px;border-radius:6px;color:#374151;">${m}</span>`).join('');
        div.style.display = 'block';
    } catch { div.style.display = 'none'; }
}
document.getElementById('usr-permissao')?.addEventListener('change', mostrarPermissaoPreview);

// ── Toggle status ─────────────────────────────────────────────
async function toggleStatusUsuario(id, statusAtual, nome) {
    if (id === _USUARIO_LOGADO_ID) { alerta('warning', 'Você não pode alterar o status da sua própria conta.'); return; }
    const acao = statusAtual === 'ativo' ? 'desativar' : 'ativar';
    const { isConfirmed } = await Swal.fire({
        icon: 'question',
        title: `${acao.charAt(0).toUpperCase() + acao.slice(1)} usuário?`,
        text: `"${nome}" ${statusAtual === 'ativo' ? 'não poderá mais fazer login.' : 'voltará a ter acesso ao sistema.'}`,
        showCancelButton: true,
        confirmButtonText: acao.charAt(0).toUpperCase() + acao.slice(1),
        cancelButtonText: 'Cancelar',
        confirmButtonColor: statusAtual === 'ativo' ? '#f59e0b' : '#10b981',
    });
    if (!isConfirmed) return;

    const { ok, data } = await ajax(`/configuracoes/usuarios/${id}/status`, { method: 'PATCH' });
    if (ok) { alerta('success', data.mensagem); setTimeout(() => location.reload(), 1000); }
    else    { alerta('error', data.mensagem); }
}

// ── Excluir ───────────────────────────────────────────────────
async function excluirUsuario(id, nome) {
    const ok = await confirmarExclusao(`Excluir o usuário "${nome}"?`);
    if (!ok) return;
    const { ok: s, data } = await ajax(`/configuracoes/usuarios/${id}`, { method: 'DELETE' });
    if (s) { alerta('success', data.mensagem); setTimeout(() => location.reload(), 1200); }
    else   { alerta('error', data.mensagem); }
}

// ── Submit ─────────────────────────────────────────────────────
document.getElementById('form-usuario')?.addEventListener('submit', async function(e) {
    e.preventDefault();

    // Validação de senha
    const senha = document.getElementById('usr-senha').value;
    const conf  = document.getElementById('usr-senha-conf').value;
    if (senha && senha !== conf) {
        alerta('error', 'As senhas não coincidem.'); return;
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
            alerta('success', data.mensagem ?? 'Usuário salvo com sucesso!');
            fecharModalUsuario();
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
