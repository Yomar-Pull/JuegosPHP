<?php

namespace Tests\Feature;

use App\Models\Jornada;
use App\Models\Partido;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

// Torneo de todos contra todos para los juegos que no son billar (Partido y PartidoController)
class TorneoTest extends TestCase
{
    use RefreshDatabase;

    // El partido que se está jugando
    private function enJuego(Jornada $jornada): ?Partido
    {
        return $jornada->partidos()->where('estado', 'en_juego')->first();
    }

    // Anota puntos en el partido en juego: $lado es 'a' o 'b'
    private function anotar(Jornada $jornada, string $lado, int $valor)
    {
        $partido = $this->enJuego($jornada);
        return $this->actingAs($this->organiza)->putJson("/api/partidos/{$partido->id}/puntos", [
            'equipo_id' => $partido->{"equipo_{$lado}_id"},
            'valor' => $valor,
        ]);
    }

    private function terminarPartido(Jornada $jornada): void
    {
        $partido = $this->enJuego($jornada);
        $this->actingAs($this->organiza)->postJson("/api/partidos/{$partido->id}/terminar")->assertOk();
    }

    private function ganados(Jornada $jornada): array
    {
        return $jornada->equipos()->with('puntaje')->orderBy('id')->get()
            ->map(fn ($e) => (int) $e->puntaje->valor)->all();
    }

    public function test_iniciar_arma_un_partido_por_cada_pareja(): void
    {
        foreach ([2 => 1, 3 => 3, 4 => 6, 5 => 10] as $equipos => $partidos) {
            $jornada = $this->jornada($equipos);
            $this->iniciar($jornada);

            $lista = $jornada->partidos()->get();
            $this->assertCount($partidos, $lista, "$equipos equipos");
            // Cada pareja juega una sola vez
            $parejas = $lista->map(fn ($p) => collect([$p->equipo_a_id, $p->equipo_b_id])->sort()->join('-'));
            $this->assertSame($parejas->count(), $parejas->unique()->count());
            // Se juega uno a la vez: el primero está en juego y los demás esperan
            $this->assertSame('en_juego', $lista->first()->estado);
            $this->assertSame($partidos - 1, $lista->where('estado', 'pendiente')->count());
        }
    }

    public function test_no_inicia_con_un_solo_equipo(): void
    {
        $jornada = $this->jornada(1);
        $this->actingAs($this->organiza)->postJson("/api/jornadas/{$jornada->id}/iniciar")
            ->assertStatus(422)->assertJsonPath('message', 'Se necesitan al menos 2 equipos');
    }

    public function test_el_partido_termina_solo_al_llegar_a_la_meta(): void
    {
        $jornada = $this->jornada(3, null, ['puntos_para_ganar' => 3]);
        $this->iniciar($jornada);
        $primero = $this->enJuego($jornada);

        $this->anotar($jornada, 'a', 2)->assertOk();
        $this->assertSame('en_juego', $primero->fresh()->estado);
        // No se pasa de la meta
        $this->anotar($jornada, 'a', 4)->assertStatus(422);

        $this->anotar($jornada, 'a', 3)->assertOk();
        $primero->refresh();
        $this->assertSame('finalizado', $primero->estado);
        $this->assertSame($primero->equipo_a_id, $primero->ganador_id);
        // Empieza el siguiente y queda el historial con el partido
        $this->assertNotNull($this->enJuego($jornada));
        $this->assertDatabaseHas('historial_puntajes', ['partido_id' => $primero->id, 'valor_nuevo' => 3]);
    }

    public function test_terminar_con_puntos_iguales_es_empate(): void
    {
        $jornada = $this->jornada(3);
        $this->iniciar($jornada);
        $primero = $this->enJuego($jornada);
        $this->anotar($jornada, 'a', 2);
        $this->anotar($jornada, 'b', 2);
        $this->terminarPartido($jornada);

        $primero->refresh();
        $this->assertSame('finalizado', $primero->estado);
        $this->assertNull($primero->ganador_id);
    }

