<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Equipo extends Model
{
    protected $fillable = [
        "jornada_id",
        "nombre",
    ];
    public function participantes(){
        return $this->belongsToMany(Participante::class);
    }
}
