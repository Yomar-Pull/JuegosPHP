<?php
namespace App\Http\Requests;

class UnirseParticipanteRequest extends ApiFormRequest{
    public function rules():array{
        return[
            'nombre' => 'required|string|max:255',
            'personaje' => 'sometimes|required|in:normal,gorra,lentes,corona,audifonos,bandana,koala,pandarojo,peluche,negro',
        ];
    }
    public function messages()
    {
        return [
            'nombre.required' => 'El nombre es obligatorio',
            'personaje.required' => 'El personaje es obligatorio',
            'personaje.in' => 'Personaje debe tener de los accesorios definidos',
        ];
    }
}