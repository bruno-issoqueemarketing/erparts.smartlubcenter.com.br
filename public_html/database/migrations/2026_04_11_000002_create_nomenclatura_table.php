<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('nomenclatura', function (Blueprint $table) {
            $table->id();
            $table->string('codigo', 15);                      // Ex: 8421.23.00
            $table->string('descricao', 500);
            $table->string('unidade', 10)->nullable();         // UN, KG, L, etc.
            $table->string('categoria', 100)->nullable();      // Agrupamento para filtro
            $table->boolean('ativo')->default(true);
            $table->timestamps();

            $table->unique('codigo');
            $table->index(['ativo', 'descricao']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('nomenclatura');
    }
};
