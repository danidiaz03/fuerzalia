<?php
/**
 * «Mis máximos» desde la base: RepMaxService::forUser() junta las series
 * de cada ejercicio, solo del usuario y solo de entrenos de fuerza.
 */

declare(strict_types=1);

require_once __DIR__ . '/../DbTestCase.php';

final class RepMaxServiceIntegrationTest extends DbTestCase
{
    private function addSet(int $userId, int $sessionId, int $exerciseId, float $kg, int $reps, int $warmup = 0): void
    {
        Database::insert('workout_sets', [
            'session_id'  => $sessionId,
            'exercise_id' => $exerciseId,
            'user_id'     => $userId,
            'weight_kg'   => $kg,
            'reps'        => $reps,
            'is_warmup'   => $warmup,
        ]);
    }

    public function testSinSeriesNoHayEjercicios(): void
    {
        $this->assertSame([], RepMaxService::forUser($this->makeUser()));
    }

    public function testJuntaLasSeriesDeCadaEjercicioConSuFecha(): void
    {
        $userId    = $this->makeUser();
        $sentadilla = $this->makeExercise('Sentadilla', 'legs');
        $banca      = $this->makeExercise('Press de banca', 'chest');

        $s1 = $this->makeWorkoutSession($userId, '2026-11-01');
        $this->addSet($userId, $s1, $sentadilla, 100.0, 5);
        $this->addSet($userId, $s1, $sentadilla, 60.0, 10, 1); // calentamiento: no cuenta
        $this->addSet($userId, $s1, $banca, 70.0, 8);

        $s2 = $this->makeWorkoutSession($userId, '2026-11-10');
        $this->addSet($userId, $s2, $sentadilla, 110.0, 2);
        $this->addSet($userId, $s2, $sentadilla, 100.0, 5);

        $tabla = RepMaxService::forUser($userId);

        $this->assertCount(2, $tabla);
        // Primero el entrenado más recientemente.
        $this->assertSame('Sentadilla', $tabla[0]['name']);
        $this->assertSame('2026-11-10', $tabla[0]['last_date']);

        $best = $tabla[0]['best'];
        $this->assertEquals(110.0, $best[1]['weight']);
        $this->assertEquals(100.0, $best[3]['weight']);
        $this->assertEquals(100.0, $best[5]['weight']);
        $this->assertSame('2026-11-01', $best[5]['date'], 'la primera vez que se consiguió');
        $this->assertNull($best[8], 'el calentamiento de 10 no cuenta');

        $this->assertEquals(70.0, $tabla[1]['best'][8]['weight']);
    }

    public function testNoMezclaLasSeriesDeOtroUsuarioNiLaMovilidad(): void
    {
        $ana    = $this->makeUser('ana@test.local');
        $luis   = $this->makeUser('luis@test.local');
        $peso   = $this->makeExercise('Peso muerto', 'back');

        $sesionLuis = $this->makeWorkoutSession($luis, '2026-11-01');
        $this->addSet($luis, $sesionLuis, $peso, 200.0, 3);

        $movilidad = Database::insert('workout_sessions', [
            'user_id' => $ana, 'session_date' => '2026-11-02', 'kind' => 'mobility',
        ]);
        $this->addSet($ana, $movilidad, $peso, 20.0, 10);

        $this->assertSame([], RepMaxService::forUser($ana));
        $this->assertEquals(200.0, RepMaxService::forUser($luis)[0]['best'][3]['weight']);
    }
}
