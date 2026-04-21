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
        Schema::table('movimentacao_estoque', function (Blueprint $table) {
            $table->string('numero_referencia', 100)->nullable()->after('observacao');
        });
    }

    public function down(): void
    {
        Schema::table('movimentacao_estoque', function (Blueprint $table) {
            $table->dropColumn('numero_referencia');
        });
    }
};
