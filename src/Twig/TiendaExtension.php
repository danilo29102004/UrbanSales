<?php

namespace App\Twig;

use Twig\Attribute\AsTwigFilter;

final class TiendaExtension
{
    /**
     * {{ zapatilla.precio|euros }} → 149,90 €
     */
    #[AsTwigFilter('euros')]
    public function euros(string $importe): string
    {
        return number_format((float) $importe, 2, ',', '.').' €';
    }
}
