<?php
declare(strict_types=1);

require_once __DIR__ . '/../DbTestCase.php';

final class WorkoutSetTest extends DbTestCase
{
    public function testAddCalculaEl1rmYNumeraLasSeriesPorEjercicio(): void
    {
        $userId     = $this->makeUser();
        $exerciseId = $this->makeExercise();
        $sessionId  = $this->makeWorkoutSession($userId);

        $firstId  = WorkoutSet::add($sessionId, $userId, $exerciseId, 80.0, 8);
        $secondId = WorkoutSet::add($sessionId, $userId, $exerciseId, 85.0, 5);

        $first  = Database::fetch('SELECT * FROM workout_sets WHERE id = ?', [$firstId]);
        $second = Database::fetch('SELECT * FROM workout_sets WHERE id = ?', [$secondId]);

        $this->assertSame(1, (int) $first['set_number']);
        $this->assertSame(2, (int) $second['set_number']);
        $this->assertEquals(StrengthCalculator::epley1rm(80.0, 8), (float) $first['estimated_1rm'], 0.01);
    }

    public function testAddEnCalentamientoNoGeneraRecord(): void
    {
        $userId     = $this->makeUser();
        $exerciseId = $this->makeExercise();
        $sessionId  = $this->makeWorkoutSession($userId);

        $id  = WorkoutSet::add($sessionId, $userId, $exerciseId, 40.0, 10, null, true);
        $row = Database::fetch('SELECT * FROM workout_sets WHERE id = ?', [$id]);

        $this->assertNull($row['estimated_1rm']);
        $this->assertSame(1, (int) $row['is_warmup']);
    }

    public function testPersonalRecordsDevuelveElMejor1rmPorEjercicio(): void
    {
        $userId     = $this->makeUser();
        $exerciseId = $this->makeExercise();
        $sessionId  = $this->makeWorkoutSession($userId);

        WorkoutSet::add($sessionId, $userId, $exerciseId, 80.0, 8);  // Epley: 80 * (1+8/30) = 101.33
        WorkoutSet::add($sessionId, $userId, $exerciseId, 100.0, 1); // a 1 rep, el 1RM estimado es el propio peso: 100

        $records = WorkoutSet::personalRecords($userId);

        $this->assertCount(1, $records);
        // El mejor 1RM ESTIMADO es el de la serie de 8 reps a 80 kg
        // (101.33), no el de la serie más pesada en peso real (100 kg a 1 rep).
        $this->assertEquals(101.33, (float) $records[0]['best_1rm'], 0.01);
    }

    public function testPeriodTotalsCuentaSesionesDiasYVolumen(): void
    {
        $userId     = $this->makeUser();
        $exerciseId = $this->makeExercise();
        $session1   = $this->makeWorkoutSession($userId, today());
        $session2   = $this->makeWorkoutSession($userId, date('Y-m-d', strtotime('-1 day')));

        WorkoutSet::add($session1, $userId, $exerciseId, 50.0, 10);
        WorkoutSet::add($session1, $userId, $exerciseId, 50.0, 10);
        WorkoutSet::add($session2, $userId, $exerciseId, 60.0, 8);

        $totals = WorkoutSet::periodTotals($userId, 7);

        $this->assertSame(2, $totals['sessions']);
        $this->assertSame(2, $totals['days']);
        $this->assertSame(3, $totals['sets']);
        $this->assertEquals(50 * 10 * 2 + 60 * 8, $totals['volume']);
    }

    public function testDaysByMuscleGroupOrdenaPorDiasYSeriesSinRomperPorPalabrasReservadas(): void
    {
        // Regresión: "sets" es palabra reservada en MySQL 8/9 y la
        // consulta original la usaba sin comillas en el ORDER BY
        // ("ORDER BY days DESC, sets DESC"), lo que rompía con un error
        // de sintaxis 1064 en cuanto había alguna fila que ordenar.
        $userId    = $this->makeUser();
        $chestId   = $this->makeExercise('Press de banca', 'chest');
        $legsId    = $this->makeExercise('Sentadilla', 'legs');
        $session   = $this->makeWorkoutSession($userId);

        WorkoutSet::add($session, $userId, $chestId, 60.0, 10);
        WorkoutSet::add($session, $userId, $legsId, 80.0, 8);
        WorkoutSet::add($session, $userId, $legsId, 80.0, 8);

        $rows = WorkoutSet::daysByMuscleGroup($userId, 7);

        $this->assertCount(2, $rows);
        $this->assertSame('legs', $rows[0]['muscle_group'], 'pierna tiene más series y debe ir primero');
        $this->assertSame(2, $rows[0]['sets']);
        $this->assertSame(1, $rows[1]['sets']);
    }

