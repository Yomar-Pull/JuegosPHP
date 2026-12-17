<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

// Un partido del torneo de todos contra todos: el equipo A contra el equipo B
class Partido extends Model
{
    protected $fillable = [
        "jornada_id",
        "equipo_a_id",
        "equipo_b_id",
        "puntos_a",
        "puntos_b",
        "ganador_id",
        "estado",
        "desempate",
        "orden",
        "serie",
    ];
    protected $casts = ['desempate' => 'boolean'];

    // Arma el torneo de todos contra todos: un partido por cada par de equipos (con 4 equipos, 6 partidos).
    public static function armar(Jornada $jornada){
        self::todosContraTodos($jornada, $jornada->equipos()->orderBy('id')->pluck('id')->all(), 0);
        self::recontar($jornada);
    }

    // Desempate entre los que quedaron primeros. Con 2, al mejor de 3 (3 partidos; el tercero solo si van 1 a 1).
    // Con 3 o más, todos contra todos entre ellos. Si vuelven a empatar, se puede pedir otro desempate.
    public static function desempatar(Jornada $jornada){
        $empatados = $jornada->primeros()->pluck('equipo_id')->sort()->values()->all();
        $serie = self::where('jornada_id', $jornada->id)->max('serie') + 1;
        if (count($empatados) === 2) {
            [$a, $b] = $empatados;
            // Cambian de lado en cada partido
            self::agregar($jornada, [[$a, $b], [$b, $a], [$a, $b]], $serie);
            return;
        }
        self::todosContraTodos($jornada, $empatados, $serie);
    }

    // Método del círculo: el primer equipo queda fijo y los demás giran una vez por ronda.
    // En cada ronda cada equipo juega una sola vez; si son impares, uno descansa.
    private static function todosContraTodos(Jornada $jornada, array $equipos, int $serie){
        if (count($equipos) % 2) {
            $equipos[] = null; // el que juega contra "null" descansa esa ronda
        }
        $total = count($equipos);
        $rondas = [];
        for ($ronda = 0; $ronda < $total - 1; $ronda++) {
            $partidos = [];
            for ($i = 0; $i < $total / 2; $i++) {
                $a = $equipos[$i];
                $b = $equipos[$total - 1 - $i];
                if ($a && $b) {
                    $partidos[] = [$a, $b];
                }
            }
            $rondas[] = $partidos;
            // Gira: el último pasa al segundo lugar y el primero queda fijo
            array_splice($equipos, 1, 0, [array_pop($equipos)]);
        }

        $enOrden = [];
        $anterior = [];
        foreach ($rondas as $partidos) {
            // Primero va el partido que no repite equipos con el anterior, para que nadie juegue dos seguidos si se puede
            usort($partidos, fn ($p, $q) => count(array_intersect($p, $anterior)) <=> count(array_intersect($q, $anterior)));
            array_push($enOrden, ...$partidos);
            $anterior = end($partidos);
        }
        self::agregar($jornada, $enOrden, $serie);
    }

    // Guarda los partidos después de los que ya hay. El primero queda en juego y los demás, pendientes.
    private static function agregar(Jornada $jornada, array $pares, int $serie){
        $orden = self::where('jornada_id', $jornada->id)->max('orden') ?? 0;
        foreach ($pares as $i => [$a, $b]) {
            self::create([
                'jornada_id' => $jornada->id,
                'equipo_a_id' => $a,
                'equipo_b_id' => $b,
                'orden' => $orden + $i + 1,
                'estado' => $i === 0 ? 'en_juego' : 'pendiente',
                'desempate' => $serie > 0,
                'serie' => $serie,
            ]);
        }
    }

    // Termina el partido: gana el que tiene más puntos y, si están iguales, queda empatado (sin ganador).
    // Después pone en juego el siguiente. Si ya no quedan y hay un solo primero, la jornada termina con ese ganador.
    // Si quedan empatados arriba, la jornada sigue abierta, esperando el desempate.
    public function cerrar(){
        $ganador = null;
        if ($this->puntos_a > $this->puntos_b) {
            $ganador = $this->equipo_a_id;
        } elseif ($this->puntos_b > $this->puntos_a) {
            $ganador = $this->equipo_b_id;
        }
        $this->update(['estado' => 'finalizado', 'ganador_id' => $ganador]);
        $jornada = $this->jornada;
        $this->cortarMejorDeTres();
        self::recontar($jornada);
        $siguiente = $jornada->partidos()->where('estado', 'pendiente')->first();
        if ($siguiente) {
            $siguiente->update(['estado' => 'en_juego']);
        } elseif ($jornada->primeros()->count() === 1) {
            $jornada->terminar();
        }
    }

    // Desempate entre 2 al mejor de 3: si uno ya ganó 2, el partido que queda no hace falta y se borra
    private function cortarMejorDeTres(){
        if (!$this->desempate) {
            return;
        }
        $serie = self::where('jornada_id', $this->jornada_id)->where('serie', $this->serie);
        $equipos = (clone $serie)->get()->flatMap(fn ($p) => [$p->equipo_a_id, $p->equipo_b_id])->unique();
        if ($equipos->count() !== 2) {
            return;
        }
        $ganados = (clone $serie)->whereNotNull('ganador_id')->get()->countBy('ganador_id');
        if ($ganados->max() >= 2) {
            (clone $serie)->where('estado', 'pendiente')->delete();
        }
    }

    // En el torneo, el puntaje de cada equipo son los partidos que ganó (los de desempate también cuentan)
    public static function recontar(Jornada $jornada){
        foreach ($jornada->equipos()->pluck('id') as $equipoId) {
            $ganados = self::where('jornada_id', $jornada->id)->where('ganador_id', $equipoId)->count();
            Puntaje::updateOrCreate(['equipo_id' => $equipoId], ['valor' => $ganados]);
        }
    }

    public function jornada(){
        return $this->belongsTo(Jornada::class);
    }
    public function equipoA(){
        return $this->belongsTo(Equipo::class, 'equipo_a_id');
    }
    public function equipoB(){
        return $this->belongsTo(Equipo::class, 'equipo_b_id');
    }
    public function ganador(){
        return $this->belongsTo(Equipo::class, 'ganador_id');
    }
}
