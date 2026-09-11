<?php
declare(strict_types=1);

require_once __DIR__ . '/../DbTestCase.php';

final class RoutineTest extends DbTestCase
{
    public function testCreateForYListForUser(): void
    {
        $userId = $this->makeUser();

        $id = Routine::createFor($userId, 'Push Pull Legs', 'Rutina de 6 días');

        $routines = Routine::listForUser($userId);

        $this->assertCount(1, $routines);
        $this->assertSame($id, (int) $routines[0]['id']);
        $this->assertSame(0, (int) $routines[0]['days_count']);
    }

    public function testWithDaysAgrupaEjerciciosPorDia(): void
    {
        $userId     = $this->makeUser();
        $exerciseId = $this->makeExercise('Press de banca', 'chest');

        $routineId = Routine::createFor($userId, 'Empuje');
        $dayId     = RoutineDay::addTo($routineId, 'Día A');

        Database::insert('routine_exercises', [
            'routine_day_id'  => $dayId,
            'exercise_id'     => $exerciseId,
            'position'        => 1,
            'target_sets'     => 4,
            'target_reps_min' => 6,
            'target_reps_max' => 10,
            'target_rest_sec' => 120,
        ]);

        $full = Routine::withDays($routineId, $userId);

        $this->assertNotNull($full);
        $this->assertCount(1, $full['days']);
        $this->assertCount(1, $full['days'][0]['exercises']);
        $this->assertSame('Press de banca', $full['days'][0]['exercises'][0]['name']);
    }

    public function testWithDaysDeOtroUsuarioDevuelveNull(): void
    {
        $owner  = $this->makeUser('dueño@test.local');
        $intruso = $this->makeUser('intruso@test.local');

        $routineId = Routine::createFor($owner, 'Privada');

        $this->assertNull(Routine::withDays($routineId, $intruso));
    }

    public function testDuplicateCopiaDiasYEjerciciosEnteros(): void
    {
        $userId     = $this->makeUser();
        $exerciseId = $this->makeExercise();

        $routineId = Routine::createFor($userId, 'Original', 'Descripción original');
        $dayId     = RoutineDay::addTo($routineId, 'Día A', 'notas del día');

        Database::insert('routine_exercises', [
            'routine_day_id'  => $dayId,
            'exercise_id'     => $exerciseId,
            'position'        => 1,
            'target_sets'     => 3,
            'target_reps_min' => 8,
            'target_reps_max' => 12,
            'target_rest_sec' => 90,
        ]);

        $copyId = Routine::duplicate($routineId, $userId);

        $this->assertNotSame($routineId, $copyId);

        $copy = Routine::withDays($copyId, $userId);
        $this->assertSame('Original (copia)', $copy['name']);
        $this->assertSame('Descripción original', $copy['description']);
        $this->assertCount(1, $copy['days']);
        $this->assertCount(1, $copy['days'][0]['exercises']);

        // La original debe seguir intacta y con un ID de día distinto al de la copia.
        $original = Routine::withDays($routineId, $userId);
        $this->assertNotSame($original['days'][0]['id'], $copy['days'][0]['id']);

        // Ahora hay dos rutinas en total para ese usuario.
        $this->assertCount(2, Routine::listForUser($userId));
    }

    public function testDuplicateDeUnaRutinaAjenaLanzaExcepcion(): void
    {
        $owner   = $this->makeUser('dueño@test.local');
        $intruso = $this->makeUser('intruso@test.local');
        $routineId = Routine::createFor($owner, 'Privada');

        $this->expectException(RuntimeException::class, static function () use ($routineId, $intruso): void {
            Routine::duplicate($routineId, $intruso);
        });
    }

    public function testActiveForUserSoloDevuelveLasActivas(): void
    {
        $userId = $this->makeUser();
        $activeId   = Routine::createFor($userId, 'Activa');
        $inactiveId = Routine::createFor($userId, 'Inactiva');
        Database::update('routines', ['is_active' => 0], ['id' => $inactiveId]);

        $active = Routine::activeForUser($userId);

        $this->assertCount(1, $active);
        $this->assertSame($activeId, (int) $active[0]['id']);
    }
}
