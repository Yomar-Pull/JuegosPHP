<?php
namespace App\Http\Requests;

class RegistrarUsuarioRequest extends ApiFormRequest{
    public function rules():array{
        return[
            // alpha_dash: solo letras, números, guiones (-) y guiones bajos (_)
            'username' => 'required|string|min:3|max:255|alpha_dash|unique:users,username',
            // max:72 porque la contraseña se guarda cifrada con bcrypt, que solo usa los primeros 72 caracteres.
            // confirmed: también hay que mandar password_confirmation, y tiene que ser igual
            'password' => 'required|string|min:6|max:72|confirmed',
        ];
    }
    public function messages()
    {
        return [
            'username.required' => 'El username  es obligatorio',
            'username.string' => 'El username debe ser texto',
            'username.min' => 'El username debe ser de minimo 3 caracteres',
            'username.alpha_dash' => 'El username solo puede tener letras, numeros, guiones y guiones bajos',
            'password.required' => 'La contrasenia es obligatoria',
            'password.string' => 'La contrasenia debe ser texto',
            'username.unique' => 'El username ya esta ocupado',
            'password.min' => 'La contrasenia debe ser de minimo 6 caracteres',
            'password.max' => 'La contrasenia debe ser de maximo 72 caracteres',
            'password.confirmed' => 'Las contrasenias no coinciden',
        ];
    }
}
