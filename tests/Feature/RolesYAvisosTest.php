<?php

namespace Tests\Feature;

use App\Models\Aviso;
use App\Models\Cliente;
use App\Models\Pedido;
use App\Models\Prenda;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request as PeticionHttp;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class RolesYAvisosTest extends TestCase
{
    use RefreshDatabase;

    private function pedidoDeCaja(Cliente $cliente, array $items, array $extra = []): array
    {
        return array_merge([
            'cliente_id' => $cliente->id,
            'items' => $items,
            'fecha_recepcion' => today()->toDateString(),
            'a_cuenta' => 0,
        ], $extra);
    }

    private function camisa(): Prenda
    {
        return Prenda::create(['nombre' => 'Camisa', 'activo' => true, 'precio_lavado' => 5, 'precio_planchado' => 4, 'precio_lavado_planchado' => 8]);
    }

    // ==================== ROLES ====================

    public function test_el_cajero_no_entra_a_precios_usuarios_ni_borra(): void
    {
        $this->actingAs(User::factory()->cajero()->create());
        $cliente = Cliente::create(['nombre' => 'Ana']);
        $pedido = Pedido::create(['cliente_id' => $cliente->id, 'descripcion_prendas' => 'x', 'cantidad' => 1, 'total' => 10, 'fecha_recepcion' => today(), 'estado' => 'recibido']);

        $this->get('/prendas')->assertForbidden();
        $this->post('/prendas', ['nombre' => 'X'])->assertForbidden();
        $this->get('/usuarios')->assertForbidden();
        $this->delete("/pedidos/{$pedido->id}")->assertForbidden();
        $this->delete("/clientes/{$cliente->id}")->assertForbidden();
        $this->assertNotNull($pedido->fresh());

        // Lo que sí puede hacer
        $this->get('/pedidos/create')->assertOk();
        $this->get('/pedidos')->assertOk()->assertDontSee('bi-trash');
        $this->get('/avisos')->assertOk();
        $this->get('/')->assertOk()->assertDontSee('Ventas de los últimos 7 días')->assertDontSee('Usuarios y roles');
    }

    public function test_el_administrador_ve_ingresos_y_menu_completo(): void
    {
        $this->actingAs(User::factory()->create());

        $this->get('/')->assertOk()->assertSee('Ventas de los últimos 7 días')->assertSee('Usuarios y roles');
        $this->get('/prendas')->assertOk();
        $this->get('/usuarios')->assertOk();
    }

    public function test_el_cajero_cobra_a_precio_de_catalogo(): void
    {
        $camisa = $this->camisa();
        $cliente = Cliente::create(['nombre' => 'Ana']);
        $items = [
            ['prenda_id' => $camisa->id, 'descripcion' => 'Camisa', 'servicio' => 'Lavado y planchado', 'cantidad' => 2, 'precio_unitario' => 1],
            ['prenda_id' => null, 'descripcion' => 'Alfombra', 'servicio' => 'Lavado', 'cantidad' => 1, 'precio_unitario' => 30],
        ];

        // Cajero intenta cobrar la camisa a 1 Bs: el sistema usa 8 Bs del catálogo. La prenda libre sí respeta su precio.
        $this->actingAs(User::factory()->cajero()->create());
        $this->post('/pedidos', $this->pedidoDeCaja($cliente, $items));
        $this->assertEquals(2 * 8 + 30, (float) Pedido::latest('id')->first()->total);

        // El administrador sí puede hacer un precio especial
        $this->actingAs(User::factory()->create());
        $this->post('/pedidos', $this->pedidoDeCaja($cliente, $items));
        $this->assertEquals(2 * 1 + 30, (float) Pedido::latest('id')->first()->total);
    }

    public function test_administrar_usuarios_y_roles(): void
    {
        $admin = User::factory()->create();
        $this->actingAs($admin);

        $this->post('/usuarios', [
            'name' => 'Carla', 'email' => 'carla@lavanderia.com', 'rol' => 'cajero',
            'password' => 'secreto123', 'password_confirmation' => 'secreto123',
        ])->assertRedirect('/usuarios');

        $carla = User::firstWhere('email', 'carla@lavanderia.com');
        $this->assertSame('cajero', $carla->rol);
        $this->assertFalse($carla->esAdmin());

        $this->patch("/usuarios/{$carla->id}/rol", ['rol' => 'admin']);
        $this->assertTrue($carla->fresh()->esAdmin());

        // Nadie puede quitarse a sí mismo el rol de administrador
        $this->patch("/usuarios/{$admin->id}/rol", ['rol' => 'cajero'])->assertSessionHas('error');
        $this->assertTrue($admin->fresh()->esAdmin());
    }

    // ==================== AVISOS POR WHATSAPP ====================

    public function test_numero_de_whatsapp_del_cliente(): void
    {
        $this->assertSame('59171234567', (new Cliente(['telefono' => '712-34567']))->whatsapp);
        $this->assertSame('59171234567', (new Cliente(['telefono' => '+591 71234567']))->whatsapp);
        $this->assertNull((new Cliente(['telefono' => '123']))->whatsapp);
        $this->assertNull((new Cliente(['telefono' => null]))->whatsapp);
    }

    public function test_modo_manual_crea_aviso_pendiente_al_recibir_y_al_estar_listo(): void
    {
        $this->actingAs(User::factory()->cajero()->create());
        $cliente = Cliente::create(['nombre' => 'Rosa Quispe', 'telefono' => '71234567']);
        $items = [['descripcion' => 'Camisa', 'servicio' => 'Lavado', 'cantidad' => 3, 'precio_unitario' => 5]];

        $this->post('/pedidos', $this->pedidoDeCaja($cliente, $items))->assertSessionHas('avisoPendiente');
        $pedido = Pedido::first();

        $recibido = Aviso::firstWhere('tipo', 'recibido');
        $this->assertSame('pendiente', $recibido->estado);
        $this->assertSame('59171234567', $recibido->telefono);
        $this->assertStringContainsString('Hola Rosa', $recibido->mensaje);
        $this->assertStringContainsString('N.º ' . $pedido->numero, $recibido->mensaje);
        $this->assertStringStartsWith('https://wa.me/59171234567?text=', $recibido->enlace);

        // Marcar listo crea el aviso "listo" una sola vez
        $this->patch("/pedidos/{$pedido->id}/estado", ['estado' => 'listo']);
        $this->patch("/pedidos/{$pedido->id}/estado", ['estado' => 'listo']);
        $this->assertSame(1, Aviso::where('tipo', 'listo')->count());
        $this->assertNotNull($pedido->fresh()->listo_at);
        $this->assertStringContainsString('Saldo a pagar: 15,00 Bs', Aviso::firstWhere('tipo', 'listo')->mensaje);

        // Envío manual de un clic: se marca enviado y abre WhatsApp
        $this->post("/avisos/{$recibido->id}/manual")->assertRedirect($recibido->enlace);
        $this->assertSame('enviado', $recibido->fresh()->estado);
        $this->assertSame('manual', $recibido->fresh()->canal);

        $this->get('/avisos')->assertOk()->assertSee('Modo manual asistido')->assertSee('Rosa Quispe');
    }

    public function test_cliente_sin_telefono_queda_registrado(): void
    {
        $this->actingAs(User::factory()->create());
        $cliente = Cliente::create(['nombre' => 'Luis']);
        $this->post('/pedidos', $this->pedidoDeCaja($cliente, [['descripcion' => 'Terno', 'servicio' => 'Lavado', 'cantidad' => 1, 'precio_unitario' => 25]]))
            ->assertSessionMissing('avisoPendiente');

        $this->assertSame('sin_telefono', Aviso::first()->estado);
    }

    public function test_modo_automatico_envia_por_la_api_de_whatsapp(): void
    {
        config(['services.whatsapp.token' => 'token-de-prueba', 'services.whatsapp.phone_id' => '123456']);
        Http::fake(['graph.facebook.com/*' => Http::response(['messages' => [['id' => 'wamid.1']]])]);

        $this->actingAs(User::factory()->create());
        $cliente = Cliente::create(['nombre' => 'Ana', 'telefono' => '70011122']);
        $this->post('/pedidos', $this->pedidoDeCaja($cliente, [['descripcion' => 'Camisa', 'servicio' => 'Lavado', 'cantidad' => 1, 'precio_unitario' => 5]]))
            ->assertSessionMissing('avisoPendiente');

        $aviso = Aviso::first();
        $this->assertSame('enviado', $aviso->estado);
        $this->assertSame('api', $aviso->canal);

        Http::assertSent(fn (PeticionHttp $r) => $r->url() === 'https://graph.facebook.com/v21.0/123456/messages'
            && $r['to'] === '59170011122'
            && str_contains($r['text']['body'], 'recibimos tu pedido')
            && $r->hasHeader('Authorization', 'Bearer token-de-prueba'));
    }

    public function test_error_de_la_api_queda_registrado(): void
    {
        config(['services.whatsapp.token' => 'malo', 'services.whatsapp.phone_id' => '123456']);
        Http::fake(['graph.facebook.com/*' => Http::response(['error' => ['message' => 'Invalid OAuth access token']], 401)]);

        $this->actingAs(User::factory()->create());
        $cliente = Cliente::create(['nombre' => 'Ana', 'telefono' => '70011122']);
        $this->post('/pedidos', $this->pedidoDeCaja($cliente, [['descripcion' => 'Camisa', 'servicio' => 'Lavado', 'cantidad' => 1, 'precio_unitario' => 5]]));

        $aviso = Aviso::first();
        $this->assertSame('error', $aviso->estado);
        $this->assertSame('Invalid OAuth access token', $aviso->error);
    }

    public function test_recordatorio_a_quien_no_recoge_su_ropa(): void
    {
        $cliente = Cliente::create(['nombre' => 'Ana', 'telefono' => '70011122']);
        $base = ['cliente_id' => $cliente->id, 'descripcion_prendas' => 'x', 'cantidad' => 1, 'total' => 10, 'fecha_recepcion' => today()->subWeek()];
        $olvidado = Pedido::create($base + ['estado' => 'listo', 'listo_at' => now()->subDays(4)]);
        Pedido::create($base + ['estado' => 'listo', 'listo_at' => now()->subDay()]);   // todavía no toca

        $this->artisan('avisos:recordatorios')->expectsOutputToContain('Recordatorios creados: 1')->assertSuccessful();
        $this->artisan('avisos:recordatorios')->expectsOutputToContain('Recordatorios creados: 0');   // no se repite

        $aviso = Aviso::firstWhere('tipo', 'recordatorio');
        $this->assertSame($olvidado->id, $aviso->pedido_id);
        $this->assertStringContainsString('te recordamos', $aviso->mensaje);
    }
}
