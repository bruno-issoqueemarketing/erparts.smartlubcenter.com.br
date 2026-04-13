<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('fornecedor', function (Blueprint $table) {
            $table->id();
            $table->enum('tipo_pessoa', ['fisica', 'juridica'])->default('juridica');
            $table->enum('status', ['ativo', 'inativo'])->default('ativo');

            // Pessoa Física
            $table->string('nome_completo', 150)->nullable();
            $table->string('apelido', 100)->nullable();
            $table->string('cpf', 14)->nullable();
            $table->string('rg', 20)->nullable();
            $table->enum('sexo', ['masculino', 'feminino', 'outro'])->nullable();

            // Pessoa Jurídica
            $table->string('cnpj', 18)->nullable();
            $table->string('razao_social', 200)->nullable();
            $table->string('nome_fantasia', 200)->nullable();
            $table->string('inscricao_estadual', 30)->nullable();

            $table->text('observacoes')->nullable();
            $table->timestamps();

            $table->index('status');
            $table->index('cnpj');
            $table->index('razao_social');
        });

        Schema::create('fornecedor_contato', function (Blueprint $table) {
            $table->id();
            $table->foreignId('fornecedor_id')->constrained('fornecedor')->cascadeOnDelete();
            $table->enum('tipo', ['telefone_fixo', 'celular', 'whatsapp', 'email', 'email_fiscal']);
            $table->string('valor', 200);
            $table->timestamps();

            $table->index('fornecedor_id');
        });

        Schema::create('fornecedor_endereco', function (Blueprint $table) {
            $table->id();
            $table->foreignId('fornecedor_id')->constrained('fornecedor')->cascadeOnDelete();
            $table->string('cep', 9)->nullable();
            $table->string('endereco', 200)->nullable();
            $table->string('numero', 20)->nullable();
            $table->string('bairro', 100)->nullable();
            $table->string('cidade', 100)->nullable();
            $table->char('estado', 2)->nullable();
            $table->string('complemento', 200)->nullable();
            $table->string('codigo_municipio', 10)->nullable();
            $table->timestamps();

            $table->index('fornecedor_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('fornecedor_endereco');
        Schema::dropIfExists('fornecedor_contato');
        Schema::dropIfExists('fornecedor');
    }
};
