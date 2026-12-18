<?php

namespace App\Http\Controllers;

use App\Http\Requests\CrearJuegoRequest;
use App\Http\Requests\EditarJuegoRequest;
use Illuminate\Http\Request;
use App\Models\Juego;
use App\Models\Jornada;
use App\Models\Voto;
use Illuminate\Support\Facades\DB;
use App\Traits\ApiResponse;

class JuegoController extends Controller
{
    use ApiResponse;
    public function listarjuegos(){
        return Juego::all();
    }
    public function crearJuego(CrearJuegoRequest $req){
        $datos = $req->validated();
        $juego = Juego::create($datos);
        return $this->successResponse($juego, 'Juego creado exitosamente', 201);
    }
    public function verJuego(Request $req){
        $idJuego = $req -> route('id');
        return Juego::findOrFail($idJuego);
    }
    public function cambiarDisponible(Request $req){
        $idJuego = $req -> route('id');
        $juego = Juego::findOrFail($idJuego);
        // Ocultar o mostrar vale para todas las jornadas, por eso solo lo hace el admin
        if (!$req->user()->es_admin) {
            return $this->errorResponse('Solo el admin de la plataforma puede ocultar o mostrar juegos', 403);
        }
        $juego->disponible = !$juego->disponible;
        $juego->save();

        return $juego;
    }
    public function editarJuego(EditarJuegoRequest $req){
        $juego = Juego::findOrFail($req->route('id'));
        $juego->update($req->validated());
        return $this->successResponse($juego, 'Juego actualizado');
    }
    public function eliminarJuego(Request $req){
        $juego = Juego::findOrFail($req->route('id'));
        if (!$req->user()->es_admin) {
            return $this->errorResponse('Solo el admin de la plataforma puede eliminar juegos', 403);
        }
        // Si ya se eligió en alguna jornada, el historial lo necesita: se puede ocultar, no borrar
        $jornadas = Jornada::where('juego_id', $juego->id)->count();
        if ($jornadas > 0) {
            $veces = $jornadas === 1 ? '1 jornada' : "$jornadas jornadas";
            return $this->errorResponse("No se puede eliminar: {$juego->nombre} ya se eligió en $veces. Ocúltalo para que no salga más.", 409);
        }
        // Los votos que recibió se van con él
        DB::transaction(function () use ($juego) {
            Voto::where('juego_id', $juego->id)->delete();
            $juego->delete();
        });
        return $this->successResponse(null, 'Juego eliminado');
    }
};
