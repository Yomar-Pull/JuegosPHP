<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
//php artisan tinker
//App\Models\Jornada::create(['nombre' => 'Viernes de juegos', 'codigo_acceso' => 'ABC123']);
class Jornada extends Model
{
    protected $fillable = [
        "nombre",
        "codigo_acceso",
        "estado",
        "metodo_seleccion",
        "juego_id"
    ];
}
