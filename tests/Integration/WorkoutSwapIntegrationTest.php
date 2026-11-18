<?php
declare(strict_types=1);

require_once __DIR__ . '/../DbTestCase.php';

/**
 * Cambiar ejercicio con la base de datos: solo para hoy o también en la
 * rutina, deshacer, entreno cerrado y que el plan de progresión del
 * original no se toque.
 */
final class WorkoutSwapIntegrationTest extends DbTestCase
{
    private int $userId;
    private int $banca;
    private int $mancuernas;
    private int $remo;
    private int $huecoBanca;
    private int $sessionId;

    public function setUp(): void
    {
        parent::setUp();

        $this->userId     = $this->makeUser();
        $this->banca      = $this->makeExercise('Press de banca con barra', 'chest', 'barbell');
        $this->mancuernas = $this->makeExercise('Press de banca con mancuernas', 'chest', 'dumbbell');
        $this->remo       = $this->makeExercise('Remo con barra', 'back', 'barbell');

        $routineId        = Routine::createFor($this->userId, 'Torso');
        $dayId            = RoutineDay::addTo($routineId, 'Torso A');
        $this->huecoBanca = RoutineExercise::addTo($dayId, $this->banca, ['target_sets' => 4]);
        RoutineExercise::addTo($dayId, $this->remo);
        Database::update('routine_exercises', ['progression' => 'linear', 'progression_state' => '{"weight":80}'], ['id' => $this->huecoBanca]);

        $this->sessionId = Database::insert('workout_sessions', [
            'user_id'        => $this->userId,
            'session_date'   => today(),
            'routine_day_id' => $dayId,
        ]);
    }

    private function session(): array
    {
        return Database::fetch('SELECT * FROM workout_sessions WHERE id = ?', [$this->sessionId]);
    }

    public function testSoloHoyNoTocaLaRutina(): void
    {
        $result = WorkoutSwapService::swap($this->userId, $this->sessionId, $this->huecoBanca, $this->mancuernas, false);

        $this->assertTrue($result['ok']);
        $planned = WorkoutSwapService::plannedFor($this->session());
        $this->assertSame($this->mancuernas, $planned[0]['exercise_id']);
        $this->assertSame(4, (int) $planned[0]['target_sets']);
        $this->assertSame($this->banca, (int) Database::value('SELECT exercise_id FROM routine_exercises WHERE id = ?', [$this->huecoBanca]));

        // Otro entreno del mismo día de rutina vuelve a tener el original.
        $otro = Database::insert('workout_sessions', ['user_id' => $this->userId, 'session_date' => today(), 'routine_day_id' => $this->session()['routine_day_id']]);
        $this->assertSame($this->banca, (int) WorkoutSwapService::plannedFor(Database::fetch('SELECT * FROM workout_sessions WHERE id = ?', [$otro]))[0]['exercise_id']);
    }

    public function testDeshacerVuelveAlOriginal(): void
    {
        WorkoutSwapService::swap($this->userId, $this->sessionId, $this->huecoBanca, $this->mancuernas, false);

        $this->assertTrue(WorkoutSwapService::undo($this->userId, $this->sessionId, $this->huecoBanca));
        $this->assertSame($this->banca, (int) WorkoutSwapService::plannedFor($this->session())[0]['exercise_id']);

        // Elegir el original también deshace.
        WorkoutSwapService::swap($this->userId, $this->sessionId, $this->huecoBanca, $this->mancuernas, false);
        WorkoutSwapService::swap($this->userId, $this->sessionId, $this->huecoBanca, $this->banca, false);
        $this->assertSame(0, (int) Database::value('SELECT COUNT(*) FROM workout_swaps'));
    }

    public function testTambienEnLaRutinaCambiaElHuecoYReiniciaElPlan(): void
    {
        WorkoutSwapService::swap($this->userId, $this->sessionId, $this->huecoBanca, $this->mancuernas, true);

        $row = Database::fetch('SELECT exercise_id, progression, progression_state FROM routine_exercises WHERE id = ?', [$this->huecoBanca]);
        $this->assertSame($this->mancuernas, (int) $row['exercise_id']);
        $this->assertSame('linear', $row['progression'], 'El esquema se queda');
        $this->assertNull($row['progression_state'], 'El estado era del otro ejercicio');
        $this->assertSame(0, (int) Database::value('SELECT COUNT(*) FROM workout_swaps'));
    }

    public function testNoDuplicaUnEjercicioQueYaEstaEnElEntreno(): void
    {
        $result = WorkoutSwapService::swap($this->userId, $this->sessionId, $this->huecoBanca, $this->remo, false);

        $this->assertFalse($result['ok']);
        $this->assertContains('ya está en el entreno', $result['message']);
    }

    public function testConElEntrenoCerradoNoSeCambia(): void
    {
        Database::update('workout_sessions', ['finished_at' => date('Y-m-d H:i:s')], ['id' => $this->sessionId]);

        $this->assertFalse(WorkoutSwapService::swap($this->userId, $this->sessionId, $this->huecoBanca, $this->mancuernas, false)['ok']);
    }

    public function testNadieCambiaElEntrenoDeOtro(): void
    {
        $otro = $this->makeUser('luis@test.local');

        $this->assertFalse(WorkoutSwapService::swap($otro, $this->sessionId, $this->huecoBanca, $this->mancuernas, false)['ok']);
        $this->assertFalse(WorkoutSwapService::undo($otro, $this->sessionId, $this->huecoBanca));
    }

    public function testElPlanDelOriginalNoAvanzaSiHoySeHizoOtro(): void
    {
        WorkoutSwapService::swap($this->userId, $this->sessionId, $this->huecoBanca, $this->mancuernas, false);
        Database::insert('workout_sets', [
            'session_id' => $this->sessionId, 'exercise_id' => $this->mancuernas, 'user_id' => $this->userId,
            'set_number' => 1, 'weight_kg' => 30, 'reps' => 10,
        ]);

        ProgressionService::advanceSession($this->userId, $this->sessionId);

        $this->assertSame('{"weight": 80}', (string) Database::value('SELECT progression_state FROM routine_exercises WHERE id = ?', [$this->huecoBanca]));
    }

    public function testLasAlternativasSonDelMismoGrupoYSinLasDelEntreno(): void
    {
        $this->makeExercise('Aperturas en polea', 'chest', 'cable');

        $names = array_column(WorkoutSwapService::alternatives($this->userId, $this->banca, [$this->remo]), 'name');

        $this->assertContains('Press de banca con mancuernas', $names);
        $this->assertContains('Aperturas en polea', $names);
        $this->assertNotContains('Remo con barra', $names);
        $this->assertNotContains('Press de banca con barra', $names);
    }
}
