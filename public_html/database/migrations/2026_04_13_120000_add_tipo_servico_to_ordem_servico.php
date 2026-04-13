<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('ordem_servico', function (Blueprint $table) {
            $table->json('tipos_servico')->nullable()->after('observacoes');

            // Troca de Óleo
            $table->string('troca_oleo_tipo', 20)->nullable()->after('tipos_servico');   // bujao | succao
            $table->unsignedInteger('troca_oleo_proxima_km')->nullable()->after('troca_oleo_tipo');
            $table->date('troca_oleo_proxima_data')->nullable()->after('troca_oleo_proxima_km');
            $table->decimal('troca_oleo_qtd_carter', 8, 2)->nullable()->after('troca_oleo_proxima_data');
            $table->string('troca_oleo_sobra', 30)->nullable()->after('troca_oleo_qtd_carter'); // nao_sobrou | cliente_levou | nao_levou
            $table->text('troca_oleo_obs')->nullable()->after('troca_oleo_sobra');

            // Revisão
            $table->unsignedInteger('revisao_proxima_km')->nullable()->after('troca_oleo_obs');
            $table->date('revisao_proxima_data')->nullable()->after('revisao_proxima_km');
            $table->text('revisao_obs')->nullable()->after('revisao_proxima_data');

            // Troca de Correia Dentada
            $table->unsignedInteger('correia_proxima_km')->nullable()->after('revisao_obs');
            $table->date('correia_proxima_data')->nullable()->after('correia_proxima_km');
            $table->text('correia_obs')->nullable()->after('correia_proxima_data');
        });
    }

    public function down(): void
    {
        Schema::table('ordem_servico', function (Blueprint $table) {
            $table->dropColumn([
                'tipos_servico',
                'troca_oleo_tipo', 'troca_oleo_proxima_km', 'troca_oleo_proxima_data',
                'troca_oleo_qtd_carter', 'troca_oleo_sobra', 'troca_oleo_obs',
                'revisao_proxima_km', 'revisao_proxima_data', 'revisao_obs',
                'correia_proxima_km', 'correia_proxima_data', 'correia_obs',
            ]);
        });
    }
};
