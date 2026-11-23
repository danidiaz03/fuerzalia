<?php
/**
 * Tests de los récords por rango de repeticiones (entrenar-mejor).
 *
 * Solo se prueba el cálculo puro: fromSets() e improvements().
 */

declare(strict_types=1);

require_once __DIR__ . '/../bootstrap.php';

final class RepRecordServiceTest extends TestCase
{
    /** @return array<string, mixed> */
    private function set(float $weight, int $reps, bool $warmup = false): array
    {
        return ['weight_kg' => $weight, 'reps' => $reps, 'is_warmup' => $warmup ? 1 : 0];
    }

    public function testUnaSerieCuentaParaTodosLosRangosQueAlcanza(): void
    {
        // 100 kg × 6: vale para 1RM, 3RM y 5RM, pero no para 10RM.
        $best = RepRecordService::fromSets([$this->set(100.0, 6)]);

        $this->assertEquals(100.0, $best['rm1']);
        $this->assertEquals(100.0, $best['rm3']);
        $this->assertEquals(100.0, $best['rm5']);
        $this->assertFalse(isset($best['rm10']), 'seis repeticiones no llegan al 10RM');
    }

    public function testSeQuedaConElMejorPesoDeCadaRango(): void
    {
        $best = RepRecordService::fromSets([
            $this->set(120.0, 1),
            $this->set(105.0, 3),
            $this->set(95.0, 6),
            $this->set(70.0, 12),
        ]);

        $this->assertEquals(120.0, $best['rm1']);
        $this->assertEquals(105.0, $best['rm3']);
        $this->assertEquals(95.0, $best['rm5']);
        $this->assertEquals(70.0, $best['rm10']);
    }

    public function testUnaSerieLargaYPesadaMandaEnTodosLosRangos(): void
    {
        // 100 × 10 supera a 90 × 3 hasta en el 3RM.
        $best = RepRecordService::fromSets([
            $this->set(90.0, 3),
            $this->set(100.0, 10),
        ]);

        $this->assertEquals(100.0, $best['rm1']);
        $this->assertEquals(100.0, $best['rm3']);
        $this->assertEquals(100.0, $best['rm5']);
        $this->assertEquals(100.0, $best['rm10']);
    }

    public function testElCalentamientoNoCuenta(): void
    {
        $best = RepRecordService::fromSets([
            $this->set(200.0, 10, true),
            $this->set(80.0, 8),
        ]);

        $this->assertEquals(80.0, $best['rm5']);
    }

    public function testElPesoCorporalNoDejaRecord(): void
    {
        // Dominadas sin lastre: peso 0, no hay marca que guardar.
        $this->assertSame([], RepRecordService::fromSets([$this->set(0.0, 12)]));
    }

    public function testSeriesSinRepeticionesNoCuentan(): void
    {
        $this->assertSame([], RepRecordService::fromSets([$this->set(100.0, 0)]));
    }

    public function testSinSeriesNoHayNada(): void
    {
        $this->assertSame([], RepRecordService::fromSets([]));
    }

    // -----------------------------------------------------------------
    // Comparación con el historial
    // -----------------------------------------------------------------

    public function testSoloEsRecordLoQueSuperaLaMarcaAnterior(): void
    {
        $hoy    = ['rm1' => 120.0, 'rm3' => 100.0, 'rm5' => 90.0];
        $antes  = ['rm1' => 115.0, 'rm3' => 100.0, 'rm5' => 95.0];
        $nuevos = RepRecordService::improvements($hoy, $antes);

        $this->assertEquals(120.0, $nuevos['rm1'], 0.01, 'sube: es récord');
        $this->assertFalse(isset($nuevos['rm3']), 'igualar no es batir');
        $this->assertFalse(isset($nuevos['rm5']), 'bajar tampoco');
    }

    public function testLaPrimeraVezNoEsRecord(): void
    {
        $nuevos = RepRecordService::improvements(['rm1' => 100.0, 'rm5' => 80.0], []);

        $this->assertSame([], $nuevos, 'sin marca anterior no hay nada que celebrar');
    }

    public function testUnRangoNuevoSobreUnEjercicioConocidoTampocoEsRecord(): void
    {
        // Antes solo se había hecho a pocas repeticiones; hoy aparece el
        // 10RM por primera vez: es una marca, pero no un récord batido.
        $nuevos = RepRecordService::improvements(
            ['rm1' => 100.0, 'rm10' => 60.0],
            ['rm1' => 100.0]
        );

        $this->assertSame([], $nuevos);
    }

    public function testEtiquetasYTiposDeRango(): void
    {
        $this->assertSame('Máximo a 5 repeticiones', RepRecordService::label('rm5'));
        $this->assertTrue(RepRecordService::isRangeKind('rm10'));
        $this->assertFalse(RepRecordService::isRangeKind('e1rm'));
        $this->assertFalse(RepRecordService::isRangeKind('volume'));
    }

    public function testTodosLosRangosEstanEnLosTiposDeRecordDelModelo(): void
    {
        foreach (RepRecordService::RANGES as $kind) {
            $this->assertTrue(
                isset(PersonalRecord::KINDS[$kind]),
                'PersonalRecord debe conocer el tipo ' . $kind
            );
        }
    }
}
