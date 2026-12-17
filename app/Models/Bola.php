<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Bola extends Model
{
    // Las bolas de colores de una mesa de billar. La blanca no cuenta.
    const TOTAL = 15;

    protected $fillable = [
        "jornada_id",
        "equipo_id",
        "numero",
        "perdida",
    ];
    protected $casts = ['perdida' => 'boolean'];
    const OCHO = 8;

    // Todos contra todos: da a cada equipo un rango seguido de bolas (1-5, 6-10, ...).
    // Si no se pueden repartir parejo, las que sobran se excluyen o se dan una a cada uno de los primeros equipos.
    // Bola 8: el primer equipo tiene las lisas (1-7), el segundo las rayadas (9-15) y la 8 no es de nadie.
    public static function repartir(Jornada $jornada){
        $equipos = $jornada->equipos()->orderBy('id')->get();
        if ($jornada->esBola8()) {
            foreach ([range(1, 7), range(9, 15)] as $i => $numeros) {
                foreach ($numeros as $numero) {
                    self::create(['jornada_id' => $jornada->id, 'equipo_id' => $equipos[$i]->id, 'numero' => $numero]);
                }
            }
            self::create(['jornada_id' => $jornada->id, 'equipo_id' => null, 'numero' => self::OCHO]);
            self::recontar($jornada);
            return;
        }
        $porEquipo = intdiv(self::TOTAL, $equipos->count());
        $sobran = self::TOTAL % $equipos->count();
        $numero = 1;
        foreach ($equipos as $i => $equipo) {
            $suyas = $porEquipo;
            if ($jornada->bolas_sobrantes === 'repartir' && $i < $sobran) {
                $suyas++;
            }
            for ($n = 0; $n < $suyas; $n++) {
                self::create(['jornada_id' => $jornada->id, 'equipo_id' => $equipo->id, 'numero' => $numero]);
                $numero++;
            }
        }
        self::recontar($jornada);
    }

    // Pone en el puntaje de cada equipo cómo va. Todos contra todos: las bolas que le quedan.
    // Bola 8: las que metió (quien mete la 8 suma una más, y por eso gana).
    public static function recontar(Jornada $jornada){
        foreach ($jornada->equipos()->pluck('id') as $equipoId) {
            $valor = self::where('equipo_id', $equipoId)->where('perdida', $jornada->esBola8())->count();
            Puntaje::updateOrCreate(['equipo_id' => $equipoId], ['valor' => $valor]);
        }
    }
    public function equipo(){
        return $this->belongsTo(Equipo::class);
    }
    public function historial(){
        return $this->hasMany(HistorialBola::class);
    }
}
