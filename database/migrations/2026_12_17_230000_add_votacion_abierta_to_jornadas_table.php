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
        // Si se puede votar. Se cierra al contar los votos, y quien organiza la puede abrir o cerrar antes de iniciar.
        Schema::table('jornadas', function (Blueprint $table) {
            $table->boolean('votacion_abierta')->default(true);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('jornadas', function (Blueprint $table) {
            $table->dropColumn('votacion_abierta');
        });
    }
};
