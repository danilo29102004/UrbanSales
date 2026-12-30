<?php

namespace App\Tests\Functional;

use App\Entity\Usuario;
use Symfony\Bundle\FrameworkBundle\Console\Application;
use Symfony\Component\Console\Tester\CommandTester;

final class CuentasTest extends TiendaTestCase
{
    private function entrar(string $email, string $clave = self::CLAVE, string $token = 'csrf-token'): void
    {
        $this->web->request('POST', '/auth/login', ['email' => $email, 'password' => $clave, '_csrf_token' => $token]);
    }

    public function testRegistroEInicioDeSesion(): void
    {
        $this->web->request('GET', '/auth/registro');
        $this->web->submitForm('Crear cuenta', ['nombre' => 'Ana', 'email' => 'Ana@Example.com', 'password' => 'otra-clave-1', 'terms' => 'on']);
        self::assertResponseIsSuccessful();

        // Al pedir una página privada y entrar, vuelve a esa página.
        $this->web->request('GET', '/checkout');
        $this->entrar('ANA@example.com', 'otra-clave-1');
        self::assertResponseRedirects('http://localhost/checkout');
    }

    public function testNoSeRepitenCorreosNiSeAceptanClavesCortas(): void
    {
        $this->usuario();
        foreach ([['ANA@example.com', 'otra-clave-1', 'ya está registrado'], ['b@example.com', 'corta', 'al menos 8']] as [$email, $clave, $mensaje]) {
            $this->web->request('GET', '/auth/registro');
            $this->web->submitForm('Crear cuenta', ['nombre' => 'Ana', 'email' => $email, 'password' => $clave, 'terms' => 'on']);
            self::assertResponseStatusCodeSame(422);
            self::assertSelectorTextContains('[role=alert]', $mensaje);
        }
        self::assertSame(1, $this->em()->getRepository(Usuario::class)->count());
    }

    public function testElErrorEsElMismoExistaONoLaCuenta(): void
    {
        $this->usuario();
        $mensajes = [];
        foreach (['ana@example.com', 'nadie@example.com'] as $email) {
            $this->entrar($email, 'mal');
            $this->web->followRedirect();
            $mensajes[] = trim($this->web->getCrawler()->filter('[role=alert]')->text());
        }
        self::assertSame($mensajes[0], $mensajes[1]);
        self::assertStringContainsString('Credenciales', $mensajes[0]);
    }

    public function testInicioDeSesionSinTokenYLimiteDeIntentos(): void
    {
        $this->usuario();
        $this->entrar('ana@example.com', token: '');
        $this->web->request('GET', '/mi-perfil');
        self::assertResponseRedirects('/auth/login');

        for ($i = 0; $i < 5; ++$i) {
            $this->entrar('ana@example.com', 'mal');
        }
        $this->entrar('ana@example.com'); // ya con la clave buena
        $this->web->followRedirect();
        self::assertSelectorTextContains('[role=alert]', 'intentos');
    }

    public function testCambiarElCorreoPideLaClaveActual(): void
    {
        $ana = $this->usuario();
        $this->web->loginUser($ana);
        $this->web->request('GET', '/mi-perfil/editar');
        self::assertSelectorExists('#formEditarPerfil'); // la página salía en blanco

        $datos = ['_csrf_token' => 'csrf-token', 'nombre' => 'Ana', 'email' => 'nueva@example.com'];
        $this->web->request('POST', '/mi-perfil/actualizar', $datos);
        self::assertResponseStatusCodeSame(422);
        $this->web->request('POST', '/mi-perfil/actualizar', [...$datos, 'password_actual' => self::CLAVE]);
        self::assertResponseIsSuccessful();
        self::assertSame('nueva@example.com', $this->recargar($ana)->getEmail());
    }

    public function testOrdenHacerAdmin(): void
    {
        $ana = $this->usuario();
        $orden = new CommandTester((new Application(static::$kernel))->find('app:hacer-admin'));

        self::assertSame(0, $orden->execute(['email' => 'ANA@example.com']));
        self::assertContains('ROLE_ADMIN', $this->recargar($ana)->getRoles());
        self::assertSame(0, $orden->execute(['email' => 'ana@example.com', '--quitar' => true]));
        self::assertNotContains('ROLE_ADMIN', $this->recargar($ana)->getRoles());
        self::assertSame(1, $orden->execute(['email' => 'nadie@example.com']));
    }
}
