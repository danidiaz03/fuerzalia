<?php
/**
 * Tests del plan de progresión (entrenar-mejor).
 *
 * Solo se prueba plan(), advanceState() y las utilidades: son funciones
 * puras, no tocan la base de datos.
 */

declare(strict_types=1);

require_once __DIR__ . '/../bootstrap.php';

final class ProgressionServiceTest extends TestCase
{
    /** Objetivo de rutina de referencia: 4 series de 8-12. */
    private function target(int $sets = 4, int $min = 8, int $max = 12): array
    {
        return [
            'target_sets'     => $sets,
            'target_reps_min' => $min,
            'target_reps_max' => $max,
        ];
    }

    /**
     * Una sesión con N series iguales.
     *
     * @return array{date:string, sets:array<int, array<string, mixed>>}
     */
    private function session(float $weight, array $reps, string $date = '2026-09-01'): array
    {
        $sets = [];

        foreach ($reps as $r) {
            $sets[] = ['weight_kg' => $weight, 'reps' => $r, 'rpe' => null, 'is_warmup' => 0];
        }

        return ['date' => $date, 'session_id' => 1, 'sets' => $sets];
    }

    // -----------------------------------------------------------------
    // Sin plan
    // -----------------------------------------------------------------

    public function testSinPlanNoDevuelveNada(): void
    {
        $this->assertNull(ProgressionService::plan('none', $this->target(), [], [], 'chest'));
    }

    public function testEsquemaDesconocidoNoDevuelveNada(): void
    {
        $this->assertNull(ProgressionService::plan('inventado', $this->target(), [], [], 'chest'));
        $this->assertFalse(ProgressionService::isScheme('inventado'));
    }

    // -----------------------------------------------------------------
    // Progresión lineal
    // -----------------------------------------------------------------

    public function testLinealSubeDosYMedioEnTrenSuperiorAlCompletarElRango(): void
    {
        $historial = [$this->session(80.0, [8, 8, 8, 9])];
        $plan      = ProgressionService::plan('linear', $this->target(), [], $historial, 'chest');

        $this->assertNotNull($plan);
        $this->assertEquals(82.5, $plan['weight_kg']);
        $this->assertSame(8, $plan['reps']);
        $this->assertFalse($plan['deload']);
        $this->assertContains('Progresión lineal', $plan['text']);
    }

    public function testLinealSubeCincoEnTrenInferior(): void
    {
        $historial = [$this->session(100.0, [8, 8, 8, 8])];
        $plan      = ProgressionService::plan('linear', $this->target(), [], $historial, 'legs');

        $this->assertEquals(105.0, $plan['weight_kg']);
    }

    public function testLinealRepiteSiUnaSerieSeQuedaCorta(): void
    {
        $historial = [$this->session(80.0, [8, 8, 8, 6])];
        $plan      = ProgressionService::plan('linear', $this->target(), [], $historial, 'chest');

        $this->assertEquals(80.0, $plan['weight_kg']);
        $this->assertContains('repite', $plan['text']);
    }

    public function testLinealRepiteSiFaltanSeriesAunqueTodasLleguenAlMinimo(): void
    {
        // Solo 3 de las 4 series previstas: aún no está completo.
        $historial = [$this->session(80.0, [10, 10, 10])];
        $plan      = ProgressionService::plan('linear', $this->target(), [], $historial, 'chest');

        $this->assertEquals(80.0, $plan['weight_kg']);
    }

    public function testLinealRedondeaAlDiscoDeDosYMedio(): void
    {
        $historial = [$this->session(81.0, [8, 8, 8, 8])];
        $plan      = ProgressionService::plan('linear', $this->target(), [], $historial, 'chest');

        // 81 + 2,5 = 83,5 -> 82,5 (múltiplo de 2,5 más cercano)
        $this->assertEquals(82.5, $plan['weight_kg']);
    }

    public function testLinealSinHistorialUsaElPesoDelTestDeFuerza(): void
    {
        $plan = ProgressionService::plan('linear', $this->target(), ['weight' => 60.0], [], 'chest');

        $this->assertNotNull($plan);
        $this->assertEquals(60.0, $plan['weight_kg']);
        $this->assertContains('test de fuerza', $plan['text']);
    }

