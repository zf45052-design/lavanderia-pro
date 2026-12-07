<?php

namespace Tests\Feature;

use App\Models\Cliente;
use App\Models\Pedido;
use App\Models\Prenda;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LavanderiaTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        // Todas las páginas requieren haber iniciado sesión
        $this->actingAs(User::factory()->create());
    }

    private function crearPedido(Cliente $cliente, array $extra = []): Pedido
    {
        return Pedido::create(array_merge([
            'cliente_id' => $cliente->id,
            'descripcion_prendas' => 'Camisas',
            'servicio' => 'Lavado',
            'cantidad' => 2,
            'precio_unitario' => 10,
            'total' => 20,
            'fecha_recepcion' => today(),
            'estado' => 'recibido',
        ], $extra));
    }

    public function test_todas_las_paginas_cargan(): void
    {
        $cliente = Cliente::create(['nombre' => 'Ana']);
        $pedido = $this->crearPedido($cliente);
        $prenda = Prenda::create(['nombre' => 'Camisa', 'activo' => true]);

        $this->get('/')->assertOk()->assertSee('Panel principal');
        $this->get('/clientes')->assertOk()->assertSee('Ana');
        $this->get("/clientes/{$cliente->id}/edit")->assertOk();
        $this->get('/pedidos')->assertOk()->assertSee('Camisas');
        $this->get("/pedidos/{$pedido->id}")->assertOk()->assertSee('Ticket');
        $this->get("/pedidos/{$pedido->id}/edit")->assertOk();
        $this->get('/pedidos/create')->assertOk();
        $this->get('/prendas')->assertOk()->assertSee('Camisa');
        $this->get("/prendas/{$prenda->id}/edit")->assertOk();
    }

    public function test_panel_muestra_avisos_y_resumen(): void
    {
        $cliente = Cliente::create(['nombre' => 'Ana']);
        $this->crearPedido($cliente, ['total' => 50, 'fecha_entrega' => today()]);
        $this->crearPedido($cliente, ['total' => 99, 'estado' => 'listo', 'fecha_entrega' => today()->subDay()]);
        $this->crearPedido($cliente, ['total' => 30, 'estado' => 'entregado', 'fecha_recepcion' => today()->subMonths(2)]);

        $this->get('/')
            ->assertOk()
            ->assertSee('Pedidos por entregar')
            ->assertViewHas('atrasados', 1)
            ->assertViewHas('paraHoy', 1)
            ->assertViewHas('listos', 1)
            ->assertViewHas('pedidosHoy', 2)
            ->assertViewHas('ingresosHoy', 149.0)
            ->assertViewHas('ingresosMes', 149.0)   // el de hace 2 meses no cuenta
            ->assertViewHas('totalClientes', 1)
            ->assertViewHas('porCobrar', 149.0)
            ->assertViewHas('semana', fn ($s) => $s->count() === 7 && $s->last()['total'] === 149.0)
            ->assertViewHas('pendientes', fn ($p) => $p->count() === 2);
    }

    public function test_crud_de_clientes(): void
    {
        $this->post('/clientes', ['nombre' => 'Luis', 'telefono' => '700'])
            ->assertRedirect('/clientes');
        $cliente = Cliente::firstWhere('nombre', 'Luis');
        $this->assertNotNull($cliente);

        $this->put("/clientes/{$cliente->id}", ['nombre' => 'Luis Pérez'])
            ->assertRedirect('/clientes');
        $this->assertSame('Luis Pérez', $cliente->fresh()->nombre);

        $this->get('/clientes?buscar=Pérez')->assertSee('Luis Pérez');
        $this->get('/clientes?buscar=nadie')->assertDontSee('Luis Pérez');

        $this->delete("/clientes/{$cliente->id}")->assertRedirect('/clientes');
        $this->assertNull($cliente->fresh());
    }

    public function test_no_se_elimina_cliente_con_pedidos(): void
    {
        $cliente = Cliente::create(['nombre' => 'Ana']);
        $this->crearPedido($cliente);

        $this->delete("/clientes/{$cliente->id}")->assertSessionHas('error');
        $this->assertNotNull($cliente->fresh());
    }

    public function test_validacion_en_espanol(): void
    {
        $this->post('/clientes', ['nombre' => ''])
            ->assertSessionHasErrors(['nombre' => 'El campo nombre es obligatorio.']);
    }

    // Datos de un pedido como los envía la caja rápida
    private function datosCaja(array $extra = []): array
    {
        return array_merge([
            'items' => [
                ['prenda_id' => null, 'descripcion' => 'Camisa', 'servicio' => 'Lavado y planchado', 'cantidad' => 3, 'precio_unitario' => 8],
                ['prenda_id' => null, 'descripcion' => 'Ropa por kilo', 'servicio' => 'Lavado', 'cantidad' => 2.5, 'precio_unitario' => 10],
            ],
            'fecha_recepcion' => today()->toDateString(),
            'fecha_entrega' => today()->addDay()->toDateString(),
            'a_cuenta' => 20,
            'accion' => 'imprimir',
        ], $extra);
    }

    public function test_caja_rapida_carga_con_prendas_y_precios(): void
    {
        Prenda::create(['nombre' => 'Camisa', 'activo' => true, 'precio_lavado' => 5, 'precio_planchado' => 4, 'precio_lavado_planchado' => 8]);
        Prenda::create(['nombre' => 'Oculta', 'activo' => false]);

        $this->get('/pedidos/create')
            ->assertOk()
            ->assertSee('Caja rápida')
            ->assertViewHas('prendas', fn ($p) => $p->count() === 1 && $p[0]['precios']['Lavado y planchado'] === 8.0);
    }

    public function test_pedido_con_varias_prendas_calcula_total_y_saldo(): void
    {
        $cliente = Cliente::create(['nombre' => 'Ana']);

        $respuesta = $this->post('/pedidos', $this->datosCaja(['cliente_id' => $cliente->id]));

        $pedido = Pedido::first();
        $respuesta->assertRedirect(route('pedidos.show', ['pedido' => $pedido, 'imprimir' => 1]));

        // 3 x 8 + 2.5 x 10 = 49
        $this->assertEquals(49, (float) $pedido->total);
        $this->assertEquals(20, (float) $pedido->a_cuenta);
        $this->assertEquals(29, $pedido->saldo);
        $this->assertSame('recibido', $pedido->estado);
        $this->assertCount(2, $pedido->detalles);
        $this->assertSame('3 Camisa, 2.5 Ropa por kilo', $pedido->descripcion_prendas);

        $this->get("/pedidos/{$pedido->id}")->assertOk()->assertSee('Ropa por kilo')->assertSee('29,00 Bs');
    }

    public function test_el_total_lo_calcula_el_servidor(): void
    {
        $cliente = Cliente::create(['nombre' => 'Ana']);
        $this->post('/pedidos', $this->datosCaja(['cliente_id' => $cliente->id, 'total' => 1]));

        $this->assertEquals(49, (float) Pedido::first()->total);
    }

    public function test_cliente_nuevo_desde_la_caja_sin_duplicar_por_telefono(): void
    {
        $this->post('/pedidos', $this->datosCaja(['cliente_nombre' => 'Rosa Quispe', 'cliente_telefono' => '71234567', 'accion' => 'siguiente']))
            ->assertRedirect('/pedidos/create')
            ->assertSessionHas('ultimoPedido');

        $this->post('/pedidos', $this->datosCaja(['cliente_nombre' => 'Rosa Q.', 'cliente_telefono' => '71234567']));

        $this->assertSame(1, Cliente::count());
        $this->assertSame(2, Cliente::first()->pedidos()->count());
    }

    public function test_escribir_el_nombre_de_un_cliente_existente_no_lo_duplica(): void
    {
        Cliente::create(['nombre' => 'Ana Flores']);

        // El cajero escribe el nombre sin elegir la sugerencia y sin teléfono
        $this->post('/pedidos', $this->datosCaja(['cliente_nombre' => '  ana flores ']));

        $this->assertSame(1, Cliente::count());
        $this->assertSame(1, Cliente::first()->pedidos()->count());

        // Un nombre distinto sí crea un cliente nuevo
        $this->post('/pedidos', $this->datosCaja(['cliente_nombre' => 'Luis Mamani']));
        $this->assertSame(2, Cliente::count());
    }

    public function test_caja_valida_cliente_prendas_y_adelanto(): void
    {
        $this->post('/pedidos', ['fecha_recepcion' => today()->toDateString()])
            ->assertSessionHasErrors(['cliente_id', 'items']);

        $cliente = Cliente::create(['nombre' => 'Ana']);
        $this->post('/pedidos', $this->datosCaja(['cliente_id' => $cliente->id, 'a_cuenta' => 500]))
            ->assertSessionHasErrors('a_cuenta');

        $this->assertSame(0, Pedido::count());
    }

    public function test_editar_cambiar_estado_entregar_y_eliminar(): void
    {
        $cliente = Cliente::create(['nombre' => 'Ana']);
        $this->post('/pedidos', $this->datosCaja(['cliente_id' => $cliente->id]));
        $pedido = Pedido::first();

        $this->get("/pedidos/{$pedido->id}/edit")->assertOk()->assertSee('Editar pedido');

        $this->put("/pedidos/{$pedido->id}", [
            'cliente_id' => $cliente->id,
            'items' => [['descripcion' => 'Terno', 'servicio' => 'Lavado', 'cantidad' => 1, 'precio_unitario' => 30]],
            'fecha_recepcion' => today()->toDateString(),
            'a_cuenta' => 10,
            'estado' => 'listo',
        ])->assertRedirect("/pedidos/{$pedido->id}");

        $pedido->refresh();
        $this->assertEquals(30, (float) $pedido->total);
        $this->assertCount(1, $pedido->detalles);
        $this->assertSame('listo', $pedido->estado);

        $this->patch("/pedidos/{$pedido->id}/estado", ['estado' => 'en_proceso']);
        $this->assertSame('en_proceso', $pedido->fresh()->estado);

        // Entregar cobra el saldo
        $this->patch("/pedidos/{$pedido->id}/entregar")->assertSessionHas('success');
        $pedido->refresh();
        $this->assertSame('entregado', $pedido->estado);
        $this->assertEquals(0, $pedido->saldo);
        $this->assertNotNull($pedido->entregado_at);

        $this->delete("/pedidos/{$pedido->id}")->assertRedirect('/pedidos');
        $this->assertSame(0, Pedido::count());
        $this->assertDatabaseCount('pedido_detalles', 0);
    }

    public function test_buscar_pedido_por_numero_abre_el_ticket(): void
    {
        $cliente = Cliente::create(['nombre' => 'Ana', 'telefono' => '70011122']);
        $pedido = $this->crearPedido($cliente);

        $this->get('/pedidos?buscar=' . str_pad($pedido->id, 5, '0', STR_PAD_LEFT))
            ->assertRedirect(route('pedidos.show', $pedido));

        $this->get('/pedidos?buscar=70011')->assertOk()->assertSee('Ana');
    }

    public function test_busqueda_instantanea_de_clientes(): void
    {
        $ana = Cliente::create(['nombre' => 'Ana Mamani', 'telefono' => '70011122']);
        Cliente::create(['nombre' => 'Luis', 'telefono' => '65555555']);
        $this->crearPedido($ana);

        $this->getJson('/clientes/buscar?q=7001')
            ->assertOk()
            ->assertJsonCount(1)
            ->assertJsonFragment(['nombre' => 'Ana Mamani', 'pendientes' => 1]);
    }

    public function test_filtro_de_pedidos_por_estado(): void
    {
        $cliente = Cliente::create(['nombre' => 'Ana']);
        $this->crearPedido($cliente, ['descripcion_prendas' => 'Pedido listo', 'estado' => 'listo']);
        $this->crearPedido($cliente, ['descripcion_prendas' => 'Pedido recibido']);

        $this->get('/pedidos?estado=listo')
            ->assertSee('Pedido listo')
            ->assertDontSee('Pedido recibido');
    }

    public function test_crud_de_prendas(): void
    {
        $precios = ['precio_lavado' => 25, 'precio_planchado' => 15, 'precio_lavado_planchado' => 35, 'unidad' => 'pza'];

        $this->post('/prendas', ['nombre' => 'Terno', 'categoria' => 'Ropa formal', 'activo' => '1'] + $precios)
            ->assertRedirect('/prendas');
        $prenda = Prenda::firstWhere('nombre', 'Terno');
        $this->assertTrue($prenda->activo);
        $this->assertSame(35.0, $prenda->precioPara('Lavado y planchado'));

        $this->patch("/prendas/{$prenda->id}/activo");
        $this->assertFalse($prenda->fresh()->activo);

        $this->put("/prendas/{$prenda->id}", ['nombre' => 'Terno completo', 'activo' => '1'] + $precios);
        $this->assertSame('Terno completo', $prenda->fresh()->nombre);

        $this->delete("/prendas/{$prenda->id}");
        $this->assertNull($prenda->fresh());
    }
}
