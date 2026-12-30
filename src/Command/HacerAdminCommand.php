<?php

namespace App\Command;

use App\Service\UsuarioService;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Console\Attribute\Argument;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Attribute\Option;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Style\SymfonyStyle;

/**
 * El primer administrador no se puede crear desde la web: hace falta entrar en el servidor.
 */
#[AsCommand('app:hacer-admin', 'Da (o quita, con --quitar) permisos de administrador a una cuenta que ya existe')]
final class HacerAdminCommand
{
    public function __construct(private UsuarioService $usuarios, private EntityManagerInterface $em)
    {
    }

    public function __invoke(
        SymfonyStyle $io,
        #[Argument('Correo de la cuenta')] string $email,
        #[Option('Quitar los permisos en vez de darlos')] bool $quitar = false,
    ): int {
        $usuario = $this->usuarios->obtenerPorEmail($email);
        if (!$usuario) {
            $io->error('No hay ninguna cuenta con ese correo. Regístrala primero en la web.');

            return Command::FAILURE;
        }
        $usuario->setRoles($quitar ? [] : ['ROLE_ADMIN']);
        $this->em->flush();
        $io->success($quitar ? 'Ya no es administrador.' : 'Hecho. Tiene que volver a iniciar sesión.');

        return Command::SUCCESS;
    }
}
