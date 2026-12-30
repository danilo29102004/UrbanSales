<?php

namespace App\DTO;

use Symfony\Component\Validator\Constraints as Assert;

/**
 * Lo que envía la página de pago. No incluye ni el usuario ni los artículos ni el precio a cobrar:
 * eso sale de la sesión y de la base de datos. «totalVisto» solo sirve para comparar.
 */
final readonly class DatosCompra
{
    public const METODOS = ['tarjeta' => 'Tarjeta (simulado)', 'transferencia' => 'Transferencia (simulado)'];

    public function __construct(
        #[Assert\NotBlank(message: 'Escribe el nombre de quien recibe el pedido.', normalizer: 'trim')]
        #[Assert\Length(max: 80)]
        public string $nombre = '',

        #[Assert\NotBlank(message: 'Escribe la dirección.', normalizer: 'trim')]
        #[Assert\Length(max: 90)]
        public string $direccion = '',

        #[Assert\NotBlank(message: 'Escribe la ciudad.', normalizer: 'trim')]
        #[Assert\Length(max: 30)]
        public string $ciudad = '',

        #[Assert\NotBlank(message: 'Escribe la provincia.', normalizer: 'trim')]
        #[Assert\Length(max: 25)]
        public string $provincia = '',

        #[Assert\NotBlank(message: 'Escribe el código postal.')]
        #[Assert\Regex('/^(0[1-9]|[1-4]\d|5[0-2])\d{3}$/', message: 'El código postal no es válido.')]
        public string $codigoPostal = '',

        #[Assert\NotBlank(message: 'Escribe un teléfono.')]
        #[Assert\Regex('/^\+?[\d ]{9,16}$/', message: 'El teléfono no es válido.')]
        public string $telefono = '',

        #[Assert\Choice(callback: 'metodos', message: 'Elige una forma de pago.')]
        public string $metodoPago = '',

        #[Assert\Regex('/^\d+\.\d{2}$/', message: 'Recarga la página para ver el total.')]
        public string $totalVisto = '',
    ) {
    }

    public static function metodos(): array
    {
        return array_keys(self::METODOS);
    }

    public function direccionCompleta(): string
    {
        return \sprintf('%s · %s, %s %s (%s) · Tel. %s', ...array_map(
            trim(...),
            [$this->nombre, $this->direccion, $this->codigoPostal, $this->ciudad, $this->provincia, $this->telefono],
        ));
    }
}
