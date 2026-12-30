<?php

namespace App\Service;

use App\Entity\Usuario;
use App\Entity\Vendedor;
use App\Exception\ReglaIncumplida;
use App\Repository\VendedorRepository;
use Doctrine\DBAL\Exception\UniqueConstraintViolationException;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\HttpFoundation\File\UploadedFile;

class VendedorService
{
    public function __construct(
        private EntityManagerInterface $entityManager,
        private VendedorRepository $vendedorRepository,
        private DocumentoVendedorService $documentos,
    ) {
    }

    public function solicitarVendedor(Usuario $usuario, string $dni, ?UploadedFile $documento): Vendedor
    {
        if ($usuario->getVendedor()) {
            throw new ReglaIncumplida('Ya has enviado una solicitud de vendedor.', 409);
        }
        $dni = self::normalizarDni($dni) ?? throw new ReglaIncumplida('El DNI o NIE no es válido: revisa el número y la letra.');
        $guardado = $this->documentos->guardar($documento ?? throw new ReglaIncumplida('Adjunta el documento.'));

        $vendedor = (new Vendedor())
            ->setUsuario($usuario)
            ->setDni($dni)
            ->setDocumentacion($guardado)
            ->setEstado('PENDIENTE')
            ->setFechaSolicitud(new \DateTime());
        $this->entityManager->persist($vendedor);

        try {
            $this->entityManager->flush();
        } catch (UniqueConstraintViolationException) { // doble clic: ya hay una solicitud, sobra el segundo archivo
            $this->documentos->borrar($guardado);
            throw new ReglaIncumplida('Ya has enviado una solicitud de vendedor.', 409);
        }

        return $vendedor;
    }

    public function aprobarVendedor(Vendedor $vendedor): void
    {
        $this->resolver($vendedor, 'APROBADO');
        $vendedor->setFechaAprobacion(new \DateTime());
        $this->entityManager->flush();
    }

    public function rechazarVendedor(Vendedor $vendedor): void
    {
        $this->resolver($vendedor, 'RECHAZADO');
        $this->entityManager->flush();
    }

    /**
     * @return list<Vendedor>
     */
    public function obtenerPorEstado(string $estado): array
    {
        return $this->vendedorRepository->findBy(['estado' => $estado], ['id' => 'ASC']);
    }

    /**
     * Devuelve el DNI o NIE en mayúsculas y sin separadores, o null si la letra no corresponde al número.
     */
    public static function normalizarDni(string $texto): ?string
    {
        $dni = strtoupper(str_replace([' ', '-', '.'], '', $texto));
        if (!preg_match('/^([XYZ]\d{7}|\d{8})([A-Z])$/', $dni, $partes)) {
            return null;
        }
        $numero = (int) strtr($partes[1], ['X' => '0', 'Y' => '1', 'Z' => '2']);

        return 'TRWAGMYFPDXBNJZSQVHLCKE'[$numero % 23] === $partes[2] ? $dni : null;
    }

    private function resolver(Vendedor $vendedor, string $estado): void
    {
        if ($vendedor->getEstado() !== 'PENDIENTE') {
            throw new ReglaIncumplida('Esta solicitud ya estaba resuelta.', 409);
        }
        $vendedor->setEstado($estado);
    }
}
