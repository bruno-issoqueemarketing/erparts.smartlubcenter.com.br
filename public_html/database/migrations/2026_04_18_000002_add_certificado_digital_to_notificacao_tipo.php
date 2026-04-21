<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::statement("ALTER TABLE notificacao MODIFY tipo ENUM(
            'agendamento',
            'assinatura_os',
            'assinatura_orcamento',
            'estoque_baixo',
            'vencimento_recorrente',
            'certificado_digital'
        ) NOT NULL");
    }

    public function down(): void
    {
        DB::statement("ALTER TABLE notificacao MODIFY tipo ENUM(
            'agendamento',
            'assinatura_os',
            'assinatura_orcamento',
            'estoque_baixo',
            'vencimento_recorrente'
        ) NOT NULL");
    }
};
