<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('notificacao', function (Blueprint $table) {
            $table->id();
            $table->foreignId('empresa_id')->constrained('empresa')->cascadeOnDelete();
            $table->foreignId('usuario_id')->constrained('usuario')->cascadeOnDelete();

            $table->enum('tipo', [
                'agendamento',
                'assinatura_os',
                'assinatura_orcamento',
                'estoque_baixo',
            ]);

            $table->string('titulo', 200);
            $table->text('mensagem')->nullable();
            $table->string('link', 500)->nullable();
            $table->boolean('lida')->default(false);
            $table->timestamp('lida_em')->nullable();
            $table->timestamps();

            $table->index(['usuario_id', 'lida']);
            $table->index(['empresa_id', 'usuario_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('notificacao');
    }
};
