<?php

namespace App\Controller;

use App\Repository\CategoriaRepository;
use App\Repository\ZapatillaRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

class HomeController extends AbstractController
{
    #[Route('/', name: 'app_home', methods: ['GET'])]
    public function index(): Response
    {
        return $this->render('home/index.html.twig');
    }

    #[Route('/zapatillas', name: 'app_zapatillas_list', methods: ['GET'])]
    public function zapatillas(CategoriaRepository $categorias, ZapatillaRepository $zapatillas): Response
    {
        return $this->render('zapatillas/index.html.twig', [
            'categorias' => $categorias->findBy([], ['nombre' => 'ASC']),
            'marcas' => $zapatillas->marcas(),
            'tallas' => $zapatillas->tallas(),
        ]);
    }

    #[Route('/carrito', name: 'app_carrito', methods: ['GET'])]
    public function carrito(): Response
    {
        return $this->render('carrito/index.html.twig');
    }

    #[Route('/checkout', name: 'app_checkout', methods: ['GET'])]
    #[IsGranted('ROLE_USER')]
    public function checkout(): Response
    {
        return $this->render('checkout/index.html.twig');
    }

    // Direcciones antiguas que siguen enlazadas.
    #[Route('/dashboard', name: 'app_dashboard', methods: ['GET'])]
    #[Route('/perfil', name: 'app_perfil', methods: ['GET'])]
    public function alPerfil(): Response
    {
        return $this->redirectToRoute('app_mi_perfil');
    }
}
