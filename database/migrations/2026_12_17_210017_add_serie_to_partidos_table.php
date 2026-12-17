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
        // A qué serie es el partido: 0 el torneo, 1 el primer desempate, 2 el segundo...
        // Sirve para cortar un desempate "al mejor de 3" cuando alguien ya ganó 2.
        Schema::table('partidos', function (Blueprint $table) {
            $table->unsignedSmallInteger('serie')->default(0);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('partidos', function (Blueprint $table) {
            $table->dropColumn('serie');
        });
    }
};
