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
        // Torneo: a cuántos puntos (o goles) se gana un partido. Vacío: el partido termina cuando quien organiza lo cierra.
        Schema::table('jornadas', function (Blueprint $table) {
            $table->unsignedSmallInteger('puntos_para_ganar')->nullable();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('jornadas', function (Blueprint $table) {
            $table->dropColumn('puntos_para_ganar');
        });
    }
};
