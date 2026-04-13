<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('status_os', function (Blueprint $table) {
            $table->id();
            $table->string('nome', 80);
            $table->string('cor', 7)->default('#6c757d'); // cor hexadecimal
            $table->timestamps();
        });

        Schema::create('ordem_servico', function (Blueprint $table) {
            $table->id();
            $table->foreignId('empresa_id')->constrained('empresa')->cascadeOnDelete();
            $table->string('numero', 20)->unique();

            $table->foreignId('cliente_id')->constrained('cliente');
            $table->foreignId('veiculo_id')->nullable()->constrained('veiculo')->nullOnDelete();
            $table->foreignId('tecnico_id')->nullable()->constrained('tecnico')->nullOnDelete();
            $table->foreignId('status_os_id')->constrained('status_os');

            $table->unsignedInteger('km')->nullable();
            $table->dateTime('previsao_entrega')->nullable();

            // Adicionais financeiros
            $table->decimal('frete', 10, 2)->default(0.00);
            $table->decimal('guincho', 10, 2)->default(0.00);
            $table->decimal('desconto_percentual', 5, 2)->default(0.00);
            $table->decimal('juros', 10, 2)->default(0.00);
            $table->decimal('taxa_operadora', 10, 2)->default(0.00);
            $table->decimal('valor_total', 12, 2)->default(0.00);

            $table->text('detalhes')->nullable();
            $table->text('observacoes')->nullable();

            // Assinatura digital (base64 da imagem)
            $table->longText('assinatura_digital')->nullable();
            $table->timestamp('assinado_em')->nullable();
            $table->timestamp('autorizado_em')->nullable();

            // WhatsApp: link único para assinatura
            $table->string('token_assinatura', 64)->unique()->nullable();

            $table->timestamps();

            $table->index('empresa_id');
            $table->index('cliente_id');
            $table->index(['empresa_id', 'status_os_id']);
            $table->index('numero');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ordem_servico');
        Schema::dropIfExists('status_os');
    }
};
