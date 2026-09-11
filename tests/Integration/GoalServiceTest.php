<?php
/**
 * Tests de integración de GoalService: creación de metas, progreso
 * calculado desde datos reales (peso, 1RM, entrenos/semana) y
 * refreshAll() (cumplida -> logro, fecha pasada -> fallada).
 */

declare(strict_types=1);

require_once __DIR__ . '/../DbTestCase.php';

final class GoalServiceTest extends DbTestCase
{
    public function testCrearUnaMetaDePesoCongelaElValorDePartidaConLaMediaDeLosUltimos7Dias(): void
    {
        $userId = $this->makeUser();

        // Tres días de peso, dentro de la ventana de 7 días.
        BodyWeight::record($userId, date('Y-m-d', strtotime('-2 days')), 80.0);
        BodyWeight::record($userId, date('Y-m-d', strtotime('-1 days')), 81.0);
        BodyWeight::record($userId, today(), 82.0);

        $result = GoalService::create($userId, [
            'kind'         => 'weight',
            'target_value' => '78',
            'weeks'        => '8',
        ]);

        $this->assertTrue($result['ok']);

        $goal = GoalService::find($result['id'], $userId);

        $this->assertNotNull($goal);
        $this->assertEquals(81.0, (float) $goal['start_value'], 0.01);
        $this->assertSame('active', $goal['status']);
        $this->assertNotNull($goal['target_date']);
    }

    public function testCrearUnaMetaDeEjercicioExigeQueElEjercicioExista(): void
    {
        $userId = $this->makeUser();

        $result = GoalService::create($userId, [
            'kind'         => 'e1rm',
            'target_value' => '100',
            'exercise_id'  => '99999',
            'weeks'        => '8',
        ]);

        $this->assertFalse($result['ok']);
    }

    public function testProgresoDeUnaMetaDe1rmUsaElMejorRecordDelUsuario(): void
    {
        $userId = $this->makeUser();
        $exerciseId = $this->makeExercise();

        $result = GoalService::create($userId, [
            'kind'         => 'e1rm',
            'target_value' => '100',
            'exercise_id'  => (string) $exerciseId,
            'weeks'        => '8',
        ]);

        $goal = GoalService::find($result['id'], $userId);

        $sessionId = $this->makeWorkoutSession($userId);
        WorkoutSet::add($sessionId, $userId, $exerciseId, 80.0, 5);

        $progress = GoalService::progressData(GoalService::find($result['id'], $userId));

        $this->assertNotNull($progress['current']);
        $this->assertGreaterThan(80.0, $progress['current']); // Epley: 1RM estimado > peso levantado con reps > 1.
    }

    public function testMetaDeEntrenosPorSemanaUsaLaMediaDeLasUltimasCuatroSemanas(): void
    {
        $userId = $this->makeUser();

        $this->makeWorkoutSession($userId, date('Y-m-d', strtotime('-2 days')));
        $this->makeWorkoutSession($userId, date('Y-m-d', strtotime('-9 days')));
        $this->makeWorkoutSession($userId, date('Y-m-d', strtotime('-9 days', strtotime('-1 day'))));

        $result = GoalService::create($userId, [
            'kind'         => 'workouts_per_week',
            'target_value' => '4',
            'weeks'        => '8',
        ]);

        $this->assertTrue($result['ok']);
        $goal = GoalService::find($result['id'], $userId);
        $this->assertNotNull($goal['start_value']);
    }

    public function testRefreshAllMarcaComoCumplidaUnaMetaDePesoYaAlcanzadaYDaElLogro(): void
    {
        $userId = $this->makeUser();

        BodyWeight::record($userId, date('Y-m-d', strtotime('-3 days')), 75.0);
        BodyWeight::record($userId, today(), 75.0);

        $result = GoalService::create($userId, [
            'kind'         => 'weight',
            'target_value' => '80', // ya la ha superado (75 no llega a 80 si increasing... ajustamos abajo)
            'weeks'        => '4',
        ]);

        // Queremos una meta que YA esté cumplida: como el peso de partida
        // es 75 y el objetivo es "llegar a 75" (bajar desde más arriba),
        // forzamos manualmente start_value por encima para que sea
        // realista y quede reflejado que ya se alcanzó al crearla.
        Database::update('goals', ['start_value' => 90.0, 'target_value' => 75.0], ['id' => $result['id']]);

        $this->assertFalse(Achievement::has($userId, 'meta_cumplida'));

        $summary = GoalService::refreshAll();

        $this->assertGreaterThan(0, $summary['cumplidas']);

        $goal = GoalService::find($result['id'], $userId);
        $this->assertSame('achieved', $goal['status']);
        $this->assertNotNull($goal['achieved_at']);

        $this->assertTrue(Achievement::has($userId, 'meta_cumplida'));
    }

    public function testRefreshAllMarcaComoFalladaUnaMetaConFechaPasadaSinCumplir(): void
    {
        $userId = $this->makeUser();

        $goalId = Database::insert('goals', [
            'user_id'      => $userId,
            'kind'         => 'weight',
            'unit'         => 'kg',
            'target_value' => 60.0,
            'start_value'  => 90.0,
            'start_date'   => date('Y-m-d', strtotime('-60 days')),
            'target_date'  => date('Y-m-d', strtotime('-1 day')),
            'status'       => 'active',
        ]);

        BodyWeight::record($userId, today(), 89.0);

        $summary = GoalService::refreshAll();

        $this->assertGreaterThan(0, $summary['falladas']);

        $goal = GoalService::find($goalId, $userId);
        $this->assertSame('missed', $goal['status']);
    }

    public function testAbandonarUnaMetaActivaCambiaSuEstado(): void
    {
        $userId = $this->makeUser();

        $result = GoalService::create($userId, [
            'kind'         => 'custom_number',
            'label'        => 'Vueltas al parque',
            'target_value' => '20',
            'start_value'  => '5',
            'weeks'        => '6',
        ]);

        $this->assertTrue(GoalService::abandon($result['id'], $userId));

        $goal = GoalService::find($result['id'], $userId);
        $this->assertSame('abandoned', $goal['status']);

        // No se puede volver a abandonar (ya no está activa).
        $this->assertFalse(GoalService::abandon($result['id'], $userId));
    }

    public function testRecordCheckinGuardaElHistoricoDeUnaMetaPersonalizada(): void
    {
        $userId = $this->makeUser();

        $result = GoalService::create($userId, [
            'kind'         => 'custom_number',
            'label'        => 'Flexiones seguidas',
            'target_value' => '50',
            'start_value'  => '10',
            'weeks'        => '10',
        ]);

        GoalService::recordCheckin($result['id'], $userId, date('Y-m-d', strtotime('-3 days')), 20.0);
        GoalService::recordCheckin($result['id'], $userId, today(), 25.0);

        $goal = GoalService::find($result['id'], $userId);
        $progress = GoalService::progressData($goal);

        $this->assertEquals(25.0, $progress['current'], 0.01);
    }
}
