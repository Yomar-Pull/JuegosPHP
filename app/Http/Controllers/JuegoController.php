<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Juego;
class JuegoController extends Controller
{
    public function listarjuegos(){
        return Juego::all();
    }
    public function crearJuego(Request $req){
        $datos = $req->validate([
        'nombre' => 'required|string|max:255|unique:juegos,nombre',
        'descripcion' => 'nullable|string',
        'disponible' => 'boolean',
        'tipo' => 'in:mesa,cartas,pelota,punteria,videojuego,destreza,otro'
        ]);
        return Juego::create($datos);
    }
    public function verJuego($id){
        return Juego::findOrFail($id);
    }
    public function cambiarDisponible(Request $req, $id){
        $juego = Juego::findOrFail($id);
        $juego->disponible = !$juego->disponible;
        $juego->save();

        return $juego;
    }
};
