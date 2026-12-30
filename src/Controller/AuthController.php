<?php

namespace App\Controller;

use App\DTO\RegistroDTO;
use App\Exception\ReglaIncumplida;
use App\Service\UsuarioService;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Authentication\AuthenticationUtils;
use Symfony\Component\Validator\Validator\ValidatorInterface;

#[Route('/auth')]
class AuthController extends AbstractController
{
    // El POST de esta dirección lo atiende LoginAuthenticator antes de llegar aquí.
    #[Route('/login', name: 'app_auth_login', methods: ['GET', 'POST'])]
    public function login(AuthenticationUtils $authenticationUtils): Response
    {
        if ($this->getUser()) {
            return $this->redirectToRoute('app_mi_perfil');
        }

        return $this->render('auth/login.html.twig', [
            'error' => $authenticationUtils->getLastAuthenticationError(),
            'last_email' => $authenticationUtils->getLastUsername(),
        ]);
    }

    #[Route('/registro', name: 'app_auth_registro', methods: ['GET', 'POST'])]
    public function registro(Request $request, UsuarioService $usuarios, ValidatorInterface $validator): Response
    {
        if ($this->getUser()) {
            return $this->redirectToRoute('app_mi_perfil');
        }

        $datos = new RegistroDTO();
        $error = null;

        if ($request->isMethod('POST')) {
            $datos->nombre = trim($request->request->getString('nombre'));
            $datos->email = trim($request->request->getString('email'));
            $datos->password = $request->request->getString('password');

            $errores = $validator->validate($datos);
            if (!$request->request->getBoolean('terms') && $request->request->getString('terms') !== 'on') {
                $error = 'Tienes que aceptar las condiciones.';
            } elseif (\count($errores) > 0) {
                $error = implode(' ', array_map(static fn ($e): string => (string) $e->getMessage(), iterator_to_array($errores)));
            } else {
                try {
                    return $this->render('auth/registro_exito.html.twig', [
                        'usuario' => $usuarios->registrarUsuario($datos->nombre, $datos->email, $datos->password),
                    ]);
                } catch (ReglaIncumplida $e) {
                    $error = $e->getMessage();
                }
            }
        }

        return $this->render('auth/registro.html.twig', ['error' => $error, 'datos' => $datos], new Response(status: $error ? 422 : 200));
    }

    #[Route('/logout', name: 'app_auth_logout', methods: ['GET'])]
    public function logout(): never
    {
        throw new \LogicException('Lo intercepta el cortafuegos (security.yaml, logout).');
    }
}
