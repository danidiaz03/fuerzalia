<?php
declare(strict_types=1);

require_once __DIR__ . '/../DbTestCase.php';

/**
 * «Hoy» (TodayService): qué entreno toca, el que va a medias, el que ya
 * está hecho, y la semana de lunes a domingo.
 */
final class TodayServiceTest extends DbTestCase
{
    private int $userId;
    private int $dayA;
    private int $dayB;
    private int $sentadilla;

    public function setUp(): void
    {
        parent::setUp();

        $this->userId     = $this->makeUser();
        $this->sentadilla = $this->makeExercise('Sentadilla trasera', 'legs', 'barbell');
        $banca            = $this->makeExercise('Press de banca con barra', 'chest', 'barbell');

        $routineId  = Routine::createFor($this->userId, 'Full body');
        $this->dayA = RoutineDay::addTo($routineId, 'Día A');
        $this->dayB = RoutineDay::addTo($routineId, 'Día B');
        RoutineExercise::addTo($this->dayA, $this->sentadilla, ['target_sets' => 3, 'target_rest_sec' => 120]);
        RoutineExercise::addTo($this->dayA, $banca, ['target_sets' => 3, 'target_rest_sec' => 90]);
        RoutineExercise::addTo($this->dayB, $banca, ['target_sets' => 4]);
    }

    private function serie(int $sessionId, int $number, bool $warmup = false): void
    {
        Database::insert('workout_sets', [
            'session_id'  => $sessionId,
            'user_id'     => $this->userId,
            'exercise_id' => $this->sentadilla,
            'set_number'  => $number,
            'weight_kg'   => 60,
            'reps'        => 6,
            'is_warmup'   => $warmup ? 1 : 0,
        ]);
    }

    public function testSinEntrenosTocaElPrimerDiaConSusEjerciciosYDuracion(): void
    {
        $workout = TodayService::workout($this->userId);

        $this->assertSame('planned', $workout['state']);
        $this->assertSame($this->dayA, $workout['day_id']);
        $this->assertSame(['Sentadilla trasera', 'Press de banca con barra'], $workout['exercises']);
        $this->assertSame(6, $workout['sets_target']);
        // 3 × (120 + 40) + 3 × (90 + 40) = 870 s → 14,5 min → se redondea a 15.
        $this->assertSame(15, $workout['minutes']);
    }

    public function testEntrenoAMediasCuentaSeriesSinElCalentamiento(): void
    {
        $sessionId = Database::insert('workout_sessions', ['user_id' => $this->userId, 'session_date' => today(), 'routine_day_id' => $this->dayA]);
        $this->serie($sessionId, 1, true);
        $this->serie($sessionId, 2);

        $workout = TodayService::workout($this->userId);

        $this->assertSame('in_progress', $workout['state']);
        $this->assertSame('Día A', $workout['name'], 'el nombre del día, no el título que repite la rutina');
        $this->assertSame(1, $workout['sets_done']);
        $this->assertSame(6, $workout['sets_target']);
        $this->assertSame(1, $workout['exercises_done']);
        $this->assertSame(2, $workout['exercises_total']);
    }

    public function testTerminadoHoyDiceQueEstaHechoYCualToca(): void
    {
        $sessionId = Database::insert('workout_sessions', [
            'user_id' => $this->userId, 'session_date' => today(), 'routine_day_id' => $this->dayA,
            'finished_at' => date('Y-m-d H:i:s'),
        ]);
        $this->serie($sessionId, 1);

        $workout = TodayService::workout($this->userId);

        $this->assertSame('done', $workout['state']);
        $this->assertSame('Día B', $workout['next_name']);
    }

    public function testSinRutinaNoHayNadaQueEmpezar(): void
    {
        $otro = $this->makeUser('sinrutina@test.local');

        $this->assertSame('none', TodayService::workout($otro)['state']);
        $this->assertSame(3, TodayService::week($otro)['goal'], 'sin rutina, el objetivo por defecto es 3');
    }

    public function testLaSemanaSoloMarcaLosDiasConAlgoHecho(): void
    {
        // Abrir un entreno y no hacer nada no cuenta…
        Database::insert('workout_sessions', ['user_id' => $this->userId, 'session_date' => today(), 'routine_day_id' => $this->dayA]);
        $week = TodayService::week($this->userId);
        $this->assertSame(0, $week['trained']);
        $this->assertSame(2, $week['goal'], 'el objetivo es el número de días de la rutina');
        $this->assertCount(7, $week['days']);
        $this->assertSame('L', $week['days'][0]['letter']);

        // …con una serie, sí.
        $sessionId = (int) Database::value('SELECT id FROM workout_sessions WHERE user_id = ? ORDER BY id DESC LIMIT 1', [$this->userId]);
        $this->serie($sessionId, 1);
        $week = TodayService::week($this->userId);
        $this->assertSame(1, $week['trained']);

        $hoy = array_values(array_filter($week['days'], static fn (array $d): bool => $d['today']));
        $this->assertTrue($hoy[0]['trained']);
    }

    public function testLosAnillosDelDia(): void
    {
        $today = TodayService::forUser($this->userId, 2000, ['kcal' => 500.0], ['ml' => 1000, 'goal' => 2000, 'percent' => 50.0, 'has_entries' => true]);

        $rings = array_column($today['rings'], 'pct', 'key');
        $this->assertEquals(0.0, $rings['entreno']);
        $this->assertEquals(25.0, $rings['comida']);
        $this->assertEquals(50.0, $rings['agua']);
    }
}
