<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('juegos', function (Blueprint $table) {
            $table->string('modalidad')->default('puntos');
        });
        // El Billar que ya existe pasa a jugarse con bolas
        DB::table('juegos')->where('nombre', 'Billar')->update(['modalidad' => 'billar']);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('juegos', function (Blueprint $table) {
            $table->dropColumn('modalidad');
        });
    }
};
