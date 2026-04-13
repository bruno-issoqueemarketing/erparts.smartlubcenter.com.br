<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('produto', function (Blueprint $table) {
            $table->id();
            $table->enum('status', ['ativo', 'inativo'])->default('ativo');
            $table->string('titulo', 250);
            $table->string('codigo_interno', 50)->unique()->nullable();
            $table->string('codigo_fabricante', 100)->nullable();

            $table->foreignId('marca_id')
                  ->nullable()
                  ->constrained('marca')
                  ->nullOnDelete();

            $table->foreignId('tabela_preco_id')
                  ->nullable()
                  ->constrained('tabela_preco')
                  ->nullOnDelete();

            $table->foreignId('embalagem_id')
                  ->nullable()
                  ->constrained('embalagem')
                  ->nullOnDelete();

            // Preços
            $table->decimal('preco_custo', 12, 2)->default(0.00);
            $table->decimal('preco_venda', 12, 2)->default(0.00);
            $table->decimal('margem_lucro', 6, 2)->default(0.00);
            $table->decimal('cashback_percentual', 5, 2)->nullable();
            $table->decimal('frete', 10, 2)->default(0.00);
            $table->decimal('acrescimos', 10, 2)->default(0.00);

            // Controle de estoque
            $table->decimal('estoque_minimo', 10, 3)->default(0);
            $table->decimal('estoque_ideal', 10, 3)->default(0);
            $table->decimal('qtd_minima_venda', 10, 3)->default(1);
            $table->unsignedInteger('garantia_dias')->default(0);
            $table->enum('curva_abc', ['A', 'B', 'C'])->nullable();

            // Informações fiscais
            $table->string('unidade_medida', 10)->nullable();
            $table->string('ncm', 10)->nullable();
            $table->string('ean', 14)->nullable();
            $table->string('cest', 10)->nullable();
            $table->tinyInteger('origem_mercadoria')->nullable();
            $table->string('situacao_tributaria', 10)->nullable();
            $table->decimal('ibs_st', 6, 2)->nullable();
            $table->decimal('ibs_ct', 6, 2)->nullable();
            $table->string('cfop', 5)->nullable();
            $table->decimal('ipi', 6, 2)->nullable();
            $table->decimal('pis', 6, 2)->nullable();
            $table->decimal('cofins', 6, 2)->nullable();
            $table->string('cst_cofins', 3)->nullable();
            $table->string('cst_pis', 3)->nullable();
            $table->string('cst_ipi', 3)->nullable();
            $table->boolean('possui_combustivel')->default(false);
            $table->string('codigo_anp', 20)->nullable();
            $table->string('descricao_anp', 200)->nullable();
            $table->text('info_adicionais_nfe')->nullable();

            // Marketplace
            $table->string('titulo_marketplace', 250)->nullable();
            $table->decimal('preco_marketplace', 12, 2)->nullable();

            // Logística
            $table->decimal('peso_bruto', 8, 3)->nullable();
            $table->decimal('peso_liquido', 8, 3)->nullable();

            $table->text('observacoes')->nullable();
            $table->timestamps();

            $table->index('status');
            $table->index('codigo_interno');
            $table->index('codigo_fabricante');
            $table->index('marca_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('produto');
    }
};
