<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Participante extends Model
{
    protected $fillable = [
        "nombre",
        "personaje",
        'user_id'
    ];
    public function user(){
        return $this->belongsTo(User::class);
    }
}
