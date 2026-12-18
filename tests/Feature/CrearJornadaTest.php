<?php

namespace Tests\Feature;

use App\Models\Jornada;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

// Crear una jornada: quien la crea entra como organizador con su nombre y su oso (JornadaController::crearJornada)
class CrearJornadaTest extends TestCase
{
    use RefreshDatabase;

    public function test_quien_crea_elige_su_nombre_y_su_oso(): void
    {
        $usuario = $this->usuario('ana_1');
        $id = $this->actingAs($usuario)->postJson('/api/jornadas', ['nombre' => 'Viernes', 'apodo' => ' Anita ', 'personaje' => 'corona'])
            ->assertCreated()->json('data.id');

        $organiza = Jornada::find($id)->participantes()->first();
        $this->assertSame('Anita', $organiza->nombre);
        $this->assertSame('corona', $organiza->personaje);
        $this->assertSame('organizador', $organiza->pivot->rol);
        $this->assertSame($usuario->id, $organiza->user_id);
    }

    public function test_sin_elegir_usa_su_usuario_y_el_oso_normal(): void
    {
        $id = $this->actingAs($this->usuario('ana_1'))->postJson('/api/jornadas', ['nombre' => 'Viernes', 'apodo' => '  '])
            ->assertCreated()->json('data.id');

        $organiza = Jornada::find($id)->participantes()->first();
        $this->assertSame('ana_1', $organiza->nombre);
        $this->assertSame('normal', $organiza->personaje);
    }

    public function test_rechaza_un_oso_que_no_existe_o_un_nombre_largo(): void
    {
        $usuario = $this->usuario();
        $this->actingAs($usuario)->postJson('/api/jornadas', ['nombre' => 'Viernes', 'personaje' => 'dragon'])->assertStatus(422);
        $this->actingAs($usuario)->postJson('/api/jornadas', ['nombre' => 'Viernes', 'apodo' => str_repeat('a', 21)])
            ->assertStatus(422)->assertJsonPath('message', 'Tu nombre puede tener hasta 20 caracteres');
        $this->assertDatabaseCount('jornadas', 0);
    }
}
