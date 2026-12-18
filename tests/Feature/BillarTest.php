<?php

namespace Tests\Feature;

use App\Models\Bola;
use App\Models\Jornada;
use App\Models\Resultado;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

// Billar: reparto de bolas, marcar bolas, fin de todos contra todos y bola 8 (mesa abierta) (Bola y PuntajeController::marcarBola)
class BillarTest extends TestCase
{
    use RefreshDatabase;

    private function billar(int $equipos, array $extra = []): Jornada
    {
        return $this->jornada($equipos, $this->juego('Billar', 'billar'), $extra);
    }

    private function marcar(Bola $bola, bool $perdida, ?int $equipoId = null)
    {
        return $this->actingAs($this->organiza)->patchJson("/api/bolas/{$bola->id}", array_filter([
            'perdida' => $perdida,
            'equipo_id' => $equipoId,
        ], fn ($v) => $v !== null));
    }

    public function test_reparte_las_15_bolas_parejo_y_no_arma_partidos(): void
    {
        $jornada = $this->billar(3);
        $this->iniciar($jornada);

        $this->assertSame(15, Bola::where('jornada_id', $jornada->id)->count());
        foreach ($jornada->equipos()->with('puntaje')->get() as $equipo) {
            $this->assertSame(5, $equipo->bolas()->count());
            // El puntaje son las bolas que le quedan
            $this->assertEquals(5, $equipo->puntaje->valor);
        }
        $this->assertSame(0, $jornada->partidos()->count());
    }

    public function test_las_bolas_que_sobran_se_excluyen_o_se_reparten(): void
    {
        $excluir = $this->billar(4);
        $this->iniciar($excluir);
        $this->assertSame(12, Bola::where('jornada_id', $excluir->id)->count());

        $repartir = $this->billar(4, ['bolas_sobrantes' => 'repartir']);
        $this->iniciar($repartir);
        $cuantas = $repartir->equipos()->orderBy('id')->withCount('bolas')->pluck('bolas_count')->all();
        $this->assertSame([4, 4, 4, 3], $cuantas);
    }

    public function test_perder_una_bola_baja_el_puntaje_y_solo_quien_organiza_la_devuelve(): void
    {
        $jornada = $this->billar(2);
        $this->iniciar($jornada);
        $equipo = $jornada->equipos()->orderBy('id')->first();
        $bola = $equipo->bolas()->first();

        $this->marcar($bola, true)->assertOk();
        $this->assertEquals(6, $equipo->puntaje()->first()->valor);
        $this->marcar($bola, true)->assertStatus(422);

        $this->actingAs($this->usuario())->patchJson("/api/bolas/{$bola->id}", ['perdida' => false])->assertForbidden();
        $this->marcar($bola, false)->assertOk();
        $this->assertEquals(7, $equipo->puntaje()->first()->valor);
        $this->assertDatabaseCount('historial_bolas', 2);
    }

    public function test_todos_contra_todos_termina_cuando_queda_un_equipo(): void
    {
        $jornada = $this->billar(3);
        $this->iniciar($jornada);
        [$uno, $dos, $tres] = $jornada->equipos()->orderBy('id')->get();
        foreach ($dos->bolas()->get() as $bola) {
            $this->marcar($bola, true)->assertOk();
        }
        $this->assertSame('en_juego', $jornada->fresh()->estado);

        foreach ($tres->bolas()->get() as $bola) {
            $this->marcar($bola, true)->assertOk();
        }
        $this->assertSame('finalizada', $jornada->fresh()->estado);
        $this->assertDatabaseHas('resultados', ['jornada_id' => $jornada->id, 'equipo_ganador_id' => $uno->id]);
        // Ya no se marcan bolas del ganador
        $this->marcar($uno->bolas()->first(), true)->assertStatus(422);
    }

    public function test_todos_contra_todos_corregir_una_bola_abre_otra_vez(): void
    {
        $jornada = $this->billar(2);
        $this->iniciar($jornada);
        [$uno, $dos] = $jornada->equipos()->orderBy('id')->get();
        foreach ($dos->bolas()->get() as $bola) {
            $this->marcar($bola, true)->assertOk();
        }
        $this->assertSame('finalizada', $jornada->fresh()->estado);

        // Quien juega no corrige; quien organiza devuelve una bola y el equipo vuelve a jugar
        $bola = $dos->bolas()->first();
        $this->actingAs($this->usuario())->patchJson("/api/bolas/{$bola->id}", ['perdida' => false])->assertForbidden();
        $this->marcar($bola, false)->assertOk();
        $this->assertSame('en_juego', $jornada->fresh()->estado);
        $this->assertDatabaseMissing('resultados', ['jornada_id' => $jornada->id]);
        $this->assertEquals(1, $dos->puntaje()->first()->valor);

        // Si la vuelve a perder, termina otra vez con un solo resultado
        $this->marcar($bola, true)->assertOk();
        $this->assertSame([$uno->id], Resultado::where('jornada_id', $jornada->id)->pluck('equipo_ganador_id')->all());
    }

