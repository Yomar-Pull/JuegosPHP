<?php
namespace App\Http\Requests;

use Illuminate\Validation\Rule;

class EditarJuegoRequest extends ApiFormRequest{
    protected string $sinPermiso = 'Solo el admin de la plataforma puede editar juegos';

    // Igual que al crear: el catálogo es de toda la plataforma, solo el admin lo cambia
    public function authorize(): bool{
        return (bool) $this->user()?->es_admin;
    }
    public function rules():array{
        return[
            // "sometimes": se puede mandar solo lo que cambia. El nombre sigue siendo único,
            // pero sin contar al mismo juego (si no, guardar sin cambiar el nombre daría error)
            'nombre' => ['sometimes', 'required', 'string', 'max:255', Rule::unique('juegos', 'nombre')->ignore($this->route('id'))],
            'descripcion' => 'nullable|string',
            'tipo' => 'sometimes|in:mesa,cartas,pelota,punteria,videojuego,destreza,otro',
            'modalidad' => 'sometimes|in:puntos,billar'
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
