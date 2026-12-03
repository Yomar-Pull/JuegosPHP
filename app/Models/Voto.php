<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Voto extends Model
{
    protected $fillable = [
        "jornada_id",
        "participante_id",
        "juego_id"
    ];
}
