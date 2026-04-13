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
        Schema::table('cliente_contato', function (Blueprint $table) {
            $table->text('valor')->change();
        });
    }

    public function down(): void
    {
        Schema::table('cliente_contato', function (Blueprint $table) {
            $table->string('valor', 200)->change();
        });
    }
};
