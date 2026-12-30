<?php

namespace App\Controller;

use App\Entity\Usuario;
use App\Service\VendedorService;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\File\UploadedFile;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\CurrentUser;
use Symfony\Component\Security\Http\Attribute\IsGranted;

/**
 * Lo que hace quien quiere vender. Aprobar y rechazar está en AdminVendedorController.
 */
#[Route('/vendedor')]
#[IsGranted('ROLE_USER')]
class VendedorController extends AbstractController
{
    #[Route('/solicitar', name: 'app_vendedor_solicitar_formulario', methods: ['GET'])]
    public function solicitarFormulario(#[CurrentUser] Usuario $usuario): Response
    {
        return $this->render('vendedor/solicitar.html.twig', ['vendedor' => $usuario->getVendedor()]);
    }

    #[Route('/solicitar', name: 'app_vendedor_solicitar', methods: ['POST'], format: 'json')]
    public function solicitar(Request $request, #[CurrentUser] Usuario $usuario, VendedorService $vendedores): JsonResponse
    {
        $documento = $request->files->get('documento');
        $vendedores->solicitarVendedor($usuario, $request->request->getString('dni'), $documento instanceof UploadedFile ? $documento : null);

        return $this->json(['mensaje' => 'Solicitud enviada. Podrás vender cuando un administrador la apruebe.'], 201);
    }

    #[Route('/panel', name: 'app_vendedor_panel', methods: ['GET'])]
    public function panel(#[CurrentUser] Usuario $usuario): Response
    {
        return $this->redirectToRoute($usuario->esVendedorAprobado() ? 'app_vendedor_zapatillas_listar' : 'app_vendedor_solicitar_formulario');
    }
}
