@extends('layouts.app')
@section('title', 'Marcas de Produtos')

@section('content')
<div class="page-header">
    <div>
        <h1 class="page-title">Marcas</h1>
        <p class="page-subtitle">{{ $marcas->total() }} marca(s) cadastrada(s)</p>
    </div>
    <div style="display:flex;gap:8px;">
        <a href="{{ route('produtos.index') }}" class="btn btn--secondary btn--sm">← Produtos</a>
        <button class="btn btn--primary" onclick="abrirModalMarca()">+ Nova Marca</button>
    </div>
</div>

<div class="card">
    <div class="card__header">
        <form method="GET" style="display:flex;gap:8px;">
            <input type="text" name="busca" class="form-control" placeholder="Buscar marca..." value="{{ request('busca') }}" style="width:260px;">
            <button class="btn btn--secondary btn--sm">Buscar</button>
        </form>
    </div>
    <div style="overflow-x:auto;">
        <table class="erp-table">
            <thead>
                <tr>
                    <th>Nome</th>
                    <th>Produtos vinculados</th>
                    <th style="width:80px;"></th>
                </tr>
            </thead>
            <tbody>
                @forelse($marcas as $marca)
                <tr>
                    <td style="font-weight:500;">{{ $marca->nome }}</td>
                    <td>{{ $marca->produtos_count ?? 0 }} produto(s)</td>
                    <td>
                        <div style="display:flex;gap:4px;">
                            <button class="btn btn--ghost btn--icon btn--sm" title="Renomear"
                                    onclick="renomearMarca({{ $marca->id }}, '{{ addslashes($marca->nome) }}')">
                                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M11 4H4a2 2 0 00-2 2v14a2 2 0 002 2h14a2 2 0 002-2v-7"/><path d="M18.5 2.5a2.121 2.121 0 013 3L12 15l-4 1 1-4 9.5-9.5z"/></svg>
                            </button>
                            <button class="btn btn--ghost btn--icon btn--sm" title="Ver produtos"
                                    onclick="window.location.href='{{ route('produtos.index') }}?marca_id={{ $marca->id }}'">
                                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>
                            </button>
                            <button class="btn btn--ghost btn--icon btn--sm" title="Excluir" style="color:#e63946;"
                                    onclick="excluirMarca({{ $marca->id }}, '{{ addslashes($marca->nome) }}', {{ $marca->produtos_count ?? 0 }})">
                                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="3 6 5 6 21 6"/><path d="M19 6l-1 14H6L5 6"/><path d="M9 6V4h6v2"/></svg>
                            </button>
                        </div>
                    </td>
                </tr>
                @empty
                <tr><td colspan="3" style="text-align:center;padding:32px;color:#9ca3af;">Nenhuma marca cadastrada.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    @if($marcas->hasPages())
    <div style="padding:14px 20px;border-top:1px solid #f1f5f9;">
        {{ $marcas->links() }}
    </div>
    @endif
</div>

@push('scripts')
<script>
function abrirModalMarca(id = null, nome = '') {
    Swal.fire({
        title: id ? 'Renomear Marca' : 'Nova Marca',
        input: 'text',
        inputValue: nome,
        inputPlaceholder: 'Nome da marca (ex: MANN)',
        showCancelButton: true,
        confirmButtonText: id ? 'Salvar' : 'Criar',
        cancelButtonText: 'Cancelar',
        confirmButtonColor: '#e63946',
        inputValidator: v => !v && 'Informe o nome da marca.',
    }).then(async result => {
        if (!result.isConfirmed) return;
        const url    = id ? `/produtos/marcas/${id}` : `/produtos/marcas`;
        const method = id ? 'PUT' : 'POST';
        const { ok, data } = await ajax(url, { method, body: { nome: result.value } });
        if (ok) { alerta('success', data.mensagem); setTimeout(() => location.reload(), 1200); }
        else    { alerta('error',   data.mensagem); }
    });
}
function renomearMarca(id, nome) { abrirModalMarca(id, nome); }

async function excluirMarca(id, nome, qtd) {
    if (qtd > 0) { alerta('error', `Não é possível excluir "${nome}", existem ${qtd} produto(s) vinculado(s).`); return; }
    const ok = await confirmarExclusao(`Excluir a marca "${nome}"?`);
    if (!ok) return;
    const { ok: s, data } = await ajax(`/produtos/marcas/${id}`, { method: 'DELETE' });
    if (s) { alerta('success', data.mensagem); setTimeout(() => location.reload(), 1200); }
    else   { alerta('error',   data.mensagem); }
}
</script>
@endpush
@endsection
