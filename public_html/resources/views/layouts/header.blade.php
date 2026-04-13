{{-- resources/views/layouts/header.blade.php --}}
@php
    $user    = auth()->user();
    $empresa = $user->empresaAtiva;
    $empresas = $user->empresas()->where('status', 'ativo')->get();
@endphp

<header class="erp-header" id="erp-header">

    {{-- Esquerda: toggle sidebar + logo --}}
    <div class="header-left">
        <button class="header-menu-btn" id="sidebar-toggle" aria-label="Menu">
            <span></span><span></span><span></span>
        </button>

        <a href="{{ route('dashboard') }}" class="header-logo">
            <svg width="22" height="22" viewBox="0 0 36 36" fill="none">
                <rect width="36" height="36" rx="10" fill="#e63946"/>
                <path d="M8 10h12a6 6 0 010 12H8V10z" fill="white" opacity=".9"/>
                <path d="M14 22h10a4 4 0 010 8H14v-8z" fill="white" opacity=".6"/>
            </svg>
            <span class="header-logo__text">ERParts</span>
        </a>
    </div>

    {{-- Centro: ações rápidas --}}
    <div class="header-actions">

        {{-- Botão VENDER --}}
        <div class="header-dropdown" id="dropdown-vender">
            <button class="btn-header btn-header--primary" data-dropdown="dropdown-vender">
                <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2">
                    <path d="M12 5v14M5 12h14"/>
                </svg>
                Vender
                <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <path d="M6 9l6 6 6-6"/>
                </svg>
            </button>
            <div class="header-dropdown__menu">
                <a href="{{ route('os.index') }}" class="header-dropdown__item">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M14.7 6.3a1 1 0 000 1.4l1.6 1.6a1 1 0 001.4 0l3.77-3.77a6 6 0 01-7.94 7.94l-6.91 6.91a2.12 2.12 0 01-3-3l6.91-6.91a6 6 0 017.94-7.94l-3.76 3.76z"/></svg>
                    <div>
                        <span>Ordem de Serviço</span>
                        <small>Abrir nova OS</small>
                    </div>
                </a>
                <a href="{{ route('pdv.index') }}" class="header-dropdown__item">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M6 2L3 6v14a2 2 0 002 2h14a2 2 0 002-2V6l-3-4z"/><line x1="3" y1="6" x2="21" y2="6"/><path d="M16 10a4 4 0 01-8 0"/></svg>
                    <div>
                        <span>Venda Balcão / PDV</span>
                        <small>Venda rápida no caixa</small>
                    </div>
                </a>
                <a href="{{ route('orcamentos.index') }}" class="header-dropdown__item">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M14 2H6a2 2 0 00-2 2v16a2 2 0 002 2h12a2 2 0 002-2V8z"/><polyline points="14 2 14 8 20 8"/><line x1="16" y1="13" x2="8" y2="13"/><line x1="16" y1="17" x2="8" y2="17"/><polyline points="10 9 9 9 8 9"/></svg>
                    <div>
                        <span>Orçamento</span>
                        <small>Criar novo orçamento</small>
                    </div>
                </a>
            </div>
        </div>

        {{-- Botão CADASTRAR --}}
        <div class="header-dropdown" id="dropdown-cadastrar">
            <button class="btn-header" data-dropdown="dropdown-cadastrar">
                Cadastrar
                <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <path d="M6 9l6 6 6-6"/>
                </svg>
            </button>
            <div class="header-dropdown__menu">
                <button class="header-dropdown__item" data-modal="modal-novo-cliente">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M20 21v-2a4 4 0 00-4-4H8a4 4 0 00-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>
                    <div><span>Cliente</span></div>
                </button>
                <button class="header-dropdown__item" data-modal="modal-novo-fornecedor">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><rect x="1" y="3" width="15" height="13"/><polygon points="16 8 20 8 23 11 23 16 16 16 16 8"/><circle cx="5.5" cy="18.5" r="2.5"/><circle cx="18.5" cy="18.5" r="2.5"/></svg>
                    <div><span>Fornecedor</span></div>
                </button>
                <button class="header-dropdown__item" data-modal="modal-novo-produto">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><line x1="16.5" y1="9.4" x2="7.5" y2="4.21"/><path d="M21 16V8a2 2 0 00-1-1.73l-7-4a2 2 0 00-2 0l-7 4A2 2 0 002 8v8a2 2 0 001 1.73l7 4a2 2 0 002 0l7-4A2 2 0 0021 16z"/><polyline points="3.27 6.96 12 12.01 20.73 6.96"/><line x1="12" y1="22.08" x2="12" y2="12"/></svg>
                    <div><span>Produto</span></div>
                </button>
            </div>
        </div>

        {{-- Busca rápida de produtos --}}
        <div class="header-search" id="header-search">
            <button class="btn-header btn-header--icon" id="search-toggle" aria-label="Buscar produto">
                <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <circle cx="11" cy="11" r="8"/><path d="M21 21l-4.35-4.35"/>
                </svg>
            </button>
            <div class="header-search__panel" id="search-panel">
                <div class="header-search__input-wrap">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <circle cx="11" cy="11" r="8"/><path d="M21 21l-4.35-4.35"/>
                    </svg>
                    <input type="text" id="search-produto-input" placeholder="Buscar por nome, código, EAN..." autocomplete="off">
                    <kbd>ESC</kbd>
                </div>
                <div class="header-search__results" id="search-results">
                    <div class="search-empty">Digite para buscar produtos</div>
                </div>
            </div>
        </div>

    </div>

    {{-- Direita: empresa, notificações, perfil --}}
    <div class="header-right">

        {{-- Seletor de empresa --}}
        @if($empresas->count() > 1)
        <div class="header-dropdown" id="dropdown-empresa">
            <button class="btn-header btn-empresa" data-dropdown="dropdown-empresa">
                <span class="btn-empresa__dot"></span>
                <span class="btn-empresa__nome">{{ Str::limit($empresa?->nome_fantasia ?? 'Empresa', 18) }}</span>
                <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <path d="M6 9l6 6 6-6"/>
                </svg>
            </button>
            <div class="header-dropdown__menu header-dropdown__menu--right">
                <div class="header-dropdown__label">Trocar empresa</div>
                @foreach($empresas as $emp)
                <button class="header-dropdown__item header-dropdown__item--empresa {{ $emp->id === $empresa?->id ? 'header-dropdown__item--active' : '' }}"
                        data-empresa-id="{{ $emp->id }}"
                        onclick="trocarEmpresa({{ $emp->id }})">
                    <div class="empresa-avatar">{{ strtoupper(substr($emp->nome_fantasia ?? $emp->razao_social, 0, 2)) }}</div>
                    <div>
                        <span>{{ $emp->nome_fantasia ?? $emp->razao_social }}</span>
                        <small>{{ $emp->cnpj ?? 'Sem CNPJ' }}</small>
                    </div>
                    @if($emp->id === $empresa?->id)
                    <svg class="check-icon" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5">
                        <polyline points="20 6 9 17 4 12"/>
                    </svg>
                    @endif
                </button>
                @endforeach
            </div>
        </div>
        @endif

        {{-- Sino de notificações --}}
        <div class="header-notif" id="header-notif">
            <button class="btn-header btn-header--icon btn-notif" id="notif-toggle" aria-label="Notificações">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
                    <path d="M18 8A6 6 0 006 8c0 7-3 9-3 9h18s-3-2-3-9M13.73 21a2 2 0 01-3.46 0"/>
                </svg>
                <span class="notif-badge" id="notif-badge" style="display:none">0</span>
            </button>

            <div class="notif-panel" id="notif-panel">
                <div class="notif-panel__header">
                    <span>Notificações</span>
                    <button class="notif-todas-lidas" id="notif-todas-lidas">Marcar todas como lidas</button>
                </div>
                <div class="notif-panel__list" id="notif-list">
                    <div class="notif-empty">Nenhuma notificação</div>
                </div>
                <div class="notif-panel__footer">
                    <button id="notif-ver-lidas" class="notif-ver-lidas">Ver lidas</button>
                </div>
            </div>
        </div>

        {{-- Perfil do usuário --}}
        <div class="header-dropdown" id="dropdown-perfil">
            <button class="btn-perfil" data-dropdown="dropdown-perfil" aria-label="Perfil">
                @if($user->foto)
                    <img src="{{ asset($user->foto) }}" alt="{{ $user->nome_completo }}" class="btn-perfil__foto">
                @else
                    <span class="btn-perfil__inicial">{{ $user->inicial_nome }}</span>
                @endif
            </button>
            <div class="header-dropdown__menu header-dropdown__menu--right">
                <div class="header-dropdown__user-info">
                    <strong>{{ $user->nome_completo }}</strong>
                    <small>{{ $user->email }}</small>
                    <span class="user-permissao">{{ $user->permissao?->nome ?? 'Sem perfil' }}</span>
                </div>
                <div class="header-dropdown__divider"></div>
                <a href="{{ route('perfil') }}" class="header-dropdown__item">
                    <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M20 21v-2a4 4 0 00-4-4H8a4 4 0 00-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>
                    Meu Perfil
                </a>
                <div class="header-dropdown__divider"></div>
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit" class="header-dropdown__item header-dropdown__item--danger">
                        <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M9 21H5a2 2 0 01-2-2V5a2 2 0 012-2h4M16 17l5-5-5-5M21 12H9"/></svg>
                        Sair
                    </button>
                </form>
            </div>
        </div>

    </div>
</header>
