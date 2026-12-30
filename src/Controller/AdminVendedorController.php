<?php

namespace App\Controller;

use App\Entity\Vendedor;
use App\Exception\ReglaIncumplida;
use App\Service\DocumentoVendedorService;
use App\Service\VendedorService;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\ResponseHeaderBag;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Routing\Requirement\Requirement;
use Symfony\Component\Security\Http\Attribute\IsGranted;

/**
 * Revisión de solicitudes. Doble cierre a propósito: #[IsGranted] aquí y ^/admin en security.yaml.
 */
#[Route('/admin/vendedores')]
#[IsGranted('ROLE_ADMIN')]
class AdminVendedorController extends AbstractController
{
    public function __construct(private VendedorService $vendedorService)
    {
    }

    #[Route('', name: 'app_admin_vendedores', methods: ['GET'])]
    public function lista(): Response
    {
        return $this->render('admin/vendedores.html.twig', [
            'pendientes' => $this->vendedorService->obtenerPorEstado('PENDIENTE'),
            'aprobados' => $this->vendedorService->obtenerPorEstado('APROBADO'),
        ]);
    }

    #[Route('/{id}/{accion}', name: 'app_admin_vendedor_resolver', requirements: ['id' => Requirement::POSITIVE_INT, 'accion' => 'aprobar|rechazar'], methods: ['POST'])]
    public function resolver(Vendedor $vendedor, string $accion): Response
    {
        try {
            $accion === 'aprobar' ? $this->vendedorService->aprobarVendedor($vendedor) : $this->vendedorService->rechazarVendedor($vendedor);
            $this->addFlash('success', \sprintf('%s: solicitud %s.', $vendedor->getUsuario()->getNombre(), $accion === 'aprobar' ? 'aprobada' : 'rechazada'));
        } catch (ReglaIncumplida $e) {
            $this->addFlash('error', $e->getMessage());
        }

        return $this->redirectToRoute('app_admin_vendedores');
    }

    #[Route('/{id}/documento', name: 'app_admin_vendedor_documento', requirements: ['id' => Requirement::POSITIVE_INT], methods: ['GET'])]
    public function documento(Vendedor $vendedor, DocumentoVendedorService $documentos): BinaryFileResponse
    {
        $ruta = $documentos->localizar((string) $vendedor->getDocumentacion()) ?? throw $this->createNotFoundException('Documento no encontrado');

        // Se descarga en vez de abrirse dentro de la web, y ni el navegador ni un intermediario guardan copia.
        $respuesta = $this->file($ruta, disposition: ResponseHeaderBag::DISPOSITION_ATTACHMENT);
        $respuesta->setPrivate();
        $respuesta->headers->addCacheControlDirective('no-store');

        return $respuesta;
    }
}
