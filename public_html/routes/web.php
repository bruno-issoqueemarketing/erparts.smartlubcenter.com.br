<?php

use Illuminate\Support\Facades\Route;

// Controllers — Auth
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\LogoutController;
use App\Http\Controllers\Auth\TrocarEmpresaController;
use App\Http\Controllers\Auth\PasswordResetLinkController;
use App\Http\Controllers\Auth\NewPasswordController;

// Controllers — Módulos
use App\Http\Controllers\Dashboard\DashboardController;
use App\Http\Controllers\Cliente\ClienteController;
use App\Http\Controllers\Fornecedor\FornecedorController;
use App\Http\Controllers\Veiculo\VeiculoController;
use App\Http\Controllers\Produto\ProdutoController;
use App\Http\Controllers\Produto\MarcaController;
use App\Http\Controllers\Produto\CategoriaController;
use App\Http\Controllers\Produto\TabelaPrecoController;
use App\Http\Controllers\Produto\EmbalagemController;
use App\Http\Controllers\Produto\ProdutoImportacaoController;
use App\Http\Controllers\Produto\ProdutoExportacaoController;
use App\Http\Controllers\Servico\ServicoController;
use App\Http\Controllers\OrdemServico\OrdemServicoController;
use App\Http\Controllers\Almoxarifado\AlmoxarifadoController;
use App\Http\Controllers\Estoque\MovimentacoesController;
use App\Http\Controllers\Pdv\PdvController;
use App\Http\Controllers\Orcamento\OrcamentoController;
use App\Http\Controllers\Orcamento\CotacaoOnlineController;
use App\Http\Controllers\Agendamento\AgendamentoController;
use App\Http\Controllers\Tecnico\TecnicoController;
use App\Http\Controllers\Financeiro\ContasPagarController;
use App\Http\Controllers\Financeiro\ContasReceberController;
use App\Http\Controllers\Financeiro\PlanoContaController;
use App\Http\Controllers\Financeiro\OperadoraCartaoController;
use App\Http\Controllers\Financeiro\ContasBancariasController;
use App\Http\Controllers\Compras\ComprasController;
use App\Http\Controllers\Compras\EncomendaController;
use App\Http\Controllers\Vendas\VendasController;
use App\Http\Controllers\Fiscal\NomenclaturaController;
use App\Http\Controllers\Garantia\GarantiaController;
use App\Http\Controllers\Relatorios\RelatoriosController;
use App\Http\Controllers\Marketing\MarketingController;
use App\Http\Controllers\Configuracoes\EmpresaController;
use App\Http\Controllers\Configuracoes\WoocommerceConfigController;
use App\Http\Controllers\Configuracoes\UsuarioController;
use App\Http\Controllers\Configuracoes\PermissaoController;
use App\Http\Controllers\Configuracoes\WhatsAppConfigController;
use App\Http\Controllers\Configuracoes\SmtpController;
use App\Http\Controllers\Configuracoes\FiscalController;
use App\Http\Controllers\Configuracoes\BackupController;
use App\Http\Controllers\Configuracoes\LogUsuariosController;
use App\Http\Controllers\NotificacaoController;
use App\Http\Controllers\CaixaErpController;
use App\Http\Controllers\FrenteCaixa\FrenteCaixaController;
use App\Http\Controllers\PushSubscriptionController;

// =============================================================================
// Rotas PÚBLICAS (sem autenticação)
// =============================================================================

Route::get('/login',  [LoginController::class, 'index'])->name('login');
Route::post('/login', [LoginController::class, 'store'])
     ->middleware('throttle-login')
     ->name('login.store');

Route::post('/logout', LogoutController::class)
     ->name('logout')
     ->middleware('auth');

// Esqueci minha senha
Route::get('/esqueci-minha-senha',   [PasswordResetLinkController::class, 'create'])->name('password.request');
Route::post('/esqueci-minha-senha',  [PasswordResetLinkController::class, 'store'])->name('password.email');
Route::get('/redefinir-senha/{token}',  [NewPasswordController::class, 'create'])->name('password.reset');
Route::post('/redefinir-senha',         [NewPasswordController::class, 'store'])->name('password.store');

Route::get('/os/assinar/{token}',  [OrdemServicoController::class, 'paginaAssinatura'])->name('os.assinar');
Route::post('/os/assinar/{token}', [OrdemServicoController::class, 'receberAssinatura'])->name('os.assinar.store');

Route::get('/orcamento/aprovar/{token}',  [OrcamentoController::class, 'paginaAprovacao'])->name('orcamento.aprovar');
Route::post('/orcamento/aprovar/{token}', [OrcamentoController::class, 'receberAprovacao'])->name('orcamento.aprovar.store');

// =============================================================================
// Rotas AUTENTICADAS
// =============================================================================

