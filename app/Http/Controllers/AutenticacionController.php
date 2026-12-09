<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class AutenticacionController extends Controller
{
    public function registrarUsuario(Request $req){
        $datos = $req->validate([
        'username' => 'required|string|max:255|unique:users,username',
        'password' => 'required|min:6',
        ]);
        $user =User::create($datos);
        $llave = $user->createToken('front')->plainTextToken;
        return response()->json(['user' => $user, 'token' => $llave], 201);
    }
    public function iniciarSesion(Request $req){
         $datos = $req->validate([
        'username' => 'required|string|max:255',
        'password' => 'required',
        ]);
        $user = User::where('username', $datos['username'])->first();
        if(!$user){
            return response()->json(['message' => 'Usuario o Password incorrecto'], 401);
        }
        $pass = Hash::check($datos['password'], $user['password']);
        if(!$pass){
            return response()->json(['message' => 'Usuario o Password incorrecto'], 401);
        }else{
            $llave = $user->createToken('front')->plainTextToken;
            return response()->json(['message' => ' Usuario y Password Valido','token' => $llave], 200);
        }
    }
    public function cerrarSesion(Request $req){
        
    }
}
