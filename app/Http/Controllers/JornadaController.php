<?php

namespace App\Http\Controllers;
use Illuminate\Http\Request;
use App\Models\Jornada;
use Illuminate\Support\Str;
use App\Models\Juego;
use App\Models\Voto;
use App\Models\Equipo;
use App\Traits\ApiResponse;

class JornadaController extends Controller
{
    use ApiResponse;
    public function iniciar(Request $req){
        $idJornada = $req -> route('id');
        $jornada = Jornada::findOrFail($idJornada);
        if ($jornada->estado !== 'creada') {
            return $this->errorResponse('Esta jornada ya empezó o terminó', 422);
        }
        $inscritos = $jornada->participantes()->count();
        $conEquipo = Equipo::where('jornada_id', $jornada->id)
            ->withCount('participantes')
            ->get()
            ->sum('participantes_count');
        if ($inscritos === 0 || $inscritos !== $conEquipo) {
            return $this->errorResponse('Todos deben tener equipo', 422);
        }
        $jornada->estado = 'en_juego';
        $jornada->save();
        return $jornada;
    }
    public function listarJornadas(){
        return Jornada::all();
    }
    public function crearJornada(Request $req){
        $datos = $req->validate([
            'nombre' => 'required|string|max:255',
            'metodo_seleccion' => 'nullable|in:votacion,sorteo',
        ]);
        $datos['codigo_acceso'] = Str::upper(Str::random(6));
        $JornadaCreada= Jornada::create($datos);
        return $this->successResponse($JornadaCreada, "Jornada creada exitosamente", 201);
    }
    public function verJornada(Request $req){
        $idJornada = $req -> route('id');
        return Jornada::findOrFail($idJornada);
    }
    public function sortearJuego(Request $req){
        $idJornada = $req->route('id');
        $jornada = Jornada::findOrFail($idJornada);
        $juego = Juego::where('disponible', true)->inRandomOrder()->firstOrFail();
        $jornada->juego_id = $juego->id;
        $jornada->save();

        return $juego;
    }
    public function elegirPorVotos(Request $req){
        $idJornada = $req->route('id');
        $jornada = Jornada::findOrFail($idJornada);
        // Busca el juego con más votos (o los empatados)
        $ganadores = Voto::where('jornada_id', $jornada->id)->get()->mode('juego_id');
        if ($ganadores === null) {
            return $this->errorResponse('Todavía no hay votos', 422);
        }
        // Elige uno y lo guarda
        $jornada->juego_id = collect($ganadores)->random();
        $jornada->save();

        return $jornada;
        
    }
}
