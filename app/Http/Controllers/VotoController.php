<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Jornada;
use App\Models\Voto;
class VotoController extends Controller{
    public function votar(Request $req, $id){
        //Busca la jornada
        $jornada = Jornada::findOrFail($id);
        $datos = $req->validate([
            'participante_id' => 'required|integer|exists:inscripciones,participante_id,jornada_id,' . $jornada->id,
            'juego_id' => 'required|integer|exists:juegos,id,disponible,1',
        ]);
        $yaVoto = Voto::where('jornada_id', $jornada->id)
        ->where('participante_id', $datos['participante_id'])
        ->exists();

        if ($yaVoto) {
            return response()->json(['message' => 'Ya votaste en esta jornada'], 422);
        }
        $datos['jornada_id'] = $jornada->id;
        return Voto::create($datos);
    }
    public function contarVotos($id){
        $jornada = Jornada::findOrFail($id);
        $votos = Voto::where('jornada_id', $jornada->id)->get();
        return $votos->countBy('juego_id');
    }
}
