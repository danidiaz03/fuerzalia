<?php
declare(strict_types=1);

require_once __DIR__ . '/../bootstrap.php';

/**
 * Porciones reales: el usuario apunta «2 rebanadas» y por dentro se
 * guardan gramos, que es como están los valores nutricionales.
 */
final class FoodPortionTest extends TestCase
{
    public function testUnaPorcionSonSusGramos(): void
    {
        $this->assertEquals(60.0, FoodPortion::toGrams(60.0, 1.0));
    }

    public function testMediaPorcionYDosPorciones(): void
    {
        $this->assertEquals(30.0, FoodPortion::toGrams(60.0, 0.5));
        $this->assertEquals(120.0, FoodPortion::toGrams(60.0, 2.0));
    }

    public function testLosDecimalesSeRedondeanADos(): void
    {
        // 33,333 g x 3 = 99,999 -> 100 (dos decimales es lo que admite la columna).
        $this->assertEquals(100.0, FoodPortion::toGrams(33.333, 3.0));
    }

    public function testNuncaSeSaleDelRangoQueAdmiteElDiario(): void
    {
        // El máximo de una entrada del diario son 20 000 g.
        $this->assertEquals(20000.0, FoodPortion::toGrams(2000.0, 100.0));
        // Y el mínimo, 0,1 g: una porción de cero gramos no existe.
        $this->assertEquals(0.1, FoodPortion::toGrams(0.0, 1.0));
        // Un multiplicador negativo se trata como el mínimo (0,01), nunca
        // como gramos en negativo.
        $this->assertEquals(0.6, FoodPortion::toGrams(60.0, -5.0));
    }

    public function testElCaminoDeVueltaDaLasPorcionesDeUnosGramos(): void
    {
        $this->assertEquals(2.0, FoodPortion::toUnits(30.0, 60.0));
        $this->assertEquals(0.5, FoodPortion::toUnits(60.0, 30.0));
        // Sin gramos por porción no se puede dividir: mejor cero que un error.
        $this->assertEquals(0.0, FoodPortion::toUnits(0.0, 60.0));
    }

    public function testElTextoDeUnaPorcionNoDiceUnoPor(): void
    {
        $this->assertSame('1 huevo M', FoodPortion::describe('1 huevo M', 1.0));
        $this->assertSame('2 × 1 rebanada', FoodPortion::describe('1 rebanada', 2.0));
        $this->assertSame('0,5 × 1 vaso', FoodPortion::describe('1 vaso', 0.5));
    }

    public function testLosMultiplicadoresRapidosSonMedioUnoYDos(): void
    {
        $this->assertSame([0.5, 1.0, 2.0], FoodPortion::MULTIPLIERS);
    }
}
