<?php

namespace App\Controller;

use App\DTO\DatosCompra;
use App\Entity\Pedido;
use App\Entity\Usuario;
use App\Security\Voter\PedidoVoter;
use App\Service\PedidoService;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Attribute\MapRequestPayload;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Routing\Requirement\Requirement;
use Symfony\Component\Security\Http\Attribute\CurrentUser;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[IsGranted('ROLE_USER')]
class PedidoController extends AbstractController
{
    public function __construct(private PedidoService $pedidoService)
    {
    }

    #[Route('/pedidos', name: 'app_pedidos', methods: ['GET'])]
    public function misPedidos(#[CurrentUser] Usuario $usuario): Response
    {
        return $this->render('pedido/lista.html.twig', ['pedidos' => $this->pedidoService->obtenerPedidosUsuario($usuario)]);
    }

    // Con el pedido de otra persona responde 404, no 403: así no se puede averiguar qué números de pedido existen.
    #[Route('/pedidos/{id}', name: 'app_pedido_ver', requirements: ['id' => Requirement::POSITIVE_INT], methods: ['GET'])]
    #[IsGranted(PedidoVoter::VER, 'pedido', statusCode: 404)]
    public function ver(Pedido $pedido): Response
    {
        return $this->render('pedido/ver.html.twig', ['pedido' => $pedido]);
    }

    // MapRequestPayload convierte el JSON en DatosCompra y comprueba sus reglas; si algo falla responde 422 con los campos.
    #[Route('/api/pedidos/checkout', name: 'api_pedido_checkout', methods: ['POST'], format: 'json')]
    public function checkout(#[MapRequestPayload] DatosCompra $datos, #[CurrentUser] Usuario $usuario): JsonResponse
    {
        $pedido = $this->pedidoService->crearDesdeCarrito($usuario, $datos);
        $this->addFlash('success', 'Pedido registrado. El pago es simulado: no se ha cobrado nada.');

        return $this->json([
            'id' => $pedido->getId(),
            'total' => $pedido->getTotal(),
            'url' => $this->generateUrl('app_pedido_ver', ['id' => $pedido->getId()]),
        ], 201);
    }
}
