<?php

namespace App\Http\Controllers;

use App\Models\HistorialPuntaje;
use App\Models\Jornada;
use App\Models\Partido;
use App\Models\Puntaje;
use App\Traits\ApiResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

// Los partidos del torneo de todos contra todos (los juegos que no son billar)
class PartidoController extends Controller
{
    use ApiResponse;

    // Los partidos de la jornada, en el orden en que se juegan, con el nombre de cada equipo
    public function listar(Request $req){
        $jornada = Jornada::findOrFail($req->route('id'));
        return $jornada->partidos()->with('equipoA:id,nombre', 'equipoB:id,nombre')->get();
    }

    // Anota los puntos de un equipo en el partido que se está jugando.
    // Si llega a los puntos para ganar, el partido termina solo.
    public function puntos(Request $req){
        $partido = Partido::findOrFail($req->route('id'));
        $jornada = $partido->jornada;
        if (!$req->user()->can('puntuar', $jornada)) {
            return $this->errorResponse('No puedes anotar puntos en esta partida', 403);
        }
        $datos = $req->validate([
            'equipo_id' => 'required|integer',
            'valor' => 'required|integer|min:0|max:' . ($jornada->puntos_para_ganar ?? 9999),
        ]);
        if (!in_array($datos['equipo_id'], [$partido->equipo_a_id, $partido->equipo_b_id])) {
            return $this->errorResponse('Ese equipo no juega este partido', 422);
        }
        return DB::transaction(function () use ($partido, $jornada, $datos, $req) {
            // Bloquea el partido para que dos personas no anoten a la vez
            $partido = Partido::lockForUpdate()->find($partido->id);
            if ($jornada->estado !== 'en_juego' || $partido->estado !== 'en_juego') {
                return $this->errorResponse('Este partido no se está jugando', 422);
            }
            $lado = (int) $datos['equipo_id'] === (int) $partido->equipo_a_id ? 'puntos_a' : 'puntos_b';
            $anterior = $partido->$lado;
            $partido->update([$lado => $datos['valor']]);
            HistorialPuntaje::create([
                'puntaje_id' => Puntaje::firstOrCreate(['equipo_id' => $datos['equipo_id']], ['valor' => 0])->id,
                'user_id' => $req->user()->id,
                'valor_anterior' => $anterior,
                'valor_nuevo' => $datos['valor'],
                'partido_id' => $partido->id,
            ]);
            if ($jornada->puntos_para_ganar && $datos['valor'] >= $jornada->puntos_para_ganar) {
                $partido->cerrar();
            }
            return $partido->fresh();
        });
    }

    // Quien organiza corrige los puntos de un partido que ya terminó, aunque la jornada también haya terminado.
    // Lo que pasa después (otro ganador, abrir la jornada) está en Partido::corregir.
    public function corregir(Request $req){
        $partido = Partido::findOrFail($req->route('id'));
        $jornada = $partido->jornada;
        if (!$req->user()->can('organizar', $jornada)) {
            return $this->errorResponse('Usuario no puede organizar', 403);
        }
        $meta = $jornada->puntos_para_ganar;
        $datos = $req->validate([
            'puntos_a' => 'required|integer|min:0|max:' . ($meta ?? 9999),
            'puntos_b' => 'required|integer|min:0|max:' . ($meta ?? 9999),
        ]);
        $puntosA = (int) $datos['puntos_a'];
        $puntosB = (int) $datos['puntos_b'];
        if ($meta && $puntosA === $meta && $puntosB === $meta) {
            return $this->errorResponse("Los dos equipos no pueden llegar a $meta", 422);
        }
        return DB::transaction(function () use ($partido, $puntosA, $puntosB, $req) {
            // Bloquea la jornada: corregir puede cambiar el ganador y los otros partidos
            $jornada = Jornada::lockForUpdate()->find($partido->jornada_id);
            $partido = Partido::find($partido->id);
            if ($partido?->estado !== 'finalizado') {
                return $this->errorResponse('Solo se corrige un partido que ya terminó', 422);
            }
            // El desempate se armó con los resultados de antes: si cambian, ya no valdría
            if ($jornada->partidos()->where('serie', '>', $partido->serie)->exists()) {
                return $this->errorResponse('Después de ese partido ya se armó un desempate', 422);
            }
            $cambios = [
                [$partido->equipo_a_id, $partido->puntos_a, $puntosA],
                [$partido->equipo_b_id, $partido->puntos_b, $puntosB],
            ];
            foreach ($cambios as [$equipoId, $antes, $despues]) {
                if ($antes !== $despues) {
                    HistorialPuntaje::create([
                        'puntaje_id' => Puntaje::firstOrCreate(['equipo_id' => $equipoId], ['valor' => 0])->id,
                        'user_id' => $req->user()->id,
                        'valor_anterior' => $antes,
                        'valor_nuevo' => $despues,
                        'partido_id' => $partido->id,
                    ]);
                }
            }
            $partido->corregir($puntosA, $puntosB);
            return $this->successResponse($partido->fresh(), 'Partido corregido');
        });
    }

    // Cuando se jugaron todos los partidos y hay empate arriba, quien organiza pide el desempate:
    // con 2 empatados, al mejor de 3; con 3 o más, todos contra todos entre ellos.
    public function desempatar(Request $req){
        $jornada = Jornada::findOrFail($req->route('id'));
        if (!$req->user()->can('organizar', $jornada)) {
            return $this->errorResponse('Usuario no puede organizar', 403);
        }
        return DB::transaction(function () use ($jornada) {
            // Bloquea la jornada para que un doble toque no arme dos desempates
            $jornada = Jornada::lockForUpdate()->find($jornada->id);
            if ($jornada->estado !== 'en_juego') {
                return $this->errorResponse('Esta partida no se está jugando', 422);
            }
            if (!$jornada->partidos()->exists()) {
                return $this->errorResponse('Esta partida no es un torneo', 422);
            }
            if ($jornada->partidos()->whereIn('estado', ['pendiente', 'en_juego'])->exists()) {
                return $this->errorResponse('Todavía quedan partidos por jugar', 422);
            }
            if ($jornada->primeros()->count() < 2) {
                return $this->errorResponse('No hay empate', 422);
            }
            Partido::desempatar($jornada);
            return $this->successResponse($jornada->partidos()->with('equipoA:id,nombre', 'equipoB:id,nombre')->get(), 'Desempate armado', 201);
        });
    }

    // Quien organiza termina el partido que se está jugando. Si están iguales, queda empatado.
    public function terminar(Request $req){
        $partido = Partido::findOrFail($req->route('id'));
        if (!$req->user()->can('organizar', $partido->jornada)) {
            return $this->errorResponse('Usuario no puede organizar', 403);
        }
        return DB::transaction(function () use ($partido) {
            $partido = Partido::lockForUpdate()->find($partido->id);
            if ($partido->jornada->estado !== 'en_juego' || $partido->estado !== 'en_juego') {
                return $this->errorResponse('Este partido no se está jugando', 422);
            }
            $partido->cerrar();
            return $partido->fresh();
        });
    }
}
