<?php
/**
 * Tests de LinearRegression: la proyección lineal que usa GoalService
 * para decir "a este ritmo llegas el...". Pura, sin base de datos.
 */

declare(strict_types=1);

require_once __DIR__ . '/../bootstrap.php';

final class LinearRegressionTest extends TestCase
{
    public function testMejoraConstanteProyectaLaFechaCorrecta(): void
    {
        // Sube 0.5 kg/día, constante: en 20 días más llegará a +10.
        $points = [[0, 80.0], [5, 82.5], [10, 85.0], [15, 87.5]];

        $fit = LinearRegression::fit($points);

        $this->assertNotNull($fit);
        $this->assertEquals(0.5, $fit['slope'], 0.001);

        $days = LinearRegression::daysToReach($fit, 15, 90.0, true);

        $this->assertNotNull($days);
        $this->assertEquals(5.0, $days, 0.01);
    }

    public function testEstancadoNoProyectaNingunaFecha(): void
    {
        // El mismo valor una y otra vez: pendiente exactamente 0.
        $points = [[0, 80.0], [7, 80.0], [14, 80.0], [21, 80.0]];

        $fit = LinearRegression::fit($points);

        $this->assertNotNull($fit);

        $days = LinearRegression::daysToReach($fit, 21, 75.0, false);

        $this->assertNull($days, 'Estancado en torno a 80 no debería proyectar una fecha para llegar a 75.');
    }

    public function testRetrocesoNoProyectaFechaCuandoHaceFaltaSubir(): void
    {
        // El peso BAJA (slope negativo) pero la meta necesita SUBIR: nunca se llega.
        $points = [[0, 100.0], [7, 98.0], [14, 96.0], [21, 94.0]];

        $fit = LinearRegression::fit($points);

        $this->assertNotNull($fit);
        $this->assertLessThan(0.0, $fit['slope']);

        $days = LinearRegression::daysToReach($fit, 21, 110.0, true);

        $this->assertNull($days, 'Si el 1RM está bajando, no se puede proyectar cuándo se llegará a un objetivo más alto.');
    }

    public function testRetrocesoSiProyectaFechaCuandoHaceFaltaBajar(): void
    {
        // Bajando de peso, con un objetivo de peso más bajo: sí hay proyección.
        $points = [[0, 100.0], [7, 98.0], [14, 96.0], [21, 94.0]];

        $fit = LinearRegression::fit($points);
        $days = LinearRegression::daysToReach($fit, 21, 90.0, false);

        $this->assertNotNull($days);
        $this->assertEquals(14.0, $days, 0.01);
    }

    public function testPocosDatosNoPermiteAjustarNada(): void
    {
        $this->assertNull(LinearRegression::fit([]));
        $this->assertNull(LinearRegression::fit([[0, 80.0]]));
    }

    public function testTodosLosPuntosEnElMismoDiaNoSePuedenAjustar(): void
    {
        // Misma x para todos los puntos: no hay manera de trazar una recta.
        $fit = LinearRegression::fit([[5, 80.0], [5, 82.0], [5, 79.0]]);

        $this->assertNull($fit);
    }

    public function testDaysToReachNoDevuelveNegativoSiYaSeHaSuperado(): void
    {
        $points = [[0, 80.0], [10, 90.0]];
        $fit = LinearRegression::fit($points);

        // El objetivo (85) ya se superó antes del último punto (x=10, y=90).
        $days = LinearRegression::daysToReach($fit, 10, 85.0, true);

        $this->assertNotNull($days);
        $this->assertEquals(0.0, $days, 0.01);
    }
}
