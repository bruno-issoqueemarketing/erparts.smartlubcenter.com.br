@extends('layouts.app')
@section('title', 'Embalagens')

@section('content')
<div class="page-header">
    <div>
        <h1 class="page-title">Embalagens</h1>
        <p class="page-subtitle">Tipos de embalagem para cálculo de frete</p>
    </div>
    <div style="display:flex;gap:8px;">
        <a href="{{ route('produtos.index') }}" class="btn btn--secondary btn--sm">← Produtos</a>
        <button class="btn btn--primary" onclick="abrirModal()">+ Nova Embalagem</button>
    </div>
</div>

<div class="card">
    <table class="erp-table">
        <thead>
            <tr>
                <th>Título</th>
                <th>Altura</th>
                <th>Largura</th>
                <th>Comprimento</th>
                <th>Profundidade</th>
                <th style="width:80px;"></th>
            </tr>
        </thead>
        <tbody>
            @forelse($embalagens as $emb)
            <tr>
                <td style="font-weight:500;">{{ $emb->titulo }}</td>
                <td>{{ $emb->altura ? $emb->altura . ' cm' : '—' }}</td>
                <td>{{ $emb->largura ? $emb->largura . ' cm' : '—' }}</td>
                <td>{{ $emb->comprimento ? $emb->comprimento . ' cm' : '—' }}</td>
                <td>{{ $emb->profundidade ? $emb->profundidade . ' cm' : '—' }}</td>
                <td>
                    <div style="display:flex;gap:4px;">
                        <button class="btn btn--ghost btn--icon btn--sm" title="Editar"
                                onclick="editarEmbalagem({{ $emb->id }}, '{{ addslashes($emb->titulo) }}', '{{ $emb->altura }}', '{{ $emb->largura }}', '{{ $emb->comprimento }}', '{{ $emb->profundidade }}')">
                            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M11 4H4a2 2 0 00-2 2v14a2 2 0 002 2h14a2 2 0 002-2v-7"/><path d="M18.5 2.5a2.121 2.121 0 013 3L12 15l-4 1 1-4 9.5-9.5z"/></svg>
                        </button>
                        <button class="btn btn--ghost btn--icon btn--sm" title="Excluir" style="color:#e63946;"
                                onclick="excluirEmbalagem({{ $emb->id }}, '{{ addslashes($emb->titulo) }}')">
                            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="3 6 5 6 21 6"/><path d="M19 6l-1 14H6L5 6"/><path d="M9 6V4h6v2"/></svg>
                        </button>
                    </div>
                </td>
            </tr>
            @empty
            <tr>
                <td colspan="6" style="text-align:center;padding:40px;color:#9ca3af;">
                    Nenhuma embalagem cadastrada.
                    <button onclick="abrirModal()" style="color:#e63946;text-decoration:underline;background:none;border:none;cursor:pointer;margin-left:4px;">Criar primeira</button>
                </td>
            </tr>
            @endforelse
        </tbody>
    </table>

    @if($embalagens->hasPages())
    <div style="padding:14px 20px;border-top:1px solid #f1f5f9;display:flex;align-items:center;justify-content:space-between;">
        <span style="font-size:.82rem;color:#9ca3af;">{{ $embalagens->total() }} embalagem(ens)</span>
        {{ $embalagens->links() }}
    </div>
    @endif
</div>

