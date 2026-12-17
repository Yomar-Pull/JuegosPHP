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

    private function cambiar(Jornada $jornada, string $ruta, array $datos)
    {
        return $this->actingAs($this->organiza)->patchJson("/api/jornadas/{$jornada->id}/$ruta", $datos);
    }

    private function elegir(Jornada $jornada, string $ruta)
    {
        return $this->actingAs($this->organiza)->postJson("/api/jornadas/{$jornada->id}/$ruta");
    }

    public function test_contar_los_votos_cierra_la_votacion_y_se_puede_abrir_otra_vez(): void
    {
        $jornada = $this->jornada(2);
        $arcade = $this->juego('Arcade');
        $this->votar($jornada, $arcade->id)->assertSuccessful();
        $this->elegir($jornada, 'votacion')->assertOk()->assertJsonPath('votacion_abierta', false);

        $otra = $this->inscribir($jornada, 'Llega tarde');
        $voto = ['participante_id' => $otra->id, 'juego_id' => $arcade->id];
        $this->postJson("/api/jornadas/{$jornada->id}/votos", $voto)
            ->assertStatus(422)->assertJsonPath('message', 'La votación está cerrada');

        $this->cambiar($jornada, 'votacion-abierta', ['votacion_abierta' => true])->assertOk();
        $this->postJson("/api/jornadas/{$jornada->id}/votos", $voto)->assertSuccessful();
        // Los votos de antes se conservan
        $this->assertDatabaseCount('votos', 2);
    }

    public function test_por_votacion_no_se_sortea(): void
    {
        $jornada = $this->jornada(2);
        $this->cambiar($jornada, 'metodo-seleccion', ['metodo_seleccion' => 'votacion'])->assertOk();

        $this->elegir($jornada, 'sorteo')->assertStatus(422)->assertJsonPath('message', 'En esta jornada el juego se elige por votación');
        $this->votar($jornada, $this->juego('Arcade')->id)->assertSuccessful();
    }

    public function test_por_sorteo_no_se_vota(): void
    {
        $jornada = $this->jornada(2);
        $arcade = $this->juego('Arcade');
        $this->votar($jornada, $arcade->id)->assertSuccessful();
        $this->cambiar($jornada, 'metodo-seleccion', ['metodo_seleccion' => 'sorteo'])->assertOk();

        $mensaje = 'En esta jornada el juego se elige por sorteo';
        $this->votar($jornada, $arcade->id)->assertStatus(422)->assertJsonPath('message', $mensaje);
        $this->elegir($jornada, 'votacion')->assertStatus(422)->assertJsonPath('message', $mensaje);
        $this->cambiar($jornada, 'votacion-abierta', ['votacion_abierta' => true])->assertStatus(422)->assertJsonPath('message', $mensaje);
        $this->elegir($jornada, 'sorteo')->assertOk();
    }

    public function test_solo_quien_organiza_cambia_el_metodo_y_la_votacion_antes_de_empezar(): void
    {
        $jornada = $this->jornada(2);
        $cambios = ['metodo-seleccion' => ['metodo_seleccion' => 'sorteo'], 'votacion-abierta' => ['votacion_abierta' => false]];

        foreach ($cambios as $ruta => $datos) {
            $this->patchJson("/api/jornadas/{$jornada->id}/$ruta", $datos)->assertUnauthorized();
        }
        $this->cambiar($jornada, 'metodo-seleccion', ['metodo_seleccion' => 'dados'])->assertStatus(422);
        foreach ($cambios as $ruta => $datos) {
            $this->actingAs($this->usuario())->patchJson("/api/jornadas/{$jornada->id}/$ruta", $datos)->assertForbidden();
        }
        $jornada->update(['estado' => 'en_juego']);
        foreach ($cambios as $ruta => $datos) {
            $this->cambiar($jornada, $ruta, $datos)->assertStatus(422)->assertJsonPath('message', 'La partida ya empezó');
        }
        $this->assertNull($jornada->fresh()->metodo_seleccion);
        $this->assertTrue($jornada->fresh()->votacion_abierta);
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
