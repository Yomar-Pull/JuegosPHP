<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Equipo;
use App\Models\Puntaje;
use App\Models\Jornada;
use App\Traits\ApiResponse;
use App\Models\HistorialPuntaje;
use Illuminate\Support\Facades\DB;
class PuntajeController extends Controller
{
    Use ApiResponse;
    public function punto(Request $req){
        $equipo = Equipo::findOrFail($req->route('id'));
        $jornada = Jornada::findOrFail($equipo->jornada_id);
        // Solo se anota mientras se juega
        if ($jornada->estado !== 'en_juego'){
            return $this->errorResponse('Solo se puede anotar mientras se juega', 422);
        }
        //revisamos el policy para ver si puede puntuar
        if (!$req->user()->can('puntuar', $jornada)) {
            return $this->errorResponse('No puedes anotar puntos en esta partida', 403);
        }
        $datos = $req->validate([
            'valor' => 'required|numeric|min:0|max:9999',
        ]);
        return DB::transaction(function () use ($equipo, $datos, $req) {
            $puntaje = Puntaje::lockForUpdate()->firstOrNew(['equipo_id' => $equipo->id]);
            $anterior = $puntaje->valor ?? 0;
            $puntaje->valor = $datos['valor'];
            $puntaje->save();
            HistorialPuntaje::create([
                'puntaje_id' => $puntaje->id,
                'user_id' => $req->user()->id,
                'valor_anterior' => $anterior,
                'valor_nuevo' => $datos['valor'],
            ]);
            return $puntaje;
        });
    }
    public function marcador(Request $req){
        $id = $req->route('id');
        $jornada = Jornada::findOrFail($id);
        return Equipo::where('jornada_id', $jornada->id)->with('puntaje', 'participantes')->get();
    }
    public function historialPuntajes(Request $req){
        $jornada = Jornada::findOrFail($req->route('id'));
        return HistorialPuntaje::whereHas('puntaje.equipo', function ($q) use ($jornada) {
                $q->where('jornada_id', $jornada->id);
            })
            ->with('user:id,username', 'puntaje.equipo:id,nombre')
            ->orderByDesc('id')
            ->get();
    }
    

}
