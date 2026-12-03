<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Equipo;
use App\Models\Puntaje;
use App\Models\Jornada;
class PuntajeController extends Controller
{
    public function punto(Request $req, $id){
        $equipo = Equipo::findOrFail($id);
        $jornada = Jornada::findOrFail($equipo->jornada_id);
        // Si ya terminó, no deja cambiar los puntos
        if ($jornada->estado === 'finalizada') {
            return response()->json(['message' => 'Esta jornada ya terminó'], 422);
        }
        $datos = $req->validate([
            'valor' => 'required|numeric|min:0|max:9999',
        ]);
        return Puntaje::updateOrCreate(
            ['equipo_id' => $equipo->id],
            ['valor' => $datos['valor']]
        );
    }
    public function marcador($id){
        $jornada = Jornada::findOrFail($id);
        return Equipo::where('jornada_id', $jornada->id)->with('puntaje', 'participantes')->get();
    }
}
