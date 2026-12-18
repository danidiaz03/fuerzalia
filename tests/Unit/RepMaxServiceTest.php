<?php
/**
 * Tests de las mejores marcas por número de repeticiones («Mis máximos»).
 *
 * Solo el cálculo puro: fromSets(), hasAny(), repsLabel() y formatKg().
 */

declare(strict_types=1);

require_once __DIR__ . '/../bootstrap.php';

final class RepMaxServiceTest extends TestCase
{
    /** @return array<string, mixed> */
    private function set(float $weight, int $reps, ?string $date = null, bool $warmup = false): array
    {
        return ['weight_kg' => $weight, 'reps' => $reps, 'is_warmup' => $warmup ? 1 : 0, 'session_date' => $date];
    }

    public function testSinSeriesNoHayNingunaMarca(): void
    {
        $best = RepMaxService::fromSets([]);

        $this->assertSame(RepMaxService::REPS, array_keys($best));
        $this->assertFalse(RepMaxService::hasAny($best));
        foreach ($best as $mark) {
            $this->assertNull($mark);
        }
    }

    public function testUnaSerieDeMasRepeticionesCuentaParaMenos(): void
    {
        // 100 kg × 5: vale para 1, 3 y 5; no para 8, 10 ni 12.
        $best = RepMaxService::fromSets([$this->set(100.0, 5, '2026-11-02')]);

        $this->assertEquals(100.0, $best[1]['weight']);
        $this->assertEquals(100.0, $best[3]['weight']);
        $this->assertEquals(100.0, $best[5]['weight']);
        $this->assertSame(5, $best[3]['reps'], 'guarda con qué serie se consiguió');
        $this->assertSame('2026-11-02', $best[3]['date']);
        $this->assertNull($best[8]);
        $this->assertNull($best[10]);
        $this->assertNull($best[12]);
        $this->assertTrue(RepMaxService::hasAny($best));
    }

    public function testCadaColumnaSeQuedaConElPesoMasAlto(): void
    {
        $best = RepMaxService::fromSets([
            $this->set(120.0, 1),
            $this->set(105.0, 3),
            $this->set(95.0, 6),
            $this->set(80.0, 8),
            $this->set(70.0, 12),
            $this->set(60.0, 15),
        ]);

        $this->assertEquals(120.0, $best[1]['weight']);
        $this->assertEquals(105.0, $best[3]['weight']);
        $this->assertEquals(95.0, $best[5]['weight']);
        $this->assertEquals(80.0, $best[8]['weight']);
        $this->assertEquals(70.0, $best[10]['weight']);
        $this->assertEquals(70.0, $best[12]['weight']);
        $this->assertSame(12, $best[10]['reps']);
    }

    public function testUnaSerieMasPesadaConMasRepeticionesGanaEnTodasLasColumnas(): void
    {
        // Has mejorado: 90 × 10 supera al antiguo 85 × 3.
        $best = RepMaxService::fromSets([
            $this->set(85.0, 3),
            $this->set(90.0, 10),
        ]);

        $this->assertEquals(90.0, $best[1]['weight']);
        $this->assertEquals(90.0, $best[3]['weight']);
        $this->assertEquals(90.0, $best[10]['weight']);
        $this->assertNull($best[12]);
    }

    public function testNoCuentanCalentamientosNiPesoCeroNiSeriesVacias(): void
    {
        $best = RepMaxService::fromSets([
            $this->set(140.0, 5, null, true),
            $this->set(0.0, 12),
            $this->set(50.0, 0),
            $this->set(60.0, 4),
        ]);

        $this->assertEquals(60.0, $best[1]['weight']);
        $this->assertEquals(60.0, $best[3]['weight']);
        $this->assertNull($best[5]);
        $this->assertNull($best[12], 'las series a peso corporal no cuentan');
    }

    public function testEnUnEmpateSeQuedaLaPrimeraVez(): void
    {
        $best = RepMaxService::fromSets([
            $this->set(100.0, 5, '2026-10-01'),
            $this->set(100.0, 5, '2026-11-20'),
        ]);

        $this->assertSame('2026-10-01', $best[5]['date']);
    }

    public function testAceptaNumerosComoTextoComoLosDevuelveLaBase(): void
    {
        $best = RepMaxService::fromSets([
            ['weight_kg' => '82.50', 'reps' => '8', 'is_warmup' => '0', 'session_date' => '2026-12-01'],
        ]);

        $this->assertEquals(82.5, $best[8]['weight']);
        $this->assertSame(8, $best[8]['reps']);
    }

    public function testEtiquetasDeColumna(): void
    {
        $this->assertSame('1 vez', RepMaxService::repsLabel(1));
        $this->assertSame('12 veces', RepMaxService::repsLabel(12));
    }

    public function testFormatKgSinCerosDeSobra(): void
    {
        $this->assertSame('100 kg', RepMaxService::formatKg(100.0));
        $this->assertSame('102,5 kg', RepMaxService::formatKg(102.5));
        $this->assertSame('61,25 kg', RepMaxService::formatKg(61.25));
        $this->assertSame('1.000 kg', RepMaxService::formatKg(1000.0));
    }
}
