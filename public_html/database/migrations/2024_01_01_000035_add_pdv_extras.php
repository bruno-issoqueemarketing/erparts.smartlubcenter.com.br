<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Adiciona campos extras na tabela pdv
        Schema::table('pdv', function (Blueprint $table) {
            $table->string('numero_pedido_compra', 100)->nullable()->after('status'); // PC do cliente
            $table->enum('desconto_tipo', ['reais', 'percentual'])->default('reais')->after('desconto');
            $table->decimal('desconto_percentual', 5, 2)->default(0)->after('desconto_tipo');
            $table->foreignId('tabela_preco_id')->nullable()->after('cliente_id')
                  ->constrained('tabela_preco')->nullOnDelete();
            $table->text('observacoes')->nullable()->after('numero_pedido_compra');
            $table->string('token_romaneio', 64)->nullable()->unique()->after('observacoes');
            $table->timestamp('enviado_caixa_em')->nullable()->after('token_romaneio');
        });

        // Tabela de pagamentos do PDV (suporta múltiplas formas)
        Schema::create('pdv_pagamento', function (Blueprint $table) {
            $table->id();
            $table->foreignId('empresa_id')->constrained('empresa')->cascadeOnDelete();
            $table->foreignId('pdv_id')->constrained('pdv')->cascadeOnDelete();
            $table->enum('tipo', [
                'dinheiro', 'pix', 'cartao_debito', 'cartao_credito',
                'boleto', 'cashback', 'fiado', 'vale_credito',
            ]);
            $table->foreignId('operadora_id')->nullable()->constrained('operadora_cartao')->nullOnDelete();
            $table->unsignedTinyInteger('parcelas')->default(1);
            $table->decimal('taxa_percentual', 5, 2)->default(0);
            $table->decimal('valor', 12, 2);
            $table->decimal('taxa_valor', 10, 2)->default(0); // valor da taxa calculado
            $table->date('vencimento_fiado')->nullable(); // para fiado
            $table->timestamps();

            $table->index(['empresa_id', 'pdv_id']);
        });

        // Itens avulsos no PDV (produto sem cadastro)
        Schema::create('pdv_item_avulso', function (Blueprint $table) {
            $table->id();
            $table->foreignId('empresa_id')->constrained('empresa')->cascadeOnDelete();
            $table->foreignId('pdv_id')->constrained('pdv')->cascadeOnDelete();
            $table->string('descricao', 300);
            $table->decimal('quantidade', 10, 3)->default(1);
            $table->decimal('preco_unitario', 12, 2)->default(0);
            $table->decimal('desconto', 10, 2)->default(0);
            $table->decimal('subtotal', 12, 2)->default(0);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pdv_item_avulso');
        Schema::dropIfExists('pdv_pagamento');

        Schema::table('pdv', function (Blueprint $table) {
            $table->dropColumn([
                'numero_pedido_compra', 'desconto_tipo', 'desconto_percentual',
                'tabela_preco_id', 'observacoes', 'token_romaneio', 'enviado_caixa_em',
            ]);
        });
    }
};
