<?php
namespace App\Http\Requests;

class CrearJornadaRequest extends ApiFormRequest{
    public function rules():array{
        return[
            'nombre' => 'required|string|max:255',
            'metodo_seleccion' => 'nullable|in:votacion,sorteo',
            // Cómo entra a la partida quien la crea. Sin apodo usa su usuario; sin oso, el normal.
            'apodo' => 'nullable|string|max:20',
            'personaje' => 'nullable|in:normal,gorra,lentes,corona,audifonos,bandana,koala,pandarojo,peluche,negro',
        ];
    }
    public function messages()
    {
        return [
            'nombre.required' => 'El nombre es obligatorio',
            'metodo_seleccion.in' => 'Este metodo no es parte de votacion ni sorteo',
            'apodo.max' => 'Tu nombre puede tener hasta 20 caracteres',
            'personaje.in' => 'Personaje debe tener de los accesorios definidos',
        ];
    }
}