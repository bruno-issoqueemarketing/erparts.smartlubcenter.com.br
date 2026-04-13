<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('integracao_whatsapp', function (Blueprint $table) {
            $table->id();
            $table->foreignId('empresa_id')->constrained('empresa')->cascadeOnDelete();
            $table->string('instancia', 100)->nullable();
            $table->text('token')->nullable();       // criptografado
            $table->string('endpoint', 500)->nullable();
            $table->boolean('ativo')->default(false);
            $table->timestamps();

            $table->unique('empresa_id');
        });

        Schema::create('config_smtp', function (Blueprint $table) {
            $table->id();
            $table->foreignId('empresa_id')->constrained('empresa')->cascadeOnDelete();
            $table->string('host', 200)->nullable();
            $table->unsignedSmallInteger('porta')->nullable();
            $table->string('usuario', 200)->nullable();
            $table->text('senha')->nullable();        // criptografada
            $table->enum('tipo_conexao', ['ssl', 'tls', 'sem_autenticacao'])->default('tls');
            $table->string('nome_remetente', 200)->nullable();
            $table->boolean('ativo')->default(false);
            $table->timestamps();

            $table->unique('empresa_id');
        });

        // Configurações fiscais para emissão de NF
        Schema::create('config_fiscal', function (Blueprint $table) {
            $table->id();
            $table->foreignId('empresa_id')->constrained('empresa')->cascadeOnDelete();

            // Certificado digital A1
            $table->text('certificado_pfx')->nullable();  // base64 criptografado
            $table->text('certificado_senha')->nullable(); // criptografada
            $table->date('certificado_validade')->nullable();

            $table->enum('ambiente', ['producao', 'homologacao'])->default('homologacao');
            $table->string('regime_tributario', 2)->nullable(); // 1=Simples, 2=Normal, 3=MEI
            $table->string('cnae', 10)->nullable();

            // NFSe — dados do município
            $table->string('codigo_municipio_nfse', 10)->nullable();
            $table->string('login_prefeitura', 200)->nullable();
            $table->text('senha_prefeitura')->nullable(); // criptografada
            $table->string('token_prefeitura', 500)->nullable();

            // Defaults fiscais
            $table->string('cfop_padrao_saida', 5)->nullable();
            $table->string('cfop_padrao_entrada', 5)->nullable();
            $table->decimal('aliquota_iss_padrao', 5, 2)->nullable();
            $table->text('info_adicionais_padrao_nfe')->nullable();

            $table->timestamps();
            $table->unique('empresa_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('config_fiscal');
        Schema::dropIfExists('config_smtp');
        Schema::dropIfExists('integracao_whatsapp');
    }
};
