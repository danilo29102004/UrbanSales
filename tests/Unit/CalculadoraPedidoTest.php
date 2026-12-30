<?php

namespace App\Tests\Unit;

use App\Service\CalculadoraPedido;
use App\Service\VendedorService;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class CalculadoraPedidoTest extends TestCase
{
    #[DataProvider('casos')]
    public function testCalcula(array $lineas, array $esperado): void
    {
        self::assertSame($esperado, array_values((new CalculadoraPedido())->calcular($lineas)));
    }

    public static function casos(): iterable
    {
        yield 'vacío' => [[], ['0.00', '0.00', '0.00', '0.00']];
        yield 'justo 100 € paga envío' => [[['50.00', 2]], ['100.00', '4.00', '15.00', '119.00']];
        yield 'más de 100 € no paga envío' => [[['100.01', 1]], ['100.01', '4.00', '0.00', '104.01']];
        yield 'céntimos exactos (0,1 + 0,2)' => [[['0.10', 1], ['0.2', 1]], ['0.30', '0.01', '15.00', '15.31']];
        yield 'importe grande' => [[['79578', 3]], ['238734.00', '9549.36', '0.00', '248283.36']];
    }

    #[DataProvider('dnis')]
    public function testDni(string $texto, ?string $esperado): void
    {
        self::assertSame($esperado, VendedorService::normalizarDni($texto));
    }

    public static function dnis(): iterable
    {
        yield ['12345678-z', '12345678Z'];
        yield ['12345678A', null];
        yield ['X1234567L', 'X1234567L'];
        yield ['12345678', null];
        yield ['', null];
    }
}
