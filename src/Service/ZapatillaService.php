<?php

namespace App\Service;

use App\DTO\DatosZapatilla;
use App\DTO\FiltroCatalogo;
use App\Entity\Categoria;
use App\Entity\DetallePedido;
use App\Entity\Usuario;
use App\Entity\Zapatilla;
use App\Entity\ZapatillaImagen;
use App\Exception\ReglaIncumplida;
use App\Repository\DetallePedidoRepository;
use App\Repository\ZapatillaRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\HttpFoundation\File\UploadedFile;

class ZapatillaService
{
    public function __construct(
        private EntityManagerInterface $entityManager,
        private ZapatillaRepository $zapatillaRepository,
        private DetallePedidoRepository $detalleRepository,
        private ZapatillaUploadService $uploadService,
    ) {
    }

    public function obtenerPorId(int $id): ?Zapatilla
    {
        return $this->zapatillaRepository->find($id);
    }

    /**
     * Página del catálogo lista para enviar como JSON.
     */
    public function listar(FiltroCatalogo $filtro): array
    {
        [$zapatillas, $total] = $this->zapatillaRepository->buscar($filtro);
        $totalPaginas = (int) ceil($total / $filtro->limite);

        return [
            'zapatillas' => array_map($this->aArray(...), $zapatillas),
            'paginacion' => [
                'pagina_actual' => $filtro->pagina,
                'total_paginas' => $totalPaginas,
                'total_items' => $total,
                'items_por_pagina' => $filtro->limite,
                'tiene_siguiente' => $filtro->pagina < $totalPaginas,
                'tiene_anterior' => $filtro->pagina > 1,
            ],
        ];
    }

    /**
     * Lo que se enseña de una zapatilla en la web. Del vendedor solo sale el nombre, nunca su correo ni su DNI.
     */
    public function aArray(Zapatilla $zapatilla): array
    {
        return [
            'id' => $zapatilla->getId(),
            'modelo' => $zapatilla->getModelo(),
            'marca' => $zapatilla->getMarca(),
            'talla' => $zapatilla->getTalla(),
            'precio' => (float) $zapatilla->getPrecio(),
            'stock' => $zapatilla->getStock(),
            'categoria' => $zapatilla->getCategoria()?->getNombre(),
            'vendedor' => $zapatilla->getVendedor()?->getNombre(),
            'vendedor_id' => $zapatilla->getVendedor()?->getId(),
            'imagen' => $zapatilla->getImagen(),
        ];
    }

    /**
     * @return list<string>
     */
    public function rutasDeImagenes(Zapatilla $zapatilla): array
    {
        $rutas = $zapatilla->getImagenes()->map(static fn (ZapatillaImagen $i) => $i->getRuta())->getValues();

        // Las zapatillas antiguas solo tienen la columna «imagen».
        return $rutas ?: array_values(array_filter([$zapatilla->getImagen()]));
    }

    public function crear(DatosZapatilla $datos, Categoria $categoria, Usuario $vendedor, UploadedFile $imagen): Zapatilla
    {
        $zapatilla = (new Zapatilla())->setVendedor($vendedor);
        $this->copiarDatos($datos, $categoria, $zapatilla);
        // La imagen se valida y se guarda antes que la zapatilla: si no vale, no queda una zapatilla a medias.
        $this->anadirImagen($zapatilla, $imagen);

        $this->entityManager->persist($zapatilla);
        $this->entityManager->flush();

        return $zapatilla;
    }

    public function actualizar(Zapatilla $zapatilla, DatosZapatilla $datos, Categoria $categoria, ?UploadedFile $imagen): void
    {
        $anterior = null;
        if ($imagen) {
            $ruta = $this->uploadService->uploadImage($imagen);
            $anterior = $zapatilla->getImagen();
            $zapatilla->setImagen($ruta);
            // La ficha enseña la galería, así que la foto principal también se cambia allí.
            if ($principal = $zapatilla->getImagenes()->first()) {
                $anterior = $principal->getRuta();
                $principal->setRuta($ruta);
            }
        }
        $this->copiarDatos($datos, $categoria, $zapatilla);
        $this->entityManager->flush();

        // El archivo viejo se borra al final: si guardar falla, no perdemos la foto.
        if ($anterior) {
            $this->uploadService->deleteImage($anterior);
        }
    }

    public function anadirImagen(Zapatilla $zapatilla, UploadedFile $archivo): string
    {
        $ruta = $this->uploadService->uploadImage($archivo);
        $orden = \count($zapatilla->getImagenes());

        $zapatilla->addImagen((new ZapatillaImagen())->setRuta($ruta)->setOrden($orden));
        if ($orden === 0) {
            $zapatilla->setImagen($ruta);
        }

        return $ruta;
    }

    public function eliminar(Zapatilla $zapatilla): void
    {
        $lineas = $this->detalleRepository->findBy(['zapatilla' => $zapatilla]);

        // Borrar una zapatilla vendida rompería el historial del comprador.
        if (array_any($lineas, static fn (DetallePedido $l): bool => $l->getPedido() !== null)) {
            throw new ReglaIncumplida('Esta zapatilla ya tiene pedidos y no se puede eliminar. Ponle stock 0 para dejar de venderla.', 409);
        }

        $rutas = array_unique([...$this->rutasDeImagenes($zapatilla), ...array_filter([$zapatilla->getImagen()])]);
        foreach ($lineas as $linea) {
            $this->entityManager->remove($linea); // estaba en el carrito de alguien
        }
        $this->entityManager->remove($zapatilla);
        $this->entityManager->flush();

        array_walk($rutas, $this->uploadService->deleteImage(...));
    }

    private function copiarDatos(DatosZapatilla $datos, Categoria $categoria, Zapatilla $zapatilla): void
    {
        $zapatilla
            ->setModelo($datos->modelo)
            ->setMarca($datos->marca)
            ->setTalla($datos->talla)
            ->setPrecio($datos->precio)
            ->setStock((int) $datos->stock)
            ->setCategoria($categoria);
    }
}
