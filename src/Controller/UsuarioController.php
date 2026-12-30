<?php

namespace App\Controller;

use App\DTO\RegistroDTO;
use App\Entity\Usuario;
use App\Exception\ReglaIncumplida;
use App\Service\UsuarioService;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\CurrentUser;
use Symfony\Component\Security\Http\Attribute\IsGranted;
use Symfony\Component\Validator\Validator\ValidatorInterface;

#[Route('/mi-perfil')]
#[IsGranted('ROLE_USER')]
class UsuarioController extends AbstractController
{
    #[Route('', name: 'app_mi_perfil', methods: ['GET'])]
    public function miPerfil(#[CurrentUser] Usuario $usuario): Response
    {
        return $this->render('usuario/perfil.html.twig', ['usuario' => $usuario, 'vendedor' => $usuario->getVendedor()]);
    }

    #[Route('/editar', name: 'app_mi_perfil_editar', methods: ['GET'])]
    public function miPerfilEditar(#[CurrentUser] Usuario $usuario): Response
    {
        return $this->render('usuario/editar_perfil.html.twig', ['usuario' => $usuario]);
    }

    #[Route('/actualizar', name: 'app_mi_perfil_actualizar', methods: ['POST'], format: 'json')]
    public function actualizarPerfil(Request $request, #[CurrentUser] Usuario $usuario, UsuarioService $usuarios, ValidatorInterface $validator): JsonResponse
    {
        $f = $request->request;
        $datos = new RegistroDTO(); // mismas reglas que en el registro
        $datos->nombre = trim($f->getString('nombre'));
        $datos->email = trim($f->getString('email'));
        $datos->password = $f->getString('password_nueva');

        foreach ($validator->validate($datos) as $fallo) {
            if ($fallo->getPropertyPath() !== 'password' || $datos->password !== '') { // la contraseña nueva es opcional
                throw new ReglaIncumplida((string) $fallo->getMessage());
            }
        }
        $usuarios->actualizarPerfil($usuario, $datos->nombre, $datos->email, $f->getString('password_actual'), $datos->password);

        return $this->json(['mensaje' => 'Perfil actualizado.']);
    }
}
