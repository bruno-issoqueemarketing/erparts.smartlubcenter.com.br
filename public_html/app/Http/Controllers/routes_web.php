<?php

use Illuminate\Support\Facades\Route;

// Controllers — Auth
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\LogoutController;
use App\Http\Controllers\Auth\TrocarEmpresaController;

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
use App\Http\Controllers\Servico\ServicoController;
use App\Http\Controllers\OrdemServico\OrdemServicoController;
use App\Http\Controllers\Pdv\PdvController;
use App\Http\Controllers\Orcamento\OrcamentoController;
use App\Http\Controllers\Agendamento\AgendamentoController;
use App\Http\Controllers\Tecnico\TecnicoController;
use App\Http\Controllers\Financeiro\ContasPagarController;
use App\Http\Controllers\Financeiro\ContasReceberController;
use App\Http\Controllers\Compras\ComprasController;
use App\Http\Controllers\Relatorios\RelatoriosController;
use App\Http\Controllers\Marketing\MarketingController;
use App\Http\Controllers\Configuracoes\EmpresaController;
use App\Http\Controllers\Configuracoes\UsuarioController;
use App\Http\Controllers\Configuracoes\PermissaoController;
use App\Http\Controllers\Configuracoes\WhatsAppConfigController;
use App\Http\Controllers\Configuracoes\SmtpController;
use App\Http\Controllers\Configuracoes\BackupController;
use App\Http\Controllers\NotificacaoController;
use App\Http\Controllers\CaixaErpController;

// =============================================================================
// Rotas públicas (sem autenticação)
// =============================================================================

Route::middleware('throttle-login')->group(function () {
    Route::get('/login',  [LoginController::class, 'index'])->name('login');
    Route::post('/login', [LoginController::class, 'store'])->name('login.store');
});

Route::post('/logout', LogoutController::class)->name('logout')->middleware('auth');

// Assinatura digital de OS (link público enviado por WhatsApp)
Route::get('/os/assinar/{token}',     [OrdemServicoController::class, 'paginaAssinatura'])->name('os.assinar');
Route::post('/os/assinar/{token}',    [OrdemServicoController::class, 'receberAssinatura'])->name('os.assinar.store');

// Aprovação de orçamento (link público enviado por WhatsApp)
Route::get('/orcamento/aprovar/{token}',  [OrcamentoController::class, 'paginaAprovacao'])->name('orcamento.aprovar');
Route::post('/orcamento/aprovar/{token}', [OrcamentoController::class, 'receberAprovacao'])->name('orcamento.aprovar.store');

// =============================================================================
// Rotas autenticadas
// =============================================================================