    public function testLinealSinHistorialNiTestNoPropondaNada(): void
    {
        $this->assertNull(ProgressionService::plan('linear', $this->target(), [], [], 'chest'));
    }

    public function testLinealConPesoCorporalNoPropondaNada(): void
    {
        // Dominadas sin lastre: no hay disco que subir.
        $historial = [$this->session(0.0, [10, 10, 10, 10])];

        $this->assertNull(ProgressionService::plan('linear', $this->target(), [], $historial, 'back'));
    }

    // -----------------------------------------------------------------
    // Doble progresión
    // -----------------------------------------------------------------

    public function testDobleSubeRepeticionesAntesQuePeso(): void
    {
        $historial = [$this->session(80.0, [9, 9, 9, 9])];
        $plan      = ProgressionService::plan('double', $this->target(), [], $historial, 'chest');

        $this->assertEquals(80.0, $plan['weight_kg']);
        $this->assertSame(10, $plan['reps'], 'una repetición más que la peor serie');
    }

    public function testDobleObjetivoLoMarcaLaPeorSerie(): void
    {
        $historial = [$this->session(80.0, [12, 11, 9, 12])];
        $plan      = ProgressionService::plan('double', $this->target(), [], $historial, 'chest');

        $this->assertSame(10, $plan['reps'], 'la peor fue 9, así que hoy se buscan 10');
    }

    public function testDobleSubePesoYVuelveAlMinimoAlLlegarAlTecho(): void
    {
        $historial = [$this->session(80.0, [12, 12, 12, 12])];
        $plan      = ProgressionService::plan('double', $this->target(), [], $historial, 'chest');

        $this->assertEquals(82.5, $plan['weight_kg']);
        $this->assertSame(8, $plan['reps'], 'se vuelve al mínimo del rango');
    }

    public function testDobleNoSePasaDelTechoDelRango(): void
    {
        // Todas menos una ya están en el techo: el objetivo no puede pasar de 12.
        $historial = [$this->session(80.0, [12, 12, 12, 11])];
        $plan      = ProgressionService::plan('double', $this->target(), [], $historial, 'chest');

        $this->assertSame(12, $plan['reps']);
        $this->assertEquals(80.0, $plan['weight_kg']);
    }

    public function testDobleConRangoDeUnaSolaRepeticion(): void
    {
        // Rango 5-5: en cuanto se sacan las 5, se sube el peso.
        $historial = [$this->session(100.0, [5, 5, 5])];
        $plan      = ProgressionService::plan('double', $this->target(3, 5, 5), [], $historial, 'legs');

        $this->assertEquals(105.0, $plan['weight_kg']);
        $this->assertSame(5, $plan['reps']);
    }

    // -----------------------------------------------------------------
    // Ciclo 5/3/1
    // -----------------------------------------------------------------

    public function test531SemanaUnoConMaximoDeTrabajoDeCien(): void
    {
        $plan = ProgressionService::plan(
            'wave531',
            $this->target(3, 5, 5),
            ['week' => 1, 'training_max' => 100.0],
            [],
            'legs'
        );

        $this->assertNotNull($plan);
        $this->assertSame(3, count($plan['sets']));
        $this->assertEquals(65.0, $plan['sets'][0]['weight_kg']);
        $this->assertEquals(75.0, $plan['sets'][1]['weight_kg']);
        $this->assertEquals(85.0, $plan['sets'][2]['weight_kg']);
        $this->assertTrue($plan['sets'][2]['amrap'], 'la última serie va a tope');
        $this->assertFalse($plan['sets'][0]['amrap']);
        $this->assertSame(1, $plan['week']);
    }

