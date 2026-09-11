<?php
/**
 * Estimación de la fase del ciclo menstrual.
 *
 * Todo son fechas relativas a hoy para que los tests no caduquen.
 */

declare(strict_types=1);

require_once __DIR__ . '/../bootstrap.php';

final class CycleServiceTest extends TestCase
{
    /** Una fecha a N días de hoy hacia atrás. */
    private function haceDias(int $dias): string
    {
        return date('Y-m-d', strtotime("-{$dias} day"));
    }

    /** Una regla anotada que empezó hace N días. */
    private function regla(int $dias, ?int $duro = null): array
    {
        return [
            'period_start' => $this->haceDias($dias),
            'period_end'   => $duro === null ? null : $this->haceDias($dias - ($duro - 1)),
        ];
    }

    public function testSinReglasAnotadasNoHayEstimacion(): void
    {
        $this->assertNull(CycleService::estimate(today(), []));
    }

    public function testUnaReglaFuturaNoCuenta(): void
    {
        $futura = [['period_start' => date('Y-m-d', strtotime('+3 day')), 'period_end' => null]];

        $this->assertNull(CycleService::estimate(today(), $futura));
    }

    public function testDuracionMediaDelCiclo(): void
    {
        // Tres ciclos de 28, 30 y 26 días: media 28.
        $starts = [
            $this->haceDias(2),
            $this->haceDias(30),
            $this->haceDias(60),
            $this->haceDias(86),
        ];

        $this->assertSame(28, CycleService::averageCycleLength($starts));
    }

    public function testSinCiclosSuficientesSeAsumenVeintiochoDias(): void
    {
        $this->assertSame(28, CycleService::averageCycleLength([$this->haceDias(3)]));
        $this->assertSame(28, CycleService::averageCycleLength([]));
    }

    public function testLosIntervalosImposiblesSeDescartan(): void
    {
        // Un despiste al anotar (dos días de diferencia) no debe torcer la media.
        $starts = [$this->haceDias(1), $this->haceDias(3), $this->haceDias(31)];

        $this->assertSame(28, CycleService::averageCycleLength($starts));
    }

    public function testFaseMenstrualLosPrimerosDias(): void
    {
        $resultado = CycleService::estimate(today(), [$this->regla(1)]);

        $this->assertSame('menstrual', $resultado['phase']);
        $this->assertSame(2, $resultado['day']);
        $this->assertSame('Fase menstrual', $resultado['label']);
    }

    public function testFaseFolicularDespuesDeLaRegla(): void
    {
        $resultado = CycleService::estimate(today(), [$this->regla(8, 5)]);

        $this->assertSame('follicular', $resultado['phase']);
        $this->assertSame(9, $resultado['day']);
    }

    public function testFaseOvulatoriaHaciaLaMitad(): void
    {
        // Ciclo de 28: ovulación el día 14, ventana 12-16. Día 14.
        $resultado = CycleService::estimate(today(), [$this->regla(13, 5)]);

        $this->assertSame('ovulatory', $resultado['phase']);
        $this->assertSame(14, $resultado['day']);
    }

    public function testFaseLuteaDespuesDeOvular(): void
    {
        $resultado = CycleService::estimate(today(), [$this->regla(21, 5)]);

        $this->assertSame('luteal', $resultado['phase']);
        $this->assertSame(22, $resultado['day']);
        // El texto explica lo del agua sin dramatizar.
        $this->assertContains('retención de agua', $resultado['note']);
        $this->assertContains('no es grasa', $resultado['note']);
    }

    public function testLaDuracionRealDeLaReglaMueveElLimite(): void
    {
        // El día 7 con una regla de 8 días sigue siendo fase menstrual...
        $larga = CycleService::estimate(today(), [$this->regla(6, 8)]);
        $this->assertSame('menstrual', $larga['phase']);

        // ...y con una de 3 días, ya es folicular.
        $corta = CycleService::estimate(today(), [$this->regla(6, 3)]);
        $this->assertSame('follicular', $corta['phase']);
    }

    public function testCicloLargoRetrasaLaOvulacion(): void
    {
        // Ciclos de 35 días: se ovula sobre el día 21, no el 14.
        $periodos = [
            ['period_start' => $this->haceDias(20), 'period_end' => $this->haceDias(16)],
            ['period_start' => $this->haceDias(55), 'period_end' => null],
            ['period_start' => $this->haceDias(90), 'period_end' => null],
        ];

        $resultado = CycleService::estimate(today(), $periodos);

        $this->assertSame(35, $resultado['cycle_length']);
        $this->assertSame(21, $resultado['day']);
        $this->assertSame('ovulatory', $resultado['phase']);
    }

    public function testSiHaceDemasiadoNoSeAdivina(): void
    {
        $resultado = CycleService::estimate(today(), [$this->regla(70, 5)]);

        $this->assertNull($resultado['phase']);
        $this->assertSame('Sin estimación', $resultado['label']);
        $this->assertContains('anota la siguiente', mb_strtolower($resultado['note']));
    }

    public function testElAvisoDePesoSoloSeMatizaEnFaseLutea(): void
    {
        $lutea     = CycleService::estimate(today(), [$this->regla(21, 5)]);
        $folicular = CycleService::estimate(today(), [$this->regla(8, 5)]);

        $this->assertTrue(CycleService::affectsWeightTrend($lutea));
        $this->assertFalse(CycleService::affectsWeightTrend($folicular));
        $this->assertFalse(CycleService::affectsWeightTrend(null));
        $this->assertContains('retención de agua', CycleService::weightTrendNote());
    }

    public function testLaSiguienteReglaSeEstimaConLaDuracionMedia(): void
    {
        $resultado = CycleService::estimate(today(), [$this->regla(10, 5)]);

        // 28 días desde que empezó: dentro de 18.
        $this->assertSame(date('Y-m-d', strtotime('+18 day')), $resultado['next_period']);
    }
}
