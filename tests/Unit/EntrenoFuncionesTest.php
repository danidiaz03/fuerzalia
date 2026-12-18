<?php
/**
 * Entreno (parte pura): «¿Cómo te has sentido?», el filtro de los
 * ejercicios quitados de un entreno y la ficha del ejercicio (a dónde
 * vuelve y qué músculos trabaja).
 */

declare(strict_types=1);

require_once __DIR__ . '/../bootstrap.php';

final class EntrenoFuncionesTest extends TestCase
{
    public function testSensacionSoloAdmiteDelUnoAlCinco(): void
    {
        $this->assertSame(1, WorkoutFeelingService::normalize('1'));
        $this->assertSame(5, WorkoutFeelingService::normalize(5));
        $this->assertSame(3, WorkoutFeelingService::normalize(' 3 '));
        $this->assertNull(WorkoutFeelingService::normalize('0'));
        $this->assertNull(WorkoutFeelingService::normalize('6'));
        $this->assertNull(WorkoutFeelingService::normalize('2.5'));
        $this->assertNull(WorkoutFeelingService::normalize('duro'));
        $this->assertNull(WorkoutFeelingService::normalize(''));
        $this->assertNull(WorkoutFeelingService::normalize(null));
    }

    public function testCadaSensacionTieneTextoEIcono(): void
    {
        $this->assertCount(5, WorkoutFeelingService::LEVELS);
        $this->assertSame('Muy fácil', WorkoutFeelingService::label(1));
        $this->assertSame('Al límite', WorkoutFeelingService::label('5'));
        $this->assertSame('', WorkoutFeelingService::label(null));

        foreach (array_keys(WorkoutFeelingService::LEVELS) as $level) {
            $svg = WorkoutFeelingService::icon($level, 'x');
            $this->assertContains('aria-hidden="true"', $svg);
            $this->assertContains('class="icon x"', $svg);
        }
    }

    public function testQuitarFiltraSoloLosHuecosSaltados(): void
    {
        $planned = [
            ['id' => 10, 'exercise_id' => 1],
            ['id' => 11, 'exercise_id' => 2],
            ['id' => 12, 'exercise_id' => 3],
        ];

        $this->assertSame($planned, WorkoutRemovalService::filter($planned, []));
        $this->assertSame([10, 12], array_column(WorkoutRemovalService::filter($planned, [11]), 'id'));
        $this->assertSame([], WorkoutRemovalService::filter($planned, [10, 11, 12]));
    }

    public function testLaFichaSoloVuelveARutasInternasConocidas(): void
    {
        $this->assertSame(['/gym/entrenos/42', 'Entreno'], ExerciseSheetService::backTarget('/gym/entrenos/42'));
        $this->assertSame(['/gym/biblioteca/plantillas/ppl6', 'Rutina'], ExerciseSheetService::backTarget('/gym/biblioteca/plantillas/ppl6'));
        $this->assertSame(['/gym/biblioteca/7', 'Rutina'], ExerciseSheetService::backTarget('/gym/biblioteca/7'));

        foreach (['https://malo.example/gym/entrenos/1', '//malo.example', '/gym/entrenos/1/borrar', '/perfil', '', null, ['x']] as $malo) {
            $this->assertSame(['/gym/ejercicios', 'Ejercicios'], ExerciseSheetService::backTarget($malo));
        }
    }

    public function testTodosLosGruposTienenTextoDeMusculos(): void
    {
        foreach (array_keys(Exercise::MUSCLE_GROUPS) as $group) {
            $this->assertNotSame('', ExerciseSheetService::musclesText($group), $group);
        }
        $this->assertSame('', ExerciseSheetService::musclesText('inventado'));
    }
}
