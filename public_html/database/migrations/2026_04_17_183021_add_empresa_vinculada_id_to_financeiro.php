<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('financeiro', function (Blueprint $table) {
            $table->foreignId('empresa_vinculada_id')
                  ->nullable()
                  ->after('fornecedor_id')
                  ->constrained('empresa')
                  ->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('financeiro', function (Blueprint $table) {
            $table->dropForeign(['empresa_vinculada_id']);
            $table->dropColumn('empresa_vinculada_id');
        });
    }
};