    public function test_bola_8_empieza_con_la_mesa_abierta_y_la_primera_bola_decide_los_grupos(): void
    {
        $jornada = $this->billar(2, ['modo_billar' => 'bola8']);
        $this->iniciar($jornada);
        [$a, $b] = $jornada->equipos()->orderBy('id')->get();
        $this->assertSame(15, Bola::where('jornada_id', $jornada->id)->whereNull('equipo_id')->count());
        $tres = Bola::where('jornada_id', $jornada->id)->where('numero', 3)->first();
        $ocho = Bola::where('jornada_id', $jornada->id)->where('numero', 8)->first();

        $this->marcar($tres, true)->assertStatus(422)->assertJsonPath('message', 'Falta decir qué equipo metió la bola');
        // Con la mesa abierta la 8 no entra
        $this->marcar($ocho, true, $a->id)->assertStatus(422);

        // El segundo equipo mete la 3: se queda con las lisas y el primero con las rayadas
        $this->marcar($tres, true, $b->id)->assertOk();
        $this->assertSame(range(1, 7), $b->bolas()->orderBy('numero')->pluck('numero')->all());
        $this->assertSame(range(9, 15), $a->bolas()->orderBy('numero')->pluck('numero')->all());
        $this->assertNull($ocho->fresh()->equipo_id);
        $this->assertEquals(1, $b->puntaje()->first()->valor);

        // Si quien organiza la devuelve y no queda ninguna metida, la mesa se abre otra vez
        $this->marcar($tres, false)->assertOk();
        $this->assertSame(15, Bola::where('jornada_id', $jornada->id)->whereNull('equipo_id')->count());
        $this->marcar($tres, true, $a->id)->assertOk();
        $this->assertSame(range(1, 7), $a->bolas()->orderBy('numero')->pluck('numero')->all());
    }

    public function test_bola_8_la_8_va_al_final_y_quien_la_mete_gana(): void
    {
        $jornada = $this->billar(2, ['modo_billar' => 'bola8']);
        $this->iniciar($jornada);
        [$lisas, $rayadas] = $jornada->equipos()->orderBy('id')->get();
        $ocho = Bola::where('jornada_id', $jornada->id)->where('numero', 8)->first();
        $this->marcar(Bola::where('jornada_id', $jornada->id)->where('numero', 1)->first(), true, $lisas->id)->assertOk();

        $this->marcar($ocho, true)->assertStatus(422)->assertJsonPath('message', 'Falta decir qué equipo metió la 8');
        $this->marcar($ocho, true, $lisas->id)->assertStatus(422);

        foreach ($lisas->bolas()->where('perdida', false)->get() as $bola) {
            $this->marcar($bola, true)->assertOk();
        }
        $this->marcar($ocho, true, $lisas->id)->assertOk();

        $this->assertSame('finalizada', $jornada->fresh()->estado);
        $this->assertDatabaseHas('resultados', ['jornada_id' => $jornada->id, 'equipo_ganador_id' => $lisas->id]);
        $this->assertEquals(8, $lisas->puntaje()->first()->valor);
        $this->assertEquals(0, $rayadas->puntaje()->first()->valor);
    }

    public function test_devolver_la_8_abre_otra_vez_la_partida(): void
    {
        $jornada = $this->billar(2, ['modo_billar' => 'bola8']);
        $this->iniciar($jornada);
        [$lisas, $rayadas] = $jornada->equipos()->orderBy('id')->get();
        $ocho = Bola::where('jornada_id', $jornada->id)->where('numero', 8)->first();
        $this->marcar(Bola::where('jornada_id', $jornada->id)->where('numero', 1)->first(), true, $lisas->id)->assertOk();
        foreach ([...$lisas->bolas()->where('perdida', false)->get(), ...$rayadas->bolas()->get()] as $bola) {
            $this->marcar($bola, true)->assertOk();
        }
        $this->marcar($ocho, true, $lisas->id)->assertOk();

        // Solo quien organiza, y solo la 8: las demás bolas ya no se tocan
        $this->actingAs($this->usuario())->patchJson("/api/bolas/{$ocho->id}", ['perdida' => false])->assertForbidden();
        $this->marcar($lisas->bolas()->where('numero', 1)->first(), false)->assertStatus(422);
        $this->assertSame('finalizada', $jornada->fresh()->estado);

        $this->marcar($ocho, false)->assertOk();
        $this->assertSame('en_juego', $jornada->fresh()->estado);
        $this->assertNull($ocho->fresh()->equipo_id);
        $this->assertDatabaseMissing('resultados', ['jornada_id' => $jornada->id]);
        $this->assertEquals(7, $lisas->puntaje()->first()->valor);
        $this->assertFalse((bool) $lisas->puntaje()->first()->bloqueado);

        // Ahora la mete el otro equipo: queda un solo resultado, con el ganador nuevo
        $this->marcar($ocho, true, $rayadas->id)->assertOk();
        $this->assertSame('finalizada', $jornada->fresh()->estado);
        $this->assertSame([$rayadas->id], Resultado::where('jornada_id', $jornada->id)->pluck('equipo_ganador_id')->all());
    }

    public function test_si_se_termino_sin_la_8_no_se_abre_otra_vez(): void
    {
        $jornada = $this->billar(2, ['modo_billar' => 'bola8']);
        $this->iniciar($jornada);
        $ocho = Bola::where('jornada_id', $jornada->id)->where('numero', 8)->first();
        $jornada->fresh()->terminar();

        $this->marcar($ocho, false)->assertStatus(422);
        $this->assertSame('finalizada', $jornada->fresh()->estado);
    }

    public function test_bola_8_solo_entre_dos_equipos(): void
    {
        $jornada = $this->billar(3, ['modo_billar' => 'bola8']);
        $this->actingAs($this->organiza)->postJson("/api/jornadas/{$jornada->id}/iniciar")
            ->assertStatus(422)->assertJsonPath('message', 'Bola 8 se juega entre 2 equipos');
    }
}
