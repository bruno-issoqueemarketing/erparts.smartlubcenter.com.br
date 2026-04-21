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
            <img src="{{ asset('images/logotipo.png') }}" alt="ERParts" class="sidebar-brand__logo">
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

        <a href="{{ route('vendas.index') }}" class="nav-item {{ $ativo('vendas') }}">
            @include('components.sidebar.icon', ['icon' => 'trending-up'])
            <span>Vendas</span>
        </a>

        @if($user->temAcesso('orcamento'))
        <div class="nav-group {{ str_starts_with($routeName, 'orcamentos') ? 'nav-group--open' : '' }}">
            <button class="nav-item nav-item--parent {{ str_starts_with($routeName, 'orcamentos') ? 'nav-item--active' : '' }}"
                    data-submenu="sub-orcamentos">
                @include('components.sidebar.icon', ['icon' => 'file-text'])
                <span>Orçamentos</span>
                <svg class="nav-chevron" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <path d="M6 9l6 6 6-6"/>
                </svg>
            </button>
            <div class="nav-submenu" id="sub-orcamentos">
                <a href="{{ route('orcamentos.index') }}"          class="nav-subitem {{ $ativo('orcamentos.index') }}">Lista de Orçamentos</a>
                <a href="{{ route('orcamentos.cotacao-online') }}" class="nav-subitem {{ $ativo('orcamentos.cotacao-online') }}">
                    <svg width="11" height="11" viewBox="0 0 24 24" fill="#25d366" style="vertical-align:-1px;margin-right:2px;"><path d="M17.472 14.382c-.297-.149-1.758-.867-2.03-.967-.273-.099-.471-.148-.67.15-.197.297-.767.966-.94 1.164-.173.199-.347.223-.644.075-.297-.15-1.255-.463-2.39-1.475-.883-.788-1.48-1.761-1.653-2.059-.173-.297-.018-.458.13-.606.134-.133.298-.347.446-.52.149-.174.198-.298.298-.497.099-.198.05-.371-.025-.52-.075-.149-.669-1.612-.916-2.207-.242-.579-.487-.5-.669-.51-.173-.008-.371-.01-.57-.01-.198 0-.52.074-.792.372-.272.297-1.04 1.016-1.04 2.479 0 1.462 1.065 2.875 1.213 3.074.149.198 2.096 3.2 5.077 4.487.709.306 1.262.489 1.694.625.712.227 1.36.195 1.871.118.571-.085 1.758-.719 2.006-1.413.248-.694.248-1.289.173-1.413-.074-.124-.272-.198-.57-.347m-5.421 7.403h-.004a9.87 9.87 0 01-5.031-1.378l-.361-.214-3.741.982.998-3.648-.235-.374a9.86 9.86 0 01-1.51-5.26c.001-5.45 4.436-9.884 9.888-9.884 2.64 0 5.122 1.03 6.988 2.898a9.825 9.825 0 012.893 6.994c-.003 5.45-4.437 9.884-9.885 9.884m8.413-18.297A11.815 11.815 0 0012.05 0C5.495 0 .16 5.335.157 11.892c0 2.096.547 4.142 1.588 5.945L.057 24l6.305-1.654a11.882 11.882 0 005.683 1.448h.005c6.554 0 11.89-5.335 11.893-11.893a11.821 11.821 0 00-3.48-8.413z"/></svg>
                    Cotação Online
                </a>
            </div>
        </div>
        @endif

        @if($user->temAcesso('agendamento'))
        <a href="{{ route('agendamentos.index') }}" class="nav-item {{ $ativo('agendamentos') }}">
            @include('components.sidebar.icon', ['icon' => 'calendar'])
            <span>Agendamentos</span>
        </a>
        @endif

        <a href="{{ route('almoxarifado.index') }}" class="nav-item {{ $ativo('almoxarifado') }}">
            @include('components.sidebar.icon', ['icon' => 'package'])
            <span>Almoxarifado</span>
        </a>

        @if($user->temAcesso('produto'))
        <a href="{{ route('movimentacoes.index') }}" class="nav-item {{ $ativo('movimentacoes') }}">
            @include('components.sidebar.icon', ['icon' => 'arrow-left-right'])
            <span>Movimentações</span>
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
                <a href="{{ route('config.fiscal') }}"     class="nav-subitem {{ $ativo('config.fiscal') }}">Configuração Fiscal</a>
                <a href="{{ route('config.woocommerce') }}" class="nav-subitem {{ $ativo('config.woocommerce') }}">WooCommerce</a>
                <a href="{{ route('config.backups') }}"    class="nav-subitem">Backups</a>
                <a href="{{ route('config.logs') }}"       class="nav-subitem {{ $ativo('config.logs') }}">Log de Usuários</a>
            </div>
        </div>
        @endif

    </nav>

    {{-- Versão --}}
    <div class="sidebar-footer">
        <span class="sidebar-footer__version">ERParts v{{ config('app.version') }}</span>
    </div>

</aside>

{{-- Overlay para mobile --}}
<div class="sidebar-overlay" id="sidebar-overlay"></div>
