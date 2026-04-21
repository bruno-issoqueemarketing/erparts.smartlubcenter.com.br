@extends('layouts.app')
@section('title', 'Movimentações de Estoque')

@pushOnce('styles')
<style>
/* ── Badges de tipo ────────────────────────────────────────────── */
.mv-badge {
    display: inline-flex; align-items: center; gap: 4px;
    padding: 2px 9px; border-radius: 20px;
    font-size: .68rem; font-weight: 700; white-space: nowrap;
}
.mv-entrada { background: #dcfce7; color: #15803d; }
.mv-saida   { background: #fef3c7; color: #92400e; }

/* ── Filtros ─────────────────────────────────────────────────── */
.mv-filtro-btn {
    padding: 6px 12px; border-radius: 8px; border: 1px solid #e5e7eb;
    background: #fff; font-size: .78rem; cursor: pointer; color: #374151;
    text-decoration: none; display: inline-flex; align-items: center; gap: 4px;
    transition: all .12s; white-space: nowrap;
}
.mv-filtro-btn:hover, .mv-filtro-btn.ativo {
    border-color: #e63946; color: #e63946; background: #fff5f5;
}

/* ── Tabela ──────────────────────────────────────────────────── */
.mv-table { width: 100%; border-collapse: collapse; font-size: .8rem; }
.mv-table th {
    padding: 10px 12px; text-align: left; font-weight: 600;
    color: #374151; border-bottom: 2px solid #e5e7eb;
    background: #f9fafb; white-space: nowrap;
}
.mv-table td {
    padding: 9px 12px; border-bottom: 1px solid #f3f4f6;
    vertical-align: middle; color: #374151;
}
.mv-table tr:hover td { background: #f9fafb; }
.mv-table .num { text-align: right; }

/* ── Modal ────────────────────────────────────────────────────── */
.mv-overlay {
    position: fixed; inset: 0; background: rgba(0,0,0,.45);
    display: flex; align-items: center; justify-content: center;
    z-index: 1000; padding: 16px;
}
.mv-modal {
    background: #fff; border-radius: 16px;
    width: 100%; max-width: 560px;
    max-height: 90vh; overflow-y: auto;
    box-shadow: 0 25px 60px rgba(0,0,0,.18);
}
.mv-modal__head {
    display: flex; align-items: center; justify-content: space-between;
    padding: 18px 22px; border-bottom: 1px solid #e5e7eb;
    position: sticky; top: 0; background: #fff; z-index: 2;
    border-radius: 16px 16px 0 0;
}
.mv-modal__titulo { font-size: 1rem; font-weight: 700; color: #111827; }
.mv-modal__body  { padding: 20px 22px 24px; }
.mv-modal__close {
    background: none; border: none; cursor: pointer;
    color: #9ca3af; padding: 5px; border-radius: 6px;
    display: flex; align-items: center; transition: color .12s;
}
.mv-modal__close:hover { color: #374151; background: #f3f4f6; }

/* ── Totalizadores ────────────────────────────────────────────── */
.mv-stat {
    background: #fff; border: 1px solid #e5e7eb; border-radius: 12px;
    padding: 14px 18px; display: flex; align-items: center; gap: 14px;
}
.mv-stat__icon {
    width: 40px; height: 40px; border-radius: 10px;
    display: flex; align-items: center; justify-content: center; flex-shrink: 0;
}
.mv-stat__num  { font-size: 1.3rem; font-weight: 800; color: #111827; }
.mv-stat__label { font-size: .72rem; color: #9ca3af; }

/* ── Produto autocomplete ─────────────────────────────────────── */
#mv-produto-dropdown {
    position: absolute; top: 100%; left: 0; right: 0;
    background: #fff; border: 1px solid #e5e7eb;
    border-radius: 8px; box-shadow: 0 8px 24px rgba(0,0,0,.1);
    z-index: 9999; max-height: 220px; overflow-y: auto; margin-top: 2px;
    display: none;
}
.mv-prod-opt {
    padding: 9px 12px; cursor: pointer; border-bottom: 1px solid #f1f5f9;
    transition: background .1s;
}
.mv-prod-opt:hover { background: #f8fafc; }
</style>
@endPushOnce

@section('content')

<div class="page-header">
    <div>
        <h1 class="page-title">Movimentações de Estoque</h1>
        <p class="page-subtitle">Histórico completo de entradas e saídas de produtos</p>
    </div>
    <button type="button" class="btn btn--primary" onclick="mvAbrirModal()">
        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><path d="M12 5v14M5 12h14"/></svg>
        Nova Movimentação
    </button>
</div>

{{-- ── Totalizadores ───────────────────────────────────────────────────────── --}}
<div style="display:grid;grid-template-columns:repeat(auto-fill,minmax(190px,1fr));gap:14px;margin-bottom:20px;">
    <div class="mv-stat">
        <div class="mv-stat__icon" style="background:#f0fdf4;">
            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="#16a34a" stroke-width="2"><path d="M12 5v14M5 12h14"/></svg>
        </div>
        <div>
            <div class="mv-stat__num">{{ number_format($totais->total ?? 0) }}</div>
            <div class="mv-stat__label">Total de movimentações</div>
        </div>
    </div>
    <div class="mv-stat">
        <div class="mv-stat__icon" style="background:#f0fdf4;">
            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="#16a34a" stroke-width="2"><polyline points="7 23 3 19 7 15"/><path d="M21 13v2a4 4 0 01-4 4H3"/><polyline points="17 1 21 5 17 9"/><path d="M3 11V9a4 4 0 014-4h14"/></svg>
        </div>
        <div>
            <div class="mv-stat__num" style="color:#16a34a;">{{ number_format($totais->qtd_entradas ?? 0, 0, ',', '.') }}</div>
            <div class="mv-stat__label">Un. entradas</div>
        </div>
    </div>
    <div class="mv-stat">
        <div class="mv-stat__icon" style="background:#fef9c3;">
            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="#ca8a04" stroke-width="2"><polyline points="17 1 21 5 17 9"/><path d="M3 11V9a4 4 0 014-4h14"/><polyline points="7 23 3 19 7 15"/><path d="M21 13v2a4 4 0 01-4 4H3"/></svg>
        </div>
        <div>
            <div class="mv-stat__num" style="color:#ca8a04;">{{ number_format($totais->qtd_saidas ?? 0, 0, ',', '.') }}</div>
            <div class="mv-stat__label">Un. saídas</div>
        </div>
    </div>
</div>

{{-- ── Filtros ─────────────────────────────────────────────────────────────── --}}
<div style="background:#fff;border:1px solid #e5e7eb;border-radius:12px;padding:14px 16px;margin-bottom:16px;">
    <form method="GET" action="{{ route('movimentacoes.index') }}" style="display:flex;flex-wrap:wrap;gap:10px;align-items:flex-end;">

        <div style="flex:1;min-width:200px;">
            <label style="font-size:.72rem;font-weight:600;color:#6b7280;display:block;margin-bottom:4px;">Buscar produto / referência / pessoa</label>
            <input type="text" name="busca" value="{{ request('busca') }}" class="form-control"
                   placeholder="Código, título, NF, PDV, cliente...">
        </div>

        <div style="min-width:140px;">
            <label style="font-size:.72rem;font-weight:600;color:#6b7280;display:block;margin-bottom:4px;">Tipo</label>
            <select name="tipo" class="form-control">
                <option value="">Todos</option>
                <option value="entrada" {{ request('tipo') === 'entrada' ? 'selected' : '' }}>Entrada</option>
                <option value="saida"   {{ request('tipo') === 'saida'   ? 'selected' : '' }}>Saída</option>
            </select>
        </div>

        <div style="min-width:130px;">
            <label style="font-size:.72rem;font-weight:600;color:#6b7280;display:block;margin-bottom:4px;">Data início</label>
            <input type="date" name="data_ini" value="{{ request('data_ini') }}" class="form-control">
        </div>

        <div style="min-width:130px;">
            <label style="font-size:.72rem;font-weight:600;color:#6b7280;display:block;margin-bottom:4px;">Data fim</label>
            <input type="date" name="data_fim" value="{{ request('data_fim') }}" class="form-control">
        </div>

        <button type="submit" class="btn btn--primary btn--sm">Filtrar</button>

        @if(request()->anyFilled(['busca','tipo','data_ini','data_fim']))
        <a href="{{ route('movimentacoes.index') }}" class="btn btn--secondary btn--sm">Limpar</a>
        @endif

    </form>
</div>

{{-- ── Tabela ──────────────────────────────────────────────────────────────── --}}
<div style="background:#fff;border:1px solid #e5e7eb;border-radius:12px;overflow:hidden;">

    @if($movimentacoes->isEmpty())
    <div style="text-align:center;padding:56px 24px;color:#9ca3af;">
        <svg width="40" height="40" viewBox="0 0 24 24" fill="none" stroke="#d1d5db" stroke-width="1.5" style="margin-bottom:12px;"><polyline points="17 1 21 5 17 9"/><path d="M3 11V9a4 4 0 014-4h14"/><polyline points="7 23 3 19 7 15"/><path d="M21 13v2a4 4 0 01-4 4H3"/></svg>
        <p style="font-size:.9rem;font-weight:500;color:#6b7280;">Nenhuma movimentação encontrada</p>
        <p style="font-size:.78rem;margin-top:4px;">Tente ajustar os filtros ou registre a primeira movimentação.</p>
    </div>
    @else

    <div style="overflow-x:auto;">
        <table class="mv-table">
            <thead>
                <tr>
                    <th>Data / Hora</th>
                    <th>Referência</th>
                    <th style="text-align:center;">Tipo</th>
                    <th>Fornecedor / Cliente</th>
                    <th>Cód. Fabricante</th>
                    <th>Produto</th>
                    <th class="num">Qtd</th>
                    <th class="num">Valor Unit.</th>
                    <th>Empresa</th>
                    <th>Observações</th>
                </tr>
            </thead>
            <tbody>
                @foreach($movimentacoes as $m)
                <tr>
                    <td style="white-space:nowrap;color:#6b7280;font-size:.75rem;">
                        {{ $m->data ? \Carbon\Carbon::parse($m->data)->format('d/m/Y H:i') : '—' }}
                    </td>
                    <td style="font-family:monospace;font-weight:600;color:#1e40af;white-space:nowrap;">
                        {{ $m->referencia ?? '—' }}
                    </td>
                    <td style="text-align:center;">
                        @if($m->tipo === 'entrada')
                            <span class="mv-badge mv-entrada">↓ Entrada</span>
                        @else
                            <span class="mv-badge mv-saida">↑ Saída</span>
                        @endif
                    </td>
                    <td style="max-width:160px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;" title="{{ $m->pessoa }}">
                        {{ $m->pessoa ?? '—' }}
                    </td>
                    <td style="font-family:monospace;font-size:.75rem;color:#6b7280;">
                        {{ $m->codigo_fabricante ?? '—' }}
                    </td>
                    <td style="max-width:200px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;" title="{{ $m->titulo_produto }}">
                        {{ $m->titulo_produto ?? '—' }}
                    </td>
                    <td class="num" style="font-weight:600;">
                        {{ number_format((float)$m->quantidade, 3, ',', '.') }}
                    </td>
                    <td class="num" style="color:#6b7280;">
                        {{ $m->valor != null ? 'R$ ' . number_format((float)$m->valor, 2, ',', '.') : '—' }}
                    </td>
                    <td style="font-size:.75rem;color:#6b7280;white-space:nowrap;">
                        {{ $m->empresa_nome ?? '—' }}
                    </td>
                    <td style="max-width:160px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;font-size:.75rem;color:#6b7280;" title="{{ $m->observacao }}">
                        {{ $m->observacao ?? '—' }}
                    </td>
                </tr>
                @endforeach
            </tbody>
        </table>
    </div>

    {{-- Paginação --}}
    @if($movimentacoes->hasPages())
    <div style="padding:12px 16px;border-top:1px solid #f3f4f6;">
        {{ $movimentacoes->links() }}
    </div>
    @endif

    @endif
</div>

{{-- ── Modal Nova Movimentação ─────────────────────────────────────────────── --}}
<div id="mv-modal" class="mv-overlay" style="display:none;" onclick="if(event.target===this) mvFecharModal()">
    <div class="mv-modal">

        <div class="mv-modal__head">
            <h3 class="mv-modal__titulo">Nova Movimentação</h3>
            <button type="button" class="mv-modal__close" onclick="mvFecharModal()">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M18 6L6 18M6 6l12 12"/></svg>
            </button>
        </div>

        <div class="mv-modal__body">
            <form id="mv-form">
                @csrf

                {{-- Tipo --}}
                <div class="form-group" style="margin-bottom:16px;">
                    <label class="form-label required">Tipo de Movimentação</label>
                    <select name="tipo" id="mv-tipo" class="form-control" required>
                        <option value="">Selecione...</option>
                        <option value="entrada">↓ Entrada — adiciona ao estoque</option>
                        <option value="saida">↑ Saída — subtrai do estoque</option>
                    </select>
                </div>

                {{-- Produto --}}
                <div class="form-group" style="margin-bottom:16px;position:relative;">
                    <label class="form-label required">Produto</label>
                    <input type="hidden" name="produto_id" id="mv-produto-id" required>
                    <input type="text" id="mv-produto-busca" class="form-control"
                           placeholder="Código interno, código fabricante, título ou EAN..."
                           autocomplete="off"
                           oninput="mvBuscarProduto(this.value)"
                           onfocus="mvBuscarProduto(this.value)">
                    <div id="mv-produto-dropdown"></div>
                    <div id="mv-produto-selecionado" style="display:none;margin-top:6px;padding:8px 10px;background:#f0fdf4;border-radius:8px;border:1px solid #bbf7d0;">
                        <p style="font-size:.8rem;font-weight:600;color:#15803d;" id="mv-produto-nome"></p>
                        <p style="font-size:.72rem;color:#6b7280;margin-top:1px;" id="mv-produto-info"></p>
                    </div>
                </div>

                {{-- Empresa + Quantidade --}}
                <div style="display:grid;grid-template-columns:1fr 1fr;gap:14px;margin-bottom:16px;">
                    <div class="form-group">
                        <label class="form-label required">Empresa</label>
                        <select name="empresa_id" id="mv-empresa-id" class="form-control" required>
                            @foreach(auth()->user()->empresas as $emp)
                                <option value="{{ $emp->id }}" {{ $emp->id === auth()->user()->empresaAtiva?->id ? 'selected' : '' }}>
                                    {{ $emp->nome_fantasia ?: $emp->razao_social }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div class="form-group">
                        <label class="form-label required">Quantidade</label>
                        <input type="number" name="quantidade" id="mv-quantidade" class="form-control"
                               min="0.001" step="0.001" placeholder="0,000" required>
                    </div>
                </div>

                {{-- Nº Referência + Valor --}}
                <div style="display:grid;grid-template-columns:1fr 1fr;gap:14px;margin-bottom:16px;">
                    <div class="form-group">
                        <label class="form-label">Nº NF / Pedido / OS</label>
                        <input type="text" name="numero_referencia" id="mv-referencia" class="form-control"
                               maxlength="100" placeholder="Ex: 000123, OS001">
                    </div>
                    <div class="form-group">
                        <label class="form-label">Valor Unitário (R$)</label>
                        <input type="text" name="preco_unitario" id="mv-valor" class="form-control"
                               placeholder="0,00" oninput="mascararMoeda(this)">
                    </div>
                </div>

                {{-- Observações --}}
                <div class="form-group" style="margin-bottom:20px;">
                    <label class="form-label">Observações</label>
                    <textarea name="observacao" id="mv-observacao" class="form-control" rows="3"
                              placeholder="Motivo do ajuste, informações complementares..."></textarea>
                </div>

                {{-- Alerta de estoque insuficiente --}}
                <div id="mv-alerta-estoque" style="display:none;padding:10px 14px;background:#fef2f2;border:1px solid #fecaca;border-radius:8px;color:#dc2626;font-size:.8rem;margin-bottom:14px;">
                    <strong>Atenção:</strong> <span id="mv-alerta-msg"></span>
                </div>

                <div style="display:flex;justify-content:flex-end;gap:10px;">
                    <button type="button" class="btn btn--secondary" onclick="mvFecharModal()">Cancelar</button>
                    <button type="submit" class="btn btn--primary" id="mv-btn-salvar">
                        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><polyline points="20 6 9 17 4 12"/></svg>
                        Registrar
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

@endsection

@pushOnce('scripts')
<script>
// ── Modal ────────────────────────────────────────────────────────────────────
function mvAbrirModal() {
    document.getElementById('mv-form').reset();
    document.getElementById('mv-produto-id').value = '';
    document.getElementById('mv-produto-selecionado').style.display = 'none';
    document.getElementById('mv-produto-dropdown').style.display = 'none';
    document.getElementById('mv-produto-busca').value = '';
    document.getElementById('mv-alerta-estoque').style.display = 'none';
    document.getElementById('mv-modal').style.display = 'flex';
}

function mvFecharModal() {
    document.getElementById('mv-modal').style.display = 'none';
}

// ── Busca de produto ─────────────────────────────────────────────────────────
let _mvTimer = null;

function mvBuscarProduto(valor) {
    clearTimeout(_mvTimer);
    const dropdown = document.getElementById('mv-produto-dropdown');

    if (!valor || valor.length < 2) {
        dropdown.style.display = 'none';
        return;
    }

    _mvTimer = setTimeout(async () => {
        try {
            const res  = await fetch(`/produtos/buscar?q=${encodeURIComponent(valor)}`, { headers: { 'Accept': 'application/json' } });
            const json = await res.json();
            const lista = json.results ?? [];

            if (!lista.length) {
                dropdown.innerHTML = '<div style="padding:12px;color:#9ca3af;font-size:.8rem;text-align:center;">Nenhum produto encontrado</div>';
                dropdown.style.display = 'block';
                return;
            }

            dropdown.innerHTML = lista.map(p => `
                <div class="mv-prod-opt" onmousedown="event.preventDefault(); mvSelecionarProduto(${p.id}, ${JSON.stringify(p.text)}, ${JSON.stringify(p.codigo_interno ?? '')}, ${JSON.stringify(p.codigo_fab ?? '')}, ${p.estoque ?? 0})">
                    <div style="font-size:.83rem;font-weight:600;color:#111827;">${p.text}</div>
                    <div style="font-size:.72rem;color:#9ca3af;margin-top:1px;">
                        ${p.codigo_interno ? 'Cód: ' + p.codigo_interno + ' · ' : ''}
                        ${p.codigo_fab    ? 'Fab: ' + p.codigo_fab + ' · '    : ''}
                        Estoque: <strong>${Number(p.estoque ?? 0).toLocaleString('pt-BR', {minimumFractionDigits:0, maximumFractionDigits:3})}</strong>
                    </div>
                </div>
            `).join('');

            dropdown.style.display = 'block';
        } catch { /* silencioso */ }
    }, 280);
}

function mvSelecionarProduto(id, titulo, codInt, codFab, estoque) {
    document.getElementById('mv-produto-id').value        = id;
    document.getElementById('mv-produto-busca').value     = titulo;
    document.getElementById('mv-produto-dropdown').style.display = 'none';

    const info = [codInt ? 'Cód: ' + codInt : null, codFab ? 'Fab: ' + codFab : null]
        .filter(Boolean).join(' · ');
    const saldoFmt = Number(estoque).toLocaleString('pt-BR', { minimumFractionDigits: 0, maximumFractionDigits: 3 });

    document.getElementById('mv-produto-nome').textContent = titulo;
    document.getElementById('mv-produto-info').textContent = (info ? info + ' · ' : '') + 'Estoque atual: ' + saldoFmt;
    document.getElementById('mv-produto-selecionado').style.display = 'block';
}

// Fecha dropdown ao clicar fora
document.addEventListener('click', function(e) {
    if (!e.target.closest('#mv-produto-busca') && !e.target.closest('#mv-produto-dropdown')) {
        document.getElementById('mv-produto-dropdown').style.display = 'none';
    }
});

// ── Submit do form ───────────────────────────────────────────────────────────
document.getElementById('mv-form').addEventListener('submit', async function(e) {
    e.preventDefault();

    if (!document.getElementById('mv-produto-id').value) {
        alerta('error', 'Selecione um produto na lista de sugestões.');
        return;
    }

    const btn = document.getElementById('mv-btn-salvar');
    btn.disabled = true;
    btn.innerHTML = '<svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" style="animation:spin 1s linear infinite"><path d="M21 12a9 9 0 11-6.219-8.56"/></svg> Salvando...';

    document.getElementById('mv-alerta-estoque').style.display = 'none';

    const formData = new FormData(this);
    // Converte vírgula → ponto no valor
    const vl = formData.get('preco_unitario');
    if (vl) formData.set('preco_unitario', vl.replace(',', '.'));

    try {
        const res  = await fetch('{{ route("movimentacoes.store") }}', {
            method: 'POST',
            headers: { 'X-CSRF-TOKEN': '{{ csrf_token() }}', 'Accept': 'application/json' },
            body: formData,
        });
        const data = await res.json();

        if (res.ok && data.sucesso) {
            alerta('success', data.mensagem ?? 'Movimentação registrada!');
            mvFecharModal();
            setTimeout(() => location.reload(), 1500);
        } else {
            const msg = data.mensagem || Object.values(data.errors ?? {}).flat().join(' ') || 'Erro ao salvar.';
            document.getElementById('mv-alerta-msg').textContent = msg;
            document.getElementById('mv-alerta-estoque').style.display = 'block';
        }
    } catch {
        alerta('error', 'Erro de conexão.');
    } finally {
        btn.disabled = false;
        btn.innerHTML = '<svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><polyline points="20 6 9 17 4 12"/></svg> Registrar';
    }
});
</script>
@endPushOnce
