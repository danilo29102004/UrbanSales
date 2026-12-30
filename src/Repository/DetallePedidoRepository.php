<?php

namespace App\Repository;

use App\Entity\DetallePedido;
use App\Entity\Usuario;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\ORM\Query;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<DetallePedido>
 */
class DetallePedidoRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, DetallePedido::class);
    }

    /**
     * @return list<DetallePedido>
     */
    public function delCarritoDe(Usuario $usuario): array
    {
        return $this->createQueryBuilder('d')
            ->select('d', 'z')
            ->join('d.carrito', 'c')
            ->join('d.zapatilla', 'z')
            ->where('c.usuario = :usuario')
            ->setParameter('usuario', $usuario)
            ->orderBy('z.id')
            ->addOrderBy('d.id')
            ->getQuery()
            // Relee la base de datos aunque Doctrine ya tuviera los objetos en memoria: el stock tiene que ser el de ahora.
            ->setHint(Query::HINT_REFRESH, true)
            ->getResult();
    }
}
