<?php

namespace App\Http\Controllers;

use App\Http\Requests\UnirseParticipanteRequest;
use Illuminate\Http\Request;
use App\Models\Inscripcion;
use App\Models\Jornada;
use App\Models\Participante;
use App\Traits\ApiResponse;

class ParticipanteController extends Controller {
    use ApiResponse;
    public function unirse(UnirseParticipanteRequest $req){
        $codigoAcceso = $req->route('codigo');
        $datos = $req->validated();
        //Busca la jornada
        $jornada = Jornada::where('codigo_acceso', $codigoAcceso)->firstOrFail();
        if ($jornada->estado !== 'creada') {
            return $this->errorResponse('Esta partida ya empezó o termino', 422);
        }
        $repetido = $jornada->participantes()
            ->where('participantes.nombre', $datos['nombre'])
            ->exists();
        if ($repetido) {
            return $this->errorResponse('Ese nombre ya está en la partida', 422);
        }
        $datos['user_id'] = $req->user('sanctum')?->id;
        // Guarda 
        $participante = Participante::create($datos);
        Inscripcion::create([
            'jornada_id' => $jornada->id,
            'participante_id' => $participante->id,
        ]);
        return $participante;
    }
    public function listarParticipantes(Request $req){
        $idJornada = $req -> route('id');
        $jornada = Jornada::findOrFail($idJornada);
        return $jornada->participantes;
    }
}
