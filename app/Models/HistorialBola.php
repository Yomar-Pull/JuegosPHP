<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class HistorialBola extends Model
{
    protected $fillable = [
        "bola_id",
        "user_id",
        "perdida",
    ];
    protected $casts = ['perdida' => 'boolean'];
    public function user(){
        return $this->belongsTo(User::class);
    }
}
