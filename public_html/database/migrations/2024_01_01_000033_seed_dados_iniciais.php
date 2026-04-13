<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

return new class extends Migration
{
    public function up(): void
    {
        // Status padrão de Ordem de Serviço
        DB::table('status_os')->insert([
            ['nome' => 'Aguardando Autorização',  'cor' => '#f59e0b', 'created_at' => now(), 'updated_at' => now()],
            ['nome' => 'Serviço Autorizado',       'cor' => '#3b82f6', 'created_at' => now(), 'updated_at' => now()],
            ['nome' => 'Serviço Não-Autorizado',   'cor' => '#ef4444', 'created_at' => now(), 'updated_at' => now()],
            ['nome' => 'Em Execução',              'cor' => '#8b5cf6', 'created_at' => now(), 'updated_at' => now()],
            ['nome' => 'Veículo Pronto',           'cor' => '#06b6d4', 'created_at' => now(), 'updated_at' => now()],
            ['nome' => 'Aguardando Pagamento',     'cor' => '#f97316', 'created_at' => now(), 'updated_at' => now()],
            ['nome' => 'Concluída',                'cor' => '#22c55e', 'created_at' => now(), 'updated_at' => now()],
            ['nome' => 'Cancelada',                'cor' => '#6b7280', 'created_at' => now(), 'updated_at' => now()],
        ]);

        // Permissão padrão: Administrador (acesso total)
        $todosModulos = [
            'dashboard', 'caixa_erp',
            'cliente', 'veiculo',
            'ordem_servico', 'pdv', 'orcamento',
            'produto', 'servico',
            'agendamento', 'fornecedor', 'tecnico',
            'financeiro', 'compras', 'devolucao',
            'fiscal', 'relatorios', 'marketing',
            'configuracao_erp',
        ];

        $adminPermissaoId = DB::table('permissao')->insertGetId([
            'nome'       => 'Administrador',
            'descricao'  => 'Acesso completo ao sistema',
            'modulos'    => json_encode($todosModulos),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        // Permissão: Vendedor
        DB::table('permissao')->insert([
            'nome'       => 'Vendedor',
            'descricao'  => 'Acesso a PDV, OS, Clientes e Estoque',
            'modulos'    => json_encode(['pdv', 'ordem_servico', 'orcamento', 'cliente', 'veiculo', 'produto', 'agendamento']),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        // Permissão: Técnico
        DB::table('permissao')->insert([
            'nome'       => 'Técnico',
            'descricao'  => 'Acesso a Ordens de Serviço e Consultas',
            'modulos'    => json_encode(['ordem_servico', 'cliente', 'veiculo', 'produto', 'agendamento']),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        // Permissão: Financeiro
        DB::table('permissao')->insert([
            'nome'       => 'Financeiro',
            'descricao'  => 'Acesso ao módulo financeiro e relatórios',
            'modulos'    => json_encode(['financeiro', 'relatorios', 'caixa_erp', 'compras', 'fiscal']),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        // Empresa padrão inicial
        $empresaId = DB::table('empresa')->insertGetId([
            'razao_social'   => 'Minha Empresa Ltda',
            'nome_fantasia'  => 'ERParts Demo',
            'status'         => 'ativo',
            'empresa_padrao' => true,
            'created_at'     => now(),
            'updated_at'     => now(),
        ]);

        // Usuário administrador padrão
        $usuarioId = DB::table('usuario')->insertGetId([
            'nome_completo'   => 'Administrador',
            'email'           => 'admin@erparts.com.br',
            'senha'           => Hash::make('Admin@12345'),
            'status'          => 'ativo',
            'empresa_ativa_id' => $empresaId,
            'permissao_id'    => $adminPermissaoId,
            'created_at'      => now(),
            'updated_at'      => now(),
        ]);

        // Vínculo usuário ↔ empresa
        DB::table('usuario_empresa')->insert([
            'usuario_id' => $usuarioId,
            'empresa_id' => $empresaId,
        ]);

        // Tabelas de preço padrão
        DB::table('tabela_preco')->insert([
            ['titulo' => 'Varejo',          'margem' => 40.00, 'created_at' => now(), 'updated_at' => now()],
            ['titulo' => 'Atacado',         'margem' => 20.00, 'created_at' => now(), 'updated_at' => now()],
            ['titulo' => 'Venda p/ Oficina','margem' => 30.00, 'created_at' => now(), 'updated_at' => now()],
        ]);

        // Planos de conta padrão
        $planos = [
            ['empresa_id' => $empresaId, 'tipo' => 'receita', 'nome' => 'Venda de Peças',      'ativo' => true],
            ['empresa_id' => $empresaId, 'tipo' => 'receita', 'nome' => 'Prestação de Serviços','ativo' => true],
            ['empresa_id' => $empresaId, 'tipo' => 'receita', 'nome' => 'Outros Recebimentos',  'ativo' => true],
            ['empresa_id' => $empresaId, 'tipo' => 'despesa', 'nome' => 'Compra de Peças',      'ativo' => true],
            ['empresa_id' => $empresaId, 'tipo' => 'despesa', 'nome' => 'Folha de Pagamento',   'ativo' => true],
            ['empresa_id' => $empresaId, 'tipo' => 'despesa', 'nome' => 'Aluguel',              'ativo' => true],
            ['empresa_id' => $empresaId, 'tipo' => 'despesa', 'nome' => 'Impostos e Taxas',     'ativo' => true],
            ['empresa_id' => $empresaId, 'tipo' => 'despesa', 'nome' => 'Outras Despesas',      'ativo' => true],
        ];
        foreach ($planos as &$p) {
            $p['created_at'] = now();
            $p['updated_at'] = now();
        }
        DB::table('plano_conta')->insert($planos);

        // Formas de pagamento padrão
        $formas = [
            ['empresa_id' => $empresaId, 'nome' => 'Dinheiro',          'tipo' => 'dinheiro',       'parcelas' => 1,  'taxa_percentual' => 0.00, 'ativo' => true],
            ['empresa_id' => $empresaId, 'nome' => 'PIX',               'tipo' => 'pix',            'parcelas' => 1,  'taxa_percentual' => 0.00, 'ativo' => true],
            ['empresa_id' => $empresaId, 'nome' => 'Cartão Débito',     'tipo' => 'cartao_debito',  'parcelas' => 1,  'taxa_percentual' => 1.50, 'ativo' => true],
            ['empresa_id' => $empresaId, 'nome' => 'Cartão Crédito 1x', 'tipo' => 'cartao_credito', 'parcelas' => 1,  'taxa_percentual' => 2.99, 'ativo' => true],
            ['empresa_id' => $empresaId, 'nome' => 'Cartão Crédito 2x', 'tipo' => 'cartao_credito', 'parcelas' => 2,  'taxa_percentual' => 3.99, 'ativo' => true],
            ['empresa_id' => $empresaId, 'nome' => 'Cartão Crédito 3x', 'tipo' => 'cartao_credito', 'parcelas' => 3,  'taxa_percentual' => 4.99, 'ativo' => true],
            ['empresa_id' => $empresaId, 'nome' => 'Boleto',            'tipo' => 'boleto',         'parcelas' => 1,  'taxa_percentual' => 0.00, 'ativo' => true],
            ['empresa_id' => $empresaId, 'nome' => 'Vale Crédito',      'tipo' => 'vale_credito',   'parcelas' => 1,  'taxa_percentual' => 0.00, 'ativo' => true],
            ['empresa_id' => $empresaId, 'nome' => 'Cashback',          'tipo' => 'cashback',       'parcelas' => 1,  'taxa_percentual' => 0.00, 'ativo' => true],
        ];
        foreach ($formas as &$f) {
            $f['created_at'] = now();
            $f['updated_at'] = now();
        }
        DB::table('forma_pagamento')->insert($formas);
    }

    public function down(): void
    {
        DB::table('forma_pagamento')->truncate();
        DB::table('plano_conta')->truncate();
        DB::table('usuario_empresa')->truncate();
        DB::table('usuario')->truncate();
        DB::table('empresa')->truncate();
        DB::table('permissao')->truncate();
        DB::table('tabela_preco')->truncate();
        DB::table('status_os')->truncate();
    }
};
