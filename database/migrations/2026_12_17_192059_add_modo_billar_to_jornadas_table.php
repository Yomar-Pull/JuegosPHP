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
        Schema::table('jornadas', function (Blueprint $table) {
            // "todos": cada equipo protege su rango. "bola8": lisas contra rayadas y la 8 al final
            $table->string('modo_billar')->default('todos');
        });
        // En bola 8, la 8 no es de nadie hasta que alguien la mete
        Schema::table('bolas', function (Blueprint $table) {
            $table->foreignId('equipo_id')->nullable()->change();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('bolas', function (Blueprint $table) {
            $table->foreignId('equipo_id')->nullable(false)->change();
        });
        Schema::table('jornadas', function (Blueprint $table) {
            $table->dropColumn('modo_billar');
        });
    }
};
