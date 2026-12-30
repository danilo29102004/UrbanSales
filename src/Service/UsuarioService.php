<?php

namespace App\Service;

use App\Entity\Usuario;
use App\Exception\ReglaIncumplida;
use App\Repository\UsuarioRepository;
use Doctrine\DBAL\Exception\UniqueConstraintViolationException;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

class UsuarioService
{
    public function __construct(
        private EntityManagerInterface $entityManager,
        private UserPasswordHasherInterface $passwordHasher,
        private UsuarioRepository $usuarioRepository,
    ) {
    }

    public function registrarUsuario(string $nombre, string $email, string $password): Usuario
    {
        $this->comprobarEmailLibre($email);

        $usuario = (new Usuario())->setNombre($nombre)->setEmail($email);
        $usuario->setPassword($this->passwordHasher->hashPassword($usuario, $password));
        $this->entityManager->persist($usuario);
        $this->guardar();

        return $usuario;
    }

    public function obtenerPorEmail(string $email): ?Usuario
    {
        return $this->usuarioRepository->findOneBy(['email' => Usuario::normalizarEmail($email)]);
    }

    /**
     * Cambiar el correo o la contraseña pide la contraseña actual: si alguien encuentra
     * la sesión abierta, no puede quedarse con la cuenta.
     */
    public function actualizarPerfil(Usuario $usuario, string $nombre, string $email, string $passwordActual, string $passwordNueva): void
    {
        $cambiaEmail = Usuario::normalizarEmail($email) !== $usuario->getEmail();

        if (($cambiaEmail || $passwordNueva !== '') && !$this->passwordHasher->isPasswordValid($usuario, $passwordActual)) {
            throw new ReglaIncumplida('Escribe tu contraseña actual para cambiar el email o la contraseña.');
        }
        if ($cambiaEmail) {
            $this->comprobarEmailLibre($email);
        }

        $usuario->setNombre($nombre)->setEmail($email);
        if ($passwordNueva !== '') {
            $usuario->setPassword($this->passwordHasher->hashPassword($usuario, $passwordNueva));
        }
        $this->guardar();
    }

    private function comprobarEmailLibre(string $email): void
    {
        if ($this->obtenerPorEmail($email)) {
            throw new ReglaIncumplida('El email ya está registrado.', 409);
        }
    }

    private function guardar(): void
    {
        try {
            $this->entityManager->flush();
        } catch (UniqueConstraintViolationException) {
            // Dos registros a la vez con el mismo correo: los dos pasan la comprobación de arriba
            // y el índice único de la base de datos frena al segundo.
            throw new ReglaIncumplida('El email ya está registrado.', 409);
        }
    }
}