    public function test_solo_anota_quien_puede_y_en_el_partido_en_juego(): void
    {
        $jornada = $this->jornada(3);
        $this->iniciar($jornada);
        $partido = $this->enJuego($jornada);
        $ruta = "/api/partidos/{$partido->id}/puntos";
        $deAfuera = $jornada->equipos()->whereNotIn('id', [$partido->equipo_a_id, $partido->equipo_b_id])->first();

        $this->actingAs($this->usuario())->putJson($ruta, ['equipo_id' => $partido->equipo_a_id, 'valor' => 1])->assertForbidden();
        $this->actingAs($this->organiza)->putJson($ruta, ['equipo_id' => $deAfuera->id, 'valor' => 1])->assertStatus(422);
        $this->putJson($ruta, ['equipo_id' => $partido->equipo_a_id, 'valor' => -1])->assertStatus(422);
        // En el torneo el puntaje del equipo no se toca a mano
        $this->putJson("/api/equipos/{$partido->equipo_a_id}/puntaje", ['valor' => 5])->assertStatus(422);
        // Un partido que todavía no se juega
        $pendiente = $jornada->partidos()->where('estado', 'pendiente')->first();
        $this->putJson("/api/partidos/{$pendiente->id}/puntos", ['equipo_id' => $pendiente->equipo_a_id, 'valor' => 1])
            ->assertStatus(422)->assertJsonPath('message', 'Este partido no se está jugando');
    }

    public function test_con_un_solo_primero_la_jornada_termina_con_ganador(): void
    {
        $jornada = $this->jornada(2, null, ['puntos_para_ganar' => 1]);
        $this->iniciar($jornada);
        $ganador = $this->enJuego($jornada)->equipo_b_id;
        $this->anotar($jornada, 'b', 1);

        $this->assertSame('finalizada', $jornada->fresh()->estado);
        $this->assertDatabaseHas('resultados', ['jornada_id' => $jornada->id, 'equipo_ganador_id' => $ganador]);
    }

    public function test_desempate_entre_dos_al_mejor_de_tres(): void
    {
        $jornada = $this->jornada(2, null, ['puntos_para_ganar' => 1]);
        $this->iniciar($jornada);
        $this->terminarPartido($jornada);
        $this->assertSame([0, 0], $this->ganados($jornada));
        $this->assertSame('en_juego', $jornada->fresh()->estado);

        $this->postJson("/api/jornadas/{$jornada->id}/desempate")->assertCreated();
        $serie = $jornada->partidos()->where('serie', 1)->get();
        $this->assertCount(3, $serie);
        $this->assertTrue($serie->every(fn ($p) => $p->desempate));
        // Mientras se juega no se puede pedir otro
        $this->postJson("/api/jornadas/{$jornada->id}/desempate")->assertStatus(422);

        // El mismo equipo gana los dos primeros: el tercero ya no se juega
        $equipo = $this->enJuego($jornada)->equipo_a_id;
        $this->anotar($jornada, 'a', 1);
        $lado = $this->enJuego($jornada)->equipo_a_id === $equipo ? 'a' : 'b';
        $this->anotar($jornada, $lado, 1);

        $this->assertSame(2, $jornada->partidos()->where('serie', 1)->count());
        $this->assertSame('finalizada', $jornada->fresh()->estado);
        $this->assertDatabaseHas('resultados', ['jornada_id' => $jornada->id, 'equipo_ganador_id' => $equipo]);
    }

    public function test_desempate_entre_dos_que_van_uno_a_uno_juega_el_tercero(): void
    {
        $jornada = $this->jornada(2, null, ['puntos_para_ganar' => 1]);
        $this->iniciar($jornada);
        $this->terminarPartido($jornada);
        $this->postJson("/api/jornadas/{$jornada->id}/desempate")->assertCreated();

        // Cada uno gana uno: el lado "a" cambia de equipo del primero al segundo partido
        $this->anotar($jornada, 'a', 1);
        $this->anotar($jornada, 'a', 1);
        $this->assertSame('en_juego', $jornada->fresh()->estado);
        $this->assertSame(3, $jornada->partidos()->where('serie', 1)->count());

        $this->anotar($jornada, 'b', 1);
        $this->assertSame('finalizada', $jornada->fresh()->estado);
    }

    public function test_desempate_entre_tres_es_todos_contra_todos(): void
    {
        $jornada = $this->jornada(3);
        $this->iniciar($jornada);
        // Antes de terminar todos los partidos no hay desempate
        $this->postJson("/api/jornadas/{$jornada->id}/desempate")
            ->assertStatus(422)->assertJsonPath('message', 'Todavía quedan partidos por jugar');
        for ($i = 0; $i < 3; $i++) {
            $this->terminarPartido($jornada);
        }

        $this->postJson("/api/jornadas/{$jornada->id}/desempate")->assertCreated();
        $this->assertSame(3, $jornada->partidos()->where('serie', 1)->count());
        // Solo quien organiza lo pide
        $this->actingAs($this->usuario())->postJson("/api/jornadas/{$jornada->id}/desempate")->assertForbidden();
    }

