<?php
namespace App\Http\Requests;

class IniciarSesionRequest extends ApiFormRequest{
    public function rules():array{
        return[
            'username' => 'required|string|max:255',
            'password' => 'required',
        ];
    }
    public function messages()
    {
        return [
            'username.required' => 'El usuario es obligatorio',
            'password.required' => 'El password es obligatorio ',

        ];
    }
}