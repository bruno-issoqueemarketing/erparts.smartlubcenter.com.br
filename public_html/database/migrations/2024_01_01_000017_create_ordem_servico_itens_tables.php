<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ordem_servico_produto', function (Blueprint $table) {
            $table->id();
            $table->foreignId('empresa_id')->constrained('empresa')->cascadeOnDelete();
            $table->foreignId('os_id')->constrained('ordem_servico')->cascadeOnDelete();
            $table->foreignId('produto_id')->constrained('produto');
            $table->foreignId('tecnico_id')->nullable()->constrained('tecnico')->nullOnDelete();
            $table->decimal('quantidade', 10, 3);
            $table->decimal('preco_unitario', 12, 2);
            $table->decimal('desconto', 10, 2)->default(0.00);
            $table->decimal('subtotal', 12, 2);
            $table->boolean('autorizado')->default(false);
            $table->timestamps();

            $table->index(['empresa_id', 'os_id']);
        });

        Schema::create('ordem_servico_servico', function (Blueprint $table) {
            $table->id();
            $table->foreignId('empresa_id')->constrained('empresa')->cascadeOnDelete();
            $table->foreignId('os_id')->constrained('ordem_servico')->cascadeOnDelete();
            $table->foreignId('servico_id')->constrained('servico');
            $table->foreignId('tecnico_id')->nullable()->constrained('tecnico')->nullOnDelete();
            $table->decimal('quantidade', 10, 3)->default(1);
            $table->decimal('preco_unitario', 12, 2);
            $table->decimal('desconto', 10, 2)->default(0.00);
            $table->decimal('subtotal', 12, 2);
            $table->boolean('autorizado')->default(false);
            $table->timestamps();

            $table->index(['empresa_id', 'os_id']);
        });

        Schema::create('ordem_servico_anexo', function (Blueprint $table) {
            $table->id();
            $table->foreignId('os_id')->constrained('ordem_servico')->cascadeOnDelete();
            $table->string('url', 500);
            $table->enum('tipo', ['imagem', 'pdf'])->default('imagem');
            $table->string('nome_arquivo', 200)->nullable();
            $table->timestamps();

            $table->index('os_id');
        });

        Schema::create('ordem_servico_procedencia', function (Blueprint $table) {
            $table->id();
            $table->foreignId('os_id')->constrained('ordem_servico')->cascadeOnDelete();
            $table->string('numero_nota_fiscal', 50)->nullable();
            $table->string('produto_descricao', 200)->nullable();
            $table->foreignId('fornecedor_id')
                  ->nullable()
                  ->constrained('fornecedor')
                  ->nullOnDelete();
            $table->timestamps();

            $table->index('os_id');
        });

        Schema::create('checklist', function (Blueprint $table) {
            $table->id();
            $table->foreignId('empresa_id')->constrained('empresa')->cascadeOnDelete();
            $table->foreignId('os_id')->constrained('ordem_servico')->cascadeOnDelete();
            $table->string('item', 200);
            $table->boolean('conferido')->default(false);
            $table->timestamps();

            $table->index(['empresa_id', 'os_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('checklist');
        Schema::dropIfExists('ordem_servico_procedencia');
        Schema::dropIfExists('ordem_servico_anexo');
        Schema::dropIfExists('ordem_servico_servico');
        Schema::dropIfExists('ordem_servico_produto');
    }
};
