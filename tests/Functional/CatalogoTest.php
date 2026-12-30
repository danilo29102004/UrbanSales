<?php

namespace App\Tests\Functional;

use PHPUnit\Framework\Attributes\DataProvider;

final class CatalogoTest extends TiendaTestCase
{
    public function testElCatalogoDevuelveZapatillasConElFormatoQueEsperaLaPagina(): void
    {
        $id = $this->zapatilla(vendedor: $this->usuario('vende@example.com', vendedor: 'APROBADO'))->getId();
        $datos = $this->api('GET', '/api/zapatillas');

        self::assertResponseIsSuccessful();
        self::assertSame($id, $datos['zapatillas'][0]['id']);
        self::assertSame(1, $datos['paginacion']['total_items']);
        self::assertStringNotContainsString('vende@example.com', $this->web->getResponse()->getContent());
    }

    public function testLaFichaEnsenaLaZapatillaYEscapaLosTextos(): void
    {
        $z = $this->zapatilla('<img src=x onerror=alert(1)>', '149.90');
        $this->web->request('GET', '/zapatillas/'.$z->getId());

        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains('.product-price', '149,90 €');
        self::assertSelectorTextContains('h1', '<img src=x');
        self::assertSelectorNotExists('h1 img');
        self::assertSame(149.9, $this->api('GET', '/api/zapatillas/'.$z->getId())['zapatilla']['precio']);
    }

    public function testFichaInexistente(): void
    {
        $this->web->request('GET', '/zapatillas/999');
        self::assertResponseStatusCodeSame(404);
        self::assertSame('No encontrado.', $this->api('GET', '/api/zapatillas/999')['error']);
    }

    #[DataProvider('filtros')]
    public function testFiltros(string $consulta, array $esperadas): void
    {
        $this->zapatilla('Dunk Low', '99.00', marca: 'Nike', talla: '10');
        $this->zapatilla('Air Max 100%', '150.00', stock: 1, marca: 'Nike', talla: '9.5', categoria: 'Running');
        $this->zapatilla('RS-X', '95.50', marca: 'Puma', talla: '10');

        self::assertSame($esperadas, array_column($this->api('GET', '/api/zapatillas?'.$consulta)['zapatillas'], 'modelo'));
    }

    public static function filtros(): iterable
    {
        yield 'sin filtros, recientes primero' => ['', ['RS-X', 'Air Max 100%', 'Dunk Low']];
        yield 'busca en marca y modelo sin importar mayúsculas' => ['q=nike+DUNK', ['Dunk Low']];
        yield 'el % es un texto, no un comodín' => ['q=%25', ['Air Max 100%']];
        yield 'dos marcas' => ['marca[]=Puma&marca[]=Nike&orden=precio_asc', ['RS-X', 'Dunk Low', 'Air Max 100%']];
        yield 'talla' => ['talla[]=9.5', ['Air Max 100%']];
        yield 'precio' => ['precio_min=96&precio_max=100', ['Dunk Low']];
        yield 'orden descendente' => ['orden=precio_desc&limit=1', ['Air Max 100%']];
        yield 'últimas unidades' => ['orden=ultimas&limit=1', ['Air Max 100%']];
        yield 'segunda página' => ['limit=2&pagina=2', ['Dunk Low']];
        yield 'valores absurdos no rompen nada' => ['pagina=-3&limit=9999999999999&talla[]=x&q[]=a&orden=1;DROP&precio_min=abc', ['RS-X', 'Air Max 100%', 'Dunk Low']];
    }

    #[DataProvider('paginasPublicas')]
    public function testPaginasPublicas(string $url): void
    {
        $this->zapatilla();
        $this->web->request('GET', $url);
        self::assertResponseIsSuccessful();
    }

    public static function paginasPublicas(): iterable
    {
        foreach (['/', '/zapatillas', '/zapatillas?q=dunk&marca[]=Nike&talla=10&precio_min[]=1', '/carrito', '/auth/login', '/auth/registro', '/api/v1/docs.html'] as $url) {
            yield $url => [$url];
        }
    }

    public function testLaApiPublicaEsDeSoloLecturaYNoEnsenaDatosPersonales(): void
    {
        $this->zapatilla(vendedor: $this->usuario('vende@example.com'));

        $lista = $this->api('GET', '/api/v1/zapatillas');
        self::assertSame('Dunk Low', $lista['hydra:member'][0]['modelo']);
        self::assertArrayNotHasKey('vendedor', $lista['hydra:member'][0]);

        $this->web->loginUser($this->usuario());
        $this->web->request('POST', '/api/v1/zapatillas', server: ['CONTENT_TYPE' => 'application/ld+json'], content: '{}');
        self::assertResponseStatusCodeSame(405);
        foreach (['pedidos', 'usuarios/1', 'vendedors/1', 'carritos', 'detalle_pedidos', 'compradors/1'] as $recurso) {
            foreach (['/api/v1/', '/api/'] as $prefijo) {
                $this->web->request('GET', $prefijo.$recurso);
                self::assertResponseStatusCodeSame(404, $prefijo.$recurso);
            }
        }
    }
}
