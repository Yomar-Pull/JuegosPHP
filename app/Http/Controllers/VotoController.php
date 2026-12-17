<?php

namespace App\Http\Controllers;

use App\Http\Requests\votarRequest;
use Illuminate\Http\Request;
use App\Models\Jornada;
use App\Models\Voto;
use App\Traits\ApiResponse;

class VotoController extends Controller{
    Use ApiResponse;
    public function votar(votarRequest $req){
        //Busca la jornada
        $idJornada = $req->route('id');
        $jornada = Jornada::findOrFail($idJornada);
        // El juego se elige antes de empezar
        if ($jornada->estado !== 'creada') {
            return $this->errorResponse('La partida ya empezó', 422);
        }
        if ($jornada->metodo_seleccion === 'sorteo') {
            return $this->errorResponse('En esta jornada el juego se elige por sorteo', 422);
        }
        if (!$jornada->votacion_abierta) {
            return $this->errorResponse('La votación está cerrada', 422);
        }
        $datos = $req->validated();
        $yaVoto = Voto::where('jornada_id', $jornada->id)
        ->where('participante_id', $datos['participante_id'])
        ->exists();

        if ($yaVoto) {
            return $this->errorResponse('Ya votaste en esta jornada', 422);
        }
        $datos['jornada_id'] = $jornada->id;
        return Voto::create($datos);
    }
    public function contarVotos(Request $req){
        $idJornada = $req->route('id');
        $jornada = Jornada::findOrFail($idJornada);
        $votos = Voto::where('jornada_id', $jornada->id)->get();
        return $votos->countBy('juego_id');
    }
}