{{-- Modal --}}
<div id="modal-embalagem"
     style="display:none;position:fixed;inset:0;background:rgba(0,0,0,.5);z-index:900;align-items:center;justify-content:center;">
    <div style="background:#fff;border-radius:16px;width:500px;max-width:94vw;box-shadow:0 24px 64px rgba(0,0,0,.2);">
        <div style="display:flex;align-items:center;justify-content:space-between;padding:18px 22px;border-bottom:1px solid #e5e7eb;">
            <h3 id="modal-emb-titulo" style="font-size:1rem;font-weight:600;">Nova Embalagem</h3>
            <button onclick="fecharModal()" style="padding:4px;border-radius:6px;color:#9ca3af;">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M18 6L6 18M6 6l12 12"/></svg>
            </button>
        </div>

        <form id="form-embalagem" style="padding:22px;">
            <div style="display:grid;grid-template-columns:1fr;gap:14px;">

                <div class="form-group">
                    <label class="form-label required">Título</label>
                    <input type="text" id="emb-titulo" class="form-control" placeholder="Ex: Caixa de Radiador" required>
                </div>

                <div style="display:grid;grid-template-columns:1fr 1fr;gap:12px;">
                    <div class="form-group">
                        <label class="form-label">Altura (cm)</label>
                        <input type="number" id="emb-altura" class="form-control" placeholder="0" step="0.1" min="0">
                    </div>
                    <div class="form-group">
                        <label class="form-label">Largura (cm)</label>
                        <input type="number" id="emb-largura" class="form-control" placeholder="0" step="0.1" min="0">
                    </div>
                    <div class="form-group">
                        <label class="form-label">Comprimento (cm)</label>
                        <input type="number" id="emb-comprimento" class="form-control" placeholder="0" step="0.1" min="0">
                    </div>
                    <div class="form-group">
                        <label class="form-label">Profundidade (cm)</label>
                        <input type="number" id="emb-profundidade" class="form-control" placeholder="0" step="0.1" min="0">
                    </div>
                </div>

            </div>

            <div style="display:flex;gap:8px;justify-content:flex-end;margin-top:20px;padding-top:16px;border-top:1px solid #f1f5f9;">
                <button type="button" class="btn btn--secondary" onclick="fecharModal()">Cancelar</button>
                <button type="submit" class="btn btn--primary">Salvar</button>
            </div>
        </form>
    </div>
</div>

<script>
let _embId = null;

function abrirModal() {
    _embId = null;
    document.getElementById('modal-emb-titulo').textContent = 'Nova Embalagem';
    document.getElementById('form-embalagem').reset();
    document.getElementById('modal-embalagem').style.display = 'flex';
}

function editarEmbalagem(id, titulo, altura, largura, comprimento, profundidade) {
    _embId = id;
    document.getElementById('modal-emb-titulo').textContent = 'Editar Embalagem';
    document.getElementById('emb-titulo').value       = titulo;
    document.getElementById('emb-altura').value       = altura || '';
    document.getElementById('emb-largura').value      = largura || '';
    document.getElementById('emb-comprimento').value  = comprimento || '';
    document.getElementById('emb-profundidade').value = profundidade || '';
    document.getElementById('modal-embalagem').style.display = 'flex';
}

function fecharModal() {
    document.getElementById('modal-embalagem').style.display = 'none';
}

document.getElementById('form-embalagem').addEventListener('submit', async function(e) {
    e.preventDefault();
    const dados = {
        titulo:       document.getElementById('emb-titulo').value,
        altura:       document.getElementById('emb-altura').value || null,
        largura:      document.getElementById('emb-largura').value || null,
        comprimento:  document.getElementById('emb-comprimento').value || null,
        profundidade: document.getElementById('emb-profundidade').value || null,
    };
    const url    = _embId ? `/produtos/embalagens/${_embId}` : '/produtos/embalagens';
    const method = _embId ? 'PUT' : 'POST';
    const { ok, data } = await ajax(url, { method, body: dados });
    if (ok) {
        alerta('success', data.mensagem ?? 'Embalagem salva!');
        setTimeout(() => location.reload(), 1200);
    } else {
        alerta('error', data.mensagem ?? 'Erro ao salvar.');
    }
});

async function excluirEmbalagem(id, titulo) {
    const ok = await confirmarExclusao(`Excluir a embalagem "${titulo}"?`);
    if (!ok) return;
    const { ok: s, data } = await ajax(`/produtos/embalagens/${id}`, { method: 'DELETE' });
    if (s) { alerta('success', data.mensagem); setTimeout(() => location.reload(), 1200); }
    else   { alerta('error',   data.mensagem); }
}
</script>
@endsection
