<?php
declare(strict_types=1);

require_once __DIR__ . '/../DbTestCase.php';

/**
 * Entreno con la base de datos: «Quitar de este entreno» (solo hoy, sin
 * tocar la rutina), «¿Cómo te has sentido?» y la mejor marca de la ficha.
 */
final class EntrenoFuncionesIntegrationTest extends DbTestCase
{
    private int $userId;
    private int $banca;
    private int $remo;
    private int $dayId;
    private int $huecoBanca;
    private int $sessionId;

    public function setUp(): void
    {
        parent::setUp();

        $this->userId = $this->makeUser();
        $this->banca  = $this->makeExercise('Press de banca con barra', 'chest', 'barbell');
        $this->remo   = $this->makeExercise('Remo con barra', 'back', 'barbell');

        $routineId        = Routine::createFor($this->userId, 'Torso');
        $this->dayId      = RoutineDay::addTo($routineId, 'Torso A');
        $this->huecoBanca = RoutineExercise::addTo($this->dayId, $this->banca, ['target_sets' => 3]);
        RoutineExercise::addTo($this->dayId, $this->remo);

        $this->sessionId = $this->newSession();
    }

    private function newSession(): int
    {
        return Database::insert('workout_sessions', [
            'user_id'        => $this->userId,
            'session_date'   => today(),
            'routine_day_id' => $this->dayId,
        ]);
    }

    private function session(int $id): array
    {
        return Database::fetch('SELECT * FROM workout_sessions WHERE id = ?', [$id]);
    }

    private function addSet(int $exerciseId, float $kg, int $reps, ?int $sessionId = null): void
    {
        WorkoutSet::add($sessionId ?? $this->sessionId, $this->userId, $exerciseId, $kg, $reps, null, false, null);
    }

    public function testQuitarBorraSusSeriesYNoVuelveASalirHoy(): void
    {
        $this->addSet($this->banca, 60, 8);
        $this->addSet($this->banca, 60, 8);
        $this->addSet($this->remo, 50, 10);

        $result = WorkoutRemovalService::remove($this->userId, $this->sessionId, $this->banca);

        $this->assertTrue($result['ok']);
        $this->assertSame(2, $result['sets']);
        $this->assertSame(0, (int) Database::value('SELECT COUNT(*) FROM workout_sets WHERE session_id = ? AND exercise_id = ?', [$this->sessionId, $this->banca]));
        $this->assertSame(1, (int) Database::value('SELECT COUNT(*) FROM workout_sets WHERE session_id = ?', [$this->sessionId]), 'Las del otro ejercicio se quedan');

        $planned = WorkoutRemovalService::plannedFor($this->session($this->sessionId));
        $this->assertSame([$this->remo], array_map('intval', array_column($planned, 'exercise_id')));
    }

    public function testLaRutinaNoCambiaYOtroEntrenoLoTraeOtraVez(): void
    {
        WorkoutRemovalService::remove($this->userId, $this->sessionId, $this->banca);

        $this->assertSame(2, (int) Database::value('SELECT COUNT(*) FROM routine_exercises WHERE routine_day_id = ?', [$this->dayId]));

        $otro = $this->newSession();
        $this->assertCount(2, WorkoutRemovalService::plannedFor($this->session($otro)));
    }

    public function testQuitarUnEjercicioCambiadoSaltaSuHueco(): void
    {
        $mancuernas = $this->makeExercise('Press de banca con mancuernas', 'chest', 'dumbbell');
        WorkoutSwapService::swap($this->userId, $this->sessionId, $this->huecoBanca, $mancuernas, false);

        $this->assertTrue(WorkoutRemovalService::remove($this->userId, $this->sessionId, $mancuernas)['ok']);
        $this->assertCount(1, WorkoutRemovalService::plannedFor($this->session($this->sessionId)));
    }

    public function testUnEjercicioFueraDeLaRutinaSeQuitaBorrandoSusSeries(): void
    {
        $curl = $this->makeExercise('Curl con barra', 'biceps', 'barbell');
        $this->addSet($curl, 30, 10);

        $this->assertTrue(WorkoutRemovalService::remove($this->userId, $this->sessionId, $curl)['ok']);
        $this->assertSame(0, (int) Database::value('SELECT COUNT(*) FROM workout_sets WHERE exercise_id = ?', [$curl]));
        $this->assertSame(0, (int) Database::value('SELECT COUNT(*) FROM workout_skips'));

        // Algo que no está en el entreno no se puede quitar.
        $this->assertFalse(WorkoutRemovalService::remove($this->userId, $this->sessionId, $curl)['ok']);
    }

    public function testNiCerradoNiAjeno(): void
    {
        $this->addSet($this->banca, 60, 8);
        $otro = $this->makeUser('luis@test.local');

        $this->assertFalse(WorkoutRemovalService::remove($otro, $this->sessionId, $this->banca)['ok']);

        Database::update('workout_sessions', ['finished_at' => date('Y-m-d H:i:s')], ['id' => $this->sessionId]);
        $this->assertFalse(WorkoutRemovalService::remove($this->userId, $this->sessionId, $this->banca)['ok']);
        $this->assertSame(1, (int) Database::value('SELECT COUNT(*) FROM workout_sets WHERE session_id = ?', [$this->sessionId]));
    }

    public function testSensacionSeGuardaSoloEnEntrenosTerminadosYPropios(): void
    {
        $this->assertFalse(WorkoutFeelingService::save($this->userId, $this->sessionId, 3), 'Abierto: aún no');

        Database::update('workout_sessions', ['finished_at' => date('Y-m-d H:i:s')], ['id' => $this->sessionId]);

        $this->assertTrue(WorkoutFeelingService::save($this->userId, $this->sessionId, 4));
        $this->assertSame(4, (int) $this->session($this->sessionId)['feeling']);

        $otro = $this->makeUser('luis@test.local');
        $this->assertFalse(WorkoutFeelingService::save($otro, $this->sessionId, 1));
        $this->assertFalse(WorkoutFeelingService::save($this->userId, $this->sessionId, 9));
        $this->assertSame(4, (int) $this->session($this->sessionId)['feeling']);

        $this->assertTrue(WorkoutFeelingService::save($this->userId, $this->sessionId, null));
        $this->assertNull($this->session($this->sessionId)['feeling']);
    }

    public function testLaFichaDaLaMejorSerieYLasUltimasVeces(): void
    {
        $this->assertNull(ExerciseSheetService::bestSet($this->userId, $this->banca));

        $this->addSet($this->banca, 80, 5);
        $this->addSet($this->banca, 70, 10);
        Database::update('workout_sessions', ['finished_at' => date('Y-m-d H:i:s')], ['id' => $this->sessionId]);

        $best = ExerciseSheetService::bestSet($this->userId, $this->banca);
        $this->assertNotNull($best);
        // Epley: 80 × 5 → 93,3; 70 × 10 → 93,3… gana la de más peso a igualdad.
        $this->assertEquals(80.0, $best['weight_kg']);

        $mine = ExerciseSheetService::forUser($this->userId, $this->banca);
        $this->assertCount(1, $mine['recent']);
        $this->assertCount(2, $mine['recent'][0]['sets']);
        $this->assertNull(ExerciseSheetService::bestSet($this->makeUser('luis@test.local'), $this->banca));
    }
}
