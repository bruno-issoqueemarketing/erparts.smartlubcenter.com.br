<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('boleto_config', function (Blueprint $table) {
            $table->id();
            $table->foreignId('empresa_id')->constrained('empresa')->cascadeOnDelete();
            $table->string('banco', 50)->default('sicoob');
            $table->string('convenio', 30)->nullable();
            $table->string('cedente', 200)->nullable();
            $table->string('cnpj', 18)->nullable();
            $table->string('agencia', 10)->nullable();
            $table->string('conta', 20)->nullable();
            $table->string('carteira', 10)->nullable();
            $table->string('variacao', 5)->nullable();
            $table->text('token_api')->nullable(); // criptografado
            $table->boolean('ativo')->default(false);
            $table->timestamps();

            $table->unique('empresa_id');
        });

        Schema::create('boleto', function (Blueprint $table) {
            $table->id();
            $table->foreignId('empresa_id')->constrained('empresa')->cascadeOnDelete();
            $table->foreignId('financeiro_id')->constrained('financeiro')->cascadeOnDelete();
            $table->string('nosso_numero', 30)->nullable();
            $table->string('linha_digitavel', 100)->nullable();
            $table->string('codigo_barras', 60)->nullable();
            $table->string('pdf_url', 500)->nullable();
            $table->enum('status', ['emitido', 'pago', 'cancelado'])->default('emitido');
            $table->boolean('remessa_gerada')->default(false);
            $table->boolean('retorno_lido')->default(false);
            $table->timestamps();

            $table->index('empresa_id');
            $table->index('financeiro_id');
        });

        Schema::create('boleto_remessa', function (Blueprint $table) {
            $table->id();
            $table->foreignId('empresa_id')->constrained('empresa')->cascadeOnDelete();
            $table->string('arquivo_url', 500);
            $table->unsignedInteger('total_titulos')->default(0);
            $table->decimal('valor_total', 12, 2)->default(0.00);
            $table->enum('status', ['gerado', 'enviado'])->default('gerado');
            $table->timestamps();

            $table->index('empresa_id');
        });

        Schema::create('boleto_retorno', function (Blueprint $table) {
            $table->id();
            $table->foreignId('empresa_id')->constrained('empresa')->cascadeOnDelete();
            $table->string('arquivo_url', 500);
            $table->unsignedInteger('total_processados')->default(0);
            $table->unsignedInteger('total_pagos')->default(0);
            $table->string('relatorio_url', 500)->nullable(); // PDF gerado após processamento
            $table->timestamps();

            $table->index('empresa_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('boleto_retorno');
        Schema::dropIfExists('boleto_remessa');
        Schema::dropIfExists('boleto');
        Schema::dropIfExists('boleto_config');
    }
};
