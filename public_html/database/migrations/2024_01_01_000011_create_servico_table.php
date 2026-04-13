<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('servico', function (Blueprint $table) {
            $table->id();
            $table->enum('status', ['ativo', 'inativo'])->default('ativo');
            $table->string('titulo', 200);
            $table->string('codigo_servico', 50)->nullable();
            $table->boolean('servico_terceiro')->default(false);
            $table->unsignedInteger('garantia_dias')->default(0);
            $table->boolean('permite_comissao')->default(false);
            $table->decimal('comissao_percentual', 5, 2)->nullable();
            $table->decimal('preco_custo', 12, 2)->default(0.00);
            $table->decimal('preco_venda', 12, 2)->default(0.00);
            $table->decimal('margem_lucro', 6, 2)->default(0.00);
            $table->decimal('cashback_percentual', 5, 2)->nullable();
            $table->decimal('frete', 10, 2)->default(0.00);
            $table->decimal('acrescimos', 10, 2)->default(0.00);
            $table->text('observacoes')->nullable();
            $table->timestamps();

            $table->index('status');
            $table->index('codigo_servico');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('servico');
    }
};
