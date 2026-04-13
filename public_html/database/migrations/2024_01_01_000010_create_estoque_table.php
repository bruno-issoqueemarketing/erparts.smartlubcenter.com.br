<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('estoque', function (Blueprint $table) {
            $table->id();
            $table->foreignId('empresa_id')->constrained('empresa')->cascadeOnDelete();
            $table->foreignId('produto_id')->constrained('produto')->cascadeOnDelete();
            $table->decimal('quantidade', 10, 3)->default(0);
            $table->string('prateleira', 50)->nullable();
            $table->timestamps();

            // Cada produto tem apenas 1 registro de estoque por empresa
            $table->unique(['empresa_id', 'produto_id']);
            $table->index('empresa_id');
            $table->index('produto_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('estoque');
    }
};
