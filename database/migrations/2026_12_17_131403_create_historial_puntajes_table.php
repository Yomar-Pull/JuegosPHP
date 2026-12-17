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
        Schema::create('historial_puntajes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('puntaje_id')->constrained('puntajes');
            $table->foreignId('user_id')->constrained('users');
            $table->decimal('valor_anterior', 8, 2);
            $table->decimal('valor_nuevo', 8, 2);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('historial_puntajes');
    }
};