    public function testLastPerformanceExcluyeLaSesionActual(): void
    {
        $userId     = $this->makeUser();
        $exerciseId = $this->makeExercise();
        $oldSession = $this->makeWorkoutSession($userId, date('Y-m-d', strtotime('-3 days')));
        $newSession = $this->makeWorkoutSession($userId, today());

        WorkoutSet::add($oldSession, $userId, $exerciseId, 70.0, 10);

        $last = WorkoutSet::lastPerformance($userId, $exerciseId, $newSession);

        $this->assertNotNull($last);
        $this->assertSame($oldSession, $last['session_id']);
    }

    public function testDeleteOwnedRenumeraLasSeriesRestantes(): void
    {
        $userId     = $this->makeUser();
        $exerciseId = $this->makeExercise();
        $sessionId  = $this->makeWorkoutSession($userId);

        $first  = WorkoutSet::add($sessionId, $userId, $exerciseId, 60.0, 10);
        $second = WorkoutSet::add($sessionId, $userId, $exerciseId, 60.0, 10);
        $third  = WorkoutSet::add($sessionId, $userId, $exerciseId, 60.0, 8);

        $this->assertTrue(WorkoutSet::deleteOwned($second, $userId));

        $remaining = WorkoutSet::forSessionExercise($sessionId, $exerciseId, $userId);

        $this->assertCount(2, $remaining);
        $this->assertSame($first, (int) $remaining[0]['id']);
        $this->assertSame(1, (int) $remaining[0]['set_number']);
        $this->assertSame($third, (int) $remaining[1]['id']);
        $this->assertSame(2, (int) $remaining[1]['set_number'], 'la tercera serie pasa a ocupar el número 2');
    }

    public function testDeleteOwnedDeOtroUsuarioDevuelveFalse(): void
    {
        $owner   = $this->makeUser('dueño@test.local');
        $intruso = $this->makeUser('intruso@test.local');
        $exerciseId = $this->makeExercise();
        $sessionId  = $this->makeWorkoutSession($owner);

        $id = WorkoutSet::add($sessionId, $owner, $exerciseId, 60.0, 10);

        $this->assertFalse(WorkoutSet::deleteOwned($id, $intruso));
    }

    public function testBiggestGainsComparaElPrimerDiaConLoMejorDeSiempre(): void
    {
        $userId = $this->makeUser();
        $banca  = $this->makeExercise('Press de banca', 'chest', 'barbell');
        $remo   = $this->makeExercise('Remo con barra', 'back', 'barbell');

        $primero = $this->makeWorkoutSession($userId, '2026-01-05');
        WorkoutSet::add($primero, $userId, $banca, 60.0, 1);   // fuerza estimada 60
        WorkoutSet::add($primero, $userId, $remo, 50.0, 1);    // 50

        $despues = $this->makeWorkoutSession($userId, '2026-03-02');
        WorkoutSet::add($despues, $userId, $banca, 75.0, 1);   // 75 → +25 %
        WorkoutSet::add($despues, $userId, $remo, 50.0, 1);    // igual: no sale

        $gains = WorkoutSet::biggestGains($userId, 3);

        $this->assertCount(1, $gains);
        $this->assertSame('Press de banca', $gains[0]['name']);
        $this->assertEquals(60.0, $gains[0]['from']);
        $this->assertEquals(75.0, $gains[0]['to']);
        $this->assertEquals(25.0, $gains[0]['percent']);
        $this->assertSame('2026-01-05', $gains[0]['since']);
    }
}
