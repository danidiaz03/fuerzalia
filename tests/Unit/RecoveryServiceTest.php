<?php
/**
 * Nota de recuperación.
 *
 * Se prueba evaluate(), que es el cálculo puro: se le pasan la fila de
 * sueño y la carga de ayer ya leídas, sin tocar la base de datos.
 */

declare(strict_types=1);

require_once __DIR__ . '/../bootstrap.php';

final class RecoveryServiceTest extends TestCase
{
    /** Fila de sleep_logs como la devolvería la base de datos. */
    private function noche(float $horas, ?int $calidad = null): array
    {
        return [
            'asleep_min' => (int) round($horas * 60),
            'in_bed_min' => (int) round($horas * 60) + 20,
            'quality'    => $calidad,
        ];
    }

    public function testSinDatosNoSeInventaUnaNota(): void
    {
        $resultado = RecoveryService::evaluate(null, 0, 0);

        $this->assertFalse($resultado['has_data']);
        $this->assertSame(0, $resultado['score']);
        $this->assertSame('Sin datos', $resultado['label']);
        $this->assertFalse($resultado['lower_load']);
        $this->assertContains('Anota', $resultado['advice']);
    }

    public function testOchoHorasYBuenaSensacionEsRecuperacionBuena(): void
    {
        $resultado = RecoveryService::evaluate($this->noche(8.0, 5), 0, 0);

        $this->assertTrue($resultado['has_data']);
        $this->assertSame(100, $resultado['score']);
        $this->assertSame('Buena', $resultado['label']);
        $this->assertSame('success', $resultado['tone']);
        $this->assertFalse($resultado['lower_load']);
    }

    public function testCuatroHorasEsRecuperacionBaja(): void
    {
        $resultado = RecoveryService::evaluate($this->noche(4.0, 1), 0, 0);

        $this->assertSame(0, $resultado['score']);
        $this->assertSame('Baja', $resultado['label']);
        $this->assertTrue($resultado['lower_load']);
    }

    public function testCincoHorasDicenQueRepitasElPeso(): void
    {
        $resultado = RecoveryService::evaluate($this->noche(5.0, 3), 0, 0);

        // 5 h -> 25 puntos de sueño; sensación 3 -> 50. 0,6×25 + 0,4×50 = 35.
        $this->assertSame(35, $resultado['score']);
        $this->assertTrue($resultado['lower_load']);
        $this->assertContains('5,0 h', $resultado['advice']);
        $this->assertContains('repite el peso', $resultado['advice']);
    }

    public function testLasHorasPesanMasQueLaSensacion(): void
    {
        // Poco sueño pero sensación estupenda: sigue sin ser una nota alta.
        $conPocoSueno = RecoveryService::evaluate($this->noche(5.0, 5), 0, 0);
        // Buen sueño y sensación regular: mejor nota.
        $conBuenSueno = RecoveryService::evaluate($this->noche(8.0, 2), 0, 0);

        $this->assertGreaterThan((float) $conPocoSueno['score'], (float) $conBuenSueno['score']);
    }

    public function testSinSensacionSoloCuentanLasHoras(): void
    {
        $resultado = RecoveryService::evaluate($this->noche(6.0), 0, 0);

        // 6 h: justo la mitad del tramo 4-8 -> 50.
        $this->assertSame(50, $resultado['score']);
        $this->assertNull($resultado['quality']);
        $this->assertFalse($resultado['lower_load']);
    }

    public function testLaCargaDeAyerRestaPuntos(): void
    {
        $descansado = RecoveryService::evaluate($this->noche(8.0, 4), 0, 0);
        $machacado  = RecoveryService::evaluate($this->noche(8.0, 4), 30, 0);

        $this->assertSame(20, $descansado['score'] - $machacado['score']);
        $this->assertSame(30, $machacado['sets_yesterday']);
    }

    public function testElCardioLargoDeAyerTambienResta(): void
    {
        $sinCardio  = RecoveryService::evaluate($this->noche(8.0, 4), 0, 0);
        $conCardio  = RecoveryService::evaluate($this->noche(8.0, 4), 0, 120);

        $this->assertSame(10, $sinCardio['score'] - $conCardio['score']);
    }

    public function testElCastigoPorCargaTieneTecho(): void
    {
        $muchisimo = RecoveryService::evaluate($this->noche(8.0, 4), 200, 600);

        // Base: 0,6×100 + 0,4×75 = 90. Castigo máximo: 20 por las series
        // y 10 por el cardio, por mucho que se pasen los dos.
        $this->assertSame(60, $muchisimo['score']);
    }

    public function testLaNotaNuncaSeSaleDeCeroACien(): void
    {
        $minimo = RecoveryService::evaluate($this->noche(3.0, 1), 100, 500);
        $maximo = RecoveryService::evaluate($this->noche(12.0, 5), 0, 0);

        $this->assertSame(0, $minimo['score']);
        $this->assertSame(100, $maximo['score']);
    }

    public function testHorasNegativasOAbsurdasNoRompen(): void
    {
        $resultado = RecoveryService::evaluate($this->noche(8.0, 4), -5, -20);

        $this->assertSame(0, $resultado['sets_yesterday']);
        $this->assertSame(0, $resultado['cardio_minutes_yesterday']);
    }
}
