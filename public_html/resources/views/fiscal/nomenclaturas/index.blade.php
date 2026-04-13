@extends('layouts.app')
@section('title', 'Nomenclaturas (NCM)')

@pushOnce('styles')
<style>
.nom-badge-cat{display:inline-block;padding:2px 9px;border-radius:12px;font-size:.7rem;font-weight:600;background:#f1f5f9;color:#475569;letter-spacing:.02em;}
.nom-codigo{font-family:monospace;font-size:.88rem;font-weight:700;color:#1e40af;letter-spacing:.04em;}
.nom-descricao{font-size:.85rem;color:#111827;line-height:1.4;}
.nom-unidade{font-size:.72rem;color:#9ca3af;margin-top:2px;}
.btn-acao-nom{padding:5px 8px;border-radius:6px;border:1px solid #e5e7eb;background:#fff;cursor:pointer;color:#6b7280;transition:all .12s;display:inline-flex;align-items:center;}
.btn-acao-nom:hover{border-color:#e63946;color:#e63946;}
.btn-acao-nom.verde:hover{border-color:#10b981;color:#10b981;}
.ativo-toggle{display:inline-flex;align-items:center;gap:5px;padding:3px 10px;border-radius:20px;font-size:.72rem;font-weight:600;cursor:pointer;border:none;transition:all .15s;}
.ativo-toggle.sim{background:rgba(16,185,129,.1);color:#065f46;}
.ativo-toggle.nao{background:#f1f5f9;color:#9ca3af;}
.stat-card{background:#fff;border:1px solid #e5e7eb;border-radius:12px;padding:16px 20px;display:flex;align-items:center;gap:14px;}
.stat-icon{width:42px;height:42px;border-radius:10px;display:flex;align-items:center;justify-content:center;flex-shrink:0;}

/* Modal */
.modal-nom{display:none;position:fixed;inset:0;z-index:1100;background:rgba(0,0,0,.45);align-items:center;justify-content:center;}
.modal-nom.aberto{display:flex;}
.modal-nom__box{background:#fff;border-radius:16px;width:100%;max-width:540px;box-shadow:0 20px 60px rgba(0,0,0,.18);overflow:hidden;}
.modal-nom__head{padding:20px 24px;border-bottom:1px solid #f1f5f9;display:flex;align-items:center;justify-content:space-between;}
.modal-nom__body{padding:24px;}
.modal-nom__foot{padding:16px 24px;border-top:1px solid #f1f5f9;display:flex;justify-content:flex-end;gap:10px;}
</style>
@endPushOnce

@section('content')

<div class="page-header">
    <div>
        <h1 class="page-title">Nomenclaturas (NCM)</h1>
        <p class="page-subtitle">Tabela de códigos NCM para uso no cadastro de produtos e emissão de notas fiscais</p>
    </div>
    <button class="btn btn--primary" onclick="abrirModalNovo()">
        <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><path d="M12 5v14M5 12h14"/></svg>
        Nova Nomenclatura
    </button>
</div>

{{-- Stats --}}
<div style="display:grid;grid-template-columns:repeat(auto-fill,minmax(160px,1fr));gap:14px;margin-bottom:22px;">
    <div class="stat-card">
        <div class="stat-icon" style="background:rgba(99,102,241,.1);">
            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="#6366f1" stroke-width="2"><rect x="3" y="3" width="18" height="18" rx="2"/><path d="M3 9h18M9 21V9"/></svg>
        </div>
        <div>
            <div style="font-size:1.5rem;font-weight:700;color:#111827;">{{ $totais['total'] }}</div>
            <div style="font-size:.73rem;color:#9ca3af;">Total</div>
        </div>
    </div>
    <div class="stat-card">
        <div class="stat-icon" style="background:rgba(16,185,129,.1);">
            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="#10b981" stroke-width="2"><path d="M22 11.08V12a10 10 0 11-5.93-9.14"/><polyline points="22 4 12 14.01 9 11.01"/></svg>
        </div>
        <div>
            <div style="font-size:1.5rem;font-weight:700;color:#111827;">{{ $totais['ativos'] }}</div>
            <div style="font-size:.73rem;color:#9ca3af;">Ativos</div>
        </div>
    </div>
    <div class="stat-card">
        <div class="stat-icon" style="background:rgba(107,114,128,.1);">
            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="#6b7280" stroke-width="2"><circle cx="12" cy="12" r="10"/><line x1="4.93" y1="4.93" x2="19.07" y2="19.07"/></svg>
        </div>
        <div>
            <div style="font-size:1.5rem;font-weight:700;color:#111827;">{{ $totais['inativos'] }}</div>
            <div style="font-size:.73rem;color:#9ca3af;">Inativos</div>
        </div>
    </div>
</div>

{{-- Filtros --}}
<div class="card" style="margin-bottom:20px;">
    <div class="card__body" style="padding:14px 18px;">
        <form method="GET" style="display:flex;gap:10px;flex-wrap:wrap;align-items:center;">
            <div class="form-group" style="flex:3;min-width:200px;margin:0;">
                <input type="text" name="busca" class="form-control"
                       placeholder="Buscar por código NCM ou descrição..."
                       value="{{ $busca }}"
                       style="height:36px;">
            </div>
            <div class="form-group" style="flex:1;min-width:160px;margin:0;">
                <select name="categoria" class="form-control" style="height:36px;">
                    <option value="">Todas as categorias</option>
                    @foreach($categorias as $cat)
                        <option value="{{ $cat }}" {{ $categoria === $cat ? 'selected' : '' }}>{{ $cat }}</option>
                    @endforeach
                </select>
            </div>
            <label style="display:flex;align-items:center;gap:6px;font-size:.82rem;color:#374151;cursor:pointer;white-space:nowrap;">
                <input type="checkbox" name="soAtivos" value="1" {{ $soAtivos ? 'checked' : '' }}>
                Só ativos
            </label>
            <button type="submit" class="btn btn--primary btn--sm">Filtrar</button>
            <a href="{{ route('fiscal.nomenclaturas.index') }}" class="btn btn--secondary btn--sm">Limpar</a>
        </form>
    </div>
</div>

{{-- Tabela --}}
<div class="card">
    <div class="card__body" style="padding:0;">
        <table class="table">
            <thead>
                <tr>
                    <th style="width:130px;">Código NCM</th>
                    <th>Descrição</th>
                    <th style="width:80px;">Unidade</th>
                    <th style="width:150px;">Categoria</th>
                    <th style="width:90px;text-align:center;">Status</th>
                    <th style="width:90px;text-align:center;">Ações</th>
                </tr>
            </thead>
            <tbody>
                @forelse($nomenclaturas as $nom)
                <tr>
                    <td><span class="nom-codigo">{{ $nom->codigo }}</span></td>
                    <td>
                        <div class="nom-descricao">{{ $nom->descricao }}</div>
                    </td>
                    <td style="font-size:.82rem;color:#6b7280;">{{ $nom->unidade ?? '—' }}</td>
                    <td>
                        @if($nom->categoria)
                            <span class="nom-badge-cat">{{ $nom->categoria }}</span>
                        @else
                            <span style="color:#d1d5db;font-size:.8rem;">—</span>
                        @endif
                    </td>
                    <td style="text-align:center;">
                        <button type="button"
                                class="ativo-toggle {{ $nom->ativo ? 'sim' : 'nao' }}"
                                onclick="toggleAtivo({{ $nom->id }}, this)"
                                title="{{ $nom->ativo ? 'Clique para desativar' : 'Clique para ativar' }}">
                            {{ $nom->ativo ? 'Ativo' : 'Inativo' }}
                        </button>
                    </td>
                    <td style="text-align:center;">
                        <button type="button" class="btn-acao-nom verde" title="Editar"
                                onclick="abrirModalEditar({{ $nom->id }}, @js($nom->codigo), @js($nom->descricao), @js($nom->unidade ?? ''), @js($nom->categoria ?? ''), {{ $nom->ativo ? 'true' : 'false' }})">
                            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M11 4H4a2 2 0 00-2 2v14a2 2 0 002 2h14a2 2 0 002-2v-7"/><path d="M18.5 2.5a2.121 2.121 0 013 3L12 15l-4 1 1-4 9.5-9.5z"/></svg>
                        </button>
                        <button type="button" class="btn-acao-nom" title="Excluir"
                                onclick="confirmarExclusao({{ $nom->id }}, @js($nom->descricao))">
                            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="3 6 5 6 21 6"/><path d="M19 6l-1 14a2 2 0 01-2 2H8a2 2 0 01-2-2L5 6"/><path d="M10 11v6M14 11v6"/><path d="M9 6V4h6v2"/></svg>
                        </button>
                    </td>
                </tr>
                @empty
                <tr>
                    <td colspan="6" style="text-align:center;padding:48px 20px;color:#9ca3af;">
                        <svg width="40" height="40" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" style="margin:0 auto 12px;display:block;opacity:.4;"><rect x="3" y="3" width="18" height="18" rx="2"/><path d="M3 9h18M9 21V9"/></svg>
                        Nenhuma nomenclatura encontrada
                    </td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>
    @if($nomenclaturas->hasPages())
    <div class="card__footer" style="padding:12px 18px;">
        {{ $nomenclaturas->links() }}
    </div>
    @endif
</div>

{{-- Modal Cadastro/Edição --}}
<div class="modal-nom" id="modal-nom">
    <div class="modal-nom__box">
        <div class="modal-nom__head">
            <div>
                <h3 style="font-size:1rem;font-weight:600;color:#111827;margin:0;" id="modal-nom-titulo">Nova Nomenclatura</h3>
                <p style="font-size:.78rem;color:#9ca3af;margin:2px 0 0;">Código NCM para produtos e notas fiscais</p>
            </div>
            <button type="button" onclick="fecharModal()" style="background:none;border:none;cursor:pointer;color:#9ca3af;padding:4px;">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
            </button>
        </div>
        <form id="form-nom" onsubmit="salvarNomenclatura(event)">
            <input type="hidden" id="nom-id" value="">
            <div class="modal-nom__body">
                <div style="display:grid;grid-template-columns:1fr 1fr;gap:14px;">
                    <div class="form-group" style="margin:0;">
                        <label class="form-label">Código NCM <span style="color:#e63946;">*</span></label>
                        <input type="text" id="nom-codigo" class="form-control" placeholder="0000.00.00" maxlength="15" required
                               oninput="formatarCodigoNcm(this)">
                        <small style="color:#9ca3af;font-size:.72rem;">8 dígitos, ex: 8421.23.00</small>
                    </div>
                    <div class="form-group" style="margin:0;">
                        <label class="form-label">Unidade Comercial</label>
                        <input type="text" id="nom-unidade" class="form-control" placeholder="UN, KG, L, CX" maxlength="10">
                    </div>
                    <div class="form-group" style="margin:0;grid-column:1/-1;">
                        <label class="form-label">Descrição <span style="color:#e63946;">*</span></label>
                        <textarea id="nom-descricao" class="form-control" rows="3" maxlength="500" required placeholder="Descrição completa da mercadoria conforme tabela NCM"></textarea>
                    </div>
                    <div class="form-group" style="margin:0;">
                        <label class="form-label">Categoria</label>
                        <input type="text" id="nom-categoria" class="form-control" list="lista-categorias" placeholder="Ex: Filtros, Motor, Elétrico">
                        <datalist id="lista-categorias">
                            @foreach($categorias as $cat)
                                <option value="{{ $cat }}">
                            @endforeach
                        </datalist>
                    </div>
                    <div class="form-group" style="margin:0;">
                        <label class="form-label">Status</label>
                        <label style="display:flex;align-items:center;gap:8px;cursor:pointer;margin-top:8px;">
                            <input type="checkbox" id="nom-ativo" checked>
                            <span style="font-size:.85rem;color:#374151;">Ativo</span>
                        </label>
                    </div>
                </div>
            </div>
            <div class="modal-nom__foot">
                <button type="button" class="btn btn--secondary" onclick="fecharModal()">Cancelar</button>
                <button type="submit" class="btn btn--primary" id="btn-salvar-nom">
                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><path d="M19 21H5a2 2 0 01-2-2V5a2 2 0 012-2h11l5 5v11a2 2 0 01-2 2z"/><polyline points="17 21 17 13 7 13 7 21"/><polyline points="7 3 7 8 15 8"/></svg>
                    Salvar
                </button>
            </div>
        </form>
    </div>
</div>

@endsection

@pushOnce('scripts')
<script>
// ── Helpers ──────────────────────────────────────────────────────────────────

function formatarCodigoNcm(input) {
    let v = input.value.replace(/\D/g, '').slice(0, 8);
    if (v.length > 6) v = v.slice(0,4) + '.' + v.slice(4,6) + '.' + v.slice(6);
    else if (v.length > 4) v = v.slice(0,4) + '.' + v.slice(4);
    input.value = v;
}

// ── Modal ─────────────────────────────────────────────────────────────────────

function abrirModalNovo() {
    document.getElementById('modal-nom-titulo').textContent = 'Nova Nomenclatura';
    document.getElementById('btn-salvar-nom').textContent   = 'Salvar';
    document.getElementById('nom-id').value        = '';
    document.getElementById('nom-codigo').value    = '';
    document.getElementById('nom-descricao').value = '';
    document.getElementById('nom-unidade').value   = '';
    document.getElementById('nom-categoria').value = '';
    document.getElementById('nom-ativo').checked   = true;
    document.getElementById('modal-nom').classList.add('aberto');
    document.getElementById('nom-codigo').focus();
}

function abrirModalEditar(id, codigo, descricao, unidade, categoria, ativo) {
    document.getElementById('modal-nom-titulo').textContent = 'Editar Nomenclatura';
    document.getElementById('nom-id').value        = id;
    document.getElementById('nom-codigo').value    = codigo;
    document.getElementById('nom-descricao').value = descricao;
    document.getElementById('nom-unidade').value   = unidade;
    document.getElementById('nom-categoria').value = categoria;
    document.getElementById('nom-ativo').checked   = ativo;
    document.getElementById('modal-nom').classList.add('aberto');
    document.getElementById('nom-codigo').focus();
}

function fecharModal() {
    document.getElementById('modal-nom').classList.remove('aberto');
}

document.getElementById('modal-nom').addEventListener('click', function(e) {
    if (e.target === this) fecharModal();
});

document.addEventListener('keydown', function(e) {
    if (e.key === 'Escape') fecharModal();
});

// ── Salvar ────────────────────────────────────────────────────────────────────

async function salvarNomenclatura(e) {
    e.preventDefault();
    const id = document.getElementById('nom-id').value;
    const url = id
        ? '{{ route("fiscal.nomenclaturas.update", ":id") }}'.replace(':id', id)
        : '{{ route("fiscal.nomenclaturas.store") }}';

    const payload = {
        codigo    : document.getElementById('nom-codigo').value,
        descricao : document.getElementById('nom-descricao').value,
        unidade   : document.getElementById('nom-unidade').value || null,
        categoria : document.getElementById('nom-categoria').value || null,
        ativo     : document.getElementById('nom-ativo').checked ? 1 : 0,
        _token    : '{{ csrf_token() }}',
    };
    if (id) payload['_method'] = 'PUT';

    const btn = document.getElementById('btn-salvar-nom');
    btn.disabled = true;
    btn.textContent = 'Salvando...';

    try {
        const res  = await fetch(url, {
            method : 'POST',
            headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': '{{ csrf_token() }}' },
            body   : JSON.stringify(payload),
        });
        const data = await res.json();

        if (res.ok) {
            alerta('success', data.mensagem ?? 'Salvo com sucesso!');
            fecharModal();
            setTimeout(() => location.reload(), 900);
        } else {
            const erros = data.erros ?? data.errors ?? {};
            const msgs  = Object.values(erros).flat().join('\n');
            alerta('error', msgs || data.mensagem || 'Erro ao salvar.');
        }
    } catch {
        alerta('error', 'Erro de conexão.');
    } finally {
        btn.disabled    = false;
        btn.textContent = 'Salvar';
    }
}

// ── Toggle Ativo ──────────────────────────────────────────────────────────────

async function toggleAtivo(id, btn) {
    const url = '{{ route("fiscal.nomenclaturas.toggle", ":id") }}'.replace(':id', id);
    try {
        const res  = await fetch(url, {
            method : 'POST',
            headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': '{{ csrf_token() }}' },
            body   : JSON.stringify({ _method: 'PATCH' }),
        });
        const data = await res.json();
        if (res.ok) {
            const ativo = data.dados?.ativo;
            btn.textContent = ativo ? 'Ativo' : 'Inativo';
            btn.className   = 'ativo-toggle ' + (ativo ? 'sim' : 'nao');
            alerta('success', data.mensagem);
        } else {
            alerta('error', data.mensagem ?? 'Erro ao alternar status.');
        }
    } catch {
        alerta('error', 'Erro de conexão.');
    }
}

// ── Excluir ───────────────────────────────────────────────────────────────────

function confirmarExclusao(id, descricao) {
    if (!confirm(`Excluir a nomenclatura "${descricao}"?\n\nEssa ação não pode ser desfeita.`)) return;
    excluirNomenclatura(id);
}

async function excluirNomenclatura(id) {
    const url = '{{ route("fiscal.nomenclaturas.destroy", ":id") }}'.replace(':id', id);
    try {
        const res  = await fetch(url, {
            method : 'POST',
            headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': '{{ csrf_token() }}' },
            body   : JSON.stringify({ _method: 'DELETE' }),
        });
        const data = await res.json();
        if (res.ok) {
            alerta('success', data.mensagem ?? 'Excluído com sucesso!');
            setTimeout(() => location.reload(), 900);
        } else {
            alerta('error', data.mensagem ?? 'Erro ao excluir.');
        }
    } catch {
        alerta('error', 'Erro de conexão.');
    }
}
</script>
@endPushOnce
