<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('nota_fiscal', function (Blueprint $table) {
            $table->id();
            $table->foreignId('empresa_id')->constrained('empresa')->cascadeOnDelete();
            $table->enum('tipo', ['nfe', 'nfse']);
            $table->string('numero', 20)->nullable();
            $table->string('serie', 5)->nullable();
            $table->string('chave_acesso', 44)->nullable()->unique();
            $table->string('emitente_cnpj', 18)->nullable();

            $table->foreignId('destinatario_id')
                  ->nullable()
                  ->constrained('cliente')
                  ->nullOnDelete();

            $table->dateTime('data_emissao')->nullable();
            $table->decimal('valor_total', 12, 2)->nullable();

            $table->enum('status', ['autorizada', 'cancelada', 'denegada'])->default('autorizada');
            $table->longText('xml_content')->nullable();
            $table->string('pdf_url', 500)->nullable();

            $table->enum('origem', ['os', 'pdv', 'avulsa']);
            $table->unsignedBigInteger('origem_id')->nullable();

            $table->timestamps();

            $table->index('empresa_id');
            $table->index(['empresa_id', 'tipo']);
            $table->index('chave_acesso');
            $table->index('destinatario_id');
        });

        Schema::create('carta_correcao', function (Blueprint $table) {
            $table->id();
            $table->foreignId('empresa_id')->constrained('empresa')->cascadeOnDelete();
            $table->foreignId('nota_fiscal_id')->constrained('nota_fiscal')->cascadeOnDelete();
            $table->string('codigo', 30)->nullable();
            $table->text('descricao_correcao');
            $table->longText('xml_content')->nullable();
            $table->string('pdf_url', 500)->nullable();
            $table->timestamps();

            $table->index(['empresa_id', 'nota_fiscal_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('carta_correcao');
        Schema::dropIfExists('nota_fiscal');
    }
};
