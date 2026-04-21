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
        Schema::table('financeiro', function (Blueprint $table) {
            $table->string('numero_nota', 100)->nullable()->after('observacoes');
            $table->boolean('recorrente')->default(false)->after('numero_nota');
            $table->string('recorrente_grupo', 36)->nullable()->after('recorrente')->index();
        });
    }

    public function down(): void
    {
        Schema::table('financeiro', function (Blueprint $table) {
            $table->dropIndex(['recorrente_grupo']);
            $table->dropColumn(['numero_nota', 'recorrente', 'recorrente_grupo']);
        });
    }
};
