<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('ordem_servico_procedencia', function (Blueprint $table) {
            $table->date('data_nota')->nullable()->after('numero_nota_fiscal');
            $table->text('observacoes')->nullable()->after('fornecedor_id');
        });
    }

    public function down(): void
    {
        Schema::table('ordem_servico_procedencia', function (Blueprint $table) {
            $table->dropColumn(['data_nota', 'observacoes']);
        });
    }
};
