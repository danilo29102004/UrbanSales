<?php

namespace App\Tests\Functional;

use App\Entity\Vendedor;
use App\Entity\Zapatilla;
use Symfony\Component\HttpFoundation\File\UploadedFile;

final class VendedorTest extends TiendaTestCase
{
    private string $raiz;

    protected function setUp(): void
    {
        parent::setUp();
        $this->raiz = static::getContainer()->getParameter('kernel.project_dir');
    }

    private function solicitar(string $dni, string $ruta, string $nombre): array
    {
        $this->web->request('POST', '/vendedor/solicitar', ['dni' => $dni, '_csrf_token' => 'csrf-token'], ['documento' => new UploadedFile($ruta, $nombre, null, null, true)]);

        return json_decode($this->web->getResponse()->getContent(), true);
    }

    public function testElDocumentoSeGuardaFueraDeLaWebYSoloLoDescargaUnAdministrador(): void
    {
        $this->web->loginUser($this->usuario());
        $this->solicitar('12345678-z', $this->archivo("%PDF-1.4\n%%EOF", 'dni.pdf'), 'dni.pdf');
        self::assertResponseStatusCodeSame(201);

        $solicitud = $this->em()->getRepository(Vendedor::class)->findOneBy([]);
        $this->archivos[] = $guardado = $this->raiz.'/privado/documentos/'.$solicitud->getDocumentacion();
        self::assertFileExists($guardado);
        self::assertSame('12345678Z', $solicitud->getDni());
        self::assertSame('PENDIENTE', $solicitud->getEstado());

        $this->web->loginUser($this->usuario('jefa@example.com', admin: true));
        $this->web->request('GET', "/admin/vendedores/{$solicitud->getId()}/documento");
        self::assertResponseIsSuccessful();
        self::assertStringStartsWith('attachment', $this->web->getResponse()->headers->get('Content-Disposition'));
    }

    public function testNoSeAceptanPaginasWebNiProgramasDisfrazados(): void
    {
        $this->web->loginUser($this->usuario());
        $html = $this->archivo('<html><script>alert(1)</script></html>', 'x');
        foreach (['dni.html', 'dni.pdf', 'dni.png'] as $nombre) {
            self::assertStringContainsString('no se admite', $this->solicitar('12345678Z', $html, $nombre)['error']);
        }
        self::assertStringContainsString('no es válido', $this->solicitar('12345678A', $this->png(), 'dni.png')['error']);
        self::assertSame(0, $this->em()->getRepository(Vendedor::class)->count());
    }

    public function testPublicarEditarYEliminar(): void
    {
        $vendedor = $this->usuario('vende@example.com', vendedor: 'APROBADO');
        $categoria = $this->zapatilla()->getCategoria()->getId();
        $this->web->loginUser($vendedor);

        $this->web->request('GET', '/vendedor/zapatillas/crear');
        $datos = ['modelo' => 'Samba', 'marca' => 'Adidas', 'talla' => '9.5', 'precio' => '119.95', 'stock' => '0', 'categoria_id' => $categoria];
        foreach (['precio' => '-5', 'talla' => '', 'stock' => ''] as $campo => $malo) {
            $this->web->submitForm('Subir Zapatilla', [...$datos, $campo => $malo, 'imagenes[0]' => $this->png()]);
            self::assertSelectorTextContains('[role=alert]', $campo);
        }
        self::assertInputValueSame('modelo', 'Samba'); // no se pierde lo escrito

        $this->web->submitForm('Subir Zapatilla', [...$datos, 'imagenes[0]' => $this->png()]);
        self::assertResponseRedirects();
        $z = $this->em()->getRepository(Zapatilla::class)->findOneBy(['modelo' => 'Samba']);
        $this->archivos[] = $primera = $this->raiz.'/public'.$z->getImagen();
        self::assertFileExists($primera);
        self::assertSame(['119.95', '9.5', 0], [$z->getPrecio(), $z->getTalla(), $z->getStock()]);

        $this->web->request('POST', "/vendedor/zapatillas/{$z->getId()}/agregar-imagen", ['_csrf_token' => 'csrf-token'], ['imagen' => new UploadedFile($this->png(), 'b.png', null, null, true)]);
        self::assertResponseStatusCodeSame(201);

        $this->web->request('GET', "/vendedor/zapatillas/{$z->getId()}/editar");
        $this->web->submitForm('Guardar Cambios', ['stock' => '7', 'imagen' => $this->png()]); // la página salía en blanco
        self::assertResponseRedirects('/vendedor/zapatillas');
        $z = $this->recargar($z);
        self::assertSame(7, $z->getStock());
        self::assertFileDoesNotExist($primera);
        $fotos = $this->api('GET', '/api/zapatillas/'.$z->getId())['zapatilla']['imagenes'];
        self::assertSame($z->getImagen(), $fotos[0]);
        self::assertCount(2, $fotos);

        $this->web->request('GET', '/vendedor/zapatillas');
        $this->web->submitForm('Eliminar');
        foreach ($fotos as $foto) {
            self::assertFileDoesNotExist($this->raiz.'/public'.$foto);
        }
    }

    public function testUnaZapatillaConPedidosNoSeElimina(): void
    {
        $vendedor = $this->usuario('vende@example.com', vendedor: 'APROBADO');
        $z = $this->zapatilla(vendedor: $vendedor);
        $this->web->loginUser($this->usuario());
        $total = $this->api('POST', '/api/carrito/agregar', ['zapatilla_id' => $z->getId()])['total'];
        $this->api('POST', '/api/pedidos/checkout', $this->envio($total));

        $this->web->loginUser($vendedor);
        $this->web->request('GET', '/vendedor/zapatillas');
        $this->web->submitForm('Eliminar');
        $this->web->followRedirect();
        self::assertSelectorTextContains('[role=alert]', 'ya tiene pedidos');
        self::assertNotNull($this->recargar($z));
    }

    public function testPaginasDelVendedor(): void
    {
        $vendedor = $this->usuario('vende@example.com', vendedor: 'APROBADO');
        $id = $this->zapatilla(vendedor: $vendedor)->getId();
        $this->web->loginUser($vendedor);
        foreach (['/mi-perfil', '/vendedor/solicitar', '/vendedor/zapatillas', "/vendedor/zapatillas/$id/editar", "/vendedor/zapatillas/$id/agregar-imagenes", '/pedidos'] as $url) {
            $this->web->request('GET', $url);
            self::assertResponseIsSuccessful($url);
            self::assertSelectorExists('main h1', $url);
        }
        $this->web->request('GET', '/vendedor/panel');
        self::assertResponseRedirects('/vendedor/zapatillas');
    }
}
