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
    // Bola 8: la mesa empieza abierta, las 15 bolas sin dueño. Los grupos se deciden con la primera bola que entra (ver darGrupos).
    public static function repartir(Jornada $jornada){
        $equipos = $jornada->equipos()->orderBy('id')->get();
        if ($jornada->esBola8()) {
            foreach (range(1, self::TOTAL) as $numero) {
                self::create(['jornada_id' => $jornada->id, 'equipo_id' => null, 'numero' => $numero]);
            }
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

    // Bola 8: la mesa sigue abierta mientras ninguna bola (fuera de la 8) tiene dueño
    public static function mesaAbierta(Jornada $jornada): bool{
        return !self::where('jornada_id', $jornada->id)->where('numero', '!=', self::OCHO)->whereNotNull('equipo_id')->exists();
    }

    // Bola 8: el equipo que metió la primera bola se queda con su grupo (lisas 1-7 o rayadas 9-15) y el otro equipo con el otro.
    public static function darGrupos(Jornada $jornada, Equipo $equipo, int $numero){
        $otro = $jornada->equipos()->where('id', '!=', $equipo->id)->first();
        [$lisas, $rayadas] = $numero < self::OCHO ? [$equipo, $otro] : [$otro, $equipo];
        self::where('jornada_id', $jornada->id)->whereBetween('numero', [1, 7])->update(['equipo_id' => $lisas->id]);
        self::where('jornada_id', $jornada->id)->whereBetween('numero', [9, 15])->update(['equipo_id' => $rayadas->id]);
    }

    // Bola 8: si se corrigieron todas las bolas metidas, la mesa vuelve a quedar abierta (sin grupos)
    public static function abrirMesaSiNoHayMetidas(Jornada $jornada){
        $bolas = self::where('jornada_id', $jornada->id)->where('numero', '!=', self::OCHO);
        if (!(clone $bolas)->where('perdida', true)->exists()) {
            $bolas->update(['equipo_id' => null]);
        }
    }

    // Todos contra todos: cuántos equipos todavía tienen al menos una bola en la mesa
    public static function equiposConBolas(Jornada $jornada): int{
        return self::where('jornada_id', $jornada->id)->where('perdida', false)->whereNotNull('equipo_id')
            ->distinct()->count('equipo_id');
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
