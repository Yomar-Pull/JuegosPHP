<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
// php artisan tinker
//App\Models\Juego::create(['nombre' => 'Billar', 'descripcion' => 'Juego de mesa con bolas y tacos']);
class Juego extends Model
{
    protected $fillable = [
        "nombre",
        "descripcion",
        "disponible",
        "tipo"
    ];
    //para evitar 1 y 0, que diga true o false
    protected function casts(): array{
        return [
            'disponible' => 'boolean',
        ];
    }
}