    private function corregir(Partido $partido, int $a, int $b)
    {
        return $this->actingAs($this->organiza)->putJson("/api/partidos/{$partido->id}/corregir", ['puntos_a' => $a, 'puntos_b' => $b]);
    }

    private function ganadorGuardado(Jornada $jornada): ?int
    {
        return $jornada->resultado()->first()?->equipo_ganador_id;
    }

    public function test_corregir_solo_quien_organiza_y_con_puntos_validos(): void
    {
        $jornada = $this->jornada(3, null, ['puntos_para_ganar' => 3]);
        $this->iniciar($jornada);
        $primero = $this->enJuego($jornada);
        // Todavía se juega: los puntos se cambian en la partida
        $this->corregir($primero, 1, 0)->assertStatus(422)->assertJsonPath('message', 'Solo se corrige un partido que ya terminó');
        $this->anotar($jornada, 'a', 3);

        $this->actingAs($this->usuario())->putJson("/api/partidos/{$primero->id}/corregir", ['puntos_a' => 0, 'puntos_b' => 3])->assertForbidden();
        $this->corregir($primero, 4, 0)->assertStatus(422);
        $this->corregir($primero, -1, 0)->assertStatus(422);
        $this->corregir($primero, 3, 3)->assertStatus(422)->assertJsonPath('message', 'Los dos equipos no pueden llegar a 3');
        $this->actingAs($this->organiza)->putJson("/api/partidos/{$primero->id}/corregir", ['puntos_a' => 1])->assertStatus(422);
        $this->assertSame(3, $primero->fresh()->puntos_a);
    }

    public function test_corregir_a_mitad_del_torneo_cambia_el_ganador_y_sigue_el_mismo_partido(): void
    {
        $jornada = $this->jornada(3, null, ['puntos_para_ganar' => 3]);
        $this->iniciar($jornada);
        $primero = $this->enJuego($jornada);
        $this->anotar($jornada, 'a', 3);
        $sigue = $this->enJuego($jornada);

        $this->corregir($primero, 2, 3)->assertOk();
        $this->assertSame($primero->equipo_b_id, $primero->fresh()->ganador_id);
        $this->assertEquals(1, $jornada->equipos()->find($primero->equipo_b_id)->puntaje->valor);
        $this->assertEquals(0, $jornada->equipos()->find($primero->equipo_a_id)->puntaje->valor);
        $this->assertTrue($sigue->is($this->enJuego($jornada)));
        // Queda anotado quién lo corrigió, un cambio por equipo
        $this->assertDatabaseHas('historial_puntajes', ['partido_id' => $primero->id, 'user_id' => $this->organiza->id, 'valor_anterior' => 3, 'valor_nuevo' => 2]);
        $this->assertDatabaseHas('historial_puntajes', ['partido_id' => $primero->id, 'user_id' => $this->organiza->id, 'valor_anterior' => 0, 'valor_nuevo' => 3]);
        // Guardar lo mismo no anota nada más
        $cuantos = \App\Models\HistorialPuntaje::count();
        $this->corregir($primero, 2, 3)->assertOk();
        $this->assertSame($cuantos, \App\Models\HistorialPuntaje::count());
    }

    public function test_corregir_una_jornada_terminada_cambia_su_ganador(): void
    {
        $jornada = $this->jornada(2, null, ['puntos_para_ganar' => 3]);
        $this->iniciar($jornada);
        $partido = $this->enJuego($jornada);
        $this->anotar($jornada, 'a', 3);
        $this->assertSame($partido->equipo_a_id, $this->ganadorGuardado($jornada));

        $this->corregir($partido, 2, 3)->assertOk();
        $this->assertSame('finalizada', $jornada->fresh()->estado);
        $this->assertSame($partido->equipo_b_id, $this->ganadorGuardado($jornada));
        $this->assertSame(1, $jornada->resultado()->count());
    }

    public function test_corregir_a_empate_abre_la_jornada_para_el_desempate(): void
    {
        $jornada = $this->jornada(2, null, ['puntos_para_ganar' => 3]);
        $this->iniciar($jornada);
        $partido = $this->enJuego($jornada);
        $this->anotar($jornada, 'a', 3);

        $this->corregir($partido, 2, 2)->assertOk();
        $this->assertSame('en_juego', $jornada->fresh()->estado);
        $this->assertDatabaseMissing('resultados', ['jornada_id' => $jornada->id]);
        $this->postJson("/api/jornadas/{$jornada->id}/desempate")->assertCreated();
        // Con el desempate armado, los partidos de antes ya no se corrigen
        $this->corregir($partido, 3, 2)->assertStatus(422)->assertJsonPath('message', 'Después de ese partido ya se armó un desempate');
        // El desempate se juega y la jornada termina otra vez
        $equipo = $this->enJuego($jornada)->equipo_a_id;
        $this->anotar($jornada, 'a', 3);
        $this->anotar($jornada, 'b', 3);
        $this->assertSame('finalizada', $jornada->fresh()->estado);
        $this->assertSame($equipo, $this->ganadorGuardado($jornada));
    }

