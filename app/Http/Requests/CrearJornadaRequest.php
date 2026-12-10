<?php
namespace App\Http\Requests;

class CrearJornadaRequest extends ApiFormRequest{
    public function rules():array{
        return[
            'nombre' => 'required|string|max:255',
            'metodo_seleccion' => 'nullable|in:votacion,sorteo',
        ];
    }
    public function messages()
    {
        return [
            'nombre.required' => 'El nombre es obligatorio',
            'metodo_seleccion.in' => 'Este metodo no es parte de votacion ni sorteo',
        ];
    }
}