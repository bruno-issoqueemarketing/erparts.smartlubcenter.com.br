<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // ── Itens avulsos na OS (produto/serviço sem cadastro) ────────────────
        Schema::create('ordem_servico_item_avulso', function (Blueprint $table) {
            $table->id();
            $table->foreignId('empresa_id')->constrained('empresa')->cascadeOnDelete();
            $table->foreignId('os_id')->constrained('ordem_servico')->cascadeOnDelete();
            $table->foreignId('tecnico_id')->nullable()->constrained('tecnico')->nullOnDelete();
            $table->enum('tipo', ['produto', 'servico'])->default('produto');
            $table->string('descricao', 300); // nome livre digitado pelo usuário
            $table->decimal('quantidade', 10, 3)->default(1);
            $table->decimal('preco_unitario', 12, 2)->default(0);
            $table->decimal('desconto', 10, 2)->default(0);
            $table->decimal('subtotal', 12, 2)->default(0);
            $table->boolean('autorizado')->default(false);
            $table->timestamps();

            $table->index(['empresa_id', 'os_id']);
        });

        // ── Requisições de almoxarifado ───────────────────────────────────────
        Schema::create('requisicao_almoxarifado', function (Blueprint $table) {
            $table->id();
            $table->foreignId('empresa_id')->constrained('empresa')->cascadeOnDelete();
            $table->foreignId('os_id')->nullable()->constrained('ordem_servico')->nullOnDelete();
            $table->foreignId('tecnico_id')->nullable()->constrained('tecnico')->nullOnDelete();
            $table->foreignId('usuario_id')->nullable()->constrained('usuario')->nullOnDelete();

            $table->string('numero', 20)->unique(); // REQ-00001
            $table->enum('status', ['aguardando', 'entregue', 'devolvida', 'parcial'])->default('aguardando');
            $table->text('observacoes')->nullable();
            $table->timestamp('entregue_em')->nullable();
            $table->timestamp('devolvida_em')->nullable();
            $table->string('motivo_devolucao', 300)->nullable();

            $table->timestamps();

            $table->index(['empresa_id', 'status']);
            $table->index(['empresa_id', 'os_id']);
        });

        // ── Itens da requisição ───────────────────────────────────────────────
        Schema::create('requisicao_item', function (Blueprint $table) {
            $table->id();
            $table->foreignId('requisicao_id')->constrained('requisicao_almoxarifado')->cascadeOnDelete();
            $table->foreignId('produto_id')->nullable()->constrained('produto')->nullOnDelete();
            $table->string('descricao', 300); // produto cadastrado ou avulso
            $table->decimal('quantidade', 10, 3);
            $table->string('unidade', 20)->nullable()->default('un');
            $table->enum('status_item', ['pendente', 'entregue', 'devolvido'])->default('pendente');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('requisicao_item');
        Schema::dropIfExists('requisicao_almoxarifado');
        Schema::dropIfExists('ordem_servico_item_avulso');
    }
};
