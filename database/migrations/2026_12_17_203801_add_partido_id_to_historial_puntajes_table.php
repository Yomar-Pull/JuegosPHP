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
        // En qué partido del torneo se cambió el punto. Vacío en los cambios de antes y en billar.
        Schema::table('historial_puntajes', function (Blueprint $table) {
            $table->foreignId('partido_id')->nullable()->constrained('partidos');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('historial_puntajes', function (Blueprint $table) {
            $table->dropConstrainedForeignId('partido_id');
        });
    }
};
