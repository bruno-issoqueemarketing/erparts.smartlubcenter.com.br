<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('agendamento', function (Blueprint $table) {
            $table->id();
            $table->foreignId('empresa_id')->constrained('empresa')->cascadeOnDelete();
            $table->foreignId('cliente_id')->constrained('cliente');
            $table->foreignId('veiculo_id')->nullable()->constrained('veiculo')->nullOnDelete();
            $table->foreignId('tecnico_id')->nullable()->constrained('tecnico')->nullOnDelete();

            $table->date('data_agendada');
            $table->time('horario');
            $table->text('detalhes')->nullable();

            $table->enum('status', ['agendado', 'concluido', 'cancelado'])->default('agendado');
            $table->text('motivo_cancelamento')->nullable();

            $table->timestamps();

            $table->index('empresa_id');
            $table->index(['empresa_id', 'data_agendada']);
            $table->index('cliente_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('agendamento');
    }
};
