<?php
declare(strict_types=1);

require_once __DIR__ . '/../DbTestCase.php';

final class MaquinaAsistidaIntegrationTest extends DbTestCase
{
    public function testLaAyudaNoSumaKilosYElRecordEsUsarMenos(): void
    {
        $userId = $this->makeUser();
        $ej     = $this->makeExercise('Dominadas asistidas', 'back', 'machine');
        Database::update('exercises', ['is_assisted' => 1], ['id' => $ej]);

        $antes = $this->makeWorkoutSession($userId, date('Y-m-d', strtotime('-7 days')));
        $hoy   = $this->makeWorkoutSession($userId);
        $peor  = $this->makeWorkoutSession($userId);

        WorkoutSet::add($antes, $userId, $ej, 30.0, 10);
        $this->assertSame([], WorkoutSummaryService::detectRecords($userId, $antes));

        $id  = WorkoutSet::add($hoy, $userId, $ej, 20.0, 8);
        $row = Database::fetch('SELECT * FROM workout_sets WHERE id = ?', [$id]);
        $this->assertEquals(0.0, (float) $row['weight_kg']);
        $this->assertEquals(20.0, (float) $row['assist_kg']);
        $this->assertNull($row['estimated_1rm']);
        $this->assertSame('20,0 kg de ayuda', WorkoutSet::loadLabel($row));

        $records = WorkoutSummaryService::detectRecords($userId, $hoy);
        $this->assertCount(1, $records);
        $this->assertSame('assist', $records[0]['kind']);
        $this->assertEquals(20.0, (float) $records[0]['value']);

        // Ponerse más ayuda no es un récord de nada.
        WorkoutSet::add($peor, $userId, $ej, 60.0, 15);
        $this->assertSame([], WorkoutSummaryService::detectRecords($userId, $peor));

        $this->assertEquals(0.0, WorkoutSet::periodTotals($userId, 30)['volume']);
        $best = ExerciseSheetService::bestSet($userId, $ej);
        $this->assertEquals(20.0, $best['assist_kg']);
        $this->assertSame(8, $best['reps']);
    }

    public function testUnEjercicioNormalSigueIgual(): void
    {
        $userId = $this->makeUser();
        $ej     = $this->makeExercise();
        $id     = WorkoutSet::add($this->makeWorkoutSession($userId), $userId, $ej, 80.0, 8);
        $row    = Database::fetch('SELECT * FROM workout_sets WHERE id = ?', [$id]);

        $this->assertEquals(80.0, (float) $row['weight_kg']);
        $this->assertNull($row['assist_kg']);
        $this->assertSame('80,0 kg', WorkoutSet::loadLabel($row));
    }
}
