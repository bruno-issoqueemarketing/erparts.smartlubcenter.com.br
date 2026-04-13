@extends('layouts.app')
@section('title', 'Tabelas de Preço')

@section('content')
<div class="page-header">
    <div><h1 class="page-title">Tabelas de Preço</h1><p class="page-subtitle">Configure margens por tipo de venda</p></div>
    <div style="display:flex;gap:8px;">
        <a href="{{ route('produtos.index') }}" class="btn btn--secondary btn--sm">← Produtos</a>
        <button class="btn btn--primary" onclick="novaTabela()">+ Nova Tabela</button>
    </div>
</div>

<div class="card">
    <table class="erp-table">
        <thead>
            <tr><th>Título</th><th>Margem Padrão</th><th style="width:80px;"></th></tr>
        </thead>
        <tbody>
            @forelse($tabelas as $tab)
            <tr>
                <td style="font-weight:500;">{{ $tab->titulo }}</td>
                <td><span class="badge badge--green">{{ $tab->margem }}%</span></td>
                <td>
                    <div style="display:flex;gap:4px;">
                        <button class="btn btn--ghost btn--icon btn--sm" onclick="editarTabela({{ $tab->id }}, '{{ addslashes($tab->titulo) }}', {{ $tab->margem }})">
                            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M11 4H4a2 2 0 00-2 2v14a2 2 0 002 2h14a2 2 0 002-2v-7"/><path d="M18.5 2.5a2.121 2.121 0 013 3L12 15l-4 1 1-4 9.5-9.5z"/></svg>
                        </button>
                        <button class="btn btn--ghost btn--icon btn--sm" style="color:#e63946;" onclick="excluirTabela({{ $tab->id }}, '{{ addslashes($tab->titulo) }}')">
                            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="3 6 5 6 21 6"/><path d="M19 6l-1 14H6L5 6"/></svg>
                        </button>
                    </div>
                </td>
            </tr>
            @empty
            <tr><td colspan="3" style="text-align:center;padding:32px;color:#9ca3af;">Nenhuma tabela cadastrada.</td></tr>
            @endforelse
        </tbody>
    </table>
</div>

@push('scripts')
<script>
async function novaTabela() {
    const { value: dados } = await Swal.fire({
        title: 'Nova Tabela de Preço',
        html: `<input id="swal-titulo" class="swal2-input" placeholder="Título (ex: Venda Varejo)">
               <input id="swal-margem" class="swal2-input" type="number" placeholder="Margem % (ex: 40)" step="0.01">`,
        showCancelButton: true, confirmButtonText: 'Criar', cancelButtonText: 'Cancelar', confirmButtonColor: '#e63946',
        preConfirm: () => {
            const t = document.getElementById('swal-titulo').value;
            const m = document.getElementById('swal-margem').value;
            if (!t) { Swal.showValidationMessage('Informe o título.'); return false; }
            return { titulo: t, margem: m };
        }
    });
    if (!dados) return;
    const { ok, data } = await ajax('/produtos/tabelas-preco', { method: 'POST', body: dados });
    if (ok) { alerta('success', data.mensagem); setTimeout(() => location.reload(), 1200); }
    else    { alerta('error',   data.mensagem); }
}

async function editarTabela(id, titulo, margem) {
    const { value: dados } = await Swal.fire({
        title: 'Editar Tabela',
        html: `<input id="swal-titulo" class="swal2-input" value="${titulo}" placeholder="Título">
               <input id="swal-margem" class="swal2-input" type="number" value="${margem}" placeholder="Margem %" step="0.01">`,
        showCancelButton: true, confirmButtonText: 'Salvar', cancelButtonText: 'Cancelar', confirmButtonColor: '#e63946',
        preConfirm: () => {
            const t = document.getElementById('swal-titulo').value;
            if (!t) { Swal.showValidationMessage('Informe o título.'); return false; }
            return { titulo: t, margem: document.getElementById('swal-margem').value };
        }
    });
    if (!dados) return;
    const { ok, data } = await ajax(`/produtos/tabelas-preco/${id}`, { method: 'PUT', body: dados });
    if (ok) { alerta('success', data.mensagem); setTimeout(() => location.reload(), 1200); }
    else    { alerta('error',   data.mensagem); }
}

async function excluirTabela(id, titulo) {
    const ok = await confirmarExclusao(`Excluir a tabela "${titulo}"?`);
    if (!ok) return;
    const { ok: s, data } = await ajax(`/produtos/tabelas-preco/${id}`, { method: 'DELETE' });
    if (s) { alerta('success', data.mensagem); setTimeout(() => location.reload(), 1200); }
    else   { alerta('error',   data.mensagem); }
}
</script>
@endpush
@endsection
