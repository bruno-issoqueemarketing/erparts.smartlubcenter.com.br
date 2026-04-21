<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('empresa', function (Blueprint $table) {
            $table->enum('certificado_digital_tipo', ['A1', 'A3'])->nullable()->after('empresa_padrao');
            $table->string('certificado_digital_path', 500)->nullable()->after('certificado_digital_tipo');
            $table->string('certificado_digital_senha', 500)->nullable()->after('certificado_digital_path');
            $table->string('certificado_digital_nome', 200)->nullable()->after('certificado_digital_senha');
            $table->date('certificado_digital_validade')->nullable()->after('certificado_digital_nome');
            $table->boolean('certificado_digital_notificado_30')->default(false)->after('certificado_digital_validade');
        });
    }

    public function down(): void
    {
        Schema::table('empresa', function (Blueprint $table) {
            $table->dropColumn([
                'certificado_digital_tipo',
                'certificado_digital_path',
                'certificado_digital_senha',
                'certificado_digital_nome',
                'certificado_digital_validade',
                'certificado_digital_notificado_30',
            ]);
        });
    }
};
