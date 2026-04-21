@extends('layouts.app')
@section('title', 'Empresas')

@pushOnce('styles')
<style>
.empresa-card{background:#fff;border:1px solid #e5e7eb;border-radius:14px;padding:0;overflow:hidden;transition:box-shadow .15s;}
.empresa-card:hover{box-shadow:0 4px 20px rgba(0,0,0,.08);}
.empresa-card.padrao{border-color:#e63946;border-width:2px;}
.empresa-card__header{padding:18px 20px;border-bottom:1px solid #f1f5f9;display:flex;align-items:center;gap:14px;}
.empresa-logo{width:48px;height:48px;border-radius:10px;background:rgba(230,57,70,.1);display:flex;align-items:center;justify-content:center;font-size:.85rem;font-weight:700;color:#e63946;flex-shrink:0;overflow:hidden;}
.empresa-logo img{width:100%;height:100%;object-fit:cover;}
.empresa-card__body{padding:16px 20px;}
.empresa-card__footer{padding:12px 20px;border-top:1px solid #f1f5f9;display:flex;align-items:center;justify-content:space-between;gap:8px;background:#fafafa;}
.info-row{display:flex;gap:8px;align-items:flex-start;margin-bottom:8px;font-size:.83rem;}
.info-row svg{flex-shrink:0;margin-top:1px;color:#9ca3af;}
.info-row span{color:#374151;}
.info-row span.muted{color:#9ca3af;}
.badge-padrao{background:#e63946;color:#fff;font-size:.68rem;font-weight:700;padding:2px 8px;border-radius:20px;letter-spacing:.03em;}
.switcher-row{display:flex;align-items:center;justify-content:space-between;padding:10px 0;border-bottom:1px solid #f9fafb;}
.switcher-row:last-child{border-bottom:none;}
.switcher-row label{font-size:.83rem;color:#374151;flex:1;}
.switcher-row small{font-size:.72rem;color:#9ca3af;display:block;margin-top:1px;}
.toggle-sw{position:relative;width:40px;height:22px;flex-shrink:0;}
.toggle-sw input{opacity:0;width:0;height:0;}
.toggle-sw .slider{position:absolute;inset:0;background:#d1d5db;border-radius:22px;transition:.2s;cursor:pointer;}
.toggle-sw .slider::before{content:'';position:absolute;height:16px;width:16px;left:3px;bottom:3px;background:#fff;border-radius:50%;transition:.2s;}
.toggle-sw input:checked + .slider{background:#e63946;}
.toggle-sw input:checked + .slider::before{transform:translateX(18px);}
.section-title{font-size:.7rem;font-weight:700;text-transform:uppercase;letter-spacing:.08em;color:#9ca3af;margin:20px 0 10px;}
</style>
@endPushOnce

@section('content')

<div class="page-header">
    <div>
        <h1 class="page-title">Empresas</h1>
        <p class="page-subtitle">{{ $empresas->count() }} empresa(s) cadastrada(s)</p>
    </div>
    <button class="btn btn--primary" onclick="abrirModalNovaEmpresa()">
        <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><path d="M12 5v14M5 12h14"/></svg>
        Nova Empresa
    </button>
</div>

{{-- Cards de empresas --}}
<div style="display:grid;grid-template-columns:repeat(auto-fill,minmax(360px,1fr));gap:20px;">
    @forelse($empresas as $empresa)
    <div class="empresa-card {{ $empresa->empresa_padrao ? 'padrao' : '' }}">

        {{-- Header --}}
        <div class="empresa-card__header">
            <div class="empresa-logo">
                @if($empresa->imagens->first()?->url)
                    <img src="{{ asset($empresa->imagens->first()->url) }}" alt="{{ $empresa->nome_fantasia }}">
                @else
                    {{ strtoupper(substr($empresa->nome_fantasia ?? $empresa->razao_social, 0, 2)) }}
                @endif
            </div>
            <div style="flex:1;min-width:0;">
                <div style="display:flex;align-items:center;gap:8px;flex-wrap:wrap;">
                    <span style="font-weight:600;font-size:.95rem;">
                        {{ $empresa->nome_fantasia ?? $empresa->razao_social }}
                    </span>
                    @if($empresa->empresa_padrao)
                        <span class="badge-padrao">PADRÃO</span>
                    @endif
                </div>
                @if($empresa->nome_fantasia)
                    <div style="font-size:.78rem;color:#9ca3af;">{{ $empresa->razao_social }}</div>
                @endif
            </div>
            <span class="badge {{ $empresa->status === 'ativo' ? 'badge--green' : 'badge--gray' }}">
                {{ $empresa->status === 'ativo' ? 'Ativa' : 'Inativa' }}
            </span>
        </div>

        {{-- Body --}}
        <div class="empresa-card__body">
            @if($empresa->cnpj)
            <div class="info-row">
                <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="2" y="7" width="20" height="14" rx="2"/><path d="M16 21V5a2 2 0 00-2-2h-4a2 2 0 00-2 2v16"/></svg>
                <span style="font-family:'DM Mono',monospace;font-size:.8rem;">{{ $empresa->cnpj }}</span>
            </div>
            @endif

            @if($empresa->telefone || $empresa->whatsapp)
            <div class="info-row">
                <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M22 16.92v3a2 2 0 01-2.18 2 19.79 19.79 0 01-8.63-3.07A19.5 19.5 0 013 9.81a19.79 19.79 0 01-3.07-8.67A2 2 0 011.92 1h3a2 2 0 012 1.72c.127.96.361 1.903.7 2.81a2 2 0 01-.45 2.11L6.09 8.91a16 16 0 006 6l1.27-1.27a2 2 0 012.11-.45c.907.339 1.85.573 2.81.7A2 2 0 0122 15.92z"/></svg>
                <span>{{ $empresa->telefone ?? $empresa->whatsapp }}</span>
            </div>
            @endif

            @if($empresa->email)
            <div class="info-row">
                <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M4 4h16c1.1 0 2 .9 2 2v12c0 1.1-.9 2-2 2H4c-1.1 0-2-.9-2-2V6c0-1.1.9-2 2-2z"/><polyline points="22,6 12,13 2,6"/></svg>
                <span>{{ $empresa->email }}</span>
            </div>
            @endif

            @if($empresa->cidade || $empresa->estado)
            <div class="info-row">
                <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0118 0z"/><circle cx="12" cy="10" r="3"/></svg>
                <span>
                    {{ collect([$empresa->rua, $empresa->numero, $empresa->bairro, $empresa->cidade, $empresa->estado])->filter()->implode(', ') ?: '—' }}
                </span>
            </div>
            @endif
        </div>

        {{-- Footer --}}
        <div class="empresa-card__footer">
            <div style="display:flex;gap:6px;">
                <button class="btn btn--secondary btn--sm" onclick="editarEmpresa({{ $empresa->id }})" title="Editar empresa">
                    <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M11 4H4a2 2 0 00-2 2v14a2 2 0 002 2h14a2 2 0 002-2v-7"/><path d="M18.5 2.5a2.121 2.121 0 013 3L12 15l-4 1 1-4 9.5-9.5z"/></svg>
                    Editar
                </button>
                @if(!$empresa->empresa_padrao)
                <button class="btn btn--secondary btn--sm" onclick="definirPadrao({{ $empresa->id }}, '{{ addslashes($empresa->nome_fantasia ?? $empresa->razao_social) }}')" title="Definir como empresa padrão">
                    <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2"/></svg>
                    Definir como Padrão
                </button>
                @else
                <span style="font-size:.78rem;color:#9ca3af;padding:6px 0;">Empresa ativa no sistema</span>
                @endif
            </div>
            <button class="btn btn--ghost btn--sm btn--icon" onclick="editarEmpresa({{ $empresa->id }}, 'config')" title="Configurações">
                <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
                    <circle cx="12" cy="12" r="3"/><path d="M19.4 15a1.65 1.65 0 00.33 1.82l.06.06a2 2 0 010 2.83 2 2 0 01-2.83 0l-.06-.06a1.65 1.65 0 00-1.82-.33 1.65 1.65 0 00-1 1.51V21a2 2 0 01-4 0v-.09A1.65 1.65 0 009 19.4a1.65 1.65 0 00-1.82.33l-.06.06a2 2 0 01-2.83-2.83l.06-.06A1.65 1.65 0 004.68 15a1.65 1.65 0 00-1.51-1H3a2 2 0 010-4h.09A1.65 1.65 0 004.6 9a1.65 1.65 0 00-.33-1.82l-.06-.06a2 2 0 012.83-2.83l.06.06A1.65 1.65 0 009 4.68a1.65 1.65 0 001-1.51V3a2 2 0 014 0v.09a1.65 1.65 0 001 1.51 1.65 1.65 0 001.82-.33l.06-.06a2 2 0 012.83 2.83l-.06.06A1.65 1.65 0 0019.4 9a1.65 1.65 0 001.51 1H21a2 2 0 010 4h-.09a1.65 1.65 0 00-1.51 1z"/>
                </svg>
            </button>
        </div>
    </div>
    @empty
    <div style="grid-column:1/-1;text-align:center;padding:60px;color:#9ca3af;">
        <svg width="48" height="48" viewBox="0 0 24 24" fill="none" stroke="#d1d5db" stroke-width="1.5" style="margin:0 auto 16px;display:block;">
            <rect x="2" y="7" width="20" height="14" rx="2"/><path d="M16 21V5a2 2 0 00-2-2h-4a2 2 0 00-2 2v16"/>
        </svg>
        <p style="font-size:.95rem;margin-bottom:16px;">Nenhuma empresa cadastrada.</p>
        <button class="btn btn--primary" onclick="abrirModalNovaEmpresa()">Cadastrar primeira empresa</button>
    </div>
    @endforelse
</div>

{{-- Modal Empresa --}}
<div id="modal-empresa"
     style="display:none;position:fixed;inset:0;background:rgba(0,0,0,.5);z-index:900;align-items:flex-start;justify-content:center;overflow-y:auto;padding:20px;">
    <div style="background:#fff;border-radius:16px;width:880px;max-width:98vw;margin:auto;box-shadow:0 24px 64px rgba(0,0,0,.2);">

        {{-- Header --}}
        <div style="display:flex;align-items:center;justify-content:space-between;padding:20px 24px;border-bottom:1px solid #e5e7eb;position:sticky;top:0;background:#fff;z-index:10;border-radius:16px 16px 0 0;">
            <h2 id="modal-emp-titulo" style="font-size:1.1rem;font-weight:600;">Nova Empresa</h2>
            <button onclick="fecharModalEmpresa()"
                    style="padding:6px;border-radius:8px;color:#9ca3af;"
                    onmouseover="this.style.background='#f3f4f6'" onmouseout="this.style.background='none'">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M18 6L6 18M6 6l12 12"/></svg>
            </button>
        </div>

        {{-- Abas --}}
        <div style="display:flex;padding:0 20px;border-bottom:1px solid #e5e7eb;overflow-x:auto;">
            @foreach([
                ['emp-aba-dados',         'Dados da Empresa'],
                ['emp-aba-contato',       'Contato e Endereço'],
                ['emp-aba-config',        'Configurações'],
                ['emp-aba-emails',        'Rodapés de E-mail'],
                ['emp-aba-certificado',   'Certificado Digital'],
            ] as [$id, $label])
            <button class="emp-aba {{ $id === 'emp-aba-dados' ? 'emp-aba--ativo' : '' }}"
                    data-emp-aba="{{ $id }}"
                    onclick="abrirAbaEmp('{{ $id }}')"
                    style="padding:11px 14px;border-bottom:2px solid {{ $id === 'emp-aba-dados' ? '#e63946' : 'transparent' }};font-size:.82rem;color:{{ $id === 'emp-aba-dados' ? '#e63946' : '#6b7280' }};font-weight:{{ $id === 'emp-aba-dados' ? '500' : '400' }};background:none;cursor:pointer;white-space:nowrap;transition:all .15s;border-left:none;border-right:none;border-top:none;">
                {{ $label }}
            </button>
            @endforeach
        </div>

        <form id="form-empresa" method="POST" enctype="multipart/form-data">
            @csrf
            <input type="hidden" name="_method" id="form-empresa-method" value="POST">

            <div style="padding:22px 24px;max-height:72vh;overflow-y:auto;">

                {{-- ── ABA: DADOS ── --}}
                <div id="emp-aba-dados" class="emp-aba-conteudo">

                    {{-- Logo e Status --}}
                    <div style="display:flex;gap:20px;align-items:flex-start;margin-bottom:20px;padding:16px;background:#f9fafb;border-radius:12px;">
                        <div id="preview-logo" style="width:72px;height:72px;border-radius:12px;background:#fff;border:2px solid #e5e7eb;display:flex;align-items:center;justify-content:center;font-size:1.1rem;font-weight:700;color:#e63946;flex-shrink:0;overflow:hidden;">
                            ERP
                        </div>
                        <div style="flex:1;">
                            <label class="form-label" style="margin-bottom:6px;display:block;">Logo da Empresa</label>
                            <input type="file" name="logo" id="emp-logo" accept="image/*" class="form-control"
                                   style="padding:8px;" onchange="previewLogo(this)">
                            <span style="font-size:.72rem;color:#9ca3af;">JPG, PNG ou WEBP · máx 2MB</span>
                        </div>
                        <div class="form-group" style="margin:0;min-width:120px;">
                            <label class="form-label">Status</label>
                            <select name="status" id="emp-status" class="form-control">
                                <option value="ativo">✅ Ativa</option>
                                <option value="inativo">⏸ Inativa</option>
                            </select>
                        </div>
                    </div>

                    <div style="display:grid;grid-template-columns:1fr 1fr;gap:14px;">

                        <div class="form-group" style="grid-column:1/-1;">
                            <label class="form-label required">Razão Social</label>
                            <input type="text" name="razao_social" id="emp-razao-social" class="form-control" maxlength="200" required>
                        </div>

                        <div class="form-group">
                            <label class="form-label">Nome Fantasia</label>
                            <input type="text" name="nome_fantasia" id="emp-nome-fantasia" class="form-control" maxlength="200">
                        </div>

                        <div class="form-group">
                            <label class="form-label">CNPJ</label>
                            <div style="display:flex;gap:8px;">
                                <input type="text" name="cnpj" id="emp-cnpj" class="form-control" data-mascara="cnpj"
                                       placeholder="00.000.000/0000-00" maxlength="18" style="flex:1;" onblur="consultarCnpjEmp()">
                                <button type="button" class="btn btn--secondary btn--sm" onclick="consultarCnpjEmp()">
                                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="11" cy="11" r="8"/><path d="M21 21l-4.35-4.35"/></svg>
                                </button>
                            </div>
                        </div>

                        <div class="form-group">
                            <label class="form-label">Inscrição Estadual</label>
                            <input type="text" name="inscricao_estadual" id="emp-ie" class="form-control" maxlength="30">
                        </div>

                        <div class="form-group">
                            <label class="form-label">Inscrição Municipal</label>
                            <input type="text" name="inscricao_municipal" id="emp-im" class="form-control" maxlength="30">
                        </div>

                        <div class="form-group">
                            <label class="form-label">Código do Município (IBGE)</label>
                            <input type="text" name="codigo_municipio" id="emp-cod-mun" class="form-control" maxlength="10">
                        </div>

                        <div class="form-group" style="grid-column:1/-1;">
                            <label class="form-label">Link de Avaliação no Google</label>
                            <input type="url" name="link_avaliacao_google" id="emp-google" class="form-control"
                                   placeholder="https://g.page/r/...">
                            <span style="font-size:.72rem;color:#9ca3af;">Usado no WhatsApp automático após emissão de NF-e</span>
                        </div>

                    </div>
                </div>

                {{-- ── ABA: CONTATO E ENDEREÇO ── --}}
                <div id="emp-aba-contato" class="emp-aba-conteudo" style="display:none;">
                    <div style="display:grid;grid-template-columns:1fr 1fr;gap:14px;">

                        <div class="form-group">
                            <label class="form-label">Telefone</label>
                            <input type="text" name="telefone" id="emp-telefone" class="form-control" data-mascara="telefone" placeholder="(16) 3333-4444">
                        </div>
                        <div class="form-group">
                            <label class="form-label">WhatsApp</label>
                            <input type="text" name="whatsapp" id="emp-whatsapp" class="form-control" data-mascara="telefone" placeholder="(16) 99999-9999">
                        </div>
                        <div class="form-group">
                            <label class="form-label">E-mail</label>
                            <input type="email" name="email" id="emp-email" class="form-control">
                        </div>
                        <div class="form-group">
                            <label class="form-label">E-mail Fiscal (NF-e)</label>
                            <input type="email" name="email_fiscal" id="emp-email-fiscal" class="form-control">
                        </div>

                        <div class="form-group">
                            <label class="form-label">CEP</label>
                            <div style="display:flex;gap:8px;">
                                <input type="text" name="cep" id="emp-cep" class="form-control" data-mascara="cep"
                                       placeholder="00000-000" style="flex:1;" onblur="consultarCepEmp()">
                                <button type="button" class="btn btn--secondary btn--sm" onclick="consultarCepEmp()">
                                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="11" cy="11" r="8"/><path d="M21 21l-4.35-4.35"/></svg>
                                </button>
                            </div>
                        </div>
                        <div class="form-group"></div>

                        <div class="form-group" style="grid-column:1/-1;">
                            <label class="form-label">Rua / Logradouro</label>
                            <input type="text" name="rua" id="emp-rua" class="form-control" maxlength="200">
                        </div>
                        <div class="form-group">
                            <label class="form-label">Número</label>
                            <input type="text" name="numero" id="emp-numero" class="form-control" maxlength="10">
                        </div>
                        <div class="form-group">
                            <label class="form-label">Bairro</label>
                            <input type="text" name="bairro" id="emp-bairro" class="form-control" maxlength="100">
                        </div>
                        <div class="form-group">
                            <label class="form-label">Cidade</label>
                            <input type="text" name="cidade" id="emp-cidade" class="form-control" maxlength="100">
                        </div>
                        <div class="form-group">
                            <label class="form-label">Estado</label>
                            <select name="estado" id="emp-estado" class="form-control">
                                <option value="">Selecione...</option>
                                @foreach(['AC','AL','AP','AM','BA','CE','DF','ES','GO','MA','MT','MS','MG','PA','PB','PR','PE','PI','RJ','RN','RS','RO','RR','SC','SP','SE','TO'] as $uf)
                                    <option value="{{ $uf }}">{{ $uf }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="form-group">
                            <label class="form-label">Complemento</label>
                            <input type="text" name="complemento" id="emp-complemento" class="form-control" maxlength="100">
                        </div>
                    </div>
                </div>

                {{-- ── ABA: CONFIGURAÇÕES ── --}}
                <div id="emp-aba-config" class="emp-aba-conteudo" style="display:none;">

                    <p class="section-title">📧 Envios Automáticos por E-mail</p>

                    @foreach([
                        ['envio_email_abertura_os',    'Enviar e-mail ao abrir Ordem de Serviço',   'Cliente recebe confirmação da abertura da OS com PDF em anexo'],
                        ['envio_email_emissao_nfe',    'Enviar e-mail ao emitir NF-e (Produtos)',    'Cliente recebe a nota fiscal de produtos em PDF + XML'],
                        ['envio_email_emissao_nfse',   'Enviar e-mail ao emitir NFS-e (Serviços)',   'Cliente recebe a nota fiscal de serviços em PDF + XML'],
                        ['envio_email_emissao_boleto', 'Enviar e-mail ao emitir Boleto',             'Cliente recebe o boleto em PDF no e-mail'],
                    ] as [$name, $label, $desc])
                    <div class="switcher-row">
                        <div>
                            <label style="font-size:.83rem;font-weight:500;color:#374151;">{{ $label }}</label>
                            <small>{{ $desc }}</small>
                        </div>
                        <label class="toggle-sw">
                            <input type="checkbox" name="{{ $name }}" id="cfg-{{ $name }}" value="1">
                            <span class="slider"></span>
                        </label>
                    </div>
                    @endforeach

                    <p class="section-title">💬 Envios Automáticos por WhatsApp</p>

                    @foreach([
                        ['envio_whatsapp_orcamento',     'Enviar WhatsApp ao criar Orçamento',            'Cliente recebe link do orçamento para aprovação via assinatura digital'],
                        ['envio_whatsapp_veiculo_pronto','Enviar WhatsApp quando o Veículo Ficar Pronto', 'Cliente é notificado que o veículo está pronto para retirada'],
                        ['envio_whatsapp_nfe',           'Enviar WhatsApp ao emitir NF-e',                'Cliente recebe PDF da nota fiscal pelo WhatsApp'],
                    ] as [$name, $label, $desc])
                    <div class="switcher-row">
                        <div>
                            <label style="font-size:.83rem;font-weight:500;color:#374151;">{{ $label }}</label>
                            <small>{{ $desc }}</small>
                        </div>
                        <label class="toggle-sw">
                            <input type="checkbox" name="{{ $name }}" id="cfg-{{ $name }}" value="1">
                            <span class="slider"></span>
                        </label>
                    </div>
                    @endforeach

                    <p class="section-title">💳 Taxas de Operadoras de Cartão</p>

                    @foreach([
                        ['repasse_taxa_pdv', 'Repassar taxas de cartão no PDV',           'Acrescenta a taxa da operadora ao valor total da venda no balcão'],
                        ['repasse_taxa_os',  'Repassar taxas de cartão nas Ordens de Serviço', 'Acrescenta a taxa da operadora ao valor total das OS'],
                    ] as [$name, $label, $desc])
                    <div class="switcher-row">
                        <div>
                            <label style="font-size:.83rem;font-weight:500;color:#374151;">{{ $label }}</label>
                            <small>{{ $desc }}</small>
                        </div>
                        <label class="toggle-sw">
                            <input type="checkbox" name="{{ $name }}" id="cfg-{{ $name }}" value="1">
                            <span class="slider"></span>
                        </label>
                    </div>
                    @endforeach

                </div>

                {{-- ── ABA: CERTIFICADO DIGITAL ── --}}
                <div id="emp-aba-certificado" class="emp-aba-conteudo" style="display:none;">

                    {{-- Card: certificado atual --}}
                    <div id="cert-card-atual" style="display:none;background:#f0fdf4;border:1px solid #bbf7d0;border-radius:12px;padding:16px 20px;margin-bottom:20px;">
                        <div style="display:flex;align-items:flex-start;justify-content:space-between;gap:12px;">
                            <div style="display:flex;gap:12px;align-items:center;">
                                <div style="width:40px;height:40px;background:#16a34a;border-radius:10px;display:flex;align-items:center;justify-content:center;flex-shrink:0;">
                                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="#fff" stroke-width="2"><rect x="3" y="11" width="18" height="11" rx="2" ry="2"/><path d="M7 11V7a5 5 0 0110 0v4"/></svg>
                                </div>
                                <div>
                                    <div style="font-weight:600;font-size:.9rem;color:#166534;" id="cert-nome-display">—</div>
                                    <div style="font-size:.78rem;color:#15803d;margin-top:2px;">
                                        Tipo: <strong id="cert-tipo-display">—</strong> &nbsp;·&nbsp;
                                        Validade: <strong id="cert-validade-display">—</strong>
                                    </div>
                                </div>
                            </div>
                            <div id="cert-status-badge"></div>
                        </div>
                        <div style="margin-top:12px;padding-top:12px;border-top:1px solid #bbf7d0;display:flex;gap:8px;">
                            <button type="button" class="btn btn--secondary btn--sm" onclick="abrirFormCertificado()">
                                <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 15v4a2 2 0 01-2 2H5a2 2 0 01-2-2v-4"/><polyline points="17 8 12 3 7 8"/><line x1="12" y1="3" x2="12" y2="15"/></svg>
                                Substituir
                            </button>
                            <button type="button" class="btn btn--danger btn--sm" onclick="removerCertificado()">
                                <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="3 6 5 6 21 6"/><path d="M19 6l-1 14H6L5 6"/><path d="M10 11v6M14 11v6"/><path d="M9 6V4h6v2"/></svg>
                                Remover
                            </button>
                        </div>
                    </div>

                    {{-- Card: nenhum certificado --}}
                    <div id="cert-card-vazio" style="background:#fafafa;border:2px dashed #e5e7eb;border-radius:12px;padding:24px;text-align:center;margin-bottom:20px;">
                        <svg width="36" height="36" viewBox="0 0 24 24" fill="none" stroke="#d1d5db" stroke-width="1.5" style="margin:0 auto 10px;display:block;">
                            <rect x="3" y="11" width="18" height="11" rx="2" ry="2"/><path d="M7 11V7a5 5 0 0110 0v4"/>
                        </svg>
                        <p style="font-size:.85rem;color:#6b7280;margin-bottom:12px;">Nenhum certificado digital importado</p>
                        <button type="button" class="btn btn--primary btn--sm" onclick="abrirFormCertificado()">
                            Importar Certificado
                        </button>
                    </div>

                    {{-- Formulário de importação --}}
                    <div id="cert-form-importar" style="display:none;background:#fff;border:1px solid #e5e7eb;border-radius:12px;padding:20px;">
                        <p style="font-size:.82rem;font-weight:600;color:#374151;margin-bottom:16px;">Importar / Substituir Certificado Digital</p>

                        <div style="display:grid;grid-template-columns:1fr 1fr;gap:14px;">
                            <div class="form-group" style="grid-column:1/-1;">
                                <label class="form-label required">Modelo do Certificado</label>
                                <div style="display:flex;gap:10px;">
                                    <label style="display:flex;align-items:center;gap:6px;font-size:.84rem;cursor:pointer;padding:8px 14px;border:1px solid #e5e7eb;border-radius:8px;flex:1;transition:.15s;" id="cert-btn-a1">
                                        <input type="radio" name="cert_tipo_radio" value="A1" checked onchange="alternarTipoCert('A1')">
                                        <strong>A1</strong> — Arquivo .pfx / .p12
                                    </label>
                                    <label style="display:flex;align-items:center;gap:6px;font-size:.84rem;cursor:pointer;padding:8px 14px;border:1px solid #e5e7eb;border-radius:8px;flex:1;transition:.15s;" id="cert-btn-a3">
                                        <input type="radio" name="cert_tipo_radio" value="A3" onchange="alternarTipoCert('A3')">
                                        <strong>A3</strong> — Token / Smart Card
                                    </label>
                                </div>
                            </div>

                            <div class="form-group" id="cert-grupo-arquivo" style="grid-column:1/-1;">
                                <label class="form-label required">Arquivo do Certificado</label>
                                <input type="file" id="cert-arquivo" accept=".pfx,.p12" class="form-control" style="padding:8px;">
                                <span style="font-size:.72rem;color:#9ca3af;">Formato .pfx ou .p12 · máx 5MB</span>
                            </div>

                            <div id="cert-info-a3" style="display:none;grid-column:1/-1;background:rgba(59,130,246,.06);border:1px solid rgba(59,130,246,.15);border-radius:10px;padding:12px 16px;">
                                <p style="font-size:.82rem;color:#374151;font-weight:500;">ℹ️ Certificado A3 (Token / Smart Card)</p>
                                <p style="font-size:.78rem;color:#6b7280;margin-top:4px;">Para certificados A3, informe o PIN/senha do token. O arquivo permanece no dispositivo físico.</p>
                            </div>

                            <div class="form-group" style="grid-column:1/-1;">
                                <label class="form-label required">Senha do Certificado</label>
                                <div style="position:relative;">
                                    <input type="password" id="cert-senha" class="form-control" placeholder="Digite a senha do certificado" autocomplete="off">
                                    <button type="button" onclick="toggleSenhaCert(this)"
                                            style="position:absolute;right:10px;top:50%;transform:translateY(-50%);background:none;color:#9ca3af;padding:4px;">
                                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>
                                    </button>
                                </div>
                            </div>
                        </div>

                        <div style="display:flex;gap:8px;margin-top:4px;">
                            <button type="button" class="btn btn--primary btn--sm" onclick="importarCertificado()" id="cert-btn-importar">
                                <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="20 6 9 17 4 12"/></svg>
                                Importar
                            </button>
                            <button type="button" class="btn btn--secondary btn--sm" onclick="fecharFormCertificado()">Cancelar</button>
                        </div>
                    </div>

                    <div style="margin-top:16px;background:rgba(245,158,11,.06);border:1px solid rgba(245,158,11,.2);border-radius:10px;padding:12px 16px;">
                        <p style="font-size:.78rem;color:#92400e;">
                            ⚠️ O certificado digital é armazenado de forma segura e não é acessível via URL.
                            Usuários com perfil <strong>Administrador</strong> e <strong>Financeiro</strong> receberão uma notificação 30 dias antes do vencimento.
                        </p>
                    </div>

                </div>

                {{-- ── ABA: RODAPÉS DE E-MAIL ── --}}
                <div id="emp-aba-emails" class="emp-aba-conteudo" style="display:none;">

                    <div style="background:rgba(59,130,246,.06);border:1px solid rgba(59,130,246,.15);border-radius:10px;padding:14px 16px;margin-bottom:20px;">
                        <p style="font-size:.82rem;color:#374151;font-weight:500;">ℹ️ Mensagens de rodapé</p>
                        <p style="font-size:.78rem;color:#6b7280;margin-top:4px;">Estas mensagens aparecem no final de cada tipo de e-mail enviado automaticamente. Use para adicionar informações de contato, horário de atendimento, redes sociais etc.</p>
                    </div>

                    @foreach([
                        ['config_emailos_msgrodape',     'Rodapé do e-mail de abertura de OS',     'Ex: Horário de atendimento: Segunda a sexta das 8h às 18h...'],
                        ['config_emailnfe_msgrodape',    'Rodapé do e-mail de emissão de NF-e',    'Ex: Em caso de dúvidas sobre a nota fiscal, entre em contato...'],
                        ['config_emailnfse_msgrodape',   'Rodapé do e-mail de emissão de NFS-e',   'Ex: Agradecemos a preferência pela nossa empresa...'],
                        ['config_emailboleto_msgrodape', 'Rodapé do e-mail de emissão de Boleto',  'Ex: O pagamento pode ser realizado em qualquer banco...'],
                    ] as [$name, $label, $placeholder])
                    <div class="form-group" style="margin-bottom:16px;">
                        <label class="form-label">{{ $label }}</label>
                        <textarea name="{{ $name }}" id="emp-{{ $name }}" class="form-control" rows="3"
                                  placeholder="{{ $placeholder }}"></textarea>
                    </div>
                    @endforeach

                </div>

            </div>

            {{-- Footer --}}
            <div style="display:flex;align-items:center;justify-content:flex-end;gap:10px;padding:14px 24px;border-top:1px solid #e5e7eb;background:#fff;border-radius:0 0 16px 16px;">
                <button type="button" class="btn btn--secondary" onclick="fecharModalEmpresa()">Cancelar</button>
                <button type="submit" class="btn btn--primary">
                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><polyline points="20 6 9 17 4 12"/></svg>
                    Salvar Empresa
                </button>
            </div>
        </form>
    </div>
</div>

@pushOnce('scripts')
<script>
// ── Abas do modal ─────────────────────────────────────────────
function abrirAbaEmp(abaId) {
    document.querySelectorAll('.emp-aba').forEach(a => {
        a.style.borderBottomColor = 'transparent';
        a.style.color = '#6b7280';
        a.style.fontWeight = '400';
    });
    document.querySelectorAll('.emp-aba-conteudo').forEach(c => c.style.display = 'none');
    const btn = document.querySelector(`[data-emp-aba="${abaId}"]`);
    if (btn) { btn.style.borderBottomColor = '#e63946'; btn.style.color = '#e63946'; btn.style.fontWeight = '500'; }
    document.getElementById(abaId).style.display = 'block';
}

// ── Modal ─────────────────────────────────────────────────────
function abrirModalNovaEmpresa() {
    document.getElementById('modal-emp-titulo').textContent = 'Nova Empresa';
    document.getElementById('form-empresa').reset();
    document.getElementById('form-empresa').action = '{{ route("config.empresas.store") }}';
    document.getElementById('form-empresa-method').value = 'POST';
    document.getElementById('preview-logo').innerHTML = 'ERP';
    // Ativa toggles padrão (todos ativos por padrão)
    ['envio_email_abertura_os','envio_email_emissao_nfe','envio_email_emissao_nfse',
     'envio_email_emissao_boleto','envio_whatsapp_orcamento','envio_whatsapp_veiculo_pronto','envio_whatsapp_nfe'].forEach(n => {
        const el = document.getElementById('cfg-' + n);
        if (el) el.checked = true;
    });
    document.getElementById('modal-empresa').style.display = 'flex';
    abrirAbaEmp('emp-aba-dados');
}

function fecharModalEmpresa() {
    document.getElementById('modal-empresa').style.display = 'none';
}

async function editarEmpresa(id, abaInicial = 'emp-aba-dados') {
    document.getElementById('modal-emp-titulo').textContent = 'Editar Empresa';
    document.getElementById('form-empresa').action = `/configuracoes/empresas/${id}`;
    document.getElementById('form-empresa-method').value = 'PUT';
    document.getElementById('modal-empresa').style.display = 'flex';
    _certEmpresaId = id;
    abrirAbaEmp(abaInicial === 'config' ? 'emp-aba-config' : 'emp-aba-dados');

    // Busca dados via AJAX — usa a rota index mas filtra pelo id
    // Como não temos rota show, usamos os dados já na página
    const card = document.querySelector(`[data-emp-id="${id}"]`);
    // Dados estão no DOM — lemos via data attributes injetados
    await carregarDadosEmpresa(id);
}

async function carregarDadosEmpresa(id) {
    try {
        // Busca dados direto (necessita rota /configuracoes/empresas/{id}/dados)
        const res  = await fetch(`/configuracoes/empresas/${id}/dados`, { headers: { 'Accept': 'application/json' } });
        if (!res.ok) return;
        const json = await res.json();
        const e    = json.dados ?? {};

        document.getElementById('emp-status').value         = e.status           ?? 'ativo';
        document.getElementById('emp-razao-social').value   = e.razao_social      ?? '';
        document.getElementById('emp-nome-fantasia').value  = e.nome_fantasia     ?? '';
        document.getElementById('emp-cnpj').value           = e.cnpj              ?? '';
        document.getElementById('emp-ie').value             = e.inscricao_estadual?? '';
        document.getElementById('emp-im').value             = e.inscricao_municipal ?? '';
        document.getElementById('emp-cod-mun').value        = e.codigo_municipio  ?? '';
        document.getElementById('emp-google').value         = e.link_avaliacao_google ?? '';
        document.getElementById('emp-telefone').value       = e.telefone          ?? '';
        document.getElementById('emp-whatsapp').value       = e.whatsapp          ?? '';
        document.getElementById('emp-email').value          = e.email             ?? '';
        document.getElementById('emp-email-fiscal').value   = e.email_fiscal      ?? '';
        document.getElementById('emp-cep').value            = e.cep               ?? '';
        document.getElementById('emp-rua').value            = e.rua               ?? '';
        document.getElementById('emp-numero').value         = e.numero            ?? '';
        document.getElementById('emp-bairro').value         = e.bairro            ?? '';
        document.getElementById('emp-cidade').value         = e.cidade            ?? '';
        document.getElementById('emp-estado').value         = e.estado            ?? '';
        document.getElementById('emp-complemento').value    = e.complemento       ?? '';

        // Configurações
        const cfgs = ['envio_email_abertura_os','envio_email_emissao_nfe','envio_email_emissao_nfse',
                      'envio_email_emissao_boleto','envio_whatsapp_orcamento','envio_whatsapp_veiculo_pronto',
                      'envio_whatsapp_nfe','repasse_taxa_pdv','repasse_taxa_os'];
        cfgs.forEach(n => {
            const el = document.getElementById('cfg-' + n);
            if (el) el.checked = !!e[n];
        });

        // Rodapés
        ['config_emailos_msgrodape','config_emailnfe_msgrodape','config_emailnfse_msgrodape','config_emailboleto_msgrodape'].forEach(n => {
            const el = document.getElementById('emp-' + n);
            if (el) el.value = e[n] ?? '';
        });

        // Logo preview
        if (e.logo_url) {
            document.getElementById('preview-logo').innerHTML = `<img src="${e.logo_url}" style="width:100%;height:100%;object-fit:cover;">`;
        }

        // Certificado digital
        renderizarCertificado(e);
    } catch(err) {
        // silencioso
    }
}

// ── Preview logo ──────────────────────────────────────────────
function previewLogo(input) {
    if (!input.files[0]) return;
    const reader = new FileReader();
    reader.onload = e => {
        document.getElementById('preview-logo').innerHTML =
            `<img src="${e.target.result}" style="width:100%;height:100%;object-fit:cover;">`;
    };
    reader.readAsDataURL(input.files[0]);
}

// ── Consultas ─────────────────────────────────────────────────
async function consultarCnpjEmp() {
    const cnpj = document.getElementById('emp-cnpj').value.replace(/\D/g,'');
    if (cnpj.length !== 14) return;
    try {
        const res  = await fetch(`/configuracoes/empresas/consultar-cnpj?cnpj=${cnpj}`, { headers: { 'Accept': 'application/json' } });
        const json = await res.json();
        if (json.dados) {
            const d = json.dados;
            document.getElementById('emp-razao-social').value  = d.razao_social  || '';
            document.getElementById('emp-nome-fantasia').value = d.nome_fantasia || '';
            document.getElementById('emp-email').value         = d.email         || '';
            document.getElementById('emp-telefone').value      = d.telefone      || '';
            document.getElementById('emp-cep').value           = d.cep           || '';
            document.getElementById('emp-rua').value           = d.rua           || '';
            document.getElementById('emp-numero').value        = d.numero        || '';
            document.getElementById('emp-bairro').value        = d.bairro        || '';
            document.getElementById('emp-cidade').value        = d.cidade        || '';
            document.getElementById('emp-estado').value        = d.estado        || '';
            document.getElementById('emp-cod-mun').value       = d.codigo_municipio || '';
        }
    } catch(e) {}
}

async function consultarCepEmp() {
    const cep = document.getElementById('emp-cep').value.replace(/\D/g,'');
    if (cep.length !== 8) return;
    try {
        const res  = await fetch(`/configuracoes/empresas/consultar-cep?cep=${cep}`, { headers: { 'Accept': 'application/json' } });
        const json = await res.json();
        if (json.dados) {
            const d = json.dados;
            document.getElementById('emp-rua').value           = d.rua           || '';
            document.getElementById('emp-bairro').value        = d.bairro        || '';
            document.getElementById('emp-cidade').value        = d.cidade        || '';
            document.getElementById('emp-estado').value        = d.estado        || '';
            document.getElementById('emp-cod-mun').value       = d.codigo_municipio || '';
        }
    } catch(e) {}
}

// ── Definir empresa padrão ────────────────────────────────────
async function definirPadrao(id, nome) {
    const { isConfirmed } = await Swal.fire({
        icon: 'question',
        title: 'Definir como empresa padrão?',
        text: `"${nome}" será a empresa selecionada por padrão em todas as vendas e operações.`,
        showCancelButton: true,
        confirmButtonText: 'Sim, definir',
        cancelButtonText: 'Cancelar',
        confirmButtonColor: '#e63946',
    });
    if (!isConfirmed) return;

    const { ok, data } = await ajax(`/configuracoes/empresas/${id}/padrao`, { method: 'POST' });
    if (ok) { alerta('success', data.mensagem); setTimeout(() => location.reload(), 1200); }
    else    { alerta('error',   data.mensagem); }
}

// ── Certificado Digital ───────────────────────────────────────
let _certEmpresaId = null;

function renderizarCertificado(e) {
    const temCert = !!e.certificado_digital_tem;
    document.getElementById('cert-card-atual').style.display = temCert ? 'block' : 'none';
    document.getElementById('cert-card-vazio').style.display = temCert ? 'none'  : 'block';
    document.getElementById('cert-form-importar').style.display = 'none';

    if (temCert) {
        document.getElementById('cert-nome-display').textContent    = e.certificado_digital_nome    || '—';
        document.getElementById('cert-tipo-display').textContent    = e.certificado_digital_tipo    || '—';
        document.getElementById('cert-validade-display').textContent = e.certificado_digital_validade || '—';

        // Badge de status
        const badge = document.getElementById('cert-status-badge');
        const raw   = e.certificado_digital_validade_raw;
        if (raw) {
            const hoje    = new Date(); hoje.setHours(0,0,0,0);
            const valDate = new Date(raw + 'T00:00:00');
            const diff    = Math.ceil((valDate - hoje) / 86400000);
            if (diff < 0) {
                badge.innerHTML = `<span style="background:#fee2e2;color:#b91c1c;font-size:.72rem;font-weight:700;padding:3px 10px;border-radius:20px;">VENCIDO</span>`;
            } else if (diff <= 30) {
                badge.innerHTML = `<span style="background:#fef3c7;color:#92400e;font-size:.72rem;font-weight:700;padding:3px 10px;border-radius:20px;">Vence em ${diff}d</span>`;
            } else {
                badge.innerHTML = `<span style="background:#dcfce7;color:#166534;font-size:.72rem;font-weight:700;padding:3px 10px;border-radius:20px;">Válido</span>`;
            }
        }
    }
}

function abrirFormCertificado() {
    document.getElementById('cert-form-importar').style.display = 'block';
    document.getElementById('cert-card-vazio').style.display    = 'none';
    alternarTipoCert('A1');
    document.getElementById('cert-arquivo').value = '';
    document.getElementById('cert-senha').value   = '';
    document.querySelector('input[name="cert_tipo_radio"][value="A1"]').checked = true;
}

function fecharFormCertificado() {
    document.getElementById('cert-form-importar').style.display = 'none';
    const temCert = document.getElementById('cert-card-atual').style.display !== 'none';
    document.getElementById('cert-card-vazio').style.display = temCert ? 'none' : 'block';
}

function alternarTipoCert(tipo) {
    const isA1 = tipo === 'A1';
    document.getElementById('cert-grupo-arquivo').style.display = isA1 ? 'block' : 'none';
    document.getElementById('cert-info-a3').style.display       = isA1 ? 'none'  : 'block';
    const btnA1 = document.getElementById('cert-btn-a1');
    const btnA3 = document.getElementById('cert-btn-a3');
    btnA1.style.borderColor = isA1 ? '#e63946' : '#e5e7eb';
    btnA1.style.background  = isA1 ? 'rgba(230,57,70,.05)' : '';
    btnA3.style.borderColor = !isA1 ? '#e63946' : '#e5e7eb';
    btnA3.style.background  = !isA1 ? 'rgba(230,57,70,.05)' : '';
}

async function importarCertificado() {
    const tipo  = document.querySelector('input[name="cert_tipo_radio"]:checked')?.value;
    const senha = document.getElementById('cert-senha').value.trim();
    const id    = _certEmpresaId;

    if (!tipo)  return alerta('error', 'Selecione o modelo do certificado.');
    if (!senha) return alerta('error', 'Informe a senha do certificado.');

    const formData = new FormData();
    formData.append('certificado_tipo',  tipo);
    formData.append('certificado_senha', senha);

    if (tipo === 'A1') {
        const arquivo = document.getElementById('cert-arquivo').files[0];
        if (!arquivo) return alerta('error', 'Selecione o arquivo do certificado.');
        formData.append('certificado_arquivo', arquivo);
    }

    const btn = document.getElementById('cert-btn-importar');
    btn.disabled    = true;
    btn.textContent = 'Importando...';

    try {
        const res  = await fetch(`/configuracoes/empresas/${id}/certificado`, {
            method:  'POST',
            headers: { 'X-CSRF-TOKEN': '{{ csrf_token() }}', 'Accept': 'application/json' },
            body:    formData,
        });
        const data = await res.json();
        if (res.ok) {
            alerta('success', data.mensagem);
            // Recarrega dados da aba
            const resp = await fetch(`/configuracoes/empresas/${id}/dados`, { headers: { 'Accept': 'application/json' } });
            const json = await resp.json();
            renderizarCertificado(json.dados ?? {});
            document.getElementById('cert-form-importar').style.display = 'none';
        } else {
            alerta('error', data.mensagem || 'Erro ao importar certificado.');
        }
    } catch { alerta('error', 'Erro de conexão.'); }
    finally {
        btn.disabled    = false;
        btn.textContent = 'Importar';
    }
}

async function removerCertificado() {
    const id = _certEmpresaId;
    const { isConfirmed } = await Swal.fire({
        icon: 'warning',
        title: 'Remover certificado?',
        text: 'O arquivo do certificado digital será removido permanentemente.',
        showCancelButton:   true,
        confirmButtonText:  'Sim, remover',
        cancelButtonText:   'Cancelar',
        confirmButtonColor: '#e63946',
    });
    if (!isConfirmed) return;

    const { ok, data } = await ajax(`/configuracoes/empresas/${id}/certificado`, { method: 'DELETE' });
    if (ok) {
        alerta('success', data.mensagem);
        renderizarCertificado({});
    } else {
        alerta('error', data.mensagem);
    }
}

function toggleSenhaCert(btn) {
    const input = document.getElementById('cert-senha');
    input.type = input.type === 'password' ? 'text' : 'password';
}

// ── Submit ─────────────────────────────────────────────────────
document.getElementById('form-empresa')?.addEventListener('submit', async function(e) {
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
            alerta('success', data.mensagem ?? 'Empresa salva com sucesso!');
            fecharModalEmpresa();
            setTimeout(() => location.reload(), 1500);
        } else {
            const erros = data.erros ?? data.errors ?? {};
            alerta('error', Object.values(erros).flat().join('\n') || data.mensagem || 'Erro ao salvar.');
        }
    } catch { alerta('error', 'Erro de conexão.'); }
});
</script>
@endPushOnce

@endsection
