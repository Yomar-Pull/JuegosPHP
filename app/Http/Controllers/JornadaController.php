<?php

namespace App\Http\Controllers;

use App\Http\Requests\CrearJornadaRequest;
use Illuminate\Http\Request;
use App\Models\Jornada;
use Illuminate\Support\Str;
use App\Models\Juego;
use App\Models\Voto;
use App\Models\Equipo;
use App\Models\Inscripcion;
use App\Models\Participante;
use App\Policies\JornadaPolicy;
use App\Traits\ApiResponse;
use Illuminate\Support\Facades\Gate;
class JornadaController extends Controller
{
    use ApiResponse;
    public function iniciar(Request $req){
        $idJornada = $req -> route('id');
        
        //buscar jornada para iniciarla
        $jornada = Jornada::findOrFail($idJornada);
        if(!$req->user()->can('organizar', $jornada)){
            return $this->errorResponse('Usuario no puede organizar', 403);
        }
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

    public function crearJornada(CrearJornadaRequest $req){
        $datos = $req->validated();
        $datos['codigo_acceso'] = Str::upper(Str::random(6));
        $JornadaCreada= Jornada::create($datos);

        //Al crear jornada el que crea es organizador de la jornada
        $user =$req->user();
        $participante = Participante::create([
            'nombre' => $user->username,
            'user_id' => $user->id,
        ]);
        Inscripcion::create([
            'jornada_id' => $JornadaCreada->id,
            'participante_id' => $participante->id,
            'rol' => 'organizador'
        ]);

        return $this->successResponse($JornadaCreada, "Jornada creada exitosamente", 201);
    }

    public function verJornada(Request $req){
        $idJornada = $req -> route('id');
        return Jornada::findOrFail($idJornada);
    }

    public function sortearJuego(Request $req){
        $idJornada = $req->route('id');
        $jornada = Jornada::findOrFail($idJornada);
        if(!$req->user()->can('organizar', $jornada)){
            return $this->errorResponse('Usuario no puede organizar', 403);
        }
        $juego = Juego::where('disponible', true)->inRandomOrder()->firstOrFail();
        $jornada->juego_id = $juego->id;
        $jornada->save();

        return $juego;
    }

    public function elegirPorVotos(Request $req){
        $idJornada = $req->route('id');
        $jornada = Jornada::findOrFail($idJornada);
        if(!$req->user()->can('organizar', $jornada)){
            return $this->errorResponse('Usuario no puede organizar', 403);
        }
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
