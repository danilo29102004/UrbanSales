<?php

namespace App\DTO;

use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Validator\Constraints as Assert;

/**
 * Datos del formulario de alta y edición de una zapatilla. Las reglas viven aquí y sirven para los dos.
 */
final readonly class DatosZapatilla
{
    public function __construct(
        #[Assert\NotBlank(message: 'Escribe el modelo.')]
        #[Assert\Length(max: 255)]
        public string $modelo,

        #[Assert\NotBlank(message: 'Escribe la marca.')]
        #[Assert\Length(max: 255)]
        public string $marca,

        #[Assert\NotBlank(message: 'Escribe la talla.')]
        #[Assert\Regex('/^\d{1,2}(\.[05])?$/', message: 'La talla no es válida (por ejemplo 9 o 9.5).')]
        public string $talla,

        // Hasta 2 decimales y como texto: pasar el dinero por float añade errores de redondeo.
        #[Assert\NotBlank(message: 'Escribe el precio.')]
        #[Assert\Regex('/^\d{1,8}(\.\d{1,2})?$/', message: 'El precio no es válido (por ejemplo 149.99).')]
        #[Assert\Positive(message: 'El precio tiene que ser mayor que 0.')]
        public string $precio,

        #[Assert\NotBlank(message: 'Escribe el stock (0 si no queda).')]
        #[Assert\Regex('/^\d{1,6}$/', message: 'El stock tiene que ser un número entero, 0 o más.')]
        public string $stock,

        #[Assert\NotBlank(message: 'Elige una categoría.')]
        #[Assert\Regex('/^\d{1,9}$/', message: 'Elige una categoría.')]
        public string $categoriaId,
    ) {
    }

    public static function desdePeticion(Request $peticion): self
    {
        $f = $peticion->request;

        return new self(
            trim($f->getString('modelo')),
            trim($f->getString('marca')),
            trim($f->getString('talla')),
            str_replace(',', '.', trim($f->getString('precio'))),
            trim($f->getString('stock')),
            trim($f->getString('categoria_id')),
        );
    }
}
