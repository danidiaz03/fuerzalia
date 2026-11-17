<?php
declare(strict_types=1);

require_once __DIR__ . '/../DbTestCase.php';

/**
 * Semana de descarga con la base de datos: la propuesta sale tras seis
 * semanas seguidas, «ahora no» la esconde, empezarla la activa y la
 * cuenta vuelve a cero cuando termina.
 */
final class DeloadServiceIntegrationTest extends DbTestCase
{
    /** Dos entrenos cerrados en cada una de las $semanas anteriores a esta. */
    private function entrenarSemanas(int $userId, int $semanas): void
    {
        $lunes = DeloadService::mondayOf(today());

        for ($i = 1; $i <= $semanas; $i++) {
            foreach ([0, 2] as $dia) {
                $fecha = date('Y-m-d', strtotime($lunes . ' -' . (7 * $i - $dia) . ' days'));
                Database::insert('workout_sessions', [
                    'user_id'      => $userId,
                    'session_date' => $fecha,
                    'started_at'   => $fecha . ' 18:00:00',
                    'finished_at'  => $fecha . ' 19:00:00',
                ]);
            }
        }
    }

    public function testSinRachaNoHayNada(): void
    {
        $userId = $this->makeUser();
        $this->entrenarSemanas($userId, 3);

        $this->assertSame('none', DeloadService::status($userId)['state']);
    }

    public function testSeisSemanasSeguidasLaProponen(): void
    {
        $userId = $this->makeUser();
        $this->entrenarSemanas($userId, 6);

        $status = DeloadService::status($userId);
        $this->assertSame('suggest', $status['state']);
        $this->assertSame(6, $status['weeks']);
    }

    public function testLosDatosDeEjemploNoCuentan(): void
    {
        $userId = $this->makeUser();
        $this->entrenarSemanas($userId, 6);
        Database::query('UPDATE workout_sessions SET is_demo = 1 WHERE user_id = ?', [$userId]);

        $this->assertSame('none', DeloadService::status($userId)['state']);
    }

    public function testAhoraNoLaEscondeUnaSemana(): void
    {
        $userId = $this->makeUser();
        $this->entrenarSemanas($userId, 6);

        DeloadService::snooze($userId);

        $this->assertSame('none', DeloadService::status($userId)['state']);
        $this->assertFalse(DeloadService::isActive($userId));
    }

    public function testEmpezarlaLaActivaSieteDias(): void
    {
        $userId = $this->makeUser();
        $this->entrenarSemanas($userId, 6);

        DeloadService::start($userId);
        DeloadService::start($userId); // no duplica

        $status = DeloadService::status($userId);
        $this->assertSame('active', $status['state']);
        $this->assertSame(7, $status['days_left']);
        $this->assertSame(1, (int) Database::value('SELECT COUNT(*) FROM deload_weeks WHERE user_id = ?', [$userId]));
    }

    public function testTerminarElMismoDiaNoCuentaComoHecha(): void
    {
        $userId = $this->makeUser();
        $this->entrenarSemanas($userId, 6);

        DeloadService::start($userId);
        DeloadService::finish($userId);

        $this->assertFalse(DeloadService::isActive($userId));
        $this->assertSame('suggest', DeloadService::status($userId)['state']);
    }

    public function testTrasUnaDescargaLaCuentaEmpiezaDeCero(): void
    {
        $userId = $this->makeUser();
        $this->entrenarSemanas($userId, 8);

        // Una descarga que terminó hace dos semanas.
        Database::insert('deload_weeks', [
            'user_id'   => $userId,
            'starts_on' => date('Y-m-d', strtotime('-20 days')),
            'ends_on'   => date('Y-m-d', strtotime('-14 days')),
            'status'    => 'active',
        ]);

        $this->assertSame('none', DeloadService::status($userId)['state']);
    }

    public function testDuranteLaDescargaElPlanNoAvanza(): void
    {
        $userId    = $this->makeUser();
        $sessionId = $this->makeWorkoutSession($userId);

        DeloadService::start($userId);

        $this->assertSame(0, ProgressionService::advanceSession($userId, $sessionId));
    }
}
