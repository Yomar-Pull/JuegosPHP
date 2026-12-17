<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Equipo extends Model
{
    protected $fillable = [
        "jornada_id",
        "nombre",
    ];
    public function jornada(){
        return $this->belongsTo(Jornada::class);
    }
    public function participantes(){
        return $this->belongsToMany(Participante::class);
    }
    public function puntaje(){
        return $this->hasOne(Puntaje::class);
    }
    public function bolas(){
        return $this->hasMany(Bola::class);
    }
}
