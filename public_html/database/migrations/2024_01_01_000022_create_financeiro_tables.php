<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('plano_conta', function (Blueprint $table) {
            $table->id();
            $table->foreignId('empresa_id')->constrained('empresa')->cascadeOnDelete();
            $table->enum('tipo', ['receita', 'despesa']);
            $table->string('nome', 100);
            $table->text('descricao')->nullable();
            $table->boolean('ativo')->default(true);
            $table->timestamps();

            $table->index(['empresa_id', 'tipo']);
        });

        Schema::create('conta_bancaria', function (Blueprint $table) {
            $table->id();
            $table->foreignId('empresa_id')->constrained('empresa')->cascadeOnDelete();
            $table->string('banco', 100)->nullable();
            $table->string('agencia', 20)->nullable();
            $table->string('conta', 30)->nullable();
            $table->enum('tipo', ['corrente', 'poupanca', 'investimento'])->default('corrente');
            $table->string('descricao', 100)->nullable();
            $table->boolean('ativo')->default(true);
            $table->timestamps();

            $table->index('empresa_id');
        });

        Schema::create('financeiro', function (Blueprint $table) {
            $table->id();
            $table->foreignId('empresa_id')->constrained('empresa')->cascadeOnDelete();
            $table->enum('tipo', ['receber', 'pagar']);
            $table->enum('origem', ['os', 'pdv', 'orcamento', 'manual', 'compra']);
            $table->unsignedBigInteger('origem_id')->nullable(); // id da OS, PDV etc.

            $table->foreignId('cliente_id')
                  ->nullable()
                  ->constrained('cliente')
                  ->nullOnDelete();

            $table->foreignId('fornecedor_id')
                  ->nullable()
                  ->constrained('fornecedor')
                  ->nullOnDelete();

            $table->foreignId('plano_conta_id')
                  ->nullable()
                  ->constrained('plano_conta')
                  ->nullOnDelete();

            $table->foreignId('conta_bancaria_id')
                  ->nullable()
                  ->constrained('conta_bancaria')
                  ->nullOnDelete();

            $table->foreignId('forma_pagamento_id')
                  ->nullable()
                  ->constrained('forma_pagamento')
                  ->nullOnDelete();

            $table->string('descricao', 200)->nullable();
            $table->decimal('valor', 12, 2);
            $table->unsignedTinyInteger('parcela_atual')->default(1);
            $table->unsignedTinyInteger('total_parcelas')->default(1);
            $table->date('data_emissao');
            $table->date('data_vencimento');
            $table->date('data_pagamento')->nullable();
            $table->decimal('taxa_operadora', 10, 2)->default(0.00);
            $table->enum('status', ['aberto', 'pago', 'cancelado'])->default('aberto');
            $table->text('observacoes')->nullable();
            $table->timestamps();

            $table->index('empresa_id');
            $table->index(['empresa_id', 'tipo']);
            $table->index(['empresa_id', 'tipo', 'status']);
            $table->index('data_vencimento');
            $table->index('cliente_id');
            $table->index('fornecedor_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('financeiro');
        Schema::dropIfExists('conta_bancaria');
        Schema::dropIfExists('plano_conta');
    }
};
