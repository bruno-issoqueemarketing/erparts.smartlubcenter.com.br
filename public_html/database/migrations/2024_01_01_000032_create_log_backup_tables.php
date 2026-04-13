<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('log_atividade', function (Blueprint $table) {
            $table->id();
            $table->foreignId('usuario_id')
                  ->nullable()
                  ->constrained('usuario')
                  ->nullOnDelete();
            $table->foreignId('empresa_id')
                  ->nullable()
                  ->constrained('empresa')
                  ->nullOnDelete();

            $table->string('acao', 200);           // ex: "Alterou preço do produto X"
            $table->string('modulo', 80)->nullable(); // ex: "produto", "os", "financeiro"
            $table->string('tabela', 100)->nullable();
            $table->unsignedBigInteger('registro_id')->nullable();

            $table->json('dados_antes')->nullable();  // snapshot anterior
            $table->json('dados_depois')->nullable(); // snapshot posterior

            $table->string('ip', 45)->nullable();
            $table->text('user_agent')->nullable();
            $table->timestamps();

            $table->index('usuario_id');
            $table->index('empresa_id');
            $table->index(['tabela', 'registro_id']);
            $table->index('created_at');
        });

        Schema::create('backup_registro', function (Blueprint $table) {
            $table->id();
            $table->foreignId('empresa_id')
                  ->nullable()
                  ->constrained('empresa')
                  ->nullOnDelete();
            $table->string('arquivo', 500);
            $table->unsignedBigInteger('tamanho')->nullable(); // bytes
            $table->enum('status', ['concluido', 'erro'])->default('concluido');
            $table->text('mensagem_erro')->nullable();
            $table->timestamps();

            $table->index('empresa_id');
            $table->index('created_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('backup_registro');
        Schema::dropIfExists('log_atividade');
    }
};
