<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Equipo;
use App\Models\Puntaje;
use App\Models\Jornada;
use App\Traits\ApiResponse;
use App\Models\HistorialPuntaje;
use App\Models\Inscripcion;
use App\Models\Bola;
use App\Models\HistorialBola;
use Illuminate\Support\Facades\DB;
class PuntajeController extends Controller
{
    Use ApiResponse;
    public function punto(Request $req){
        $equipo = Equipo::findOrFail($req->route('id'));
        $jornada = Jornada::findOrFail($equipo->jornada_id);
        // Solo se anota mientras se juega
        if ($jornada->estado !== 'en_juego'){
            return $this->errorResponse('Solo se puede anotar mientras se juega', 422);
        }
        //revisamos el policy para ver si puede puntuar
        if (!$req->user()->can('puntuar', $jornada)) {
            return $this->errorResponse('No puedes anotar puntos en esta partida', 403);
        }
        // En billar el puntaje son las bolas que quedan: cambia solo al marcar bolas
        if ($jornada->esBillar()) {
            return $this->errorResponse('En billar se marcan las bolas', 422);
        }
        // En el torneo el puntaje son los partidos ganados: los puntos se anotan en cada partido
        if ($jornada->partidos()->exists()) {
            return $this->errorResponse('En el torneo los puntos se anotan en cada partido', 422);
        }
        $datos = $req->validate([
            'valor' => 'required|numeric|min:0|max:9999',
        ]);
        return DB::transaction(function () use ($equipo, $datos, $req) {
            $puntaje = Puntaje::lockForUpdate()->firstOrNew(['equipo_id' => $equipo->id]);
            $anterior = $puntaje->valor ?? 0;
            $puntaje->valor = $datos['valor'];
            $puntaje->save();
            HistorialPuntaje::create([
                'puntaje_id' => $puntaje->id,
                'user_id' => $req->user()->id,
                'valor_anterior' => $anterior,
                'valor_nuevo' => $datos['valor'],
            ]);
            return $puntaje;
        });
    }
    public function marcador(Request $req){
        $id = $req->route('id');
        $jornada = Jornada::findOrFail($id);
        return Equipo::where('jornada_id', $jornada->id)->with('puntaje', 'participantes')->get();
    }
    public function historialPuntajes(Request $req){
        $jornada = Jornada::findOrFail($req->route('id'));
        return HistorialPuntaje::whereHas('puntaje.equipo', function ($q) use ($jornada) {
                $q->where('jornada_id', $jornada->id);
            })
            ->with('user:id,username', 'puntaje.equipo:id,nombre')
            ->orderByDesc('id')
            ->get();
    }
    public function cambiarPermiso(Request $req){
        $jornada = Jornada::findOrFail($req->route('id'));
        if (!$req->user()->can('organizar', $jornada)) {
            return $this->errorResponse('Usuario no puede organizar', 403);
        }
        if ($jornada->estado === 'finalizada') {
            return $this->errorResponse('Esta jornada ya terminó', 422);
        }
        $datos = $req->validate([
            'puede_puntuar' => 'required|boolean',
        ]);
        $inscripcion = Inscripcion::where('jornada_id', $jornada->id)
            ->where('participante_id', $req->route('participante'))
            ->firstOrFail();
        if ($inscripcion->rol === 'organizador') {
            return $this->errorResponse('Quien organiza siempre puede anotar', 422);
        }
        $inscripcion->update(['puede_puntuar' => $datos['puede_puntuar']]);
        return $this->successResponse($inscripcion, 'Permiso actualizado');
    }

