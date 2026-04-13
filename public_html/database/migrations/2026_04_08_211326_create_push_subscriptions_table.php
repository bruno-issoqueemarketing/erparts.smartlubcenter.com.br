<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('push_subscription', function (Blueprint $table) {
            $table->id();
            $table->foreignId('usuario_id')->constrained('usuario')->cascadeOnDelete();
            $table->string('endpoint', 500);
            $table->string('p256dh', 512);
            $table->string('auth', 255);
            $table->timestamps();

            $table->unique(['usuario_id', 'endpoint'], 'push_usuario_endpoint_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('push_subscription');
    }
};
