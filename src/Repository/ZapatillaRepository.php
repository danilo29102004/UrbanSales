<?php

namespace App\Repository;

use App\DTO\FiltroCatalogo;
use App\Entity\DetallePedido;
use App\Entity\Zapatilla;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\ORM\QueryBuilder;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Zapatilla>
 */
class ZapatillaRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Zapatilla::class);
    }

    /**
     * @return array{0: list<Zapatilla>, 1: int} las zapatillas de la página pedida y el total que cumple el filtro
     */
    public function buscar(FiltroCatalogo $filtro): array
    {
        $total = (int) $this->aplicarFiltro($filtro)->select('COUNT(z.id)')->getQuery()->getSingleScalarResult();

        $qb = $this->aplicarFiltro($filtro)
            ->select('z', 'c', 'v')            // categoría y vendedor en la misma consulta: evita una consulta por zapatilla
            ->leftJoin('z.categoria', 'c')
            ->leftJoin('z.vendedor', 'v')
            ->setFirstResult(($filtro->pagina - 1) * $filtro->limite)
            ->setMaxResults($filtro->limite);

        match ($filtro->orden) {
            'precio_asc' => $qb->orderBy('z.precio', 'ASC'),
            'precio_desc' => $qb->orderBy('z.precio', 'DESC'),
            'ultimas' => $qb->andWhere('z.stock > 0')->orderBy('z.stock', 'ASC'),
            'vendidas' => $qb
                ->addSelect('(SELECT COALESCE(SUM(d.cantidad), 0) FROM '.DetallePedido::class.' d WHERE d.zapatilla = z AND d.pedido IS NOT NULL) AS HIDDEN vendidas')
                ->orderBy('vendidas', 'DESC'),
            default => null,
        };
        // Desempate fijo: sin él, una zapatilla puede repetirse o faltar al cambiar de página.
        $qb->addOrderBy('z.id', 'DESC');

        return [$qb->getQuery()->getResult(), $total];
    }

    /**
     * @return list<string>
     */
    public function marcas(): array
    {
        return $this->createQueryBuilder('z')->select('DISTINCT z.marca')->orderBy('z.marca')->getQuery()->getSingleColumnResult();
    }

    /**
     * @return list<string>
     */
    public function tallas(): array
    {
        return $this->createQueryBuilder('z')->select('DISTINCT z.talla')->orderBy('z.talla')->getQuery()->getSingleColumnResult();
    }

    private function aplicarFiltro(FiltroCatalogo $filtro): QueryBuilder
    {
        $qb = $this->createQueryBuilder('z');

        // Los valores van siempre como parámetros (:nombre), nunca pegados al texto de la consulta.
        foreach (preg_split('/\s+/', mb_strtolower($filtro->texto), -1, \PREG_SPLIT_NO_EMPTY) as $i => $palabra) {
            $qb->andWhere("LOWER(z.marca) LIKE :palabra$i ESCAPE '!' OR LOWER(z.modelo) LIKE :palabra$i ESCAPE '!'")
                ->setParameter("palabra$i", '%'.strtr($palabra, ['!' => '!!', '%' => '!%', '_' => '!_']).'%');
        }
        if ($filtro->marcas) {
            $qb->andWhere('z.marca IN (:marcas)')->setParameter('marcas', $filtro->marcas);
        }
        if ($filtro->tallas) {
            $qb->andWhere('z.talla IN (:tallas)')->setParameter('tallas', array_map(floatval(...), $filtro->tallas));
        }
        if ($filtro->categorias) {
            $qb->andWhere('z.categoria IN (:categorias)')->setParameter('categorias', $filtro->categorias);
        }
        if ($filtro->precioMin !== null) {
            $qb->andWhere('z.precio >= :precioMin')->setParameter('precioMin', $filtro->precioMin);
        }
        if ($filtro->precioMax !== null) {
            $qb->andWhere('z.precio <= :precioMax')->setParameter('precioMax', $filtro->precioMax);
        }

        return $qb;
    }
}
