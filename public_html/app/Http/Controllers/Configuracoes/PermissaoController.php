<?php

namespace App\Http\Controllers\Configuracoes;

use App\Http\Controllers\Controller;
use App\Models\Permissao;
use App\Models\Usuario;
use Illuminate\Http\Request;

class PermissaoController extends Controller
{
    /**
     * Lista completa de módulos do sistema com seus slugs e grupos.
     * Usada na view para montar os checkboxes.
     */
    public static function modulosDisponiveis(): array
    {
        return [
            'Operações' => [
                ['slug' => 'dashboard',       'nome' => 'Dashboard',            'desc' => 'Visualizar painel de indicadores'],
                ['slug' => 'pdv',             'nome' => 'PDV / Frente de Caixa','desc' => 'Realizar vendas no balcão'],
                ['slug' => 'caixa_erp',       'nome' => 'Frente de Caixa',      'desc' => 'Gerenciar vendas com pagamento em aberto'],
                ['slug' => 'ordem_servico',   'nome' => 'Ordens de Serviço',    'desc' => 'Criar, editar e finalizar OS'],
                ['slug' => 'orcamento',       'nome' => 'Orçamentos',           'desc' => 'Criar e gerenciar orçamentos'],
                ['slug' => 'agendamento',     'nome' => 'Agendamentos',         'desc' => 'Criar e visualizar agendamentos'],
            ],
            'Cadastros' => [
                ['slug' => 'cliente',         'nome' => 'Clientes',             'desc' => 'Cadastrar e editar clientes'],
                ['slug' => 'veiculo',         'nome' => 'Veículos',             'desc' => 'Cadastrar e editar veículos'],
                ['slug' => 'fornecedor',      'nome' => 'Fornecedores',         'desc' => 'Cadastrar e editar fornecedores'],
                ['slug' => 'produto',         'nome' => 'Produtos',             'desc' => 'Cadastrar, editar e controlar produtos'],
                ['slug' => 'servico',         'nome' => 'Serviços',             'desc' => 'Cadastrar e editar serviços'],
                ['slug' => 'tecnico',         'nome' => 'Técnicos',             'desc' => 'Cadastrar e gerenciar técnicos'],
            ],
            'Financeiro e Fiscal' => [
                ['slug' => 'financeiro',      'nome' => 'Financeiro',           'desc' => 'Contas a pagar e receber'],
                ['slug' => 'compras',         'nome' => 'Compras / XML',        'desc' => 'Entrada de notas fiscais e XML'],
                ['slug' => 'fiscal',          'nome' => 'Notas Fiscais',        'desc' => 'Emitir e gerenciar NF-e e NFS-e'],
                ['slug' => 'devolucao',       'nome' => 'Devoluções',           'desc' => 'Processar devoluções de compra e venda'],
            ],
            'Relatórios e Marketing' => [
                ['slug' => 'relatorios',      'nome' => 'Relatórios',           'desc' => 'Gerar e exportar relatórios'],
                ['slug' => 'marketing',       'nome' => 'Marketing',            'desc' => 'Campanhas e lista de aniversariantes'],
            ],
            'Configurações' => [
                ['slug' => 'configuracao_erp','nome' => 'Configurações do Sistema','desc' => 'Acesso total às configurações — use com cautela'],
            ],
        ];
    }

    public function index()
    {
        $permissoes = Permissao::withCount('usuarios')->orderBy('nome')->get();
        $modulos    = self::modulosDisponiveis();

        return view('configuracoes.permissoes.index', compact('permissoes', 'modulos'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'nome'     => ['required', 'string', 'max:100', 'unique:permissao,nome'],
            'descricao'=> ['nullable', 'string', 'max:300'],
            'modulos'  => ['nullable', 'array'],
            'modulos.*'=> ['string'],
        ]);

        $permissao = Permissao::create([
            'nome'      => $request->nome,
            'descricao' => $request->descricao,
            'modulos'   => $request->modulos ?? [],
        ]);

        return $this->jsonSucesso('Permissão criada com sucesso!', [
            'id'   => $permissao->id,
            'nome' => $permissao->nome,
        ], 201);
    }

    public function show(Permissao $permissao)
    {
        return $this->jsonSucesso('Permissão carregada.', [
            'id'        => $permissao->id,
            'nome'      => $permissao->nome,
            'descricao' => $permissao->descricao,
            'modulos'   => $permissao->modulos ?? [],
        ]);
    }

    public function update(Request $request, Permissao $permissao)
    {
        $request->validate([
            'nome'     => ['required', 'string', 'max:100', "unique:permissao,nome,{$permissao->id}"],
            'descricao'=> ['nullable', 'string', 'max:300'],
            'modulos'  => ['nullable', 'array'],
            'modulos.*'=> ['string'],
        ]);

        $permissao->update([
            'nome'      => $request->nome,
            'descricao' => $request->descricao,
            'modulos'   => $request->modulos ?? [],
        ]);

        return $this->jsonSucesso('Permissão atualizada com sucesso!');
    }

    public function destroy(Permissao $permissao)
    {
        if ($permissao->usuarios()->exists()) {
            $qtd = $permissao->usuarios()->count();
            return $this->jsonErro(
                "Não é possível excluir esta permissão pois ela está vinculada a {$qtd} usuário(s)."
            );
        }

        $permissao->delete();

        return $this->jsonSucesso('Permissão excluída com sucesso!');
    }

    public function duplicar(Permissao $permissao)
    {
        $nova = $permissao->replicate();
        $nova->nome = $permissao->nome . ' (Cópia)';
        $nova->save();

        return $this->jsonSucesso('Permissão duplicada com sucesso!', [
            'id'   => $nova->id,
            'nome' => $nova->nome,
        ]);
    }
}
