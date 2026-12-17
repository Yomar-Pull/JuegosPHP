<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
//php artisan tinker
//App\Models\Jornada::create(['nombre' => 'Viernes de juegos', 'codigo_acceso' => 'ABC123']);
class Jornada extends Model
{
    protected $fillable = [
        "nombre",
        "codigo_acceso",
        "estado",
        "metodo_seleccion",
        "juego_id",
        "bolas_sobrantes",
        "modo_billar"
    ];
    public function participantes(){
        //una jornada tiene muchos participantes, y la tabla inscripciones dice cuáles
        return $this->belongsToMany(Participante::class, 'inscripciones')
            ->withPivot('rol', 'puede_puntuar');
    }
    public function equipos(){
        return $this->hasMany(Equipo::class);
    }
    public function juego(){
        return $this->belongsTo(Juego::class);
    }
    public function esBillar(): bool{
        return $this->juego()->where('modalidad', 'billar')->exists();
    }
    // Billar en modo bola 8: lisas contra rayadas y la 8 al final
    public function esBola8(): bool{
        return $this->modo_billar === 'bola8';
    }
    // Termina la partida: gana el equipo con más puntos (si empatan, no hay ganador) y los puntos quedan bloqueados
    public function terminar(): Resultado{
        $equipos = $this->equipos()->pluck('id');
        $puntajes = Puntaje::whereIn('equipo_id', $equipos)->get();
        $ganadores = $puntajes->where('valor', $puntajes->max('valor'));
        Puntaje::whereIn('equipo_id', $equipos)->update(['bloqueado' => true]);
        $this->update(['estado' => 'finalizada']);
        return Resultado::create([
            'jornada_id' => $this->id,
            'equipo_ganador_id' => $ganadores->count() === 1 ? $ganadores->first()->equipo_id : null,
        ]);
    }
    // Hay al menos una persona y cada inscrito está en un equipo
    public function todosTienenEquipo(): bool{
        $inscritos = $this->participantes()->count();
        $conEquipo = $this->equipos()->withCount('participantes')->get()->sum('participantes_count');
        return $inscritos > 0 && $inscritos === $conEquipo;
    }
}
