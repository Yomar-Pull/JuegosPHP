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
        "votacion_abierta",
        "juego_id",
        "bolas_sobrantes",
        "modo_billar",
        "puntos_para_ganar"
    ];
    protected $casts = ['votacion_abierta' => 'boolean'];
    public function participantes(){
        //una jornada tiene muchos participantes, y la tabla inscripciones dice cuáles
        return $this->belongsToMany(Participante::class, 'inscripciones')
            ->withPivot('rol', 'puede_puntuar');
    }
    public function equipos(){
        return $this->hasMany(Equipo::class);
    }
    // Torneo de todos contra todos: los partidos en el orden en que se juegan
    public function partidos(){
        return $this->hasMany(Partido::class)->orderBy('orden');
    }
    public function resultado(){
        return $this->hasOne(Resultado::class);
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
    // Los puntajes de los equipos que van primeros. Si hay más de uno, están empatados.
    public function primeros(){
        $puntajes = Puntaje::whereIn('equipo_id', $this->equipos()->pluck('id'))->get();
        return $puntajes->where('valor', $puntajes->max('valor'));
    }
    // Termina la partida: gana el equipo con más puntos (si empatan, no hay ganador) y los puntos quedan bloqueados
    public function terminar(): Resultado{
        $equipos = $this->equipos()->pluck('id');
        $ganadores = $this->primeros();
        Puntaje::whereIn('equipo_id', $equipos)->update(['bloqueado' => true]);
        $this->update(['estado' => 'finalizada']);
        return Resultado::create([
            'jornada_id' => $this->id,
            'equipo_ganador_id' => $ganadores->count() === 1 ? $ganadores->first()->equipo_id : null,
        ]);
    }
    // Vuelve a abrir una jornada terminada, porque al corregir un partido o devolver la 8 falta jugar algo. El resultado se guarda al terminar otra vez.
    public function reabrir(){
        $this->resultado()->delete();
        Puntaje::whereIn('equipo_id', $this->equipos()->pluck('id'))->update(['bloqueado' => false]);
        $this->update(['estado' => 'en_juego']);
    }
    // Hay al menos una persona y cada inscrito está en un equipo
    public function todosTienenEquipo(): bool{
        $inscritos = $this->participantes()->count();
        $conEquipo = $this->equipos()->withCount('participantes')->get()->sum('participantes_count');
        return $inscritos > 0 && $inscritos === $conEquipo;
    }
}