    // Billar: marca una bola (perdida: true) o la devuelve a la mesa (perdida: false).
    // Todos contra todos: el equipo de la bola la pierde. Cuando solo un equipo conserva bolas, la partida termina y ese equipo gana.
    // Bola 8: el equipo de la bola la metió. Mientras la mesa está abierta, quien mete la primera bola dice de qué equipo es,
    // y con eso se reparten las lisas y las rayadas. La 8 va al final y quien la mete gana.
    // Marcar puede quien anota; devolverla es corregir, y eso solo lo hace quien organiza.
    public function marcarBola(Request $req){
        $bola = Bola::findOrFail($req->route('id'));
        $jornada = Jornada::findOrFail($bola->jornada_id);
        $datos = $req->validate([
            'perdida' => 'required|boolean',
            // Bola 8: quien mete la 8, o la primera bola con la mesa abierta, dice de qué equipo es
            'equipo_id' => 'nullable|integer',
        ]);
        $perdida = (bool) $datos['perdida'];
        $esLaOcho = $jornada->esBola8() && $bola->numero === Bola::OCHO;
        // Una partida terminada solo se abre al corregir: devolver la 8 en bola 8, o cualquier bola en todos contra todos
        $reabre = $jornada->estado === 'finalizada' && $bola->perdida && !$perdida && ($esLaOcho || !$jornada->esBola8());
        if ($jornada->estado !== 'en_juego' && !$reabre) {
            return $this->errorResponse('Solo se puede marcar mientras se juega', 422);
        }
        if ($perdida && !$req->user()->can('puntuar', $jornada)) {
            return $this->errorResponse('No puedes anotar en esta partida', 403);
        }
        if (!$perdida && !$req->user()->can('organizar', $jornada)) {
            return $this->errorResponse('Solo quien organiza puede corregir una bola', 403);
        }
        // Bola 8: hay que saber qué equipo la metió si es la 8 o si todavía no hay grupos
        $abierta = $jornada->esBola8() && !$esLaOcho && $bola->equipo_id === null;
        $equipo = null;
        if ($perdida && ($esLaOcho || $abierta)) {
            $equipo = $jornada->equipos()->find($datos['equipo_id'] ?? null);
            if (!$equipo) {
                return $this->errorResponse($esLaOcho ? 'Falta decir qué equipo metió la 8' : 'Falta decir qué equipo metió la bola', 422);
            }
        }
        // La 8 solo entra cuando el equipo ya tiene grupo y metió todas sus bolas
        if ($esLaOcho && $perdida && (Bola::mesaAbierta($jornada) || $equipo->bolas()->where('perdida', false)->exists())) {
            return $this->errorResponse('La 8 va al final: primero hay que meter todas las bolas del equipo', 422);
        }
        return DB::transaction(function () use ($bola, $perdida, $req, $jornada, $esLaOcho, $equipo, $reabre) {
            // Se vuelve a leer bloqueada: si dos personas marcan la misma bola a la vez, la segunda ve el cambio
            $bola = Bola::lockForUpdate()->findOrFail($bola->id);
            if ($bola->perdida === $perdida) {
                return $this->errorResponse($perdida ? 'Esa bola ya se marcó' : 'Esa bola ya está en la mesa', 422);
            }
            // Bola 8 con la mesa abierta: esta primera bola decide quién tiene las lisas y quién las rayadas
            if (!$esLaOcho && $equipo && Bola::mesaAbierta($jornada)) {
                Bola::darGrupos($jornada, $equipo, $bola->numero);
            }
            // La 8 pasa a ser del equipo que la metió. Si se corrige, vuelve a no ser de nadie.
            $bola->update($esLaOcho ? ['perdida' => $perdida, 'equipo_id' => $equipo?->id] : ['perdida' => $perdida]);
            HistorialBola::create([
                'bola_id' => $bola->id,
                'user_id' => $req->user()->id,
                'perdida' => $perdida,
            ]);
            if ($jornada->esBola8() && !$esLaOcho && !$perdida) {
                Bola::abrirMesaSiNoHayMetidas($jornada);
            }
            if ($reabre) {
                $jornada->reabrir();
            }
            Bola::recontar($jornada);
            $ganaConLaOcho = $esLaOcho && $equipo;
            $quedaUnEquipo = !$jornada->esBola8() && Bola::equiposConBolas($jornada) <= 1;
            if ($jornada->estado === 'en_juego' && ($ganaConLaOcho || $quedaUnEquipo)) {
                $jornada->terminar();
            }
            return $bola->fresh();
        });
    }

    // Billar: todas las bolas de la jornada en orden, con su equipo, si se perdió y quién la marcó (lo más nuevo primero)
    public function bolas(Request $req){
        $jornada = Jornada::findOrFail($req->route('id'));
        return Bola::where('jornada_id', $jornada->id)
            ->with([
                'historial' => fn ($q) => $q->orderByDesc('id'),
                'historial.user:id,username',
            ])
            ->orderBy('numero')
            ->get();
    }
}
