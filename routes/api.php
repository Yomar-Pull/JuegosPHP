<?php

use App\Http\Controllers\AutenticacionController;
use Illuminate\Support\Facades\Route;

use App\Http\Controllers\JuegoController;
use App\Http\Controllers\JornadaController;
use App\Http\Controllers\ParticipanteController;
use App\Http\Controllers\VotoController;
use App\Http\Controllers\EquipoController;
use App\Http\Controllers\PuntajeController;
use App\Http\Controllers\ResultadoController;
use App\Http\Controllers\PartidoController;

Route::prefix('juegos')->controller(JuegoController::class)->group(function(){
    Route::get ('/', 'listarJuegos');
    Route::post ('/', 'crearJuego')->middleware('auth:sanctum');
    Route::get ('/{id}', 'verJuego');
    Route::patch ('/{id}/disponible', 'cambiarDisponible')->middleware('auth:sanctum');
    Route::put ('/{id}', 'editarJuego')->middleware('auth:sanctum');
    Route::delete ('/{id}', 'eliminarJuego')->middleware('auth:sanctum');
});

Route::prefix('jornadas')->controller(JornadaController::class)->group(function(){
    Route::get('/', 'listarJornadas');
    Route::post('/',  'crearJornada')->middleware('auth:sanctum');
    Route::get('/{id}', 'verJornada');
    Route::post('/{id}/iniciar', 'iniciar')->middleware('auth:sanctum');
    Route::post('/{id}/votacion', 'elegirPorVotos')->middleware('auth:sanctum');
    Route::post('/{id}/sorteo', 'sortearJuego')->middleware('auth:sanctum');
    Route::patch('/{id}/metodo-seleccion', 'cambiarMetodoSeleccion')->middleware('auth:sanctum');
    Route::patch('/{id}/votacion-abierta', 'cambiarVotacionAbierta')->middleware('auth:sanctum');
    Route::patch('/{id}/bolas-sobrantes', 'cambiarSobrantesBillar')->middleware('auth:sanctum');
    Route::patch('/{id}/modo-billar', 'cambiarModoBillar')->middleware('auth:sanctum');
    Route::patch('/{id}/puntos-para-ganar', 'cambiarPuntosParaGanar')->middleware('auth:sanctum');
});

Route::prefix('jornadas')->controller(ParticipanteController::class)->group(function(){
    Route::post('/{codigo}/unirse', 'unirse');
    Route::get('/{id}/participantes', 'listarParticipantes');
    
});

Route::prefix('jornadas')->controller(VotoController::class)->group(function(){
    Route::post('/{id}/votos', 'votar');
    Route::get('/{id}/votacion', 'contarVotos'); 
});

Route::prefix('')->controller(EquipoController::class)->group(function(){
    Route::post('/jornadas/{id}/equipos', 'crearEquipo')->middleware('auth:sanctum');
    Route::post('/jornadas/{id}/repartir',  'repartir')->middleware('auth:sanctum');
    Route::post('/equipos/{id}/participantes', 'agregarParticipante')->middleware('auth:sanctum');
    Route::delete('/equipos/{id}/participantes/{participante}', 'quitarParticipante')->middleware('auth:sanctum');
    Route::delete('/equipos/{id}', 'borrarEquipo')->middleware('auth:sanctum');
});

Route::prefix('')->controller(PuntajeController::class)->group(function(){
    Route::put('/equipos/{id}/puntaje',  'punto')->middleware('auth:sanctum');
    Route::get('/jornadas/{id}/marcador', 'marcador');
    Route::get('/jornadas/{id}/historial-puntajes', 'historialPuntajes');
    Route::patch('/jornadas/{id}/participantes/{participante}/permiso', 'cambiarPermiso')->middleware('auth:sanctum');
    Route::patch('/bolas/{id}', 'marcarBola')->middleware('auth:sanctum');
    Route::get('/jornadas/{id}/bolas', 'bolas');
});

Route::prefix('')->controller(PartidoController::class)->group(function(){
    Route::get('/jornadas/{id}/partidos', 'listar');
    Route::put('/partidos/{id}/puntos', 'puntos')->middleware('auth:sanctum');
    Route::post('/partidos/{id}/terminar', 'terminar')->middleware('auth:sanctum');
    Route::put('/partidos/{id}/corregir', 'corregir')->middleware('auth:sanctum');
    Route::post('/jornadas/{id}/desempate', 'desempatar')->middleware('auth:sanctum');
});

Route::prefix('')->controller(ResultadoController::class)->group(function(){
    Route::post('/jornadas/{id}/finalizar',  'finalizar')->middleware('auth:sanctum');
    Route::get('/historial', 'historial');
});

Route::prefix('/user')->controller(AutenticacionController::class)->group(function(){
    Route::post('/registrar',  'registrarUsuario');
    Route::post('/login', 'iniciarSesion');
    Route::post('/logout', 'cerrarSesion')->middleware('auth:sanctum');
    Route::get('/whoami', 'whoami')->middleware('auth:sanctum');
});

