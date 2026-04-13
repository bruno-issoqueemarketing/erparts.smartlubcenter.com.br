<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('integracao_marketplace', function (Blueprint $table) {
            $table->id();
            $table->foreignId('empresa_id')->constrained('empresa')->cascadeOnDelete();
            $table->enum('plataforma', ['woocommerce', 'mercadolivre', 'shopee', 'magalu']);
            $table->string('url_loja', 500)->nullable();          // WooCommerce
            $table->text('consumer_key')->nullable();              // criptografado
            $table->text('consumer_secret')->nullable();           // criptografado
            $table->text('access_token')->nullable();              // criptografado
            $table->text('refresh_token')->nullable();             // criptografado
            $table->timestamp('token_expira_em')->nullable();
            $table->boolean('ativo')->default(false);
            $table->timestamp('ultimo_sync')->nullable();
            $table->timestamps();

            $table->unique(['empresa_id', 'plataforma']);
            $table->index('empresa_id');
        });

        // Vínculo produto ↔ marketplace (ID do anúncio em cada plataforma)
        Schema::create('produto_marketplace', function (Blueprint $table) {
            $table->id();
            $table->foreignId('produto_id')->constrained('produto')->cascadeOnDelete();
            $table->foreignId('integracao_id')
                  ->constrained('integracao_marketplace')
                  ->cascadeOnDelete();
            $table->string('id_externo', 100);    // ID do produto/anúncio na plataforma
            $table->string('url_anuncio', 500)->nullable();
            $table->decimal('preco_publicado', 12, 2)->nullable();
            $table->boolean('sincronizado')->default(false);
            $table->timestamp('sincronizado_em')->nullable();
            $table->timestamps();

            $table->unique(['produto_id', 'integracao_id']);
            $table->index('produto_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('produto_marketplace');
        Schema::dropIfExists('integracao_marketplace');
    }
};
