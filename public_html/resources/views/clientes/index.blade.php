@extends('layouts.app')
@section('title', 'Clientes')

@pushOnce('styles')
<style>
.btn-acao-cli{padding:5px 8px;border-radius:6px;border:1px solid #e5e7eb;background:#fff;cursor:pointer;color:#6b7280;transition:all .12s;display:inline-flex;align-items:center;}
.btn-acao-cli:hover{border-color:#e63946;color:#e63946;}
</style>
@endPushOnce

@section('content')

<div class="page-header">
    <div>
        <h1 class="page-title">Clientes</h1>
        <p class="page-subtitle">{{ $clientes->total() }} cliente(s) cadastrado(s)</p>
    </div>
    <button class="btn btn--primary" onclick="abrirModalNovoCliente()">
        <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><path d="M12 5v14M5 12h14"/></svg>
        Novo Cliente
    </button>
</div>

{{-- Filtros --}}
<div class="card" style="margin-bottom:20px;">
    <div class="card__body" style="padding:16px 20px;">
        <form method="GET" style="display:flex;gap:10px;flex-wrap:wrap;align-items:flex-end;">
            <div class="form-group" style="flex:2;min-width:220px;margin:0;">
                <label class="form-label">Buscar</label>
                <input type="text" name="busca" class="form-control"
                       placeholder="Nome, CPF, CNPJ, telefone ou e-mail..."
                       value="{{ request('busca') }}">
            </div>
            <div class="form-group" style="min-width:130px;margin:0;">
                <label class="form-label">Status</label>
                <select name="status" class="form-control">
                    <option value="">Todos</option>
                    <option value="ativo"   {{ request('status') === 'ativo'   ? 'selected' : '' }}>Ativo</option>
                    <option value="inativo" {{ request('status') === 'inativo' ? 'selected' : '' }}>Inativo</option>
                </select>
            </div>
            <div style="display:flex;gap:6px;align-items:flex-end;">
                <button type="submit" class="btn btn--primary btn--sm">Filtrar</button>
                <a href="{{ route('clientes.index') }}" class="btn btn--secondary btn--sm">Limpar</a>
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
                    <th>ID</th>
                    <th>Nome / Razão Social</th>
                    <th>CPF / CNPJ</th>
                    <th>Telefone</th>
                    <th>WhatsApp</th>
                    <th>E-mail</th>
                    <th>Status</th>
                    <th style="width:50px;"></th>
                </tr>
            </thead>
            <tbody>
                @forelse($clientes as $cliente)
                <tr>
                    <td style="font-family:'DM Mono',monospace;font-size:.78rem;color:#9ca3af;">
                        #{{ $cliente->id }}
                    </td>
                    <td>
                        <div style="font-weight:500;">
                            {{ $cliente->nome_completo ?? $cliente->razao_social }}
                        </div>
                        @if($cliente->nome_fantasia)
                            <div style="font-size:.75rem;color:#9ca3af;">{{ $cliente->nome_fantasia }}</div>
                        @endif
                        @if($cliente->apelido)
                            <div style="font-size:.75rem;color:#6b7280;">"{{ $cliente->apelido }}"</div>
                        @endif
                    </td>
                    <td style="font-family:'DM Mono',monospace;font-size:.8rem;">
                        {{ $cliente->cpf ?? $cliente->cnpj ?? '—' }}
                    </td>
                    @php
                        $telefone = $cliente->contatos->where('tipo','telefone_fixo')->first()?->valor;
                        $whatsapp = $cliente->contatos->where('tipo','whatsapp')->first()?->valor;
                        $email    = $cliente->contatos->where('tipo','email')->first()?->valor;
                    @endphp
                    <td>{{ $telefone ?? '—' }}</td>
                    <td>
                        @if($whatsapp)
                            <a href="https://wa.me/55{{ preg_replace('/\D/', '', $whatsapp) }}"
                               target="_blank"
                               style="color:#25d366;display:flex;align-items:center;gap:4px;font-size:.83rem;">
                                <svg width="14" height="14" viewBox="0 0 24 24" fill="currentColor"><path d="M17.472 14.382c-.297-.149-1.758-.867-2.03-.967-.273-.099-.471-.148-.67.15-.197.297-.767.966-.94 1.164-.173.199-.347.223-.644.075-.297-.15-1.255-.463-2.39-1.475-.883-.788-1.48-1.761-1.653-2.059-.173-.297-.018-.458.13-.606.134-.133.298-.347.446-.52.149-.174.198-.298.298-.497.099-.198.05-.371-.025-.52-.075-.149-.669-1.612-.916-2.207-.242-.579-.487-.5-.669-.51-.173-.008-.371-.01-.57-.01-.198 0-.52.074-.792.372-.272.297-1.04 1.016-1.04 2.479 0 1.462 1.065 2.875 1.213 3.074.149.198 2.096 3.2 5.077 4.487.709.306 1.262.489 1.694.625.712.227 1.36.195 1.871.118.571-.085 1.758-.719 2.006-1.413.248-.694.248-1.289.173-1.413-.074-.124-.272-.198-.57-.347m-5.421 7.403h-.004a9.87 9.87 0 01-5.031-1.378l-.361-.214-3.741.982.998-3.648-.235-.374a9.86 9.86 0 01-1.51-5.26c.001-5.45 4.436-9.884 9.888-9.884 2.64 0 5.122 1.03 6.988 2.898a9.825 9.825 0 012.893 6.994c-.003 5.45-4.437 9.884-9.885 9.884m8.413-18.297A11.815 11.815 0 0012.05 0C5.495 0 .16 5.335.157 11.892c0 2.096.547 4.142 1.588 5.945L.057 24l6.305-1.654a11.882 11.882 0 005.683 1.448h.005c6.554 0 11.89-5.335 11.893-11.893a11.821 11.821 0 00-3.48-8.413z"/></svg>
                                {{ $whatsapp }}
                            </a>
                        @else
                            <span style="color:#d1d5db;">—</span>
                        @endif
                    </td>
                    <td style="font-size:.83rem;">{{ $email ?? '—' }}</td>
                    <td>
                        @if($cliente->status === 'ativo')
                            <span class="badge badge--green">Ativo</span>
                        @else
                            <span class="badge badge--gray">Inativo</span>
                        @endif
                    </td>
                    <td>
                        <button class="btn-acao-cli"
                                onclick="abrirMenuCliente(event, {{ $cliente->id }}, '{{ addslashes($cliente->nome_completo ?? $cliente->razao_social) }}')"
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
                            <path d="M20 21v-2a4 4 0 00-4-4H8a4 4 0 00-4 4v2"/><circle cx="12" cy="7" r="4"/>
                        </svg>
                        Nenhum cliente encontrado.
                        <button class="btn btn--primary btn--sm" style="margin-top:12px;display:block;margin-left:auto;margin-right:auto;"
                                onclick="abrirModalNovoCliente()">
                            Cadastrar primeiro cliente
                        </button>
                    </td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    {{-- Paginação --}}
    @if($clientes->hasPages())
    <div style="padding:16px 20px;border-top:1px solid #f1f5f9;display:flex;align-items:center;justify-content:space-between;gap:12px;flex-wrap:wrap;">
        <span style="font-size:.82rem;color:#9ca3af;">
            Exibindo {{ $clientes->firstItem() }}–{{ $clientes->lastItem() }} de {{ $clientes->total() }}
        </span>
        <div style="display:flex;gap:4px;">
            @if($clientes->onFirstPage())
                <span class="btn btn--secondary btn--sm" style="opacity:.4;cursor:default;">‹ Anterior</span>
            @else
                <a href="{{ $clientes->previousPageUrl() }}" class="btn btn--secondary btn--sm">‹ Anterior</a>
            @endif

            @foreach($clientes->getUrlRange(max(1,$clientes->currentPage()-2), min($clientes->lastPage(),$clientes->currentPage()+2)) as $page => $url)
                @if($page == $clientes->currentPage())
                    <span class="btn btn--primary btn--sm">{{ $page }}</span>
                @else
                    <a href="{{ $url }}" class="btn btn--secondary btn--sm">{{ $page }}</a>
                @endif
            @endforeach

            @if($clientes->hasMorePages())
                <a href="{{ $clientes->nextPageUrl() }}" class="btn btn--secondary btn--sm">Próximo ›</a>
            @else
                <span class="btn btn--secondary btn--sm" style="opacity:.4;cursor:default;">Próximo ›</span>
            @endif
        </div>
    </div>
    @endif
</div>

{{-- Menu global de ações --}}
<div id="menu-cli-global" style="display:none;position:fixed;z-index:9999;background:#fff;border:1px solid #e5e7eb;border-radius:10px;box-shadow:0 8px 28px rgba(0,0,0,.13);padding:4px;min-width:200px;"></div>

{{-- Modal Novo/Editar Cliente --}}
@include('clientes.modal-form')

{{-- Modal Ver Negociações --}}
{{-- ── Modal Negociações ─────────────────────────────────────────────── --}}
<div id="modal-negociacoes" style="display:none;position:fixed;inset:0;background:rgba(0,0,0,.5);z-index:900;align-items:center;justify-content:center;">
    <div style="background:#fff;border-radius:16px;width:920px;max-width:96vw;max-height:90vh;display:flex;flex-direction:column;box-shadow:0 24px 64px rgba(0,0,0,.2);">
        <div style="display:flex;align-items:center;justify-content:space-between;padding:18px 22px;border-bottom:1px solid #e5e7eb;flex-shrink:0;">
            <div>
                <h3 id="neg-titulo" style="font-size:1rem;font-weight:600;">Histórico de Negociações</h3>
                <p id="neg-subtitulo" style="font-size:.75rem;color:#9ca3af;"></p>
            </div>
            <button onclick="document.getElementById('modal-negociacoes').style.display='none'" style="padding:4px;border-radius:6px;color:#9ca3af;">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M18 6L6 18M6 6l12 12"/></svg>
            </button>
        </div>
        <div id="neg-conteudo" style="padding:0;overflow-y:auto;flex:1;">
            <div style="text-align:center;padding:40px;color:#9ca3af;">Carregando...</div>
        </div>
        <div id="neg-paginacao" style="padding:12px 20px;border-top:1px solid #f1f5f9;display:flex;align-items:center;justify-content:space-between;flex-shrink:0;"></div>
    </div>
</div>

{{-- ── Modal Detalhe Negociação ──────────────────────────────────────── --}}
<div id="modal-neg-detalhe" style="display:none;position:fixed;inset:0;background:rgba(0,0,0,.6);z-index:910;align-items:center;justify-content:center;">
    <div style="background:#fff;border-radius:16px;width:700px;max-width:96vw;max-height:90vh;display:flex;flex-direction:column;box-shadow:0 24px 64px rgba(0,0,0,.25);">
        <div style="display:flex;align-items:center;justify-content:space-between;padding:16px 22px;border-bottom:1px solid #e5e7eb;flex-shrink:0;">
            <h3 id="neg-det-titulo" style="font-size:1rem;font-weight:600;"></h3>
            <button onclick="document.getElementById('modal-neg-detalhe').style.display='none'" style="padding:4px;border-radius:6px;color:#9ca3af;">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M18 6L6 18M6 6l12 12"/></svg>
            </button>
        </div>
        <div id="neg-det-conteudo" style="padding:20px;overflow-y:auto;flex:1;">
            <div style="text-align:center;padding:40px;color:#9ca3af;">Carregando...</div>
        </div>
        <div id="neg-det-footer" style="padding:12px 20px;border-top:1px solid #f1f5f9;display:flex;gap:8px;justify-content:flex-end;flex-shrink:0;"></div>
    </div>
</div>

@pushOnce('scripts')
<script>
// ── Menu de ações global ─────────────────────────────────────
function abrirMenuCliente(event, id, nome) {
    event.stopPropagation();
    const menu = document.getElementById('menu-cli-global');
    menu.innerHTML = `
        <button class="mnu-item" onclick="editarCliente(${id});fecharMenuCli()">
            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M11 4H4a2 2 0 00-2 2v14a2 2 0 002 2h14a2 2 0 002-2v-7"/><path d="M18.5 2.5a2.121 2.121 0 013 3L12 15l-4 1 1-4 9.5-9.5z"/></svg>
            Editar
        </button>
        <button class="mnu-item" onclick="verNegociacoes(${id},'${nome.replace(/'/g,"\\'")}');fecharMenuCli()">
            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M14 2H6a2 2 0 00-2 2v16a2 2 0 002 2h12a2 2 0 002-2V8z"/><polyline points="14 2 14 8 20 8"/></svg>
            Ver Negociações
        </button>
        <button class="mnu-item" onclick="abrirPdvCliente(${id});fecharMenuCli()">
            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M6 2L3 6v14a2 2 0 002 2h14a2 2 0 002-2V6l-3-4z"/><line x1="3" y1="6" x2="21" y2="6"/></svg>
            Abrir PDV
        </button>
        <div style="height:1px;background:#f1f5f9;margin:4px 0;"></div>
        <button class="mnu-item mnu-item--danger" onclick="excluirCliente(${id},'${nome.replace(/'/g,"\\'")}');fecharMenuCli()">
            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="3 6 5 6 21 6"/><path d="M19 6l-1 14H6L5 6"/><path d="M9 6V4h6v2"/></svg>
            Excluir
        </button>`;

    const btn  = event.currentTarget;
    const rect = btn.getBoundingClientRect();
    const menuW = 200;
    let top  = rect.bottom + 6;
    let left = rect.right - menuW;
    if (left < 8) left = 8;
    if (top + 200 > window.innerHeight - 8) top = rect.top - 200 - 6;

    menu.style.top           = top + 'px';
    menu.style.left          = left + 'px';
    menu.style.display       = 'flex';
    menu.style.flexDirection = 'column';
}

function fecharMenuCli() {
    document.getElementById('menu-cli-global').style.display = 'none';
}

document.addEventListener('click', e => {
    if (!e.target.closest('#menu-cli-global') && !e.target.closest('.btn-acao-cli')) fecharMenuCli();
});
document.addEventListener('scroll', fecharMenuCli, true);

// ── Ações ────────────────────────────────────────────────────
function abrirModalNovoCliente() {
    _clienteEditandoId = null;
    document.getElementById('modal-cli-titulo').textContent = 'Novo Cliente';
    document.getElementById('form-cliente').reset();
    document.getElementById('form-cliente').action = '{{ route("clientes.store") }}';
    document.getElementById('form-cliente-method').value = 'POST';
    document.getElementById('modal-cliente').style.display = 'flex';
    abrirAbaCliente('cli-aba-dados');
    toggleTipoPessoa();
}

async function editarCliente(id) {
    _clienteEditandoId = id;
    document.getElementById('modal-cli-titulo').textContent = 'Editar Cliente';
    document.getElementById('form-cliente').action = `/clientes/${id}`;
    document.getElementById('form-cliente-method').value = 'PUT';
    document.getElementById('modal-cliente').style.display = 'flex';
    abrirAbaCliente('cli-aba-dados');

    try {
        const res  = await fetch(`/clientes/${id}`, { headers: { 'Accept': 'application/json' } });
        const json = await res.json();
        const p    = json.dados ?? json;

        document.getElementById('cli-tipo-pessoa').value     = p.tipo_pessoa     ?? 'fisica';
        document.getElementById('cli-status').value          = p.status          ?? 'ativo';
        document.getElementById('cli-nome-completo').value   = p.nome_completo   ?? '';
        document.getElementById('cli-razao-social').value    = p.razao_social    ?? '';
        document.getElementById('cli-nome-fantasia').value   = p.nome_fantasia   ?? '';
        document.getElementById('cli-apelido').value         = p.apelido         ?? '';
        document.getElementById('cli-cpf').value             = p.cpf             ?? '';
        document.getElementById('cli-rg').value              = p.rg              ?? '';
        document.getElementById('cli-cnpj').value            = p.cnpj            ?? '';
        document.getElementById('cli-inscricao-estadual').value = p.inscricao_estadual ?? '';
        document.getElementById('cli-sexo').value            = p.sexo            ?? '';
        document.getElementById('cli-data-nasc').value       = p.data_nascimento ?? '';
        document.getElementById('cli-telefone').value        = p.telefone        ?? '';
        document.getElementById('cli-celular').value         = p.celular         ?? '';
        document.getElementById('cli-whatsapp').value        = p.whatsapp        ?? '';
        document.getElementById('cli-email').value           = p.email           ?? '';
        document.getElementById('cli-email-fiscal').value    = p.email_fiscal    ?? '';
        document.getElementById('cli-cep').value             = p.cep             ?? '';
        document.getElementById('cli-endereco').value        = p.endereco        ?? '';
        document.getElementById('cli-numero').value          = p.numero          ?? '';
        document.getElementById('cli-bairro').value          = p.bairro          ?? '';
        document.getElementById('cli-cidade').value          = p.cidade          ?? '';
        document.getElementById('cli-estado').value          = p.estado          ?? '';
        document.getElementById('cli-complemento').value     = p.complemento     ?? '';
        document.getElementById('cli-ponto-ref').value       = p.ponto_referencia?? '';
        document.getElementById('cli-restricao').value       = p.restricao       ?? 'sem_restricao';
        document.getElementById('cli-emissao-nf').value      = p.emissao_nf_automatica ?? '0';
        document.getElementById('cli-iss-retido').value      = p.iss_retido      ?? '0';
        document.getElementById('cli-consumidor-final').value= p.consumidor_final?? '0';
        document.getElementById('cli-produtor-rural').value  = p.produtor_rural  ?? '0';
        document.getElementById('cli-tabela-preco').value    = p.tabela_preco_id ?? '';
        document.getElementById('cli-observacoes').value     = p.observacoes     ?? '';

        toggleTipoPessoa();
    } catch(e) {
        alerta('error', 'Erro ao carregar dados do cliente.');
        document.getElementById('modal-cliente').style.display = 'none';
    }
}

// ── Cashback do cliente ───────────────────────────────────────
async function carregarCashbackCliente(clienteId, pagina) {
    const el  = document.getElementById('cli-cb-conteudo');
    const pg  = document.getElementById('cli-cb-paginacao');
    const tot = document.getElementById('cli-cb-totais');
    if (!el) return;
    el.innerHTML  = '<div style="text-align:center;padding:40px;color:#9ca3af;font-size:.85rem;">Carregando...</div>';
    pg.innerHTML  = '';
    tot.innerHTML = '';

    try {
        const res  = await fetch(`/clientes/${clienteId}/cashback?page=${pagina}`, { headers: { 'Accept': 'application/json' } });
        const json = await res.json();
        const d    = json.dados ?? {};
        const itens = d.itens ?? [];

        // Totalizadores
        tot.innerHTML = `
            <div style="background:#f0fdf4;border:1px solid #bbf7d0;border-radius:10px;padding:12px 16px;">
                <div style="font-size:.68rem;font-weight:700;text-transform:uppercase;letter-spacing:.04em;color:#166534;margin-bottom:4px;">Saldo Disponível</div>
                <div style="font-size:1.2rem;font-weight:800;color:#16a34a;">R$ ${d.saldo ?? '0,00'}</div>
            </div>
            <div style="background:#f0f9ff;border:1px solid #bae6fd;border-radius:10px;padding:12px 16px;">
                <div style="font-size:.68rem;font-weight:700;text-transform:uppercase;letter-spacing:.04em;color:#075985;margin-bottom:4px;">Total Ganho</div>
                <div style="font-size:1.2rem;font-weight:800;color:#0369a1;">R$ ${d.creditos ?? '0,00'}</div>
            </div>
            <div style="background:#fff7ed;border:1px solid #fed7aa;border-radius:10px;padding:12px 16px;">
                <div style="font-size:.68rem;font-weight:700;text-transform:uppercase;letter-spacing:.04em;color:#9a3412;margin-bottom:4px;">Total Utilizado</div>
                <div style="font-size:1.2rem;font-weight:800;color:#c2410c;">R$ ${d.debitos ?? '0,00'}</div>
            </div>`;

        if (!itens.length) {
            el.innerHTML = '<div style="text-align:center;padding:40px;color:#9ca3af;font-size:.85rem;">Nenhuma movimentação de cashback encontrada.</div>';
            return;
        }

        let html = '<table style="width:100%;border-collapse:collapse;font-size:.8rem;">'
            + '<thead><tr style="background:#f9fafb;">'
            + '<th style="padding:8px 10px;text-align:left;color:#6b7280;font-weight:600;border-bottom:1px solid #e5e7eb;">Data</th>'
            + '<th style="padding:8px 10px;text-align:left;color:#6b7280;font-weight:600;border-bottom:1px solid #e5e7eb;">Origem</th>'
            + '<th style="padding:8px 10px;text-align:left;color:#6b7280;font-weight:600;border-bottom:1px solid #e5e7eb;">Tipo</th>'
            + '<th style="padding:8px 10px;text-align:right;color:#6b7280;font-weight:600;border-bottom:1px solid #e5e7eb;">Valor</th>'
            + '<th style="padding:8px 10px;text-align:right;color:#6b7280;font-weight:600;border-bottom:1px solid #e5e7eb;">Saldo Após</th>'
            + '<th style="padding:8px 10px;border-bottom:1px solid #e5e7eb;"></th>'
            + '</tr></thead><tbody>';

        itens.forEach(m => {
            const isCredito = m.tipo === 'credito';
            const origemLabel = (m.origem === 'os' ? 'OS' : m.origem === 'pdv' ? 'PDV' : (m.origem ?? '—')).toUpperCase();
            const origemCor   = m.origem === 'os' ? '#e63946' : m.origem === 'pdv' ? '#3b82f6' : '#9ca3af';

            const btnVer = m.origem_id
                ? `<button type="button" onclick="verDetalheNegociacao(${clienteId},'${m.origem}',${m.origem_id})"
                        style="padding:3px 9px;border-radius:6px;border:1px solid #e5e7eb;background:#fff;font-size:.72rem;cursor:pointer;color:#374151;white-space:nowrap;"
                        onmouseover="this.style.borderColor='#6366f1';this.style.color='#6366f1'"
                        onmouseout="this.style.borderColor='#e5e7eb';this.style.color='#374151'">
                        Ver venda
                   </button>`
                : '—';

            html += `<tr style="border-bottom:1px solid #f1f5f9;">
                <td style="padding:8px 10px;color:#374151;">${m.data ?? '—'}</td>
                <td style="padding:8px 10px;">
                    <span style="background:${origemCor}15;color:${origemCor};border:1px solid ${origemCor}40;padding:1px 7px;border-radius:20px;font-size:.68rem;font-weight:700;">${origemLabel} #${m.origem_id ?? '—'}</span>
                </td>
                <td style="padding:8px 10px;">
                    <span style="background:${isCredito ? '#f0fdf4' : '#fff7ed'};color:${isCredito ? '#16a34a' : '#c2410c'};border:1px solid ${isCredito ? '#bbf7d0' : '#fed7aa'};padding:2px 8px;border-radius:20px;font-size:.68rem;font-weight:700;">${isCredito ? 'Ganho' : 'Utilizado'}</span>
                </td>
                <td style="padding:8px 10px;text-align:right;font-weight:700;color:${isCredito ? '#16a34a' : '#c2410c'};">${isCredito ? '+' : '-'} R$ ${m.valor}</td>
                <td style="padding:8px 10px;text-align:right;color:#374151;">R$ ${m.saldo_apos}</td>
                <td style="padding:8px 10px;text-align:center;">${btnVer}</td>
            </tr>`;
        });

        html += '</tbody></table>';
        el.innerHTML = html;

        if (d.paginas > 1) {
            let pgHtml = '';
            for (let i = 1; i <= d.paginas; i++) {
                const ativo = i === d.pagina;
                pgHtml += `<button type="button" onclick="carregarCashbackCliente(${clienteId},${i})"
                    style="padding:4px 10px;border-radius:6px;border:1px solid ${ativo ? '#e63946' : '#e5e7eb'};background:${ativo ? '#e63946' : '#fff'};color:${ativo ? '#fff' : '#374151'};font-size:.78rem;cursor:pointer;">${i}</button>`;
            }
            pg.innerHTML = pgHtml;
        }
    } catch(e) {
        el.innerHTML = '<div style="text-align:center;padding:40px;color:#ef4444;font-size:.85rem;">Erro ao carregar cashback.</div>';
    }
}

function verDetalheNegociacao(clienteId, tipo, origemId) {
    verDetalheNeg(clienteId, tipo, origemId, origemId);
}

// ── Extrato Financeiro do cliente ─────────────────────────────
const FIN_ORIGEM_LABEL = { os: 'OS', pdv: 'PDV', manual: 'Manual', compra: 'Compra' };

async function carregarExtratoCliente(clienteId, pagina) {
    const el = document.getElementById('cli-fin-conteudo');
    const pg = document.getElementById('cli-fin-paginacao');
    const tot = document.getElementById('cli-fin-totais');
    if (!el) return;
    el.innerHTML  = '<div style="text-align:center;padding:40px;color:#9ca3af;font-size:.85rem;">Carregando...</div>';
    pg.innerHTML  = '';
    tot.innerHTML = '';

    try {
        const res  = await fetch(`/clientes/${clienteId}/extrato?page=${pagina}`, { headers: { 'Accept': 'application/json' } });
        const json = await res.json();
        const d    = json.dados ?? {};
        const itens = d.itens ?? [];

        // Totalizadores
        tot.innerHTML = `
            <div style="background:#fffbeb;border:1px solid #fde68a;border-radius:10px;padding:12px 16px;">
                <div style="font-size:.7rem;font-weight:700;text-transform:uppercase;letter-spacing:.04em;color:#92400e;margin-bottom:4px;">Em Aberto</div>
                <div style="font-size:1.2rem;font-weight:800;color:#b45309;">R$ ${d.aberto ?? '0,00'}</div>
            </div>
            <div style="background:#f0fdf4;border:1px solid #bbf7d0;border-radius:10px;padding:12px 16px;">
                <div style="font-size:.7rem;font-weight:700;text-transform:uppercase;letter-spacing:.04em;color:#166534;margin-bottom:4px;">Total Pago</div>
                <div style="font-size:1.2rem;font-weight:800;color:#16a34a;">R$ ${d.pago ?? '0,00'}</div>
            </div>`;

        if (!itens.length) {
            el.innerHTML = '<div style="text-align:center;padding:40px;color:#9ca3af;font-size:.85rem;">Nenhuma transação financeira encontrada.</div>';
            return;
        }

        let html = '<table style="width:100%;border-collapse:collapse;font-size:.8rem;">'
            + '<thead><tr style="background:#f9fafb;">'
            + '<th style="padding:8px 10px;text-align:left;color:#6b7280;font-weight:600;border-bottom:1px solid #e5e7eb;">Descrição</th>'
            + '<th style="padding:8px 10px;text-align:left;color:#6b7280;font-weight:600;border-bottom:1px solid #e5e7eb;">Origem</th>'
            + '<th style="padding:8px 10px;text-align:right;color:#6b7280;font-weight:600;border-bottom:1px solid #e5e7eb;">Valor</th>'
            + '<th style="padding:8px 10px;text-align:left;color:#6b7280;font-weight:600;border-bottom:1px solid #e5e7eb;">Vencimento</th>'
            + '<th style="padding:8px 10px;text-align:left;color:#6b7280;font-weight:600;border-bottom:1px solid #e5e7eb;">Pagamento</th>'
            + '<th style="padding:8px 10px;text-align:left;color:#6b7280;font-weight:600;border-bottom:1px solid #e5e7eb;">Status</th>'
            + '</tr></thead><tbody>';

        itens.forEach(f => {
            let badgeBg, badgeColor, badgeLabel;
            if (f.status === 'pago') {
                badgeBg = '#f0fdf4'; badgeColor = '#16a34a'; badgeLabel = 'Pago';
            } else if (f.vencida) {
                badgeBg = '#fff7ed'; badgeColor = '#c2410c'; badgeLabel = 'Vencida';
            } else {
                badgeBg = '#fffbeb'; badgeColor = '#b45309'; badgeLabel = 'Em Aberto';
            }
            const origemLabel = FIN_ORIGEM_LABEL[f.origem] ?? f.origem ?? '—';
            html += `<tr style="border-bottom:1px solid #f1f5f9;">
                <td style="padding:8px 10px;color:#111827;max-width:160px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;" title="${(f.descricao ?? '').replace(/"/g,'&quot;')}">${f.descricao ?? '—'}</td>
                <td style="padding:8px 10px;"><span style="background:#f0f9ff;color:#0369a1;border:1px solid #bae6fd;padding:1px 6px;border-radius:20px;font-size:.68rem;font-weight:700;">${origemLabel}</span></td>
                <td style="padding:8px 10px;text-align:right;font-weight:700;color:${f.tipo === 'receber' ? '#16a34a' : '#e63946'};">${f.tipo === 'receber' ? '+' : '-'} R$ ${f.valor}</td>
                <td style="padding:8px 10px;color:#374151;">${f.data_vencimento ?? '—'}</td>
                <td style="padding:8px 10px;color:#374151;">${f.data_pagamento ?? '—'}</td>
                <td style="padding:8px 10px;"><span style="background:${badgeBg};color:${badgeColor};border:1px solid ${badgeColor}40;padding:2px 8px;border-radius:20px;font-size:.68rem;font-weight:700;">${badgeLabel}</span></td>
            </tr>`;
        });

        html += '</tbody></table>';
        el.innerHTML = html;

        if (d.paginas > 1) {
            let pgHtml = '';
            for (let i = 1; i <= d.paginas; i++) {
                const ativo = i === d.pagina;
                pgHtml += `<button onclick="carregarExtratoCliente(${clienteId},${i})"
                    style="padding:4px 10px;border-radius:6px;border:1px solid ${ativo ? '#e63946' : '#e5e7eb'};background:${ativo ? '#e63946' : '#fff'};color:${ativo ? '#fff' : '#374151'};font-size:.78rem;cursor:pointer;">${i}</button>`;
            }
            pg.innerHTML = pgHtml;
        }
    } catch(e) {
        el.innerHTML = '<div style="text-align:center;padding:40px;color:#ef4444;font-size:.85rem;">Erro ao carregar extrato financeiro.</div>';
    }
}

// ── Negociações ──────────────────────────────────────────────
let _negClienteId   = null;
let _negClienteNome = null;

const NEG_TIPO_LABEL = { os: 'OS', pdv: 'PDV', orcamento: 'Orçamento', devolucao: 'Devolução', garantia: 'Garantia' };
const NEG_TIPO_COR   = { os: '#e63946', pdv: '#3b82f6', orcamento: '#8b5cf6', devolucao: '#f59e0b', garantia: '#10b981' };

async function verNegociacoes(id, nome) {
    _negClienteId   = id;
    _negClienteNome = nome;
    document.getElementById('neg-titulo').textContent    = `Histórico — ${nome}`;
    document.getElementById('neg-subtitulo').textContent = '';
    document.getElementById('neg-paginacao').innerHTML   = '';
    document.getElementById('modal-negociacoes').style.display = 'flex';
    await carregarNegociacoes(1);
}

async function carregarNegociacoes(pagina) {
    const el = document.getElementById('neg-conteudo');
    el.innerHTML = '<div style="text-align:center;padding:48px;color:#9ca3af;">Carregando...</div>';

    const res  = await fetch(`/clientes/${_negClienteId}/negociacoes?page=${pagina}`, { headers: { 'Accept': 'application/json' } });
    const json = await res.json();
    const d    = json.dados ?? {};
    const itens = d.itens ?? [];

    document.getElementById('neg-subtitulo').textContent =
        `${d.total ?? 0} registro(s) encontrado(s)`;

    if (!itens.length) {
        el.innerHTML = '<div style="text-align:center;padding:56px;color:#9ca3af;">Nenhuma negociação encontrada.</div>';
        document.getElementById('neg-paginacao').innerHTML = '';
        return;
    }

    let rows = itens.map(item => {
        const tipoCor   = NEG_TIPO_COR[item.tipo]   ?? '#9ca3af';
        const tipoLabel = NEG_TIPO_LABEL[item.tipo] ?? item.tipo;
        const valor     = 'R$ ' + parseFloat(item.valor_total ?? 0).toFixed(2).replace('.',',');
        const placa     = item.placa
            ? `<span style="font-family:'DM Mono',monospace;font-size:.74rem;font-weight:700;background:#1e2535;color:#fff;padding:2px 6px;border-radius:4px;">${item.placa}</span>`
            : '<span style="color:#d1d5db;">—</span>';

        return `<tr>
            <td>
                <span style="font-family:'DM Mono',monospace;font-size:.83rem;font-weight:700;color:${tipoCor};">${item.numero}</span>
            </td>
            <td style="font-size:.8rem;color:#374151;">${item.data_fmt}</td>
            <td>
                <span style="font-size:.7rem;font-weight:700;padding:2px 7px;border-radius:10px;background:${item.situacao_cor}20;color:${item.situacao_cor};border:1px solid ${item.situacao_cor}40;">
                    ${item.situacao}
                </span>
            </td>
            <td>
                <span style="font-size:.7rem;font-weight:700;padding:2px 7px;border-radius:8px;background:${tipoCor}15;color:${tipoCor};">
                    ${tipoLabel}
                </span>
            </td>
            <td>${placa}
                ${item.veiculo ? `<div style="font-size:.68rem;color:#9ca3af;margin-top:2px;">${item.veiculo}</div>` : ''}
            </td>
            <td style="font-weight:700;font-size:.88rem;text-align:right;">${valor}</td>
            <td>
                <button type="button" onclick="verDetalheNeg(${_negClienteId},'${item.tipo}',${item.id},'${item.numero}')"
                        style="padding:4px 10px;border-radius:7px;border:1px solid #e5e7eb;background:#fff;cursor:pointer;font-size:.75rem;color:#374151;white-space:nowrap;transition:all .12s;"
                        onmouseover="this.style.borderColor='#e63946';this.style.color='#e63946'"
                        onmouseout="this.style.borderColor='#e5e7eb';this.style.color='#374151'">
                    <svg width="11" height="11" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" style="vertical-align:middle;"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>
                    Detalhe
                </button>
            </td>
        </tr>`;
    }).join('');

    el.innerHTML = `
        <table class="erp-table" style="font-size:.82rem;">
            <thead>
                <tr>
                    <th>Número</th>
                    <th>Data</th>
                    <th>Situação</th>
                    <th>Tipo</th>
                    <th>Veículo / Placa</th>
                    <th style="text-align:right;">Valor Total</th>
                    <th style="width:80px;"></th>
                </tr>
            </thead>
            <tbody>${rows}</tbody>
        </table>`;

    // Paginação
    const pg = document.getElementById('neg-paginacao');
    if (d.paginas > 1) {
        let btnsPag = '';
        for (let p = 1; p <= d.paginas; p++) {
            const ativo = p === d.pagina;
            btnsPag += `<button onclick="carregarNegociacoes(${p})"
                style="padding:4px 10px;border-radius:6px;border:1px solid ${ativo?'#e63946':'#e5e7eb'};
                       background:${ativo?'#e63946':'#fff'};color:${ativo?'#fff':'#374151'};
                       cursor:pointer;font-size:.78rem;min-width:32px;">${p}</button>`;
        }
        pg.innerHTML = `
            <span style="font-size:.78rem;color:#9ca3af;">
                Página ${d.pagina} de ${d.paginas} · ${d.total} registros
            </span>
            <div style="display:flex;gap:4px;">${btnsPag}</div>`;
    } else {
        pg.innerHTML = `<span style="font-size:.78rem;color:#9ca3af;">${d.total} registro(s)</span><span></span>`;
    }
}

async function verDetalheNeg(clienteId, tipo, id, numero) {
    document.getElementById('neg-det-titulo').textContent  = `Detalhes — ${NEG_TIPO_LABEL[tipo] ?? tipo} #${numero}`;
    document.getElementById('neg-det-conteudo').innerHTML  = '<div style="text-align:center;padding:40px;color:#9ca3af;">Carregando...</div>';
    document.getElementById('neg-det-footer').innerHTML    = '';
    document.getElementById('modal-neg-detalhe').style.display = 'flex';

    const res  = await fetch(`/clientes/${clienteId}/negociacoes/detalhe?tipo=${tipo}&id=${id}`, { headers: {'Accept':'application/json'} });
    const json = await res.json();
    const d    = json.dados ?? {};

    const fmt  = v => 'R$ ' + parseFloat(v ?? 0).toFixed(2).replace('.',',');
    const tbl  = (colunas, linhas) => `
        <table class="erp-table" style="font-size:.8rem;margin-bottom:12px;">
            <thead><tr>${colunas.map(c=>`<th>${c}</th>`).join('')}</tr></thead>
            <tbody>${linhas}</tbody>
        </table>`;

    let html = '';

    // ── Cabeçalho comum ──────────────────────────────────────────────────────
    if (d.veiculo) {
        html += `<div style="background:#f9fafb;border-radius:10px;padding:12px 14px;margin-bottom:14px;display:flex;align-items:center;gap:16px;flex-wrap:wrap;">
            <div>
                <div style="font-size:.68rem;color:#9ca3af;text-transform:uppercase;font-weight:600;margin-bottom:2px;">Veículo</div>
                <span style="font-family:'DM Mono',monospace;font-size:.85rem;font-weight:700;background:#1e2535;color:#fff;padding:2px 8px;border-radius:5px;">${d.veiculo.placa}</span>
                <span style="font-size:.82rem;color:#374151;margin-left:8px;">${d.veiculo.marca} ${d.veiculo.modelo}${d.veiculo.ano ? ' · ' + d.veiculo.ano : ''}</span>
                ${d.veiculo.km ? `<span style="font-size:.75rem;color:#9ca3af;margin-left:8px;">KM: ${d.veiculo.km.toLocaleString()}</span>` : ''}
            </div>
            ${d.tecnico ? `<div><div style="font-size:.68rem;color:#9ca3af;text-transform:uppercase;font-weight:600;margin-bottom:2px;">Técnico</div><div style="font-size:.83rem;">🔧 ${d.tecnico}</div></div>` : ''}
        </div>`;
    }

    // ── Conteúdo por tipo ────────────────────────────────────────────────────
    if (tipo === 'os' || tipo === 'orcamento') {
        const prods  = d.produtos ?? [];
        const servs  = d.servicos ?? [];
        const avuls  = d.avulsos  ?? [];

        if (prods.length) {
            html += `<div style="font-size:.75rem;font-weight:700;text-transform:uppercase;color:#9ca3af;letter-spacing:.05em;margin-bottom:6px;">Peças / Produtos</div>`;
            html += tbl(
                ['Produto','Qtd','Preço Unit.','Desc.','Subtotal'],
                prods.map(p => `<tr>
                    <td>${p.nome}</td>
                    <td style="text-align:center;">${parseFloat(p.qtd).toLocaleString()}</td>
                    <td style="text-align:right;">${fmt(p.preco)}</td>
                    <td style="text-align:right;">${fmt(p.desconto)}</td>
                    <td style="text-align:right;font-weight:700;">${fmt(p.subtotal)}</td>
                </tr>`).join('')
            );
        }

        if (servs.length) {
            html += `<div style="font-size:.75rem;font-weight:700;text-transform:uppercase;color:#9ca3af;letter-spacing:.05em;margin-bottom:6px;">Serviços</div>`;
            html += tbl(
                ['Serviço','Qtd','Preço Unit.','Desc.','Subtotal'],
                servs.map(s => `<tr>
                    <td>${s.nome}</td>
                    <td style="text-align:center;">${parseFloat(s.qtd).toLocaleString()}</td>
                    <td style="text-align:right;">${fmt(s.preco)}</td>
                    <td style="text-align:right;">${fmt(s.desconto)}</td>
                    <td style="text-align:right;font-weight:700;">${fmt(s.subtotal)}</td>
                </tr>`).join('')
            );
        }

        if (avuls.length) {
            html += `<div style="font-size:.75rem;font-weight:700;text-transform:uppercase;color:#9ca3af;letter-spacing:.05em;margin-bottom:6px;">Itens Avulsos</div>`;
            html += tbl(
                ['Descrição','Qtd','Preço Unit.','Subtotal'],
                avuls.map(a => `<tr>
                    <td>${a.nome} <span style="font-size:.68rem;color:#9ca3af;">(${a.tipo})</span></td>
                    <td style="text-align:center;">${parseFloat(a.qtd).toLocaleString()}</td>
                    <td style="text-align:right;">${fmt(a.preco)}</td>
                    <td style="text-align:right;font-weight:700;">${fmt(a.subtotal)}</td>
                </tr>`).join('')
            );
        }

        if (!prods.length && !servs.length && !avuls.length) {
            html += '<div style="text-align:center;padding:24px;color:#d1d5db;font-size:.83rem;">Nenhum item registrado.</div>';
        }

        // Totais
        if (tipo === 'os' && (d.frete > 0 || d.guincho > 0 || d.desconto_pct > 0)) {
            html += `<div style="border-top:1px solid #f1f5f9;padding-top:10px;display:flex;gap:14px;flex-wrap:wrap;font-size:.8rem;color:#6b7280;">`;
            if (d.desconto_pct > 0) html += `<span>Desconto: ${d.desconto_pct}%</span>`;
            if (d.frete > 0)        html += `<span>Frete: ${fmt(d.frete)}</span>`;
            if (d.guincho > 0)      html += `<span>Guincho: ${fmt(d.guincho)}</span>`;
            html += '</div>';
        }

        if (tipo === 'orcamento' && d.validade) {
            html += `<div style="font-size:.78rem;color:#9ca3af;margin-top:8px;">Validade: ${d.validade}</div>`;
        }
    }

    if (tipo === 'pdv') {
        const prods = d.produtos ?? [];
        if (prods.length) {
            html += tbl(
                ['Produto','Qtd','Preço Unit.','Desc.','Subtotal'],
                prods.map(p => `<tr>
                    <td>${p.nome}</td>
                    <td style="text-align:center;">${parseFloat(p.qtd).toLocaleString()}</td>
                    <td style="text-align:right;">${fmt(p.preco)}</td>
                    <td style="text-align:right;">${fmt(p.desconto)}</td>
                    <td style="text-align:right;font-weight:700;">${fmt(p.subtotal)}</td>
                </tr>`).join('')
            );
        }
        if (d.desconto > 0) {
            html += `<div style="font-size:.8rem;color:#6b7280;margin-bottom:8px;">Desconto total: ${fmt(d.desconto)}</div>`;
        }
    }

    if (tipo === 'devolucao') {
        html += `<div style="background:#fef3c7;border-radius:8px;padding:10px 14px;margin-bottom:12px;font-size:.82rem;color:#92400e;">
            <strong>Motivo:</strong> ${d.motivo ?? '—'}
            ${d.codigo_autorizacao ? `<br><strong>Código autorização:</strong> ${d.codigo_autorizacao}` : ''}
        </div>`;
        const prods = d.produtos ?? [];
        if (prods.length) {
            html += tbl(
                ['Produto','Qtd','Preço Unit.','Subtotal'],
                prods.map(p => `<tr>
                    <td>${p.nome}</td>
                    <td style="text-align:center;">${parseFloat(p.qtd).toLocaleString()}</td>
                    <td style="text-align:right;">${fmt(p.preco)}</td>
                    <td style="text-align:right;font-weight:700;">${fmt(p.subtotal)}</td>
                </tr>`).join('')
            );
        }
    }

    if (tipo === 'garantia') {
        const corStatus = d.status_cor ?? '#9ca3af';
        html += `
        <div style="background:#f9fafb;border-radius:10px;padding:14px;margin-bottom:14px;display:grid;grid-template-columns:1fr 1fr;gap:12px;">
            <div>
                <div style="font-size:.68rem;color:#9ca3af;text-transform:uppercase;font-weight:600;">Produto</div>
                <div style="font-size:.88rem;font-weight:600;">${d.produto} × ${d.quantidade}</div>
                <div style="font-size:.78rem;color:#6b7280;margin-top:2px;">Valor: ${fmt(d.valor_produto)}</div>
            </div>
            <div>
                <div style="font-size:.68rem;color:#9ca3af;text-transform:uppercase;font-weight:600;">Status</div>
                <span style="font-size:.78rem;font-weight:700;padding:2px 8px;border-radius:10px;background:${corStatus}20;color:${corStatus};">${d.status}</span>
            </div>
            <div>
                <div style="font-size:.68rem;color:#9ca3af;text-transform:uppercase;font-weight:600;">Motivo</div>
                <div style="font-size:.83rem;">${d.motivo ?? '—'}</div>
            </div>
            ${d.resolucao ? `<div>
                <div style="font-size:.68rem;color:#9ca3af;text-transform:uppercase;font-weight:600;">Resolução</div>
                <div style="font-size:.83rem;">${d.resolucao}</div>
            </div>` : ''}
        </div>`;
        if (d.observacoes) {
            html += `<div style="font-size:.8rem;color:#6b7280;background:#f9fafb;border-radius:8px;padding:10px 14px;">
                <strong>Observações:</strong> ${d.observacoes}</div>`;
        }
    }

    // ── Total ────────────────────────────────────────────────────────────────
    const totalVal = tipo === 'devolucao' ? d.valor_devolvido : d.valor_total;
    if (totalVal !== undefined) {
        html += `<div style="border-top:2px solid #f1f5f9;margin-top:14px;padding-top:12px;text-align:right;">
            <span style="font-size:.78rem;color:#9ca3af;margin-right:10px;">${tipo === 'devolucao' ? 'Valor devolvido' : 'Total'}</span>
            <span style="font-size:1.25rem;font-weight:800;color:#e63946;">${fmt(totalVal)}</span>
        </div>`;
    }

    // Observações (OS)
    if (d.observacoes && tipo === 'os') {
        html += `<div style="margin-top:10px;font-size:.78rem;color:#6b7280;background:#f9fafb;border-radius:8px;padding:10px 14px;">
            <strong>Obs:</strong> ${d.observacoes}</div>`;
    }

    document.getElementById('neg-det-conteudo').innerHTML = html || '<div style="text-align:center;padding:24px;color:#d1d5db;">Sem detalhes.</div>';

    // Botão link direto para OS
    let footer = `<button class="btn btn--secondary btn--sm" onclick="document.getElementById('modal-neg-detalhe').style.display='none'">Fechar</button>`;
    if (tipo === 'os' && d.link) {
        footer += `<a href="${d.link}" target="_blank" class="btn btn--primary btn--sm">
            <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M18 13v6a2 2 0 01-2 2H5a2 2 0 01-2-2V8a2 2 0 012-2h6"/><polyline points="15 3 21 3 21 9"/><line x1="10" y1="14" x2="21" y2="3"/></svg>
            Abrir OS
        </a>`;
    }
    document.getElementById('neg-det-footer').innerHTML = footer;
}

function abrirPdvCliente(id) {
    window.location.href = `/pdv?cliente_id=${id}`;
}

async function excluirCliente(id, nome) {
    const ok = await confirmarExclusao(`Excluir o cliente "${nome}"?`);
    if (!ok) return;
    const { ok: s, data } = await ajax(`/clientes/${id}`, { method: 'DELETE' });
    if (s) { alerta('success', data.mensagem); setTimeout(() => location.reload(), 1200); }
    else   { alerta('error', data.mensagem); }
}

// ── Abas do modal ─────────────────────────────────────────────
function abrirAbaCliente(abaId) {
    document.querySelectorAll('.cli-aba').forEach(a => {
        a.style.borderBottomColor = 'transparent';
        a.style.color = '#6b7280';
        a.style.fontWeight = '400';
    });
    document.querySelectorAll('.cli-aba-conteudo').forEach(c => c.style.display = 'none');
    const btn = document.querySelector(`[data-cli-aba="${abaId}"]`);
    if (btn) { btn.style.borderBottomColor = '#e63946'; btn.style.color = '#e63946'; btn.style.fontWeight = '500'; }
    const conteudo = document.getElementById(abaId);
    if (conteudo) conteudo.style.display = 'block';

    if (abaId === 'cli-aba-agendamentos' && _clienteEditandoId) {
        carregarAgendamentosCliente(_clienteEditandoId, 1);
    }
    if (abaId === 'cli-aba-financeiro' && _clienteEditandoId) {
        carregarExtratoCliente(_clienteEditandoId, 1);
    }
    if (abaId === 'cli-aba-cashback' && _clienteEditandoId) {
        carregarCashbackCliente(_clienteEditandoId, 1);
    }
    if (abaId === 'cli-aba-negociacoes') {
        if (_clienteEditandoId) {
            carregarNegociacoesModal(_clienteEditandoId, 1);
        } else {
            const el = document.getElementById('cli-neg-conteudo');
            if (el) el.innerHTML = '<div style="text-align:center;padding:40px;color:#9ca3af;font-size:.85rem;">Salve o cliente primeiro para visualizar o histórico de negociações.</div>';
        }
    }
}

// ── Negociações dentro do modal de edição ────────────────────
async function carregarNegociacoesModal(clienteId, pagina) {
    const el = document.getElementById('cli-neg-conteudo');
    const pg = document.getElementById('cli-neg-paginacao');
    if (!el) return;

    el.innerHTML = '<div style="text-align:center;padding:40px;color:#9ca3af;font-size:.85rem;">Carregando...</div>';
    if (pg) pg.innerHTML = '';

    try {
        const res  = await fetch(`/clientes/${clienteId}/negociacoes?page=${pagina}`, { headers: { 'Accept': 'application/json' } });
        const json = await res.json();
        const d    = json.dados ?? {};
        const itens = d.itens ?? [];

        if (!itens.length) {
            el.innerHTML = `<div style="text-align:center;padding:48px;color:#9ca3af;">
                <svg width="36" height="36" viewBox="0 0 24 24" fill="none" stroke="#d1d5db" stroke-width="1.5" style="margin:0 auto 10px;display:block;">
                    <path d="M14 2H6a2 2 0 00-2 2v16a2 2 0 002 2h12a2 2 0 002-2V8z"/><polyline points="14 2 14 8 20 8"/>
                </svg>
                <p style="font-size:.88rem;margin:0;">Nenhuma negociação registrada para este cliente.</p>
            </div>`;
            return;
        }

        const fmt = v => 'R$ ' + parseFloat(v ?? 0).toFixed(2).replace('.', ',');

        const rows = itens.map(item => {
            const tipoCor   = NEG_TIPO_COR[item.tipo]   ?? '#9ca3af';
            const tipoLabel = NEG_TIPO_LABEL[item.tipo] ?? item.tipo;
            const placa = item.placa
                ? `<span style="font-family:'DM Mono',monospace;font-size:.72rem;font-weight:700;background:#1e2535;color:#fff;padding:2px 6px;border-radius:4px;">${item.placa}</span>`
                : '<span style="color:#d1d5db;">—</span>';
            return `<tr>
                <td>
                    <span style="font-family:'DM Mono',monospace;font-size:.82rem;font-weight:700;color:${tipoCor};">${item.numero}</span>
                </td>
                <td style="font-size:.78rem;color:#374151;">${item.data_fmt}</td>
                <td>
                    <span style="font-size:.68rem;font-weight:700;padding:2px 7px;border-radius:10px;
                                 background:${item.situacao_cor}20;color:${item.situacao_cor};border:1px solid ${item.situacao_cor}40;">
                        ${item.situacao}
                    </span>
                </td>
                <td>
                    <span style="font-size:.68rem;font-weight:700;padding:2px 7px;border-radius:8px;
                                 background:${tipoCor}15;color:${tipoCor};">
                        ${tipoLabel}
                    </span>
                </td>
                <td>${placa}
                    ${item.veiculo ? `<div style="font-size:.67rem;color:#9ca3af;margin-top:1px;">${item.veiculo}</div>` : ''}
                </td>
                <td style="font-weight:700;font-size:.86rem;text-align:right;">${fmt(item.valor_total)}</td>
                <td>
                    <button onclick="verDetalheNeg(${clienteId},'${item.tipo}',${item.id},'${item.numero}')"
                            style="padding:3px 9px;border-radius:6px;border:1px solid #e5e7eb;background:#fff;
                                   cursor:pointer;font-size:.72rem;color:#374151;white-space:nowrap;transition:all .12s;"
                            onmouseover="this.style.borderColor='#e63946';this.style.color='#e63946'"
                            onmouseout="this.style.borderColor='#e5e7eb';this.style.color='#374151'">
                        <svg width="10" height="10" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" style="vertical-align:middle;">
                            <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/>
                        </svg>
                        Ver
                    </button>
                </td>
            </tr>`;
        }).join('');

        el.innerHTML = `
            <table class="erp-table" style="font-size:.82rem;">
                <thead>
                    <tr>
                        <th>Número</th>
                        <th>Data</th>
                        <th>Situação</th>
                        <th>Tipo</th>
                        <th>Veículo / Placa</th>
                        <th style="text-align:right;">Valor Total</th>
                        <th style="width:60px;"></th>
                    </tr>
                </thead>
                <tbody>${rows}</tbody>
            </table>`;

        // Paginação dentro da aba
        if (pg && d.paginas > 1) {
            let btns = '';
            for (let p = 1; p <= d.paginas; p++) {
                const ativo = p === d.pagina;
                btns += `<button type="button" onclick="carregarNegociacoesModal(${clienteId},${p})"
                    style="padding:4px 9px;border-radius:6px;border:1px solid ${ativo?'#e63946':'#e5e7eb'};
                           background:${ativo?'#e63946':'#fff'};color:${ativo?'#fff':'#374151'};
                           cursor:pointer;font-size:.75rem;min-width:30px;">${p}</button>`;
            }
            pg.innerHTML = `
                <span style="font-size:.75rem;color:#9ca3af;">
                    ${d.total} registro(s) · página ${d.pagina}/${d.paginas}
                </span>
                <div style="display:flex;gap:4px;">${btns}</div>`;
        } else if (pg) {
            pg.innerHTML = `<span style="font-size:.75rem;color:#9ca3af;">${d.total} registro(s)</span>`;
        }

    } catch (err) {
        el.innerHTML = '<div style="text-align:center;padding:32px;color:#ef4444;font-size:.85rem;">Erro ao carregar negociações.</div>';
    }
}

// ── Agendamentos do cliente ───────────────────────────────────
let _clienteEditandoId = null;

const AGD_STATUS_COR   = { agendado: '#f59e0b', concluido: '#10b981', cancelado: '#ef4444' };
const AGD_STATUS_LABEL = { agendado: 'Agendado', concluido: 'Concluído', cancelado: 'Cancelado' };

async function carregarAgendamentosCliente(clienteId, pagina) {
    const el = document.getElementById('cli-agendamentos-conteudo');
    const pg = document.getElementById('cli-agendamentos-paginacao');
    if (!el) return;
    el.innerHTML = '<div style="text-align:center;padding:40px;color:#9ca3af;font-size:.85rem;">Carregando...</div>';
    pg.innerHTML = '';

    try {
        const res  = await fetch(`/clientes/${clienteId}/agendamentos?page=${pagina}`, { headers: { 'Accept': 'application/json' } });
        const json = await res.json();
        const d    = json.dados ?? {};
        const itens = d.itens ?? [];

        if (!itens.length) {
            el.innerHTML = `<div style="text-align:center;padding:48px;color:#9ca3af;">
                <svg width="36" height="36" viewBox="0 0 24 24" fill="none" stroke="#d1d5db" stroke-width="1.5" style="margin:0 auto 10px;display:block;"><rect x="3" y="4" width="18" height="18" rx="2"/><line x1="16" y1="2" x2="16" y2="6"/><line x1="8" y1="2" x2="8" y2="6"/><line x1="3" y1="10" x2="21" y2="10"/></svg>
                <p style="font-size:.88rem;margin:0 0 14px;">Nenhum agendamento para este cliente.</p>
                <a href="{{ route('agendamentos.index') }}" class="btn btn--secondary btn--sm" target="_blank">Novo Agendamento</a>
            </div>`;
            return;
        }

        let html = '<table style="width:100%;border-collapse:collapse;font-size:.8rem;">'
            + '<thead><tr style="background:#f9fafb;">'
            + '<th style="padding:8px 10px;text-align:left;color:#6b7280;font-weight:600;border-bottom:1px solid #e5e7eb;">Data</th>'
            + '<th style="padding:8px 10px;text-align:left;color:#6b7280;font-weight:600;border-bottom:1px solid #e5e7eb;">Hora</th>'
            + '<th style="padding:8px 10px;text-align:left;color:#6b7280;font-weight:600;border-bottom:1px solid #e5e7eb;">Status</th>'
            + '<th style="padding:8px 10px;text-align:left;color:#6b7280;font-weight:600;border-bottom:1px solid #e5e7eb;">Veículo</th>'
            + '<th style="padding:8px 10px;text-align:left;color:#6b7280;font-weight:600;border-bottom:1px solid #e5e7eb;">Técnico</th>'
            + '<th style="padding:8px 10px;text-align:left;color:#6b7280;font-weight:600;border-bottom:1px solid #e5e7eb;">Detalhes</th>'
            + '</tr></thead><tbody>';

        itens.forEach(a => {
            const cor   = AGD_STATUS_COR[a.status]   ?? '#9ca3af';
            const label = AGD_STATUS_LABEL[a.status] ?? a.status;
            html += `<tr style="border-bottom:1px solid #f1f5f9;">
                <td style="padding:8px 10px;color:#111827;font-weight:500;">${a.data_fmt ?? '—'}</td>
                <td style="padding:8px 10px;color:#374151;">${a.horario ?? '—'}</td>
                <td style="padding:8px 10px;">
                    <span style="background:${cor}20;color:${cor};border:1px solid ${cor}40;padding:2px 8px;border-radius:20px;font-size:.7rem;font-weight:700;">${label}</span>
                </td>
                <td style="padding:8px 10px;color:#374151;">${a.veiculo ?? '—'}</td>
                <td style="padding:8px 10px;color:#374151;">${a.tecnico ?? '—'}</td>
                <td style="padding:8px 10px;color:#6b7280;max-width:180px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;" title="${(a.detalhes ?? '').replace(/"/g,'&quot;')}">${a.detalhes ?? '—'}</td>
            </tr>`;
        });

        html += '</tbody></table>';
        el.innerHTML = html;

        // Paginação
        if (d.paginas > 1) {
            let pgHtml = '';
            for (let i = 1; i <= d.paginas; i++) {
                const ativo = i === d.pagina;
                pgHtml += `<button onclick="carregarAgendamentosCliente(${clienteId},${i})"
                    style="padding:4px 10px;border-radius:6px;border:1px solid ${ativo ? '#e63946' : '#e5e7eb'};background:${ativo ? '#e63946' : '#fff'};color:${ativo ? '#fff' : '#374151'};font-size:.78rem;cursor:pointer;">${i}</button>`;
            }
            pg.innerHTML = pgHtml;
        }
    } catch(e) {
        el.innerHTML = '<div style="text-align:center;padding:40px;color:#ef4444;font-size:.85rem;">Erro ao carregar agendamentos.</div>';
    }
}

// ── Toggle PF/PJ ─────────────────────────────────────────────
function toggleTipoPessoa() {
    const tipo = document.getElementById('cli-tipo-pessoa')?.value;
    const pf   = tipo === 'fisica';
    document.querySelectorAll('[data-tipo="pf"]').forEach(el => el.style.display = pf ? '' : 'none');
    document.querySelectorAll('[data-tipo="pj"]').forEach(el => el.style.display = pf ? 'none' : '');
    document.querySelectorAll('[data-tipo="pf-pj"]').forEach(el => el.style.display = '');
}

// ── Consulta CEP ──────────────────────────────────────────────
async function consultarCep() {
    const cep = document.getElementById('cli-cep').value.replace(/\D/g,'');
    if (cep.length !== 8) return;
    try {
        const { ok, data } = await ajax(`/clientes/consultar-cep?cep=${cep}`, { method: 'GET' });
        if (ok && data.dados) {
            const d = data.dados;
            document.getElementById('cli-endereco').value = d.endereco ?? '';
            document.getElementById('cli-bairro').value   = d.bairro   ?? '';
            document.getElementById('cli-cidade').value   = d.cidade   ?? '';
            document.getElementById('cli-estado').value   = d.estado   ?? '';
        }
    } catch(e) {}
}

// ── Consulta CNPJ ─────────────────────────────────────────────
async function consultarCnpj() {
    const cnpj = document.getElementById('cli-cnpj').value.replace(/\D/g,'');
    if (cnpj.length !== 14) return;
    try {
        const { ok, data } = await ajax(`/clientes/consultar-cnpj?cnpj=${cnpj}`, { method: 'GET' });
        if (ok && data.dados) {
            const d = data.dados;
            document.getElementById('cli-razao-social').value   = d.razao_social  ?? '';
            document.getElementById('cli-nome-fantasia').value  = d.nome_fantasia ?? '';
            document.getElementById('cli-email').value          = d.email         ?? '';
            document.getElementById('cli-telefone').value       = d.telefone      ?? '';
            document.getElementById('cli-cep').value            = d.cep           ?? '';
            document.getElementById('cli-endereco').value       = d.endereco      ?? '';
            document.getElementById('cli-numero').value         = d.numero        ?? '';
            document.getElementById('cli-bairro').value         = d.bairro        ?? '';
            document.getElementById('cli-cidade').value         = d.cidade        ?? '';
            document.getElementById('cli-estado').value         = d.estado        ?? '';
        }
    } catch(e) {}
}

// ── Submit form cliente ────────────────────────────────────────
document.getElementById('form-cliente')?.addEventListener('submit', async function(e) {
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
            alerta('success', data.mensagem ?? 'Cliente salvo com sucesso!');
            document.getElementById('modal-cliente').style.display = 'none';
            setTimeout(() => location.reload(), 1500);
        } else {
            const erros = data.erros ?? data.errors ?? {};
            alerta('error', Object.values(erros).flat().join('\n') || data.mensagem || 'Erro ao salvar.');
        }
    } catch { alerta('error', 'Erro de conexão.'); }
});

// ── Auto-abrir modal via ?novo=1 (vindo do header) ──────────
(function () {
    const params = new URLSearchParams(window.location.search);
    if (params.get('novo') === '1') {
        history.replaceState(null, '', window.location.pathname);
        abrirModalNovoCliente();
    }
})();
</script>
@endPushOnce

@endsection
