<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('compra', function (Blueprint $table) {
            $table->id();
            $table->foreignId('empresa_id')->constrained('empresa')->cascadeOnDelete();
            $table->foreignId('fornecedor_id')
                  ->nullable()
                  ->constrained('fornecedor')
                  ->nullOnDelete();

            $table->string('numero_nf', 30)->nullable();
            $table->string('chave_acesso', 44)->nullable()->unique();
            $table->date('data_emissao')->nullable();
            $table->decimal('valor_total', 12, 2)->nullable();
            $table->longText('xml_content')->nullable();
            $table->string('pdf_url', 500)->nullable();

            $table->enum('manifestacao', [
                'ciente',
                'autorizado',
                'desconhecido',
                'nao_realizada',
            ])->default('nao_realizada');

            $table->timestamps();

            $table->index('empresa_id');
            $table->index('fornecedor_id');
            $table->index('chave_acesso');
        });

        Schema::create('compra_produto', function (Blueprint $table) {
            $table->id();
            $table->foreignId('empresa_id')->constrained('empresa')->cascadeOnDelete();
            $table->foreignId('compra_id')->constrained('compra')->cascadeOnDelete();
            $table->foreignId('produto_id')->constrained('produto');
            $table->decimal('quantidade', 10, 3);
            $table->decimal('preco_unitario', 12, 2);
            $table->decimal('subtotal', 12, 2);
            $table->timestamps();

            $table->index(['empresa_id', 'compra_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('compra_produto');
        Schema::dropIfExists('compra');
    }
};
