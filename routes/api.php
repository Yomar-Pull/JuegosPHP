<?php

use Illuminate\Support\Facades\Route;

use App\Http\Controllers\JuegoController;

Route::get('/juegos', [JuegoController::class, 'listarjuegos']);
Route::post('/juegos', [JuegoController::class, 'crearJuego']);
Route::get('/juegos/{id}', [JuegoController::class, 'verJuego']);
Route::patch('/juegos/{id}/disponible', [JuegoController::class, 'cambiarDisponible']);