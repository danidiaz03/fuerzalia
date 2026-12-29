<?php
declare(strict_types=1);

/** En una máquina asistida el peso ayuda: mejorar es quitar kilos. */
final class MaquinaAsistidaTest extends TestCase
{
    /** @return array<int, array<string, mixed>> */
    private function series(float $ayuda, int $reps, ?float $rpe = null): array
    {
        return array_fill(0, 3, ['weight_kg' => 0.0, 'assist_kg' => $ayuda, 'reps' => $reps, 'rpe' => $rpe, 'is_warmup' => 0]);
    }

    private function sugerencia(float $ayuda, int $reps, ?float $rpe = null): ?array
    {
        return StrengthCalculator::suggestNextLoad($this->series($ayuda, $reps, $rpe), ['target_reps_min' => 8, 'target_reps_max' => 12], 'back');
    }

    public function testConTodasLasSeriesAlTopeQuitaAyuda(): void
    {
        $s = $this->sugerencia(30.0, 12);
        $this->assertSame('increase', $s['action']);
        $this->assertEquals(25.0, $s['weight_kg']);
        $this->assertTrue($s['assisted']);
        $this->assertEquals(0.0, $this->sugerencia(2.5, 12)['weight_kg']);
    }

    public function testSiNoLlegaONoSobraRepiteLaAyuda(): void
    {
        $this->assertSame('consolidate', $this->sugerencia(30.0, 6)['action']);
        $this->assertSame('repeat', $this->sugerencia(30.0, 10)['action']);
        $this->assertSame('repeat', $this->sugerencia(30.0, 12, 9.0)['action']);
        $this->assertEquals(30.0, $this->sugerencia(30.0, 6)['weight_kg']);
        $this->assertNull($this->sugerencia(0.0, 12));
    }

    public function testAflojarEsPonerMasAyuda(): void
    {
        $sube = $this->sugerencia(30.0, 12);
        $this->assertEquals(35.0, DeloadService::applyToSuggestion($sube)['weight_kg']);
        $this->assertEquals(35.0, DeloadService::applyToSuggestion($this->sugerencia(30.0, 10))['weight_kg']);

        $cansado = ['has_data' => true, 'lower_load' => true, 'sleep_hours' => 5.0];
        $hoy = StrengthCalculator::applyRecovery($sube, $cansado);
        $this->assertEquals(30.0, $hoy['weight_kg']);
        $this->assertTrue(str_contains($hoy['reason'], 'sin quitar ayuda'));
    }

    public function testEnElCalentamientoNoSaleUnPorcentajeDelPeso(): void
    {
        $plan = WarmupService::build('Tirón', [[
            'exercise_id' => 1, 'name' => 'Dominadas asistidas en máquina', 'muscle_group' => 'back',
            'equipment' => 'machine', 'work_kg' => null, 'assisted' => true,
        ]]);
        $this->assertSame('Con bastante más ayuda', $plan['ramps'][0]['sets'][0]['label']);
        $this->assertNull($plan['ramps'][0]['sets'][0]['kg']);
    }
}