    public function test_corregir_un_empate_que_esperaba_desempate_termina_la_jornada(): void
    {
        $jornada = $this->jornada(2);
        $this->iniciar($jornada);
        $partido = $this->enJuego($jornada);
        $this->terminarPartido($jornada);
        $this->assertSame('en_juego', $jornada->fresh()->estado);

        $this->corregir($partido, 0, 1)->assertOk();
        $this->assertSame('finalizada', $jornada->fresh()->estado);
        $this->assertSame($partido->equipo_b_id, $this->ganadorGuardado($jornada));
    }

    public function test_un_empate_que_quien_organiza_ya_termino_sigue_terminado(): void
    {
        $jornada = $this->jornada(2);
        $this->iniciar($jornada);
        $partido = $this->enJuego($jornada);
        $this->terminarPartido($jornada);
        $this->postJson("/api/jornadas/{$jornada->id}/finalizar")->assertSuccessful();

        $this->corregir($partido, 2, 2)->assertOk();
        $this->assertSame('finalizada', $jornada->fresh()->estado);
        $this->assertNull($this->ganadorGuardado($jornada));
    }

    public function test_corregir_el_mejor_de_tres_devuelve_o_quita_el_tercero(): void
    {
        $jornada = $this->jornada(2, null, ['puntos_para_ganar' => 1]);
        $this->iniciar($jornada);
        $this->terminarPartido($jornada);
        $this->postJson("/api/jornadas/{$jornada->id}/desempate");
        // 2 a 0: termina y el tercero se borra
        $this->anotar($jornada, 'a', 1);
        $segundo = $this->enJuego($jornada);
        $this->anotar($jornada, 'b', 1);
        $this->assertSame('finalizada', $jornada->fresh()->estado);
        $serie = fn () => $jornada->partidos()->where('serie', 1);
        $this->assertSame(2, $serie()->count());

        // Era 1 a 1: la jornada se abre y vuelve el tercero, listo para jugar
        $this->corregir($segundo, 1, 0)->assertOk();
        $this->assertSame('en_juego', $jornada->fresh()->estado);
        $this->assertSame(3, $serie()->count());
        $this->assertNotNull($this->enJuego($jornada));

        // No, sí era 2 a 0: el tercero no se jugó, se quita y la jornada termina
        $this->corregir($segundo, 0, 1)->assertOk();
        $this->assertSame(2, $serie()->count());
        $this->assertSame('finalizada', $jornada->fresh()->estado);
        $this->assertSame($segundo->equipo_b_id, $this->ganadorGuardado($jornada));
    }

    public function test_sin_empate_no_hay_desempate(): void
    {
        $jornada = $this->jornada(3, null, ['puntos_para_ganar' => 1]);
        $this->iniciar($jornada);
        // El primero que juega gana sus dos partidos
        $equipo = $this->enJuego($jornada)->equipo_a_id;
        $this->anotar($jornada, 'a', 1);
        while ($partido = $this->enJuego($jornada)) {
            $this->anotar($jornada, $partido->equipo_b_id === $equipo ? 'b' : 'a', 1);
        }
        $this->assertSame('finalizada', $jornada->fresh()->estado);
        $this->postJson("/api/jornadas/{$jornada->id}/desempate")->assertStatus(422);
    }

    public function test_puntos_para_ganar_solo_antes_de_iniciar_y_por_quien_organiza(): void
    {
        $jornada = $this->jornada(2);
        $ruta = "/api/jornadas/{$jornada->id}/puntos-para-ganar";

        $this->actingAs($this->usuario())->patchJson($ruta, ['puntos_para_ganar' => 3])->assertForbidden();
        $this->actingAs($this->organiza)->patchJson($ruta, ['puntos_para_ganar' => 0])->assertStatus(422);
        $this->patchJson($ruta, ['puntos_para_ganar' => 3])->assertOk();
        $this->assertSame(3, $jornada->fresh()->puntos_para_ganar);
        $this->patchJson($ruta, ['puntos_para_ganar' => null])->assertOk();
        $this->assertNull($jornada->fresh()->puntos_para_ganar);

        $this->iniciar($jornada);
        $this->patchJson($ruta, ['puntos_para_ganar' => 5])->assertStatus(422);
    }
}
