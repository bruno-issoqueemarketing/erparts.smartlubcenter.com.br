<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('garantia', function (Blueprint $table) {
            $table->id();
            $table->foreignId('empresa_id')->constrained('empresa')->cascadeOnDelete();

            $table->string('numero', 20);                          // GAR00001
            $table->enum('tipo', ['venda', 'compra'])->default('venda');
            $table->enum('origem', ['pdv', 'os', 'compra', 'manual'])->nullable();
            $table->unsignedBigInteger('origem_id')->nullable();   // id do PDV/OS/Compra

            $table->foreignId('cliente_id')->nullable()->constrained('cliente')->nullOnDelete();
            $table->foreignId('fornecedor_id')->nullable()->constrained('fornecedor')->nullOnDelete();
            $table->foreignId('produto_id')->nullable()->constrained('produto')->nullOnDelete();
            $table->foreignId('usuario_id')->constrained('usuario');
            $table->foreignId('usuario_resolucao_id')->nullable()
                  ->references('id')->on('usuario')->nullOnDelete();

            $table->decimal('quantidade', 10, 3)->default(1);
            $table->decimal('valor_produto', 12, 2)->default(0);

            $table->text('motivo');                                // defeito relatado
            $table->text('observacoes')->nullable();

            $table->enum('status', [
                'aberta', 'em_analise', 'aprovada', 'reprovada', 'resolvida', 'cancelada',
            ])->default('aberta');

            $table->enum('resolucao', [
                'credito_cliente', 'troca_produto', 'reparo', 'devolucao_fornecedor', 'sem_cobertura',
            ])->nullable();

            $table->boolean('credito_gerado')->default(false);
            $table->decimal('valor_credito', 12, 2)->default(0);

            $table->date('data_abertura');
            $table->timestamp('data_resolucao')->nullable();
            $table->text('observacoes_resolucao')->nullable();

            $table->timestamps();

            $table->unique(['empresa_id', 'numero']);
            $table->index(['empresa_id', 'status']);
            $table->index(['empresa_id', 'cliente_id']);
            $table->index(['empresa_id', 'tipo']);
        });

        Schema::create('garantia_imagem', function (Blueprint $table) {
            $table->id();
            $table->foreignId('garantia_id')->constrained('garantia')->cascadeOnDelete();
            $table->foreignId('empresa_id')->constrained('empresa')->cascadeOnDelete();
            $table->string('caminho', 500);
            $table->string('nome_original', 200)->nullable();
            $table->unsignedBigInteger('tamanho')->nullable();
            $table->timestamps();
        });

        // Adiciona 'garantia' ao enum origem do financeiro
        DB::statement("ALTER TABLE financeiro MODIFY COLUMN origem ENUM('os','pdv','orcamento','manual','compra','garantia') NOT NULL DEFAULT 'manual'");
    }

    public function down(): void
    {
        Schema::dropIfExists('garantia_imagem');
        Schema::dropIfExists('garantia');
        DB::statement("ALTER TABLE financeiro MODIFY COLUMN origem ENUM('os','pdv','orcamento','manual','compra') NOT NULL DEFAULT 'manual'");
    }
};
