<?php

namespace App\Models;

//use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Auth\User as Authenticable;
use Laravel\Sanctum\HasApiTokens;
class User extends Authenticable
{
    use HasApiTokens;
    protected $fillable = [
        "username",
        "password"
    ];
    protected $hidden = [
        "password"
    ];
    protected function casts(): array{
        return [
            'password' => 'hashed',
        ];
    }
    public function participantes(){
        return $this->hasMany(Participante::class);
    }

}
