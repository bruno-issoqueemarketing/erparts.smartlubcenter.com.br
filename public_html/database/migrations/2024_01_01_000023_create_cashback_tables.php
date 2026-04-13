<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Regras de cashback configuradas por empresa
        // Prioridade: produto > categoria > cliente_tipo (geral)
        Schema::create('cashback_config', function (Blueprint $table) {
            $table->id();
            $table->foreignId('empresa_id')->constrained('empresa')->cascadeOnDelete();
            $table->enum('tipo', ['produto', 'categoria', 'geral']);
            $table->unsignedBigInteger('referencia_id')->nullable(); // produto_id ou categoria_id
            $table->decimal('percentual', 5, 2);
            $table->boolean('ativo')->default(true);
            $table->timestamps();

            $table->index(['empresa_id', 'tipo']);
        });

        // Histórico de cada crédito/débito de cashback por cliente
        Schema::create('cashback_movimentacao', function (Blueprint $table) {
            $table->id();
            $table->foreignId('empresa_id')->constrained('empresa')->cascadeOnDelete();
            $table->foreignId('cliente_id')->constrained('cliente')->cascadeOnDelete();
            $table->enum('origem', ['os', 'pdv']);
            $table->unsignedBigInteger('origem_id'); // os_id ou pdv_id
            $table->enum('tipo', ['credito', 'debito']);
            $table->decimal('valor', 10, 2);
            $table->decimal('saldo_apos', 10, 2);
            $table->timestamps();

            $table->index(['empresa_id', 'cliente_id']);
            $table->index('cliente_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('cashback_movimentacao');
        Schema::dropIfExists('cashback_config');
    }
};
