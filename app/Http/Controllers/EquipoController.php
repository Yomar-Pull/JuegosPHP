<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Equipo;
use App\Models\Jornada;
use App\Traits\ApiResponse;

class EquipoController extends Controller
{
    use ApiResponse;
    public function crearEquipo(Request $req){
        $idJornada = $req -> route('id');
        $jornada = Jornada::findOrFail($idJornada);
        if(!$req->user()->can('organizar', $jornada)){
            return $this->errorResponse('Usuario no puede organizar', 403);
        }
        $datos = $req->validate([
            'nombre' => 'required|string|max:25',
        ]);
        $repetido = Equipo::where('jornada_id', $jornada->id)
            ->where('nombre', $datos['nombre'])
            ->exists();
        if ($repetido) {
            return $this->errorResponse("Ese equipo ya existe en la partida", 422);
        }
        $datos['jornada_id'] = $jornada->id;    
        $equipoCreado=Equipo::create($datos);
        return $this->successResponse($equipoCreado, "Equipo creado correctamente",201);
    }

    // Pone a una persona inscrita en un equipo. Solo quien organiza y antes de iniciar.
    public function agregarParticipante(Request $req){
        $id = $req -> route('id');
        $equipo = Equipo::findOrFail($id);
        $jornada = $equipo->jornada;
        if(!$req->user()->can('organizar', $jornada)){
            return $this->errorResponse('Usuario no puede organizar', 403);
        }
        if ($jornada->estado !== 'creada') {
            return $this->errorResponse("Esta jornada ya empezo o terminó", 422);
        }
        $datos = $req->validate([
            'participante_id' => 'required|integer|exists:inscripciones,participante_id,jornada_id,' . $equipo->jornada_id,
        ]);
        // Ya esta en otro equipo de esta jornada?
        $otroEquipo = Equipo::where('jornada_id', $equipo->jornada_id)
            ->where('id', '!=', $equipo->id)
            ->whereHas('participantes', function ($consulta) use ($datos) {
                $consulta->where('participantes.id', $datos['participante_id']);
            })
            ->exists();

        if ($otroEquipo) {
            return $this->errorResponse("Esta persona ya tiene equipo", 422);
        }
        $equipo->participantes()->syncWithoutDetaching([$datos['participante_id']]);
        $agregado= $equipo->participantes;
        return $this->successResponse($agregado,"Participante agregado",200);
    }

    // Saca a una persona de un equipo. Solo quien organiza y antes de iniciar.
    // La persona sigue inscrita en la jornada, solo queda sin equipo.
    public function quitarParticipante(Request $req){
        $equipo = Equipo::findOrFail($req->route('id'));
        $jornada = $equipo->jornada;
        if(!$req->user()->can('organizar', $jornada)){
            return $this->errorResponse('Usuario no puede organizar', 403);
        }
        if ($jornada->estado !== 'creada') {
            return $this->errorResponse("Esta jornada ya empezo o terminó", 422);
        }
        $participanteId = $req->route('participante');
        if (!$equipo->participantes()->where('participantes.id', $participanteId)->exists()) {
            return $this->errorResponse("Esa persona no está en este equipo", 422);
        }
        $equipo->participantes()->detach($participanteId);
        return $this->successResponse($equipo->participantes, "Participante quitado del equipo", 200);
    }

    // Borra un equipo sin jugadores. Solo quien organiza y antes de iniciar:
    // antes de iniciar el equipo todavía no tiene puntaje, bolas ni partidos.
    public function borrarEquipo(Request $req){
        $equipo = Equipo::findOrFail($req->route('id'));
        $jornada = $equipo->jornada;
        if(!$req->user()->can('organizar', $jornada)){
            return $this->errorResponse('Usuario no puede organizar', 403);
        }
        if ($jornada->estado !== 'creada') {
            return $this->errorResponse("Esta jornada ya empezo o terminó", 422);
        }
        if ($equipo->participantes()->exists()) {
            return $this->errorResponse("El equipo todavía tiene jugadores. Quítalos primero", 422);
        }
        $equipo->delete();
        return $this->successResponse(null, "Equipo borrado", 200);
    }

    public function repartir(Request $req){
        $idJornada = $req -> route('id');
        $jornada = Jornada::findOrFail($idJornada);
        if(!$req->user()->can('organizar', $jornada)){
            return $this->errorResponse('Usuario no puede organizar', 403);
        }
        if ($jornada->estado !== 'creada') {
            return $this->errorResponse("Esta jornada ya empezo o terminó", 422);
        }
        $equipos = Equipo::where('jornada_id', $jornada->id)->get();
        if ($equipos->isEmpty()) {
            return $this->errorResponse("Primero crea los equipos", 422);
        }
        foreach ($equipos as $equipo) {
            $equipo->participantes()->detach();
        }
        foreach ($jornada->participantes->shuffle () as $turno => $persona) {
            $equipo = $equipos[$turno % $equipos->count()];
            $equipo->participantes()->attach($persona->id);
        }
        $equiposrepartidos= $equipos->load('participantes');
        return $this->successResponse($equiposrepartidos, "Equipos repartidos",200);
    }
}
