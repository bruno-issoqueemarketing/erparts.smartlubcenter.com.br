<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('orcamento', function (Blueprint $table) {
            $table->id();
            $table->foreignId('empresa_id')->constrained('empresa')->cascadeOnDelete();
            $table->string('numero', 20)->unique();
            $table->foreignId('cliente_id')->nullable()->constrained('cliente')->nullOnDelete();
            $table->foreignId('veiculo_id')->nullable()->constrained('veiculo')->nullOnDelete();
            $table->foreignId('tecnico_id')->nullable()->constrained('tecnico')->nullOnDelete();

            $table->enum('status', ['aguardando', 'aprovado', 'reprovado', 'expirado'])->default('aguardando');
            $table->date('validade')->nullable();

            $table->decimal('frete', 10, 2)->default(0.00);
            $table->decimal('guincho', 10, 2)->default(0.00);
            $table->decimal('desconto_percentual', 5, 2)->default(0.00);
            $table->decimal('juros', 10, 2)->default(0.00);
            $table->decimal('valor_total', 12, 2)->default(0.00);

            $table->text('detalhes')->nullable();
            $table->string('link_aprovacao', 500)->nullable();
            $table->string('token_aprovacao', 64)->unique()->nullable();
            $table->longText('assinatura')->nullable();
            $table->timestamp('assinado_em')->nullable();

            $table->timestamps();

            $table->index('empresa_id');
            $table->index(['empresa_id', 'status']);
        });

        Schema::create('orcamento_produto', function (Blueprint $table) {
            $table->id();
            $table->foreignId('empresa_id')->constrained('empresa')->cascadeOnDelete();
            $table->foreignId('orcamento_id')->constrained('orcamento')->cascadeOnDelete();
            $table->foreignId('produto_id')->constrained('produto');
            $table->foreignId('tecnico_id')->nullable()->constrained('tecnico')->nullOnDelete();
            $table->decimal('quantidade', 10, 3);
            $table->decimal('preco_unitario', 12, 2);
            $table->decimal('desconto', 10, 2)->default(0.00);
            $table->decimal('subtotal', 12, 2);
            $table->timestamps();

            $table->index(['empresa_id', 'orcamento_id']);
        });

        Schema::create('orcamento_servico', function (Blueprint $table) {
            $table->id();
            $table->foreignId('empresa_id')->constrained('empresa')->cascadeOnDelete();
            $table->foreignId('orcamento_id')->constrained('orcamento')->cascadeOnDelete();
            $table->foreignId('servico_id')->constrained('servico');
            $table->foreignId('tecnico_id')->nullable()->constrained('tecnico')->nullOnDelete();
            $table->decimal('quantidade', 10, 3)->default(1);
            $table->decimal('preco_unitario', 12, 2);
            $table->decimal('desconto', 10, 2)->default(0.00);
            $table->decimal('subtotal', 12, 2);
            $table->timestamps();

            $table->index(['empresa_id', 'orcamento_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('orcamento_servico');
        Schema::dropIfExists('orcamento_produto');
        Schema::dropIfExists('orcamento');
    }
};
