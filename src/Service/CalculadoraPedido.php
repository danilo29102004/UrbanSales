<?php

namespace App\Service;

/**
 * Único sitio donde se calcula cuánto cuesta un pedido. Lo usan el carrito, el pago y el pedido guardado,
 * así que los tres enseñan siempre el mismo importe (antes cada página tenía su propia cuenta).
 *
 * Se trabaja en céntimos enteros: con float, 0.1 + 0.2 no es exactamente 0.3.
 */
final class CalculadoraPedido
{
    // Tarifas que ya enseñaba la página del carrito.
    private const GESTION_POR_CIENTO = 4;
    private const ENVIO = 15_00;
    private const ENVIO_GRATIS_DESDE = 100_00;

    /**
     * @param iterable<array{0: string, 1: int}> $lineas precio unitario («149.90») y cantidad
     *
     * @return array{subtotal: string, gestion: string, envio: string, total: string}
     */
    public function calcular(iterable $lineas): array
    {
        $subtotal = 0;
        foreach ($lineas as [$precio, $cantidad]) {
            $subtotal += self::aCentimos($precio) * $cantidad;
        }

        $gestion = intdiv($subtotal * self::GESTION_POR_CIENTO + 50, 100); // +50: redondeo al céntimo más cercano
        $envio = $subtotal === 0 || $subtotal > self::ENVIO_GRATIS_DESDE ? 0 : self::ENVIO;

        return [
            'subtotal' => self::aTexto($subtotal),
            'gestion' => self::aTexto($gestion),
            'envio' => self::aTexto($envio),
            'total' => self::aTexto($subtotal + $gestion + $envio),
        ];
    }

    private static function aCentimos(string $importe): int
    {
        [$euros, $decimales] = explode('.', $importe) + [1 => ''];

        return (int) $euros * 100 + (int) str_pad(substr($decimales, 0, 2), 2, '0');
    }

    private static function aTexto(int $centimos): string
    {
        return \sprintf('%d.%02d', intdiv($centimos, 100), $centimos % 100);
    }
}
