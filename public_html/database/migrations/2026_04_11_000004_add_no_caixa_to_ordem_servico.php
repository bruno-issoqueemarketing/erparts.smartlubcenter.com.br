<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('ordem_servico', function (Blueprint $table) {
            $table->boolean('no_caixa')->default(false)->after('token_assinatura');
            $table->timestamp('enviada_ao_caixa_em')->nullable()->after('no_caixa');
        });
    }

    public function down(): void
    {
        Schema::table('ordem_servico', function (Blueprint $table) {
            $table->dropColumn(['no_caixa', 'enviada_ao_caixa_em']);
        });
    }
};
