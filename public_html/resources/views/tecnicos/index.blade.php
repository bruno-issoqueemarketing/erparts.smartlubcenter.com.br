@extends('layouts.app')
@section('title', 'Técnicos')

@pushOnce('styles')
<style>
.btn-acao-tec{padding:5px 8px;border-radius:6px;border:1px solid #e5e7eb;background:#fff;cursor:pointer;color:#6b7280;transition:all .12s;display:inline-flex;align-items:center;}
.btn-acao-tec:hover{border-color:#e63946;color:#e63946;}
.status-toggle{display:inline-flex;align-items:center;gap:6px;padding:4px 10px;border-radius:20px;font-size:.75rem;font-weight:600;cursor:pointer;border:none;transition:all .15s;}
.status-toggle.ativo{background:rgba(16,185,129,.1);color:#065f46;}
.status-toggle.inativo{background:rgba(239,68,68,.1);color:#991b1b;}
.status-toggle:hover{opacity:.8;}
</style>
@endPushOnce

@section('content')

<div class="page-header">
    <div>
        <h1 class="page-title">Técnicos</h1>
        <p class="page-subtitle">{{ $tecnicos->total() }} técnico(s) cadastrado(s)</p>
    </div>
    <button class="btn btn--primary" onclick="abrirModalNovoTecnico()">
        <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><path d="M12 5v14M5 12h14"/></svg>
        Novo Técnico
    </button>
</div>

{{-- Filtros --}}
<div class="card" style="margin-bottom:20px;">
    <div class="card__body" style="padding:16px 20px;">
        <form method="GET" style="display:flex;gap:10px;flex-wrap:wrap;align-items:flex-end;">
            <div class="form-group" style="flex:2;min-width:200px;margin:0;">
                <label class="form-label">Buscar</label>
                <input type="text" name="busca" class="form-control"
                       placeholder="Nome, CPF ou WhatsApp..."
                       value="{{ request('busca') }}">
            </div>
            <div class="form-group" style="min-width:160px;margin:0;">
                <label class="form-label">Empresa</label>
                <select name="empresa_id" class="form-control">
                    <option value="">Todas</option>
                    @foreach($empresas as $emp)
                        <option value="{{ $emp->id }}" {{ request('empresa_id') == $emp->id ? 'selected' : '' }}>
                            {{ $emp->nome_fantasia ?? $emp->razao_social }}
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
                <a href="{{ route('tecnicos.index') }}" class="btn btn--secondary btn--sm">Limpar</a>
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
                    <th>Nome Completo</th>
                    <th>CPF</th>
                    <th>WhatsApp</th>
                    <th>Empresa</th>
                    <th>Usuário vinculado</th>
                    <th>Data cadastro</th>
                    <th>Status</th>
                    <th style="width:50px;"></th>
                </tr>
            </thead>
            <tbody>
                @forelse($tecnicos as $tec)
                <tr>
                    <td>
                        <div style="display:flex;align-items:center;gap:10px;">
                            <div style="width:34px;height:34px;border-radius:50%;background:rgba(230,57,70,.1);display:flex;align-items:center;justify-content:center;font-size:.75rem;font-weight:700;color:#e63946;flex-shrink:0;">
                                {{ strtoupper(substr($tec->nome_completo, 0, 2)) }}
                            </div>
                            <span style="font-weight:500;">{{ $tec->nome_completo }}</span>
                        </div>
                    </td>
                    <td style="font-family:'DM Mono',monospace;font-size:.8rem;">
                        {{ $tec->cpf ?? '—' }}
                    </td>
                    <td>
                        @if($tec->whatsapp)
                            <a href="https://wa.me/55{{ preg_replace('/\D/', '', $tec->whatsapp) }}"
                               target="_blank"
                               style="color:#25d366;display:flex;align-items:center;gap:4px;font-size:.83rem;">
                                <svg width="14" height="14" viewBox="0 0 24 24" fill="currentColor"><path d="M17.472 14.382c-.297-.149-1.758-.867-2.03-.967-.273-.099-.471-.148-.67.15-.197.297-.767.966-.94 1.164-.173.199-.347.223-.644.075-.297-.15-1.255-.463-2.39-1.475-.883-.788-1.48-1.761-1.653-2.059-.173-.297-.018-.458.13-.606.134-.133.298-.347.446-.52.149-.174.198-.298.298-.497.099-.198.05-.371-.025-.52-.075-.149-.669-1.612-.916-2.207-.242-.579-.487-.5-.669-.51-.173-.008-.371-.01-.57-.01-.198 0-.52.074-.792.372-.272.297-1.04 1.016-1.04 2.479 0 1.462 1.065 2.875 1.213 3.074.149.198 2.096 3.2 5.077 4.487.709.306 1.262.489 1.694.625.712.227 1.36.195 1.871.118.571-.085 1.758-.719 2.006-1.413.248-.694.248-1.289.173-1.413-.074-.124-.272-.198-.57-.347m-5.421 7.403h-.004a9.87 9.87 0 01-5.031-1.378l-.361-.214-3.741.982.998-3.648-.235-.374a9.86 9.86 0 01-1.51-5.26c.001-5.45 4.436-9.884 9.888-9.884 2.64 0 5.122 1.03 6.988 2.898a9.825 9.825 0 012.893 6.994c-.003 5.45-4.437 9.884-9.885 9.884m8.413-18.297A11.815 11.815 0 0012.05 0C5.495 0 .16 5.335.157 11.892c0 2.096.547 4.142 1.588 5.945L.057 24l6.305-1.654a11.882 11.882 0 005.683 1.448h.005c6.554 0 11.89-5.335 11.893-11.893a11.821 11.821 0 00-3.48-8.413z"/></svg>
                                {{ $tec->whatsapp }}
                            </a>
                        @else
                            <span style="color:#d1d5db;">—</span>
                        @endif
                    </td>
                    <td>
                        <span style="font-size:.83rem;">
                            {{ $tec->empresa?->nome_fantasia ?? $tec->empresa?->razao_social ?? '—' }}
                        </span>
                    </td>
                    <td>
                        @if($tec->usuario)
                            <div style="display:flex;align-items:center;gap:6px;">
                                <div style="width:24px;height:24px;border-radius:50%;background:#f1f5f9;display:flex;align-items:center;justify-content:center;font-size:.65rem;font-weight:700;color:#6b7280;">
                                    {{ strtoupper(substr($tec->usuario->nome_completo, 0, 1)) }}
                                </div>
                                <span style="font-size:.8rem;color:#374151;">{{ $tec->usuario->nome_completo }}</span>
                            </div>
                        @else
                            <span style="font-size:.78rem;color:#d1d5db;">Não vinculado</span>
                        @endif
                    </td>
                    <td style="font-size:.8rem;color:#9ca3af;">
                        {{ $tec->created_at?->format('d/m/Y') }}
                    </td>
                    <td>
                        <button class="status-toggle {{ $tec->status }}"
                                onclick="toggleStatusTecnico({{ $tec->id }}, '{{ $tec->status }}')"
                                title="Clique para {{ $tec->status === 'ativo' ? 'desativar' : 'ativar' }}">
                            @if($tec->status === 'ativo')
                                <svg width="11" height="11" viewBox="0 0 24 24" fill="currentColor"><circle cx="12" cy="12" r="10"/></svg>
                                Ativo
                            @else
                                <svg width="11" height="11" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/></svg>
                                Inativo
                            @endif
                        </button>
                    </td>
                    <td>
                        <button class="btn-acao-tec"
                                onclick="abrirMenuTecnico(event, {{ $tec->id }}, '{{ addslashes($tec->nome_completo) }}')"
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
                            <path d="M20 21v-2a4 4 0 00-4-4H8a4 4 0 00-4 4v2"/>
                            <circle cx="12" cy="7" r="4"/>
                            <polyline points="17 11 19 13 23 9"/>
                        </svg>
                        Nenhum técnico cadastrado.
                        <button class="btn btn--primary btn--sm" style="margin-top:12px;display:block;margin-left:auto;margin-right:auto;"
                                onclick="abrirModalNovoTecnico()">
                            Cadastrar primeiro técnico
                        </button>
                    </td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    {{-- Paginação --}}
    @if($tecnicos->hasPages())
    <div style="padding:16px 20px;border-top:1px solid #f1f5f9;display:flex;align-items:center;justify-content:space-between;gap:12px;flex-wrap:wrap;">
        <span style="font-size:.82rem;color:#9ca3af;">
            Exibindo {{ $tecnicos->firstItem() }}–{{ $tecnicos->lastItem() }} de {{ $tecnicos->total() }}
        </span>
        <div style="display:flex;gap:4px;">
            @if($tecnicos->onFirstPage())
                <span class="btn btn--secondary btn--sm" style="opacity:.4;cursor:default;">‹ Anterior</span>
            @else
                <a href="{{ $tecnicos->previousPageUrl() }}" class="btn btn--secondary btn--sm">‹ Anterior</a>
            @endif

            @foreach($tecnicos->getUrlRange(max(1,$tecnicos->currentPage()-2), min($tecnicos->lastPage(),$tecnicos->currentPage()+2)) as $page => $url)
                @if($page == $tecnicos->currentPage())
                    <span class="btn btn--primary btn--sm">{{ $page }}</span>
                @else
                    <a href="{{ $url }}" class="btn btn--secondary btn--sm">{{ $page }}</a>
                @endif
            @endforeach

            @if($tecnicos->hasMorePages())
                <a href="{{ $tecnicos->nextPageUrl() }}" class="btn btn--secondary btn--sm">Próximo ›</a>
            @else
                <span class="btn btn--secondary btn--sm" style="opacity:.4;cursor:default;">Próximo ›</span>
            @endif
        </div>
    </div>
    @endif
</div>

{{-- Menu global de ações --}}
<div id="menu-tec-global" style="display:none;position:fixed;z-index:9999;background:#fff;border:1px solid #e5e7eb;border-radius:10px;box-shadow:0 8px 28px rgba(0,0,0,.13);padding:4px;min-width:190px;"></div>

{{-- Modal Novo/Editar Técnico --}}
<div id="modal-tecnico"
     style="display:none;position:fixed;inset:0;background:rgba(0,0,0,.5);z-index:900;align-items:center;justify-content:center;">
    <div style="background:#fff;border-radius:16px;width:560px;max-width:96vw;box-shadow:0 24px 64px rgba(0,0,0,.2);">

        {{-- Header --}}
        <div style="display:flex;align-items:center;justify-content:space-between;padding:20px 24px;border-bottom:1px solid #e5e7eb;border-radius:16px 16px 0 0;">
            <h2 id="modal-tec-titulo" style="font-size:1.1rem;font-weight:600;">Novo Técnico</h2>
            <button onclick="document.getElementById('modal-tecnico').style.display='none'"
                    style="padding:6px;border-radius:8px;color:#9ca3af;"
                    onmouseover="this.style.background='#f3f4f6'" onmouseout="this.style.background='none'">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M18 6L6 18M6 6l12 12"/></svg>
            </button>
        </div>

        <form id="form-tecnico" method="POST">
            @csrf
            <input type="hidden" name="_method" id="form-tecnico-method" value="POST">

            <div style="padding:22px 24px;display:grid;grid-template-columns:1fr 1fr;gap:16px;">

                {{-- Status --}}
                <div class="form-group" style="grid-column:1/-1;padding:12px 14px;background:#f9fafb;border-radius:10px;display:flex;align-items:center;gap:16px;margin:0;">
                    <label style="font-size:.875rem;font-weight:500;color:#374151;flex:1;">Status do Técnico</label>
                    <select name="status" id="tec-status" class="form-control" style="width:130px;">
                        <option value="ativo">✅ Ativo</option>
                        <option value="inativo">⏸ Inativo</option>
                    </select>
                </div>

                <div class="form-group" style="grid-column:1/-1;">
                    <label class="form-label required">Nome Completo</label>
                    <input type="text" name="nome_completo" id="tec-nome" class="form-control"
                           placeholder="Nome do técnico" maxlength="200" required>
                </div>

                <div class="form-group">
                    <label class="form-label">CPF</label>
                    <input type="text" name="cpf" id="tec-cpf" class="form-control"
                           data-mascara="cpf" placeholder="000.000.000-00" maxlength="14">
                </div>

                <div class="form-group">
                    <label class="form-label">WhatsApp</label>
                    <input type="text" name="whatsapp" id="tec-whatsapp" class="form-control"
                           data-mascara="telefone" placeholder="(16) 99999-9999">
                </div>

                <div class="form-group" style="grid-column:1/-1;">
                    <label class="form-label required">Empresa</label>
                    <select name="empresa_id" id="tec-empresa" class="form-control" required>
                        <option value="">Selecione a empresa...</option>
                        @foreach($empresas as $emp)
                            <option value="{{ $emp->id }}">
                                {{ $emp->nome_fantasia ?? $emp->razao_social }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="form-group" style="grid-column:1/-1;">
                    <label class="form-label">Usuário do Sistema</label>
                    <select name="usuario_id" id="tec-usuario" class="form-control">
                        <option value="">Não vinculado</option>
                        @foreach($usuarios as $usr)
                            <option value="{{ $usr->id }}">
                                {{ $usr->nome_completo }} ({{ $usr->email }})
                            </option>
                        @endforeach
                    </select>
                    <span style="font-size:.75rem;color:#9ca3af;margin-top:4px;display:block;">
                        Vincular um usuário permite que o técnico acesse o sistema com suas permissões.
                    </span>
                </div>

            </div>

            {{-- Footer --}}
            <div style="display:flex;align-items:center;justify-content:flex-end;gap:10px;padding:14px 24px;border-top:1px solid #e5e7eb;">
                <button type="button" class="btn btn--secondary"
                        onclick="document.getElementById('modal-tecnico').style.display='none'">Cancelar</button>
                <button type="submit" class="btn btn--primary">
                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><polyline points="20 6 9 17 4 12"/></svg>
                    Salvar Técnico
                </button>
            </div>
        </form>
    </div>
</div>

@pushOnce('scripts')
<script>
// ── Menu de ações global ──────────────────────────────────────
function abrirMenuTecnico(event, id, nome) {
    event.stopPropagation();
    const menu = document.getElementById('menu-tec-global');
    menu.innerHTML = `
        <button class="mnu-item" onclick="editarTecnico(${id});fecharMenuTec()">
            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M11 4H4a2 2 0 00-2 2v14a2 2 0 002 2h14a2 2 0 002-2v-7"/><path d="M18.5 2.5a2.121 2.121 0 013 3L12 15l-4 1 1-4 9.5-9.5z"/></svg>
            Editar
        </button>
        <button class="mnu-item" onclick="verOsTecnico(${id});fecharMenuTec()">
            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M14.7 6.3a1 1 0 000 1.4l1.6 1.6a1 1 0 001.4 0l3.77-3.77a6 6 0 01-7.94 7.94l-6.91 6.91a2.12 2.12 0 01-3-3l6.91-6.91a6 6 0 017.94-7.94l-3.76 3.76z"/></svg>
            Ver OS/PDV
        </button>
        <button class="mnu-item" onclick="verAgendamentosTecnico(${id});fecharMenuTec()">
            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="4" width="18" height="18" rx="2" ry="2"/><line x1="16" y1="2" x2="16" y2="6"/><line x1="8" y1="2" x2="8" y2="6"/><line x1="3" y1="10" x2="21" y2="10"/></svg>
            Ver Agendamentos
        </button>
        <div style="height:1px;background:#f1f5f9;margin:4px 0;"></div>
        <button class="mnu-item mnu-item--danger" onclick="excluirTecnico(${id},'${nome.replace(/'/g,"\\'")}');fecharMenuTec()">
            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="3 6 5 6 21 6"/><path d="M19 6l-1 14H6L5 6"/><path d="M9 6V4h6v2"/></svg>
            Excluir
        </button>`;

    const btn  = event.currentTarget;
    const rect = btn.getBoundingClientRect();
    const menuW = 200;
    let top  = rect.bottom + 6;
    let left = rect.right - menuW;
    if (left < 8) left = 8;
    if (top + 180 > window.innerHeight - 8) top = rect.top - 180 - 6;
    menu.style.top           = top + 'px';
    menu.style.left          = left + 'px';
    menu.style.display       = 'flex';
    menu.style.flexDirection = 'column';
}

function fecharMenuTec() {
    document.getElementById('menu-tec-global').style.display = 'none';
}
document.addEventListener('click', e => {
    if (!e.target.closest('#menu-tec-global') && !e.target.closest('.btn-acao-tec')) fecharMenuTec();
});
document.addEventListener('scroll', fecharMenuTec, true);

// ── Ações ─────────────────────────────────────────────────────
function abrirModalNovoTecnico() {
    document.getElementById('modal-tec-titulo').textContent = 'Novo Técnico';
    document.getElementById('form-tecnico').reset();
    document.getElementById('form-tecnico').action = '{{ route("tecnicos.store") }}';
    document.getElementById('form-tecnico-method').value = 'POST';
    // Seleciona empresa padrão
    const empPadrao = '{{ auth()->user()->empresa_ativa_id }}';
    document.getElementById('tec-empresa').value = empPadrao;
    document.getElementById('modal-tecnico').style.display = 'flex';
    document.getElementById('tec-nome').focus();
}

async function editarTecnico(id) {
    document.getElementById('modal-tec-titulo').textContent = 'Editar Técnico';
    document.getElementById('form-tecnico').action = `/tecnicos/${id}`;
    document.getElementById('form-tecnico-method').value = 'PUT';

    // Busca dados do técnico da tabela
    try {
        const row  = document.querySelector(`[data-tec-id="${id}"]`);
        // Se não tiver, busca via fetch — para simplificar, recarrega os dados da página
    } catch(e) {}

    document.getElementById('modal-tecnico').style.display = 'flex';
}

async function toggleStatusTecnico(id, statusAtual) {
    const acao  = statusAtual === 'ativo' ? 'desativar' : 'ativar';
    const msg   = statusAtual === 'ativo' ? 'Desativar este técnico?' : 'Ativar este técnico?';
    const { isConfirmed } = await Swal.fire({
        icon: 'question',
        title: msg,
        text: statusAtual === 'ativo'
            ? 'Técnicos inativos não aparecem para seleção em OS e agendamentos.'
            : 'O técnico voltará a aparecer para seleção.',
        showCancelButton: true,
        confirmButtonText: acao.charAt(0).toUpperCase() + acao.slice(1),
        cancelButtonText: 'Cancelar',
        confirmButtonColor: statusAtual === 'ativo' ? '#f59e0b' : '#10b981',
    });
    if (!isConfirmed) return;

    const { ok, data } = await ajax(`/tecnicos/${id}/status`, { method: 'PATCH' });
    if (ok) {
        alerta('success', data.mensagem);
        setTimeout(() => location.reload(), 1000);
    } else {
        alerta('error', data.mensagem);
    }
}

function verOsTecnico(id) {
    window.location.href = `/ordens-servico?tecnico_id=${id}`;
}

function verAgendamentosTecnico(id) {
    window.location.href = `/agendamentos?tecnico_id=${id}`;
}

async function excluirTecnico(id, nome) {
    const ok = await confirmarExclusao(`Excluir o técnico "${nome}"?`);
    if (!ok) return;
    const { ok: s, data } = await ajax(`/tecnicos/${id}`, { method: 'DELETE' });
    if (s) { alerta('success', data.mensagem); setTimeout(() => location.reload(), 1200); }
    else   { alerta('error', data.mensagem); }
}

// ── Submit ─────────────────────────────────────────────────────
document.getElementById('form-tecnico')?.addEventListener('submit', async function(e) {
    e.preventDefault();
    const formData = new FormData(this);
    try {
        const res  = await fetch(this.action, {
            method: 'POST',
            headers: { 'X-CSRF-TOKEN': '{{ csrf_token() }}', 'Accept': 'application/json' },
            body: formData,
        });
        const data = await res.json();
        if (res.ok) {
            alerta('success', data.mensagem ?? 'Técnico salvo com sucesso!');
            document.getElementById('modal-tecnico').style.display = 'none';
            setTimeout(() => location.reload(), 1500);
        } else {
            const erros = data.erros ?? data.errors ?? {};
            alerta('error', Object.values(erros).flat().join('\n') || data.mensagem || 'Erro ao salvar.');
        }
    } catch { alerta('error', 'Erro de conexão.'); }
});

// ── Editar: preenche o form com dados da linha da tabela ───────
// Adiciona data-attributes nas linhas para edição rápida
document.querySelectorAll('.btn-acao-tec').forEach((btn, i) => {
    btn.closest('tr')?.setAttribute('data-tec-id', btn.getAttribute('onclick')?.match(/\d+/)?.[0]);
});

async function editarTecnico(id) {
    document.getElementById('modal-tec-titulo').textContent = 'Editar Técnico';
    document.getElementById('form-tecnico').action = `/tecnicos/${id}`;
    document.getElementById('form-tecnico-method').value = 'PUT';

    // Busca dados via AJAX
    try {
        const res  = await fetch(`/tecnicos/${id}/dados`, { headers: { 'Accept': 'application/json' } });
        if (res.ok) {
            const json = await res.json();
            const t    = json.dados ?? {};
            document.getElementById('tec-status').value   = t.status      ?? 'ativo';
            document.getElementById('tec-nome').value     = t.nome_completo?? '';
            document.getElementById('tec-cpf').value      = t.cpf         ?? '';
            document.getElementById('tec-whatsapp').value = t.whatsapp    ?? '';
            document.getElementById('tec-empresa').value  = t.empresa_id  ?? '';
            document.getElementById('tec-usuario').value  = t.usuario_id  ?? '';
        }
    } catch(e) {
        // Se não tiver rota específica, abre o modal vazio
    }

    document.getElementById('modal-tecnico').style.display = 'flex';
    document.getElementById('tec-nome').focus();
}
</script>
@endPushOnce

@endsection
