<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

// Crear cuenta, entrar y salir (AutenticacionController y RegistrarUsuarioRequest)
class CuentaTest extends TestCase
{
    use RefreshDatabase;

    private function registrar(array $datos)
    {
        return $this->postJson('/api/user/registrar', $datos);
    }

    public function test_crea_la_cuenta_y_devuelve_un_token(): void
    {
        $this->registrar(['username' => 'ana_1', 'password' => '123456', 'password_confirmation' => '123456'])
            ->assertCreated()
            ->assertJsonPath('data.user.username', 'ana_1')
            ->assertJsonStructure(['data' => ['token']]);
        $this->assertDatabaseHas('users', ['username' => 'ana_1']);
    }

    public function test_acepta_letras_con_acento_y_contrasena_de_72(): void
    {
        $clave = str_repeat('a', 72);
        $this->registrar(['username' => 'Sofía-ñ', 'password' => $clave, 'password_confirmation' => $clave])->assertCreated();
    }

    // Cada caso: lo que se manda y el mensaje que tiene que volver
    public static function datosMalos(): array
    {
        $largo = str_repeat('a', 73);
        return [
            'usuario corto' => [['username' => 'ab', 'password' => '123456', 'password_confirmation' => '123456'], 'El username debe ser de minimo 3 caracteres'],
            'usuario con @' => [['username' => 'yo@pull.srl', 'password' => '123456', 'password_confirmation' => '123456'], 'El username solo puede tener letras, numeros, guiones y guiones bajos'],
            'usuario número' => [['username' => 12345, 'password' => '123456', 'password_confirmation' => '123456'], 'El username debe ser texto'],
            'sin usuario' => [['password' => '123456', 'password_confirmation' => '123456'], 'El username  es obligatorio'],
            'sin contraseña' => [['username' => 'ana_2'], 'La contrasenia es obligatoria'],
            'contraseña número' => [['username' => 'ana_2', 'password' => 1234567, 'password_confirmation' => 1234567], 'La contrasenia debe ser texto'],
            'contraseña de 5' => [['username' => 'ana_2', 'password' => '12345', 'password_confirmation' => '12345'], 'La contrasenia debe ser de minimo 6 caracteres'],
            'contraseña de 73' => [['username' => 'ana_2', 'password' => $largo, 'password_confirmation' => $largo], 'La contrasenia debe ser de maximo 72 caracteres'],
            'sin repetir' => [['username' => 'ana_2', 'password' => '123456'], 'Las contrasenias no coinciden'],
            'repetida distinta' => [['username' => 'ana_2', 'password' => '123456', 'password_confirmation' => '123457'], 'Las contrasenias no coinciden'],
        ];
    }

    #[DataProvider('datosMalos')]
    public function test_rechaza_datos_malos(array $datos, string $mensaje): void
    {
        $this->registrar($datos)->assertStatus(422)->assertJsonPath('message', $mensaje);
        $this->assertDatabaseCount('users', 0);
    }

    public function test_no_deja_repetir_usuario(): void
    {
        $this->usuario('ana_1');
        $this->registrar(['username' => 'ana_1', 'password' => '123456', 'password_confirmation' => '123456'])
            ->assertStatus(422)
            ->assertJsonPath('message', 'El username ya esta ocupado');
    }

    public function test_entra_con_la_contrasena_correcta(): void
    {
        $this->usuario('ana_1');
        $this->postJson('/api/user/login', ['username' => 'ana_1', 'password' => 'secreto123'])
            ->assertOk()
            ->assertJsonStructure(['data' => ['token']]);
        $this->postJson('/api/user/login', ['username' => 'ana_1', 'password' => 'otra'])->assertStatus(401);
        $this->postJson('/api/user/login', ['username' => 'nadie', 'password' => 'secreto123'])->assertStatus(401);
    }
}
