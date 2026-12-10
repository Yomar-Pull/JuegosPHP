<?php

namespace App\Http\Controllers;

use App\Http\Requests\IniciarSesionRequest;
use App\Http\Requests\RegistrarUsuarioRequest;
use App\Models\User;
use App\Traits\ApiResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class AutenticacionController extends Controller
{
    use ApiResponse;
    public function registrarUsuario(RegistrarUsuarioRequest $req){
        $datos = $req->validated();
        $user =User::create($datos);
        $llave = $user->createToken('front')->plainTextToken;
        return $this->successResponse(['user' => $user, 'token' => $llave],"Usuario registrado", 201);
    }

    public function iniciarSesion(IniciarSesionRequest $req){
        $datos = $req->validated();
        $user = User::where('username', $datos['username'])->first();
        if(!$user){
            return $this->errorResponse('Usuario o Password incorrecto', 401);
        }
        $pass = Hash::check($datos['password'], $user['password']);
        if(!$pass){
            return $this->errorResponse('Usuario o Password incorrecto', 401);
        }else{
            $llave = $user->createToken('front')->plainTextToken;
            return $this->successResponse(['token' => $llave, 'user'=>$user], " Usuario y Password Valido", 200);
        }
    }

    public function cerrarSesion(Request $req){
        $user = $req->user();
        $user->currentAccessToken()->delete();
        return $this->successResponse($user,  "Sesion cerrada exitosamente", 200);
    }
    public function whoami(Request $req){
        $user= $req->user();
        return $this->successResponse($user, "usuario identificado", 200);
    }
}
