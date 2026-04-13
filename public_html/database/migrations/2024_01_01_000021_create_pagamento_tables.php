<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('operadora_cartao', function (Blueprint $table) {
            $table->id();
            $table->foreignId('empresa_id')->constrained('empresa')->cascadeOnDelete();
            $table->string('nome', 80);
            $table->boolean('ativo')->default(true);
            $table->timestamps();

            $table->index('empresa_id');
        });

        Schema::create('operadora_cartao_taxa', function (Blueprint $table) {
            $table->id();
            $table->foreignId('operadora_id')
                  ->constrained('operadora_cartao')
                  ->cascadeOnDelete();
            $table->enum('tipo', ['debito', 'credito_vista', 'credito_parcelado']);
            $table->unsignedTinyInteger('parcelas')->default(1);
            $table->decimal('taxa_percentual', 5, 2)->default(0.00);
            $table->timestamps();

            $table->index('operadora_id');
        });

        Schema::create('forma_pagamento', function (Blueprint $table) {
            $table->id();
            $table->foreignId('empresa_id')->constrained('empresa')->cascadeOnDelete();
            $table->string('nome', 80);
            $table->enum('tipo', [
                'dinheiro',
                'pix',
                'cartao_debito',
                'cartao_credito',
                'boleto',
                'transferencia',
                'vale_credito',
                'cashback',
            ]);
            $table->foreignId('operadora_id')
                  ->nullable()
                  ->constrained('operadora_cartao')
                  ->nullOnDelete();
            $table->unsignedTinyInteger('parcelas')->default(1);
            $table->decimal('taxa_percentual', 5, 2)->default(0.00);
            $table->boolean('ativo')->default(true);
            $table->timestamps();

            $table->index('empresa_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('forma_pagamento');
        Schema::dropIfExists('operadora_cartao_taxa');
        Schema::dropIfExists('operadora_cartao');
    }
};
