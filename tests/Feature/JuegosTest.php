<?php

namespace Tests\Feature;

use App\Models\Juego;
use App\Models\User;
use App\Models\Voto;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

// Catálogo de juegos: solo el admin de la plataforma crea, edita, oculta, muestra o elimina (JuegoController)
class JuegosTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        $admin = $this->usuario();
        // es_admin no se puede mandar desde la API: se pone a mano
        $admin->forceFill(['es_admin' => true])->save();
        return $admin;
    }

    public function test_sin_sesion_no_se_crea_ni_se_oculta(): void
    {
        $juego = $this->juego();
        $this->postJson('/api/juegos', ['nombre' => 'Dardos'])->assertUnauthorized();
        $this->patchJson("/api/juegos/{$juego->id}/disponible")->assertUnauthorized();
        $this->assertDatabaseCount('juegos', 1);
        $this->assertTrue((bool) $juego->fresh()->disponible);
    }

    public function test_quien_no_es_admin_no_crea_ni_oculta(): void
    {
        $juego = $this->juego();
        $usuario = $this->usuario();

        // Aunque el formulario venga mal, primero se revisa el permiso
        $this->actingAs($usuario)->postJson('/api/juegos', [])
            ->assertForbidden()->assertJsonPath('message', 'Solo el admin de la plataforma puede crear juegos');
        $this->actingAs($usuario)->patchJson("/api/juegos/{$juego->id}/disponible")
            ->assertForbidden()->assertJsonPath('message', 'Solo el admin de la plataforma puede ocultar o mostrar juegos');
        $this->assertDatabaseCount('juegos', 1);
        $this->assertTrue((bool) $juego->fresh()->disponible);
    }

    public function test_el_admin_crea_oculta_y_muestra(): void
    {
        $admin = $this->admin();
        $this->actingAs($admin)->postJson('/api/juegos', ['nombre' => 'Dardos', 'tipo' => 'punteria'])->assertCreated();
        $this->actingAs($admin)->postJson('/api/juegos', ['nombre' => 'Dardos'])
            ->assertStatus(422)->assertJsonPath('message', 'Ya existe un juego con ese nombre');

        $juego = Juego::where('nombre', 'Dardos')->first();
        $this->actingAs($admin)->patchJson("/api/juegos/{$juego->id}/disponible")->assertOk();
        $this->assertFalse((bool) $juego->fresh()->disponible);
        $this->actingAs($admin)->patchJson("/api/juegos/{$juego->id}/disponible")->assertOk();
        $this->assertTrue((bool) $juego->fresh()->disponible);
    }

    public function test_quien_no_es_admin_no_edita_ni_elimina(): void
    {
        $juego = $this->juego();
        $this->putJson("/api/juegos/{$juego->id}", ['nombre' => 'Otro'])->assertUnauthorized();
        $this->deleteJson("/api/juegos/{$juego->id}")->assertUnauthorized();

        $usuario = $this->usuario();
        $this->actingAs($usuario)->putJson("/api/juegos/{$juego->id}", ['nombre' => 'Otro'])
            ->assertForbidden()->assertJsonPath('message', 'Solo el admin de la plataforma puede editar juegos');
        $this->actingAs($usuario)->deleteJson("/api/juegos/{$juego->id}")
            ->assertForbidden()->assertJsonPath('message', 'Solo el admin de la plataforma puede eliminar juegos');
        $this->assertSame('Futbolín', $juego->fresh()->nombre);
    }

    public function test_el_admin_edita_cualquier_juego(): void
    {
        $admin = $this->admin();
        $billar = $this->juego('Billar', 'billar');
        $this->juego('Dardos');

        // Guardar con el mismo nombre no choca con él mismo
        $this->actingAs($admin)->putJson("/api/juegos/{$billar->id}", ['nombre' => 'Billar', 'descripcion' => 'Mesa del fondo', 'tipo' => 'mesa'])
            ->assertOk()->assertJsonPath('data.descripcion', 'Mesa del fondo');
        $this->actingAs($admin)->putJson("/api/juegos/{$billar->id}", ['nombre' => 'Pool'])->assertOk();
        $this->assertSame('Pool', $billar->fresh()->nombre);
        $this->assertSame('billar', $billar->fresh()->modalidad);

        $this->actingAs($admin)->putJson("/api/juegos/{$billar->id}", ['nombre' => 'Dardos'])
            ->assertStatus(422)->assertJsonPath('message', 'Ya existe un juego con ese nombre');
        $this->actingAs($admin)->putJson("/api/juegos/{$billar->id}", ['nombre' => ''])
            ->assertStatus(422)->assertJsonPath('message', 'El nombre es obligatorio');
    }

    public function test_el_admin_elimina_un_juego_que_no_se_jugo(): void
    {
        $admin = $this->admin();
        $usado = $this->juego('Billar', 'billar');
        $jornada = $this->jornada(2, $usado);
        $libre = $this->juego('Dardos');
        // Un voto por Dardos en esa jornada: se borra con el juego
        Voto::create(['jornada_id' => $jornada->id, 'participante_id' => $jornada->participantes()->first()->id, 'juego_id' => $libre->id]);

        $this->actingAs($admin)->deleteJson("/api/juegos/{$libre->id}")->assertOk();
        $this->assertDatabaseMissing('juegos', ['id' => $libre->id]);
        $this->assertDatabaseMissing('votos', ['juego_id' => $libre->id]);

        // El que ya se eligió en una jornada no se borra: el historial lo necesita
        $this->actingAs($admin)->deleteJson("/api/juegos/{$usado->id}")
            ->assertStatus(409)->assertJsonPath('message', 'No se puede eliminar: Billar ya se eligió en 1 jornada. Ocúltalo para que no salga más.');
        $this->assertDatabaseHas('juegos', ['id' => $usado->id]);
    }
}