    public function test531SemanaDosDejaLaUltimaSerieATope(): void
    {
        $plan = ProgressionService::plan(
            'wave531',
            $this->target(3, 3, 3),
            ['week' => 2, 'training_max' => 91.5],
            [],
            'chest'
        );

        // 90 % de 91,5 = 82,35 -> 82,5 al disco de 2,5.
        $this->assertEquals(82.5, $plan['weight_kg']);
        $this->assertSame(3, $plan['reps']);
        $this->assertContains('Semana 2 de 5/3/1', $plan['text']);
        $this->assertContains('a tope', $plan['text']);
    }

    public function test531SemanaCuatroEsDescargaYNoVaATope(): void
    {
        $plan = ProgressionService::plan(
            'wave531',
            $this->target(3, 5, 5),
            ['week' => 4, 'training_max' => 100.0],
            [],
            'chest'
        );

        $this->assertTrue($plan['deload']);
        $this->assertEquals(60.0, $plan['sets'][2]['weight_kg']);
        $this->assertFalse($plan['sets'][2]['amrap']);
        $this->assertContains('descarga', $plan['text']);
    }

    public function test531SinMaximoDeTrabajoLoEstimaDelHistorial(): void
    {
        // 100 × 5 -> 1RM Epley 116,67 -> máximo de trabajo 105 (al disco).
        $historial = [$this->session(100.0, [5, 5, 5])];
        $plan      = ProgressionService::plan('wave531', $this->target(3, 5, 5), [], $historial, 'legs');

        $this->assertNotNull($plan);
        $this->assertEquals(105.0, $plan['training_max']);
    }

    public function test531SinNadaConQueCalcularNoPropondaNada(): void
    {
        $this->assertNull(ProgressionService::plan('wave531', $this->target(), [], [], 'chest'));
    }

    public function test531SemanaFueraDeRangoVuelveALaPrimera(): void
    {
        $plan = ProgressionService::plan(
            'wave531',
            $this->target(),
            ['week' => 9, 'training_max' => 100.0],
            [],
            'chest'
        );

        $this->assertSame(1, $plan['week']);
    }

    // -----------------------------------------------------------------
    // Descarga automática
    // -----------------------------------------------------------------

    public function testDosSesionesFalladasProponenBajarUnDiezPorCiento(): void
    {
        $historial = [
            $this->session(100.0, [8, 8, 5], '2026-09-08'),
            $this->session(100.0, [8, 6, 5], '2026-09-01'),
        ];

        $plan = ProgressionService::plan('linear', $this->target(), [], $historial, 'chest');

        $this->assertTrue($plan['deload']);
        $this->assertEquals(90.0, $plan['weight_kg']);
        $this->assertContains('Baja un 10', $plan['text']);
    }

    public function testUnaSolaSesionFalladaTodaviaNoEsDescarga(): void
    {
        $historial = [
            $this->session(100.0, [8, 8, 5], '2026-09-08'),
            $this->session(100.0, [8, 8, 8, 8], '2026-09-01'),
        ];

        $plan = ProgressionService::plan('linear', $this->target(), [], $historial, 'chest');

        $this->assertFalse($plan['deload']);
        $this->assertEquals(100.0, $plan['weight_kg']);
    }

    public function testLaDescargaTambienRecortaElMaximoDeTrabajoDel531(): void
    {
        $historial = [
            $this->session(100.0, [3, 3, 1], '2026-09-08'),
            $this->session(100.0, [3, 2, 1], '2026-09-01'),
        ];

        $plan = ProgressionService::plan(
            'wave531',
            $this->target(3, 3, 3),
            ['week' => 1, 'training_max' => 100.0],
            $historial,
            'chest'
        );

        $this->assertTrue($plan['deload']);
        $this->assertEquals(90.0, $plan['training_max']);
    }

    public function testFailStreakIgnoraLasSesionesSinSeriesEfectivas(): void
    {
        $historial = [
            ['date' => '2026-09-08', 'sets' => []],
            $this->session(100.0, [8, 5], '2026-09-05'),
            $this->session(100.0, [8, 5], '2026-09-01'),
        ];

        $this->assertSame(2, ProgressionService::failStreak($historial, 8));
    }