Route::middleware(['auth'])->group(function () {

    Route::post('/empresa/trocar', TrocarEmpresaController::class)->name('empresa.trocar');

    Route::get('/',                        DashboardController::class)->name('dashboard');
    Route::get('/dashboard/estoque-baixo', [DashboardController::class, 'estoqueBaixo'])->name('dashboard.estoque-baixo');
    Route::get('/dashboard/sem-estoque',   [DashboardController::class, 'semEstoque'])->name('dashboard.sem-estoque');
    Route::get('/dashboard/contas-pagar',  [DashboardController::class, 'contasPagar'])->name('dashboard.contas-pagar');
    Route::get('/dashboard/vendas',        [DashboardController::class, 'vendas'])->name('dashboard.vendas');

    // Notificações
    Route::prefix('notificacoes')->name('notificacoes.')->group(function () {
        Route::get('/',                    [NotificacaoController::class, 'index'])->name('index');
        Route::get('/contagem',            [NotificacaoController::class, 'contagem'])->name('contagem');
        Route::patch('/{notificacao}/lida',[NotificacaoController::class, 'marcarLida'])->name('lida');
        Route::post('/todas-lidas',        [NotificacaoController::class, 'marcarTodasLidas'])->name('todas-lidas');
    });

    // Frente de Caixa
    Route::middleware('permissao:caixa_erp')->prefix('caixa')->name('caixa.')->group(function () {
    Route::get('/',                    [FrenteCaixaController::class, 'index'])->name('index');
    Route::post('/baixa',              [FrenteCaixaController::class, 'darBaixa'])->name('baixa');
    Route::post('/baixa-parcial',      [FrenteCaixaController::class, 'baixaParcial'])->name('baixa-parcial');
    Route::get('/detalhes',            [FrenteCaixaController::class, 'detalhesFinanceiro'])->name('detalhes');
    Route::get('/recibo',              [FrenteCaixaController::class, 'recibo'])->name('recibo');
    Route::get('/resumo',              [FrenteCaixaController::class, 'resumoCaixa'])->name('resumo');
    Route::post('/cobrar-whatsapp',    [FrenteCaixaController::class, 'cobrarWhatsapp'])->name('cobrar-whatsapp');
    Route::post('/cancelar',           [FrenteCaixaController::class, 'cancelar'])->name('cancelar');
    Route::post('/devolver-tecnico',   [FrenteCaixaController::class, 'devolverAoTecnico'])->name('devolver-tecnico');
});

    // ── Clientes ──────────────────────────────────────────────────────────────
    Route::middleware('permissao:cliente')->prefix('clientes')->name('clientes.')->group(function () {
        Route::get('/',                        [ClienteController::class, 'index'])->name('index');
        Route::post('/',                       [ClienteController::class, 'store'])->name('store');
        Route::get('/buscar',                  [ClienteController::class, 'buscar'])->name('buscar');
        Route::get('/consultar-cnpj',          [ClienteController::class, 'consultarCnpj'])->name('cnpj');
        Route::get('/consultar-cep',           [ClienteController::class, 'consultarCep'])->name('cep');
        Route::get('/{cliente}',               [ClienteController::class, 'show'])->name('show');
        Route::put('/{cliente}',               [ClienteController::class, 'update'])->name('update');
        Route::delete('/{cliente}',            [ClienteController::class, 'destroy'])->name('destroy');
        Route::get('/{cliente}/negociacoes',          [ClienteController::class, 'negociacoes'])->name('negociacoes');
        Route::get('/{cliente}/negociacoes/detalhe',  [ClienteController::class, 'detalhesNegociacao'])->name('negociacoes.detalhe');
        Route::get('/{cliente}/cashback',             [ClienteController::class, 'cashback'])->name('cashback');
        Route::get('/{cliente}/extrato',              [ClienteController::class, 'extrato'])->name('extrato');
        Route::get('/{cliente}/agendamentos',         [ClienteController::class, 'agendamentos'])->name('agendamentos');
        Route::post('/{cliente}/vale-credito',        [ClienteController::class, 'lancaValeCredito'])->name('vale-credito');
    });

    // ── Fornecedores ──────────────────────────────────────────────────────────
    Route::middleware('permissao:fornecedor')->prefix('fornecedores')->name('fornecedores.')->group(function () {
        Route::get('/',                [FornecedorController::class, 'index'])->name('index');
        Route::post('/',               [FornecedorController::class, 'store'])->name('store');
        Route::get('/buscar',          [FornecedorController::class, 'buscar'])->name('buscar');
        Route::get('/consultar-cnpj',  [FornecedorController::class, 'consultarCnpj'])->name('cnpj');
        Route::get('/consultar-cep',   [FornecedorController::class, 'consultarCep'])->name('cep');
        Route::get('/{fornecedor}',    [FornecedorController::class, 'show'])->name('show');
        Route::put('/{fornecedor}',    [FornecedorController::class, 'update'])->name('update');
        Route::delete('/{fornecedor}', [FornecedorController::class, 'destroy'])->name('destroy');
        Route::get('/{fornecedor}/negociacoes', [FornecedorController::class, 'negociacoes'])->name('negociacoes');
    });

    // ── Veículos ──────────────────────────────────────────────────────────────
    Route::middleware('permissao:veiculo')->prefix('veiculos')->name('veiculos.')->group(function () {
        Route::get('/',                    [VeiculoController::class, 'index'])->name('index');
        Route::post('/',                   [VeiculoController::class, 'store'])->name('store');
        Route::get('/por-cliente',         [VeiculoController::class, 'porCliente'])->name('por-cliente');
        Route::put('/{veiculo}',           [VeiculoController::class, 'update'])->name('update');
        Route::delete('/{veiculo}',        [VeiculoController::class, 'destroy'])->name('destroy');
        Route::get('/{veiculo}/historico', [VeiculoController::class, 'historico'])->name('historico');
    });

    // ── Produtos ──────────────────────────────────────────────────────────────
    Route::middleware('permissao:produto')->prefix('produtos')->name('produtos.')->group(function () {

        // Rotas fixas — SEMPRE antes de /{produto}
        Route::get('/',        [ProdutoController::class, 'index'])->name('index');
        Route::post('/',       [ProdutoController::class, 'store'])->name('store');
        Route::get('/buscar',    [ProdutoController::class, 'buscar'])->name('buscar');
        Route::get('/consultar', [ProdutoController::class, 'consultar'])->name('consultar');

        // Auxiliares — prefixos fixos, ANTES de /{produto}
        Route::prefix('marcas')->name('marcas.')->group(function () {
            Route::get('/',          [MarcaController::class, 'index'])->name('index');
            Route::post('/',         [MarcaController::class, 'store'])->name('store');
            Route::get('/buscar',    [MarcaController::class, 'buscar'])->name('buscar');
            Route::put('/{marca}',   [MarcaController::class, 'update'])->name('update');
            Route::delete('/{marca}',[MarcaController::class, 'destroy'])->name('destroy');
        });

        Route::prefix('categorias')->name('categorias.')->group(function () {
            Route::get('/',                                   [CategoriaController::class, 'index'])->name('index');
            Route::post('/',                                  [CategoriaController::class, 'store'])->name('store');
            Route::put('/subcategorias/{subcategoria}',       [CategoriaController::class, 'updateSubcategoria'])->name('subcategoria.update');
            Route::delete('/subcategorias/{subcategoria}',    [CategoriaController::class, 'destroySubcategoria'])->name('subcategoria.destroy');
            Route::put('/{categoria}',                        [CategoriaController::class, 'update'])->name('update');
            Route::delete('/{categoria}',                     [CategoriaController::class, 'destroy'])->name('destroy');
            Route::post('/{categoria}/subcategorias',         [CategoriaController::class, 'storeSubcategoria'])->name('subcategoria.store');
        });

        Route::prefix('tabelas-preco')->name('tabelas-preco.')->group(function () {
            Route::get('/',                [TabelaPrecoController::class, 'index'])->name('index');
            Route::post('/',               [TabelaPrecoController::class, 'store'])->name('store');
            Route::put('/{tabelaPreco}',   [TabelaPrecoController::class, 'update'])->name('update');
            Route::delete('/{tabelaPreco}',[TabelaPrecoController::class, 'destroy'])->name('destroy');
        });

        Route::prefix('embalagens')->name('embalagens.')->group(function () {
            Route::get('/',               [EmbalagemController::class, 'index'])->name('index');
            Route::post('/',              [EmbalagemController::class, 'store'])->name('store');
            Route::put('/{embalagem}',    [EmbalagemController::class, 'update'])->name('update');
            Route::delete('/{embalagem}', [EmbalagemController::class, 'destroy'])->name('destroy');
        });

        // Importação
        Route::prefix('importar')->name('importar.')->group(function () {
            Route::get('/',        [ProdutoImportacaoController::class, 'index'])->name('index');
            Route::get('/modelo',  [ProdutoImportacaoController::class, 'downloadModelo'])->name('modelo');
            Route::post('/preview',[ProdutoImportacaoController::class, 'preview'])->name('preview');
            Route::post('/',       [ProdutoImportacaoController::class, 'importar'])->name('store');
        });

        // Exportação
        Route::prefix('exportar')->name('exportar.')->group(function () {
            Route::get('/',        [ProdutoExportacaoController::class, 'index'])->name('index');
            Route::get('/excel',   [ProdutoExportacaoController::class, 'excel'])->name('excel');
            Route::get('/pdf',     [ProdutoExportacaoController::class, 'pdf'])->name('pdf');
            Route::get('/contar',  [ProdutoExportacaoController::class, 'contar'])->name('contar');
        });

        // Exclusão individual de imagem — ANTES de /{produto}
        Route::delete('/imagem/{imagemId}',         [ProdutoController::class, 'destroyImagem'])->name('imagem.destroy');

        // Rotas com {produto} — SEMPRE por último
        Route::get('/{produto}/dados-modal',            [ProdutoController::class, 'dadosModal'])->name('dados-modal');
        Route::get('/{produto}/movimentacoes',          [ProdutoController::class, 'movimentacoes'])->name('movimentacoes');
        Route::get('/{produto}/movimentacao-detalhe',   [ProdutoController::class, 'movimentacaoDetalhe'])->name('movimentacao-detalhe');
        Route::get('/{produto}',                        [ProdutoController::class, 'show'])->name('show');
        Route::put('/{produto}',                        [ProdutoController::class, 'update'])->name('update');
        Route::delete('/{produto}',                     [ProdutoController::class, 'destroy'])->name('destroy');
        Route::post('/{produto}/duplicar',              [ProdutoController::class, 'duplicar'])->name('duplicar');
        Route::post('/{produto}/whatsapp',              [ProdutoController::class, 'enviarWhatsapp'])->name('whatsapp');
        Route::post('/{produto}/copiar-aplicacoes',     [ProdutoController::class, 'copiarAplicacoes'])->name('copiar-aplicacoes');
    });

    // ── Garantias ─────────────────────────────────────────────────────────────
    Route::middleware('permissao:produto')->prefix('garantias')->name('garantias.')->group(function () {
        Route::get('/',                      [GarantiaController::class, 'index'])->name('index');
        Route::get('/criar',                 [GarantiaController::class, 'create'])->name('create');
        Route::post('/',                     [GarantiaController::class, 'store'])->name('store');
        Route::get('/buscar-origem',         [GarantiaController::class, 'buscarOrigem'])->name('buscar-origem');
        Route::delete('/imagem/{imagem}',    [GarantiaController::class, 'excluirImagem'])->name('imagem.destroy');
        Route::get('/{garantia}',            [GarantiaController::class, 'show'])->name('show');
        Route::post('/{garantia}/status',    [GarantiaController::class, 'alterarStatus'])->name('status');
        Route::post('/{garantia}/resolver',  [GarantiaController::class, 'resolver'])->name('resolver');
        Route::post('/{garantia}/imagem',    [GarantiaController::class, 'uploadImagem'])->name('imagem.upload');
    });

    // ── Serviços ──────────────────────────────────────────────────────────────
    Route::middleware('permissao:servico')->prefix('servicos')->name('servicos.')->group(function () {
        Route::get('/',                    [ServicoController::class, 'index'])->name('index');
        Route::post('/',                   [ServicoController::class, 'store'])->name('store');
        Route::get('/buscar',              [ServicoController::class, 'buscar'])->name('buscar');
        Route::put('/{servico}',           [ServicoController::class, 'update'])->name('update');
        Route::delete('/{servico}',        [ServicoController::class, 'destroy'])->name('destroy');
        Route::post('/{servico}/duplicar', [ServicoController::class, 'duplicar'])->name('duplicar');
        Route::get('/{servico}',           [ServicoController::class, 'show'])->name('show');

    });

    // ── Ordens de Serviço ─────────────────────────────────────────────────────
    Route::middleware('permissao:ordem_servico')->prefix('ordens-servico')->name('os.')->group(function () {
        Route::get('/',                                [OrdemServicoController::class, 'index'])->name('index');
        Route::post('/',                               [OrdemServicoController::class, 'store'])->name('store');
        Route::get('/{ordemServico}',                  [OrdemServicoController::class, 'show'])->name('show');
        Route::put('/{ordemServico}',                  [OrdemServicoController::class, 'update'])->name('update');
        Route::post('/{ordemServico}/status',          [OrdemServicoController::class, 'alterarStatus'])->name('status');
        Route::post('/{ordemServico}/finalizar',       [OrdemServicoController::class, 'finalizar'])->name('finalizar');
        Route::post('/{ordemServico}/veiculo-pronto',  [OrdemServicoController::class, 'veiculoPronto'])->name('veiculo-pronto');
        Route::post('/{ordemServico}/enviar-caixa',    [OrdemServicoController::class, 'enviarCaixa'])->name('enviar-caixa');
    });

    // ── Movimentações de Estoque ──────────────────────────────────────────
    Route::middleware('permissao:produto')->prefix('movimentacoes')->name('movimentacoes.')->group(function () {
        Route::get('/',  [MovimentacoesController::class, 'index'])->name('index');
        Route::post('/', [MovimentacoesController::class, 'store'])->name('store');
    });

    // ── Almoxarifado  ─────────────────────────────────────────────────────
    Route::prefix('almoxarifado')->name('almoxarifado.')->group(function () {
    Route::get('/',                          [AlmoxarifadoController::class, 'index'])->name('index');
    Route::get('/{requisicao}/romaneio',     [AlmoxarifadoController::class, 'romaneio'])->name('romaneio');
    Route::get('/{requisicao}/dados',        [AlmoxarifadoController::class, 'dados'])->name('dados');
    Route::post('/{requisicao}/entregar',    [AlmoxarifadoController::class, 'marcarEntregue'])->name('entregar');
    Route::post('/{requisicao}/devolver',    [AlmoxarifadoController::class, 'devolver'])->name('devolver');
    Route::post('/{requisicao}/mensagem',    [AlmoxarifadoController::class, 'enviarMensagem'])->name('mensagem');
});

    // ── Vendas ────────────────────────────────────────────────────────────────
    Route::prefix('vendas')->name('vendas.')->group(function () {
        Route::get('/',                 [VendasController::class, 'index'])->name('index');
        Route::get('/detalhes',         [VendasController::class, 'detalhes'])->name('detalhes');
        Route::get('/exportar-excel',   [VendasController::class, 'exportarExcel'])->name('exportar-excel');
        Route::get('/exportar-pdf',     [VendasController::class, 'exportarPdf'])->name('exportar-pdf');
        Route::post('/enviar-email',    [VendasController::class, 'enviarEmail'])->name('enviar-email');
        Route::post('/enviar-whatsapp', [VendasController::class, 'enviarWhatsapp'])->name('enviar-whatsapp');
    });

    // ── PDV ───────────────────────────────────────────────────────────────────
    Route::middleware('permissao:pdv')->prefix('pdv')->name('pdv.')->group(function () {
        Route::get('/',                   [PdvController::class, 'index'])->name('index');
        Route::post('/',                  [PdvController::class, 'store'])->name('store');
        Route::get('/buscar-produto',     [PdvController::class, 'buscarProduto'])->name('buscar-produto');
        Route::get('/buscar-ean',         [PdvController::class, 'buscarPorEan'])->name('buscar-ean');
        Route::get('/cashback',           [PdvController::class, 'saldoCashback'])->name('cashback');
        Route::get('/taxas-operadora',    [PdvController::class, 'taxasOperadora'])->name('taxas');
});

    // Romaneio (público com token)
Route::get('/pdv/romaneio/{token}', [PdvController::class, 'romaneio'])->name('pdv.romaneio');

    // ── Orçamentos ────────────────────────────────────────────────────────────
    Route::middleware('permissao:orcamento')->prefix('orcamentos')->name('orcamentos.')->group(function () {
        Route::get('/',                             [OrcamentoController::class, 'index'])->name('index');
        Route::post('/',                            [OrcamentoController::class, 'store'])->name('store');
        // ── Cotação Online ────────────────────────────────────────────────────
        Route::get('/cotacao-online',               [CotacaoOnlineController::class, 'index'])->name('cotacao-online');
        Route::get('/cotacao-online/produtos',      [CotacaoOnlineController::class, 'buscarProdutos'])->name('cotacao-online.produtos');
        Route::post('/cotacao-online/enviar',       [CotacaoOnlineController::class, 'enviar'])->name('cotacao-online.enviar');
        // ── Orçamento individual ──────────────────────────────────────────────
        Route::get('/{orcamento}',                  [OrcamentoController::class, 'show'])->name('show');
        Route::put('/{orcamento}',                  [OrcamentoController::class, 'update'])->name('update');
        Route::delete('/{orcamento}',               [OrcamentoController::class, 'destroy'])->name('destroy');
        Route::post('/{orcamento}/converter-em-os', [OrcamentoController::class, 'converterEmOs'])->name('converter');
        Route::post('/{orcamento}/cancelar',        [OrcamentoController::class, 'cancelar'])->name('cancelar');
        Route::post('/{orcamento}/reenviar-whatsapp',[OrcamentoController::class, 'reenviarWhatsApp'])->name('reenviar-wpp');
    });

    // ── Agendamentos ──────────────────────────────────────────────────────────
    Route::middleware('permissao:agendamento')
    ->prefix('agendamentos')->name('agendamentos.')->group(function () {
        Route::get('/',                                 [AgendamentoController::class, 'index'])->name('index');
        Route::post('/',                                [AgendamentoController::class, 'store'])->name('store');
        Route::get('/{agendamento}',                    [AgendamentoController::class, 'show'])->name('show');
        Route::put('/{agendamento}',                    [AgendamentoController::class, 'update'])->name('update');
        Route::post('/{agendamento}/concluir',          [AgendamentoController::class, 'concluir'])->name('concluir');
        Route::post('/{agendamento}/cancelar',          [AgendamentoController::class, 'cancelar'])->name('cancelar');
        Route::post('/{agendamento}/lembrete-cliente',  [AgendamentoController::class, 'lembreteCliente'])->name('lembrete-cliente');
        Route::post('/{agendamento}/lembrete-tecnico',  [AgendamentoController::class, 'lembreteTecnico'])->name('lembrete-tecnico');
});

    // ── Técnicos ──────────────────────────────────────────────────────────────
    Route::middleware('permissao:tecnico')->prefix('tecnicos')->name('tecnicos.')->group(function () {
        Route::get('/',                   [TecnicoController::class, 'index'])->name('index');
        Route::post('/',                  [TecnicoController::class, 'store'])->name('store');
        Route::get('/buscar',             [TecnicoController::class, 'buscar'])->name('buscar');
        Route::put('/{tecnico}',          [TecnicoController::class, 'update'])->name('update');
        Route::patch('/{tecnico}/status', [TecnicoController::class, 'toggleStatus'])->name('toggle-status');
        Route::delete('/{tecnico}',       [TecnicoController::class, 'destroy'])->name('destroy');
        Route::get('/{tecnico}/dados',     [TecnicoController::class, 'dados'])->name('dados');

    });

    // ── Financeiro ────────────────────────────────────────────────────────────
    Route::middleware('permissao:financeiro')->prefix('financeiro')->name('financeiro.')->group(function () {
        Route::get('/pagar',                         [ContasPagarController::class,  'index'])->name('pagar');
        Route::post('/pagar',                        [ContasPagarController::class,  'store'])->name('pagar.store');
        Route::post('/pagar/{financeiro}/baixa',     [ContasPagarController::class,  'darBaixa'])->name('pagar.baixa');
        Route::post('/pagar/{financeiro}/desfazer', [ContasPagarController::class,  'desfazerBaixa'])->name('pagar.desfazer');
        Route::get('/pagar/{financeiro}/nota',      [ContasPagarController::class,  'verNota'])->name('pagar.nota');
        Route::get('/receber',                       [ContasReceberController::class,'index'])->name('receber');
        Route::post('/receber/{financeiro}/baixa',    [ContasReceberController::class, 'darBaixa'])->name('receber.baixa');
        Route::post('/receber/{financeiro}/desfazer',[ContasReceberController::class, 'desfazerBaixa'])->name('receber.desfazer');
        Route::post('/receber/{financeiro}/lembrete',[ContasReceberController::class, 'enviarLembrete'])->name('receber.lembrete');
        Route::get('/receber/{financeiro}/origem',   [ContasReceberController::class, 'verOrigem'])->name('receber.origem');
        Route::get('/receber/{financeiro}/nota',     [ContasReceberController::class, 'verNota'])->name('receber.nota');
        Route::get('/receber/{financeiro}/nota/xml', [ContasReceberController::class, 'downloadXml'])->name('receber.nota.xml');
    });

    // Contas Bancárias
    Route::middleware('permissao:financeiro')->prefix('contas-bancarias')->name('contas-bancarias.')->group(function () {
        Route::get('/',                       [ContasBancariasController::class, 'index'])->name('index');
        Route::post('/',                      [ContasBancariasController::class, 'store'])->name('store');
        Route::get('/buscar',                 [ContasBancariasController::class, 'buscar'])->name('buscar');
        Route::get('/{id}',                   [ContasBancariasController::class, 'show'])->name('show');
        Route::put('/{id}',                   [ContasBancariasController::class, 'update'])->name('update');
        Route::delete('/{id}',                [ContasBancariasController::class, 'destroy'])->name('destroy');
        Route::patch('/{id}/toggle',          [ContasBancariasController::class, 'toggleAtivo'])->name('toggle');
    });

    // Operadoras de Cartão
    Route::middleware('permissao:financeiro')->prefix('operadoras-cartao')->name('operadoras-cartao.')->group(function () {
        Route::get('/',                             [OperadoraCartaoController::class, 'index'])->name('index');
        Route::post('/',                            [OperadoraCartaoController::class, 'store'])->name('store');
        Route::get('/{operadora}',                  [OperadoraCartaoController::class, 'show'])->name('show');
        Route::put('/{operadora}',                  [OperadoraCartaoController::class, 'update'])->name('update');
        Route::delete('/{operadora}',               [OperadoraCartaoController::class, 'destroy'])->name('destroy');
        Route::patch('/{operadora}/toggle',         [OperadoraCartaoController::class, 'toggleAtivo'])->name('toggle');
    });

    // Plano de Contas
    Route::prefix('plano-contas')->name('plano-contas.')->group(function () {
        Route::get('/',              [PlanoContaController::class, 'index'])->name('index');
        Route::post('/',             [PlanoContaController::class, 'store'])->name('store');
        Route::get('/buscar',        [PlanoContaController::class, 'buscar'])->name('buscar');
        Route::get('/listar',        [PlanoContaController::class, 'listar'])->name('listar');
        Route::get('/{planoConta}',  [PlanoContaController::class, 'show'])->name('show');
        Route::put('/{planoConta}',  [PlanoContaController::class, 'update'])->name('update');
        Route::delete('/{planoConta}',[PlanoContaController::class, 'destroy'])->name('destroy');
        Route::patch('/{planoConta}/toggle',[PlanoContaController::class, 'toggleAtivo'])->name('toggle');
    });

    // ── Fiscal ───────────────────────────────────────────────────────────────
    Route::middleware('permissao:fiscal')->prefix('fiscal')->name('fiscal.')->group(function () {
        Route::prefix('nomenclaturas')->name('nomenclaturas.')->group(function () {
            Route::get('/',                          [NomenclaturaController::class, 'index'])->name('index');
            Route::post('/',                         [NomenclaturaController::class, 'store'])->name('store');
            Route::get('/buscar',                    [NomenclaturaController::class, 'buscar'])->name('buscar');
            Route::put('/{nomenclatura}',            [NomenclaturaController::class, 'update'])->name('update');
            Route::delete('/{nomenclatura}',         [NomenclaturaController::class, 'destroy'])->name('destroy');
            Route::patch('/{nomenclatura}/toggle',   [NomenclaturaController::class, 'toggleAtivo'])->name('toggle');
        });
    });

    // ── Compras ───────────────────────────────────────────────────────────────
    Route::prefix('compras')->name('compras.')->group(function () {
    Route::get('/',                        [ComprasController::class, 'lista'])->name('index');
    Route::get('/radar',                   [ComprasController::class, 'radar'])->name('radar');
    Route::get('/xml-manual',              [ComprasController::class, 'xmlManual'])->name('xml-manual');
    Route::post('/ler-xml',                [ComprasController::class, 'lerXml'])->name('ler-xml');
    Route::get('/entrada',                 [ComprasController::class, 'entradaForm'])->name('entrada');
    Route::post('/dar-entrada',            [ComprasController::class, 'darEntrada'])->name('dar-entrada');
    Route::get('/buscar-produto',          [ComprasController::class, 'buscarProduto'])->name('buscar-produto');
    Route::get('/buscar-chave',            [ComprasController::class, 'buscarPorChave'])->name('buscar-chave');
    Route::post('/consultar-sefaz',        [ComprasController::class, 'consultarSefaz'])->name('consultar-sefaz');
    Route::get('/{compra}/ver',            [ComprasController::class, 'verCompra'])->name('ver');
    Route::post('/{compra}/manifestar',    [ComprasController::class, 'manifestar'])->name('manifestar');
    Route::get('/{compra}/editar-itens',   [ComprasController::class, 'editarItensForm'])->name('editar-itens');
    Route::patch('/{compra}/editar-itens', [ComprasController::class, 'salvarEdicaoItens'])->name('salvar-itens');

    // ── Encomendas ────────────────────────────────────────────────────────────
    Route::prefix('encomendas')->name('encomendas.')->group(function () {
        Route::get('/',                              [EncomendaController::class, 'index'])->name('index');
        Route::post('/',                             [EncomendaController::class, 'store'])->name('store');
        Route::get('/buscar-produto',                [EncomendaController::class, 'buscarProduto'])->name('buscar-produto');
        Route::get('/buscar-cliente',                [EncomendaController::class, 'buscarCliente'])->name('buscar-cliente');
        Route::patch('/{encomenda}/comprado',        [EncomendaController::class, 'marcarComprado'])->name('comprado');
        Route::patch('/{encomenda}/cancelar',        [EncomendaController::class, 'cancelar'])->name('cancelar');
        Route::patch('/{encomenda}/reativar',        [EncomendaController::class, 'reativar'])->name('reativar');
        Route::patch('/{encomenda}/prioridade',      [EncomendaController::class, 'togglePrioridade'])->name('prioridade');
        Route::post('/{encomenda}/whatsapp',         [EncomendaController::class, 'enviarWhatsapp'])->name('whatsapp');
        Route::get('/{encomenda}/dados-whatsapp',    [EncomendaController::class, 'dadosWhatsapp'])->name('dados-whatsapp');
    });
});

    // ── Relatórios ────────────────────────────────────────────────────────────
    Route::middleware('permissao:relatorios')->prefix('relatorios')->name('relatorios.')->group(function () {
        Route::get('/clientes',      [RelatoriosController::class, 'clientes'])->name('clientes');
        Route::get('/produtos',      [RelatoriosController::class, 'produtos'])->name('produtos');
        Route::get('/financeiro',    [RelatoriosController::class, 'financeiro'])->name('financeiro');
        Route::get('/lucratividade', [RelatoriosController::class, 'lucratividade'])->name('lucratividade');
        Route::get('/fiscal',        [RelatoriosController::class, 'fiscal'])->name('fiscal');
    });

    // ── Marketing ─────────────────────────────────────────────────────────────
    Route::middleware('permissao:marketing')->prefix('marketing')->name('marketing.')->group(function () {
        Route::get('/aniversariantes',            [MarketingController::class, 'aniversariantes'])->name('aniversariantes');
        Route::post('/aniversariantes/{cliente}', [MarketingController::class, 'enviarAniversario'])->name('aniversario.enviar');
        Route::post('/aniversariantes/todos',     [MarketingController::class, 'enviarAniversarioTodos'])->name('aniversario.todos');
        Route::get('/campanha-mulheres',          [MarketingController::class, 'campanhaMulheres'])->name('mulheres');
        Route::post('/campanha',                  [MarketingController::class, 'enviarCampanha'])->name('campanha');
    });

    // ── Configurações ─────────────────────────────────────────────────────────
    Route::middleware('permissao:configuracao_erp')->prefix('configuracoes')->name('config.')->group(function () {
        Route::get('/empresas',                   [EmpresaController::class,       'index'])->name('empresas');
        Route::post('/empresas',                  [EmpresaController::class,       'store'])->name('empresas.store');
        Route::put('/empresas/{empresa}',         [EmpresaController::class,       'update'])->name('empresas.update');
        Route::post('/empresas/{empresa}/padrao', [EmpresaController::class,       'definirPadrao'])->name('empresas.padrao');
        Route::get('/empresas/consultar-cnpj',    [EmpresaController::class, 'consultarCnpj'])->name('empresas.cnpj');
        Route::get('/empresas/consultar-cep',     [EmpresaController::class, 'consultarCep'])->name('empresas.cep');
        Route::get('/empresas/{empresa}/dados',      [EmpresaController::class, 'dados'])->name('empresas.dados');
        Route::post('/empresas/{empresa}/certificado',   [EmpresaController::class, 'uploadCertificado'])->name('empresas.certificado.upload');
        Route::delete('/empresas/{empresa}/certificado', [EmpresaController::class, 'removerCertificado'])->name('empresas.certificado.remover');


        Route::get('/usuarios',                   [UsuarioController::class,       'index'])->name('usuarios');
        Route::post('/usuarios',                  [UsuarioController::class,       'store'])->name('usuarios.store');
        Route::put('/usuarios/{usuario}',         [UsuarioController::class,       'update'])->name('usuarios.update');
        Route::patch('/usuarios/{usuario}/status',[UsuarioController::class,       'toggleStatus'])->name('usuarios.status');
        Route::delete('/usuarios/{usuario}',      [UsuarioController::class,       'destroy'])->name('usuarios.destroy');
        Route::get('/usuarios/{usuario}/dados',    [UsuarioController::class, 'dados'])->name('usuarios.dados');


        Route::get('/permissoes',                 [PermissaoController::class,     'index'])->name('permissoes');
        Route::post('/permissoes',                [PermissaoController::class,     'store'])->name('permissoes.store');
        Route::get('/permissoes/{permissao}',            [PermissaoController::class, 'show'])->name('permissoes.show');
        Route::put('/permissoes/{permissao}',     [PermissaoController::class,     'update'])->name('permissoes.update');
        Route::delete('/permissoes/{permissao}',  [PermissaoController::class,     'destroy'])->name('permissoes.destroy');
        Route::post('/permissoes/{permissao}/duplicar',  [PermissaoController::class, 'duplicar'])->name('permissoes.duplicar');


        Route::get('/whatsapp',                   [WhatsAppConfigController::class,'show'])->name('whatsapp');
        Route::post('/whatsapp',                  [WhatsAppConfigController::class,'update'])->name('whatsapp.update');
        Route::post('/whatsapp/testar',           [WhatsAppConfigController::class,'testar'])->name('whatsapp.testar');
        Route::get('/whatsapp/status',   [WhatsAppConfigController::class, 'verificarStatus'])->name('whatsapp.status');
        Route::get('/whatsapp/dados',    [WhatsAppConfigController::class, 'dadosEmpresa'])->name('whatsapp.dados');


        Route::get('/smtp',                       [SmtpController::class,          'show'])->name('smtp');
        Route::post('/smtp',                      [SmtpController::class,          'update'])->name('smtp.update');
        Route::post('/smtp/testar',               [SmtpController::class,          'testar'])->name('smtp.testar');
        Route::get('/smtp/dados',   [SmtpController::class, 'dadosEmpresa'])->name('smtp.dados');


        Route::get('/fiscal',                    [FiscalController::class, 'show'])->name('fiscal');
        Route::post('/fiscal',                   [FiscalController::class, 'update'])->name('fiscal.update');
        Route::post('/fiscal/certificado',       [FiscalController::class, 'uploadCertificado'])->name('fiscal.certificado.upload');
        Route::delete('/fiscal/certificado',     [FiscalController::class, 'removerCertificado'])->name('fiscal.certificado.remover');
        Route::get('/fiscal/dados',              [FiscalController::class, 'dados'])->name('fiscal.dados');


        Route::get('/woocommerce',          [WoocommerceConfigController::class, 'show'])->name('woocommerce');
        Route::post('/woocommerce',         [WoocommerceConfigController::class, 'update'])->name('woocommerce.update');
        Route::post('/woocommerce/testar',  [WoocommerceConfigController::class, 'testar'])->name('woocommerce.testar');
        Route::get('/woocommerce/dados',    [WoocommerceConfigController::class, 'dadosEmpresa'])->name('woocommerce.dados');
        Route::post('/woocommerce/sync',    [WoocommerceConfigController::class, 'sincronizar'])->name('woocommerce.sync');


        Route::get('/backups',                    [BackupController::class,        'index'])->name('backups');
        Route::post('/backups/gerar',             [BackupController::class,        'gerar'])->name('backups.gerar');
        Route::get('/backups/download/{arquivo}', [BackupController::class, 'download'])->name('backups.download');
        Route::delete('/backups/deletar',[BackupController::class, 'deletar'])->name('backups.deletar');


        Route::get('/logs',                 [LogUsuariosController::class, 'index'])->name('logs');
        Route::get('/logs/pdf',             [LogUsuariosController::class, 'exportarPdf'])->name('logs.pdf');
        Route::get('/logs/excel',           [LogUsuariosController::class, 'exportarExcel'])->name('logs.excel');
        Route::post('/logs/email',          [LogUsuariosController::class, 'enviarEmail'])->name('logs.email');
        Route::delete('/logs/purgar',       [LogUsuariosController::class, 'purgar'])->name('logs.purgar');

    });

    // ── Perfil ────────────────────────────────────────────────────────────────
    Route::get('/perfil',       [UsuarioController::class, 'perfil'])->name('perfil');
    Route::put('/perfil',       [UsuarioController::class, 'atualizarPerfil'])->name('perfil.update');
    Route::put('/perfil/senha', [UsuarioController::class, 'alterarSenha'])->name('perfil.senha');

    // ── Push Notifications ────────────────────────────────────────────────────
    Route::post('/push/subscribe',   [PushSubscriptionController::class, 'salvar'])->name('push.subscribe');
    Route::post('/push/unsubscribe', [PushSubscriptionController::class, 'remover'])->name('push.unsubscribe');
});
