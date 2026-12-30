<?php

namespace App\Exception;

/**
 * Error previsto que SÍ se puede enseñar al usuario («Solo quedan 2 unidades»).
 * Cualquier otra excepción es un fallo nuestro: va al registro y el usuario ve un mensaje genérico.
 */
class ReglaIncumplida extends \DomainException
{
    public function __construct(string $mensaje, public readonly int $estadoHttp = 422)
    {
        parent::__construct($mensaje);
    }
}