    public function testFailStreakSeCortaConLaPrimeraSesionBuena(): void
    {
        $historial = [
            $this->session(100.0, [8, 8], '2026-09-08'),
            $this->session(100.0, [5, 5], '2026-09-01'),
        ];

        $this->assertSame(0, ProgressionService::failStreak($historial, 8));
    }

    // -----------------------------------------------------------------
    // Estado entre sesiones
    // -----------------------------------------------------------------

    public function testAdvanceStateAvanzaLaSemanaDel531(): void
    {
        $nuevo = ProgressionService::advanceState(
            'wave531',
            ['week' => 1, 'training_max' => 100.0],
            [['weight_kg' => 85, 'reps' => 6, 'is_warmup' => 0]],
            'chest'
        );

        $this->assertSame(2, $nuevo['week']);
        $this->assertEquals(100.0, $nuevo['training_max'], 0.01, 'el máximo no cambia a mitad de ciclo');
    }

    public function testAdvanceStateCierraElCicloYSubeElMaximoDeTrabajo(): void
    {
        $nuevo = ProgressionService::advanceState(
            'wave531',
            ['week' => 4, 'training_max' => 100.0, 'cycle' => 1],
            [['weight_kg' => 60, 'reps' => 5, 'is_warmup' => 0]],
            'legs'
        );

        $this->assertSame(1, $nuevo['week'], 'vuelve a la semana 1');
        $this->assertEquals(105.0, $nuevo['training_max'], 0.01, '+5 kg en tren inferior');
        $this->assertSame(2, $nuevo['cycle']);
    }

    public function testAdvanceStateGuardaElPesoEnLinealYDoble(): void
    {
        $nuevo = ProgressionService::advanceState(
            'linear',
            [],
            [
                ['weight_kg' => 40, 'reps' => 10, 'is_warmup' => 1],
                ['weight_kg' => 82.5, 'reps' => 8, 'is_warmup' => 0],
            ],
            'chest'
        );

        $this->assertEquals(82.5, $nuevo['weight'], 0.01, 'el calentamiento no cuenta');
    }

    public function testAdvanceStateNoTocaNadaSinPlan(): void
    {
        $this->assertSame([], ProgressionService::advanceState('none', [], [], 'chest'));
    }

    public function testInitialStateDel531UsaElNoventaPorCientoDel1rm(): void
    {
        $estado = ProgressionService::initialState('wave531', 100.0);

        $this->assertSame(1, $estado['week']);
        $this->assertEquals(90.0, $estado['training_max']);
    }

    public function testDecodeStateAguantaBasuraSinRomperse(): void
    {
        $this->assertSame([], ProgressionService::decodeState(null));
        $this->assertSame([], ProgressionService::decodeState(''));
        $this->assertSame([], ProgressionService::decodeState('{no es json'));
        $this->assertSame([], ProgressionService::decodeState('"una cadena"'));
        $this->assertSame(['week' => 2], ProgressionService::decodeState('{"week":2}'));
        $this->assertSame(['week' => 3], ProgressionService::decodeState(['week' => 3]));
    }

    public function testEncodeStateDevuelveNullConEstadoVacio(): void
    {
        $this->assertNull(ProgressionService::encodeState([]));
        $this->assertSame('{"week":1}', ProgressionService::encodeState(['week' => 1]));
    }

    public function testIncrementoSegunGrupoMuscular(): void
    {
        $this->assertEquals(5.0, ProgressionService::increment('legs'));
        $this->assertEquals(5.0, ProgressionService::increment('glutes'));
        $this->assertEquals(5.0, ProgressionService::increment('hamstrings'));
        $this->assertEquals(2.5, ProgressionService::increment('chest'));
        $this->assertEquals(2.5, ProgressionService::increment(''));
    }

    public function testWorkSetsDescartaCalentamientosYSeriesVacias(): void
    {
        $sets = [
            ['weight_kg' => 40, 'reps' => 10, 'is_warmup' => 1],
            ['weight_kg' => 80, 'reps' => 0,  'is_warmup' => 0],
            ['weight_kg' => 80, 'reps' => 8,  'is_warmup' => 0],
        ];

        $this->assertSame(1, count(ProgressionService::workSets($sets)));
    }
}
