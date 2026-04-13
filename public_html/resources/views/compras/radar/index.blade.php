@extends('layouts.app')
@section('title', 'Radar XML — NF-e Emitidas para a Empresa')

@pushOnce('styles')
<style>
.manifesto-pill{display:inline-flex;align-items:center;gap:4px;padding:3px 10px;border-radius:20px;font-size:.72rem;font-weight:700;cursor:pointer;transition:all .15s;}
.manifesto-pill:hover{opacity:.85;}
.m-ciente{background:rgba(59,130,246,.1);color:#1e3a8a;}
.m-autorizado{background:rgba(16,185,129,.1);color:#065f46;}
.m-desconhecido{background:rgba(239,68,68,.1);color:#991b1b;}
.m-nao_realizada{background:#f1f5f9;color:#9ca3af;}
.btn-ac{padding:4px 8px;border-radius:6px;border:1px solid #e5e7eb;background:#fff;cursor:pointer;color:#6b7280;font-size:.75rem;display:inline-flex;align-items:center;gap:4px;transition:all .12s;}
.btn-ac:hover{border-color:#e63946;color:#e63946;}
.info-box{background:rgba(59,130,246,.05);border:1px solid rgba(59,130,246,.15);border-radius:10px;padding:12px 14px;margin-bottom:18px;}
</style>
@endPushOnce

@section('content')

<div class="page-header">
    <div>
        <h1 class="page-title">Radar XML</h1>
        <p class="page-subtitle">NF-e emitidas para a sua empresa</p>
    </div>
    <div style="display:flex;gap:8px;">
        <button class="btn btn--secondary btn--sm" onclick="abrirBuscaChave()">
            <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="11" cy="11" r="8"/><path d="M21 21l-4.35-4.35"/></svg>
            Buscar por Chave
        </button>
        <a href="{{ route('compras.xml-manual') }}" class="btn btn--secondary btn--sm">
            <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="21 15 21 19 3 19 3 15"/><polyline points="7 10 12 15 17 10"/><line x1="12" y1="15" x2="12" y2="3"/></svg>
            Importar XML Manual
        </a>
        <a href="{{ route('compras.index') }}" class="btn btn--secondary btn--sm">Lista de Compras</a>
    </div>
</div>

<div class="info-box">
    <p style="font-size:.82rem;color:#374151;">
        📡 O Radar XML monitora as notas fiscais emitidas para o CNPJ da sua empresa. Para manifestar ciência ou autorização, clique no badge de manifestação de cada nota. Para dar entrada no estoque, use o botão <strong>Dar Entrada</strong>.
    </p>
</div>

{{-- Filtros --}}
<div class="card" style="margin-bottom:16px;">
    <div class="card__body" style="padding:12px 18px;">
        <form method="GET" style="display:flex;gap:8px;flex-wrap:wrap;align-items:center;">
            <select name="manifestacao" class="form-control" style="height:34px;font-size:.82rem;min-width:160px;">
                <option value="">Todas manifestações</option>
                <option value="nao_realizada" {{ request('manifestacao')==='nao_realizada' ? 'selected':'' }}>Não realizadas</option>
                <option value="ciente"        {{ request('manifestacao')==='ciente'        ? 'selected':'' }}>Ciente</option>
                <option value="autorizado"    {{ request('manifestacao')==='autorizado'    ? 'selected':'' }}>Autorizado</option>
                <option value="desconhecido"  {{ request('manifestacao')==='desconhecido'  ? 'selected':'' }}>Desconhecido</option>
            </select>
            <input type="text" name="busca" class="form-control" placeholder="Nº NF, chave acesso, fornecedor..."
                   value="{{ request('busca') }}" style="height:34px;flex:2;min-width:180px;">
            <button type="submit" class="btn btn--primary btn--sm">Filtrar</button>
            <a href="{{ route('compras.radar') }}" class="btn btn--secondary btn--sm">Limpar</a>
        </form>
    </div>
</div>

<div class="card">
    <div style="overflow-x:auto;">
        <table class="erp-table">
            <thead>
                <tr>
                    <th>NF / Série</th>
                    <th>Emitente (Fornecedor)</th>
                    <th>Chave de Acesso</th>
                    <th>Data Emissão</th>
                    <th>Valor</th>
                    <th>Manifestação</th>
                    <th>Ações</th>
                </tr>
            </thead>
            <tbody>
                @forelse($compras as $compra)
                <tr id="row-{{ $compra->id }}">
                    <td>
                        <div style="font-family:'DM Mono',monospace;font-weight:700;">{{ $compra->numero_nf ?? '—' }}</div>
                        @if($compra->serie_nf)<div style="font-size:.7rem;color:#9ca3af;">Série {{ $compra->serie_nf }}</div>@endif
                    </td>
                    <td>
                        <div style="font-weight:500;font-size:.85rem;">{{ $compra->fornecedor?->razao_social ?? '—' }}</div>
                        @if($compra->fornecedor?->cnpj)
                            <div style="font-size:.7rem;color:#9ca3af;font-family:'DM Mono',monospace;">{{ $compra->fornecedor->cnpj }}</div>
                        @endif
                    </td>
                    <td>
                        @if($compra->chave_acesso)
                            <div style="font-family:'DM Mono',monospace;font-size:.67rem;color:#6b7280;max-width:180px;word-break:break-all;">{{ $compra->chave_acesso }}</div>
                        @else
                            <span style="color:#d1d5db;">—</span>
                        @endif
                    </td>
                    <td style="font-size:.83rem;">{{ $compra->data_emissao?->format('d/m/Y') ?? '—' }}</td>
                    <td><span style="font-weight:700;">R$ {{ number_format($compra->valor_total ?? 0, 2, ',', '.') }}</span></td>
                    <td>
                        @php
                            $mClasses = ['ciente'=>'m-ciente','autorizado'=>'m-autorizado','desconhecido'=>'m-desconhecido','nao_realizada'=>'m-nao_realizada'];
                            $mLabels  = ['ciente'=>'Ciente','autorizado'=>'Autorizado','desconhecido'=>'Desconhecido','nao_realizada'=>'Não realizada'];
                        @endphp
                        <div id="manifesto-{{ $compra->id }}" class="manifesto-pill {{ $mClasses[$compra->manifestacao] ?? '' }}"
                             onclick="abrirManifestacao({{ $compra->id }}, '{{ $compra->manifestacao }}')">
                            {{ $mLabels[$compra->manifestacao] ?? $compra->manifestacao }}
                            <svg width="11" height="11" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="6 9 12 15 18 9"/></svg>
                        </div>
                    </td>
                    <td>
                        <div style="display:flex;gap:4px;flex-wrap:wrap;">
                            <a href="{{ route('compras.entrada', ['compra_id' => $compra->id]) }}" class="btn-ac" title="Dar entrada no estoque">
                                <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="17 1 21 5 17 9"/><path d="M3 11V9a4 4 0 014-4h14"/><polyline points="7 23 3 19 7 15"/><path d="M21 13v2a4 4 0 01-4 4H3"/></svg>
                                Dar Entrada
                            </a>
                            @if($compra->pdf_url)
                                <a href="{{ $compra->pdf_url }}" target="_blank" class="btn-ac">PDF</a>
                            @endif
                            @if($compra->xml_content)
                                <button class="btn-ac" onclick="downloadXml({{ $compra->id }})">XML</button>
                            @endif
                        </div>
                    </td>
                </tr>
                @empty
                <tr>
                    <td colspan="7" style="text-align:center;padding:48px;color:#9ca3af;">
                        <svg width="40" height="40" viewBox="0 0 24 24" fill="none" stroke="#d1d5db" stroke-width="1.5" style="margin:0 auto 12px;display:block;">
                            <circle cx="12" cy="12" r="2"/><path d="M16.24 7.76a6 6 0 010 8.49m-8.48-.01a6 6 0 010-8.49m11.31-2.82a10 10 0 010 14.14m-14.14 0a10 10 0 010-14.14"/>
                        </svg>
                        Nenhuma NF-e encontrada no radar.
                        <p style="font-size:.8rem;margin-top:8px;">Use o botão "Importar XML Manual" para adicionar uma nota.</p>
                    </td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @if($compras->hasPages())
    <div style="padding:13px 18px;border-top:1px solid #f1f5f9;display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:10px;">
        <span style="font-size:.82rem;color:#9ca3af;">{{ $compras->firstItem() }}–{{ $compras->lastItem() }} de {{ $compras->total() }}</span>
        <div style="display:flex;gap:4px;">
            @if($compras->onFirstPage())<span class="btn btn--secondary btn--sm" style="opacity:.4;cursor:default;">‹</span>
            @else <a href="{{ $compras->previousPageUrl() }}" class="btn btn--secondary btn--sm">‹</a>@endif
            @foreach($compras->getUrlRange(max(1,$compras->currentPage()-2),min($compras->lastPage(),$compras->currentPage()+2)) as $page => $url)
                @if($page==$compras->currentPage())<span class="btn btn--primary btn--sm">{{ $page }}</span>
                @else <a href="{{ $url }}" class="btn btn--secondary btn--sm">{{ $page }}</a>@endif
            @endforeach
            @if($compras->hasMorePages())<a href="{{ $compras->nextPageUrl() }}" class="btn btn--secondary btn--sm">›</a>
            @else <span class="btn btn--secondary btn--sm" style="opacity:.4;cursor:default;">›</span>@endif
        </div>
    </div>
    @endif
</div>

{{-- Modal: Buscar por Chave de Acesso --}}
<div id="modal-busca-chave" style="display:none;position:fixed;inset:0;background:rgba(0,0,0,.5);z-index:900;align-items:center;justify-content:center;">
    <div style="background:#fff;border-radius:16px;width:560px;max-width:96vw;box-shadow:0 24px 64px rgba(0,0,0,.2);padding:28px 28px 24px;">
        <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:18px;">
            <div>
                <h3 style="font-size:1rem;font-weight:600;margin:0;">Buscar Nota por Chave de Acesso</h3>
                <p style="font-size:.78rem;color:#9ca3af;margin:3px 0 0;">Para notas que o radar não detectou automaticamente</p>
            </div>
            <button onclick="fecharBuscaChave()" style="padding:5px;border-radius:7px;color:#9ca3af;" onmouseover="this.style.background='#f3f4f6'" onmouseout="this.style.background='none'">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M18 6L6 18M6 6l12 12"/></svg>
            </button>
        </div>

        <div class="form-group" style="margin-bottom:16px;">
            <label class="form-label required">Chave de Acesso (44 dígitos)</label>
            <input type="text" id="input-chave-acesso" class="form-control"
                   placeholder="00000000000000000000000000000000000000000000"
                   maxlength="44" style="font-family:'DM Mono',monospace;font-size:.82rem;letter-spacing:.5px;"
                   oninput="this.value=this.value.replace(/\D/g,'').slice(0,44); atualizarContadorChave()"
                   onkeydown="if(event.key==='Enter') buscarChave()">
            <div style="display:flex;justify-content:space-between;margin-top:4px;">
                <span style="font-size:.72rem;color:#9ca3af;">Cole ou digite os 44 dígitos da chave de acesso da NF-e</span>
                <span id="contador-chave" style="font-size:.72rem;color:#9ca3af;">0/44</span>
            </div>
        </div>

        <div id="resultado-chave" style="display:none;margin-bottom:16px;"></div>

        <div style="display:flex;gap:8px;justify-content:flex-end;">
            <button class="btn btn--secondary" onclick="fecharBuscaChave()">Cancelar</button>
            <button class="btn btn--primary" id="btn-buscar-chave" onclick="buscarChave()">
                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="11" cy="11" r="8"/><path d="M21 21l-4.35-4.35"/></svg>
                Buscar Nota
            </button>
        </div>
    </div>
</div>

@pushOnce('scripts')
<script>
const MANIFESTO_LABELS = { ciente:'Ciente', autorizado:'Autorizado', desconhecido:'Desconhecido', nao_realizada:'Não realizada' };
const MANIFESTO_CLASSES= { ciente:'m-ciente', autorizado:'m-autorizado', desconhecido:'m-desconhecido', nao_realizada:'m-nao_realizada' };

// ── Busca por Chave de Acesso ─────────────────────────────────
function abrirBuscaChave() {
    document.getElementById('input-chave-acesso').value = '';
    document.getElementById('resultado-chave').style.display = 'none';
    document.getElementById('contador-chave').textContent = '0/44';
    document.getElementById('modal-busca-chave').style.display = 'flex';
    setTimeout(() => document.getElementById('input-chave-acesso').focus(), 100);
}

function fecharBuscaChave() {
    document.getElementById('modal-busca-chave').style.display = 'none';
}

function atualizarContadorChave() {
    const len = document.getElementById('input-chave-acesso').value.length;
    const el  = document.getElementById('contador-chave');
    el.textContent = `${len}/44`;
    el.style.color = len === 44 ? '#16a34a' : '#9ca3af';
}

async function buscarChave() {
    const chave = document.getElementById('input-chave-acesso').value.replace(/\D/g,'');
    if (chave.length !== 44) {
        alerta('error', 'A chave de acesso deve ter exatamente 44 dígitos.');
        return;
    }

    const btn  = document.getElementById('btn-buscar-chave');
    btn.disabled    = true;
    btn.textContent = 'Buscando...';

    const res = document.getElementById('resultado-chave');
    res.style.display = 'none';

    try {
        const { ok, data } = await ajax(`{{ route('compras.buscar-chave') }}?chave=${chave}`, { method: 'GET' });

        if (ok && data.dados) {
            const d = data.dados;
            res.style.display = 'block';

            if (d.existe) {
                res.innerHTML = `
                    <div style="background:rgba(59,130,246,.06);border:1px solid rgba(59,130,246,.2);border-radius:10px;padding:14px 16px;">
                        <p style="font-size:.83rem;font-weight:600;color:#1e3a8a;margin:0 0 8px;">
                            ℹ️ Nota já cadastrada no sistema
                        </p>
                        <p style="font-size:.8rem;color:#374151;margin:0 0 12px;">
                            NF <strong>${d.numero_nf ?? '—'}</strong> · Status: <strong>${d.status}</strong>
                        </p>
                        <a href="${d.entrada_url}" class="btn btn--primary btn--sm">Abrir / Dar Entrada</a>
                    </div>`;
            } else {
                res.innerHTML = `
                    <div style="background:rgba(16,185,129,.06);border:1px solid rgba(16,185,129,.2);border-radius:10px;padding:14px 16px;">
                        <p style="font-size:.83rem;font-weight:600;color:#065f46;margin:0 0 6px;">
                            ✅ Chave válida — nota não encontrada no radar
                        </p>
                        <p style="font-size:.8rem;color:#374151;margin:0 0 12px;">
                            Um rascunho foi criado. Preencha os dados da nota na próxima tela.
                        </p>
                        <a href="${d.entrada_url}" class="btn btn--primary btn--sm">Preencher e Dar Entrada</a>
                    </div>`;
            }
        } else {
            res.style.display = 'block';
            res.innerHTML = `<div style="background:rgba(239,68,68,.06);border:1px solid rgba(239,68,68,.2);border-radius:10px;padding:12px 14px;font-size:.82rem;color:#991b1b;">
                ❌ ${data.mensagem ?? 'Erro ao buscar a chave.'}</div>`;
        }
    } catch(e) {
        alerta('error', 'Erro de conexão.');
    } finally {
        btn.disabled    = false;
        btn.innerHTML   = '<svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="11" cy="11" r="8"/><path d="M21 21l-4.35-4.35"/></svg> Buscar Nota';
    }
}

// Fechar modal ao clicar fora
document.getElementById('modal-busca-chave').addEventListener('click', function(e) {
    if (e.target === this) fecharBuscaChave();
});

async function abrirManifestacao(id, atual) {
    const { value: tipo, isConfirmed } = await Swal.fire({
        title: 'Manifestar NF-e',
        input: 'select',
        inputOptions: MANIFESTO_LABELS,
        inputValue: atual,
        showCancelButton: true,
        confirmButtonText: 'Confirmar',
        cancelButtonText: 'Cancelar',
        confirmButtonColor: '#e63946',
    });
    if (!isConfirmed || !tipo) return;

    const { ok, data } = await ajax(`/compras/${id}/manifestar`, { method: 'POST', body: { tipo } });
    if (ok) {
        const badge = document.getElementById(`manifesto-${id}`);
        badge.className = `manifesto-pill ${MANIFESTO_CLASSES[tipo]}`;
        badge.innerHTML = `${MANIFESTO_LABELS[tipo]} <svg width="11" height="11" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="6 9 12 15 18 9"/></svg>`;
        badge.setAttribute('onclick', `abrirManifestacao(${id}, '${tipo}')`);
        alerta('success', data.mensagem);
    } else {
        alerta('error', data.mensagem);
    }
}
</script>
@endPushOnce

@endsection
