@extends('layouts.app')
@section('title', 'Integração WooCommerce')

@pushOnce('styles')
<style>
/* ── Layout ──────────────────────────────────────────────────── */
.wc-layout { display: grid; grid-template-columns: 1fr 360px; gap: 24px; align-items: start; }
@media (max-width: 1100px) { .wc-layout { grid-template-columns: 1fr; } }

/* ── Card por empresa ────────────────────────────────────────── */
.wc-card { background: #fff; border: 1px solid #e5e7eb; border-radius: 14px; overflow: hidden; transition: box-shadow .15s; }
.wc-card:hover { box-shadow: 0 4px 16px rgba(0,0,0,.07); }

.wc-card__header {
    padding: 16px 20px;
    border-bottom: 1px solid #f1f5f9;
    display: flex;
    align-items: center;
    gap: 14px;
}
.wc-card__body { padding: 20px; }
.wc-card__footer {
    padding: 12px 20px;
    border-top: 1px solid #f1f5f9;
    background: #fafafa;
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 8px;
    flex-wrap: wrap;
}

/* ── Status dot ──────────────────────────────────────────────── */
.status-dot { width: 10px; height: 10px; border-radius: 50%; flex-shrink: 0; display: inline-block; }
.status-dot.conectado   { background: #10b981; box-shadow: 0 0 0 3px rgba(16,185,129,.2); }
.status-dot.erro        { background: #ef4444; box-shadow: 0 0 0 3px rgba(239,68,68,.2); }
.status-dot.testando    { background: #f59e0b; box-shadow: 0 0 0 3px rgba(245,158,11,.2); animation: pulsar .9s infinite; }
.status-dot.nao_config,
.status-dot.inativo     { background: #d1d5db; }
@keyframes pulsar { 0%,100%{opacity:1;}50%{opacity:.4;} }

/* ── Toggle switch ───────────────────────────────────────────── */
.toggle-sw { position: relative; width: 44px; height: 24px; flex-shrink: 0; }
.toggle-sw input { opacity: 0; width: 0; height: 0; }
.toggle-sw .slider { position: absolute; inset: 0; background: #d1d5db; border-radius: 24px; transition: .2s; cursor: pointer; }
.toggle-sw .slider::before { content: ''; position: absolute; height: 18px; width: 18px; left: 3px; bottom: 3px; background: #fff; border-radius: 50%; transition: .2s; box-shadow: 0 1px 3px rgba(0,0,0,.2); }
.toggle-sw input:checked + .slider { background: #7c3aed; }
.toggle-sw input:checked + .slider::before { transform: translateX(20px); }

/* ── Seção interna ───────────────────────────────────────────── */
.wc-section-title {
    font-size: .7rem;
    font-weight: 700;
    text-transform: uppercase;
    letter-spacing: .07em;
    color: #9ca3af;
    margin: 20px 0 10px;
    padding-bottom: 6px;
    border-bottom: 1px solid #f1f5f9;
}
.wc-section-title:first-child { margin-top: 0; }

/* ── Linhas de toggle do formulário ──────────────────────────── */
.sw-row {
    display: flex;
    align-items: center;
    justify-content: space-between;
    padding: 8px 0;
    border-bottom: 1px solid #f8fafc;
}
.sw-row:last-child { border-bottom: none; }
.sw-row__label { font-size: .83rem; color: #374151; }
.sw-row__desc  { font-size: .73rem; color: #9ca3af; margin-top: 1px; }

/* ── Chave secreta com olho ──────────────────────────────────── */
.pw-wrap { position: relative; }
.pw-wrap input { padding-right: 38px; }
.pw-eye {
    position: absolute;
    right: 10px;
    top: 50%;
    transform: translateY(-50%);
    cursor: pointer;
    color: #9ca3af;
    background: none;
    border: none;
    padding: 0;
    display: flex;
    align-items: center;
}
.pw-eye:hover { color: #374151; }

/* ── Sidebar de ajuda ────────────────────────────────────────── */
.help-card { background: #fff; border: 1px solid #e5e7eb; border-radius: 12px; padding: 20px; }
.help-card + .help-card { margin-top: 16px; }
.help-card__title { font-size: .82rem; font-weight: 700; color: #111827; margin-bottom: 12px; display: flex; align-items: center; gap: 7px; }
.step-num { width: 22px; height: 22px; border-radius: 50%; background: #7c3aed; color: #fff; font-size: .68rem; font-weight: 700; display: flex; align-items: center; justify-content: center; flex-shrink: 0; }
.step-item { display: flex; align-items: flex-start; gap: 10px; margin-bottom: 10px; font-size: .8rem; color: #374151; }
.code-inline { font-family: 'DM Mono', monospace; font-size: .75rem; background: #f1f5f9; padding: 2px 7px; border-radius: 5px; color: #0f172a; }

/* ── Select2 no card ─────────────────────────────────────────── */
.wc-card .select2-container { width: 100% !important; }
.wc-card .select2-selection--single {
    height: 38px !important;
    border: 1px solid #e5e7eb !important;
    border-radius: 8px !important;
    display: flex !important;
    align-items: center !important;
}
.wc-card .select2-selection__rendered { line-height: 36px !important; padding-left: 10px !important; font-size: .85rem !important; }
.wc-card .select2-selection__arrow { height: 36px !important; }

/* ── Ícone WooCommerce ───────────────────────────────────────── */
.wc-icon { width: 40px; height: 40px; border-radius: 10px; background: #f3f0ff; display: flex; align-items: center; justify-content: center; flex-shrink: 0; }
</style>
@endPushOnce

@section('content')

<div class="page-header">
    <div>
        <h1 class="page-title">Integração WooCommerce</h1>
        <p class="page-subtitle">Sincronize produtos, preços e estoque com sua loja virtual</p>
    </div>
    <a href="https://woocommerce.com/document/woocommerce-rest-api/" target="_blank" class="btn btn--secondary btn--sm">
        <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M18 13v6a2 2 0 01-2 2H5a2 2 0 01-2-2V8a2 2 0 012-2h6"/><polyline points="15 3 21 3 21 9"/><line x1="10" y1="14" x2="21" y2="3"/></svg>
        Documentação WooCommerce
    </a>
</div>

<div class="wc-layout">

    {{-- ── Coluna principal: cards por empresa ────────────────────────────── --}}
    <div style="display:flex;flex-direction:column;gap:18px;">

    @foreach($empresas as $empresa)
    @php $integracao = $integracoes[$empresa->id] ?? null; @endphp

    <div class="wc-card" id="wc-card-{{ $empresa->id }}">

        {{-- Cabeçalho --}}
        <div class="wc-card__header">
            <div class="wc-icon">
                <svg width="22" height="22" viewBox="0 0 24 24" fill="none">
                    <path d="M2 3h20l-2 13H4L2 3z" fill="#7c3aed" opacity=".15" stroke="#7c3aed" stroke-width="1.5"/>
                    <circle cx="9" cy="20" r="1.5" fill="#7c3aed"/>
                    <circle cx="18" cy="20" r="1.5" fill="#7c3aed"/>
                    <path d="M6 8h12M6 12h8" stroke="#7c3aed" stroke-width="1.5" stroke-linecap="round"/>
                </svg>
            </div>

            <div style="flex:1;min-width:0;">
                <div style="font-weight:600;font-size:.92rem;">{{ $empresa->nome_fantasia ?? $empresa->razao_social }}</div>
                @if($empresa->cnpj)
                    <div style="font-size:.75rem;color:#9ca3af;font-family:'DM Mono',monospace;">{{ $empresa->cnpj }}</div>
                @endif
            </div>

            {{-- Status badge --}}
            <div id="wc-status-wrap-{{ $empresa->id }}"
                 style="display:flex;align-items:center;gap:6px;padding:4px 12px;border-radius:20px;font-size:.75rem;font-weight:600;background:#f1f5f9;color:#6b7280;">
                <span class="status-dot {{ $integracao?->ativo ? 'conectado' : 'nao_config' }}"
                      id="wc-status-dot-{{ $empresa->id }}"></span>
                <span id="wc-status-label-{{ $empresa->id }}">
                    {{ $integracao?->ativo ? 'Ativo' : ($integracao ? 'Inativo' : 'Não configurado') }}
                </span>
            </div>

            {{-- Toggle ativo --}}
            @if($integracao)
            <label class="toggle-sw" title="{{ $integracao->ativo ? 'Desativar' : 'Ativar' }} integração">
                <input type="checkbox" {{ $integracao->ativo ? 'checked' : '' }}
                       onchange="toggleAtivo({{ $empresa->id }}, this)">
                <span class="slider"></span>
            </label>
            @endif
        </div>

        {{-- Corpo do formulário --}}
        <div class="wc-card__body">

            {{-- ── Credenciais ─────────────────────────────────────────────── --}}
            <p class="wc-section-title">Credenciais de Conexão</p>

            <div class="form-group" style="margin-bottom:14px;">
                <label class="form-label">URL da Loja <span style="color:#e63946">*</span></label>
                <input type="url"
                       id="wc-url-{{ $empresa->id }}"
                       class="form-control"
                       placeholder="https://minhaloja.com.br"
                       value="{{ $integracao?->url ?? '' }}">
            </div>

            <div style="display:grid;grid-template-columns:1fr 1fr;gap:12px;margin-bottom:14px;">
                <div class="form-group">
                    <label class="form-label">Consumer Key <span style="color:#e63946">*</span></label>
                    <div class="pw-wrap">
                        <input type="password"
                               id="wc-ck-{{ $empresa->id }}"
                               class="form-control"
                               placeholder="{{ $integracao ? '••••••••••' : 'ck_...' }}"
                               autocomplete="off">
                        <button class="pw-eye" type="button" onclick="toggleSenha('wc-ck-{{ $empresa->id }}', this)" title="Mostrar/ocultar">
                            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>
                        </button>
                    </div>
                </div>
                <div class="form-group">
                    <label class="form-label">Consumer Secret <span style="color:#e63946">*</span></label>
                    <div class="pw-wrap">
                        <input type="password"
                               id="wc-cs-{{ $empresa->id }}"
                               class="form-control"
                               placeholder="{{ $integracao ? '••••••••••' : 'cs_...' }}"
                               autocomplete="off">
                        <button class="pw-eye" type="button" onclick="toggleSenha('wc-cs-{{ $empresa->id }}', this)" title="Mostrar/ocultar">
                            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>
                        </button>
                    </div>
                </div>
            </div>

            <div class="form-group" style="margin-bottom:14px;">
                <label class="form-label">Tabela de Preços</label>
                <select id="wc-tabela-{{ $empresa->id }}" class="form-control wc-select2-tabela" data-empresa="{{ $empresa->id }}">
                    <option value="">— Sem tabela (usa preço de custo) —</option>
                    @foreach($tabelas as $tabela)
                    <option value="{{ $tabela->id }}"
                        {{ ($integracao?->tabela_preco_id == $tabela->id) ? 'selected' : '' }}>
                        {{ $tabela->titulo }} (+{{ number_format($tabela->margem, 1) }}%)
                    </option>
                    @endforeach
                </select>
                <span style="font-size:.72rem;color:#9ca3af;margin-top:4px;display:block;">
                    Usada para calcular o preço quando o campo "Preço Marketplace" do produto estiver vazio.
                </span>
            </div>

            {{-- ── Opções de sincronização ──────────────────────────────────── --}}
            <p class="wc-section-title">Opções de Sincronização</p>

            @php
            $opts = [
                ['key'=>'sync_produtos',       'label'=>'Sincronizar Produtos',              'desc'=>'Envia nome e dados básicos do produto'],
                ['key'=>'sync_precos',         'label'=>'Sincronizar Preços',                'desc'=>'Preço Marketplace ou custo + tabela de preços'],
                ['key'=>'sync_peso',           'label'=>'Sincronizar Peso',                  'desc'=>'Peso bruto/líquido do produto'],
                ['key'=>'sync_embalagem',      'label'=>'Sincronizar Embalagem',             'desc'=>'Dimensões da embalagem (L×C×A)'],
                ['key'=>'sync_descricao',      'label'=>'Sincronizar Descrição',             'desc'=>'Campo "Observações" do produto'],
                ['key'=>'sync_fotos',          'label'=>'Sincronizar Fotos',                 'desc'=>'Imagens cadastradas no produto'],
                ['key'=>'sync_sku',            'label'=>'Sincronizar Código Fabricante / SKU','desc'=>'Código do fabricante como SKU no WooCommerce'],
                ['key'=>'sync_estoque',        'label'=>'Sincronizar Quantidade em Estoque', 'desc'=>'Estoque da empresa selecionada'],
                ['key'=>'sync_similares',      'label'=>'Sincronizar Similares',             'desc'=>'Envia similares no campo Breve Descrição'],
                ['key'=>'sync_categorias',     'label'=>'Sincronizar Categorias',            'desc'=>'Categorias e subcategorias do ERP'],
                ['key'=>'sync_codigo_barras',  'label'=>'Sincronizar Código de Barras (EAN)','desc'=>'EAN-13 salvo como meta-dado'],
            ];
            $autoOpts = [
                ['key'=>'sync_auto_alteracoes','label'=>'Sincronizar alterações automáticas','desc'=>'Atualiza o WooCommerce ao salvar um produto no ERP'],
                ['key'=>'sync_tempo_real',     'label'=>'Sincronização em Tempo Real',       'desc'=>'Dispara sync ao registrar entrada ou saída de estoque'],
            ];
            $pedidoOpts = [
                ['key'=>'importar_pedidos',    'label'=>'Importar Pedidos do WooCommerce',   'desc'=>'Converte pedidos do WooCommerce em vendas no ERP'],
                ['key'=>'importar_clientes',   'label'=>'Importar Cliente do Pedido',        'desc'=>'Cadastra automaticamente o cliente ao importar o pedido'],
            ];
            @endphp

            @foreach($opts as $opt)
            @php $checked = $integracao ? $integracao->{$opt['key']} : in_array($opt['key'], ['sync_produtos','sync_precos','sync_sku','sync_estoque']); @endphp
            <div class="sw-row">
                <div>
                    <div class="sw-row__label">{{ $opt['label'] }}</div>
                    <div class="sw-row__desc">{{ $opt['desc'] }}</div>
                </div>
                <label class="toggle-sw">
                    <input type="checkbox"
                           id="wc-{{ $opt['key'] }}-{{ $empresa->id }}"
                           {{ $checked ? 'checked' : '' }}>
                    <span class="slider"></span>
                </label>
            </div>
            @endforeach

            <p class="wc-section-title" style="margin-top:16px;">Automação</p>

            @foreach($autoOpts as $opt)
            @php $checked = $integracao ? $integracao->{$opt['key']} : false; @endphp
            <div class="sw-row">
                <div>
                    <div class="sw-row__label">{{ $opt['label'] }}</div>
                    <div class="sw-row__desc">{{ $opt['desc'] }}</div>
                </div>
                <label class="toggle-sw">
                    <input type="checkbox"
                           id="wc-{{ $opt['key'] }}-{{ $empresa->id }}"
                           {{ $checked ? 'checked' : '' }}>
                    <span class="slider"></span>
                </label>
            </div>
            @endforeach

            <p class="wc-section-title" style="margin-top:16px;">Importação de Pedidos</p>

            @foreach($pedidoOpts as $opt)
            @php $checked = $integracao ? $integracao->{$opt['key']} : false; @endphp
            <div class="sw-row">
                <div>
                    <div class="sw-row__label">{{ $opt['label'] }}</div>
                    <div class="sw-row__desc">{{ $opt['desc'] }}</div>
                </div>
                <label class="toggle-sw">
                    <input type="checkbox"
                           id="wc-{{ $opt['key'] }}-{{ $empresa->id }}"
                           {{ $checked ? 'checked' : '' }}>
                    <span class="slider"></span>
                </label>
            </div>
            @endforeach

        </div>

        {{-- Rodapé --}}
        <div class="wc-card__footer">
            <div style="display:flex;gap:6px;align-items:center;">
                @if($integracao?->ultimo_sync)
                    <span style="font-size:.73rem;color:#9ca3af;">
                        Último sync: {{ $integracao->ultimo_sync->format('d/m/Y H:i') }}
                    </span>
                @else
                    <span style="font-size:.73rem;color:#d1d5db;">Nunca sincronizado</span>
                @endif
            </div>
            <div style="display:flex;gap:8px;">
                <button class="btn btn--secondary btn--sm"
                        onclick="testarConexao({{ $empresa->id }})"
                        id="btn-testar-{{ $empresa->id }}">
                    <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M5 12h14M12 5l7 7-7 7"/></svg>
                    Testar
                </button>
                <button class="btn btn--secondary btn--sm"
                        onclick="sincronizar({{ $empresa->id }})"
                        id="btn-sync-{{ $empresa->id }}"
                        title="Sincronização manual">
                    <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="1 4 1 10 7 10"/><polyline points="23 20 23 14 17 14"/><path d="M20.49 9A9 9 0 0 0 5.64 5.64L1 10m22 4l-4.64 4.36A9 9 0 0 1 3.51 15"/></svg>
                    Sincronizar
                </button>
                <button class="btn btn--primary btn--sm"
                        onclick="salvarConfig({{ $empresa->id }})"
                        id="btn-salvar-{{ $empresa->id }}">
                    <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M19 21H5a2 2 0 01-2-2V5a2 2 0 012-2h11l5 5v11a2 2 0 01-2 2z"/><polyline points="17 21 17 13 7 13 7 21"/><polyline points="7 3 7 8 15 8"/></svg>
                    Salvar
                </button>
            </div>
        </div>

    </div>
    @endforeach

    </div>

    {{-- ── Sidebar de ajuda ────────────────────────────────────────────────── --}}
    <div>

        <div class="help-card">
            <div class="help-card__title">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="#7c3aed" stroke-width="2"><circle cx="12" cy="12" r="10"/><path d="M9.09 9a3 3 0 015.83 1c0 2-3 3-3 3"/><line x1="12" y1="17" x2="12.01" y2="17"/></svg>
                Como obter as chaves de API
            </div>
            <div class="step-item">
                <div class="step-num">1</div>
                <div>Acesse o painel WordPress: <span class="code-inline">WooCommerce → Configurações → Avançado → API REST</span></div>
            </div>
            <div class="step-item">
                <div class="step-num">2</div>
                <div>Clique em <strong>Adicionar chave</strong>. Dê um nome e selecione o usuário.</div>
            </div>
            <div class="step-item">
                <div class="step-num">3</div>
                <div>Defina as permissões como <strong>Leitura/Escrita</strong> e clique em <strong>Gerar chave</strong>.</div>
            </div>
            <div class="step-item">
                <div class="step-num">4</div>
                <div>Copie a <strong>Consumer Key</strong> e a <strong>Consumer Secret</strong> e cole nos campos ao lado.</div>
            </div>
        </div>

        <div class="help-card" style="margin-top:16px;">
            <div class="help-card__title">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="#7c3aed" stroke-width="2"><polyline points="22 12 18 12 15 21 9 3 6 12 2 12"/></svg>
                Lógica de Preços
            </div>
            <p style="font-size:.8rem;color:#374151;line-height:1.6;">
                Se o produto tiver o campo <strong>Preço Marketplace (R$)</strong> preenchido, ele será enviado ao WooCommerce diretamente.
            </p>
            <p style="font-size:.8rem;color:#374151;line-height:1.6;margin-top:8px;">
                Caso contrário, o sistema calcula: <span class="code-inline">Custo × (1 + Margem%)</span> usando a Tabela de Preços configurada aqui.
            </p>
        </div>

        <div class="help-card" style="margin-top:16px;">
            <div class="help-card__title">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="#7c3aed" stroke-width="2"><path d="M13 2H6a2 2 0 00-2 2v16a2 2 0 002 2h12a2 2 0 002-2V9z"/><polyline points="13 2 13 9 20 9"/></svg>
                Similares → Breve Descrição
            </div>
            <p style="font-size:.8rem;color:#374151;line-height:1.6;">
                Quando ativado, os códigos de produtos similares são enviados no campo <strong>Breve Descrição</strong> do WooCommerce, facilitando a busca por referências cruzadas.
            </p>
        </div>

        <div class="help-card" style="margin-top:16px;border-color:rgba(245,158,11,.3);background:rgba(254,252,232,.5);">
            <div class="help-card__title" style="color:#92400e;">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="#f59e0b" stroke-width="2"><path d="M10.29 3.86L1.82 18a2 2 0 001.71 3h16.94a2 2 0 001.71-3L13.71 3.86a2 2 0 00-3.42 0z"/><line x1="12" y1="9" x2="12" y2="13"/><line x1="12" y1="17" x2="12.01" y2="17"/></svg>
                Atenção: Tempo Real
            </div>
            <p style="font-size:.8rem;color:#78350f;line-height:1.6;">
                A opção <strong>Sincronização em Tempo Real</strong> envia cada movimentação de estoque ao WooCommerce imediatamente. Certifique-se de que sua loja suporte o volume de requisições antes de ativar.
            </p>
        </div>

    </div>

</div>

@endsection

@pushOnce('scripts')
<script>
const WC_ROUTES = {
    update : '{{ route("config.woocommerce.update") }}',
    testar : '{{ route("config.woocommerce.testar") }}',
    sync   : '{{ route("config.woocommerce.sync") }}',
    dados  : '{{ route("config.woocommerce.dados") }}',
};

// ── Inicializar Select2 ────────────────────────────────────────────────────

document.addEventListener('DOMContentLoaded', () => {
    if (typeof $.fn.select2 !== 'undefined') {
        document.querySelectorAll('.wc-select2-tabela').forEach(el => {
            $(el).select2({ placeholder: '— Sem tabela —', allowClear: true });
        });
    }
});

// ── Salvar configuração ────────────────────────────────────────────────────

async function salvarConfig(empresaId) {
    const btn = document.getElementById(`btn-salvar-${empresaId}`);
    btn.disabled = true;
    btn.textContent = 'Salvando...';

    const syncOpts = [
        'sync_produtos','sync_precos','sync_peso','sync_embalagem',
        'sync_descricao','sync_fotos','sync_sku','sync_estoque',
        'sync_similares','sync_categorias','sync_codigo_barras',
        'sync_auto_alteracoes','sync_tempo_real',
        'importar_pedidos','importar_clientes',
    ];

    const tabelaEl = document.getElementById(`wc-tabela-${empresaId}`);
    const tabelaId = typeof $.fn.select2 !== 'undefined'
        ? $(`#wc-tabela-${empresaId}`).val()
        : tabelaEl.value;

    const body = {
        empresa_id      : empresaId,
        url             : document.getElementById(`wc-url-${empresaId}`).value.trim(),
        consumer_key    : document.getElementById(`wc-ck-${empresaId}`).value.trim(),
        consumer_secret : document.getElementById(`wc-cs-${empresaId}`).value.trim(),
        tabela_preco_id : tabelaId || null,
        ativo           : true,
    };

    syncOpts.forEach(k => {
        body[k] = document.getElementById(`wc-${k}-${empresaId}`)?.checked ?? false;
    });

    const { ok } = await ajax(WC_ROUTES.update, { method: 'POST', body });

    btn.disabled = false;
    btn.innerHTML = '<svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M19 21H5a2 2 0 01-2-2V5a2 2 0 012-2h11l5 5v11a2 2 0 01-2 2z"/><polyline points="17 21 17 13 7 13 7 21"/><polyline points="7 3 7 8 15 8"/></svg> Salvar';

    if (ok) {
        const dot   = document.getElementById(`wc-status-dot-${empresaId}`);
        const label = document.getElementById(`wc-status-label-${empresaId}`);
        dot.className   = 'status-dot conectado';
        label.textContent = 'Ativo';
        Swal.fire({ icon: 'success', title: 'Configuração salva!', timer: 1800, showConfirmButton: false, toast: true, position: 'top-end' });
    }
}

// ── Testar conexão ────────────────────────────────────────────────────────

async function testarConexao(empresaId) {
    const url = document.getElementById(`wc-url-${empresaId}`).value.trim();
    const ck  = document.getElementById(`wc-ck-${empresaId}`).value.trim();
    const cs  = document.getElementById(`wc-cs-${empresaId}`).value.trim();

    if (!url || !ck || !cs) {
        Swal.fire({ icon: 'warning', title: 'Preencha URL, Consumer Key e Secret antes de testar.' });
        return;
    }

    const btn = document.getElementById(`btn-testar-${empresaId}`);
    const dot = document.getElementById(`wc-status-dot-${empresaId}`);

    btn.disabled = true;
    dot.className = 'status-dot testando';
    document.getElementById(`wc-status-label-${empresaId}`).textContent = 'Testando...';

    const { ok, data } = await ajax(WC_ROUTES.testar, {
        method: 'POST',
        body  : { empresa_id: empresaId, url, consumer_key: ck, consumer_secret: cs },
    });

    btn.disabled = false;

    if (ok) {
        dot.className = 'status-dot conectado';
        document.getElementById(`wc-status-label-${empresaId}`).textContent = 'Conectado';
        Swal.fire({ icon: 'success', title: data.mensagem, timer: 3000, showConfirmButton: false, toast: true, position: 'top-end' });
    } else {
        dot.className = 'status-dot erro';
        document.getElementById(`wc-status-label-${empresaId}`).textContent = 'Erro';
    }
}

// ── Sincronizar ───────────────────────────────────────────────────────────

async function sincronizar(empresaId) {
    const result = await Swal.fire({
        icon             : 'question',
        title            : 'Iniciar sincronização?',
        html             : 'Todos os produtos ativos serão enviados ao WooCommerce conforme as opções configuradas.',
        showCancelButton : true,
        confirmButtonText: 'Sincronizar',
        cancelButtonText : 'Cancelar',
        confirmButtonColor: '#7c3aed',
    });

    if (!result.isConfirmed) return;

    const btn = document.getElementById(`btn-sync-${empresaId}`);
    btn.disabled = true;
    btn.textContent = 'Sincronizando...';

    const { ok, data } = await ajax(WC_ROUTES.sync, {
        method: 'POST',
        body  : { empresa_id: empresaId },
    });

    btn.disabled = false;
    btn.innerHTML = '<svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="1 4 1 10 7 10"/><polyline points="23 20 23 14 17 14"/><path d="M20.49 9A9 9 0 0 0 5.64 5.64L1 10m22 4l-4.64 4.36A9 9 0 0 1 3.51 15"/></svg> Sincronizar';

    if (ok) {
        Swal.fire({ icon: 'success', title: 'Sincronização concluída!', text: data.mensagem });
        setTimeout(() => location.reload(), 3000);
    }
}

// ── Toggle ativo ───────────────────────────────────────────────────────────

async function toggleAtivo(empresaId, checkbox) {
    const ativo = checkbox.checked;

    const { ok } = await ajax(WC_ROUTES.update, {
        method: 'POST',
        body  : { empresa_id: empresaId, ativo },
    });

    if (!ok) {
        checkbox.checked = !ativo; // reverte
        return;
    }

    const dot   = document.getElementById(`wc-status-dot-${empresaId}`);
    const label = document.getElementById(`wc-status-label-${empresaId}`);
    dot.className    = `status-dot ${ativo ? 'conectado' : 'inativo'}`;
    label.textContent = ativo ? 'Ativo' : 'Inativo';
    Swal.fire({ icon: 'success', title: ativo ? 'Integração ativada' : 'Integração desativada', timer: 1500, showConfirmButton: false, toast: true, position: 'top-end' });
}

// ── Mostrar/ocultar senha ─────────────────────────────────────────────────

function toggleSenha(inputId, btn) {
    const input = document.getElementById(inputId);
    const isText = input.type === 'text';
    input.type = isText ? 'password' : 'text';
    btn.querySelector('svg').style.stroke = isText ? 'currentColor' : '#7c3aed';
}
</script>
@endPushOnce
