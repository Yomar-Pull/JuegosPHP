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
    // Todos contra todos: el equipo de la bola la pierde. Bola 8: el equipo de la bola la metió.
    // Marcar puede quien anota; devolverla es corregir, y eso solo lo hace quien organiza.
    public function marcarBola(Request $req){
        $bola = Bola::findOrFail($req->route('id'));
        $jornada = Jornada::findOrFail($bola->jornada_id);
        $datos = $req->validate([
            'perdida' => 'required|boolean',
            // Bola 8: quien mete la 8 dice de qué equipo es
            'equipo_id' => 'nullable|integer',
        ]);
        $perdida = (bool) $datos['perdida'];
        $esLaOcho = $jornada->esBola8() && $bola->numero === Bola::OCHO;
        // Meter la 8 termina la partida. Si se marcó por error, devolverla la abre otra vez.
        $reabre = $jornada->estado === 'finalizada' && $esLaOcho && $bola->perdida && !$perdida;
        if ($jornada->estado !== 'en_juego' && !$reabre) {
            return $this->errorResponse('Solo se puede marcar mientras se juega', 422);
        }
        if ($perdida && !$req->user()->can('puntuar', $jornada)) {
            return $this->errorResponse('No puedes anotar en esta partida', 403);
        }
        if (!$perdida && !$req->user()->can('organizar', $jornada)) {
            return $this->errorResponse('Solo quien organiza puede corregir una bola', 403);
        }
        // Bola 8: la 8 solo entra cuando el equipo ya metió todas las suyas, y ese equipo gana
        $equipo = $esLaOcho && $perdida ? $jornada->equipos()->find($datos['equipo_id'] ?? null) : null;
        if ($esLaOcho && $perdida && !$equipo) {
            return $this->errorResponse('Falta decir qué equipo metió la 8', 422);
        }
        if ($equipo?->bolas()->where('perdida', false)->exists()) {
            return $this->errorResponse('La 8 va al final: primero hay que meter todas las bolas del equipo', 422);
        }
        return DB::transaction(function () use ($bola, $perdida, $req, $jornada, $esLaOcho, $equipo, $reabre) {
            // Se vuelve a leer bloqueada: si dos personas marcan la misma bola a la vez, la segunda ve el cambio
            $bola = Bola::lockForUpdate()->findOrFail($bola->id);
            if ($bola->perdida === $perdida) {
                return $this->errorResponse($perdida ? 'Esa bola ya se marcó' : 'Esa bola ya está en la mesa', 422);
            }
            // La 8 pasa a ser del equipo que la metió. Si se corrige, vuelve a no ser de nadie.
            $bola->update($esLaOcho ? ['perdida' => $perdida, 'equipo_id' => $equipo?->id] : ['perdida' => $perdida]);
            HistorialBola::create([
                'bola_id' => $bola->id,
                'user_id' => $req->user()->id,
                'perdida' => $perdida,
            ]);
            if ($reabre) {
                $jornada->reabrir();
            }
            Bola::recontar($jornada);
            if ($equipo) {
                $jornada->terminar();
            }
            return $bola;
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
