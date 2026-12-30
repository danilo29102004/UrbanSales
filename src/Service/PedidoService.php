<?php

namespace App\Service;

use App\DTO\DatosCompra;
use App\Entity\Pedido;
use App\Entity\Usuario;
use App\Entity\Zapatilla;
use App\Exception\ReglaIncumplida;
use App\Repository\PedidoRepository;
use Doctrine\DBAL\LockMode;
use Doctrine\ORM\EntityManagerInterface;

class PedidoService
{
    public function __construct(
        private EntityManagerInterface $entityManager,
        private PedidoRepository $pedidoRepository,
        private CarritoService $carritoService,
    ) {
    }

    /**
     * Convierte el carrito en pedido. O se hace todo (pedido, stock y carrito vacío) o no se hace nada.
     *
     * El pago es SIMULADO: no se cobra nada. En una tienda real, aquí el pedido quedaría pendiente
     * hasta que la pasarela (Stripe, Redsys…) confirmase el cobro.
     */
    public function crearDesdeCarrito(Usuario $usuario, DatosCompra $datos): Pedido
    {
        return $this->carritoService->enExclusiva($usuario, function () use ($usuario, $datos): Pedido {
            $lineas = $this->carritoService->lineas($usuario);
            if (!$lineas) {
                throw new ReglaIncumplida('Tu carrito está vacío.', 409);
            }

            // Cada zapatilla se relee BLOQUEADA: si dos personas compran el último par a la vez, la segunda
            // espera aquí y luego ve stock 0. Vienen ordenadas por id para que dos compras cruzadas
            // no se esperen la una a la otra para siempre (interbloqueo).
            foreach ($lineas as $linea) {
                $this->entityManager->find(Zapatilla::class, $linea->getZapatilla()->getId(), LockMode::PESSIMISTIC_WRITE);
            }
            foreach ($lineas as $linea) {
                $zapatilla = $linea->getZapatilla();
                if ($zapatilla->getStock() < $linea->getCantidad()) {
                    throw new ReglaIncumplida(\sprintf('De «%s» quedan %d unidades. Revisa tu carrito.', $zapatilla->getModelo(), $zapatilla->getStock()), 409);
                }
                $zapatilla->setStock($zapatilla->getStock() - $linea->getCantidad());
            }

            $importes = $this->carritoService->importes($lineas);
            if ($importes['total'] !== $datos->totalVisto) {
                throw new ReglaIncumplida('El precio ha cambiado mientras comprabas. Revisa el nuevo total antes de confirmar.', 409);
            }

            $pedido = (new Pedido())
                ->setUsuario($usuario)
                ->setFecha(new \DateTime())
                ->setMetodoDePago(DatosCompra::METODOS[$datos->metodoPago])
                ->setDireccionDeEnvio($datos->direccionCompleta())
                ->setGastosGestion($importes['gestion'])
                ->setGastosEnvio($importes['envio'])
                ->setTotal($importes['total']);
            $this->entityManager->persist($pedido);

            // Las líneas pasan del carrito al pedido con el precio de hoy congelado; el carrito queda vacío.
            foreach ($lineas as $linea) {
                $linea->setPrecioMomento($linea->getZapatilla()->getPrecio())->setCarrito(null);
                $pedido->addDetallePedido($linea);
            }

            return $pedido;
        });
    }

    /**
     * @return list<Pedido>
     */
    public function obtenerPedidosUsuario(Usuario $usuario): array
    {
        return $this->pedidoRepository->findBy(['usuario' => $usuario], ['id' => 'DESC']);
    }
}
