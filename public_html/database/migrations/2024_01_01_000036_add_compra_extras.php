<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Adiciona campos extras na tabela compra
        Schema::table('compra', function (Blueprint $table) {
            $table->enum('status', ['rascunho','processada','cancelada'])->default('rascunho')->after('manifestacao');
            $table->string('serie_nf', 10)->nullable()->after('numero_nf');
            $table->string('natureza_operacao', 200)->nullable()->after('serie_nf');
            $table->decimal('valor_frete', 10, 2)->default(0)->after('valor_total');
            $table->decimal('valor_desconto', 10, 2)->default(0)->after('valor_frete');
            $table->decimal('valor_ipi', 10, 2)->default(0)->after('valor_desconto');
            $table->decimal('valor_icms', 10, 2)->default(0)->after('valor_ipi');
            $table->string('deposito_empresa_id', 20)->nullable()->after('valor_icms'); // empresa que receberá o estoque
            $table->timestamp('data_entrada')->nullable()->after('data_emissao');
            $table->foreignId('usuario_id')->nullable()->after('deposito_empresa_id')
                  ->constrained('usuario')->nullOnDelete();
        });

        // Pré-entrada: itens lidos do XML antes de confirmar
        Schema::create('compra_xml_item', function (Blueprint $table) {
            $table->id();
            $table->foreignId('compra_id')->constrained('compra')->cascadeOnDelete();
            $table->foreignId('empresa_id')->constrained('empresa')->cascadeOnDelete();

            // Dados vindos do XML
            $table->string('codigo_xml', 100)->nullable();      // cProd do XML
            $table->string('codigo_barras', 50)->nullable();    // cEAN
            $table->string('descricao_xml', 300);               // xProd
            $table->string('ncm', 10)->nullable();
            $table->string('cfop', 10)->nullable();
            $table->string('unidade', 10)->nullable();
            $table->decimal('quantidade', 12, 3);
            $table->decimal('preco_unitario', 12, 2);
            $table->decimal('valor_ipi', 10, 2)->default(0);
            $table->decimal('valor_icms', 10, 2)->default(0);
            $table->decimal('subtotal', 12, 2);

            // Vinculação com produto cadastrado (pode ser feita manualmente)
            $table->foreignId('produto_id')->nullable()->constrained('produto')->nullOnDelete();
            $table->boolean('produto_novo')->default(false);    // sinaliza que será criado novo produto

            // Preço de custo sugerido/editado pelo usuário
            $table->decimal('preco_custo_editado', 12, 2)->nullable();

            $table->timestamps();

            $table->index(['compra_id', 'empresa_id']);
        });

        // Faturas vinculadas à compra (parcelas de pagamento)
        Schema::create('compra_fatura', function (Blueprint $table) {
            $table->id();
            $table->foreignId('compra_id')->constrained('compra')->cascadeOnDelete();
            $table->foreignId('empresa_id')->constrained('empresa')->cascadeOnDelete();
            $table->unsignedTinyInteger('numero');     // 001, 002...
            $table->date('vencimento');
            $table->decimal('valor', 12, 2);
            $table->enum('status', ['aberto','pago','cancelado'])->default('aberto');
            $table->timestamps();

            $table->index(['compra_id', 'empresa_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('compra_fatura');
        Schema::dropIfExists('compra_xml_item');

        Schema::table('compra', function (Blueprint $table) {
            $table->dropColumn([
                'status','serie_nf','natureza_operacao','valor_frete',
                'valor_desconto','valor_ipi','valor_icms',
                'deposito_empresa_id','data_entrada','usuario_id',
            ]);
        });
    }
};
