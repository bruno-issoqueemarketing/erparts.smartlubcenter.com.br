<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('compra_xml_item', function (Blueprint $table) {
            // Quantas unidades avulsas há em 1 embalagem (ex: 1 CX = 24 UN → fator = 24).
            // Valor 1 = sem fracionamento (padrão).
            $table->decimal('fator_conversao', 10, 3)->default(1)->after('unidade');
        });
    }

    public function down(): void
    {
        Schema::table('compra_xml_item', function (Blueprint $table) {
            $table->dropColumn('fator_conversao');
        });
    }
};
