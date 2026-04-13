<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('empresa', function (Blueprint $table) {
            $table->id();
            $table->string('razao_social', 200);
            $table->string('nome_fantasia', 200)->nullable();
            $table->string('cnpj', 18)->unique()->nullable();
            $table->string('inscricao_estadual', 30)->nullable();
            $table->string('inscricao_municipal', 30)->nullable();
            $table->string('codigo_municipio', 10)->nullable();
            $table->string('cep', 9)->nullable();
            $table->string('rua', 200)->nullable();
            $table->string('numero', 20)->nullable();
            $table->string('bairro', 100)->nullable();
            $table->string('cidade', 100)->nullable();
            $table->char('estado', 2)->nullable();
            $table->string('complemento', 200)->nullable();
            $table->string('telefone', 20)->nullable();
            $table->string('whatsapp', 20)->nullable();
            $table->string('email', 150)->nullable();
            $table->string('email_fiscal', 150)->nullable();
            $table->enum('status', ['ativo', 'inativo'])->default('ativo');
            $table->boolean('empresa_padrao')->default(false);
            $table->string('link_avaliacao_google', 500)->nullable();

            // Mensagens de rodapé dos emails automáticos
            $table->text('config_emailos_msgrodape')->nullable();
            $table->text('config_emailnfe_msgrodape')->nullable();
            $table->text('config_emailnfse_msgrodape')->nullable();
            $table->text('config_emailboleto_msgrodape')->nullable();

            // Switchers de envio automático
            $table->boolean('envio_email_abertura_os')->default(true);
            $table->boolean('envio_email_emissao_nfe')->default(true);
            $table->boolean('envio_email_emissao_nfse')->default(true);
            $table->boolean('envio_email_emissao_boleto')->default(true);
            $table->boolean('envio_whatsapp_orcamento')->default(true);
            $table->boolean('envio_whatsapp_veiculo_pronto')->default(true);
            $table->boolean('envio_whatsapp_nfe')->default(true);
            $table->boolean('repasse_taxa_pdv')->default(false);
            $table->boolean('repasse_taxa_os')->default(false);

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('empresa');
    }
};
