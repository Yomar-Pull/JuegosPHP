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
    public function historial(){
        return $this->hasMany(HistorialPuntaje::class);
    }
    public function equipo(){
        return $this->belongsTo(Equipo::class);
    }
}
