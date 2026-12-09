<?php

namespace App\Http\Controllers;

use App\Http\Requests\CrearJuegoRequest;
use Illuminate\Http\Request;
use App\Models\Juego;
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
        $juego->disponible = !$juego->disponible;
        $juego->save();

        return $juego;
    }
};
