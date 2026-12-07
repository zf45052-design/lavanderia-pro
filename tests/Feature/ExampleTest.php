<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ExampleTest extends TestCase
{
    use RefreshDatabase;

    public function test_sin_sesion_redirige_al_login(): void
    {
        $this->get('/')->assertRedirect('/login');
        $this->get('/pedidos')->assertRedirect('/login');
        $this->get('/login')->assertOk()->assertSee('Ingresar');
    }

    public function test_login_correcto_e_incorrecto(): void
    {
        $user = User::factory()->create(['email' => 'ana@test.com', 'password' => 'secreta123']);

        $this->post('/login', ['email' => 'ana@test.com', 'password' => 'mala'])
            ->assertSessionHasErrors(['email' => 'El correo o la contraseña son incorrectos.']);
        $this->assertGuest();

        $this->post('/login', ['email' => 'ana@test.com', 'password' => 'secreta123'])
            ->assertRedirect('/');
        $this->assertAuthenticatedAs($user);

        $this->get('/')->assertOk()->assertSee($user->name);

        $this->post('/logout')->assertRedirect('/login');
        $this->assertGuest();
    }

    public function test_cambiar_contrasena(): void
    {
        $user = User::factory()->create(['password' => 'secreta123']);
        $this->actingAs($user);

        $this->put('/mi-contrasena', [
            'password_actual' => 'equivocada',
            'password' => 'nueva12345',
            'password_confirmation' => 'nueva12345',
        ])->assertSessionHasErrors('password_actual');

        $this->put('/mi-contrasena', [
            'password_actual' => 'secreta123',
            'password' => 'nueva12345',
            'password_confirmation' => 'nueva12345',
        ])->assertRedirect('/');

        $this->assertTrue(password_verify('nueva12345', $user->fresh()->password));
    }

    public function test_administrar_usuarios(): void
    {
        $yo = User::factory()->create();
        $this->actingAs($yo);

        $this->post('/usuarios', [
            'name' => 'Empleado',
            'email' => 'empleado@test.com',
            'rol' => 'cajero',
            'password' => 'clave12345',
            'password_confirmation' => 'clave12345',
        ])->assertRedirect('/usuarios');

        $empleado = User::firstWhere('email', 'empleado@test.com');
        $this->assertNotNull($empleado);
        $this->get('/usuarios')->assertOk()->assertSee('Empleado');

        // No puede eliminarse a sí mismo
        $this->delete("/usuarios/{$yo->id}")->assertSessionHas('error');
        $this->assertNotNull($yo->fresh());

        $this->delete("/usuarios/{$empleado->id}");
        $this->assertNull($empleado->fresh());
    }
}
