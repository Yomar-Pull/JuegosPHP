<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Resultado extends Model
{
    protected $fillable = [
        "jornada_id",
        "equipo_ganador_id",
        "resumen",
        
    ];
    public function jornada(){
        return $this->belongsTo(Jornada::class);
    }

    public function ganador(){
        return $this->belongsTo(Equipo::class, 'equipo_ganador_id');
    }
}
