<?php

namespace App\Tests\Functional;

use App\Entity\Pedido;
use App\Entity\Usuario;
use App\Service\PedidoService;

final class CompraTest extends TiendaTestCase
{
    private Usuario $ana;

    protected function setUp(): void
    {
        parent::setUp();
        $this->ana = $this->usuario();
        $this->web->loginUser($this->ana);
    }

    private function agregar(int $id, int $cantidad = 1): array
    {
        return $this->api('POST', '/api/carrito/agregar', ['zapatilla_id' => $id, 'cantidad' => $cantidad]);
    }

    public function testCompraCompleta(): void
    {
        $z = $this->zapatilla(precio: '45.10', stock: 5);

        $carrito = $this->agregar($z->getId(), 2);
        self::assertResponseStatusCodeSame(201);
        // 90,20 + 4 % (3,608 → 3,61) + 15 de envío. Antes esta respuesta decía total 0.
        self::assertSame(['90.20', '3.61', '15.00', '108.81'], [$carrito['subtotal'], $carrito['gestion'], $carrito['envio'], $carrito['total']]);

        $this->web->request('GET', '/checkout');
        self::assertResponseIsSuccessful();

        $pedido = $this->api('POST', '/api/pedidos/checkout', $this->envio('108.81'));
        self::assertResponseStatusCodeSame(201);
        self::assertSame('108.81', $pedido['total']);

        $this->web->request('GET', $pedido['url']);
        self::assertSelectorTextContains('body', 'no se ha cobrado nada');
        self::assertSelectorTextContains('body', '108,81 €');
        self::assertSelectorTextContains('body', 'Calle Real 1, 18001 Granada');

        self::assertSame(3, $this->recargar($z)->getStock());
        self::assertSame([], $this->api('GET', '/api/carrito')['detalles']);

        // Repetir el envío (doble clic) no crea un segundo pedido.
        $this->api('POST', '/api/pedidos/checkout', $this->envio('108.81'));
        self::assertResponseStatusCodeSame(409);
        self::assertSame(1, $this->em()->getRepository(Pedido::class)->count());
    }

    public function testElPedidoConservaElPrecioAunqueLuegoCambie(): void
    {
        $z = $this->zapatilla(precio: '200.00');
        $total = $this->agregar($z->getId())['total'];
        $url = $this->api('POST', '/api/pedidos/checkout', $this->envio($total))['url'];

        $this->recargar($z)->setPrecio('999.00');
        $this->em()->flush();
        $this->web->request('GET', $url);
        self::assertSelectorTextContains('tbody', '200,00 €');
    }

    public function testNoSePuedeSuperarElStockSumandoDosVeces(): void
    {
        $z = $this->zapatilla(stock: 3);
        $this->agregar($z->getId(), 2);
        $error = $this->agregar($z->getId(), 2);

        self::assertResponseStatusCodeSame(409);
        self::assertStringContainsString('Solo quedan 3', $error['error']);
        self::assertSame(2, $this->api('GET', '/api/carrito')['cantidad_items']);
    }

    public function testSiFaltaStockAlPagarNoSeGuardaNada(): void
    {
        $a = $this->zapatilla('A', stock: 5);
        $b = $this->zapatilla('B', stock: 1);
        $this->agregar($a->getId());
        $total = $this->agregar($b->getId())['total'];
        $this->recargar($b)->setStock(0); // otra persona compra la última
        $this->em()->flush();

        $error = $this->api('POST', '/api/pedidos/checkout', $this->envio($total));
        self::assertResponseStatusCodeSame(409);
        self::assertStringContainsString('«B»', $error['error']);
        self::assertSame(5, $this->recargar($a)->getStock());
        self::assertSame(0, $this->em()->getRepository(Pedido::class)->count());
        self::assertSame(2, $this->api('GET', '/api/carrito')['cantidad_items']);
    }

    public function testSiCambiaElPrecioHayQueVolverAConfirmar(): void
    {
        $z = $this->zapatilla(precio: '80.00');
        $total = $this->agregar($z->getId())['total'];
        $this->recargar($z)->setPrecio('90.00');
        $this->em()->flush();

        $this->api('POST', '/api/pedidos/checkout', $this->envio($total));
        self::assertResponseStatusCodeSame(409);
        $this->api('POST', '/api/pedidos/checkout', $this->envio($this->api('GET', '/api/carrito')['total']));
        self::assertResponseStatusCodeSame(201);
    }

    public function testDatosDeEnvioIncorrectos(): void
    {
        $total = $this->agregar($this->zapatilla()->getId())['total'];
        $error = $this->api('POST', '/api/pedidos/checkout', $this->envio($total, ['codigoPostal' => '99999', 'nombre' => ' ', 'metodoPago' => 'gratis', 'telefono' => '']));

        self::assertResponseStatusCodeSame(422);
        self::assertEqualsCanonicalizing(['codigoPostal', 'nombre', 'metodoPago', 'telefono'], array_keys($error['campos']));
    }

    public function testModificarYEliminarSoloEnElCarritoPropio(): void
    {
        $linea = $this->agregar($this->zapatilla()->getId())['detalles'][0]['id'];
        self::assertSame(3, $this->api('PATCH', "/api/carrito/actualizar/$linea", ['cantidad' => 3])['cantidad_items']);
        foreach ([-1, 6, 'dos', null] as $mala) {
            $this->api('PATCH', "/api/carrito/actualizar/$linea", ['cantidad' => $mala]);
            self::assertContains($this->estado(), [400, 409, 422], var_export($mala, true));
        }

        $this->web->loginUser($this->usuario('beto@example.com'));
        $this->api('DELETE', "/api/carrito/eliminar/$linea");
        self::assertResponseStatusCodeSame(404);

        $this->web->loginUser($this->recargar($this->ana));
        self::assertSame(3, $this->api('GET', '/api/carrito')['cantidad_items']);
        self::assertSame(0, $this->api('DELETE', "/api/carrito/eliminar/$linea")['cantidad_items']);
    }

    public function testLasMasVendidasSalenPrimero(): void
    {
        $vendida = $this->zapatilla('Vendida');
        $this->zapatilla('Nueva');
        $total = $this->agregar($vendida->getId())['total'];
        $this->api('POST', '/api/pedidos/checkout', $this->envio($total));

        self::assertSame('Vendida', $this->api('GET', '/api/zapatillas?orden=vendidas')['zapatillas'][0]['modelo']);
        self::assertCount(1, $this->servicio(PedidoService::class)->obtenerPedidosUsuario($this->recargar($this->ana)));
    }
}
