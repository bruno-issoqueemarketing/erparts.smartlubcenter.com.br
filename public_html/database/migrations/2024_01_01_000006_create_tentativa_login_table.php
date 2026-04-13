<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tentativa_login', function (Blueprint $table) {
            $table->id();
            $table->string('email', 150);
            $table->string('ip', 45)->nullable();
            $table->tinyInteger('tentativas')->unsigned()->default(0);
            $table->timestamp('bloqueado_ate')->nullable();
            $table->timestamps();

            $table->index('email');
            $table->index('ip');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tentativa_login');
    }
};
