<?php

namespace App\Tests\Functional;

use App\Entity\Categoria;
use App\Entity\Usuario;
use App\Entity\Vendedor;
use App\Entity\Zapatilla;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Tools\SchemaTool;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\DependencyInjection\ContainerInterface;

/**
 * Base de las pruebas funcionales: arranca la aplicación con una base de datos vacía y ofrece atajos.
 */
abstract class TiendaTestCase extends WebTestCase
{
    protected const CLAVE = 'clave-de-prueba';

    protected KernelBrowser $web;
    /** @var list<string> archivos creados por la prueba, para borrarlos al final */
    protected array $archivos = [];

    protected function setUp(): void
    {
        // Un navegador de verdad siempre manda Origin en los POST; con él se comprueba el token CSRF.
        $this->web = static::createClient(server: ['HTTP_ORIGIN' => 'http://localhost']);
        $esquema = new SchemaTool($this->em());
        $esquema->dropDatabase();
        $esquema->createSchema($this->em()->getMetadataFactory()->getAllMetadata());
        static::getContainer()->get('cache.global_clearer')->clearPool('cache.rate_limiter');
    }

    protected function tearDown(): void
    {
        foreach ($this->archivos as $archivo) {
            @unlink($archivo);
        }
        parent::tearDown();
    }

    protected function em(): EntityManagerInterface
    {
        return static::getContainer()->get(EntityManagerInterface::class);
    }

    protected function servicio(string $clase): object
    {
        return static::getContainer()->get($clase);
    }

    protected function usuario(string $email = 'ana@example.com', bool $admin = false, ?string $vendedor = null): Usuario
    {
        $usuario = (new Usuario())->setNombre(ucfirst(strstr($email, '@', true)))->setEmail($email)->setRoles($admin ? ['ROLE_ADMIN'] : []);
        $usuario->setPassword(static::getContainer()->get('security.user_password_hasher')->hashPassword($usuario, self::CLAVE));
        $this->em()->persist($usuario);
        if ($vendedor) {
            $solicitud = (new Vendedor())->setUsuario($usuario)->setDni('12345678Z')->setDocumentacion('no-existe.pdf')->setEstado($vendedor)->setFechaSolicitud(new \DateTime());
            $this->em()->persist($solicitud);
            $usuario->setVendedor($solicitud);
        }
        $this->em()->flush();

        return $usuario;
    }

    protected function zapatilla(string $modelo = 'Dunk Low', string $precio = '80.00', int $stock = 5, string $marca = 'Nike', string $talla = '10', ?Usuario $vendedor = null, string $categoria = 'Casual'): Zapatilla
    {
        $em = $this->em();
        $cat = $em->getRepository(Categoria::class)->findOneBy(['slug' => strtolower($categoria)]) ?? (new Categoria())->setNombre($categoria)->setSlug(strtolower($categoria));
        $em->persist($cat);
        $zapatilla = (new Zapatilla())->setModelo($modelo)->setMarca($marca)->setTalla($talla)->setPrecio($precio)->setStock($stock)->setCategoria($cat)->setVendedor($vendedor);
        $em->persist($zapatilla);
        $em->flush();

        return $zapatilla;
    }

    /**
     * Llama a la API como lo hace public/js/tienda.js y devuelve el JSON.
     */
    protected function api(string $metodo, string $url, ?array $datos = null, bool $csrf = true): array
    {
        $this->web->request($metodo, $url, server: [
            'CONTENT_TYPE' => 'application/json',
            'HTTP_ACCEPT' => 'application/json',
            ...($csrf ? ['HTTP_X_CSRF_TOKEN' => 'csrf-token'] : []),
        ], content: $datos === null ? null : json_encode($datos));

        return json_decode((string) $this->web->getResponse()->getContent(), true, flags: \JSON_THROW_ON_ERROR);
    }

    protected function estado(): int
    {
        return $this->web->getResponse()->getStatusCode();
    }

    protected function recargar(object $entidad): object
    {
        $this->em()->clear();

        return $this->em()->find($entidad::class, $entidad->getId());
    }

    /**
     * @return array<string, string>
     */
    protected function envio(string $total, array $cambios = []): array
    {
        return [...[
            'nombre' => 'Ana Prueba', 'direccion' => 'Calle Real 1', 'ciudad' => 'Granada', 'provincia' => 'Granada',
            'codigoPostal' => '18001', 'telefono' => '600 000 000', 'metodoPago' => 'tarjeta', 'totalVisto' => $total,
        ], ...$cambios];
    }

    protected function archivo(string $contenido, string $nombre): string
    {
        $ruta = sys_get_temp_dir().'/'.uniqid().'-'.$nombre;
        file_put_contents($ruta, $contenido);

        return $this->archivos[] = $ruta;
    }

    protected function png(): string
    {
        return $this->archivo(base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg=='), 'foto.png');
    }
}
