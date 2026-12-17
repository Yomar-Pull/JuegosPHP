<?php

namespace Tests\Feature;

use App\Models\Equipo;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

// Armar equipos a mano: poner, quitar y borrar (EquipoController)
class EquiposTest extends TestCase
{
    use RefreshDatabase;

    public function test_poner_a_una_persona_pide_cuenta_y_ser_quien_organiza(): void
    {
        $jornada = $this->jornada(2);
        $equipo = $jornada->equipos()->first();
        $nueva = $this->inscribir($jornada, 'Nueva');
        $ruta = "/api/equipos/{$equipo->id}/participantes";

        $this->postJson($ruta, ['participante_id' => $nueva->id])->assertUnauthorized();
        $this->actingAs($this->usuario())->postJson($ruta, ['participante_id' => $nueva->id])->assertForbidden();
        $this->actingAs($this->organiza)->postJson($ruta, ['participante_id' => $nueva->id])->assertOk();
        $this->assertTrue($equipo->participantes()->where('participantes.id', $nueva->id)->exists());
    }

    public function test_no_pone_a_quien_ya_tiene_equipo_ni_despues_de_iniciar(): void
    {
        $jornada = $this->jornada(2);
        [$uno, $dos] = $jornada->equipos()->orderBy('id')->get();
        $deUno = $uno->participantes()->first();

        $this->actingAs($this->organiza)
            ->postJson("/api/equipos/{$dos->id}/participantes", ['participante_id' => $deUno->id])
            ->assertStatus(422)->assertJsonPath('message', 'Esta persona ya tiene equipo');

        $this->iniciar($jornada);
        $nueva = $this->inscribir($jornada, 'Tarde');
        $this->postJson("/api/equipos/{$dos->id}/participantes", ['participante_id' => $nueva->id])->assertStatus(422);
    }

    public function test_quitar_deja_a_la_persona_inscrita_y_sin_equipo(): void
    {
        $jornada = $this->jornada(2);
        $equipo = $jornada->equipos()->first();
        $persona = $equipo->participantes()->first();
        $ruta = "/api/equipos/{$equipo->id}/participantes/{$persona->id}";

        $this->deleteJson($ruta)->assertUnauthorized();
        $this->actingAs($this->usuario())->deleteJson($ruta)->assertForbidden();
        $this->actingAs($this->organiza)->deleteJson($ruta)->assertOk();

        $this->assertFalse($equipo->participantes()->exists());
        $this->assertDatabaseHas('inscripciones', ['jornada_id' => $jornada->id, 'participante_id' => $persona->id]);
        // Ya no está en ese equipo
        $this->deleteJson($ruta)->assertStatus(422)->assertJsonPath('message', 'Esa persona no está en este equipo');
    }

    public function test_solo_borra_equipos_vacios(): void
    {
        $jornada = $this->jornada(2);
        $equipo = $jornada->equipos()->first();
        $persona = $equipo->participantes()->first();

        $this->actingAs($this->organiza)->deleteJson("/api/equipos/{$equipo->id}")
            ->assertStatus(422)->assertJsonPath('message', 'El equipo todavía tiene jugadores. Quítalos primero');

        $this->deleteJson("/api/equipos/{$equipo->id}/participantes/{$persona->id}")->assertOk();
        $this->deleteJson("/api/equipos/{$equipo->id}")->assertOk();
        $this->assertModelMissing($equipo);
        $this->deleteJson("/api/equipos/{$equipo->id}")->assertNotFound();
    }

    public function test_no_quita_ni_borra_despues_de_iniciar(): void
    {
        $jornada = $this->jornada(2);
        $this->iniciar($jornada);
        $equipo = $jornada->equipos()->first();
        $persona = $equipo->participantes()->first();

        $this->deleteJson("/api/equipos/{$equipo->id}/participantes/{$persona->id}")->assertStatus(422);
        $this->deleteJson("/api/equipos/{$equipo->id}")->assertStatus(422);
        $this->assertModelExists($equipo);
    }

    public function test_crear_equipo_no_deja_nombres_repetidos(): void
    {
        $jornada = $this->jornada(1);
        $ruta = "/api/jornadas/{$jornada->id}/equipos";
        $this->actingAs($this->organiza)->postJson($ruta, ['nombre' => 'Rojos'])->assertCreated();
        $this->postJson($ruta, ['nombre' => 'Rojos'])->assertStatus(422);
        $this->assertSame(1, Equipo::where('nombre', 'Rojos')->count());
    }
}
