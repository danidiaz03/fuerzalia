<?php
/**
 * Ordenar los ejercicios de un día de rutina (arrastrar y soltar en el
 * editor): RoutineExercise::reorder(). Solo puede tocar los ejercicios
 * del propio día y de una rutina del propio usuario.
 */

declare(strict_types=1);

require_once __DIR__ . '/../DbTestCase.php';

final class RoutineReorderTest extends DbTestCase
{
    /**
     * Día con tres ejercicios en orden A, B, C.
     *
     * @return array{user:int, day:int, ids:array<int, int>}
     */
    private function dayWithThree(string $email = 'ana@test.local'): array
    {
        $userId    = $this->makeUser($email);
        $routineId = Routine::createFor($userId, 'Empuje');
        $dayId     = RoutineDay::addTo($routineId, 'Día A');

        $ids = [];
        foreach (['A ' . $email, 'B ' . $email, 'C ' . $email] as $name) {
            $ids[] = RoutineExercise::addTo($dayId, $this->makeExercise($name));
        }

        return ['user' => $userId, 'day' => $dayId, 'ids' => $ids];
    }

    /** @return array<int, int> ids del día en el orden guardado */
    private function orderOf(int $dayId): array
    {
        return array_map('intval', array_column(RoutineExercise::forDay($dayId), 'id'));
    }

    public function testGuardaElOrdenNuevo(): void
    {
        ['user' => $user, 'day' => $day, 'ids' => [$a, $b, $c]] = $this->dayWithThree();

        $this->assertTrue(RoutineExercise::reorder($day, $user, [$c, $a, $b]));
        $this->assertSame([$c, $a, $b], $this->orderOf($day));

        $positions = array_map('intval', array_column(RoutineExercise::forDay($day), 'position'));
        $this->assertSame([1, 2, 3], $positions, 'las posiciones quedan seguidas desde 1');
    }

    public function testAceptaLosIdsComoTextoComoLleganDelFormulario(): void
    {
        ['user' => $user, 'day' => $day, 'ids' => [$a, $b, $c]] = $this->dayWithThree();

        $this->assertTrue(RoutineExercise::reorder($day, $user, [(string) $b, (string) $c, (string) $a]));
        $this->assertSame([$b, $c, $a], $this->orderOf($day));
    }

    public function testNoTocaLaRutinaDeOtroUsuario(): void
    {
        $duena   = $this->dayWithThree('duena@test.local');
        $intruso = $this->makeUser('intruso@test.local');
        [$a, $b, $c] = $duena['ids'];

        $this->assertFalse(RoutineExercise::reorder($duena['day'], $intruso, [$c, $b, $a]));
        $this->assertSame([$a, $b, $c], $this->orderOf($duena['day']));
    }

    public function testNoMeteEjerciciosDeOtroDiaNiDeOtraPersona(): void
    {
        $mio  = $this->dayWithThree('ana@test.local');
        $otro = $this->dayWithThree('luis@test.local');
        [$a, $b, $c] = $mio['ids'];
        $ajeno = $otro['ids'][0];

        // Cambiando uno de los míos por uno ajeno: no cuadra, no se guarda.
        $this->assertFalse(RoutineExercise::reorder($mio['day'], $mio['user'], [$c, $b, $ajeno]));
        // Añadiendo uno ajeno a los míos, tampoco.
        $this->assertFalse(RoutineExercise::reorder($mio['day'], $mio['user'], [$c, $b, $a, $ajeno]));

        $this->assertSame([$a, $b, $c], $this->orderOf($mio['day']));
        $this->assertSame($otro['ids'], $this->orderOf($otro['day']), 'el día ajeno sigue igual');
    }

    public function testRechazaListasIncompletasORepetidas(): void
    {
        ['user' => $user, 'day' => $day, 'ids' => [$a, $b, $c]] = $this->dayWithThree();

        $this->assertFalse(RoutineExercise::reorder($day, $user, [$b, $a]), 'falta uno');
        $this->assertFalse(RoutineExercise::reorder($day, $user, [$b, $b, $a]), 'uno repetido');
        $this->assertFalse(RoutineExercise::reorder($day, $user, []), 'vacía');

        $this->assertSame([$a, $b, $c], $this->orderOf($day));
    }

    public function testOtroDiaDeLaMismaRutinaNoSeMueve(): void
    {
        ['user' => $user, 'day' => $day, 'ids' => [$a, $b, $c]] = $this->dayWithThree();

        $routineId = (int) Database::value('SELECT routine_id FROM routine_days WHERE id = ?', [$day]);
        $dayB      = RoutineDay::addTo($routineId, 'Día B');
        $x         = RoutineExercise::addTo($dayB, $this->makeExercise('X'));
        $y         = RoutineExercise::addTo($dayB, $this->makeExercise('Y'));

        $this->assertTrue(RoutineExercise::reorder($day, $user, [$b, $c, $a]));
        $this->assertSame([$x, $y], $this->orderOf($dayB));

        // Y meter en el día A un ejercicio del día B no vale.
        $this->assertFalse(RoutineExercise::reorder($day, $user, [$b, $c, $x]));
    }
}
