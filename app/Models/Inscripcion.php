<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Inscripcion extends Model
{
    protected $table = 'inscripciones'; 
    protected $fillable = [
        "jornada_id",
        "participante_id",
        "rol",
        "puede_puntuar"
    ];
}
