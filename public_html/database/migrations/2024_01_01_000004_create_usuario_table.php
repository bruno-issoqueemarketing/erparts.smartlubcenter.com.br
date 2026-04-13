<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('usuario', function (Blueprint $table) {
            $table->id();
            $table->string('nome_completo', 150);
            $table->string('email', 150)->unique();
            $table->string('senha', 255); // bcrypt / argon2 — nunca plain text
            $table->string('foto', 500)->nullable();
            $table->enum('status', ['ativo', 'inativo'])->default('ativo');

            // Empresa atualmente selecionada na sessão
            $table->foreignId('empresa_ativa_id')
                  ->nullable()
                  ->constrained('empresa')
                  ->nullOnDelete();

            // Permissão do usuário (apenas 1)
            $table->foreignId('permissao_id')
                  ->nullable()
                  ->constrained('permissao')
                  ->nullOnDelete();

            // Empresas autorizadas (pivot em usuario_empresa)
            $table->rememberToken();
            $table->timestamps();

            $table->index('email');
            $table->index('status');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('usuario');
    }
};
