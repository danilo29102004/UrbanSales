<?php

namespace App\Controller\Api;

use App\Entity\Usuario;
use App\Service\CarritoService;
use App\Service\ZapatillaService;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Exception\BadRequestHttpException;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Routing\Requirement\Requirement;
use Symfony\Component\Security\Http\Attribute\CurrentUser;
use Symfony\Component\Security\Http\Attribute\IsGranted;

/**
 * El usuario sale siempre de la sesión (#[CurrentUser]); nunca de un «usuario_id» que envíe el navegador.
 */
#[Route('/api/carrito', format: 'json')]
#[IsGranted('ROLE_USER')]
class CarritoApiController extends AbstractController
{
    public function __construct(private CarritoService $carritoService)
    {
    }

    #[Route('', name: 'api_carrito_obtener', methods: ['GET'])]
    public function obtener(#[CurrentUser] Usuario $usuario): JsonResponse
    {
        return $this->json($this->carritoService->resumen($usuario));
    }

    #[Route('/agregar', name: 'api_carrito_agregar', methods: ['POST'])]
    public function agregarItem(Request $request, #[CurrentUser] Usuario $usuario, ZapatillaService $zapatillas): JsonResponse
    {
        $zapatilla = $zapatillas->obtenerPorId($this->entero($request, 'zapatilla_id')) ?? throw $this->createNotFoundException();
        $this->carritoService->agregarItem($usuario, $zapatilla, $this->entero($request, 'cantidad', 1));

        return $this->json($this->carritoService->resumen($usuario), 201);
    }

    #[Route('/actualizar/{detalleId}', name: 'api_carrito_actualizar', requirements: ['detalleId' => Requirement::POSITIVE_INT], methods: ['PATCH'])]
    public function actualizarItem(int $detalleId, Request $request, #[CurrentUser] Usuario $usuario): JsonResponse
    {
        $this->carritoService->actualizarItem($usuario, $detalleId, $this->entero($request, 'cantidad'));

        return $this->json($this->carritoService->resumen($usuario));
    }

    #[Route('/eliminar/{detalleId}', name: 'api_carrito_eliminar', requirements: ['detalleId' => Requirement::POSITIVE_INT], methods: ['DELETE'])]
    public function eliminarItem(int $detalleId, #[CurrentUser] Usuario $usuario): JsonResponse
    {
        $this->carritoService->eliminarItem($usuario, $detalleId);

        return $this->json($this->carritoService->resumen($usuario));
    }

    private function entero(Request $request, string $clave, ?int $defecto = null): int
    {
        $valor = $request->getPayload()->all()[$clave] ?? $defecto;

        return \is_int($valor) && abs($valor) < 2 ** 31 ? $valor : throw new BadRequestHttpException("Falta «{$clave}» o no es un número entero.");
    }
}
