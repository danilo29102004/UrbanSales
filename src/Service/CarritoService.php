<?php

namespace App\Service;

use App\Entity\Carrito;
use App\Entity\DetallePedido;
use App\Entity\Usuario;
use App\Entity\Zapatilla;
use App\Exception\ReglaIncumplida;
use App\Repository\CarritoRepository;
use App\Repository\DetallePedidoRepository;
use Doctrine\DBAL\LockMode;
use Doctrine\ORM\EntityManagerInterface;

class CarritoService
{
    private const MAXIMO_POR_LINEA = 99;

    public function __construct(
        private EntityManagerInterface $entityManager,
        private CarritoRepository $carritoRepository,
        private DetallePedidoRepository $detalleRepository,
        private CalculadoraPedido $calculadora,
        private ZapatillaService $zapatillaService,
    ) {
    }

    /**
     * Las líneas del carrito leídas de la base de datos, ordenadas por zapatilla.
     *
     * @return list<DetallePedido>
     */
    public function lineas(Usuario $usuario): array
    {
        return $this->detalleRepository->delCarritoDe($usuario);
    }

    /**
     * Carrito completo listo para JSON. Todas las operaciones devuelven esto, así la página pinta siempre datos del servidor.
     */
    public function resumen(Usuario $usuario): array
    {
        $lineas = $this->lineas($usuario);
        $detalles = [];
        foreach ($lineas as $linea) {
            $zapatilla = $linea->getZapatilla();
            $detalles[] = [
                'id' => $linea->getId(),
                'cantidad' => $linea->getCantidad(),
                'disponible' => $linea->getCantidad() <= $zapatilla->getStock(),
                'zapatilla' => [
                    ...$this->zapatillaService->aArray($zapatilla),
                    'imagenes' => $this->zapatillaService->rutasDeImagenes($zapatilla),
                ],
            ];
        }

        return [
            'detalles' => $detalles,
            'cantidad_items' => array_sum(array_column($detalles, 'cantidad')),
            ...$this->importes($lineas),
        ];
    }

    /**
     * @param list<DetallePedido> $lineas
     *
     * @return array{subtotal: string, gestion: string, envio: string, total: string}
     */
    public function importes(array $lineas): array
    {
        // Se cobra el precio actual de la zapatilla, no el que tenía el día que se metió en el carrito.
        return $this->calculadora->calcular(array_map(
            static fn (DetallePedido $l): array => [$l->getZapatilla()->getPrecio(), $l->getCantidad()],
            $lineas,
        ));
    }

    public function agregarItem(Usuario $usuario, Zapatilla $zapatilla, int $cantidad): void
    {
        $this->enExclusiva($usuario, function () use ($usuario, $zapatilla, $cantidad): void {
            $linea = array_find($this->lineas($usuario), static fn (DetallePedido $l): bool => $l->getZapatilla() === $zapatilla);

            // Se comprueba la suma: antes se podían añadir 5 + 5 de una zapatilla con 5 en stock.
            $this->comprobarCantidad($zapatilla, $cantidad + ($linea?->getCantidad() ?? 0));

            if ($linea) {
                $linea->setCantidad($linea->getCantidad() + $cantidad);

                return;
            }

            $this->entityManager->persist((new DetallePedido())
                ->setCarrito($this->carritoDe($usuario))
                ->setZapatilla($zapatilla)
                ->setCantidad($cantidad)
                ->setPrecioMomento($zapatilla->getPrecio())
                ->setFecha(new \DateTime()));
        });
    }

    public function actualizarItem(Usuario $usuario, int $detalleId, int $cantidad): void
    {
        $this->enExclusiva($usuario, function () use ($usuario, $detalleId, $cantidad): void {
            $linea = $this->lineaPropia($usuario, $detalleId);
            if ($cantidad === 0) {
                $this->entityManager->remove($linea);

                return;
            }
            $this->comprobarCantidad($linea->getZapatilla(), $cantidad);
            $linea->setCantidad($cantidad);
        });
    }

    public function eliminarItem(Usuario $usuario, int $detalleId): void
    {
        $this->actualizarItem($usuario, $detalleId, 0);
    }

    /**
     * Ejecuta $tarea dentro de una transacción y con la fila del usuario bloqueada:
     * dos peticiones a la vez del mismo usuario (doble clic, dos pestañas) van una detrás de otra.
     * Si algo falla, no se guarda nada.
     *
     * @template T
     *
     * @param callable(): T $tarea
     *
     * @return T
     */
    public function enExclusiva(Usuario $usuario, callable $tarea): mixed
    {
        return $this->entityManager->wrapInTransaction(function () use ($usuario, $tarea): mixed {
            $this->entityManager->lock($usuario, LockMode::PESSIMISTIC_WRITE);

            return $tarea();
        });
    }

    private function carritoDe(Usuario $usuario): Carrito
    {
        $carrito = $this->carritoRepository->findOneBy(['usuario' => $usuario], ['id' => 'ASC']);
        if (!$carrito) {
            $carrito = (new Carrito())->setUsuario($usuario)->setFechaCreacion(new \DateTime());
            $this->entityManager->persist($carrito);
        }

        return $carrito;
    }

    private function lineaPropia(Usuario $usuario, int $detalleId): DetallePedido
    {
        // Se busca solo entre las líneas de SU carrito: con el id de otra persona no encuentra nada.
        return array_find($this->lineas($usuario), static fn (DetallePedido $l): bool => $l->getId() === $detalleId)
            ?? throw new ReglaIncumplida('Ese artículo ya no está en tu carrito.', 404);
    }

    private function comprobarCantidad(Zapatilla $zapatilla, int $cantidad): void
    {
        if ($cantidad < 1 || $cantidad > self::MAXIMO_POR_LINEA) {
            throw new ReglaIncumplida('La cantidad tiene que estar entre 1 y '.self::MAXIMO_POR_LINEA.'.');
        }
        if ($zapatilla->getStock() < $cantidad) {
            throw new ReglaIncumplida($zapatilla->getStock() > 0
                ? \sprintf('Solo quedan %d unidades de «%s».', $zapatilla->getStock(), $zapatilla->getModelo())
                : \sprintf('«%s» está agotada.', $zapatilla->getModelo()), 409);
        }
    }
}
