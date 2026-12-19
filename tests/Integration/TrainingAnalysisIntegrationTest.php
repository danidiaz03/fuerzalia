<?php
declare(strict_types=1);

require_once __DIR__ . '/../DbTestCase.php';

/**
 * «Lía analiza»: lo que se le pasa a la IA de un entreno y de una rutina,
 * y cómo se guarda y se lee el último análisis. No llama a ninguna IA.
 */
final class TrainingAnalysisIntegrationTest extends DbTestCase
{
    private int $userId;
    private int $banca;
    private int $sentadilla;
    private int $routineId;
    private int $dayId;

    public function setUp(): void
    {
        parent::setUp();

        $this->userId     = $this->makeUser();
        $this->banca      = $this->makeExercise('Press de banca con barra', 'chest', 'barbell');
        $this->sentadilla = $this->makeExercise('Sentadilla trasera', 'legs', 'barbell');
        $remo             = $this->makeExercise('Remo con barra', 'back', 'barbell');

        $this->routineId = Routine::createFor($this->userId, 'Full body 2 días');
        $this->dayId     = RoutineDay::addTo($this->routineId, 'Día A');
        RoutineExercise::addTo($this->dayId, $this->sentadilla, ['target_sets' => 4, 'target_reps_min' => 5, 'target_reps_max' => 8]);
        RoutineExercise::addTo($this->dayId, $this->banca, ['target_sets' => 3, 'target_reps_min' => 8, 'target_reps_max' => 12]);
        $diaB = RoutineDay::addTo($this->routineId, 'Día B');
        RoutineExercise::addTo($diaB, $remo, ['target_sets' => 3]);
    }

    private function session(string $date): int
    {
        return Database::insert('workout_sessions', [
            'user_id' => $this->userId, 'session_date' => $date, 'routine_day_id' => $this->dayId,
        ]);
    }

    public function testElContextoDelEntrenoTraeSeriesPrevistoYLaVezAnterior(): void
    {
        $antes = $this->session(date('Y-m-d', strtotime('-7 days')));
        WorkoutSet::add($antes, $this->userId, $this->banca, 60, 8, null, false, null);

        $hoy = $this->session(today());
        WorkoutSet::add($hoy, $this->userId, $this->banca, 40, 8, null, true, null);
        WorkoutSet::add($hoy, $this->userId, $this->banca, 62.5, 8, 8.0, false, null);

        $ctx = TrainingAnalysisService::sessionContext($this->userId, $hoy);

        $this->assertNotNull($ctx);
        $this->assertContains('Press de banca con barra', $ctx);
        $this->assertContains('Previsto: 3 × 8–12', $ctx);
        $this->assertContains('calentamiento 40 × 8', $ctx);
        $this->assertContains('62.5 × 8 (esf. 8)', $ctx);
        $this->assertContains('La vez anterior', $ctx);
        $this->assertContains('60 × 8', $ctx);
        $this->assertContains('PREVISTOS Y NO HECHOS: Sentadilla trasera', $ctx);
    }

    public function testUnEntrenoAjenoOVacioNoSeAnaliza(): void
    {
        $vacio = $this->session(today());
        $this->assertNull(TrainingAnalysisService::sessionContext($this->userId, $vacio));

        $otro = $this->makeUser('otro@test.local');
        WorkoutSet::add($vacio, $this->userId, $this->banca, 60, 8, null, false, null);
        $this->assertNull(TrainingAnalysisService::sessionContext($otro, $vacio));
        $this->assertNull(TrainingAnalysisService::routineContext($otro, $this->routineId));
    }

    public function testElContextoDeLaRutinaTraeVolumenYEquilibrio(): void
    {
        $ctx = TrainingAnalysisService::routineContext($this->userId, $this->routineId);

        $this->assertNotNull($ctx);
        $this->assertContains('Días por semana: 2', $ctx);
        $this->assertContains('Sentadilla trasera', $ctx);
        $this->assertContains('4 × 5–8', $ctx);
        $this->assertContains('REPARTO DE SERIES: empuje 3, tirón 3, pierna 4', $ctx);
        $this->assertContains('ADHERENCIA: 0 entrenos', $ctx);
    }

    public function testSeGuardaYSeLeeElUltimoAnalisisSoloDelDueno(): void
    {
        $this->assertNull(TrainingAnalysisService::latest($this->userId, 'routine', $this->routineId));

        $primero = ['summary' => 'Primero', 'good' => [], 'improve' => [], 'next' => [], 'warning' => ''];
        $segundo = ['summary' => 'Segundo, con «comillas»', 'good' => ['Bien'], 'improve' => [], 'next' => [], 'warning' => ''];
        TrainingAnalysisService::store($this->userId, 'routine', $this->routineId, $primero, 'modelo');
        TrainingAnalysisService::store($this->userId, 'routine', $this->routineId, $segundo, 'modelo');

        $latest = TrainingAnalysisService::latest($this->userId, 'routine', $this->routineId);
        $this->assertSame('Segundo, con «comillas»', $latest['analysis']['summary']);
        $this->assertNull(TrainingAnalysisService::latest($this->userId, 'session', $this->routineId), 'otro tipo');
        $this->assertNull(TrainingAnalysisService::latest($this->makeUser('b@test.local'), 'routine', $this->routineId));
        $this->assertNull(TrainingAnalysisService::latest($this->userId, 'otra-cosa', $this->routineId));
    }

    public function testSinClaveDeIaNoSeGastaNada(): void
    {
        $hoy = $this->session(today());
        WorkoutSet::add($hoy, $this->userId, $this->banca, 60, 8, null, false, null);

        $result = AIService::analyzeTraining($this->userId, 'session', $hoy);

        if (AIService::isConfigured($this->userId)) {
            return; // entorno con clave global: no se prueba aquí
        }
        $this->assertFalse($result['ok']);
        $this->assertSame(0, (int) Database::value("SELECT COUNT(*) FROM ai_training_analyses"));
    }
}
