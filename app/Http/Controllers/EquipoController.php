<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Equipo;
use App\Models\Jornada;
class EquipoController extends Controller
{
    public function crearEquipo(Request $req, $id){
        $jornada = Jornada::findOrFail($id);
        $datos = $req->validate([
            'nombre' => 'required|string|max:25',
        ]);
        $datos['jornada_id'] = $jornada->id;    
        return Equipo::create($datos);
    }
    public function agregarParticipante(Request $req, $id){
        $equipo = Equipo::findOrFail($id);
        $datos = $req->validate([
            'participante_id' => 'required|integer|exists:inscripciones,participante_id,jornada_id,' . $equipo->jornada_id,
        ]);
        $equipo->participantes()->syncWithoutDetaching([$datos['participante_id']]);
        return $equipo->participantes;
    }
}
