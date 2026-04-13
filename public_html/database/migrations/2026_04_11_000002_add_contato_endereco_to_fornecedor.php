<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('fornecedor', function (Blueprint $table) {
            // Contato
            $table->string('telefone', 20)->nullable()->after('inscricao_estadual');
            $table->string('celular', 20)->nullable()->after('telefone');
            $table->string('whatsapp', 20)->nullable()->after('celular');
            $table->string('email', 200)->nullable()->after('whatsapp');
            $table->string('email_fiscal', 200)->nullable()->after('email');

            // Endereço
            $table->string('cep', 9)->nullable()->after('email_fiscal');
            $table->string('endereco', 200)->nullable()->after('cep');
            $table->string('numero', 20)->nullable()->after('endereco');
            $table->string('bairro', 100)->nullable()->after('numero');
            $table->string('cidade', 100)->nullable()->after('bairro');
            $table->char('estado', 2)->nullable()->after('cidade');
            $table->string('complemento', 100)->nullable()->after('estado');
            $table->string('ponto_referencia', 200)->nullable()->after('complemento');
            $table->string('codigo_municipio', 10)->nullable()->after('ponto_referencia');
        });
    }

    public function down(): void
    {
        Schema::table('fornecedor', function (Blueprint $table) {
            $table->dropColumn([
                'telefone', 'celular', 'whatsapp', 'email', 'email_fiscal',
                'cep', 'endereco', 'numero', 'bairro', 'cidade', 'estado',
                'complemento', 'ponto_referencia', 'codigo_municipio',
            ]);
        });
    }
};
