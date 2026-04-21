@extends('layouts.app')
@section('title', 'Fornecedores')

@pushOnce('styles')
<style>
.btn-acao-for{padding:5px 8px;border-radius:6px;border:1px solid #e5e7eb;background:#fff;cursor:pointer;color:#6b7280;transition:all .12s;display:inline-flex;align-items:center;}
.btn-acao-for:hover{border-color:#e63946;color:#e63946;}
.tipo-badge{font-size:.7rem;padding:2px 8px;border-radius:20px;font-weight:600;}
.tipo-pj{background:rgba(59,130,246,.1);color:#1e3a8a;}
.tipo-pf{background:rgba(16,185,129,.1);color:#065f46;}
</style>
@endPushOnce

@section('content')

<div class="page-header">
    <div>
        <h1 class="page-title">Fornecedores</h1>
        <p class="page-subtitle">{{ $fornecedores->total() }} fornecedor(es) cadastrado(s)</p>
    </div>
    <button class="btn btn--primary" onclick="abrirModalNovoFornecedor()">
        <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><path d="M12 5v14M5 12h14"/></svg>
        Novo Fornecedor
    </button>
</div>

{{-- Filtros --}}
<div class="card" style="margin-bottom:20px;">
    <div class="card__body" style="padding:16px 20px;">
        <form method="GET" style="display:flex;gap:10px;flex-wrap:wrap;align-items:flex-end;">
            <div class="form-group" style="flex:2;min-width:220px;margin:0;">
                <label class="form-label">Buscar</label>
                <input type="text" name="busca" class="form-control"
                       placeholder="Nome, CNPJ, CPF, telefone ou e-mail..."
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
                <a href="{{ route('fornecedores.index') }}" class="btn btn--secondary btn--sm">Limpar</a>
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
                    <th>Razão Social / Nome</th>
                    <th>CNPJ / CPF</th>
                    <th>Telefone</th>
                    <th>WhatsApp</th>
                    <th>E-mail</th>
                    <th>Cidade/UF</th>
                    <th>Status</th>
                    <th style="width:50px;"></th>
                </tr>
            </thead>
            <tbody>
                @forelse($fornecedores as $for)
                <tr>
                    <td style="font-family:'DM Mono',monospace;font-size:.78rem;color:#9ca3af;">
                        #{{ $for->id }}
                    </td>
                    <td>
                        <div style="display:flex;align-items:center;gap:8px;">
                            <span class="tipo-badge {{ $for->tipo_pessoa === 'juridica' ? 'tipo-pj' : 'tipo-pf' }}">
                                {{ $for->tipo_pessoa === 'juridica' ? 'PJ' : 'PF' }}
                            </span>
                            <div>
                                <div style="font-weight:500;">
                                    {{ $for->razao_social ?? $for->nome_completo }}
                                </div>
                                @if($for->nome_fantasia)
                                    <div style="font-size:.75rem;color:#9ca3af;">{{ $for->nome_fantasia }}</div>
                                @endif
                            </div>
                        </div>
                    </td>
                    <td style="font-family:'DM Mono',monospace;font-size:.8rem;">
                        {{ $for->cnpj ?? $for->cpf ?? '—' }}
                    </td>
                    <td style="font-size:.83rem;">{{ $for->telefone ?? '—' }}</td>
                    <td>
                        @if($for->whatsapp)
                            <a href="https://wa.me/55{{ preg_replace('/\D/', '', $for->whatsapp) }}"
                               target="_blank"
                               style="color:#25d366;display:flex;align-items:center;gap:4px;font-size:.83rem;">
                                <svg width="14" height="14" viewBox="0 0 24 24" fill="currentColor"><path d="M17.472 14.382c-.297-.149-1.758-.867-2.03-.967-.273-.099-.471-.148-.67.15-.197.297-.767.966-.94 1.164-.173.199-.347.223-.644.075-.297-.15-1.255-.463-2.39-1.475-.883-.788-1.48-1.761-1.653-2.059-.173-.297-.018-.458.13-.606.134-.133.298-.347.446-.52.149-.174.198-.298.298-.497.099-.198.05-.371-.025-.52-.075-.149-.669-1.612-.916-2.207-.242-.579-.487-.5-.669-.51-.173-.008-.371-.01-.57-.01-.198 0-.52.074-.792.372-.272.297-1.04 1.016-1.04 2.479 0 1.462 1.065 2.875 1.213 3.074.149.198 2.096 3.2 5.077 4.487.709.306 1.262.489 1.694.625.712.227 1.36.195 1.871.118.571-.085 1.758-.719 2.006-1.413.248-.694.248-1.289.173-1.413-.074-.124-.272-.198-.57-.347m-5.421 7.403h-.004a9.87 9.87 0 01-5.031-1.378l-.361-.214-3.741.982.998-3.648-.235-.374a9.86 9.86 0 01-1.51-5.26c.001-5.45 4.436-9.884 9.888-9.884 2.64 0 5.122 1.03 6.988 2.898a9.825 9.825 0 012.893 6.994c-.003 5.45-4.437 9.884-9.885 9.884m8.413-18.297A11.815 11.815 0 0012.05 0C5.495 0 .16 5.335.157 11.892c0 2.096.547 4.142 1.588 5.945L.057 24l6.305-1.654a11.882 11.882 0 005.683 1.448h.005c6.554 0 11.89-5.335 11.893-11.893a11.821 11.821 0 00-3.48-8.413z"/></svg>
                                {{ $for->whatsapp }}
                            </a>
                        @else
                            <span style="color:#d1d5db;">—</span>
                        @endif
                    </td>
                    <td style="font-size:.83rem;">{{ $for->email ?? '—' }}</td>
                    <td style="font-size:.83rem;">
                        @if($for->cidade || $for->estado)
                            {{ $for->cidade }}{{ $for->cidade && $for->estado ? '/' : '' }}{{ $for->estado }}
                        @else
                            <span style="color:#d1d5db;">—</span>
                        @endif
                    </td>
                    <td>
                        @if($for->status === 'ativo')
                            <span class="badge badge--green">Ativo</span>
                        @else
                            <span class="badge badge--gray">Inativo</span>
                        @endif
                    </td>
                    <td>
                        <button class="btn-acao-for"
                                onclick="abrirMenuFornecedor(event, {{ $for->id }}, '{{ addslashes($for->razao_social ?? $for->nome_completo) }}')"
                                title="Ações">
                            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <circle cx="12" cy="5" r="1"/><circle cx="12" cy="12" r="1"/><circle cx="12" cy="19" r="1"/>
                            </svg>
                        </button>
                    </td>
                </tr>
                @empty
                <tr>
                    <td colspan="9" style="text-align:center;padding:48px;color:#9ca3af;">
                        <svg width="40" height="40" viewBox="0 0 24 24" fill="none" stroke="#d1d5db" stroke-width="1.5" style="margin:0 auto 12px;display:block;">
                            <rect x="1" y="3" width="15" height="13"/>
                            <polygon points="16 8 20 8 23 11 23 16 16 16 16 8"/>
                            <circle cx="5.5" cy="18.5" r="2.5"/><circle cx="18.5" cy="18.5" r="2.5"/>
                        </svg>
                        Nenhum fornecedor encontrado.
                        <button class="btn btn--primary btn--sm" style="margin-top:12px;display:block;margin-left:auto;margin-right:auto;"
                                onclick="abrirModalNovoFornecedor()">
                            Cadastrar primeiro fornecedor
                        </button>
                    </td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    {{-- Paginação --}}
    @if($fornecedores->hasPages())
    <div style="padding:16px 20px;border-top:1px solid #f1f5f9;display:flex;align-items:center;justify-content:space-between;gap:12px;flex-wrap:wrap;">
        <span style="font-size:.82rem;color:#9ca3af;">
            Exibindo {{ $fornecedores->firstItem() }}–{{ $fornecedores->lastItem() }} de {{ $fornecedores->total() }}
        </span>
        <div style="display:flex;gap:4px;">
            @if($fornecedores->onFirstPage())
                <span class="btn btn--secondary btn--sm" style="opacity:.4;cursor:default;">‹ Anterior</span>
            @else
                <a href="{{ $fornecedores->previousPageUrl() }}" class="btn btn--secondary btn--sm">‹ Anterior</a>
            @endif

            @foreach($fornecedores->getUrlRange(max(1,$fornecedores->currentPage()-2), min($fornecedores->lastPage(),$fornecedores->currentPage()+2)) as $page => $url)
                @if($page == $fornecedores->currentPage())
                    <span class="btn btn--primary btn--sm">{{ $page }}</span>
                @else
                    <a href="{{ $url }}" class="btn btn--secondary btn--sm">{{ $page }}</a>
                @endif
            @endforeach

            @if($fornecedores->hasMorePages())
                <a href="{{ $fornecedores->nextPageUrl() }}" class="btn btn--secondary btn--sm">Próximo ›</a>
            @else
                <span class="btn btn--secondary btn--sm" style="opacity:.4;cursor:default;">Próximo ›</span>
            @endif
        </div>
    </div>
    @endif
</div>

{{-- Menu global de ações --}}
<div id="menu-for-global" style="display:none;position:fixed;z-index:9999;background:#fff;border:1px solid #e5e7eb;border-radius:10px;box-shadow:0 8px 28px rgba(0,0,0,.13);padding:4px;min-width:200px;"></div>

{{-- Modal Ver Negociações --}}
<div id="modal-neg-for" style="display:none;position:fixed;inset:0;background:rgba(0,0,0,.5);z-index:900;align-items:center;justify-content:center;">
    <div style="background:#fff;border-radius:16px;width:700px;max-width:95vw;max-height:85vh;overflow-y:auto;box-shadow:0 24px 64px rgba(0,0,0,.2);">
        <div style="display:flex;align-items:center;justify-content:space-between;padding:18px 22px;border-bottom:1px solid #e5e7eb;position:sticky;top:0;background:#fff;z-index:10;">
            <h3 id="neg-for-titulo" style="font-size:1rem;font-weight:600;">Negociações</h3>
            <button onclick="document.getElementById('modal-neg-for').style.display='none'" style="padding:4px;border-radius:6px;color:#9ca3af;">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M18 6L6 18M6 6l12 12"/></svg>
            </button>
        </div>
        <div id="neg-for-conteudo" style="padding:20px;">
            <div style="text-align:center;padding:32px;color:#9ca3af;">Carregando...</div>
        </div>
    </div>
</div>

{{-- Modal Novo/Editar Fornecedor --}}
@include('fornecedores.modal-form')

@pushOnce('scripts')
<script>
// ── Menu de ações global ──────────────────────────────────────
function abrirMenuFornecedor(event, id, nome) {
    event.stopPropagation();
    const menu = document.getElementById('menu-for-global');
    menu.innerHTML = `
        <button class="mnu-item" onclick="editarFornecedor(${id});fecharMenuFor()">
            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M11 4H4a2 2 0 00-2 2v14a2 2 0 002 2h14a2 2 0 002-2v-7"/><path d="M18.5 2.5a2.121 2.121 0 013 3L12 15l-4 1 1-4 9.5-9.5z"/></svg>
            Editar
        </button>
        <button class="mnu-item" onclick="verNegociacoesFornecedor(${id},'${nome.replace(/'/g,"\\'")}');fecharMenuFor()">
            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M14 2H6a2 2 0 00-2 2v16a2 2 0 002 2h12a2 2 0 002-2V8z"/><polyline points="14 2 14 8 20 8"/></svg>
            Ver Negociações
        </button>
        <div style="height:1px;background:#f1f5f9;margin:4px 0;"></div>
        <button class="mnu-item mnu-item--danger" onclick="excluirFornecedor(${id},'${nome.replace(/'/g,"\\'")}');fecharMenuFor()">
            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="3 6 5 6 21 6"/><path d="M19 6l-1 14H6L5 6"/><path d="M9 6V4h6v2"/></svg>
            Excluir
        </button>`;

    const btn  = event.currentTarget;
    const rect = btn.getBoundingClientRect();
    const menuW = 210;
    let top  = rect.bottom + 6;
    let left = rect.right - menuW;
    if (left < 8) left = 8;
    if (top + 160 > window.innerHeight - 8) top = rect.top - 160 - 6;
    menu.style.top           = top + 'px';
    menu.style.left          = left + 'px';
    menu.style.display       = 'flex';
    menu.style.flexDirection = 'column';
}

function fecharMenuFor() {
    document.getElementById('menu-for-global').style.display = 'none';
}
document.addEventListener('click', e => {
    if (!e.target.closest('#menu-for-global') && !e.target.closest('.btn-acao-for')) fecharMenuFor();
});
document.addEventListener('scroll', fecharMenuFor, true);

// ── Ações ─────────────────────────────────────────────────────
function abrirModalNovoFornecedor() {
    document.getElementById('modal-for-titulo').textContent = 'Novo Fornecedor';
    document.getElementById('form-fornecedor').reset();
    document.getElementById('form-fornecedor').action = '{{ route("fornecedores.store") }}';
    document.getElementById('form-fornecedor-method').value = 'POST';
    document.getElementById('modal-fornecedor').style.display = 'flex';
    abrirAbaFor('for-aba-dados');
    toggleTipoPessoaFor();
}

async function editarFornecedor(id) {
    document.getElementById('modal-for-titulo').textContent = 'Editar Fornecedor';
    document.getElementById('form-fornecedor').action = `/fornecedores/${id}`;
    document.getElementById('form-fornecedor-method').value = 'PUT';
    document.getElementById('modal-fornecedor').style.display = 'flex';
    abrirAbaFor('for-aba-dados');

    try {
        const res  = await fetch(`/fornecedores/${id}`, { headers: { 'Accept': 'application/json' } });
        const json = await res.json();
        const p    = json.dados ?? json;

        document.getElementById('for-tipo-pessoa').value      = p.tipo_pessoa       ?? 'juridica';
        document.getElementById('for-status').value           = p.status            ?? 'ativo';
        document.getElementById('for-nome-completo').value    = p.nome_completo     ?? '';
        document.getElementById('for-razao-social').value     = p.razao_social      ?? '';
        document.getElementById('for-nome-fantasia').value    = p.nome_fantasia     ?? '';
        document.getElementById('for-apelido').value          = p.apelido           ?? '';
        document.getElementById('for-cpf').value              = p.cpf               ?? '';
        document.getElementById('for-rg').value               = p.rg               ?? '';
        document.getElementById('for-cnpj').value             = p.cnpj              ?? '';
        document.getElementById('for-inscricao-estadual').value = p.inscricao_estadual ?? '';
        document.getElementById('for-sexo').value             = p.sexo              ?? '';
        document.getElementById('for-telefone').value         = p.telefone          ?? '';
        document.getElementById('for-celular').value          = p.celular           ?? '';
        document.getElementById('for-whatsapp').value         = p.whatsapp          ?? '';
        document.getElementById('for-email').value            = p.email             ?? '';
        document.getElementById('for-email-fiscal').value     = p.email_fiscal      ?? '';
        document.getElementById('for-cep').value              = p.cep               ?? '';
        document.getElementById('for-endereco').value         = p.endereco          ?? '';
        document.getElementById('for-numero').value           = p.numero            ?? '';
        document.getElementById('for-bairro').value           = p.bairro            ?? '';
        document.getElementById('for-cidade').value           = p.cidade            ?? '';
        document.getElementById('for-estado').value           = p.estado            ?? '';
        document.getElementById('for-complemento').value      = p.complemento       ?? '';
        document.getElementById('for-ponto-ref').value        = p.ponto_referencia  ?? '';
        document.getElementById('for-observacoes').value      = p.observacoes       ?? '';

        toggleTipoPessoaFor();
    } catch (e) {
        alerta('error', 'Erro ao carregar dados do fornecedor.');
        document.getElementById('modal-fornecedor').style.display = 'none';
    }
}

async function verNegociacoesFornecedor(id, nome) {
    document.getElementById('neg-for-titulo').textContent = `Negociações — ${nome}`;
    document.getElementById('neg-for-conteudo').innerHTML = '<div style="text-align:center;padding:32px;color:#9ca3af;">Carregando...</div>';
    document.getElementById('modal-neg-for').style.display = 'flex';

    try {
        const res  = await fetch(`/fornecedores/${id}/negociacoes`, { headers: { 'Accept': 'application/json' } });
        const json = await res.json();
        const compras = json.dados?.compras?.data ?? [];

        let html = '';
        if (compras.length === 0) {
            html = '<div style="text-align:center;padding:40px;color:#9ca3af;">Nenhuma negociação encontrada.</div>';
        } else {
            html = `<table class="erp-table">
                <thead><tr><th>Nº Nota</th><th>Data</th><th>Valor</th><th>Ações</th></tr></thead>
                <tbody>`;
            compras.forEach(c => {
                html += `<tr>
                    <td><span style="font-family:'DM Mono',monospace;">${c.numero_nota ?? '—'}</span></td>
                    <td>${c.data_emissao?.substring(0,10) ?? '—'}</td>
                    <td>R$ ${parseFloat(c.valor_total ?? 0).toFixed(2).replace('.',',')}</td>
                    <td>
                        <a href="/compras/${c.id}" class="btn btn--ghost btn--sm btn--icon" title="Ver compra">
                            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>
                        </a>
                    </td>
                </tr>`;
            });
            html += '</tbody></table>';
        }

        document.getElementById('neg-for-conteudo').innerHTML = html;
    } catch (e) {
        document.getElementById('neg-for-conteudo').innerHTML = '<div style="text-align:center;padding:32px;color:#e63946;">Erro ao carregar negociações.</div>';
    }
}

async function excluirFornecedor(id, nome) {
    const ok = await confirmarExclusao(`Excluir o fornecedor "${nome}"?`);
    if (!ok) return;
    const { ok: s, data } = await ajax(`/fornecedores/${id}`, { method: 'DELETE' });
    if (s) { alerta('success', data.mensagem); setTimeout(() => location.reload(), 1200); }
    else   { alerta('error', data.mensagem); }
}

// ── Abas do modal ─────────────────────────────────────────────
function abrirAbaFor(abaId) {
    document.querySelectorAll('.for-aba').forEach(a => {
        a.style.borderBottomColor = 'transparent';
        a.style.color = '#6b7280';
        a.style.fontWeight = '400';
    });
    document.querySelectorAll('.for-aba-conteudo').forEach(c => c.style.display = 'none');
    const btn = document.querySelector(`[data-for-aba="${abaId}"]`);
    if (btn) { btn.style.borderBottomColor = '#e63946'; btn.style.color = '#e63946'; btn.style.fontWeight = '500'; }
    const conteudo = document.getElementById(abaId);
    if (conteudo) conteudo.style.display = 'block';
}

// ── Toggle PF/PJ ─────────────────────────────────────────────
function toggleTipoPessoaFor() {
    const tipo = document.getElementById('for-tipo-pessoa')?.value;
    const pf   = tipo === 'fisica';
    document.querySelectorAll('[data-for-tipo="pf"]').forEach(el => el.style.display = pf ? '' : 'none');
    document.querySelectorAll('[data-for-tipo="pj"]').forEach(el => el.style.display = pf ? 'none' : '');
}

// ── Consulta CEP ──────────────────────────────────────────────
async function consultarCepFor() {
    const cep = document.getElementById('for-cep').value.replace(/\D/g,'');
    if (cep.length !== 8) return;

    const btnCep = document.querySelector('#for-aba-contato .btn--secondary');
    const orig   = btnCep?.innerHTML ?? '';
    if (btnCep) btnCep.innerHTML = '<span style="display:inline-block;width:12px;height:12px;border:2px solid #e63946;border-top-color:transparent;border-radius:50%;animation:spin .6s linear infinite;"></span>';

    try {
        const res  = await fetch(`/fornecedores/consultar-cep?cep=${cep}`, { headers: { 'Accept': 'application/json' } });
        const json = await res.json();
        if (json.sucesso && json.dados) {
            const d = json.dados;
            if (d.endereco) document.getElementById('for-endereco').value = d.endereco;
            if (d.bairro)   document.getElementById('for-bairro').value   = d.bairro;
            if (d.cidade)   document.getElementById('for-cidade').value   = d.cidade;
            if (d.estado)   document.getElementById('for-estado').value   = d.estado;
            alerta('success', 'Endereço preenchido pelo CEP.');
        } else {
            alerta('error', json.mensagem ?? 'CEP não encontrado.');
        }
    } catch(e) {
        alerta('error', 'Erro de conexão ao consultar CEP.');
    } finally {
        if (btnCep) btnCep.innerHTML = orig;
    }
}

// ── Consulta CNPJ ─────────────────────────────────────────────
async function consultarCnpjFor() {
    const cnpj = document.getElementById('for-cnpj').value.replace(/\D/g,'');
    if (cnpj.length !== 14) return;

    // Feedback visual no botão de busca do CNPJ
    const btnCnpj = document.querySelector('[onclick="consultarCnpjFor()"]');
    const orig    = btnCnpj?.innerHTML ?? '';
    if (btnCnpj) {
        btnCnpj.disabled  = true;
        btnCnpj.innerHTML = '<span style="display:inline-block;width:12px;height:12px;border:2px solid #e63946;border-top-color:transparent;border-radius:50%;animation:spin .6s linear infinite;"></span>';
    }

    try {
        const res  = await fetch(`/fornecedores/consultar-cnpj?cnpj=${cnpj}`, { headers: { 'Accept': 'application/json' } });
        const json = await res.json();

        if (json.sucesso && json.dados) {
            const d = json.dados;

            if (d.razao_social)  document.getElementById('for-razao-social').value  = d.razao_social;
            if (d.nome_fantasia) document.getElementById('for-nome-fantasia').value = d.nome_fantasia;
            if (d.email)         document.getElementById('for-email').value         = d.email;
            if (d.telefone)      document.getElementById('for-telefone').value      = d.telefone;
            if (d.numero)        document.getElementById('for-numero').value        = d.numero;
            if (d.bairro)        document.getElementById('for-bairro').value        = d.bairro;
            if (d.cidade)        document.getElementById('for-cidade').value        = d.cidade;
            if (d.estado)        document.getElementById('for-estado').value        = d.estado;

            // CEP: formata e preenche; se endereço veio vazio, re-consulta o CEP
            if (d.cep) {
                const cepLimpo = d.cep.replace(/\D/g,'');
                const cepFormatado = cepLimpo.length === 8
                    ? cepLimpo.replace(/^(\d{5})(\d{3})$/, '$1-$2')
                    : cepLimpo;
                document.getElementById('for-cep').value = cepFormatado;

                // Se o endereço não veio no CNPJ, busca pelo CEP
                if (!d.endereco && cepLimpo.length === 8) {
                    document.getElementById('for-endereco').value = '';
                    await consultarCepFor();
                } else if (d.endereco) {
                    document.getElementById('for-endereco').value = d.endereco;
                }
            }

            alerta('success', 'Dados preenchidos pelo CNPJ.');
        } else {
            alerta('error', json.mensagem ?? 'CNPJ não encontrado. Preencha manualmente.');
        }
    } catch(e) {
        alerta('error', 'Erro de conexão ao consultar CNPJ.');
    } finally {
        if (btnCnpj) { btnCnpj.disabled = false; btnCnpj.innerHTML = orig; }
    }
}

// ── Submit ─────────────────────────────────────────────────────
document.getElementById('form-fornecedor')?.addEventListener('submit', async function(e) {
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
            alerta('success', data.mensagem ?? 'Fornecedor salvo com sucesso!');
            document.getElementById('modal-fornecedor').style.display = 'none';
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
        abrirModalNovoFornecedor();
    }
})();
</script>
@endPushOnce

@endsection
