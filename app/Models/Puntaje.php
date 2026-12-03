<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Puntaje extends Model
{
    protected $fillable = [
        "equipo_id",
        "valor",
        "bloqueado",
        
    ];
}
