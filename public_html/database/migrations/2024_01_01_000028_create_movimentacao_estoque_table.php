<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('movimentacao_estoque', function (Blueprint $table) {
            $table->id();
            $table->foreignId('empresa_id')->constrained('empresa')->cascadeOnDelete();
            $table->foreignId('produto_id')->constrained('produto')->cascadeOnDelete();

            $table->enum('tipo', ['entrada', 'saida', 'ajuste', 'devolucao']);
            $table->enum('origem', ['compra', 'os', 'pdv', 'devolucao', 'ajuste_manual']);
            $table->unsignedBigInteger('origem_id')->nullable();

            $table->decimal('quantidade', 10, 3);
            $table->decimal('preco_unitario', 12, 2)->nullable();
            $table->decimal('saldo_anterior', 10, 3)->default(0);
            $table->decimal('saldo_posterior', 10, 3)->default(0);

            $table->foreignId('usuario_id')
                  ->nullable()
                  ->constrained('usuario')
                  ->nullOnDelete();

            $table->text('observacao')->nullable();
            $table->timestamps();

            $table->index(['empresa_id', 'produto_id']);
            $table->index(['empresa_id', 'tipo']);
            $table->index('created_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('movimentacao_estoque');
    }
};
