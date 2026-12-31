<?php

namespace App\Command;

use App\Entity\Categoria;
use App\Entity\Usuario;
use App\Entity\Vendedor;
use App\Entity\Zapatilla;
use App\Entity\ZapatillaImagen;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

#[AsCommand(name: 'app:seed-data', description: 'Carga las zapatillas de ejemplo (marcas inventadas)')]
class SeedDataCommand extends Command
{
    public function __construct(
        private EntityManagerInterface $em,
        private UserPasswordHasherInterface $passwordHasher,
        #[Autowire('%kernel.environment%')] private string $entorno,
    ) {
        parent::__construct();
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        // La cuenta de prueba tiene una contraseña que está escrita aquí: nunca en una web publicada.
        if ($this->entorno === 'prod') {
            $output->writeln('Los datos de prueba no se cargan en producción.');

            return Command::FAILURE;
        }

        // Crear categorías
        $categorias = [];
        foreach (['Correr', 'Montaña', 'Baloncesto', 'Skate', 'Diario'] as $name) {
            // Se puede ejecutar varias veces: antes repetía categorías y zapatillas en cada ejecución.
            $cat = $this->em->getRepository(Categoria::class)->findOneBy(['slug' => $slug = strtr(mb_strtolower($name), ['ñ' => 'n'])]) ?? new Categoria();
            $cat->setNombre($name);
            $cat->setSlug($slug);
            $this->em->persist($cat);
            $categorias[$name] = $cat;
        }
        $this->em->flush();

        // Crear vendedor
        $usuario = $this->em->getRepository(Usuario::class)->findOneBy(['email' => 'juan.test@example.com']);
        if (!$usuario) {
            $usuario = new Usuario();
            $usuario->setEmail('juan.test@example.com');
            $usuario->setNombre('Vendedor de prueba');
            $usuario->setPassword($this->passwordHasher->hashPassword($usuario, 'password123'));
            $this->em->persist($usuario);
            $this->em->flush();
        }

        $vendedor = $this->em->getRepository(Vendedor::class)->findOneBy(['usuario' => $usuario]);
        if (!$vendedor) {
            $vendedor = new Vendedor();
            $vendedor->setUsuario($usuario);
            $vendedor->setEstado('APROBADO');
            $vendedor->setDni('12345678-A');
            $vendedor->setDocumentacion('documento.pdf');
            $vendedor->setFechaSolicitud(new \DateTime());
            $vendedor->setFechaAprobacion(new \DateTime());
            $this->em->persist($vendedor);
            $this->em->flush();
        }

        // Marcas y modelos inventados. Las fotos están en public/img/zapatillas y son imágenes en 3D hechas para este proyecto.
        // El orden importa: las últimas salen primero en «Recién llegadas».
        $zapatillas = [
            ['Tiza', 'Bordillo', 9, 54.9, 14, 'Skate', 'tiza'],
            ['Siesta Carbón', 'Zancal', 10.5, 89, 3, 'Diario', 'siesta-carbon'],
            ['Recreo Teja', 'Bordillo', 8.5, 59, 2, 'Skate', 'recreo-teja'],
            ['Cota Nuez', 'Zancal', 11, 149, 6, 'Baloncesto', 'cota-nuez'],
            ['Rambla', 'Trotabarro', 9.5, 112, 1, 'Correr', 'rambla'],
            ['Siesta Lila', 'Zancal', 7.5, 92.5, 8, 'Diario', 'siesta-lila'],
            ['Recreo', 'Bordillo', 10, 57.5, 20, 'Skate', 'recreo'],
            ['Cota Azulejo', 'Zancal', 9, 139, 5, 'Baloncesto', 'cota-azulejo'],
            ['Sotobosque', 'Trotabarro', 10.5, 134.95, 4, 'Montaña', 'sotobosque'],
            ['Siesta', 'Zancal', 9, 86, 12, 'Diario', 'siesta'],
            ['Brasa', 'Trotabarro', 10, 119.9, 9, 'Correr', 'brasa'],
            ['Cota', 'Zancal', 10, 145, 7, 'Baloncesto', 'cota'],
        ];

        foreach ($zapatillas as [$modelo, $marca, $talla, $precio, $stock, $categoria, $fotos]) {
            if ($this->em->getRepository(Zapatilla::class)->findOneBy(['modelo' => $modelo, 'marca' => $marca, 'talla' => (string) $talla, 'vendedor' => $usuario])) {
                continue;
            }
            $z = new Zapatilla();
            $z->setModelo($modelo);
            $z->setMarca($marca);
            $z->setTalla((string) $talla);
            $z->setPrecio((string) $precio);
            $z->setStock($stock);
            $z->setCategoria($categorias[$categoria]);
            $z->setVendedor($usuario);
            $z->setImagen("/img/zapatillas/$fotos/tres.webp");
            $this->em->persist($z);
            foreach (['tres', 'lado', 'atras', 'arriba'] as $orden => $vista) {
                $this->em->persist((new ZapatillaImagen())->setZapatilla($z)->setRuta("/img/zapatillas/$fotos/$vista.webp")->setOrden($orden));
            }
        }

        $this->em->flush();
        $output->writeln('Zapatillas de ejemplo cargadas.');
        return Command::SUCCESS;
    }
}
