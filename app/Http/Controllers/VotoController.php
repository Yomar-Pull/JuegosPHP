<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Jornada;
use App\Models\Voto;
use App\Traits\ApiResponse;

class VotoController extends Controller{
    Use ApiResponse;
    public function votar(Request $req){
        //Busca la jornada
        $idJornada = $req->route('id');
        $jornada = Jornada::findOrFail($idJornada);
        $datos = $req->validate([
            'participante_id' => 'required|integer|exists:inscripciones,participante_id,jornada_id,' . $jornada->id,
            'juego_id' => 'required|integer|exists:juegos,id,disponible,1',
        ]);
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
