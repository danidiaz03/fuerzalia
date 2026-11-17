<?php
/**
 * Semana de descarga: la parte pura de DeloadService (racha de semanas,
 * cuándo se propone y cómo ajusta sugerencias y planes).
 */

declare(strict_types=1);

require_once __DIR__ . '/../bootstrap.php';

final class DeloadServiceTest extends TestCase
{
    /** Semanas con entrenos, de la más reciente hacia atrás, a partir del lunes de $hoy. */
    private function semanas(string $hoy, array $entrenosPorSemana): array
    {
        $lunes = DeloadService::mondayOf($hoy);
        $mapa  = [];

        foreach ($entrenosPorSemana as $i => $n) {
            $mapa[date('Y-m-d', strtotime($lunes . ' -' . (7 * $i) . ' days'))] = $n;
        }

        return $mapa;
    }

    public function testElLunesDeUnaFecha(): void
    {
        $this->assertSame('2026-11-16', DeloadService::mondayOf('2026-11-17'));
        $this->assertSame('2026-11-16', DeloadService::mondayOf('2026-11-16'));
        $this->assertSame('2026-11-16', DeloadService::mondayOf('2026-11-22'));
    }

    public function testLaSemanaEnCursoCuentaSoloSiYaLlegaAlMinimo(): void
    {
        $hoy = '2026-11-18';

        // Esta semana aún 1 entreno: se empieza a contar por la anterior.
        $this->assertSame(3, DeloadService::weeksInARow($this->semanas($hoy, [1, 3, 2, 4, 0, 5]), $hoy));

        // Esta semana ya 2: cuenta.
        $this->assertSame(4, DeloadService::weeksInARow($this->semanas($hoy, [2, 3, 2, 4, 0, 5]), $hoy));
    }

    public function testUnaSemanaFlojaCortaLaRacha(): void
    {
        $hoy = '2026-11-18';

        $this->assertSame(1, DeloadService::weeksInARow($this->semanas($hoy, [0, 3, 1, 4, 4]), $hoy));
        $this->assertSame(0, DeloadService::weeksInARow([], $hoy));
    }

    public function testSeisSemanasSeguidasProponenDescarga(): void
    {
        $this->assertFalse(DeloadService::evaluate(5, null)['suggest']);

        $eval = DeloadService::evaluate(6, null);
        $this->assertTrue($eval['suggest']);
        $this->assertFalse($eval['hard']);
        $this->assertContains('6 semanas seguidas', $eval['reason']);
    }

    public function testConElRpeAltoBastanCuatro(): void
    {
        $this->assertFalse(DeloadService::evaluate(4, 8.0)['suggest']);

        $eval = DeloadService::evaluate(4, 8.7);
        $this->assertTrue($eval['suggest']);
        $this->assertTrue($eval['hard']);
        $this->assertSame(4, $eval['threshold']);
        $this->assertContains('8,7', $eval['reason']);
    }

    public function testReduceAlNoventaPorCientoRedondeandoAlDisco(): void
    {
        $this->assertEquals(90.0, DeloadService::reduce(100.0));
        $this->assertEquals(72.5, DeloadService::reduce(80.0));   // 72 → 72,5
        $this->assertEquals(2.5, DeloadService::reduce(2.5));     // nunca por debajo de un disco
        $this->assertEquals(0.0, DeloadService::reduce(0.0));     // peso corporal se queda en 0
    }

    public function testLaSugerenciaBajaYLoExplica(): void
    {
        $s = DeloadService::applyToSuggestion([
            'weight_kg' => 100.0, 'reps_min' => 8, 'reps_max' => 10,
            'reason' => 'subes 2,5 kg', 'action' => 'increase',
        ]);

        $this->assertEquals(90.0, $s['weight_kg']);
        $this->assertSame('deload', $s['action']);
        $this->assertContains('descarga', $s['reason']);
        $this->assertNull(DeloadService::applyToSuggestion(null));
    }

    public function testElPlanPierdeLaMitadDeSeriesYElAmrap(): void
    {
        $plan = [
            'weight_kg' => 100.0, 'reps' => 5, 'sets_count' => 3, 'deload' => false, 'text' => '',
            'sets' => [
                ['weight_kg' => 85.0, 'reps' => 5, 'amrap' => false, 'label' => '85 %'],
                ['weight_kg' => 92.5, 'reps' => 5, 'amrap' => false, 'label' => '92,5 %'],
                ['weight_kg' => 100.0, 'reps' => 5, 'amrap' => true, 'label' => '100 %'],
            ],
        ];

        $d = DeloadService::applyToPlan($plan);

        $this->assertTrue($d['deload']);
        $this->assertSame(2, $d['sets_count']);
        $this->assertCount(2, $d['sets']);
        $this->assertEquals(90.0, $d['weight_kg']);
        $this->assertEquals(77.5, $d['sets'][0]['weight_kg']);
        $this->assertFalse($d['sets'][1]['amrap']);
        $this->assertContains('Semana de descarga', $d['text']);
    }

    public function testUnPlanQueYaEsDeDescargaNoSeTocaDosVeces(): void
    {
        $plan = ['weight_kg' => 60.0, 'reps' => 5, 'deload' => true, 'sets' => [], 'text' => 'semana 4'];

        $this->assertSame($plan, DeloadService::applyToPlan($plan));
        $this->assertNull(DeloadService::applyToPlan(null));
    }
}
