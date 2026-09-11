<?php
/**
 * Estimación de calorías del cardio por MET.
 *
 * Los números esperados se calculan a mano con la fórmula
 * kcal = MET × 3,5 × peso / 200 × minutos, para que el test falle si
 * alguien toca la tabla de MET sin darse cuenta.
 */

declare(strict_types=1);

require_once __DIR__ . '/../bootstrap.php';

final class MetCalculatorTest extends TestCase
{
    public function testVelocidadYRitmo(): void
    {
        // 10 km en 50 minutos = 12 km/h y 5:00 el kilómetro.
        $this->assertEquals(12.0, MetCalculator::speedKmh(3000, 10000));
        $this->assertEquals(5.0, MetCalculator::pacePerKm(3000, 10000));
        $this->assertSame('5:00 min/km', MetCalculator::paceLabel(3000, 10000));

        // 5,4 km en 32 minutos: 5:56 por kilómetro (355,5 s/km).
        $this->assertSame('5:56 min/km', MetCalculator::paceLabel(1920, 5400));
    }

    public function testSinDistanciaNoHayRitmo(): void
    {
        $this->assertNull(MetCalculator::speedKmh(1800, null));
        $this->assertNull(MetCalculator::pacePerKm(1800, null));
        $this->assertNull(MetCalculator::paceLabel(1800, 0));
    }

    public function testMetPorTramoDeVelocidad(): void
    {
        // Correr: 10 km/h cae en el tramo 9,7-11,3 -> 11 MET.
        $this->assertEquals(11.0, MetCalculator::met('run', 10.0));
        // Trotando a 7 km/h, 8 MET.
        $this->assertEquals(8.0, MetCalculator::met('run', 7.0));
        // A tope, 16 km/h: 14,5 MET.
        $this->assertEquals(14.5, MetCalculator::met('run', 16.0));

        // Bici tranquila y bici rápida.
        $this->assertEquals(4.0, MetCalculator::met('bike', 14.0));
        $this->assertEquals(12.0, MetCalculator::met('bike', 30.0));

        // Pasear frente a andar rápido.
        $this->assertEquals(2.8, MetCalculator::met('walk', 3.0));
        $this->assertEquals(5.0, MetCalculator::met('walk', 6.0));
    }

    public function testMetPorDefectoSinVelocidad(): void
    {
        $this->assertEquals(9.8, MetCalculator::met('run'));
        $this->assertEquals(8.0, MetCalculator::met('hiit'));
        $this->assertEquals(5.0, MetCalculator::met('other'));

        // Un tipo que no existe se trata como «otra».
        $this->assertEquals(5.0, MetCalculator::met('parapente'));
    }

    public function testCaloriasDeUnaCarrera(): void
    {
        // 30 min a 10 km/h (5 km) con 80 kg:
        // 11 MET × 3,5 × 80 / 200 × 30 = 462 kcal.
        $this->assertSame(462, MetCalculator::kcal('run', 1800, 5000, 80.0));
    }

    public function testCaloriasSinDistanciaUsanElMetMedio(): void
    {
        // 60 min de HIIT con 70 kg: 8 × 3,5 × 70 / 200 × 60 = 588 kcal.
        $this->assertSame(588, MetCalculator::kcal('hiit', 3600, null, 70.0));
    }

    public function testPesoAusenteOAbsurdoUsaSetentaKilos(): void
    {
        $esperado = MetCalculator::kcal('walk', 3600, null, 70.0);

        $this->assertSame($esperado, MetCalculator::kcal('walk', 3600, null, null));
        $this->assertSame($esperado, MetCalculator::kcal('walk', 3600, null, 5.0));
        $this->assertSame($esperado, MetCalculator::kcal('walk', 3600, null, 900.0));
    }

    public function testDuracionCeroNoGastaNada(): void
    {
        $this->assertSame(0, MetCalculator::kcal('run', 0, 1000, 80.0));
    }

    public function testMasRapidoGastaMas(): void
    {
        $lento  = MetCalculator::kcal('run', 1800, 4000, 80.0); //  8 km/h
        $rapido = MetCalculator::kcal('run', 1800, 7000, 80.0); // 14 km/h

        $this->assertGreaterThan((float) $lento, (float) $rapido);
    }

    public function testExplicacionMencionaMetVelocidadYPeso(): void
    {
        $texto = MetCalculator::explain('run', 1800, 5000, 80.0);

        $this->assertContains('MET', $texto);
        $this->assertContains('km/h', $texto);
        $this->assertContains('80 kg', $texto);
    }

    public function testTiposConocidos(): void
    {
        $this->assertTrue(MetCalculator::isKind('run'));
        $this->assertFalse(MetCalculator::isKind('correr'));
        $this->assertSame('Correr', MetCalculator::label('run'));
        $this->assertSame('Actividad', MetCalculator::label('loquesea'));
    }
}
