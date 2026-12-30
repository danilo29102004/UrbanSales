<?php

namespace App\Controller;

use App\DTO\DatosZapatilla;
use App\Entity\Categoria;
use App\Entity\Usuario;
use App\Entity\Zapatilla;
use App\Exception\ReglaIncumplida;
use App\Repository\CategoriaRepository;
use App\Repository\ZapatillaRepository;
use App\Security\Voter\ZapatillaVoter;
use App\Service\ZapatillaService;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\File\UploadedFile;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Routing\Requirement\Requirement;
use Symfony\Component\Security\Http\Attribute\CurrentUser;
use Symfony\Component\Security\Http\Attribute\IsGranted;
use Symfony\Component\Validator\Validator\ValidatorInterface;

/**
 * Todo exige ser vendedor aprobado; lo que toca una zapatilla concreta exige además que sea suya (ver ZapatillaVoter).
 */
#[Route('/vendedor/zapatillas')]
#[IsGranted('ROLE_USER')]
class ZapatillaVendedorController extends AbstractController
{
    public function __construct(
        private ZapatillaService $zapatillaService,
        private CategoriaRepository $categorias,
        private ValidatorInterface $validator,
    ) {
    }

    #[Route('', name: 'app_vendedor_zapatillas_listar', methods: ['GET'])]
    #[IsGranted(ZapatillaVoter::VENDER)]
    public function listar(#[CurrentUser] Usuario $usuario, ZapatillaRepository $zapatillas): Response
    {
        return $this->render('vendedor/zapatillas/lista.html.twig', [
            'zapatillas' => $zapatillas->findBy(['vendedor' => $usuario], ['id' => 'DESC']),
        ]);
    }

    #[Route('/crear', name: 'app_vendedor_zapatillas_crear', methods: ['GET', 'POST'])]
    #[IsGranted(ZapatillaVoter::VENDER)]
    public function crear(Request $request, #[CurrentUser] Usuario $usuario): Response
    {
        $datos = null;
        if ($request->isMethod('POST')) {
            $datos = DatosZapatilla::desdePeticion($request);
            try {
                $categoria = $this->validar($datos);
                $imagen = $request->files->all('imagenes')[0] ?? null;
                $zapatilla = $this->zapatillaService->crear($datos, $categoria, $usuario, $imagen instanceof UploadedFile ? $imagen : throw new ReglaIncumplida('Sube al menos una foto.'));
                $this->addFlash('success', 'Zapatilla publicada. Puedes añadir más fotos.');

                return $this->redirectToRoute('app_vendedor_zapatillas_agregar_imagenes', ['id' => $zapatilla->getId()]);
            } catch (ReglaIncumplida $e) {
                $this->addFlash('error', $e->getMessage());
            }
        }

        return $this->formulario('vendedor/zapatillas/crear.html.twig', ['datos' => $datos], $datos !== null);
    }

    #[Route('/{id}/editar', name: 'app_vendedor_zapatillas_editar', requirements: ['id' => Requirement::POSITIVE_INT], methods: ['GET', 'POST'])]
    #[IsGranted(ZapatillaVoter::EDITAR, 'zapatilla', statusCode: 404)]
    public function editar(Zapatilla $zapatilla, Request $request): Response
    {
        $enviado = $request->isMethod('POST');
        if ($enviado) {
            $datos = DatosZapatilla::desdePeticion($request);
            try {
                $imagen = $request->files->get('imagen');
                $this->zapatillaService->actualizar($zapatilla, $datos, $this->validar($datos), $imagen instanceof UploadedFile ? $imagen : null);
                $this->addFlash('success', 'Cambios guardados.');

                return $this->redirectToRoute('app_vendedor_zapatillas_listar');
            } catch (ReglaIncumplida $e) {
                $this->addFlash('error', $e->getMessage());
            }
        }

        return $this->formulario('vendedor/zapatillas/editar.html.twig', ['zapatilla' => $zapatilla], $enviado);
    }

    #[Route('/{id}/eliminar', name: 'app_vendedor_zapatillas_eliminar', requirements: ['id' => Requirement::POSITIVE_INT], methods: ['POST'])]
    #[IsGranted(ZapatillaVoter::EDITAR, 'zapatilla', statusCode: 404)]
    public function eliminar(Zapatilla $zapatilla): Response
    {
        try {
            $this->zapatillaService->eliminar($zapatilla);
            $this->addFlash('success', 'Zapatilla eliminada.');
        } catch (ReglaIncumplida $e) {
            $this->addFlash('error', $e->getMessage());
        }

        return $this->redirectToRoute('app_vendedor_zapatillas_listar');
    }

    #[Route('/{id}/agregar-imagenes', name: 'app_vendedor_zapatillas_agregar_imagenes', requirements: ['id' => Requirement::POSITIVE_INT], methods: ['GET'])]
    #[IsGranted(ZapatillaVoter::EDITAR, 'zapatilla', statusCode: 404)]
    public function agregarImagenesForm(Zapatilla $zapatilla): Response
    {
        return $this->render('vendedor/zapatillas/agregar_imagenes.html.twig', ['zapatilla' => $zapatilla]);
    }

    #[Route('/{id}/agregar-imagen', name: 'app_vendedor_zapatilla_agregar_imagen', requirements: ['id' => Requirement::POSITIVE_INT], methods: ['POST'], format: 'json')]
    #[IsGranted(ZapatillaVoter::EDITAR, 'zapatilla', statusCode: 404)]
    public function agregarImagen(Zapatilla $zapatilla, Request $request, EntityManagerInterface $em): JsonResponse
    {
        $archivo = $request->files->get('imagen');
        $ruta = $this->zapatillaService->anadirImagen($zapatilla, $archivo instanceof UploadedFile ? $archivo : throw new ReglaIncumplida('Falta la imagen.'));
        $em->flush();

        return $this->json(['ruta' => $ruta, 'totalImagenes' => \count($zapatilla->getImagenes())], 201);
    }

    /**
     * Comprueba los datos y devuelve la categoría elegida.
     */
    private function validar(DatosZapatilla $datos): Categoria
    {
        foreach ($this->validator->validate($datos) as $fallo) {
            throw new ReglaIncumplida((string) $fallo->getMessage());
        }

        return $this->categorias->find((int) $datos->categoriaId) ?? throw new ReglaIncumplida('Elige una categoría.');
    }

    private function formulario(string $plantilla, array $parametros, bool $conError): Response
    {
        // 422 cuando hay errores: Turbo solo repinta el formulario si la respuesta no es 200.
        return $this->render($plantilla, [...$parametros, 'categorias' => $this->categorias->findBy([], ['nombre' => 'ASC'])], new Response(status: $conError ? 422 : 200));
    }
}
