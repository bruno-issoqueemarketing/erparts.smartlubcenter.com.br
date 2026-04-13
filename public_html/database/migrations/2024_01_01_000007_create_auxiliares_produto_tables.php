<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tabela_preco', function (Blueprint $table) {
            $table->id();
            $table->string('titulo', 100);
            $table->decimal('margem', 6, 2)->default(0.00);
            $table->timestamps();
        });

        Schema::create('marca', function (Blueprint $table) {
            $table->id();
            $table->string('nome', 100)->unique();
            $table->timestamps();
        });

        Schema::create('categoria', function (Blueprint $table) {
            $table->id();
            $table->string('nome', 100);
            $table->timestamps();
        });

        Schema::create('subcategoria', function (Blueprint $table) {
            $table->id();
            $table->foreignId('categoria_id')->constrained('categoria')->cascadeOnDelete();
            $table->string('nome', 100);
            $table->timestamps();

            $table->index('categoria_id');
        });

        Schema::create('embalagem', function (Blueprint $table) {
            $table->id();
            $table->string('titulo', 100);
            $table->decimal('altura', 8, 2)->nullable();
            $table->decimal('largura', 8, 2)->nullable();
            $table->decimal('comprimento', 8, 2)->nullable();
            $table->decimal('profundidade', 8, 2)->nullable();
            $table->timestamps();
        });

        Schema::create('curva_abc', function (Blueprint $table) {
            $table->id();
            $table->string('titulo', 50);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('curva_abc');
        Schema::dropIfExists('embalagem');
        Schema::dropIfExists('subcategoria');
        Schema::dropIfExists('categoria');
        Schema::dropIfExists('marca');
        Schema::dropIfExists('tabela_preco');
    }
};
