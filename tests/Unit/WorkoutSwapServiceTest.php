<?php
/**
 * Cambiar ejercicio: el orden de las alternativas y cómo se aplica un
 * cambio a los ejercicios previstos del día (la parte pura).
 */

declare(strict_types=1);

require_once __DIR__ . '/../bootstrap.php';

final class WorkoutSwapServiceTest extends TestCase
{
    private function ej(int $id, string $name, string $equipment): array
    {
        return ['id' => $id, 'name' => $name, 'equipment' => $equipment, 'muscle_group' => 'chest'];
    }

    public function testPrimeroLasQueYaHasHechoLuegoOtroMaterialYLuegoPorNombre(): void
    {
        $original   = $this->ej(1, 'Press de banca con barra', 'barbell');
        $candidates = [
            $original,
            $this->ej(2, 'Press inclinado con barra', 'barbell'),
            $this->ej(3, 'Aperturas en polea', 'cable'),
            $this->ej(4, 'Press de banca con mancuernas', 'dumbbell'),
            $this->ej(5, 'Press declinado con barra', 'barbell'),
        ];

        $ranked = WorkoutSwapService::rank($candidates, $original, [5 => 3, 2 => 7]);
        $names  = array_column($ranked, 'name');

        $this->assertSame([
            'Press inclinado con barra',      // hecho 7 veces
            'Press declinado con barra',      // hecho 3 veces
            'Aperturas en polea',             // sin hacer, otro material (por nombre)
            'Press de banca con mancuernas',
        ], $names);
        $this->assertNotContains('Press de banca con barra', $names, 'El original no se propone');
        $this->assertSame(7, $ranked[0]['times_done']);
        $this->assertFalse($ranked[0]['other_equipment']);
        $this->assertTrue($ranked[2]['other_equipment']);
    }

    public function testElCambioConservaLosObjetivosYQuitaElPlan(): void
    {
        $planned = [
            ['id' => 10, 'exercise_id' => 1, 'name' => 'Press de banca con barra', 'muscle_group' => 'chest',
             'equipment' => 'barbell', 'target_sets' => 4, 'target_reps_min' => 6, 'target_reps_max' => 8,
             'progression' => 'linear', 'progression_state' => '{"weight":80}'],
            ['id' => 11, 'exercise_id' => 2, 'name' => 'Remo con barra', 'muscle_group' => 'back',
             'equipment' => 'barbell', 'target_sets' => 3, 'progression' => 'none', 'progression_state' => null],
        ];

        $result = WorkoutSwapService::applyTo($planned, [
            10 => ['id' => 4, 'name' => 'Press de banca con mancuernas', 'muscle_group' => 'chest', 'equipment' => 'dumbbell', 'is_unilateral' => 0],
        ]);

        $this->assertSame(4, $result[0]['exercise_id']);
        $this->assertSame('Press de banca con mancuernas', $result[0]['name']);
        $this->assertSame('Press de banca con barra', $result[0]['swapped_from']);
        $this->assertSame(1, $result[0]['swapped_from_id']);
        $this->assertSame(4, $result[0]['target_sets']);
        $this->assertSame(10, $result[0]['id'], 'El hueco de la rutina es el mismo');
        $this->assertSame('none', $result[0]['progression']);
        $this->assertNull($result[0]['progression_state']);
        $this->assertSame($planned[1], $result[1], 'Lo que no se cambia queda igual');
    }
}
