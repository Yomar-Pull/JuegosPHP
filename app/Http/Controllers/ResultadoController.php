<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Jornada;
use App\Models\Puntaje;
use App\Models\Resultado;
use App\Traits\ApiResponse;

class ResultadoController extends Controller
{
    Use ApiResponse;
    public function finalizar(Request $req){
        $idJornada = $req->route('id');
        $jornada = Jornada::findOrFail($idJornada);
        if(!$req->user()->can('organizar', $jornada)){
                    return $this->errorResponse('Usuario no puede organizar', 403);
                }
        if ($jornada->estado !== 'en_juego') {
            return $this->errorResponse('Esta partida no se esta jugando', 422);
        }
        if (!Puntaje::whereIn('equipo_id', $jornada->equipos()->pluck('id'))->exists()) {
            return $this->errorResponse('Todavía no hay puntos', 422);
        }
        return $jornada->terminar();
    }
    // Las partidas terminadas, la más nueva primero. Cada una trae su juego y sus equipos
    // con puntaje y participantes, para que el front no tenga que pedir el marcador de cada una.
    public function historial(){
        return Resultado::with([
            'jornada.juego',
            'jornada.equipos' => fn ($consulta) => $consulta->orderBy('id'),
            'jornada.equipos.puntaje',
            'jornada.equipos.participantes',
            'ganador',
        ])->orderByDesc('id')->get();
    }
}
