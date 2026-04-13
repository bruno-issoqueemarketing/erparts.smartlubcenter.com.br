<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pdv', function (Blueprint $table) {
            $table->id();
            $table->foreignId('empresa_id')->constrained('empresa')->cascadeOnDelete();
            $table->string('numero', 20)->unique();
            $table->foreignId('usuario_id')->constrained('usuario');
            $table->foreignId('cliente_id')->nullable()->constrained('cliente')->nullOnDelete();

            $table->decimal('desconto', 10, 2)->default(0.00);
            $table->decimal('taxa_operadora', 10, 2)->default(0.00);
            $table->decimal('valor_total', 12, 2);
            $table->decimal('cashback_gerado', 10, 2)->default(0.00);
            $table->decimal('cashback_utilizado', 10, 2)->default(0.00);
            $table->decimal('vale_credito_utilizado', 10, 2)->default(0.00);

            $table->enum('status', ['aberto', 'finalizado', 'cancelado'])->default('aberto');
            $table->timestamps();

            $table->index('empresa_id');
            $table->index(['empresa_id', 'status']);
        });

        Schema::create('pdv_produto', function (Blueprint $table) {
            $table->id();
            $table->foreignId('empresa_id')->constrained('empresa')->cascadeOnDelete();
            $table->foreignId('pdv_id')->constrained('pdv')->cascadeOnDelete();
            $table->foreignId('produto_id')->constrained('produto');
            $table->decimal('quantidade', 10, 3);
            $table->decimal('preco_unitario', 12, 2);
            $table->decimal('desconto', 10, 2)->default(0.00);
            $table->decimal('subtotal', 12, 2);
            $table->timestamps();

            $table->index(['empresa_id', 'pdv_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pdv_produto');
        Schema::dropIfExists('pdv');
    }
};
