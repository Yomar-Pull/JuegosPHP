<?php

namespace Tests\Feature;

use App\Models\Jornada;
use App\Models\Voto;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

// Elegir el juego: votar, elegir por votos y sortear (VotoController y JornadaController)
class SeleccionTest extends TestCase
{
    use RefreshDatabase;

    private function votar(Jornada $jornada, int $juegoId)
    {
        return $this->postJson("/api/jornadas/{$jornada->id}/votos", [
            'participante_id' => $jornada->participantes()->first()->id,
            'juego_id' => $juegoId,
        ]);
    }

    public function test_antes_de_empezar_se_vota_y_gana_el_juego_con_mas_votos(): void
    {
        $jornada = $this->jornada(2);
        $arcade = $this->juego('Arcade');

        $this->votar($jornada, $arcade->id)->assertSuccessful();
        $this->votar($jornada, $arcade->id)->assertStatus(422)->assertJsonPath('message', 'Ya votaste en esta jornada');

        $this->actingAs($this->organiza)->postJson("/api/jornadas/{$jornada->id}/votacion")->assertOk();
        $this->assertSame($arcade->id, $jornada->fresh()->juego_id);
    }

    public function test_antes_de_empezar_se_sortea_entre_los_juegos_disponibles(): void
    {
        $jornada = $this->jornada(2);
        $jornada->juego->forceFill(['disponible' => false])->save();
        $arcade = $this->juego('Arcade');

        $this->actingAs($this->organiza)->postJson("/api/jornadas/{$jornada->id}/sorteo")->assertOk();
        $this->assertSame($arcade->id, $jornada->fresh()->juego_id);
    }

    public static function estados(): array
    {
        return ['en juego' => ['en_juego'], 'finalizada' => ['finalizada']];
    }

    #[DataProvider('estados')]
    public function test_cuando_ya_empezo_no_se_vota_ni_cambia_el_juego(string $estado): void
    {
        $jornada = $this->jornada(2);
        $arcade = $this->juego('Arcade');
        // Con el juego de la jornada oculto y un voto por Arcade, votación y sorteo lo cambiarían seguro
        $jornada->juego->forceFill(['disponible' => false])->save();
        Voto::create(['jornada_id' => $jornada->id, 'participante_id' => $jornada->participantes()->latest('participantes.id')->first()->id, 'juego_id' => $arcade->id]);
        $jornada->update(['estado' => $estado]);

        $this->votar($jornada, $arcade->id)->assertStatus(422)->assertJsonPath('message', 'La partida ya empezó');
        foreach (['votacion', 'sorteo'] as $ruta) {
            $this->actingAs($this->organiza)->postJson("/api/jornadas/{$jornada->id}/$ruta")
                ->assertStatus(422)->assertJsonPath('message', 'La partida ya empezó');
        }
        $this->assertDatabaseCount('votos', 1);
        $this->assertSame($jornada->juego_id, $jornada->fresh()->juego_id);
    }
}
