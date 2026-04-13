<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('veiculo', function (Blueprint $table) {
            $table->id();
            $table->foreignId('cliente_id')->constrained('cliente')->cascadeOnDelete();
            $table->string('placa', 10)->nullable();
            $table->string('marca', 80)->nullable();
            $table->string('modelo', 80)->nullable();
            $table->year('ano')->nullable();
            $table->string('cor', 50)->nullable();
            $table->string('combustivel', 50)->nullable();
            $table->unsignedInteger('km')->default(0);
            $table->string('chassi', 30)->nullable();
            $table->string('renavam', 15)->nullable();
            $table->text('observacoes')->nullable();
            $table->timestamps();

            $table->index('cliente_id');
            $table->index('placa');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('veiculo');
    }
};
