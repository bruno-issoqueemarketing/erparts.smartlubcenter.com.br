@extends('layouts.app')
@section('title', 'Veículos')

@pushOnce('styles')
<style>
.placa-tag{font-family:'DM Mono',monospace;font-size:.82rem;font-weight:700;background:#1e2535;color:#fff;padding:3px 10px;border-radius:6px;letter-spacing:.08em;}
.btn-acao-vei{padding:5px 8px;border-radius:6px;border:1px solid #e5e7eb;background:#fff;cursor:pointer;color:#6b7280;transition:all .12s;display:inline-flex;align-items:center;}
.btn-acao-vei:hover{border-color:#e63946;color:#e63946;}
</style>
@endPushOnce

@section('content')

<div class="page-header">
    <div>
        <h1 class="page-title">Veículos</h1>
        <p class="page-subtitle">{{ $veiculos->total() }} veículo(s) cadastrado(s)</p>
    </div>
    <button class="btn btn--primary" onclick="abrirModalNovoVeiculo()">
        <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><path d="M12 5v14M5 12h14"/></svg>
        Novo Veículo
    </button>
</div>

{{-- Filtros --}}
<div class="card" style="margin-bottom:20px;">
    <div class="card__body" style="padding:16px 20px;">
        <form method="GET" style="display:flex;gap:10px;flex-wrap:wrap;align-items:flex-end;">
            <div class="form-group" style="flex:2;min-width:200px;margin:0;">
                <label class="form-label">Buscar</label>
                <input type="text" name="busca" class="form-control"
                       placeholder="Placa, marca, modelo ou cliente..."
                       value="{{ request('busca') }}">
            </div>
            <div class="form-group" style="min-width:130px;margin:0;">
                <label class="form-label">Marca</label>
                <input type="text" name="marca" class="form-control"
                       placeholder="Ex: Toyota"
                       value="{{ request('marca') }}">
            </div>
            <div class="form-group" style="min-width:130px;margin:0;">
                <label class="form-label">Modelo</label>
                <input type="text" name="modelo" class="form-control"
                       placeholder="Ex: Corolla"
                       value="{{ request('modelo') }}">
            </div>
            <div style="display:flex;gap:6px;align-items:flex-end;">
                <button type="submit" class="btn btn--primary btn--sm">Filtrar</button>
                <a href="{{ route('veiculos.index') }}" class="btn btn--secondary btn--sm">Limpar</a>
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
                    <th>Placa</th>
                    <th>Marca / Modelo</th>
                    <th>Ano</th>
                    <th>Cor</th>
                    <th>Combustível</th>
                    <th>KM Atual</th>
                    <th>Proprietário</th>
                    <th style="width:50px;"></th>
                </tr>
            </thead>
            <tbody>
                @forelse($veiculos as $veiculo)
                <tr>
                    <td>
                        <span class="placa-tag">{{ strtoupper($veiculo->placa) }}</span>
                    </td>
                    <td>
                        <div style="font-weight:500;">{{ $veiculo->marca }} {{ $veiculo->modelo }}</div>
                        @if($veiculo->versao)
                            <div style="font-size:.75rem;color:#9ca3af;">{{ $veiculo->versao }}</div>
                        @endif
                    </td>
                    <td>
                        @if($veiculo->ano_fabricacao || $veiculo->ano_modelo)
                            <span style="font-size:.83rem;">
                                {{ $veiculo->ano_fabricacao ?? '?' }}/{{ $veiculo->ano_modelo ?? '?' }}
                            </span>
                        @else
                            <span style="color:#d1d5db;">—</span>
                        @endif
                    </td>
                    <td>
                        @if($veiculo->cor)
                            <div style="display:flex;align-items:center;gap:6px;">
                                <span style="width:10px;height:10px;border-radius:50%;background:{{ $veiculo->corHex ?? '#9ca3af' }};border:1px solid #e5e7eb;flex-shrink:0;"></span>
                                {{ $veiculo->cor }}
                            </div>
                        @else
                            <span style="color:#d1d5db;">—</span>
                        @endif
                    </td>
                    <td>{{ $veiculo->combustivel ?? '—' }}</td>
                    <td>
                        @if($veiculo->km_atual)
                            {{ number_format($veiculo->km_atual, 0, ',', '.') }} km
                        @else
                            <span style="color:#d1d5db;">—</span>
                        @endif
                    </td>
                    <td>
                        @if($veiculo->cliente)
                            <div style="font-size:.83rem;">
                                {{ $veiculo->cliente->nome_completo ?? $veiculo->cliente->razao_social }}
                            </div>
                        @else
                            <span style="color:#d1d5db;">—</span>
                        @endif
                    </td>
                    <td>
                        <button class="btn-acao-vei"
                                onclick="abrirMenuVeiculo(event, {{ $veiculo->id }}, '{{ addslashes(strtoupper($veiculo->placa)) }}', '{{ addslashes($veiculo->marca . ' ' . $veiculo->modelo) }}')"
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
                            <path d="M5 17H3a2 2 0 01-2-2V5a2 2 0 012-2h11l5 5v9a2 2 0 01-2 2h-2"/>
                            <circle cx="7.5" cy="17.5" r="2.5"/><circle cx="17.5" cy="17.5" r="2.5"/>
                        </svg>
                        Nenhum veículo encontrado.
                        <button class="btn btn--primary btn--sm" style="margin-top:12px;display:block;margin-left:auto;margin-right:auto;"
                                onclick="abrirModalNovoVeiculo()">
                            Cadastrar primeiro veículo
                        </button>
                    </td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    {{-- Paginação --}}
    @if($veiculos->hasPages())
    <div style="padding:16px 20px;border-top:1px solid #f1f5f9;display:flex;align-items:center;justify-content:space-between;gap:12px;flex-wrap:wrap;">
        <span style="font-size:.82rem;color:#9ca3af;">
            Exibindo {{ $veiculos->firstItem() }}–{{ $veiculos->lastItem() }} de {{ $veiculos->total() }}
        </span>
        <div style="display:flex;gap:4px;">
            @if($veiculos->onFirstPage())
                <span class="btn btn--secondary btn--sm" style="opacity:.4;cursor:default;">‹ Anterior</span>
            @else
                <a href="{{ $veiculos->previousPageUrl() }}" class="btn btn--secondary btn--sm">‹ Anterior</a>
            @endif

            @foreach($veiculos->getUrlRange(max(1,$veiculos->currentPage()-2), min($veiculos->lastPage(),$veiculos->currentPage()+2)) as $page => $url)
                @if($page == $veiculos->currentPage())
                    <span class="btn btn--primary btn--sm">{{ $page }}</span>
                @else
                    <a href="{{ $url }}" class="btn btn--secondary btn--sm">{{ $page }}</a>
                @endif
            @endforeach

            @if($veiculos->hasMorePages())
                <a href="{{ $veiculos->nextPageUrl() }}" class="btn btn--secondary btn--sm">Próximo ›</a>
            @else
                <span class="btn btn--secondary btn--sm" style="opacity:.4;cursor:default;">Próximo ›</span>
            @endif
        </div>
    </div>
    @endif
</div>

{{-- Menu global de ações --}}
<div id="menu-vei-global" style="display:none;position:fixed;z-index:9999;background:#fff;border:1px solid #e5e7eb;border-radius:10px;box-shadow:0 8px 28px rgba(0,0,0,.13);padding:4px;min-width:200px;"></div>

{{-- Modal Histórico --}}
<div id="modal-historico-vei" style="display:none;position:fixed;inset:0;background:rgba(0,0,0,.5);z-index:900;align-items:center;justify-content:center;">
    <div style="background:#fff;border-radius:16px;width:700px;max-width:95vw;max-height:85vh;overflow-y:auto;box-shadow:0 24px 64px rgba(0,0,0,.2);">
        <div style="display:flex;align-items:center;justify-content:space-between;padding:18px 22px;border-bottom:1px solid #e5e7eb;position:sticky;top:0;background:#fff;z-index:10;">
            <h3 id="hist-vei-titulo" style="font-size:1rem;font-weight:600;">Histórico do Veículo</h3>
            <button onclick="document.getElementById('modal-historico-vei').style.display='none'" style="padding:4px;border-radius:6px;color:#9ca3af;">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M18 6L6 18M6 6l12 12"/></svg>
            </button>
        </div>
        <div id="hist-vei-conteudo" style="padding:20px;">
            <div style="text-align:center;padding:32px;color:#9ca3af;">Carregando...</div>
        </div>
    </div>
</div>

{{-- Modal Novo/Editar Veículo --}}
@include('veiculos.modal-form')

@pushOnce('scripts')
<script>
// ── Menu de ações global ──────────────────────────────────────
function abrirMenuVeiculo(event, id, placa, modelo) {
    event.stopPropagation();
    const menu = document.getElementById('menu-vei-global');
    menu.innerHTML = `
        <button class="mnu-item" onclick="editarVeiculo(${id});fecharMenuVei()">
            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M11 4H4a2 2 0 00-2 2v14a2 2 0 002 2h14a2 2 0 002-2v-7"/><path d="M18.5 2.5a2.121 2.121 0 013 3L12 15l-4 1 1-4 9.5-9.5z"/></svg>
            Editar
        </button>
        <button class="mnu-item" onclick="verHistorico(${id},'${placa}');fecharMenuVei()">
            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
            Ver Histórico de OS
        </button>
        <button class="mnu-item" onclick="novaOs(${id});fecharMenuVei()">
            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M14.7 6.3a1 1 0 000 1.4l1.6 1.6a1 1 0 001.4 0l3.77-3.77a6 6 0 01-7.94 7.94l-6.91 6.91a2.12 2.12 0 01-3-3l6.91-6.91a6 6 0 017.94-7.94l-3.76 3.76z"/></svg>
            Abrir Nova OS
        </button>
        <div style="height:1px;background:#f1f5f9;margin:4px 0;"></div>
        <button class="mnu-item mnu-item--danger" onclick="excluirVeiculo(${id},'${placa}');fecharMenuVei()">
            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="3 6 5 6 21 6"/><path d="M19 6l-1 14H6L5 6"/><path d="M9 6V4h6v2"/></svg>
            Excluir
        </button>`;

    const btn  = event.currentTarget;
    const rect = btn.getBoundingClientRect();
    const menuW = 210;
    let top  = rect.bottom + 6;
    let left = rect.right - menuW;
    if (left < 8) left = 8;
    if (top + 180 > window.innerHeight - 8) top = rect.top - 180 - 6;
    menu.style.top           = top + 'px';
    menu.style.left          = left + 'px';
    menu.style.display       = 'flex';
    menu.style.flexDirection = 'column';
}

function fecharMenuVei() {
    document.getElementById('menu-vei-global').style.display = 'none';
}
document.addEventListener('click', e => {
    if (!e.target.closest('#menu-vei-global') && !e.target.closest('.btn-acao-vei')) fecharMenuVei();
});
document.addEventListener('scroll', fecharMenuVei, true);

// ── Ações ─────────────────────────────────────────────────────
function abrirModalNovoVeiculo(clienteId = null) {
    document.getElementById('modal-vei-titulo').textContent = 'Novo Veículo';
    document.getElementById('form-veiculo').reset();
    document.getElementById('form-veiculo').action = '{{ route("veiculos.store") }}';
    document.getElementById('form-veiculo-method').value = 'POST';
    if (clienteId && typeof $.fn.select2 !== 'undefined') {
        // Pré-seleciona o cliente se informado
        // O Select2 precisa de uma option já criada
    }
    document.getElementById('modal-veiculo').style.display = 'flex';
    document.getElementById('vei-placa').focus();
}

async function editarVeiculo(id) {
    document.getElementById('modal-vei-titulo').textContent = 'Editar Veículo';
    document.getElementById('form-veiculo').action = `/veiculos/${id}`;
    document.getElementById('form-veiculo-method').value = 'PUT';
    document.getElementById('modal-veiculo').style.display = 'flex';

    // Busca dados do veículo direto do banco via tinker na rota de historico
    try {
        const res  = await fetch(`/veiculos/${id}/historico`, { headers: { 'Accept': 'application/json' } });
        const json = await res.json();
        const v    = json.dados?.veiculo ?? {};

        document.getElementById('vei-placa').value          = v.placa         ?? '';
        document.getElementById('vei-marca').value          = v.marca         ?? '';
        document.getElementById('vei-modelo').value         = v.modelo        ?? '';
        document.getElementById('vei-cor').value            = v.cor           ?? '';
        document.getElementById('vei-km').value             = v.km_atual      ?? '';
    } catch (e) {
        alerta('error', 'Erro ao carregar veículo.');
        document.getElementById('modal-veiculo').style.display = 'none';
    }
}

async function verHistorico(id, placa) {
    document.getElementById('hist-vei-titulo').textContent = `Histórico — ${placa}`;
    document.getElementById('hist-vei-conteudo').innerHTML = '<div style="text-align:center;padding:32px;color:#9ca3af;">Carregando...</div>';
    document.getElementById('modal-historico-vei').style.display = 'flex';

    try {
        const res  = await fetch(`/veiculos/${id}/historico`, { headers: { 'Accept': 'application/json' } });
        const json = await res.json();
        const d    = json.dados ?? {};
        const os   = d.ordens_servico ?? [];
        const v    = d.veiculo ?? {};

        let html = `
            <div style="display:grid;grid-template-columns:repeat(3,1fr);gap:12px;margin-bottom:20px;padding:16px;background:#f9fafb;border-radius:10px;">
                <div><span style="font-size:.72rem;color:#9ca3af;display:block;">PLACA</span><strong style="font-family:'DM Mono',monospace;">${v.placa ?? '—'}</strong></div>
                <div><span style="font-size:.72rem;color:#9ca3af;display:block;">MODELO</span><strong>${v.marca ?? ''} ${v.modelo ?? ''}</strong></div>
                <div><span style="font-size:.72rem;color:#9ca3af;display:block;">ANO</span><strong>${v.ano_modelo ?? '—'}</strong></div>
                <div><span style="font-size:.72rem;color:#9ca3af;display:block;">COR</span><strong>${v.cor ?? '—'}</strong></div>
                <div><span style="font-size:.72rem;color:#9ca3af;display:block;">KM ATUAL</span><strong>${v.km_atual ? Number(v.km_atual).toLocaleString('pt-BR') + ' km' : '—'}</strong></div>
            </div>`;

        if (os.length === 0) {
            html += '<div style="text-align:center;padding:32px;color:#9ca3af;">Nenhuma ordem de serviço para este veículo.</div>';
        } else {
            html += `<h4 style="font-size:.85rem;font-weight:600;margin-bottom:12px;">Ordens de Serviço (${os.length})</h4>
            <table class="erp-table">
                <thead><tr><th>Nº OS</th><th>Data</th><th>KM</th><th>Status</th><th>Total</th></tr></thead>
                <tbody>`;
            os.forEach(o => {
                html += `<tr>
                    <td><span style="font-family:'DM Mono',monospace;">#${o.id}</span></td>
                    <td>${o.data ?? '—'}</td>
                    <td>${o.km ? Number(o.km).toLocaleString('pt-BR') + ' km' : '—'}</td>
                    <td>${o.status ?? '—'}</td>
                    <td>R$ ${parseFloat(o.total ?? 0).toFixed(2).replace('.',',')}</td>
                </tr>`;
            });
            html += '</tbody></table>';
        }

        document.getElementById('hist-vei-conteudo').innerHTML = html;
    } catch (e) {
        document.getElementById('hist-vei-conteudo').innerHTML = '<div style="text-align:center;padding:32px;color:#e63946;">Erro ao carregar histórico.</div>';
    }
}

function novaOs(veiculoId) {
    window.location.href = `/ordens-servico?veiculo_id=${veiculoId}`;
}

async function excluirVeiculo(id, placa) {
    const ok = await confirmarExclusao(`Excluir o veículo "${placa}"?`);
    if (!ok) return;
    const { ok: s, data } = await ajax(`/veiculos/${id}`, { method: 'DELETE' });
    if (s) { alerta('success', data.mensagem); setTimeout(() => location.reload(), 1200); }
    else   { alerta('error', data.mensagem); }
}

// ── Submit form veículo ────────────────────────────────────────
document.getElementById('form-veiculo')?.addEventListener('submit', async function(e) {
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
            alerta('success', data.mensagem ?? 'Veículo salvo com sucesso!');
            document.getElementById('modal-veiculo').style.display = 'none';
            setTimeout(() => location.reload(), 1500);
        } else {
            const erros = data.erros ?? data.errors ?? {};
            alerta('error', Object.values(erros).flat().join('\n') || data.mensagem || 'Erro ao salvar.');
        }
    } catch { alerta('error', 'Erro de conexão.'); }
});

// Init Select2
document.addEventListener('DOMContentLoaded', () => {
    if (typeof $.fn.select2 !== 'undefined') {
        $('#vei-cliente-id').select2({
            language: 'pt-BR',
            width: '100%',
            dropdownParent: $('#modal-veiculo'),
            ajax: {
                url: '/clientes/buscar',
                dataType: 'json',
                delay: 300,
                data: params => ({ q: params.term }),
                processResults: data => ({ results: data.results }),
                cache: true,
            },
            minimumInputLength: 2,
            placeholder: 'Buscar cliente pelo nome ou CPF/CNPJ...',
        });
    }
});
</script>
@endPushOnce

@endsection
