<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('conta_bancaria', function (Blueprint $table) {
            $table->string('titulo', 100)->nullable()->after('id');
            $table->string('nome_titular', 100)->nullable()->after('conta');
            $table->enum('pix_tipo', ['cnpj', 'cpf', 'telefone', 'email', 'aleatoria'])->nullable()->after('nome_titular');
            $table->string('pix_chave', 150)->nullable()->after('pix_tipo');
            $table->boolean('permite_boleto')->default(false)->after('ativo');
            $table->boolean('habilitar_pix_vendas')->default(false)->after('permite_boleto');
        });
    }

    public function down(): void
    {
        Schema::table('conta_bancaria', function (Blueprint $table) {
            $table->dropColumn(['titulo', 'nome_titular', 'pix_tipo', 'pix_chave', 'permite_boleto', 'habilitar_pix_vendas']);
        });
    }
};
