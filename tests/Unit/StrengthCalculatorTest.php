<?php
declare(strict_types=1);

require_once __DIR__ . '/../bootstrap.php';

final class StrengthCalculatorTest extends TestCase
{
    public function testEpley1rmConUnaRepeticionEsElPropioPeso(): void
    {
        $this->assertEquals(100.0, StrengthCalculator::epley1rm(100.0, 1));
    }

    public function testEpley1rmFormulaClasica(): void
    {
        // 100 x (1 + 8/30) = 126.666... -> 126.67
        $this->assertEquals(126.67, StrengthCalculator::epley1rm(100.0, 8));
    }

    public function testEpley1rmRechazaValoresNoValidos(): void
    {
        $this->assertNull(StrengthCalculator::epley1rm(0, 8), 'peso 0 no da 1RM');
        $this->assertNull(StrengthCalculator::epley1rm(100, 0), '0 repeticiones no da 1RM');
        $this->assertNull(StrengthCalculator::epley1rm(-10, 8), 'peso negativo no da 1RM');
        $this->assertNull(StrengthCalculator::epley1rm(100, 16), 'por encima de 15 reps no es fiable');
    }

    public function testWeightForRepsEsInversaDeEpley(): void
    {
        $oneRm = StrengthCalculator::epley1rm(100.0, 8); // 126.67
        $back  = StrengthCalculator::weightForReps((float) $oneRm, 8);

        $this->assertEquals(100.0, $back, 0.1);
    }

    public function testRoundToPlateRedondeaAlPasoMasCercano(): void
    {
        $this->assertEquals(82.5, StrengthCalculator::roundToPlate(81.3, 2.5));
        $this->assertEquals(77.5, StrengthCalculator::roundToPlate(78.7, 2.5));
        $this->assertEquals(100.0, StrengthCalculator::roundToPlate(100.0, 2.5));
    }

    public function testRoundToPlateConPasoCeroSoloRedondeaDecimal(): void
    {
        $this->assertEquals(81.3, StrengthCalculator::roundToPlate(81.3, 0));
    }

    public function testPercentChange(): void
    {
        $this->assertEquals(10.0, StrengthCalculator::percentChange(100.0, 110.0));
        $this->assertEquals(-10.0, StrengthCalculator::percentChange(100.0, 90.0));
        $this->assertNull(StrengthCalculator::percentChange(null, 90.0));
        $this->assertNull(StrengthCalculator::percentChange(0.0, 90.0));
    }

    public function testSetVolume(): void
    {
        $this->assertEquals(800.0, StrengthCalculator::setVolume(100.0, 8));
        $this->assertEquals(0.0, StrengthCalculator::setVolume(-5, 8), 0.0001, 'peso negativo no cuenta');
    }

    public function testSummarizeIgnoraCalentamientoYSacaMejor1rm(): void
    {
        $sets = [
            ['is_warmup' => 1, 'weight_kg' => 40, 'reps' => 10, 'estimated_1rm' => null],
            ['is_warmup' => 0, 'weight_kg' => 80, 'reps' => 8, 'estimated_1rm' => 101.3],
            ['is_warmup' => 0, 'weight_kg' => 85, 'reps' => 5, 'estimated_1rm' => 99.2],
        ];

        $summary = StrengthCalculator::summarize($sets);

        $this->assertSame(2, $summary['sets']);
        $this->assertSame(13, $summary['reps']);
        $this->assertEquals(85.0, $summary['top_weight']);
        $this->assertEquals(101.3, $summary['best_1rm']);
        $this->assertEquals(80 * 8 + 85 * 5, $summary['volume']);
    }

    public function testSuggestNextLoadSinSeriesDevuelveNull(): void
    {
        $this->assertNull(StrengthCalculator::suggestNextLoad([], null, 'chest'));
    }

    public function testSuggestNextLoadSinCargaExternaDevuelveNull(): void
    {
        // Peso corporal: no hay progresión por discos.
        $sets = [['weight_kg' => 0, 'reps' => 12, 'is_warmup' => 0]];
        $this->assertNull(StrengthCalculator::suggestNextLoad($sets, null, 'chest'));
    }

    public function testSuggestNextLoadConsolidaSiAlgunaSerieNoLlegaAlMinimo(): void
    {
        $sets = [
            ['weight_kg' => 80, 'reps' => 10, 'rpe' => 7, 'is_warmup' => 0],
            ['weight_kg' => 80, 'reps' => 6, 'rpe' => 8, 'is_warmup' => 0], // por debajo del mínimo (8)
        ];

        $suggestion = StrengthCalculator::suggestNextLoad($sets, ['target_reps_min' => 8, 'target_reps_max' => 12], 'chest');

        $this->assertNotNull($suggestion);
        $this->assertSame('consolidate', $suggestion['action']);
        $this->assertEquals(80.0, $suggestion['weight_kg']);
    }

    public function testSuggestNextLoadSubePesoEnTrenSuperiorSiTodoComodo(): void
    {
        $sets = [
            ['weight_kg' => 80, 'reps' => 12, 'rpe' => 7, 'is_warmup' => 0],
            ['weight_kg' => 80, 'reps' => 12, 'rpe' => 8, 'is_warmup' => 0],
        ];

        $suggestion = StrengthCalculator::suggestNextLoad($sets, ['target_reps_min' => 8, 'target_reps_max' => 12], 'chest');

        $this->assertSame('increase', $suggestion['action']);
        $this->assertEquals(82.5, $suggestion['weight_kg']); // +2.5 kg tren superior
    }

    public function testSuggestNextLoadSubeMasEnPiernaQueEnTrenSuperior(): void
    {
        $sets = [
            ['weight_kg' => 100, 'reps' => 12, 'rpe' => 7, 'is_warmup' => 0],
        ];

        $suggestion = StrengthCalculator::suggestNextLoad($sets, ['target_reps_min' => 8, 'target_reps_max' => 12], 'legs');

        $this->assertSame('increase', $suggestion['action']);
        $this->assertEquals(105.0, $suggestion['weight_kg']); // +5 kg pierna
    }

    public function testSuggestNextLoadRepiteSiLlegaAlMaximoPeroAlLimite(): void
    {
        $sets = [
            ['weight_kg' => 80, 'reps' => 12, 'rpe' => 9.5, 'is_warmup' => 0],
        ];

        $suggestion = StrengthCalculator::suggestNextLoad($sets, ['target_reps_min' => 8, 'target_reps_max' => 12], 'chest');

        $this->assertSame('repeat', $suggestion['action']);
        $this->assertEquals(80.0, $suggestion['weight_kg']);
    }

    public function testSuggestNextLoadUsaRangoPorDefectoSinRutina(): void
    {
        $sets = [['weight_kg' => 60, 'reps' => 10, 'rpe' => null, 'is_warmup' => 0]];

        $suggestion = StrengthCalculator::suggestNextLoad($sets, null, 'back');

        $this->assertSame(8, $suggestion['reps_min']);
        $this->assertSame(12, $suggestion['reps_max']);
    }
}
