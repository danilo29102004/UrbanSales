<?php

namespace App\DTO;

use Symfony\Component\HttpFoundation\Request;

/**
 * Filtros del catálogo leídos de la URL y ya saneados.
 * Ejemplo: /api/zapatillas?q=dunk&marca[]=Nike&talla[]=10&precio_max=150&orden=precio_asc&pagina=2
 */
final readonly class FiltroCatalogo
{
    public const ORDENES = ['recientes', 'precio_asc', 'precio_desc', 'vendidas', 'ultimas'];

    /**
     * @param list<string> $marcas
     * @param list<string> $tallas
     * @param list<int>    $categorias
     */
    public function __construct(
        public string $texto = '',
        public array $marcas = [],
        public array $tallas = [],
        public array $categorias = [],
        public ?float $precioMin = null,
        public ?float $precioMax = null,
        public string $orden = 'recientes',
        public int $pagina = 1,
        public int $limite = 12,
    ) {
    }

    public static function desdePeticion(Request $peticion): self
    {
        $url = $peticion->query->all();

        // Acepta «marca=Nike» y «marca[]=Nike&marca[]=Puma»; descarta lo que no sea texto y pone un tope.
        $lista = static fn (string $clave): array => \array_slice(array_values(array_filter(
            (array) ($url[$clave] ?? []),
            static fn (mixed $v): bool => \is_string($v) && $v !== '',
        )), 0, 50);
        $texto = static fn (string $clave): string => \is_string($url[$clave] ?? null) ? trim($url[$clave]) : '';
        $numero = static fn (string $clave): ?float => is_numeric($texto($clave)) ? min(max(0.0, (float) $texto($clave)), 99_999_999.0) : null;
        $entero = static fn (string $clave, int $defecto, int $max): int => ctype_digit($texto($clave))
            ? min(max(1, (int) $texto($clave)), $max)
            : $defecto;

        return new self(
            texto: mb_substr($texto('q'), 0, 100),
            marcas: $lista('marca'),
            tallas: array_values(array_filter($lista('talla'), is_numeric(...))),
            categorias: array_map(intval(...), array_filter($lista('categoria_id'), static fn (string $v): bool => ctype_digit($v) && \strlen($v) < 10)),
            precioMin: $numero('precio_min'),
            precioMax: $numero('precio_max'),
            orden: \in_array($texto('orden'), self::ORDENES, true) ? $texto('orden') : 'recientes',
            pagina: $entero('pagina', 1, 100_000),
            limite: $entero('limit', 12, 100),
        );
    }
}
