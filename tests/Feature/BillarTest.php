<?php

namespace Tests\Feature;

use App\Models\Bola;
use App\Models\Jornada;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

// Billar: reparto de bolas, marcar bolas y bola 8 (Bola y PuntajeController::marcarBola)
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

    public function test_bola_8_la_8_va_al_final_y_quien_la_mete_gana(): void
    {
        $jornada = $this->billar(2, ['modo_billar' => 'bola8']);
        $this->iniciar($jornada);
        [$lisas, $rayadas] = $jornada->equipos()->orderBy('id')->get();
        $ocho = Bola::where('jornada_id', $jornada->id)->where('numero', 8)->first();
        $this->assertNull($ocho->equipo_id);
        $this->assertSame(range(1, 7), $lisas->bolas()->orderBy('numero')->pluck('numero')->all());

        $this->marcar($ocho, true)->assertStatus(422)->assertJsonPath('message', 'Falta decir qué equipo metió la 8');
        $this->marcar($ocho, true, $lisas->id)->assertStatus(422);

        foreach ($lisas->bolas()->get() as $bola) {
            $this->marcar($bola, true)->assertOk();
        }
        $this->marcar($ocho, true, $lisas->id)->assertOk();

        $this->assertSame('finalizada', $jornada->fresh()->estado);
        $this->assertDatabaseHas('resultados', ['jornada_id' => $jornada->id, 'equipo_ganador_id' => $lisas->id]);
        $this->assertEquals(8, $lisas->puntaje()->first()->valor);
        $this->assertEquals(0, $rayadas->puntaje()->first()->valor);
    }

    public function test_bola_8_solo_entre_dos_equipos(): void
    {
        $jornada = $this->billar(3, ['modo_billar' => 'bola8']);
        $this->actingAs($this->organiza)->postJson("/api/jornadas/{$jornada->id}/iniciar")
            ->assertStatus(422)->assertJsonPath('message', 'Bola 8 se juega entre 2 equipos');
    }
}
