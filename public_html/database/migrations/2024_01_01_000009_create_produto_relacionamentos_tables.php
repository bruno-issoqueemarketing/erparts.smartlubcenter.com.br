<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('produto_imagem', function (Blueprint $table) {
            $table->id();
            $table->foreignId('produto_id')->constrained('produto')->cascadeOnDelete();
            $table->string('url', 500);
            $table->unsignedTinyInteger('ordem')->default(0);
            $table->timestamps();

            $table->index('produto_id');
        });

        Schema::create('produto_similar', function (Blueprint $table) {
            $table->id();
            $table->foreignId('produto_id')->constrained('produto')->cascadeOnDelete();
            $table->string('codigo_fabricante', 100);
            $table->foreignId('marca_id')
                  ->nullable()
                  ->constrained('marca')
                  ->nullOnDelete();
            $table->timestamps();

            $table->index('produto_id');
            $table->index('codigo_fabricante');
        });

        Schema::create('produto_aplicacao', function (Blueprint $table) {
            $table->id();
            $table->foreignId('produto_id')->constrained('produto')->cascadeOnDelete();
            $table->string('marca', 80)->nullable();
            $table->string('modelo', 80)->nullable();
            $table->string('motor', 80)->nullable();
            $table->year('ano_inicial')->nullable();
            $table->year('ano_final')->nullable();
            $table->timestamps();

            $table->index('produto_id');
            $table->index(['marca', 'modelo', 'motor']);
        });

        Schema::create('produto_categoria_rel', function (Blueprint $table) {
            $table->foreignId('produto_id')->constrained('produto')->cascadeOnDelete();
            $table->foreignId('categoria_id')->constrained('categoria')->cascadeOnDelete();
            $table->primary(['produto_id', 'categoria_id']);
        });

        Schema::create('produto_subcategoria_rel', function (Blueprint $table) {
            $table->foreignId('produto_id')->constrained('produto')->cascadeOnDelete();
            $table->foreignId('subcategoria_id')->constrained('subcategoria')->cascadeOnDelete();
            $table->primary(['produto_id', 'subcategoria_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('produto_subcategoria_rel');
        Schema::dropIfExists('produto_categoria_rel');
        Schema::dropIfExists('produto_aplicacao');
        Schema::dropIfExists('produto_similar');
        Schema::dropIfExists('produto_imagem');
    }
};
