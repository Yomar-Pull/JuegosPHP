<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Inscripcion;
use App\Models\Jornada;
use App\Models\Participante;
class ParticipanteController extends Controller {
    public function unirse(Request $req, $codigo){
        //Revisa el nombre
        $datos = $req->validate([
            'nombre' => 'required|string|max:255',
            'personaje' => 'sometimes|required|in:normal,gorra,lentes,corona,audifonos,bandana',
        ]);
        //Busca la jornada
        $jornada = Jornada::where('codigo_acceso', $codigo)->firstOrFail();
        $repetido = $jornada->participantes()
            ->where('participantes.nombre', $datos['nombre'])
            ->exists();
        if ($repetido) {
            return response()->json(['message' => 'Ese nombre ya está en la partida'], 422);
        }
        // Guarda a la persona
        $participante = Participante::create($datos);
        Inscripcion::create([
            'jornada_id' => $jornada->id,
            'participante_id' => $participante->id,
        ]);
        return $participante;
    }
    public function listarParticipantes($id){
        $jornada = Jornada::findOrFail($id);
        return $jornada->participantes;
    }
}
