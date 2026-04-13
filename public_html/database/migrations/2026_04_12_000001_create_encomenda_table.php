<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('encomenda', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('empresa_id');
            $table->unsignedBigInteger('produto_id');
            $table->unsignedBigInteger('cliente_id')->nullable();
            $table->unsignedBigInteger('usuario_id');                 // quem registrou
            $table->decimal('quantidade', 10, 3)->default(1);
            $table->text('observacao')->nullable();
            $table->enum('status', ['aguardando', 'comprado', 'cancelado'])->default('aguardando');
            $table->boolean('prioridade')->default(false);            // urgente/prioritário

            // Comprado
            $table->timestamp('comprado_em')->nullable();
            $table->unsignedBigInteger('comprado_por')->nullable();   // usuário que marcou

            // Cancelado
            $table->timestamp('cancelado_em')->nullable();
            $table->unsignedBigInteger('cancelado_por')->nullable();
            $table->string('cancelado_motivo')->nullable();

            // WhatsApp
            $table->timestamp('notificado_whatsapp_em')->nullable();

            $table->timestamps();

            $table->foreign('empresa_id')->references('id')->on('empresa')->onDelete('cascade');
            $table->foreign('produto_id')->references('id')->on('produto')->onDelete('cascade');
            $table->foreign('cliente_id')->references('id')->on('cliente')->onDelete('set null');
            $table->foreign('usuario_id')->references('id')->on('usuario')->onDelete('cascade');

            $table->index(['empresa_id', 'status']);
            $table->index(['empresa_id', 'produto_id']);
            $table->index(['empresa_id', 'cliente_id']);
            $table->index(['empresa_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('encomenda');
    }
};
