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
            'username.required' => 'El username  es obligatorio',
            'password.required' => 'La contrasenia es obligatoria',
            'username.unique' => 'El username ya esta ocupado',
            'password.min' => 'La contrasenia debe ser de minimo 6 caracteres',
        ];
    }
}