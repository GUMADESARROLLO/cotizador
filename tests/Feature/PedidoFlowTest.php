<?php

namespace Tests\Feature;

use App\Catalogo\Catalogo;
use App\Catalogo\DemoCatalogo;
use App\Clientes\Clientes;
use App\Clientes\DemoClientes;
use App\Models\Pedido;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PedidoFlowTest extends TestCase
{
    use RefreshDatabase;

    private function catalogo(array $filas): void
    {
        $this->app->instance(Catalogo::class, new DemoCatalogo($filas));
    }

    private function fila(string $codigo, float $existencia, float $precio = 10): array
    {
        return ['codigo' => $codigo, 'descripcion' => "Artículo {$codigo}", 'unidad' => 'PZA', 'precio' => $precio, 'existencia' => $existencia];
    }

    /** Clientes demo: 00003 al día (disponible 2,500), 00004 moroso. */
    private function elegirCliente(string $codigo = '00003'): void
    {
        $this->post('/clientes/seleccionar', ['codigo' => $codigo])->assertRedirect(route('carrito.index'));
    }

    // ---------- Paso 1: cliente ----------

    public function test_sin_cliente_clientes_y_articulos_son_de_consulta_y_la_cotizacion_pide_cliente(): void
    {
        // Inicio = Pedidos con "Crear cotización".
        $this->get('/')->assertRedirect(route('pedidos.index'));
        $this->get('/pedidos')->assertOk()->assertSee('Crear cotización');
        // Consulta libre, sin cliente: sin cantidades ni "Cotizar" obligatorio.
        $this->get('/clientes')->assertOk()->assertSee('Buscar cliente, código o RUC')->assertSee('Cotizar');
        $this->get('/articulos')->assertOk()->assertSee('Buscar artículo o código')->assertDontSee('data-stepper', false);
        $this->get('/articulos/buscar?q=to&modo=cotizar')->assertOk()->assertDontSee('data-stepper', false);
        // El editor abre el selector de cliente; cambiar la cotización exige cliente.
        $this->get('/pedido')->assertOk()->assertSee('Elige el cliente')->assertSee('data-abrir="cliente"', false);
        $this->postJson('/pedido/items', ['codigo' => 'X', 'cantidad' => 1])->assertStatus(409);
        $this->post('/pedido/fecha', ['fecha' => today()->format('Y-m-d')], ['X-Requested-With' => 'XMLHttpRequest'])
            ->assertStatus(409)->assertHeader('X-Redirect', route('carrito.index'));
    }

    public function test_busqueda_de_clientes_muestra_moroso_y_credito(): void
    {
        $this->get('/clientes/buscar?q=farmacia')
            ->assertOk()
            ->assertSee('FARMACIA LA PROVIDENCIA')
            ->assertSee('FARMACIA LA UNION')
            ->assertSee('Moroso')
            ->assertSeeText('C$2,500.00');

        $this->get('/clientes/buscar?q=hospital')->assertSee('Sin crédito disponible');
        $this->get('/clientes/buscar?q=00005')->assertSee('FARMACIA LOPEZ')->assertDontSee('PROVIDENCIA');
    }

    public function test_elegir_cliente_abre_la_cotizacion_con_el_buscador_de_articulos(): void
    {
        $this->post('/clientes/seleccionar', ['codigo' => '00004'])
            ->assertRedirect(route('carrito.index'))->assertSessionHas('abrir', 'articulos');

        $this->get('/pedido')->assertOk()->assertSee('FARMACIA LA UNION')
            ->assertSee('data-abrir="articulos"', false)->assertSee('Agregar artículos');
        // En la cotización, el buscador trae cantidades; en Artículos (consulta), no.
        $this->get('/articulos/buscar?q=tornillo&modo=cotizar')->assertSee('data-stepper', false);
        $this->get('/articulos/buscar?q=tornillo')->assertDontSee('data-stepper', false);
        $this->get('/pedidos')->assertSee('Continuar cotización')->assertSee('Cotización en curso');
    }

    public function test_solo_clientes_del_vendedor_configurado(): void
    {
        $this->get('/clientes')->assertSee('Cartera de Cesia Moreira (F12)');
        $this->get('/clientes/buscar?q=farmacia')->assertSee('FARMACIA LOPEZ')->assertDontSee('OTRO VENDEDOR');

        $this->from('/clientes')->post('/clientes/seleccionar', ['codigo' => '00020'])
            ->assertRedirect('/clientes')->assertSessionHas('aviso');
        $this->get('/pedido')->assertSee('data-abrir="cliente"', false); // sin cotización en curso
    }

    public function test_cliente_inexistente_no_se_puede_elegir(): void
    {
        $this->from('/clientes')->post('/clientes/seleccionar', ['codigo' => 'NOPE'])
            ->assertRedirect('/clientes')->assertSessionHas('aviso');
        $this->get('/pedido')->assertSee('data-abrir="cliente"', false); // sin cotización en curso
    }

    // ---------- Paso 2: artículos ----------

    public function test_pantallas_con_cliente_cargan(): void
    {
        $this->elegirCliente();
        $this->get('/articulos')->assertOk()->assertSee('Buscar artículo o código');
        $this->get('/pedido')->assertOk()->assertSee('La cotización no tiene artículos');
        $this->get('/pedidos')->assertOk()->assertSee('Aún no hay pedidos');
    }

    public function test_busqueda_muestra_precio_y_existencia(): void
    {
        $this->elegirCliente();
        $this->get('/articulos/buscar?q=tornillo galv')
            ->assertOk()
            ->assertSee('TOR-0001')
            ->assertSee('$1.85')
            ->assertSeeText('1,250 PZA')
            ->assertDontSee('TUE-0010');
    }

    public function test_agotados_se_marcan(): void
    {
        $this->elegirCliente();
        // Por defecto solo se listan los que tienen existencia: los agotados, con "Todos".
        $this->get('/articulos/buscar?q=RON-0020')->assertDontSee('Agotado');
        $this->get('/articulos/buscar?q=RON-0020&f=todos')->assertSee('Agotado');
    }

    public function test_se_puede_pedir_mas_de_la_existencia_con_aviso(): void
    {
        // Se completa con traslados antes de facturar: no se recorta, solo se avisa.
        $this->catalogo([$this->fila('A1', 5)]);
        $this->elegirCliente();

        $this->postJson('/pedido/items', ['codigo' => 'A1', 'cantidad' => 8])
            ->assertOk()
            ->assertJson([
                'cantidad' => 8,
                'maximo' => 5,
                'ajustado' => false,
                'excede' => true,
                'subtotal' => 80,
                'resumen' => ['lineas' => 1, 'piezas' => 8, 'total' => 80],
            ]);

        $this->get('/pedido')->assertSee('Excede lo disponible (5 PZA) · se pedirá igual');
    }

    public function test_se_puede_pedir_un_agotado(): void
    {
        $this->catalogo([$this->fila('A1', 0)]);
        $this->elegirCliente();

        $this->postJson('/pedido/items', ['codigo' => 'A1', 'cantidad' => 3])
            ->assertJson(['cantidad' => 3, 'excede' => true, 'resumen' => ['lineas' => 1]])
            ->assertJsonPath('message', 'Sin existencia en bodega 006; se pedirá igual.');

        $this->get('/pedido')->assertSee('Sin existencia en bodega 006 · se pedirá igual');
        $this->post('/pedidos', [])->assertRedirect();
        $this->assertEquals(3, Pedido::sole()->piezas);
    }

    public function test_cantidad_cero_quita_el_articulo(): void
    {
        $this->catalogo([$this->fila('A1', 5)]);
        $this->elegirCliente();
        $this->postJson('/pedido/items', ['codigo' => 'A1', 'cantidad' => 2]);

        $this->postJson('/pedido/items', ['codigo' => 'A1', 'cantidad' => 0])
            ->assertJson(['cantidad' => 0, 'resumen' => ['lineas' => 0]]);
    }

    public function test_articulo_inexistente_responde_404(): void
    {
        $this->catalogo([]);
        $this->elegirCliente();
        $this->postJson('/pedido/items', ['codigo' => 'X', 'cantidad' => 1])->assertNotFound();
    }

    // ---------- Paso 3: pedido ----------

    public function test_confirmar_pedido_guarda_cliente_y_reinicia_el_flujo(): void
    {
        $this->catalogo([$this->fila('A1', 10, 2.5), $this->fila('B2', 3, 100)]);
        $this->elegirCliente('00003');
        $this->postJson('/pedido/items', ['codigo' => 'A1', 'cantidad' => 4]);
        $this->postJson('/pedido/items', ['codigo' => 'B2', 'cantidad' => 3]);

        $res = $this->post('/pedidos', ['contacto' => 'Lic. Pérez', 'notas' => 'Entregar lunes']);

        $pedido = Pedido::with('items')->sole();
        $res->assertRedirect(route('pedidos.show', $pedido));
        $this->assertSame('P-000001', $pedido->folio);
        $this->assertSame('00003', $pedido->cliente_codigo);
        $this->assertSame('FARMACIA LA PROVIDENCIA', $pedido->cliente);
        $this->assertSame('J0310000000003', $pedido->cliente_ruc);
        $this->assertEquals(2500, $pedido->credito_disponible);
        $this->assertSame(2, $pedido->lineas);
        $this->assertEquals(310, $pedido->total);
        $this->assertEquals([4, 3], $pedido->items->pluck('cantidad')->all());

        $this->get(route('pedidos.show', $pedido))->assertSee('FARMACIA LA PROVIDENCIA')->assertSee('$310.00');
        $this->get('/pedidos?q=00003')->assertSee('Sin enviar')->assertDontSee('P-000001');

        // La siguiente cotización empieza otra vez eligiendo cliente.
        $this->get('/pedido')->assertSee('data-abrir="cliente"', false); // sin cotización en curso
    }

    public function test_aviso_de_credito_no_bloquea(): void
    {
        $this->catalogo([$this->fila('A1', 100, 100)]);
        $this->elegirCliente('00003'); // disponible 2,500
        $this->postJson('/pedido/items', ['codigo' => 'A1', 'cantidad' => 30]); // 3,000

        $html = $this->get('/pedido')->assertOk()->getContent();
        $this->assertMatchesRegularExpression('/<p data-credit-warning data-disponible="2500"\s+class/', $html);

        $this->post('/pedidos', [])->assertRedirect();
        $this->assertSame(1, Pedido::count());
        $this->get(route('pedidos.show', Pedido::sole()))->assertSee('superaba el crédito disponible');
    }

    public function test_aviso_de_credito_oculto_si_alcanza(): void
    {
        $this->catalogo([$this->fila('A1', 100, 10)]);
        $this->elegirCliente('00003');
        $this->postJson('/pedido/items', ['codigo' => 'A1', 'cantidad' => 3]);

        $this->assertMatchesRegularExpression('/data-credit-warning data-disponible="2500"\s+hidden/', $this->get('/pedido')->getContent());
    }

    public function test_si_el_cliente_se_desactiva_antes_de_confirmar(): void
    {
        $this->catalogo([$this->fila('A1', 10)]);
        $this->elegirCliente('00003');
        $this->postJson('/pedido/items', ['codigo' => 'A1', 'cantidad' => 1]);

        $this->app->instance(Clientes::class, new DemoClientes([]));

        $this->post('/pedidos', [])->assertRedirect(route('carrito.index'))->assertSessionHas('aviso');
        $this->assertSame(0, Pedido::count());
    }

    public function test_si_la_existencia_baja_antes_de_confirmar_se_guarda_igual(): void
    {
        $this->catalogo([$this->fila('A1', 10)]);
        $this->elegirCliente();
        $this->postJson('/pedido/items', ['codigo' => 'A1', 'cantidad' => 8]);

        // Alguien más compró: ahora solo hay 3. La cantidad no se recorta.
        $this->catalogo([$this->fila('A1', 3)]);

        $this->post('/pedidos', [])->assertRedirect();
        $this->assertEquals(8, Pedido::sole()->piezas);
    }
}