Route::middleware(['auth', 'tenant'])->group(function () {

    // Troca de empresa ativa
    Route::post('/empresa/trocar', TrocarEmpresaController::class)->name('empresa.trocar');

    // Dashboard
    Route::get('/', DashboardController::class)->name('dashboard');

    // Notificações (polling AJAX)
    Route::prefix('notificacoes')->name('notificacoes.')->group(function () {
        Route::get('/',              [NotificacaoController::class, 'index'])->name('index');
        Route::get('/contagem',      [NotificacaoController::class, 'contagem'])->name('contagem');
        Route::patch('/{notificacao}/lida', [NotificacaoController::class, 'marcarLida'])->name('lida');
        Route::post('/todas-lidas',  [NotificacaoController::class, 'marcarTodasLidas'])->name('todas-lidas');
    });

    // Frente de caixa
    Route::middleware('permissao:caixa_erp')->prefix('caixa')->name('caixa.')->group(function () {
        Route::get('/',              [CaixaErpController::class, 'index'])->name('index');
        Route::post('/baixa',        [CaixaErpController::class, 'darBaixaCompleta'])->name('baixa');
    });

    // -------------------------------------------------------------------------
    // Clientes
    // -------------------------------------------------------------------------
    Route::middleware('permissao:cliente')->prefix('clientes')->name('clientes.')->group(function () {
        Route::get('/',                          [ClienteController::class, 'index'])->name('index');
        Route::post('/',                         [ClienteController::class, 'store'])->name('store');
        Route::get('/{cliente}',                 [ClienteController::class, 'show'])->name('show');
        Route::put('/{cliente}',                 [ClienteController::class, 'update'])->name('update');
        Route::delete('/{cliente}',              [ClienteController::class, 'destroy'])->name('destroy');
        Route::get('/buscar',                    [ClienteController::class, 'buscar'])->name('buscar');
        Route::post('/consultar-cnpj',           [ClienteController::class, 'consultarCnpj'])->name('cnpj');
        Route::post('/consultar-cep',            [ClienteController::class, 'consultarCep'])->name('cep');
        Route::get('/{cliente}/negociacoes',     [ClienteController::class, 'negociacoes'])->name('negociacoes');
        Route::post('/{cliente}/vale-credito',   [ClienteController::class, 'lancaValeCredito'])->name('vale-credito');
    });

    // -------------------------------------------------------------------------
    // Fornecedores
    // -------------------------------------------------------------------------
    Route::middleware('permissao:fornecedor')->prefix('fornecedores')->name('fornecedores.')->group(function () {
        Route::get('/',                      [FornecedorController::class, 'index'])->name('index');
        Route::post('/',                     [FornecedorController::class, 'store'])->name('store');
        Route::get('/{fornecedor}',          [FornecedorController::class, 'show'])->name('show');
        Route::put('/{fornecedor}',          [FornecedorController::class, 'update'])->name('update');
        Route::delete('/{fornecedor}',       [FornecedorController::class, 'destroy'])->name('destroy');
        Route::get('/buscar',                [FornecedorController::class, 'buscar'])->name('buscar');
    });

    // -------------------------------------------------------------------------
    // Veículos
    // -------------------------------------------------------------------------
    Route::middleware('permissao:veiculo')->prefix('veiculos')->name('veiculos.')->group(function () {
        Route::get('/',                          [VeiculoController::class, 'index'])->name('index');
        Route::post('/',                         [VeiculoController::class, 'store'])->name('store');
        Route::put('/{veiculo}',                 [VeiculoController::class, 'update'])->name('update');
        Route::delete('/{veiculo}',              [VeiculoController::class, 'destroy'])->name('destroy');
        Route::get('/por-cliente',               [VeiculoController::class, 'porCliente'])->name('por-cliente');
        Route::get('/{veiculo}/historico',       [VeiculoController::class, 'historico'])->name('historico');
    });

    // -------------------------------------------------------------------------
    // Produtos
    // -------------------------------------------------------------------------
    Route::middleware('permissao:produto')->prefix('produtos')->name('produtos.')->group(function () {
        Route::get('/',                              [ProdutoController::class, 'index'])->name('index');
        Route::post('/',                             [ProdutoController::class, 'store'])->name('store');
        Route::get('/{produto}',                     [ProdutoController::class, 'show'])->name('show');
        Route::put('/{produto}',                     [ProdutoController::class, 'update'])->name('update');
        Route::delete('/{produto}',                  [ProdutoController::class, 'destroy'])->name('destroy');
        Route::get('/buscar',                        [ProdutoController::class, 'buscar'])->name('buscar');
        Route::post('/{produto}/duplicar',           [ProdutoController::class, 'duplicar'])->name('duplicar');
        Route::post('/{produto}/whatsapp',           [ProdutoController::class, 'enviarWhatsapp'])->name('whatsapp');
        Route::post('/{produto}/copiar-aplicacoes',  [ProdutoController::class, 'copiarAplicacoes'])->name('copiar-aplicacoes');

        // Auxiliares de produto
        Route::prefix('marcas')->name('marcas.')->group(function () {
            Route::get('/',         [MarcaController::class, 'index'])->name('index');
            Route::post('/',        [MarcaController::class, 'store'])->name('store');
            Route::put('/{marca}',  [MarcaController::class, 'update'])->name('update');
            Route::delete('/{marca}',[MarcaController::class, 'destroy'])->name('destroy');
            Route::get('/buscar',   [MarcaController::class, 'buscar'])->name('buscar');
        });

        Route::prefix('categorias')->name('categorias.')->group(function () {
            Route::get('/',               [CategoriaController::class, 'index'])->name('index');
            Route::post('/',              [CategoriaController::class, 'store'])->name('store');
            Route::put('/{categoria}',    [CategoriaController::class, 'update'])->name('update');
            Route::delete('/{categoria}', [CategoriaController::class, 'destroy'])->name('destroy');
            Route::post('/{categoria}/subcategorias', [CategoriaController::class, 'storeSubcategoria'])->name('subcategoria.store');
            Route::put('/subcategorias/{subcategoria}', [CategoriaController::class, 'updateSubcategoria'])->name('subcategoria.update');
            Route::delete('/subcategorias/{subcategoria}', [CategoriaController::class, 'destroySubcategoria'])->name('subcategoria.destroy');
        });

        Route::prefix('tabelas-preco')->name('tabelas-preco.')->group(function () {
            Route::get('/',              [TabelaPrecoController::class, 'index'])->name('index');
            Route::post('/',             [TabelaPrecoController::class, 'store'])->name('store');
            Route::put('/{tabelaPreco}', [TabelaPrecoController::class, 'update'])->name('update');
            Route::delete('/{tabelaPreco}', [TabelaPrecoController::class, 'destroy'])->name('destroy');
        });

        Route::prefix('embalagens')->name('embalagens.')->group(function () {
            Route::get('/',              [EmbalagemController::class, 'index'])->name('index');
            Route::post('/',             [EmbalagemController::class, 'store'])->name('store');
            Route::put('/{embalagem}',   [EmbalagemController::class, 'update'])->name('update');
            Route::delete('/{embalagem}',[EmbalagemController::class, 'destroy'])->name('destroy');
        });
    });

    // -------------------------------------------------------------------------
    // Serviços
    // -------------------------------------------------------------------------
    Route::middleware('permissao:servico')->prefix('servicos')->name('servicos.')->group(function () {
        Route::get('/',              [ServicoController::class, 'index'])->name('index');
        Route::post('/',             [ServicoController::class, 'store'])->name('store');
        Route::put('/{servico}',     [ServicoController::class, 'update'])->name('update');
        Route::delete('/{servico}',  [ServicoController::class, 'destroy'])->name('destroy');
        Route::post('/{servico}/duplicar', [ServicoController::class, 'duplicar'])->name('duplicar');
        Route::get('/buscar',        [ServicoController::class, 'buscar'])->name('buscar');
    });

    // -------------------------------------------------------------------------
    // Ordens de Serviço
    // -------------------------------------------------------------------------
    Route::middleware('permissao:ordem_servico')->prefix('ordens-servico')->name('os.')->group(function () {
        Route::get('/',                          [OrdemServicoController::class, 'index'])->name('index');
        Route::post('/',                         [OrdemServicoController::class, 'store'])->name('store');
        Route::get('/{ordemServico}',            [OrdemServicoController::class, 'show'])->name('show');
        Route::put('/{ordemServico}',            [OrdemServicoController::class, 'update'])->name('update');
        Route::post('/{ordemServico}/finalizar', [OrdemServicoController::class, 'finalizar'])->name('finalizar');
        Route::post('/{ordemServico}/veiculo-pronto', [OrdemServicoController::class, 'veiculoPronto'])->name('veiculo-pronto');
    });

    // -------------------------------------------------------------------------
    // PDV
    // -------------------------------------------------------------------------
    Route::middleware('permissao:pdv')->prefix('pdv')->name('pdv.')->group(function () {
        Route::get('/',        [PdvController::class, 'index'])->name('index');
        Route::post('/',       [PdvController::class, 'store'])->name('store');
        Route::get('/{pdv}',   [PdvController::class, 'show'])->name('show');
    });

    // -------------------------------------------------------------------------
    // Orçamentos
    // -------------------------------------------------------------------------
    Route::middleware('permissao:orcamento')->prefix('orcamentos')->name('orcamentos.')->group(function () {
        Route::get('/',                              [OrcamentoController::class, 'index'])->name('index');
        Route::post('/',                             [OrcamentoController::class, 'store'])->name('store');
        Route::get('/{orcamento}',                   [OrcamentoController::class, 'show'])->name('show');
        Route::post('/{orcamento}/converter-em-os',  [OrcamentoController::class, 'converterEmOs'])->name('converter');
    });

    // -------------------------------------------------------------------------
    // Agendamentos
    // -------------------------------------------------------------------------
    Route::middleware('permissao:agendamento')->prefix('agendamentos')->name('agendamentos.')->group(function () {
        Route::get('/',                              [AgendamentoController::class, 'index'])->name('index');
        Route::post('/',                             [AgendamentoController::class, 'store'])->name('store');
        Route::put('/{agendamento}',                 [AgendamentoController::class, 'update'])->name('update');
        Route::post('/{agendamento}/concluir',       [AgendamentoController::class, 'concluir'])->name('concluir');
        Route::post('/{agendamento}/cancelar',       [AgendamentoController::class, 'cancelar'])->name('cancelar');
        Route::post('/{agendamento}/lembrete-cliente', [AgendamentoController::class, 'lembreteCliente'])->name('lembrete-cliente');
        Route::post('/{agendamento}/lembrete-tecnico', [AgendamentoController::class, 'lembreteTecnico'])->name('lembrete-tecnico');
    });

    // -------------------------------------------------------------------------
    // Técnicos
    // -------------------------------------------------------------------------
    Route::middleware('permissao:tecnico')->prefix('tecnicos')->name('tecnicos.')->group(function () {
        Route::get('/',                        [TecnicoController::class, 'index'])->name('index');
        Route::post('/',                       [TecnicoController::class, 'store'])->name('store');
        Route::put('/{tecnico}',               [TecnicoController::class, 'update'])->name('update');
        Route::patch('/{tecnico}/status',      [TecnicoController::class, 'toggleStatus'])->name('toggle-status');
        Route::delete('/{tecnico}',            [TecnicoController::class, 'destroy'])->name('destroy');
        Route::get('/buscar',                  [TecnicoController::class, 'buscar'])->name('buscar');
    });

    // -------------------------------------------------------------------------
    // Financeiro
    // -------------------------------------------------------------------------
    Route::middleware('permissao:financeiro')->prefix('financeiro')->name('financeiro.')->group(function () {
        Route::get('/pagar',                           [ContasPagarController::class, 'index'])->name('pagar');
        Route::post('/pagar',                          [ContasPagarController::class, 'store'])->name('pagar.store');
        Route::post('/pagar/{financeiro}/baixa',       [ContasPagarController::class, 'darBaixa'])->name('pagar.baixa');

        Route::get('/receber',                         [ContasReceberController::class, 'index'])->name('receber');
        Route::post('/receber/{financeiro}/baixa',     [ContasReceberController::class, 'darBaixa'])->name('receber.baixa');
        Route::post('/receber/{financeiro}/lembrete',  [ContasReceberController::class, 'enviarLembrete'])->name('receber.lembrete');
    });

    // -------------------------------------------------------------------------
    // Compras
    // -------------------------------------------------------------------------
    Route::middleware('permissao:compras')->prefix('compras')->name('compras.')->group(function () {
        Route::get('/',                      [ComprasController::class, 'index'])->name('index');
        Route::get('/{compra}',              [ComprasController::class, 'show'])->name('show');
        Route::get('/xml-manual',            [ComprasController::class, 'xmlManual'])->name('xml-manual');
        Route::post('/ler-xml',              [ComprasController::class, 'lerXml'])->name('ler-xml');
        Route::post('/dar-entrada',          [ComprasController::class, 'darEntrada'])->name('dar-entrada');
        Route::get('/radar',                 [ComprasController::class, 'radar'])->name('radar');
        Route::post('/{compra}/manifestar',  [ComprasController::class, 'manifestar'])->name('manifestar');
    });

    // -------------------------------------------------------------------------
    // Relatórios
    // -------------------------------------------------------------------------
    Route::middleware('permissao:relatorios')->prefix('relatorios')->name('relatorios.')->group(function () {
        Route::get('/clientes',      [RelatoriosController::class, 'clientes'])->name('clientes');
        Route::get('/produtos',      [RelatoriosController::class, 'produtos'])->name('produtos');
        Route::get('/financeiro',    [RelatoriosController::class, 'financeiro'])->name('financeiro');
        Route::get('/lucratividade', [RelatoriosController::class, 'lucratividade'])->name('lucratividade');
        Route::get('/fiscal',        [RelatoriosController::class, 'fiscal'])->name('fiscal');
    });

    // -------------------------------------------------------------------------
    // Marketing
    // -------------------------------------------------------------------------
    Route::middleware('permissao:marketing')->prefix('marketing')->name('marketing.')->group(function () {
        Route::get('/aniversariantes',              [MarketingController::class, 'aniversariantes'])->name('aniversariantes');
        Route::post('/aniversariantes/{cliente}',   [MarketingController::class, 'enviarAniversario'])->name('aniversario.enviar');
        Route::post('/aniversariantes/todos',       [MarketingController::class, 'enviarAniversarioTodos'])->name('aniversario.todos');
        Route::get('/campanha-mulheres',            [MarketingController::class, 'campanhaMulheres'])->name('mulheres');
        Route::post('/campanha',                    [MarketingController::class, 'enviarCampanha'])->name('campanha');
    });

    // -------------------------------------------------------------------------
    // Configurações
    // -------------------------------------------------------------------------
    Route::middleware('permissao:configuracao_erp')->prefix('configuracoes')->name('config.')->group(function () {
        // Empresas
        Route::get('/empresas',                      [EmpresaController::class, 'index'])->name('empresas');
        Route::post('/empresas',                     [EmpresaController::class, 'store'])->name('empresas.store');
        Route::put('/empresas/{empresa}',            [EmpresaController::class, 'update'])->name('empresas.update');
        Route::post('/empresas/{empresa}/padrao',    [EmpresaController::class, 'definirPadrao'])->name('empresas.padrao');

        // Usuários
        Route::get('/usuarios',                      [UsuarioController::class, 'index'])->name('usuarios');
        Route::post('/usuarios',                     [UsuarioController::class, 'store'])->name('usuarios.store');
        Route::put('/usuarios/{usuario}',            [UsuarioController::class, 'update'])->name('usuarios.update');
        Route::patch('/usuarios/{usuario}/status',   [UsuarioController::class, 'toggleStatus'])->name('usuarios.status');
        Route::delete('/usuarios/{usuario}',         [UsuarioController::class, 'destroy'])->name('usuarios.destroy');

        // Permissões
        Route::get('/permissoes',                    [PermissaoController::class, 'index'])->name('permissoes');
        Route::post('/permissoes',                   [PermissaoController::class, 'store'])->name('permissoes.store');
        Route::put('/permissoes/{permissao}',        [PermissaoController::class, 'update'])->name('permissoes.update');
        Route::delete('/permissoes/{permissao}',     [PermissaoController::class, 'destroy'])->name('permissoes.destroy');

        // WhatsApp
        Route::get('/whatsapp',                      [WhatsAppConfigController::class, 'show'])->name('whatsapp');
        Route::post('/whatsapp',                     [WhatsAppConfigController::class, 'update'])->name('whatsapp.update');
        Route::post('/whatsapp/testar',              [WhatsAppConfigController::class, 'testar'])->name('whatsapp.testar');

        // SMTP
        Route::get('/smtp',                          [SmtpController::class, 'show'])->name('smtp');
        Route::post('/smtp',                         [SmtpController::class, 'update'])->name('smtp.update');
        Route::post('/smtp/testar',                  [SmtpController::class, 'testar'])->name('smtp.testar');

        // Backup
        Route::get('/backups',                       [BackupController::class, 'index'])->name('backups');
        Route::post('/backups/gerar',                [BackupController::class, 'gerar'])->name('backups.gerar');
    });

    // Perfil (disponível para todos os autenticados)
    Route::get('/perfil',              [UsuarioController::class, 'perfil'])->name('perfil');
    Route::put('/perfil',              [UsuarioController::class, 'atualizarPerfil'])->name('perfil.update');
    Route::put('/perfil/senha',        [UsuarioController::class, 'alterarSenha'])->name('perfil.senha');
});
