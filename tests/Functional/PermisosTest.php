<?php

namespace App\Tests\Functional;

use App\Entity\Pedido;
use App\Entity\Vendedor;
use PHPUnit\Framework\Attributes\DataProvider;

final class PermisosTest extends TiendaTestCase
{
    #[DataProvider('paginasPrivadas')]
    public function testSinSesionSePideIniciarla(string $url): void
    {
        $this->web->request('GET', $url);
        self::assertResponseRedirects('/auth/login');
    }

    public static function paginasPrivadas(): iterable
    {
        foreach (['/pedidos', '/pedidos/1', '/checkout', '/mi-perfil', '/mi-perfil/editar', '/vendedor/solicitar', '/vendedor/zapatillas', '/admin/vendedores'] as $url) {
            yield $url => [$url];
        }
    }

    public function testLasDireccionesQueEnsenabanDatosYaNoExisten(): void
    {
        foreach (['/usuario/1', '/carrito/1', '/pedidos/usuario/1'] as $url) {
            $this->web->request('GET', $url);
            self::assertResponseStatusCodeSame(404, $url);
        }
        self::assertSame('Inicia sesión para continuar.', $this->api('GET', '/api/carrito')['error']);
        self::assertResponseStatusCodeSame(401);
    }

    public function testCadaUnoVeSoloSusPedidos(): void
    {
        $ana = $this->usuario();
        $pedido = (new Pedido())->setUsuario($ana)->setFecha(new \DateTime())->setTotal('10.00')->setMetodoDePago('x')->setDireccionDeEnvio('Casa de Ana');
        $this->em()->persist($pedido);
        $this->em()->flush();
        $url = '/pedidos/'.$pedido->getId();

        $this->web->loginUser($this->usuario('beto@example.com'));
        $this->web->request('GET', $url);
        self::assertResponseStatusCodeSame(404);
        $this->web->request('GET', '/pedidos');
        self::assertSelectorNotExists('table');

        foreach ([$ana, $this->usuario('jefa@example.com', admin: true)] as $permitido) {
            $this->web->loginUser($permitido);
            $this->web->request('GET', $url);
            self::assertSelectorTextContains('body', 'Casa de Ana');
        }
    }

    public function testSoloUnAdministradorApruebaVendedores(): void
    {
        $vendedor = $this->usuario('vende@example.com', vendedor: 'PENDIENTE');
        $id = $vendedor->getVendedor()->getId();
        $token = ['_csrf_token' => 'csrf-token'];

        // Ni siquiera a sí mismo.
        $this->web->loginUser($vendedor);
        $this->web->request('POST', "/admin/vendedores/$id/aprobar", $token);
        self::assertResponseStatusCodeSame(403);
        $this->web->request('GET', "/admin/vendedores/$id/documento");
        self::assertResponseStatusCodeSame(403);
        $this->web->request('GET', '/vendedor/zapatillas/crear');
        self::assertResponseStatusCodeSame(403);

        $this->web->loginUser($this->usuario('jefa@example.com', admin: true));
        $this->web->request('GET', '/admin/vendedores');
        $this->web->submitForm('Aprobar');
        $this->web->followRedirect();
        self::assertSelectorTextContains('[role=status]', 'aprobada');
        self::assertSame('APROBADO', $this->em()->find(Vendedor::class, $id)->getEstado());

        // Resolver dos veces la misma solicitud no la cambia.
        $this->web->request('POST', "/admin/vendedores/$id/rechazar", $token);
        self::assertSame('APROBADO', $this->em()->find(Vendedor::class, $id)->getEstado());
    }

    public function testUnVendedorNoTocaLasZapatillasDeOtro(): void
    {
        $z = $this->zapatilla(vendedor: $this->usuario('vende@example.com', vendedor: 'APROBADO'));
        $this->web->loginUser($this->usuario('otro@example.com', vendedor: 'APROBADO'));

        foreach (['editar', 'eliminar', 'agregar-imagen'] as $accion) {
            $this->web->request('POST', "/vendedor/zapatillas/{$z->getId()}/$accion", ['_csrf_token' => 'csrf-token']);
            self::assertResponseStatusCodeSame(404, $accion);
        }
        self::assertSame('Dunk Low', $this->recargar($z)->getModelo());
    }

    public function testSinTokenCsrfODesdeOtraWebNoSeCambiaNada(): void
    {
        $z = $this->zapatilla();
        $this->web->loginUser($this->usuario());
        $datos = ['zapatilla_id' => $z->getId()];

        $this->api('POST', '/api/carrito/agregar', $datos, csrf: false);
        self::assertResponseStatusCodeSame(403);

        // El navegador simulado manda siempre un Referer propio; Sec-Fetch-Site es lo que envía uno real desde otra web.
        $this->web->setServerParameter('HTTP_SEC_FETCH_SITE', 'cross-site');
        $this->api('POST', '/api/carrito/agregar', $datos);
        self::assertResponseStatusCodeSame(403);

        $this->web->setServerParameter('HTTP_SEC_FETCH_SITE', 'same-origin');
        self::assertSame(1, $this->api('POST', '/api/carrito/agregar', $datos)['cantidad_items']);
    }
}
