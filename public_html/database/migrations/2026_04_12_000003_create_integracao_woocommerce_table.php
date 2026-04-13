<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('integracao_woocommerce', function (Blueprint $table) {
            $table->id();

            $table->foreignId('empresa_id')
                  ->constrained('empresa')
                  ->cascadeOnDelete();

            $table->foreignId('tabela_preco_id')
                  ->nullable()
                  ->constrained('tabela_preco')
                  ->nullOnDelete();

            $table->string('url', 500)->nullable();          // domínio da loja
            $table->text('consumer_key')->nullable();         // criptografado
            $table->text('consumer_secret')->nullable();      // criptografado

            $table->boolean('ativo')->default(false);
            $table->timestamp('ultimo_sync')->nullable();

            // ── Opções de sincronização ───────────────────────────────────────
            $table->boolean('sync_produtos')->default(true);
            $table->boolean('sync_precos')->default(true);
            $table->boolean('sync_peso')->default(false);
            $table->boolean('sync_embalagem')->default(false);
            $table->boolean('sync_descricao')->default(false);
            $table->boolean('sync_fotos')->default(false);
            $table->boolean('sync_sku')->default(true);
            $table->boolean('sync_estoque')->default(true);
            $table->boolean('sync_similares')->default(false);
            $table->boolean('sync_categorias')->default(false);
            $table->boolean('sync_codigo_barras')->default(false);
            $table->boolean('sync_auto_alteracoes')->default(false);
            $table->boolean('sync_tempo_real')->default(false);
            $table->boolean('importar_pedidos')->default(false);
            $table->boolean('importar_clientes')->default(false);

            $table->timestamps();

            $table->unique('empresa_id'); // uma config por empresa
            $table->index('empresa_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('integracao_woocommerce');
    }
};
