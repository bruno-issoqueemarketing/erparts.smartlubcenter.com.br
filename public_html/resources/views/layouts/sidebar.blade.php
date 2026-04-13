{{-- resources/views/layouts/sidebar.blade.php --}}
@php
    $user       = auth()->user();
    $empresa    = $user->empresaAtiva;
    $routeName  = request()->route()?->getName() ?? '';
    $segmento   = explode('.', $routeName)[0] ?? '';

    // Helper: verifica se o item de menu está ativo
    $ativo = fn(string $slug) => str_starts_with($routeName, $slug) ? 'nav-item--active' : '';
@endphp

<aside class="erp-sidebar" id="erp-sidebar">

    {{-- Logo + nome --}}
    <div class="sidebar-brand">
        <a href="{{ route('dashboard') }}" class="sidebar-brand__link">
            <div class="sidebar-brand__mark">
                <svg width="28" height="28" viewBox="0 0 36 36" fill="none">
                    <rect width="36" height="36" rx="10" fill="#e63946"/>
                    <path d="M8 10h12a6 6 0 010 12H8V10z" fill="white" opacity=".9"/>
                    <path d="M14 22h10a4 4 0 010 8H14v-8z" fill="white" opacity=".6"/>
                    <circle cx="27" cy="12" r="3" fill="white" opacity=".4"/>
                </svg>
            </div>
            <span class="sidebar-brand__name">ERParts</span>
        </a>
        <button class="sidebar-toggle" id="sidebar-close" aria-label="Fechar menu">
            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                <path d="M18 6L6 18M6 6l12 12"/>
            </svg>
        </button>
    </div>

    {{-- Empresa ativa --}}
    <div class="sidebar-empresa">
        <div class="sidebar-empresa__logo">
            @if($empresa?->logoUrl)
                <img src="{{ asset($empresa->logoUrl) }}" alt="{{ $empresa->nome_fantasia }}">
            @else
                <span>{{ strtoupper(substr($empresa?->nome_fantasia ?? 'E', 0, 2)) }}</span>
            @endif
        </div>
        <div class="sidebar-empresa__info">
            <span class="sidebar-empresa__nome">{{ $empresa?->nome_fantasia ?? $empresa?->razao_social ?? '—' }}</span>
            <span class="sidebar-empresa__cnpj">{{ $empresa?->cnpj ?? 'Sem CNPJ' }}</span>
        </div>
    </div>

    {{-- Nav principal --}}
    <nav class="sidebar-nav" id="sidebar-nav">

        {{-- Dashboard --}}
        @if($user->temAcesso('dashboard'))
        <a href="{{ route('dashboard') }}" class="nav-item {{ $ativo('dashboard') }}">
            @include('components.sidebar.icon', ['icon' => 'grid'])
            <span>Dashboard</span>
        </a>
        @endif

        {{-- Frente de Caixa --}}
        @if($user->temAcesso('caixa_erp'))
        <a href="{{ route('caixa.index') }}" class="nav-item {{ $ativo('caixa') }}">
            @include('components.sidebar.icon', ['icon' => 'cash-register'])
            <span>Frente de Caixa</span>
        </a>
        @endif

        {{-- ─── Operacional ─── --}}
        <div class="nav-group-label">Operacional</div>

        @if($user->temAcesso('ordem_servico'))
        <a href="{{ route('os.index') }}" class="nav-item {{ $ativo('os') }}">
            @include('components.sidebar.icon', ['icon' => 'wrench'])
            <span>Ordens de Serviço</span>
        </a>
        @endif
        

        @if($user->temAcesso('pdv'))
        <a href="{{ route('pdv.index') }}" class="nav-item {{ $ativo('pdv') }}">
            @include('components.sidebar.icon', ['icon' => 'shopping-cart'])
            <span>PDV / Balcão</span>
        </a>
        @endif

        @if($user->temAcesso('orcamento'))
        <a href="{{ route('orcamentos.index') }}" class="nav-item {{ $ativo('orcamentos') }}">
            @include('components.sidebar.icon', ['icon' => 'file-text'])
            <span>Orçamentos</span>
        </a>
        @endif

        @if($user->temAcesso('agendamento'))
        <a href="{{ route('agendamentos.index') }}" class="nav-item {{ $ativo('agendamentos') }}">
            @include('components.sidebar.icon', ['icon' => 'calendar'])
            <span>Agendamentos</span>
        </a>
        @endif

        {{-- ─── Cadastros ─── --}}
        <div class="nav-group-label">Cadastros</div>

        @if($user->temAcesso('cliente'))
        <a href="{{ route('clientes.index') }}" class="nav-item {{ $ativo('clientes') }}">
            @include('components.sidebar.icon', ['icon' => 'users'])
            <span>Clientes</span>
        </a>
        @endif

        @if($user->temAcesso('veiculo'))
        <a href="{{ route('veiculos.index') }}" class="nav-item {{ $ativo('veiculos') }}">
            @include('components.sidebar.icon', ['icon' => 'car'])
            <span>Veículos</span>
        </a>
        @endif

        @if($user->temAcesso('produto'))
        {{-- Produto com submenu --}}
        <div class="nav-group {{ str_starts_with($routeName, 'produtos') || str_starts_with($routeName, 'garantias') ? 'nav-group--open' : '' }}">
            <button class="nav-item nav-item--parent {{ str_starts_with($routeName, 'produtos') || str_starts_with($routeName, 'garantias') ? 'nav-item--active' : '' }}"
                    data-submenu="sub-produtos">
                @include('components.sidebar.icon', ['icon' => 'box'])
                <span>Produtos</span>
                <svg class="nav-chevron" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <path d="M6 9l6 6 6-6"/>
                </svg>
            </button>
            <div class="nav-submenu" id="sub-produtos">
                <a href="{{ route('produtos.index') }}"            class="nav-subitem {{ $ativo('produtos.index') }}">Lista de Produtos</a>
                <a href="{{ route('produtos.marcas.index') }}"     class="nav-subitem {{ $ativo('produtos.marcas') }}">Marcas</a>
                <a href="{{ route('produtos.categorias.index') }}" class="nav-subitem {{ $ativo('produtos.categorias') }}">Categorias</a>
                <a href="{{ route('produtos.tabelas-preco.index') }}" class="nav-subitem {{ $ativo('produtos.tabelas-preco') }}">Tabelas de Preço</a>
                <a href="{{ route('produtos.embalagens.index') }}" class="nav-subitem {{ $ativo('produtos.embalagens') }}">Embalagens</a>
                <a href="{{ route('garantias.index') }}"           class="nav-subitem {{ $ativo('garantias') }}">Garantias</a>
                <a href="{{ route('produtos.importar.index') }}"   class="nav-subitem {{ $ativo('produtos.importar') }}">Importar Produtos</a>
                <a href="{{ route('produtos.exportar.index') }}"   class="nav-subitem {{ $ativo('produtos.exportar') }}">Exportar Produtos</a>
            </div>
        </div>
        @endif

        @if($user->temAcesso('servico'))
        <a href="{{ route('servicos.index') }}" class="nav-item {{ $ativo('servicos') }}">
            @include('components.sidebar.icon', ['icon' => 'tool'])
            <span>Serviços</span>
        </a>
        @endif

        @if($user->temAcesso('fornecedor'))
        <a href="{{ route('fornecedores.index') }}" class="nav-item {{ $ativo('fornecedores') }}">
            @include('components.sidebar.icon', ['icon' => 'truck'])
            <span>Fornecedores</span>
        </a>
        @endif

        @if($user->temAcesso('tecnico'))
        <a href="{{ route('tecnicos.index') }}" class="nav-item {{ $ativo('tecnicos') }}">
            @include('components.sidebar.icon', ['icon' => 'user-check'])
            <span>Técnicos</span>
        </a>
        @endif

        {{-- ─── Financeiro ─── --}}
        @if($user->temAcesso('financeiro'))
        <div class="nav-group-label">Financeiro</div>

        <div class="nav-group {{ str_starts_with($routeName, 'financeiro') ? 'nav-group--open' : '' }}">
            <button class="nav-item nav-item--parent {{ str_starts_with($routeName, 'financeiro') ? 'nav-item--active' : '' }}"
                    data-submenu="sub-financeiro">
                @include('components.sidebar.icon', ['icon' => 'dollar'])
                <span>Financeiro</span>
                <svg class="nav-chevron" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <path d="M6 9l6 6 6-6"/>
                </svg>
            </button>
            <div class="nav-submenu" id="sub-financeiro">
                <a href="{{ route('financeiro.receber') }}"       class="nav-subitem {{ $ativo('financeiro.receber') }}">Contas a Receber</a>
                <a href="{{ route('financeiro.pagar') }}"         class="nav-subitem {{ $ativo('financeiro.pagar') }}">Contas a Pagar</a>
                <a href="{{ route('plano-contas.index') }}"       class="nav-subitem {{ $ativo('plano-contas') }}">Plano de Contas</a>
                <a href="{{ route('operadoras-cartao.index') }}"  class="nav-subitem {{ $ativo('operadoras-cartao') }}">Operadoras de Cartão</a>
                <a href="{{ route('contas-bancarias.index') }}"  class="nav-subitem {{ $ativo('contas-bancarias') }}">Contas Bancárias</a>
                <a href="{{ route('config.smtp') }}"              class="nav-subitem" style="display:none">Boletos</a>
            </div>
        </div>
        @endif

        @if($user->temAcesso('compras'))
        <div class="nav-group {{ str_starts_with($routeName, 'compras') ? 'nav-group--open' : '' }}">
            <button class="nav-item nav-item--parent {{ str_starts_with($routeName, 'compras') ? 'nav-item--active' : '' }}"
                    data-submenu="sub-compras">
                @include('components.sidebar.icon', ['icon' => 'package'])
                <span>Compras</span>
                <svg class="nav-chevron" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <path d="M6 9l6 6 6-6"/>
                </svg>
            </button>
            <div class="nav-submenu" id="sub-compras">
                <a href="{{ route('compras.index') }}"            class="nav-subitem {{ $ativo('compras.index') }}">Lista de Compras</a>
                <a href="{{ route('compras.encomendas.index') }}" class="nav-subitem {{ $ativo('compras.encomendas') }}">Encomendas</a>
                <a href="{{ route('compras.radar') }}"            class="nav-subitem {{ $ativo('compras.radar') }}">Radar de XML</a>
                <a href="{{ route('compras.xml-manual') }}"       class="nav-subitem {{ $ativo('compras.xml-manual') }}">XML Manual</a>
            </div>
        </div>
        @endif

        {{-- ─── Fiscal ─── --}}
        @if($user->temAcesso('fiscal'))
        <div class="nav-group-label">Fiscal</div>

        <div class="nav-group {{ str_starts_with($routeName, 'fiscal') ? 'nav-group--open' : '' }}">
            <button class="nav-item nav-item--parent {{ str_starts_with($routeName, 'fiscal') ? 'nav-item--active' : '' }}"
                    data-submenu="sub-fiscal">
                @include('components.sidebar.icon', ['icon' => 'file-invoice'])
                <span>Fiscal</span>
                <svg class="nav-chevron" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <path d="M6 9l6 6 6-6"/>
                </svg>
            </button>
            <div class="nav-submenu" id="sub-fiscal">
                <a href="{{ route('fiscal.nomenclaturas.index') }}"
                   class="nav-subitem {{ $routeName === 'fiscal.nomenclaturas.index' ? 'nav-subitem--active' : '' }}">
                   Nomenclaturas (NCM)
                </a>
                <a href="#" class="nav-subitem">NF-e (Produtos)</a>
                <a href="#" class="nav-subitem">NFS-e (Serviços)</a>
                <a href="#" class="nav-subitem">Carta de Correção</a>
                <a href="#" class="nav-subitem">Devoluções</a>
            </div>
        </div>
        @endif

        {{-- ─── Análise ─── --}}
        @if($user->temAcesso('relatorios') || $user->temAcesso('marketing'))
        <div class="nav-group-label">Análise</div>
        @endif

        @if($user->temAcesso('relatorios'))
        <div class="nav-group {{ str_starts_with($routeName, 'relatorios') ? 'nav-group--open' : '' }}">
            <button class="nav-item nav-item--parent {{ str_starts_with($routeName, 'relatorios') ? 'nav-item--active' : '' }}"
                    data-submenu="sub-relatorios">
                @include('components.sidebar.icon', ['icon' => 'bar-chart'])
                <span>Relatórios</span>
                <svg class="nav-chevron" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <path d="M6 9l6 6 6-6"/>
                </svg>
            </button>
            <div class="nav-submenu" id="sub-relatorios">
                <a href="{{ route('relatorios.clientes') }}"      class="nav-subitem">Clientes</a>
                <a href="{{ route('relatorios.produtos') }}"      class="nav-subitem">Produtos</a>
                <a href="{{ route('relatorios.financeiro') }}"    class="nav-subitem">Financeiro</a>
                <a href="{{ route('relatorios.lucratividade') }}" class="nav-subitem">Lucratividade</a>
                <a href="{{ route('relatorios.fiscal') }}"        class="nav-subitem">Fiscal</a>
            </div>
        </div>
        @endif

        @if($user->temAcesso('marketing'))
        <div class="nav-group {{ str_starts_with($routeName, 'marketing') ? 'nav-group--open' : '' }}">
            <button class="nav-item nav-item--parent {{ str_starts_with($routeName, 'marketing') ? 'nav-item--active' : '' }}"
                    data-submenu="sub-marketing">
                @include('components.sidebar.icon', ['icon' => 'megaphone'])
                <span>Marketing</span>
                <svg class="nav-chevron" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <path d="M6 9l6 6 6-6"/>
                </svg>
            </button>
            <div class="nav-submenu" id="sub-marketing">
                <a href="{{ route('marketing.aniversariantes') }}" class="nav-subitem">Aniversariantes</a>
                <a href="{{ route('marketing.mulheres') }}"        class="nav-subitem">Dia das Mulheres</a>
            </div>
        </div>
        @endif

        {{-- ─── Configurações ─── --}}
        @if($user->temAcesso('configuracao_erp'))
        <div class="nav-group-label">Sistema</div>

        <div class="nav-group {{ str_starts_with($routeName, 'config') ? 'nav-group--open' : '' }}">
            <button class="nav-item nav-item--parent {{ str_starts_with($routeName, 'config') ? 'nav-item--active' : '' }}"
                    data-submenu="sub-config">
                @include('components.sidebar.icon', ['icon' => 'settings'])
                <span>Configurações</span>
                <svg class="nav-chevron" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <path d="M6 9l6 6 6-6"/>
                </svg>
            </button>
            <div class="nav-submenu" id="sub-config">
                <a href="{{ route('config.empresas') }}"   class="nav-subitem">Empresas</a>
                <a href="{{ route('config.usuarios') }}"   class="nav-subitem">Usuários</a>
                <a href="{{ route('config.permissoes') }}" class="nav-subitem">Permissões</a>
                <a href="{{ route('config.whatsapp') }}"   class="nav-subitem">WhatsApp</a>
                <a href="{{ route('config.smtp') }}"       class="nav-subitem">E-mail SMTP</a>
                <a href="{{ route('config.woocommerce') }}" class="nav-subitem {{ $ativo('config.woocommerce') }}">WooCommerce</a>
                <a href="{{ route('config.backups') }}"    class="nav-subitem">Backups</a>
                <a href="{{ route('config.logs') }}"       class="nav-subitem {{ $ativo('config.logs') }}">Log de Usuários</a>
            </div>
        </div>
        @endif

    </nav>

    {{-- Versão --}}
    <div class="sidebar-footer">
        <span class="sidebar-footer__version">ERParts v1.0</span>
    </div>

</aside>

{{-- Overlay para mobile --}}
<div class="sidebar-overlay" id="sidebar-overlay"></div>
