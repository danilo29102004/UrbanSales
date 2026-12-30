<?php

namespace App\Controller;

use App\Service\ZapatillaService;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Routing\Requirement\Requirement;

/**
 * Ficha pública. Crear, editar y eliminar están en ZapatillaVendedorController (aquí había una segunda copia).
 */
class ZapatillaController extends AbstractController
{
    // El requisito numérico evita que esta ruta se quede con direcciones como /zapatillas/crear.
    #[Route('/zapatillas/{id}', name: 'app_zapatilla_obtener', requirements: ['id' => Requirement::POSITIVE_INT], methods: ['GET'])]
    public function obtener(int $id, ZapatillaService $zapatillas): Response
    {
        return $this->render('zapatillas/show.html.twig', [
            'zapatilla' => $zapatillas->obtenerPorId($id) ?? throw $this->createNotFoundException('Zapatilla no encontrada'),
        ]);
    }
}
