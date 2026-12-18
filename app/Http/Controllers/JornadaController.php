<?php

namespace App\Http\Controllers;

use App\Http\Requests\CrearJornadaRequest;
use Illuminate\Http\Request;
use App\Models\Jornada;
use Illuminate\Support\Str;
use App\Models\Juego;
use App\Models\Voto;
use App\Models\Bola;
use App\Models\Partido;
use Illuminate\Support\Facades\DB;
use App\Models\Inscripcion;
use App\Models\Participante;
use App\Traits\ApiResponse;
class JornadaController extends Controller
{
    use ApiResponse;
    public function iniciar(Request $req){
        $jornada = Jornada::findOrFail($req->route('id'));
        if(!$req->user()->can('organizar', $jornada)){
            return $this->errorResponse('Usuario no puede organizar', 403);
        }
        if ($jornada->estado !== 'creada') {
            return $this->errorResponse('Esta jornada ya empezó o terminó', 422);
        }
        if (!$jornada->todosTienenEquipo()) {
            return $this->errorResponse('Todos deben tener equipo', 422);
        }
        $esBillar = $jornada->esBillar();
        $equipos = $jornada->equipos()->count();
        if ($esBillar && ($equipos < 2 || $equipos > Bola::TOTAL)) {
            return $this->errorResponse('En billar se juega con 2 a ' . Bola::TOTAL . ' equipos', 422);
        }
        if ($esBillar && $jornada->esBola8() && $equipos !== 2) {
            return $this->errorResponse('Bola 8 se juega entre 2 equipos', 422);
        }
        if (!$esBillar && $equipos < 2) {
            return $this->errorResponse('Se necesitan al menos 2 equipos', 422);
        }
        // Todo o nada: si falla al crear una bola o un partido, la jornada no empieza
        DB::transaction(function () use ($jornada, $esBillar) {
            if ($esBillar) {
                Bola::repartir($jornada);
            } else {
                // Los demás juegos son un torneo de todos contra todos
                Partido::armar($jornada);
            }
            $jornada->update(['estado' => 'en_juego']);
        });
        return $jornada;
    }

    public function listarJornadas(){
        return Jornada::all();
    }

    public function crearJornada(CrearJornadaRequest $req){
        $datos = $req->safe()->only(['nombre', 'metodo_seleccion']);
        $datos['codigo_acceso'] = Str::upper(Str::random(6));
        $JornadaCreada= Jornada::create($datos);

        //Al crear jornada el que crea es organizador de la jornada, con el nombre y el oso que eligió
        $user =$req->user();
        $participante = Participante::create([
            'nombre' => trim($req->validated('apodo') ?? '') ?: $user->username,
            'personaje' => $req->validated('personaje') ?? 'normal',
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
        if ($jornada->estado !== 'creada') {
            return $this->errorResponse('La partida ya empezó', 422);
        }
        if ($jornada->metodo_seleccion === 'votacion') {
            return $this->errorResponse('En esta jornada el juego se elige por votación', 422);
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
        if ($jornada->estado !== 'creada') {
            return $this->errorResponse('La partida ya empezó', 422);
        }
        if ($jornada->metodo_seleccion === 'sorteo') {
            return $this->errorResponse('En esta jornada el juego se elige por sorteo', 422);
        }
        // Busca el juego con más votos (o los empatados)
        $ganadores = Voto::where('jornada_id', $jornada->id)->get()->mode('juego_id');
        if ($ganadores === null) {
            return $this->errorResponse('Todavía no hay votos', 422);
        }
        // Elige uno, lo guarda y cierra la votación
        $jornada->juego_id = collect($ganadores)->random();
        $jornada->votacion_abierta = false;
        $jornada->save();

        return $jornada;
        
    }

    // Quien organiza elige cómo se decide el juego: "votacion" o "sorteo".
    // Mientras no elige (null), se puede votar y también sortear.
    public function cambiarMetodoSeleccion(Request $req){
        $jornada = Jornada::findOrFail($req->route('id'));
        if(!$req->user()->can('organizar', $jornada)){
            return $this->errorResponse('Usuario no puede organizar', 403);
        }
        if ($jornada->estado !== 'creada') {
            return $this->errorResponse('La partida ya empezó', 422);
        }
        $datos = $req->validate([
            'metodo_seleccion' => 'required|in:votacion,sorteo',
        ]);
        $jornada->update(['metodo_seleccion' => $datos['metodo_seleccion']]);
        return $this->successResponse($jornada, 'Método de selección actualizado');
    }

    // Quien organiza abre o cierra la votación. Al abrirla otra vez, los votos que ya había se quedan.
    public function cambiarVotacionAbierta(Request $req){
        $jornada = Jornada::findOrFail($req->route('id'));
        if(!$req->user()->can('organizar', $jornada)){
            return $this->errorResponse('Usuario no puede organizar', 403);
        }
        if ($jornada->estado !== 'creada') {
            return $this->errorResponse('La partida ya empezó', 422);
        }
        if ($jornada->metodo_seleccion === 'sorteo') {
            return $this->errorResponse('En esta jornada el juego se elige por sorteo', 422);
        }
        $datos = $req->validate([
            'votacion_abierta' => 'required|boolean',
        ]);
        $jornada->update(['votacion_abierta' => $datos['votacion_abierta']]);
        return $this->successResponse($jornada, $jornada->votacion_abierta ? 'Votación abierta' : 'Votación cerrada');
    }

    // En billar, quien organiza elige qué pasa con las bolas que no se pueden repartir parejo
    public function cambiarSobrantesBillar(Request $req){
        $jornada = Jornada::findOrFail($req->route('id'));
        if(!$req->user()->can('organizar', $jornada)){
            return $this->errorResponse('Usuario no puede organizar', 403);
        }
        if ($jornada->estado !== 'creada') {
            return $this->errorResponse('La partida ya empezó', 422);
        }
        $datos = $req->validate([
            'bolas_sobrantes' => 'required|in:excluir,repartir',
        ]);
        $jornada->update(['bolas_sobrantes' => $datos['bolas_sobrantes']]);
        return $this->successResponse($jornada, 'Bolas sobrantes actualizadas');
    }

    // Torneo: quien organiza elige a cuántos puntos (o goles) se gana cada partido. Vacío: sin límite.
    public function cambiarPuntosParaGanar(Request $req){
        $jornada = Jornada::findOrFail($req->route('id'));
        if(!$req->user()->can('organizar', $jornada)){
            return $this->errorResponse('Usuario no puede organizar', 403);
        }
        if ($jornada->estado !== 'creada') {
            return $this->errorResponse('La partida ya empezó', 422);
        }
        $datos = $req->validate([
            'puntos_para_ganar' => 'present|nullable|integer|min:1|max:99',
        ]);
        $jornada->update(['puntos_para_ganar' => $datos['puntos_para_ganar']]);
        return $this->successResponse($jornada, 'Puntos para ganar actualizados');
    }

    // En billar, quien organiza elige el modo: "todos" (cada equipo protege sus bolas) o "bola8" (lisas contra rayadas)
    public function cambiarModoBillar(Request $req){
        $jornada = Jornada::findOrFail($req->route('id'));
        if(!$req->user()->can('organizar', $jornada)){
            return $this->errorResponse('Usuario no puede organizar', 403);
        }
        if ($jornada->estado !== 'creada') {
            return $this->errorResponse('La partida ya empezó', 422);
        }
        $datos = $req->validate([
            'modo_billar' => 'required|in:todos,bola8',
        ]);
        $jornada->update(['modo_billar' => $datos['modo_billar']]);
        return $this->successResponse($jornada, 'Modo de billar actualizado');
    }
}
