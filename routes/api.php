<?php

use Illuminate\Support\Facades\Route;

use App\Http\Controllers\JuegoController;
use App\Http\Controllers\JornadaController;
use App\Http\Controllers\ParticipanteController;
use App\Http\Controllers\VotoController;
use App\Http\Controllers\EquipoController;
use App\Http\Controllers\PuntajeController;
use App\Http\Controllers\ResultadoController;

// Route::get('/juegos', [JuegoController::class, 'listarjuegos']);
// Route::post('/juegos', [JuegoController::class, 'crearJuego']);
// Route::get('/juegos/{id}', [JuegoController::class, 'verJuego']);
// Route::patch('/juegos/{id}/disponible', [JuegoController::class, 'cambiarDisponible']);
Route::prefix('juegos')->controller(JuegoController::class)->group(function(){
    Route::get ('/', 'listarJuegos');
    Route::post ('/', 'crearJuego');
    Route::get ('/{id}', 'verJuego');
    Route::patch ('/{id}/disponible', 'cambiarDisponible');
});

Route::get('/jornadas', [JornadaController::class, 'listarJornadas']);
Route::post('/jornadas', [JornadaController::class, 'crearJornada']);
Route::get('/jornadas/{id}', [JornadaController::class, 'verJornada']);
Route::post('/jornadas/{codigo}/unirse', [ParticipanteController::class, 'unirse']);
Route::get('/jornadas/{id}/participantes', [ParticipanteController::class, 'listarParticipantes']);

Route::post('/jornadas/{id}/votos', [VotoController::class, 'votar']);
Route::get('/jornadas/{id}/votos', [VotoController::class, 'contarVotos']);

Route::post('/jornadas/{id}/sorteo', [JornadaController::class, 'sortearJuego']);
Route::post('/jornadas/{id}/votacion', [JornadaController::class, 'elegirPorVotos']);
Route::post('/jornadas/{id}/equipos', [EquipoController::class, 'crearEquipo']);
Route::post('/equipos/{id}/participantes', [EquipoController::class, 'agregarParticipante']);

Route::put('/equipos/{id}/puntaje', [PuntajeController::class, 'punto']);
Route::get('/jornadas/{id}/marcador', [PuntajeController::class, 'marcador']);

Route::post('/jornadas/{id}/finalizar', [ResultadoController::class, 'finalizar']);
Route::get('/historial', [ResultadoController::class, 'historial']);

Route::post('/jornadas/{id}/repartir', [EquipoController::class, 'repartir']);
Route::post('/jornadas/{id}/iniciar', [JornadaController::class, 'iniciar']);