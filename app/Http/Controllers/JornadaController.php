<?php

namespace App\Http\Controllers;
use Illuminate\Http\Request;
use App\Models\Jornada;
use Illuminate\Support\Str;
use App\Models\Juego;
class JornadaController extends Controller
{
    public function listarJornadas(){
        return Jornada::all();
    }
    public function crearJornada(Request $req){
        $datos = $req->validate([
            'nombre' => 'required|string|max:255',
            'metodo_seleccion' => 'nullable|in:votacion,sorteo',
        ]);
        $datos['codigo_acceso'] = Str::upper(Str::random(6));
        return Jornada::create($datos);
    }
    public function verJornada($id){
        return Jornada::findOrFail($id);
    }
    public function sortearJuego($id){
        $jornada = Jornada::findOrFail($id);
        $juego = Juego::where('disponible', true)->inRandomOrder()->firstOrFail();
        $jornada->juego_id = $juego->id;
        $jornada->save();

        return $juego;
    }
}
