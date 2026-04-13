<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('devolucao', function (Blueprint $table) {
            $table->id();
            $table->foreignId('empresa_id')->constrained('empresa')->cascadeOnDelete();
            $table->enum('tipo', ['compra', 'venda']);

            // Vínculos opcionais conforme o tipo
            $table->foreignId('os_id')
                  ->nullable()
                  ->constrained('ordem_servico')
                  ->nullOnDelete();
            $table->foreignId('pdv_id')
                  ->nullable()
                  ->constrained('pdv')
                  ->nullOnDelete();
            $table->foreignId('compra_id')
                  ->nullable()
                  ->constrained('compra')
                  ->nullOnDelete();
            $table->foreignId('nota_fiscal_id')
                  ->nullable()
                  ->constrained('nota_fiscal')
                  ->nullOnDelete();

            $table->foreignId('cliente_id')
                  ->nullable()
                  ->constrained('cliente')
                  ->nullOnDelete();
            $table->foreignId('fornecedor_id')
                  ->nullable()
                  ->constrained('fornecedor')
                  ->nullOnDelete();

            $table->decimal('valor_devolvido', 12, 2);
            $table->text('motivo')->nullable();
            $table->string('codigo_autorizacao', 50)->nullable();
            $table->string('recibo_url', 500)->nullable();

            $table->timestamps();

            $table->index('empresa_id');
            $table->index(['empresa_id', 'tipo']);
        });

        Schema::create('devolucao_produto', function (Blueprint $table) {
            $table->id();
            $table->foreignId('devolucao_id')->constrained('devolucao')->cascadeOnDelete();
            $table->foreignId('produto_id')->constrained('produto');
            $table->decimal('quantidade', 10, 3);
            $table->decimal('preco_unitario', 12, 2);
            $table->decimal('subtotal', 12, 2);
            $table->timestamps();

            $table->index('devolucao_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('devolucao_produto');
        Schema::dropIfExists('devolucao');
    }
};
