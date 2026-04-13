<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('cliente', function (Blueprint $table) {
            $table->id();
            $table->enum('tipo_pessoa', ['fisica', 'juridica'])->default('fisica');
            $table->enum('status', ['ativo', 'inativo'])->default('ativo');

            // Pessoa Física
            $table->string('nome_completo', 150)->nullable();
            $table->string('apelido', 100)->nullable();
            $table->string('cpf', 14)->nullable();       // criptografado
            $table->string('rg', 20)->nullable();
            $table->enum('sexo', ['masculino', 'feminino', 'outro'])->nullable();
            $table->date('data_nascimento')->nullable();

            // Pessoa Jurídica
            $table->string('cnpj', 18)->nullable();
            $table->string('razao_social', 200)->nullable();
            $table->string('nome_fantasia', 200)->nullable();
            $table->string('inscricao_estadual', 30)->nullable();
            $table->string('codigo_municipio', 10)->nullable();

            // Tabela de preços
            $table->foreignId('tabela_preco_id')
                  ->nullable()
                  ->constrained('tabela_preco')
                  ->nullOnDelete();

            // Fiscal
            $table->enum('restricao', ['sem_restricao', 'com_restricao'])->default('sem_restricao');
            $table->boolean('emissao_nota_automatica')->default(false);
            $table->boolean('iss_retido')->default(false);
            $table->boolean('consumidor_final')->default(false);
            $table->boolean('produtor_rural')->default(false);

            // Cashback
            $table->decimal('saldo_cashback', 10, 2)->default(0.00);
            $table->decimal('saldo_vale_credito', 10, 2)->default(0.00);

            $table->text('observacoes')->nullable();
            $table->timestamps();

            $table->index('status');
            $table->index('cpf');
            $table->index('cnpj');
            $table->index('nome_completo');
            $table->index('razao_social');
        });

        Schema::create('cliente_contato', function (Blueprint $table) {
            $table->id();
            $table->foreignId('cliente_id')->constrained('cliente')->cascadeOnDelete();
            $table->enum('tipo', ['telefone_fixo', 'celular', 'whatsapp', 'email', 'email_fiscal']);
            $table->string('valor', 200);
            $table->timestamps();

            $table->index('cliente_id');
        });

        Schema::create('cliente_endereco', function (Blueprint $table) {
            $table->id();
            $table->foreignId('cliente_id')->constrained('cliente')->cascadeOnDelete();
            $table->string('cep', 9)->nullable();
            $table->string('endereco', 200)->nullable();
            $table->string('numero', 20)->nullable();
            $table->string('bairro', 100)->nullable();
            $table->string('cidade', 100)->nullable();
            $table->char('estado', 2)->nullable();
            $table->string('complemento', 200)->nullable();
            $table->string('ponto_referencia', 200)->nullable();
            $table->string('codigo_municipio', 10)->nullable();
            $table->boolean('principal')->default(false);
            $table->timestamps();

            $table->index('cliente_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('cliente_endereco');
        Schema::dropIfExists('cliente_contato');
        Schema::dropIfExists('cliente');
    }
};
