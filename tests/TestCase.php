<?php

namespace Tests;

use App\Models\Equipo;
use App\Models\Inscripcion;
use App\Models\Jornada;
use App\Models\Juego;
use App\Models\Participante;
use App\Models\User;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Support\Str;

abstract class TestCase extends BaseTestCase
{
    // Ayudas para armar los datos de cada prueba. La base es SQLite en memoria (phpunit.xml)
    // y RefreshDatabase la deja vacía en cada prueba: nunca se toca la base real.

    protected function usuario(?string $nombre = null): User
    {
        return User::create(['username' => $nombre ?? 'u' . Str::random(8), 'password' => 'secreto123']);
    }

    protected function juego(string $nombre = 'Futbolín', string $modalidad = 'puntos'): Juego
    {
        // El nombre del juego es único: si ya está, se usa ese
        return Juego::firstOrCreate(['nombre' => $nombre], ['modalidad' => $modalidad]);
    }

    // Una jornada en estado "creada" con $cuantos equipos de una persona cada uno.
    // La persona del primer equipo es quien organiza y tiene cuenta ($this->organiza).
    protected User $organiza;

    protected function jornada(int $cuantos, ?Juego $juego = null, array $extra = []): Jornada
    {
        $this->organiza = $this->usuario();
        $jornada = Jornada::create([
            'nombre' => 'Jornada de prueba',
            'codigo_acceso' => Str::upper(Str::random(6)),
            'juego_id' => ($juego ?? $this->juego())->id,
            ...$extra,
        ]);
        for ($i = 0; $i < $cuantos; $i++) {
            $persona = $this->inscribir($jornada, "Persona $i", $i === 0 ? $this->organiza : null, $i === 0 ? 'organizador' : 'participante');
            $equipo = Equipo::create(['jornada_id' => $jornada->id, 'nombre' => 'Equipo ' . ($i + 1)]);
            $equipo->participantes()->attach($persona->id);
        }
        return $jornada;
    }

    protected function inscribir(Jornada $jornada, string $nombre, ?User $user = null, string $rol = 'participante'): Participante
    {
        $persona = Participante::create(['nombre' => $nombre, 'user_id' => $user?->id]);
        Inscripcion::create(['jornada_id' => $jornada->id, 'participante_id' => $persona->id, 'rol' => $rol]);
        return $persona;
    }

    // Inicia la jornada por la API, como lo hace el front
    protected function iniciar(Jornada $jornada): void
    {
        $this->actingAs($this->organiza)->postJson("/api/jornadas/{$jornada->id}/iniciar")->assertOk();
    }
}
