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
        // Torneo de todos contra todos: un partido por cada par de equipos de la jornada
        Schema::create('partidos', function (Blueprint $table) {
            $table->id();
            $table->foreignId('jornada_id')->constrained('jornadas');
            $table->foreignId('equipo_a_id')->constrained('equipos');
            $table->foreignId('equipo_b_id')->constrained('equipos');
            $table->integer('puntos_a')->default(0);
            $table->integer('puntos_b')->default(0);
            // Vacío mientras el partido no termina
            $table->foreignId('ganador_id')->nullable()->constrained('equipos');
            // pendiente, en_juego o finalizado
            $table->string('estado')->default('pendiente');
            // Los partidos extra para que no quede un empate
            $table->boolean('desempate')->default(false);
            // En qué turno se juega (1, 2, 3...)
            $table->unsignedSmallInteger('orden');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('partidos');
    }
};
