<?php
namespace App\Http\Requests;

class RegistrarUsuarioRequest extends ApiFormRequest{
    public function rules():array{
        return[
            'username' => 'required|string|max:255|unique:users,username',
            'password' => 'required|min:6',
        ];
    }
    public function messages()
    {
        return [
            'nombre.required' => 'El nombre es obligatorio',
            'password.required' => 'La contrasenia es obligatorio',
        ];
    }
}