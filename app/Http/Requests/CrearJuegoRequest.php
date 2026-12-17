<?php
namespace App\Http\Requests;

class CrearJuegoRequest extends ApiFormRequest{
    public function rules():array{
        return[
            'nombre' => 'required|string|max:255|unique:juegos,nombre',
            'descripcion' => 'nullable|string',
            'disponible' => 'boolean',
            'tipo' => 'in:mesa,cartas,pelota,punteria,videojuego,destreza,otro',
            'modalidad' => 'in:puntos,billar'
        ];
    }
    public function messages()
    {
        return [
            'nombre.required' => 'El nombre es obligatorio',
            'nombre.unique' => 'Ya existe un juego con ese nombre',
            'tipo.in' => 'Este tipo de juego no existe',
        ];
    }
}