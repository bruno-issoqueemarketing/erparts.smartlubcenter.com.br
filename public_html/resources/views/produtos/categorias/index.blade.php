@extends('layouts.app')
@section('title', 'Categorias')

@section('content')
<div class="page-header">
    <div><h1 class="page-title">Categorias</h1><p class="page-subtitle">Organize seus produtos por categoria</p></div>
    <div style="display:flex;gap:8px;">
        <a href="{{ route('produtos.index') }}" class="btn btn--secondary btn--sm">← Produtos</a>
        <button class="btn btn--primary" onclick="novaCategoria()">+ Nova Categoria</button>
    </div>
</div>

<div style="display:grid;grid-template-columns:repeat(auto-fill,minmax(320px,1fr));gap:16px;">
    @forelse($categorias as $cat)
    <div class="card">
        <div class="card__header" style="padding:14px 16px;">
            <div style="display:flex;align-items:center;gap:8px;">
                <span style="font-weight:600;font-size:.9rem;">{{ $cat->nome }}</span>
                <span class="badge badge--gray">{{ $cat->subcategorias->count() }} subcateg.</span>
            </div>
            <div style="display:flex;gap:4px;">
                <button class="btn btn--ghost btn--icon btn--sm" onclick="editarCategoria({{ $cat->id }}, '{{ addslashes($cat->nome) }}')">
                    <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M11 4H4a2 2 0 00-2 2v14a2 2 0 002 2h14a2 2 0 002-2v-7"/><path d="M18.5 2.5a2.121 2.121 0 013 3L12 15l-4 1 1-4 9.5-9.5z"/></svg>
                </button>
                <button class="btn btn--ghost btn--icon btn--sm" style="color:#e63946;" onclick="excluirCategoria({{ $cat->id }}, '{{ addslashes($cat->nome) }}')">
                    <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="3 6 5 6 21 6"/><path d="M19 6l-1 14H6L5 6"/></svg>
                </button>
            </div>
        </div>
        <div class="card__body" style="padding:12px 16px;">
            @foreach($cat->subcategorias as $sub)
            <div style="display:flex;align-items:center;justify-content:space-between;padding:5px 0;border-bottom:1px solid #f9fafb;">
                <span style="font-size:.83rem;color:#374151;">{{ $sub->nome }}</span>
                <div style="display:flex;gap:2px;">
                    <button class="btn btn--ghost btn--icon btn--sm" style="padding:3px;" onclick="editarSub({{ $sub->id }}, '{{ addslashes($sub->nome) }}', {{ $cat->id }})">
                        <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M11 4H4a2 2 0 00-2 2v14a2 2 0 002 2h14a2 2 0 002-2v-7"/><path d="M18.5 2.5a2.121 2.121 0 013 3L12 15l-4 1 1-4 9.5-9.5z"/></svg>
                    </button>
                    <button class="btn btn--ghost btn--icon btn--sm" style="padding:3px;color:#e63946;" onclick="excluirSub({{ $sub->id }}, '{{ addslashes($sub->nome) }}')">
                        <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M18 6L6 18M6 6l12 12"/></svg>
                    </button>
                </div>
            </div>
            @endforeach
            <button class="btn btn--ghost btn--sm" style="margin-top:8px;width:100%;font-size:.78rem;color:#9ca3af;"
                    onclick="novaSubcategoria({{ $cat->id }})">
                + Adicionar subcategoria
            </button>
        </div>
    </div>
    @empty
    <div class="card"><div class="card__body" style="text-align:center;padding:40px;color:#9ca3af;">Nenhuma categoria. <button onclick="novaCategoria()" style="color:#e63946;text-decoration:underline;background:none;border:none;cursor:pointer;">Criar primeira</button></div></div>
    @endforelse
</div>

@push('scripts')
<script>
function novaCategoria() {
    Swal.fire({ title:'Nova Categoria', input:'text', inputPlaceholder:'Ex: Filtros',
        showCancelButton:true, confirmButtonText:'Criar', cancelButtonText:'Cancelar', confirmButtonColor:'#e63946',
        inputValidator: v => !v && 'Informe o nome.'
    }).then(async r => {
        if (!r.isConfirmed) return;
        const { ok, data } = await ajax('/produtos/categorias', { method:'POST', body:{ nome:r.value }});
        if (ok) { alerta('success', data.mensagem); setTimeout(()=>location.reload(),1200); }
        else    { alerta('error',   data.mensagem); }
    });
}
function editarCategoria(id, nome) {
    Swal.fire({ title:'Editar Categoria', input:'text', inputValue:nome,
        showCancelButton:true, confirmButtonText:'Salvar', cancelButtonText:'Cancelar', confirmButtonColor:'#e63946',
        inputValidator: v => !v && 'Informe o nome.'
    }).then(async r => {
        if (!r.isConfirmed) return;
        const { ok, data } = await ajax(`/produtos/categorias/${id}`, { method:'PUT', body:{ nome:r.value }});
        if (ok) { alerta('success', data.mensagem); setTimeout(()=>location.reload(),1200); }
        else    { alerta('error',   data.mensagem); }
    });
}
async function excluirCategoria(id, nome) {
    const ok = await confirmarExclusao(`Excluir a categoria "${nome}"?`);
    if (!ok) return;
    const { ok:s, data } = await ajax(`/produtos/categorias/${id}`, { method:'DELETE' });
    if (s) { alerta('success', data.mensagem); setTimeout(()=>location.reload(),1200); }
    else   { alerta('error',   data.mensagem); }
}
function novaSubcategoria(catId) {
    Swal.fire({ title:'Nova Subcategoria', input:'text', inputPlaceholder:'Ex: Filtro de Óleo',
        showCancelButton:true, confirmButtonText:'Criar', cancelButtonText:'Cancelar', confirmButtonColor:'#e63946',
        inputValidator: v => !v && 'Informe o nome.'
    }).then(async r => {
        if (!r.isConfirmed) return;
        const { ok, data } = await ajax(`/produtos/categorias/${catId}/subcategorias`, { method:'POST', body:{ nome:r.value }});
        if (ok) { alerta('success', data.mensagem); setTimeout(()=>location.reload(),1200); }
        else    { alerta('error',   data.mensagem); }
    });
}
function editarSub(id, nome, catId) {
    Swal.fire({ title:'Editar Subcategoria', input:'text', inputValue:nome,
        showCancelButton:true, confirmButtonText:'Salvar', cancelButtonText:'Cancelar', confirmButtonColor:'#e63946',
        inputValidator: v => !v && 'Informe o nome.'
    }).then(async r => {
        if (!r.isConfirmed) return;
        const { ok, data } = await ajax(`/produtos/categorias/subcategorias/${id}`, { method:'PUT', body:{ nome:r.value }});
        if (ok) { alerta('success', data.mensagem); setTimeout(()=>location.reload(),1200); }
        else    { alerta('error',   data.mensagem); }
    });
}
async function excluirSub(id, nome) {
    const ok = await confirmarExclusao(`Excluir "${nome}"?`);
    if (!ok) return;
    const { ok:s, data } = await ajax(`/produtos/categorias/subcategorias/${id}`, { method:'DELETE' });
    if (s) { alerta('success', data.mensagem); setTimeout(()=>location.reload(),1200); }
    else   { alerta('error',   data.mensagem); }
}
</script>
@endpush
@endsection
