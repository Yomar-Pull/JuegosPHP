<?php
namespace App\Http\Requests;

class CrearJuegoRequest extends ApiFormRequest{
    protected string $sinPermiso = 'Solo el admin de la plataforma puede crear juegos';

    // El catálogo es de toda la plataforma: solo el admin agrega juegos.
    // Se revisa antes de validar, así quien no es admin no ve errores del formulario.
    public function authorize(): bool{
        return (bool) $this->user()?->es_admin;
    }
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