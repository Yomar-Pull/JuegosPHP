<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class HistorialPuntaje extends Model
{
    protected $fillable = [
        "puntaje_id",
        "user_id",
        "valor_anterior",
        "valor_nuevo",
        "partido_id"
    ];
    public function user(){
        return $this->belongsTo(User::class);
    }
    public function puntaje(){
    return $this->belongsTo(Puntaje::class);
}
    public function partido(){
        return $this->belongsTo(Partido::class);
    }
}
