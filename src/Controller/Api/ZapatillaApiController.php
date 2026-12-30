<?php

namespace App\Controller\Api;

use App\DTO\FiltroCatalogo;
use App\Service\ZapatillaService;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Routing\Requirement\Requirement;

#[Route('/api/zapatillas', format: 'json')]
class ZapatillaApiController extends AbstractController
{
    public function __construct(private ZapatillaService $zapatillaService)
    {
    }

    #[Route('', name: 'api_zapatillas_listar', methods: ['GET'])]
    public function listar(Request $request): JsonResponse
    {
        return $this->json($this->zapatillaService->listar(FiltroCatalogo::desdePeticion($request)));
    }

    #[Route('/{id}', name: 'api_zapatilla_obtener', requirements: ['id' => Requirement::POSITIVE_INT], methods: ['GET'])]
    public function obtener(int $id): JsonResponse
    {
        $zapatilla = $this->zapatillaService->obtenerPorId($id) ?? throw $this->createNotFoundException();

        return $this->json(['zapatilla' => [
            ...$this->zapatillaService->aArray($zapatilla),
            'imagenes' => $this->zapatillaService->rutasDeImagenes($zapatilla),
        ]]);
    }
}
