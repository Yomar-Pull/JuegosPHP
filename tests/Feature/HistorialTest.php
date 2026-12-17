<?php

namespace Tests\Feature;

use App\Models\Puntaje;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

// Historial de partidas terminadas (ResultadoController) y permisos para anotar (PuntajeController)
class HistorialTest extends TestCase
{
    use RefreshDatabase;

    public function test_el_historial_trae_juego_equipos_puntos_y_participantes(): void
    {
        $vieja = $this->jornada(2, null, ['puntos_para_ganar' => 1]);
        $this->iniciar($vieja);
        $partido = $vieja->partidos()->first();
        $this->putJson("/api/partidos/{$partido->id}/puntos", ['equipo_id' => $partido->equipo_a_id, 'valor' => 1])->assertOk();

        $nueva = $this->jornada(2, null, ['puntos_para_ganar' => 1]);
        $this->iniciar($nueva);
        $partido = $nueva->partidos()->first();
        $this->putJson("/api/partidos/{$partido->id}/puntos", ['equipo_id' => $partido->equipo_b_id, 'valor' => 1])->assertOk();

        $respuesta = $this->getJson('/api/historial')->assertOk();
        // La más nueva primero
        $respuesta->assertJsonPath('0.jornada.id', $nueva->id);
        $respuesta->assertJsonPath('1.jornada.id', $vieja->id);
        $respuesta->assertJsonPath('0.jornada.juego.nombre', 'Futbolín');
        $respuesta->assertJsonPath('0.equipo_ganador_id', $partido->equipo_b_id);
        // Cada equipo con su puntaje (partidos ganados) y su gente, en orden de id
        $equipos = $respuesta->json('0.jornada.equipos');
        $this->assertCount(2, $equipos);
        $this->assertLessThan($equipos[1]['id'], $equipos[0]['id']);
        $this->assertEqualsCanonicalizing([0, 1], array_map(fn ($e) => (int) $e['puntaje']['valor'], $equipos));
        $this->assertSame('Persona 0', $equipos[0]['participantes'][0]['nombre']);
    }

    public function test_anota_quien_juega_con_cuenta_hasta_que_le_quitan_el_permiso(): void
    {
        // Una jornada sin torneo (como las de antes): el puntaje del equipo se pone a mano
        $jornada = $this->jornada(2);
        $jornada->update(['estado' => 'en_juego']);
        $equipo = $jornada->equipos()->first();
        $jugador = $this->usuario();
        $persona = $this->inscribir($jornada, 'Con cuenta', $jugador);
        $ruta = "/api/equipos/{$equipo->id}/puntaje";
        $permiso = "/api/jornadas/{$jornada->id}/participantes/{$persona->id}/permiso";

        // Quien no está en la jornada no anota
        $this->actingAs($this->usuario())->putJson($ruta, ['valor' => 1])->assertForbidden();
        // Quien juega con cuenta anota (puede_puntuar empieza en true)
        $this->actingAs($jugador)->putJson($ruta, ['valor' => 2])->assertSuccessful();
        $this->assertDatabaseHas('historial_puntajes', ['user_id' => $jugador->id, 'valor_anterior' => 0, 'valor_nuevo' => 2]);

        // Quien organiza le quita el permiso, y después se lo devuelve
        $this->actingAs($this->organiza)->patchJson($permiso, ['puede_puntuar' => false])->assertOk();
        $this->actingAs($jugador)->putJson($ruta, ['valor' => 3])->assertForbidden();
        $this->actingAs($this->organiza)->patchJson($permiso, ['puede_puntuar' => true])->assertOk();
        $this->actingAs($jugador)->putJson($ruta, ['valor' => 3])->assertSuccessful();
        $this->assertEquals(3, Puntaje::where('equipo_id', $equipo->id)->value('valor'));
        // A quien organiza no se le quita
        $organizador = $jornada->participantes()->wherePivot('rol', 'organizador')->first();
        $this->actingAs($this->organiza)
            ->patchJson("/api/jornadas/{$jornada->id}/participantes/{$organizador->id}/permiso", ['puede_puntuar' => false])
            ->assertStatus(422);
    }
}
