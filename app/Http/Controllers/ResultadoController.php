<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Equipo;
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
        $equipos = Equipo::where('jornada_id', $jornada->id)->pluck('id');
        $puntajes = Puntaje::whereIn('equipo_id', $equipos)->get();

        if ($puntajes->isEmpty()) {
            return $this->errorResponse('Todavía no hay puntos', 422);
            }
        $ganadores = $puntajes->where('valor', $puntajes->max('valor'));
        $ganador = null;
        if ($ganadores->count() === 1) {
            $ganador = $ganadores->first()->equipo_id;
        }
        Puntaje::whereIn('equipo_id', $equipos)->update(['bloqueado' => true]);
        $jornada->estado = 'finalizada';
        $jornada->save();

        return Resultado::create([
            'jornada_id' => $jornada->id,
            'equipo_ganador_id' => $ganador,
        ]);
    }
    public function historial(){
        return Resultado::with('jornada', 'ganador')->get();
    }
}
