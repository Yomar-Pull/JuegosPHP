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
        $repetido = Equipo::where('jornada_id', $jornada->id)
            ->where('nombre', $datos['nombre'])
            ->exists();
        if ($repetido) {
            return response()->json(['message' => 'Ese equipo ya existe en la partida'], 422);
        }
        $datos['jornada_id'] = $jornada->id;    
        return Equipo::create($datos);
    }
    public function agregarParticipante(Request $req, $id){
        $equipo = Equipo::findOrFail($id);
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
            return response()->json(['message' => 'Esta persona ya tiene equipo'], 422);
        }
        $equipo->participantes()->syncWithoutDetaching([$datos['participante_id']]);
        return $equipo->participantes;
    }
    public function repartir($id){
        $jornada = Jornada::findOrFail($id);
        if ($jornada->estado !== 'creada') {
            return response()->json(['message' => 'Esta jornada ya empezo o terminó'], 422);
        }
        $equipos = Equipo::where('jornada_id', $jornada->id)->get();
        if ($equipos->isEmpty()) {
            return response()->json(['message' => 'Primero crea los equipos'], 422);
        }
        foreach ($equipos as $equipo) {
            $equipo->participantes()->detach();
        }
        foreach ($jornada->participantes->shuffle () as $turno => $persona) {
            $equipo = $equipos[$turno % $equipos->count()];
            $equipo->participantes()->attach($persona->id);
        }
        return $equipos->load('participantes');
    }
}
